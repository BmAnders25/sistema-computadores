<?php

namespace App\Notifications;

use App\Models\Reserva;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class ReservaEstadoActualizado extends Notification
{
    public function __construct(private Reserva $reserva) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $this->reserva->loadMissing(['aula', 'bloque', 'computador']);

        $recurso = $this->reserva->aula_id
            ? 'el aula '.($this->reserva->aula?->nombre ?? 'reservada')
            : trim(($this->reserva->computador?->marca ?? 'computador').' '.($this->reserva->computador?->modelo ?? ''));
        $fecha = Carbon::parse(
            $this->reserva->fecha->toDateString(),
            config('app.timezone')
        )->locale('es')->translatedFormat('d \d\e F \d\e Y');
        $horario = $this->reserva->bloque
            ? $this->reserva->bloque->nombre.' ('.$this->reserva->bloque->hora_inicio.' a '.$this->reserva->bloque->hora_fin.')'
            : 'el bloque reservado';

        [$titulo, $mensaje] = match ($this->reserva->estado) {
            'entregada' => [
                'Reserva confirmada y entregada',
                'Se confirmó el ingreso. Tu reserva de '.$recurso.' está en uso para el '.$fecha.', '.$horario.'.',
            ],
            'devuelta' => [
                'Reserva finalizada',
                'La devolución de '.$recurso.' quedó registrada correctamente para el '.$fecha.', '.$horario.'.',
            ],
            'cancelada' => [
                'Reserva cancelada',
                'Tu reserva de '.$recurso.' para el '.$fecha.', '.$horario.' fue cancelada y el recurso quedó liberado.',
            ],
            'no_show' => [
                'Reserva marcada como no presentada',
                'Tu reserva de '.$recurso.' para el '.$fecha.', '.$horario.' quedó registrada como no presentada.',
            ],
        };

        return [
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'url' => route('reservas.show', $this->reserva),
            'tipo' => $this->reserva->estado,
            'reserva_id' => $this->reserva->getKey(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $datos = $this->toArray($notifiable);
        $this->reserva->loadMissing(['aula', 'bloque', 'computador']);

        $recurso = $this->reserva->aula_id
            ? 'Aula completa · '.($this->reserva->aula?->nombre ?? 'No disponible')
            : trim(($this->reserva->computador?->marca ?? 'Computador').' '.($this->reserva->computador?->modelo ?? ''));
        $fecha = Carbon::parse(
            $this->reserva->fecha->toDateString(),
            config('app.timezone')
        )->locale('es')->translatedFormat('d \d\e F \d\e Y');
        $horario = $this->reserva->bloque
            ? $this->reserva->bloque->nombre.' ('.substr($this->reserva->bloque->hora_inicio, 0, 5)
                .' a '.substr($this->reserva->bloque->hora_fin, 0, 5).')'
            : 'No disponible';

        return (new MailMessage)
            ->subject($datos['titulo'])
            ->greeting('Hola '.$notifiable->name)
            ->line($datos['mensaje'])
            ->line('Recurso: '.$recurso.'.')
            ->line('Fecha: '.$fecha.'.')
            ->line('Bloque horario: '.$horario.'.')
            ->line('Estado actual: '.$this->reserva->estado_etiqueta.' ('.$this->reserva->estado.').')
            ->action('Ver detalle de la reserva', $datos['url'])
            ->salutation('Atentamente, Equipo S.R.C. · Universidad de Pamplona');
    }
}
