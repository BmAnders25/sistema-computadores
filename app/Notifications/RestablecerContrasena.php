<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class RestablecerContrasena extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $expirationMinutes = config(
            'auth.passwords.'.config('auth.defaults.passwords', 'users').'.expire',
            60
        );

        return (new MailMessage)
            ->subject('Restablecimiento de contraseña · S.R.C.')
            ->greeting('¡Hola!')
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta del Sistema de Reserva de Computadores (S.R.C.).')
            ->action('Restablecer contraseña', $this->resetUrl($notifiable))
            ->line("Este enlace vence en {$expirationMinutes} minutos.")
            ->line('Si no solicitaste el cambio, ignora este mensaje. Tu contraseña actual seguirá siendo válida.')
            ->salutation('Atentamente, Equipo S.R.C. · Universidad de Pamplona');
    }
}
