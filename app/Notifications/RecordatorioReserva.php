<?php

namespace App\Notifications;

use App\Models\Reserva;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

abstract class RecordatorioReserva extends Notification
{
    public function __construct(protected Reserva $reserva) {}

    abstract protected function tipo(): string;

    abstract protected function titulo(): string;

    abstract protected function accion(): string;

    protected function instruccion(): ?string
    {
        return null;
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'titulo' => $this->titulo(),
            'mensaje' => $this->mensaje(),
            'url' => route('reservas.index'),
            'tipo' => $this->tipo(),
            'reserva_id' => $this->reserva->getKey(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $datos = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject($datos['titulo'])
            ->greeting('Hola '.$notifiable->name)
            ->line($datos['mensaje'])
            ->action('Ver mis reservas', $datos['url'])
            ->salutation('S.R.C. · Universidad de Pamplona');
    }

    protected function mensaje(): string
    {
        $mensaje = "Tu reserva de {$this->recurso()} {$this->accion()} en {$this->detalleHorario()}.";

        if ($instruccion = $this->instruccion()) {
            $mensaje .= ' '.$instruccion;
        }

        return $mensaje;
    }

    protected function recurso(): string
    {
        if ($this->reserva->aula_id) {
            return 'aula '.($this->reserva->aula?->nombre ?? 'asignada');
        }

        return trim(($this->reserva->computador?->marca ?? 'computador').' '.($this->reserva->computador?->modelo ?? ''));
    }

    protected function detalleHorario(): string
    {
        $bloque = $this->reserva->bloque;
        $fecha = Carbon::parse(
            $this->reserva->fecha->toDateString(),
            config('app.timezone')
        )->locale('es')->translatedFormat('d \d\e F \d\e Y');
        $inicio = $bloque
            ? Carbon::parse($this->reserva->fecha->toDateString().' '.$bloque->hora_inicio, config('app.timezone'))->format('H:i')
            : null;
        $fin = $bloque
            ? Carbon::parse($this->reserva->fecha->toDateString().' '.$bloque->hora_fin, config('app.timezone'))->format('H:i')
            : null;
        $horario = $inicio && $fin ? "{$inicio} a {$fin}" : 'el horario reservado';
        $nombreBloque = $bloque?->nombre ?? 'bloque horario';

        return "{$nombreBloque} ({$horario}), el {$fecha}";
    }

    protected function momentoBloque(string $columnaHora): ?Carbon
    {
        $bloque = $this->reserva->bloque;
        if (! $bloque) {
            return null;
        }

        return Carbon::parse(
            $this->reserva->fecha->toDateString().' '.$bloque->{$columnaHora},
            config('app.timezone')
        );
    }

    protected function tiempoRestante(?Carbon $objetivo): string
    {
        if (! $objetivo) {
            return 'tiempo no disponible';
        }

        $segundosRestantes = max(
            0,
            (int) Carbon::now(config('app.timezone'))->diffInSeconds($objetivo, false)
        );
        $unidades = [
            [86400, 'día', 'días'],
            [3600, 'hora', 'horas'],
            [60, 'minuto', 'minutos'],
            [1, 'segundo', 'segundos'],
        ];
        $partes = [];

        foreach ($unidades as [$segundosPorUnidad, $singular, $plural]) {
            $cantidad = intdiv($segundosRestantes, $segundosPorUnidad);
            $segundosRestantes %= $segundosPorUnidad;

            if ($cantidad > 0) {
                $partes[] = $cantidad.' '.($cantidad === 1 ? $singular : $plural);
            }

            if (count($partes) === 2) {
                break;
            }
        }

        return $partes ? implode(' y ', $partes) : '0 segundos';
    }
}
