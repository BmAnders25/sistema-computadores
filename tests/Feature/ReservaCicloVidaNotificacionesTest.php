<?php

namespace Tests\Feature;

use App\Models\BloqueHorario;
use App\Models\Reserva;
use App\Models\User;
use App\Notifications\RecordatorioUsoReserva;
use App\Notifications\ReservaEstadoActualizado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReservaCicloVidaNotificacionesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_status_transitions_notify_the_reservation_owner_once(): void
    {
        Notification::fake();
        $usuario = User::factory()->create(['estado' => 'activo']);
        $mensajes = [
            'entregada' => [
                'Reserva confirmada y entregada',
                'Se confirmó el ingreso',
            ],
            'devuelta' => [
                'Reserva finalizada',
                'quedó registrada correctamente',
            ],
            'cancelada' => [
                'Reserva cancelada',
                'recurso quedó liberado',
            ],
            'no_show' => [
                'Reserva marcada como no presentada',
                'quedó registrada como no presentada',
            ],
        ];

        foreach ($mensajes as $estado => [$tituloEsperado, $mensajeEsperado]) {
            $reserva = $this->crearReserva($usuario);
            $reserva->update(['estado' => $estado]);

            Notification::assertSentTo(
                $usuario,
                ReservaEstadoActualizado::class,
                function (ReservaEstadoActualizado $notification, array $channels) use ($estado, $reserva): bool {
                    $datos = $notification->toArray($reserva->user);

                    return $channels === ['database', 'mail']
                        && $datos['tipo'] === $estado
                        && $datos['reserva_id'] === $reserva->getKey()
                        && $datos['url'] === route('reservas.show', $reserva)
                        && $notification->toMail($reserva->user)->subject === $datos['titulo'];
                }
            );

            $notificacion = new ReservaEstadoActualizado($reserva);
            $datos = $notificacion->toArray($usuario);
            $correo = $notificacion->toMail($usuario);
            $this->assertSame($tituloEsperado, $datos['titulo']);
            $this->assertStringContainsString($mensajeEsperado, $datos['mensaje']);
            $this->assertContains($datos['mensaje'], $correo->introLines);
            $this->assertStringNotContainsString('restablecer contraseña', mb_strtolower(implode(' ', $correo->introLines)));
        }

        Notification::assertSentToTimes($usuario, ReservaEstadoActualizado::class, 4);
    }

    public function test_in_use_reminders_wait_for_the_interval_and_do_not_duplicate(): void
    {
        Notification::fake();
        $ahora = Carbon::parse('2026-11-22 08:00:00', config('app.timezone'));
        Carbon::setTestNow($ahora);
        $usuario = User::factory()->create(['estado' => 'activo']);
        $reserva = $this->crearReserva($usuario, 'entregada', '07:00:00', '11:00:00');
        $reserva->update(['entregado_at' => $ahora->copy()->subHour()]);

        $this->artisan('reservas:recordatorios')
            ->expectsOutput('Uso: 1 enviados')
            ->assertExitCode(0);

        $this->artisan('reservas:recordatorios')
            ->assertExitCode(0);

        Carbon::setTestNow($ahora->copy()->addMinutes(30));
        $this->artisan('reservas:recordatorios')
            ->expectsOutput('Uso: 1 enviados')
            ->assertExitCode(0);

        Notification::assertSentToTimes($usuario, RecordatorioUsoReserva::class, 2);
        Notification::assertSentTo(
            $usuario,
            RecordatorioUsoReserva::class,
            function (RecordatorioUsoReserva $notification, array $channels) use ($usuario, $reserva): bool {
                $datos = $notification->toArray($usuario);

                return $channels === ['database']
                    && $datos['tipo'] === 'uso'
                    && $datos['reserva_id'] === $reserva->getKey()
                    && str_contains($datos['mensaje'], 'minutos de uso');
            }
        );
    }

    private function crearReserva(
        User $usuario,
        string $estado = 'pendiente',
        string $horaInicio = '09:00:00',
        string $horaFin = '10:00:00'
    ): Reserva {
        $bloque = BloqueHorario::query()->create([
            'nombre' => 'Bloque de prueba',
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'activo' => true,
        ]);

        return Reserva::query()->create([
            'user_id' => $usuario->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => Carbon::now(config('app.timezone'))->toDateString(),
            'estado' => $estado,
        ]);
    }
}
