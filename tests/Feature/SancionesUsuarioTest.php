<?php

namespace Tests\Feature;

use App\Models\Aula;
use App\Models\BloqueHorario;
use App\Models\InformeUsoEquipo;
use App\Models\Reserva;
use App\Models\SancionUsuario;
use App\Models\User;
use App\Notifications\CuentaSuspendida;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SancionesUsuarioTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_administrator_can_apply_temporary_sanction_with_expiry_and_notification(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-06 17:30:00', config('app.timezone')));
        $admin = $this->createAdministrator();
        $usuario = $this->createUser();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post(route('users.sanciones.store', $usuario), [
                'tipo' => 'temporal',
                'dias' => 15,
                'motivo' => 'Devolución del equipo con mouse faltante.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $sancion = SancionUsuario::query()->sole();
        $this->assertSame('temporal', $sancion->tipo);
        $this->assertSame(15, $sancion->dias);
        $this->assertSame('2026-12-21 17:30:00', $sancion->vence_at->format('Y-m-d H:i:s'));
        $this->assertNull($usuario->fresh()->sancionActiva()?->levantada_at);
        Notification::assertSentTo($usuario, CuentaSuspendida::class, function (CuentaSuspendida $notification, array $channels) use ($usuario): bool {
            $datos = $notification->toArray($usuario);

            return $channels === ['database', 'mail']
                && $datos['tipo'] === 'sancion_usuario'
                && str_contains($datos['mensaje'], '15 días')
                && str_contains($datos['mensaje'], 'Devolución del equipo con mouse faltante.');
        });
    }

    public function test_temporarily_suspended_user_cannot_login_until_the_exact_expiry(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 17:30:00', config('app.timezone')));
        $usuario = $this->createUser();
        $venceAt = now(config('app.timezone'))->addDays(7);
        $this->createSanction($usuario, 'temporal', $venceAt, 7);

        $this->from(route('login'))
            ->post(route('login'), ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('7 días')
            ->assertSee('Prueba de sanción');

        $this->travelTo($venceAt);
        $this->post(route('login'), ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_permanent_sanction_blocks_login_and_an_existing_session_until_admin_lifts_it(): void
    {
        Notification::fake();
        $admin = $this->createAdministrator();
        $usuario = $this->createUser();
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post(route('users.sanciones.store', $usuario), [
                'tipo' => 'definitiva',
                'motivo' => 'Prueba de sanción definitiva.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $sancion = SancionUsuario::query()->sole();
        Notification::assertSentTo($usuario, CuentaSuspendida::class, function (CuentaSuspendida $notification, array $channels) use ($usuario): bool {
            $datos = $notification->toArray($usuario);

            return $channels === ['database', 'mail']
                && $datos['titulo'] === 'Cuenta suspendida definitivamente'
                && str_contains($datos['mensaje'], 'Prueba de sanción definitiva.');
        });
        Auth::logout();

        $this->from(route('login'))
            ->post(route('login'), ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('suspendida de forma definitiva')
            ->assertSee('Prueba de sanción');

        $this->actingAs($usuario)
            ->withSession(['two_factor_passed' => true])
            ->get(route('two-factor.show'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->patch(route('sanciones.levantar', $sancion))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($sancion->fresh()->levantada_at);
        Auth::logout();
        $this->post(route('login'), ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_active_sanction_blocks_api_access_as_well_as_web_routes(): void
    {
        $usuario = $this->createUser();
        $this->createSanction($usuario, 'definitiva');

        $this->actingAs($usuario, 'sanctum')
            ->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonFragment(['message' => 'Tu cuenta fue suspendida de forma definitiva hasta que Administración levante la sanción. Motivo: Prueba de sanción']);
    }

    public function test_report_sanction_keeps_reservation_and_report_audit_links(): void
    {
        $admin = $this->createAdministrator();
        $usuario = $this->createUser();
        $aula = Aula::create([
            'bloque' => 'Bloque A',
            'nombre' => 'LAB-SANCION',
            'capacidad' => 20,
            'estado' => 'activo',
        ]);
        $bloque = BloqueHorario::create([
            'nombre' => '10:00 - 12:00',
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'activo' => true,
        ]);
        $reserva = Reserva::create([
            'user_id' => $usuario->id,
            'aula_id' => $aula->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => today()->toDateString(),
            'estado' => 'devuelta',
            'motivo' => 'Práctica de laboratorio',
        ]);
        $informe = InformeUsoEquipo::create([
            'reserva_id' => $reserva->id,
            'resultado_revision' => 'con_novedad',
            'tipo_novedad' => 'faltante_perdida',
            'nivel_gravedad' => 'moderado',
            'componentes_novedad' => ['mouse'],
            'observaciones' => 'Mouse faltante.',
        ]);

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get(route('informes-uso.show', $informe))
            ->assertOk()
            ->assertSee('Sanción del solicitante')
            ->assertSee('Mouse faltante.');

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post(route('users.sanciones.store', $usuario), [
                'tipo' => 'definitiva',
                'motivo' => 'Faltante de componente según el informe.',
                'informe_uso_id' => $informe->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sanciones_usuario', [
            'user_id' => $usuario->id,
            'reserva_id' => $reserva->id,
            'informe_uso_equipo_id' => $informe->id,
            'tipo' => 'definitiva',
            'vence_at' => null,
        ]);
    }

    public function test_non_administrator_cannot_apply_a_sanction(): void
    {
        $usuario = $this->createUser();
        $celador = User::factory()->create(['estado' => 'activo']);
        $celador->assignRole(Role::firstOrCreate([
            'name' => 'Celador',
            'guard_name' => 'web',
        ]));

        $this->actingAs($celador)
            ->withSession(['two_factor_passed' => true])
            ->post(route('users.sanciones.store', $usuario), [
                'tipo' => 'definitiva',
                'motivo' => 'No autorizado.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('sanciones_usuario', 0);
    }

    public function test_administrator_cannot_sanction_their_own_account_and_receives_an_error(): void
    {
        Notification::fake();
        $admin = $this->createAdministrator();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->from(route('users.show', $admin))
            ->post(route('users.sanciones.store', $admin), [
                'tipo' => 'definitiva',
                'motivo' => 'Intento de auto-sanción.',
            ])
            ->assertRedirect(route('users.show', $admin))
            ->assertSessionHasErrors([
                'tipo' => 'No puedes suspender tu propia cuenta.',
            ]);

        $this->assertDatabaseCount('sanciones_usuario', 0);
        $this->assertAuthenticatedAs($admin);
        Notification::assertNothingSent();

        $this->get(route('users.show', $admin))
            ->assertOk()
            ->assertSee('No puedes suspender tu propia cuenta.');
    }

    public function test_administrator_user_profile_shows_sanction_controls_and_history_is_private(): void
    {
        $admin = $this->createAdministrator();
        $usuario = $this->createUser();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->get(route('users.show', $usuario))
            ->assertOk()
            ->assertSee('Sanciones de cuenta')
            ->assertSee('Sin sanción')
            ->assertSee('Baneo temporal')
            ->assertSee('value="sin_sancion" selected', false);

        $this->actingAs($usuario)
            ->withSession(['two_factor_passed' => true])
            ->get(route('users.show', $usuario))
            ->assertForbidden();
    }

    private function createAdministrator(): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $role = Role::firstOrCreate(['name' => 'Administracion', 'guard_name' => 'web']);
        $role->givePermissionTo(
            Permission::firstOrCreate(['name' => 'editar-usuarios', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'ver-usuarios', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'ver-entregas', 'guard_name' => 'web'])
        );

        $admin = User::factory()->create(['estado' => 'activo']);
        $admin->assignRole($role);

        return $admin;
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'email' => 'sancionado'.random_int(1000, 9999).'@example.test',
            'password' => 'password',
            'estado' => 'activo',
            'two_factor_enabled' => false,
        ]);
    }

    private function createSanction(
        User $usuario,
        string $tipo,
        ?Carbon $venceAt = null,
        ?int $dias = null
    ): SancionUsuario {
        return SancionUsuario::create([
            'user_id' => $usuario->id,
            'tipo' => $tipo,
            'dias' => $dias,
            'motivo' => 'Prueba de sanción',
            'aplicada_at' => now(config('app.timezone')),
            'vence_at' => $venceAt,
        ]);
    }
}
