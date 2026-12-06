<?php

namespace Tests\Feature;

use App\Models\BloqueHorario;
use App\Models\Reserva;
use App\Models\User;
use App\Notifications\RecordatorioFinReserva;
use App\Notifications\RecordatorioInicioReserva;
use App\Notifications\RecordatorioUsoReserva;
use Database\Seeders\NotificacionesPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificacionesReservasTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_start_reminders_are_sent_only_inside_the_window_to_active_users_once(): void
    {
        Notification::fake();
        $ahora = Carbon::parse('2026-11-22 08:00:00', config('app.timezone'));
        Carbon::setTestNow($ahora);

        $activo = $this->crearUsuario('activo');
        $fueraDeVentana = $this->crearUsuario('activo');
        $inactivo = $this->crearUsuario('inactivo');
        $reservaInicio = $this->crearReserva($activo, 'pendiente', '08:20:00', '09:00:00');
        $this->crearReserva($fueraDeVentana, 'pendiente', '11:00:00', '12:00:00');
        $this->crearReserva($inactivo, 'pendiente', '08:20:00', '09:00:00');

        $this->artisan('reservas:recordatorios')
            ->expectsOutput('Inicio: 1 enviados, Fin: 0 enviados')
            ->assertExitCode(0);

        $this->artisan('reservas:recordatorios')
            ->expectsOutput('Inicio: 0 enviados, Fin: 0 enviados')
            ->assertExitCode(0);

        Notification::assertSentTo($activo, RecordatorioInicioReserva::class, 1);
        Notification::assertNotSentTo($fueraDeVentana, RecordatorioInicioReserva::class);
        Notification::assertNotSentTo($inactivo, RecordatorioInicioReserva::class);

        $datos = (new RecordatorioInicioReserva($reservaInicio->load('bloque')))->toArray($activo);
        $this->assertSame(['titulo', 'mensaje', 'url', 'tipo', 'reserva_id'], array_keys($datos));
        $this->assertSame('Tu reserva está por comenzar', $datos['titulo']);
        $this->assertSame('inicio', $datos['tipo']);
        $this->assertSame($reservaInicio->id, $datos['reserva_id']);
        $this->assertStringContainsString('inicia en 20 minutos', $datos['mensaje']);
        $this->assertStringNotContainsString('quedó registrada', $datos['mensaje']);
        $this->assertStringNotContainsString('está por finalizar', $datos['mensaje']);

        $correo = (new RecordatorioInicioReserva($reservaInicio))->toMail($activo);
        $this->assertSame('Tu reserva está por comenzar', $correo->subject);
        $this->assertContains($datos['mensaje'], $correo->introLines);
        $this->assertStringNotContainsString('restablecer contraseña', mb_strtolower(implode(' ', $correo->introLines)));
    }

    public function test_finish_reminder_is_sent_only_for_an_active_loan_ending_within_fifteen_minutes(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-22 08:00:00', config('app.timezone')));

        $entregada = $this->crearUsuario('activo');
        $devuelta = $this->crearUsuario('activo');
        $cancelada = $this->crearUsuario('activo');
        $reservaFin = $this->crearReserva($entregada, 'entregada', '07:00:00', '08:10:00');
        $this->crearReserva($devuelta, 'devuelta', '07:00:00', '08:10:00');
        $this->crearReserva($cancelada, 'cancelada', '07:00:00', '08:10:00');

        $this->artisan('reservas:recordatorios')
            ->expectsOutput('Inicio: 0 enviados, Fin: 1 enviados')
            ->assertExitCode(0);

        Notification::assertSentTo($entregada, RecordatorioFinReserva::class, 1);
        Notification::assertNotSentTo($devuelta, RecordatorioFinReserva::class);
        Notification::assertNotSentTo($cancelada, RecordatorioFinReserva::class);

        $notificacionFin = new RecordatorioFinReserva($reservaFin->load('bloque'));
        $datosFin = $notificacionFin->toArray($entregada);
        $this->assertSame('Tu reserva está por finalizar', $datosFin['titulo']);
        $this->assertSame('fin', $datosFin['tipo']);
        $this->assertStringContainsString('finaliza en 10 minutos', $datosFin['mensaje']);
        $this->assertStringContainsString('liberar el aula o devolver el equipo', $datosFin['mensaje']);
        $this->assertStringNotContainsString('inicia en', $datosFin['mensaje']);

        $correoFin = $notificacionFin->toMail($entregada);
        $this->assertSame('Tu reserva está por finalizar', $correoFin->subject);
        $this->assertContains($datosFin['mensaje'], $correoFin->introLines);
        $this->assertStringNotContainsString('restablecer contraseña', mb_strtolower(implode(' ', $correoFin->introLines)));
        $this->assertNotNull($reservaFin->fresh()->recordatorio_fin_10_enviado_at);
        $this->assertNull($reservaFin->fresh()->recordatorio_fin_enviado_at);
    }

    public function test_finish_reminder_sends_distinct_idempotent_fifteen_ten_and_five_minute_milestones(): void
    {
        Notification::fake();
        $ahora = Carbon::parse('2026-11-22 08:00:00', config('app.timezone'));
        Carbon::setTestNow($ahora);
        $usuario = $this->crearUsuario('activo');
        $reserva = $this->crearReserva($usuario, 'entregada', '07:00:00', '08:15:00');
        $reserva->update(['entregado_at' => $ahora->copy()->subHour()]);
        $datosPorHito = [];

        foreach ([
            15 => '08:00:00',
            10 => '08:05:00',
            5 => '08:10:00',
        ] as $minutos => $horaPrueba) {
            Carbon::setTestNow(Carbon::parse('2026-11-22 '.$horaPrueba, config('app.timezone')));

            $this->artisan('reservas:recordatorios')
                ->expectsOutput('Inicio: 0 enviados, Fin: 1 enviados')
                ->expectsOutput("Fin {$minutos} minutos: 1 enviados")
                ->assertExitCode(0);

            $notificacion = Notification::sent($usuario, RecordatorioFinReserva::class)->last();
            $datosPorHito[$minutos] = $notificacion->toArray($usuario);
        }

        $this->artisan('reservas:recordatorios')
            ->expectsOutput('Inicio: 0 enviados, Fin: 0 enviados')
            ->assertExitCode(0);

        Notification::assertSentToTimes($usuario, RecordatorioFinReserva::class, 3);
        Notification::assertNotSentTo($usuario, RecordatorioUsoReserva::class);
        foreach ([15, 10, 5] as $minutos) {
            $datos = $datosPorHito[$minutos];
            $this->assertSame('fin_'.$minutos, $datos['tipo']);
            $this->assertSame("Tu reserva finaliza en {$minutos} minutos", $datos['titulo']);
            $this->assertStringContainsString('finaliza en '.$minutos.' minutos', $datos['mensaje']);
        }

        $this->assertNotNull($reserva->fresh()->recordatorio_fin_enviado_at);
        $this->assertNotNull($reserva->fresh()->recordatorio_fin_10_enviado_at);
        $this->assertNotNull($reserva->fresh()->recordatorio_fin_5_enviado_at);
    }

    public function test_reminder_messages_format_remaining_days_hours_minutes_and_seconds(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 08:00:00', config('app.timezone')));
        $usuario = $this->crearUsuario('activo');

        $segundos = $this->crearReserva($usuario, 'pendiente', '08:00:30', '09:00:00');
        $minutos = $this->crearReserva($usuario, 'pendiente', '08:01:30', '09:00:00');
        $horas = $this->crearReserva($usuario, 'pendiente', '11:01:30', '12:00:00');
        $dias = $this->crearReserva($usuario, 'pendiente', '08:00:00', '09:00:00');
        $dias->fecha = Carbon::now(config('app.timezone'))->addDay()->toDateString();

        $this->assertStringContainsString(
            'inicia en 30 segundos',
            (new RecordatorioInicioReserva($segundos->load('bloque')))->toArray($usuario)['mensaje']
        );
        $this->assertStringContainsString(
            'inicia en 1 minuto y 30 segundos',
            (new RecordatorioInicioReserva($minutos->load('bloque')))->toArray($usuario)['mensaje']
        );
        $this->assertStringContainsString(
            'inicia en 3 horas y 1 minuto',
            (new RecordatorioInicioReserva($horas->load('bloque')))->toArray($usuario)['mensaje']
        );
        $this->assertStringContainsString(
            'inicia en 1 día',
            (new RecordatorioInicioReserva($dias->load('bloque')))->toArray($usuario)['mensaje']
        );

        Carbon::setTestNow(Carbon::parse('2026-11-22 08:00:31', config('app.timezone')));
        $finPasado = $this->crearReserva($usuario, 'entregada', '07:00:00', '08:00:30');
        $this->assertStringContainsString(
            'finaliza en 0 segundos',
            (new RecordatorioFinReserva($finPasado->load('bloque')))->toArray($usuario)['mensaje']
        );
    }

    public function test_reminder_command_sends_start_and_finish_notices_with_seconds_remaining(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-22 08:00:00', config('app.timezone')));
        $usuarioInicio = $this->crearUsuario('activo');
        $usuarioFin = $this->crearUsuario('activo');
        $reservaInicio = $this->crearReserva($usuarioInicio, 'pendiente', '08:00:30', '09:00:00');
        $reservaFin = $this->crearReserva($usuarioFin, 'entregada', '07:00:00', '08:05:45');

        $this->artisan('reservas:recordatorios')
            ->expectsOutput('Inicio: 1 enviados, Fin: 1 enviados')
            ->expectsOutput('Fin 5 minutos: 1 enviados')
            ->assertExitCode(0);

        Notification::assertSentTo($usuarioInicio, RecordatorioInicioReserva::class, function ($notification) use ($usuarioInicio) {
            return str_contains(
                $notification->toArray($usuarioInicio)['mensaje'],
                'inicia en 30 segundos'
            );
        });
        Notification::assertSentTo($usuarioFin, RecordatorioFinReserva::class, function ($notification) use ($usuarioFin) {
            return str_contains(
                $notification->toArray($usuarioFin)['mensaje'],
                'finaliza en 5 minutos y 45 segundos'
            );
        });
        $this->assertNotNull($reservaInicio->fresh()->recordatorio_inicio_enviado_at);
        $this->assertNotNull($reservaFin->fresh()->recordatorio_fin_5_enviado_at);
    }

    public function test_users_can_only_read_their_own_notifications_and_can_clear_all_unread(): void
    {
        $propietario = $this->crearUsuario('activo');
        $otroUsuario = $this->crearUsuario('activo');
        $reservaPropia = $this->crearReserva($propietario, 'pendiente', '08:00:00', '09:00:00');
        $propia = $this->crearNotificacion($propietario, $reservaPropia);
        $ajena = $this->crearNotificacion($otroUsuario);

        $this->actingAs($propietario)
            ->withSession(['two_factor_passed' => true])
            ->get(route('notificaciones.index'))
            ->assertOk()
            ->assertSee('Historial de notificaciones')
            ->assertSee('src-notificaciones')
            ->assertSee('fas fa-bell')
            ->assertSee('aria-label="Notificaciones"', false)
            ->assertDontSee('class="fas fa-bell text-white"', false);

        $this->actingAs($propietario)
            ->withSession(['two_factor_passed' => true])
            ->post(route('notificaciones.leer', $propia->id))
            ->assertRedirect(route('reservas.show', $reservaPropia));

        $this->actingAs($propietario)
            ->withSession(['two_factor_passed' => true])
            ->post(route('notificaciones.leer', $ajena->id))
            ->assertNotFound();

        $this->assertNotNull($propietario->notifications()->findOrFail($propia->id)->read_at);
        $this->assertNull($otroUsuario->notifications()->findOrFail($ajena->id)->read_at);

        $this->crearNotificacion($propietario, $reservaPropia);
        $this->actingAs($propietario)
            ->withSession(['two_factor_passed' => true])
            ->post(route('notificaciones.leer-todas'))
            ->assertRedirect(route('notificaciones.index'));

        $this->actingAs($propietario)
            ->withSession(['two_factor_passed' => true])
            ->getJson(route('notificaciones.resumen'))
            ->assertOk()
            ->assertJsonStructure(['label', 'label_color', 'dropdown'])
            ->assertJsonMissingPath('icon_color')
            ->assertJsonPath('label', 0);
    }

    public function test_notification_dropdown_links_do_not_reload_the_current_page(): void
    {
        $usuario = $this->crearUsuario('activo');
        $response = $this->actingAs($usuario)
            ->withSession(['two_factor_passed' => true])
            ->get(route('notificaciones.index'))
            ->assertOk();

        $this->assertMatchesRegularExpression(
            '/<li\b(?=[^>]*\bid="src-notificaciones")[^>]*>\s*<a\s+href="#"(?=[^>]*\bdata-toggle="dropdown")[^>]*>/s',
            $response->getContent()
        );
        $this->assertStringContainsString(
            'href="'.route('notificaciones.index').'" class="dropdown-item dropdown-footer"',
            $response->getContent()
        );
    }

    public function test_notification_dropdown_renders_post_actions_for_reading_and_read_all(): void
    {
        $usuario = $this->crearUsuario('activo');
        $notificacion = $this->crearNotificacion($usuario);

        $response = $this->actingAs($usuario)
            ->withSession(['two_factor_passed' => true])
            ->getJson(route('notificaciones.resumen'))
            ->assertOk();

        $dropdown = $response->json('dropdown');
        $this->assertStringContainsString(
            '<form action="'.route('notificaciones.leer', $notificacion->id).'" method="POST">',
            $dropdown
        );
        $this->assertStringContainsString(
            '<form action="'.route('notificaciones.leer-todas').'" method="POST" class="src-notification-read-all">',
            $dropdown
        );
        $this->assertStringContainsString(
            '<button type="submit" class="src-notification-dropdown-item is-unread">',
            $dropdown
        );
    }

    public function test_notification_test_seeder_is_repeatable_and_creates_expected_slots(): void
    {
        $this->app['env'] = 'local';
        Notification::fake();
        $ahora = Carbon::parse('2026-11-22 16:00:00', config('app.timezone'));
        Carbon::setTestNow($ahora);

        $this->seed(NotificacionesPruebaSeeder::class);
        Notification::assertNothingSent();
        $this->assertDatabaseCount('reservas', 4);

        $correos = [
            'prueba.inicio@unipamplona.edu.co',
            'prueba.fin@unipamplona.edu.co',
            'prueba.lejana@unipamplona.edu.co',
            'prueba.devuelta@unipamplona.edu.co',
        ];
        $usuarios = User::query()->whereIn('email', $correos)->get()->keyBy('email');
        $this->assertCount(4, $usuarios);

        foreach ($usuarios as $usuario) {
            $this->assertSame('activo', $usuario->estado);
            $this->assertTrue($usuario->hasRole('Estudiante'));
            $this->assertSame(1, Reserva::query()->where('user_id', $usuario->id)->count());
            $this->assertTrue(password_verify('password', $usuario->password));
        }

        $esperados = [
            'prueba.inicio@unipamplona.edu.co' => ['pendiente', 1200, 'hora_inicio'],
            'prueba.fin@unipamplona.edu.co' => ['entregada', 600, 'hora_fin'],
            'prueba.lejana@unipamplona.edu.co' => ['pendiente', 10800, 'hora_inicio'],
            'prueba.devuelta@unipamplona.edu.co' => ['devuelta', 600, 'hora_fin'],
        ];

        foreach ($esperados as $correo => [$estado, $segundos, $horaClave]) {
            $reserva = Reserva::query()
                ->where('user_id', $usuarios[$correo]->id)
                ->with('bloque')
                ->firstOrFail();
            $this->assertSame($estado, $reserva->estado);

            $momento = Carbon::parse(
                $reserva->fecha->toDateString().' '.$reserva->bloque->{$horaClave},
                config('app.timezone')
            );
            $this->assertEquals($segundos, $ahora->diffInSeconds($momento, false));
        }

        $reservaInicio = Reserva::query()->where('user_id', $usuarios['prueba.inicio@unipamplona.edu.co']->id)->firstOrFail();
        $reservaInicio->newQuery()->whereKey($reservaInicio->getKey())->update([
            'recordatorio_inicio_enviado_at' => $ahora,
            'recordatorio_fin_enviado_at' => $ahora,
            'recordatorio_fin_10_enviado_at' => $ahora,
            'recordatorio_fin_5_enviado_at' => $ahora,
        ]);

        $this->seed(NotificacionesPruebaSeeder::class);
        Notification::assertNothingSent();
        $this->assertDatabaseCount('reservas', 4);
        $this->assertNull($reservaInicio->fresh()->recordatorio_inicio_enviado_at);
        $this->assertNull($reservaInicio->fresh()->recordatorio_fin_enviado_at);
        $this->assertNull($reservaInicio->fresh()->recordatorio_fin_10_enviado_at);
        $this->assertNull($reservaInicio->fresh()->recordatorio_fin_5_enviado_at);
    }

    private function crearUsuario(string $estado): User
    {
        return User::factory()->create([
            'estado' => $estado,
            'two_factor_enabled' => false,
        ]);
    }

    private function crearReserva(User $usuario, string $estado, string $inicio, string $fin): Reserva
    {
        $bloque = BloqueHorario::query()->create([
            'nombre' => 'Bloque de prueba',
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
            'activo' => true,
        ]);

        return Reserva::query()->create([
            'user_id' => $usuario->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => Carbon::now(config('app.timezone'))->toDateString(),
            'estado' => $estado,
        ]);
    }

    private function crearNotificacion(User $usuario, ?Reserva $reserva = null)
    {
        return $usuario->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => RecordatorioInicioReserva::class,
            'data' => [
                'titulo' => 'Prueba',
                'mensaje' => 'Notificación de prueba',
                'url' => route('reservas.index'),
                'tipo' => 'inicio',
                'reserva_id' => $reserva?->getKey() ?? 1,
            ],
        ]);
    }
}
