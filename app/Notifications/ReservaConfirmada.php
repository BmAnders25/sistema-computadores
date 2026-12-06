<?php

namespace App\Notifications;

use App\Models\Reserva;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class ReservaConfirmada extends Notification
{
    public function __construct(private Reserva $reserva) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'titulo' => 'Reserva registrada',
            'mensaje' => $this->mensaje(),
            'url' => route('reservas.index'),
            'tipo' => 'confirmacion',
            'reserva_id' => $this->reserva->getKey(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $datos = $this->toArray($notifiable);
        $this->reserva->loadMissing(['aula', 'bloque', 'computador.aula']);

        $bloque = $this->reserva->bloque;
        $computador = $this->reserva->computador;
        $aula = $this->reserva->aula;
        $fecha = Carbon::parse(
            $this->reserva->fecha->toDateString(),
            config('app.timezone')
        )->locale('es')->translatedFormat('d \d\e F \d\e Y');
        $horaInicio = $bloque
            ? Carbon::parse($this->reserva->fecha->toDateString().' '.$bloque->hora_inicio, config('app.timezone'))->format('H:i')
            : 'No disponible';
        $horaFin = $bloque
            ? Carbon::parse($this->reserva->fecha->toDateString().' '.$bloque->hora_fin, config('app.timezone'))->format('H:i')
            : 'No disponible';

        if ($this->reserva->aula_id !== null) {
            $recurso = 'Aula completa · '.($aula?->nombre ?? 'No disponible');
            $ubicacion = $aula?->etiqueta;
        } else {
            $recurso = trim(($computador?->marca ?? 'Computador').' '.($computador?->modelo ?? ''));
            if ($computador?->serial) {
                $recurso .= ' · Serial '.$computador->serial;
            }
            $ubicacion = $computador?->aula?->etiqueta;
        }

        return (new MailMessage)
            ->subject($datos['titulo'])
            ->greeting('Hola '.$notifiable->name)
            ->line('Tu reserva quedó registrada. Aquí están sus detalles:')
            ->line('Usuario: '.$notifiable->name.' ('.$notifiable->email.').')
            ->line('Recurso: '.$recurso.'.')
            ->lineIf($ubicacion !== null, 'Ubicación: '.$ubicacion.'.')
            ->line('Fecha: '.$fecha.'.')
            ->line('Bloque horario: '.($bloque?->nombre ?? 'No disponible').' ('.$horaInicio.' a '.$horaFin.').')
            ->line('Clave única: '.($this->reserva->clave_unica ?: 'No disponible').'.')
            ->line('Estado: '.$this->reserva->estado_etiqueta.' ('.$this->reserva->estado.').')
            ->action('Ver mis reservas', $datos['url'])
            ->salutation('Atentamente, Equipo S.R.C. · Universidad de Pamplona');
    }

    private function mensaje(): string
    {
        $this->reserva->loadMissing(['aula', 'bloque', 'computador']);
        $fecha = Carbon::parse(
            $this->reserva->fecha->toDateString(),
            config('app.timezone')
        )->locale('es')->translatedFormat('d \d\e F \d\e Y');
        $inicio = Carbon::parse(
            $this->reserva->fecha->toDateString().' '.$this->reserva->bloque->hora_inicio,
            config('app.timezone')
        )->format('H:i');
        $fin = Carbon::parse(
            $this->reserva->fecha->toDateString().' '.$this->reserva->bloque->hora_fin,
            config('app.timezone')
        )->format('H:i');
        $recurso = $this->reserva->aula_id
            ? 'aula completa '.$this->reserva->aula->nombre
            : trim(($this->reserva->computador?->marca ?? 'computador').' '.($this->reserva->computador?->modelo ?? ''));

        return "Tu reserva de {$recurso} quedó registrada para el {$fecha}, en el bloque {$this->reserva->bloque->nombre} ({$inicio} a {$fin}).";
    }
}
