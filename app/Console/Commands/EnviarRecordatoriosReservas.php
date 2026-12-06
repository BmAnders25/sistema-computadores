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
    protected $signature = 'reservas:recordatorios';

    protected $description = 'Envía recordatorios de inicio y fin de reservas próximas.';

    public function handle(): int
    {
        $ahora = Carbon::now(config('app.timezone'));
        $reservas = Reserva::query()
            ->whereDate('fecha', $ahora->toDateString())
            ->whereIn('estado', ['pendiente', 'entregada'])
            ->with(['user', 'bloque', 'computador', 'aula'])
            ->get();

        $iniciosEnviados = 0;
        $finesEnviados = 0;
        $usosEnviados = 0;
        $minutosInicio = max(1, (int) config('reservas.recordatorios.inicio_minutos', 30));
        $minutosFin = max(1, (int) config('reservas.recordatorios.fin_minutos', 15));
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

                if ($reserva->user->estado === 'activo'
                    && $this->estaDentroDeVentana($ahora, $fin, $minutosFin)
                    && $this->enviarUnaVez(
                        $reserva,
                        'recordatorio_fin_enviado_at',
                        RecordatorioFinReserva::class,
                        'entregada'
                    )) {
                    $finesEnviados++;
                }

                if ($reserva->user->estado === 'activo'
                    && $inicio->lessThanOrEqualTo($ahora)
                    && $fin->greaterThan($ahora)
                    && ! $this->estaDentroDeVentana($ahora, $fin, $minutosFin)
                    && $this->enviarRecordatorioUso($reserva, $ahora, $intervaloUso)) {
                    $usosEnviados++;
                }
            }
        }

        $this->info("Inicio: {$iniciosEnviados} enviados, Fin: {$finesEnviados} enviados");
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
