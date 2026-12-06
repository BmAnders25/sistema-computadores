<?php

namespace App\Console\Commands;

use App\Models\Reserva;
use App\Notifications\RecordatorioFinReserva;
use App\Notifications\RecordatorioInicioReserva;
use App\Notifications\RecordatorioUsoReserva;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class EnviarRecordatoriosReservas extends Command
{
    private const FIN_HITOS_MINUTOS = [15, 10, 5];

    protected $signature = 'reservas:recordatorios';

    protected $description = 'Envía el aviso de inicio, los hitos de fin y recordatorios de uso.';

    public function handle(): int
    {
        $ahora = Carbon::now(config('app.timezone'));
        $reservas = Reserva::query()
            ->whereDate('fecha', $ahora->toDateString())
            ->whereIn('estado', ['pendiente', 'entregada'])
            ->with(['user', 'bloque', 'computador', 'aula'])
            ->get();

        $iniciosEnviados = 0;
        $finesPorHito = array_fill_keys(self::FIN_HITOS_MINUTOS, 0);
        $usosEnviados = 0;
        $minutosInicio = max(1, (int) config('reservas.recordatorios.inicio_minutos', 30));
        $intervaloUso = max(1, (int) config('reservas.recordatorios.uso_intervalo_minutos', 30));

        foreach ($reservas as $reserva) {
            if (! $reserva->user || ! $reserva->bloque) {
                continue;
            }

            if ($reserva->estado === 'pendiente') {
                $inicio = Carbon::parse(
                    $reserva->fecha->toDateString().' '.$reserva->bloque->hora_inicio,
                    config('app.timezone')
                );

                if ($reserva->user->estado === 'activo'
                    && $this->estaDentroDeVentana($ahora, $inicio, $minutosInicio)
                    && $this->enviarUnaVez(
                        $reserva,
                        'recordatorio_inicio_enviado_at',
                        RecordatorioInicioReserva::class,
                        'pendiente'
                    )) {
                    $iniciosEnviados++;
                }
            }

            if ($reserva->estado === 'entregada') {
                $inicio = Carbon::parse(
                    $reserva->fecha->toDateString().' '.$reserva->bloque->hora_inicio,
                    config('app.timezone')
                );
                $fin = Carbon::parse(
                    $reserva->fecha->toDateString().' '.$reserva->bloque->hora_fin,
                    config('app.timezone')
                );

                if ($reserva->user->estado === 'activo') {
                    foreach (self::FIN_HITOS_MINUTOS as $minutosHito) {
                        if ($this->estaDentroDeHitoFin($ahora, $fin, $minutosHito)
                            && $this->enviarFinUnaVez($reserva, $minutosHito)) {
                            $finesPorHito[$minutosHito]++;
                        }
                    }
                }

                if ($reserva->user->estado === 'activo'
                    && $inicio->lessThanOrEqualTo($ahora)
                    && $fin->greaterThan($ahora)
                    && ! $this->estaDentroDeVentana($ahora, $fin, max(self::FIN_HITOS_MINUTOS) + 1)
                    && $this->enviarRecordatorioUso($reserva, $ahora, $intervaloUso)) {
                    $usosEnviados++;
                }
            }
        }

        $finesEnviados = array_sum($finesPorHito);
        $this->info("Inicio: {$iniciosEnviados} enviados, Fin: {$finesEnviados} enviados");
        foreach ($finesPorHito as $minutos => $cantidad) {
            if ($cantidad > 0) {
                $this->line("Fin {$minutos} minutos: {$cantidad} enviados");
            }
        }

        if ($usosEnviados > 0) {
            $this->info("Uso: {$usosEnviados} enviados");
        }

        return self::SUCCESS;
    }

    private function estaDentroDeVentana(Carbon $ahora, Carbon $objetivo, int $minutosMaximos): bool
    {
        return $objetivo->greaterThan($ahora)
            && $objetivo->lessThanOrEqualTo($ahora->copy()->addMinutes($minutosMaximos));
    }

    private function estaDentroDeHitoFin(Carbon $ahora, Carbon $fin, int $minutosHito): bool
    {
        $segundosRestantes = $ahora->diffInSeconds($fin, false);

        return $segundosRestantes > 0
            && $segundosRestantes <= ($minutosHito + 1) * 60
            && $segundosRestantes > ($minutosHito - 1) * 60;
    }

    private function enviarFinUnaVez(Reserva $reserva, int $minutosHito): bool
    {
        $columna = match ($minutosHito) {
            15 => 'recordatorio_fin_enviado_at',
            10 => 'recordatorio_fin_10_enviado_at',
            5 => 'recordatorio_fin_5_enviado_at',
            default => throw new \InvalidArgumentException('Hito de finalización no válido.'),
        };
        $marca = Carbon::now(config('app.timezone'));
        $actualizadas = Reserva::query()
            ->whereKey($reserva->getKey())
            ->where('estado', 'entregada')
            ->whereNull($columna)
            ->update([$columna => $marca]);

        if ($actualizadas !== 1) {
            return false;
        }

        try {
            Notification::sendNow(
                $reserva->user,
                new RecordatorioFinReserva($reserva, $minutosHito),
                ['database']
            );

            return true;
        } catch (Throwable $exception) {
            Reserva::query()
                ->whereKey($reserva->getKey())
                ->where($columna, $marca)
                ->update([$columna => null]);

            Log::warning('No se pudo enviar un recordatorio de finalización de reserva.', [
                'reserva_id' => $reserva->getKey(),
                'user_id' => $reserva->user->getKey(),
                'minutos_hito' => $minutosHito,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Claim the reminder atomically so concurrent scheduler runs cannot send it twice.
     *
     * @param  class-string<RecordatorioInicioReserva|RecordatorioFinReserva>  $notificacion
     */
    private function enviarUnaVez(
        Reserva $reserva,
        string $columna,
        string $notificacion,
        string $estadoEsperado
    ): bool {
        $marca = Carbon::now(config('app.timezone'));
        $actualizadas = Reserva::query()
            ->whereKey($reserva->getKey())
            ->where('estado', $estadoEsperado)
            ->whereNull($columna)
            ->update([$columna => $marca]);

        if ($actualizadas !== 1) {
            return false;
        }

        try {
            Notification::sendNow($reserva->user, new $notificacion($reserva), ['database']);

            return true;
        } catch (Throwable $exception) {
            Reserva::query()
                ->whereKey($reserva->getKey())
                ->where($columna, $marca)
                ->update([$columna => null]);

            Log::warning('No se pudo enviar un recordatorio de reserva.', [
                'reserva_id' => $reserva->getKey(),
                'tipo' => $columna === 'recordatorio_inicio_enviado_at' ? 'inicio' : 'fin',
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function enviarRecordatorioUso(Reserva $reserva, Carbon $ahora, int $intervalo): bool
    {
        $marca = $ahora->copy();
        $limite = $marca->copy()->subMinutes($intervalo);
        $actualizadas = Reserva::query()
            ->whereKey($reserva->getKey())
            ->where('estado', 'entregada')
            ->where(function ($query) use ($limite) {
                $query->where('recordatorio_uso_enviado_at', '<=', $limite)
                    ->orWhere(function ($query) use ($limite) {
                        $query->whereNull('recordatorio_uso_enviado_at')
                            ->whereNotNull('entregado_at')
                            ->where('entregado_at', '<=', $limite);
                    });
            })
            ->update(['recordatorio_uso_enviado_at' => $marca]);

        if ($actualizadas !== 1) {
            return false;
        }

        try {
            Notification::sendNow($reserva->user, new RecordatorioUsoReserva($reserva), ['database']);

            return true;
        } catch (Throwable $exception) {
            Reserva::query()
                ->whereKey($reserva->getKey())
                ->where('recordatorio_uso_enviado_at', $marca)
                ->update(['recordatorio_uso_enviado_at' => null]);

            Log::warning('No se pudo enviar el recordatorio periódico de uso de reserva.', [
                'reserva_id' => $reserva->getKey(),
                'user_id' => $reserva->user->getKey(),
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
