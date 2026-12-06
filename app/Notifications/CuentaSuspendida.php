<?php

namespace App\Notifications;

use App\Models\SancionUsuario;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CuentaSuspendida extends Notification
{
    public function __construct(private SancionUsuario $sancion) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'titulo' => $this->sancion->tipo === 'temporal'
                ? 'Cuenta suspendida temporalmente'
                : 'Cuenta suspendida definitivamente',
            'mensaje' => $this->sancion->mensajeParaUsuario(),
            'url' => route('login'),
            'tipo' => 'sancion_usuario',
            'sancion_id' => $this->sancion->getKey(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $datos = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject($datos['titulo'])
            ->view('emails.sancion-aplicada', [
                'nombre' => $notifiable->name,
                'titulo' => $datos['titulo'],
                'mensaje' => $datos['mensaje'],
                'motivo' => $this->sancion->motivo,
                'url' => $datos['url'],
            ]);
    }
}
