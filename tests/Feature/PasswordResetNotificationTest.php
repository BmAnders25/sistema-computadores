<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RestablecerContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_uses_its_own_spanish_notification_and_content(): void
    {
        Notification::fake();
        $user = User::factory()->create(['estado' => 'activo']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, RestablecerContrasena::class);
        $notification = Notification::sent($user, RestablecerContrasena::class)->first();
        $mail = $notification->toMail($user);

        $this->assertSame('Restablecimiento de contraseña · S.R.C.', $mail->subject);
        $this->assertSame('Restablecer contraseña', $mail->actionText);
        $this->assertStringContainsString(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ], false), $mail->actionUrl);
        $this->assertStringContainsString('Recibimos una solicitud', implode(' ', $mail->introLines));
        $this->assertStringContainsString('minutos', implode(' ', $mail->outroLines));

        $html = app(Markdown::class)->render($mail->markdown, $mail->data());
        $this->assertStringContainsString('Restablecer contraseña', $html);
        $this->assertStringNotContainsString('Reserva registrada', $html);
    }
}
