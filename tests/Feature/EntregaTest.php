<?php

namespace Tests\Feature;

use App\Models\Aula;
use App\Models\BloqueHorario;
use App\Models\Computador;
use App\Models\InformeUsoEquipo;
use App\Models\Reserva;
use App\Models\User;
use App\Notifications\ReservaEstadoActualizado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EntregaTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_blocks_availability_until_the_computer_is_returned(): void
    {
        Notification::fake();
        $staff = $this->createUserWithPermissions([
            'aprobar-reservas',
            'cancelar-reservas',
            'ver-entregas',
            'registrar-entregas',
            'registrar-devoluciones',
            'ver-disponibilidad',
        ]);
        $staff->assignRole(Role::firstOrCreate([
            'name' => 'Celador',
            'guard_name' => 'web',
        ]));
        $student = $this->createUserWithPermissions(['crear-reservas']);

        $aula = Aula::create([
            'bloque' => 'Bloque A',
            'nombre' => 'LAB-1',
            'capacidad' => 24,
            'estado' => 'activo',
        ]);
        $computador = Computador::create([
            'serial' => 'DELIVERY-01',
            'aula_id' => $aula->id,
            'tipo_equipo' => 'escritorio',
            'marca' => 'Dell',
            'modelo' => 'OptiPlex',
            'estado' => 'disponible',
            'condicion' => 'bueno',
        ]);
        $bloque = BloqueHorario::create([
            'nombre' => '10:00 - 12:00',
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'activo' => true,
        ]);
        $reserva = Reserva::create([
            'user_id' => $student->id,
            'computador_id' => $computador->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => today()->subDay()->toDateString(),
            'estado' => 'pendiente',
            'motivo' => 'Práctica de laboratorio',
            'clave_unica' => Reserva::claveEquipo($computador->id, today()->subDay()->toDateString(), $bloque->id),
        ]);

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->get(route('entregas.index'))
            ->assertOk()
            ->assertSee($student->email)
            ->assertSee($computador->serial)
            ->assertSee('Reservada');

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->from(route('entregas.index'))
            ->post(route('entregas.entregar', $reserva))
            ->assertRedirect(route('entregas.index'))
            ->assertSessionHas('success');

        $deliveryIndex = $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->get(route('entregas.index'))
            ->assertOk()
            ->assertSee($student->email)
            ->assertSee($computador->serial);
        $deliveryIndex->assertSee('En uso');

        $reserva->refresh();
        $computador->refresh();
        $this->assertSame('entregada', $reserva->estado);
        $this->assertNotNull($reserva->entregado_at);
        $this->assertSame('prestado', $computador->estado);
        Notification::assertSentTo(
            $student,
            ReservaEstadoActualizado::class,
            function (ReservaEstadoActualizado $notification, array $channels) use ($student): bool {
                $datos = $notification->toArray($student);

                return $channels === ['database', 'mail'] && $datos['tipo'] === 'entregada';
            }
        );

        $fechaDisponibilidad = today()->addDays(2)->toDateString();
        $rango = [
            'fecha_inicio' => $fechaDisponibilidad.'T10:00',
            'fecha_fin' => $fechaDisponibilidad.'T12:00',
        ];

        $this->get(route('disponibilidad.index', $rango))
            ->assertOk()
            ->assertDontSee($computador->serial);

        $this->actingAs($student)
            ->withSession(['two_factor_passed' => true])
            ->from(route('reservas.create'))
            ->post(route('reservas.store'), [
                'tipo' => 'equipo',
                'motivo' => 'Prueba de bloqueo por reserva activa',
                'fecha' => $fechaDisponibilidad,
                'bloque_horario_id' => $bloque->id,
                'computador_id' => $computador->id,
            ])
            ->assertRedirect(route('reservas.create'))
            ->assertSessionHasErrors('reserva');

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->from(route('entregas.index'))
            ->post(route('entregas.devolver', $reserva))
            ->assertRedirect(route('entregas.index'))
            ->assertSessionHas('success');

        $reserva->refresh();
        $computador->refresh();
        $this->assertSame('devuelta', $reserva->estado);
        $this->assertNotNull($reserva->devuelto_at);
        $this->assertNull($reserva->clave_unica);
        $this->assertSame('disponible', $computador->estado);
        $informe = $reserva->informeUso()->firstOrFail();
        $this->assertSame('completo_sin_novedades', $informe->resultado_revision);
        $this->assertNull($informe->componentes_novedad);
        $this->assertSame($staff->id, $informe->recibido_por_user_id);
        $this->assertSame($staff->id, $reserva->entregado_por_user_id);
        $this->assertSame('Práctica de laboratorio', $reserva->motivo);
        $this->assertDatabaseCount('informes_uso_equipo', 1);
        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->get(route('informes-uso.index', ['novedad' => 'sin_novedad']))
            ->assertOk()
            ->assertSee($computador->serial)
            ->assertSee($student->email);
        $this->get(route('informes-uso.show', $informe))
            ->assertOk()
            ->assertSee('Informe de Uso y Estado del Equipo')
            ->assertSee($computador->serial)
            ->assertSee('Práctica de laboratorio')
            ->assertSee('Completo sin novedades');
        Notification::assertSentTo(
            $student,
            ReservaEstadoActualizado::class,
            function (ReservaEstadoActualizado $notification, array $channels) use ($student): bool {
                $datos = $notification->toArray($student);

                return $channels === ['database', 'mail']
                    && $datos['tipo'] === 'devuelta'
                    && str_contains($datos['mensaje'], 'devolución');
            }
        );
        Notification::assertSentToTimes($student, ReservaEstadoActualizado::class, 2);

        $this->get(route('disponibilidad.index', $rango))
            ->assertOk()
            ->assertSee($computador->serial);
    }

    public function test_return_with_missing_mouse_creates_a_searchable_inspection_report(): void
    {
        Notification::fake();
        $staff = $this->createUserWithPermissions([
            'ver-entregas',
            'registrar-devoluciones',
        ]);
        $student = User::factory()->create([
            'name' => 'Inspection Report Student',
            'email' => 'inspection-report@example.test',
            'estado' => 'activo',
        ]);
        $aula = Aula::create([
            'bloque' => 'Bloque C',
            'nombre' => 'LAB-INSPECCION',
            'capacidad' => 24,
            'estado' => 'activo',
        ]);
        $computador = Computador::create([
            'serial' => 'MOUSE-REPORT-01',
            'aula_id' => $aula->id,
            'tipo_equipo' => 'escritorio',
            'marca' => 'Dell',
            'modelo' => 'OptiPlex',
            'estado' => 'prestado',
            'condicion' => 'bueno',
        ]);
        $bloque = BloqueHorario::create([
            'nombre' => '11:00 - 13:00',
            'hora_inicio' => '11:00',
            'hora_fin' => '13:00',
            'activo' => true,
        ]);
        $reserva = Reserva::create([
            'user_id' => $student->id,
            'computador_id' => $computador->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => today()->toDateString(),
            'estado' => 'entregada',
            'motivo' => 'Evaluación de periféricos',
            'entregado_at' => now()->subHour(),
            'entregado_por_user_id' => $staff->id,
            'clave_unica' => 'inspection-mouse-report',
        ]);

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->from(route('entregas.index'))
            ->post(route('entregas.devolver', $reserva), [
                '_return_reserva_id' => $reserva->id,
                'resultado_revision' => 'con_novedad',
                'tipo_novedad' => 'faltante_perdida',
                'nivel_gravedad' => 'moderado',
                'componentes_novedad' => ['mouse'],
                'observaciones' => 'Se recibe el equipo sin mouse.',
            ])
            ->assertRedirect(route('entregas.index'))
            ->assertSessionHas('success');

        $reserva->refresh();
        $informe = $reserva->informeUso()->firstOrFail();
        $this->assertSame('devuelta', $reserva->estado);
        $this->assertSame('con_novedad', $informe->resultado_revision);
        $this->assertSame('faltante_perdida', $informe->tipo_novedad);
        $this->assertSame('moderado', $informe->nivel_gravedad);
        $this->assertSame(['mouse'], $informe->componentes_novedad);
        $this->assertSame('Se recibe el equipo sin mouse.', $informe->observaciones);
        $this->assertFalse($informe->marcar_mantenimiento);
        $this->assertNotNull($reserva->devuelto_at);
        $this->assertDatabaseCount('informes_uso_equipo', 1);

        $this->get(route('informes-uso.index', [
            'search' => 'MOUSE-REPORT-01',
            'novedad' => 'con_novedad',
        ]))
            ->assertOk()
            ->assertSee($student->email)
            ->assertSee('Con novedad o faltante');
        $this->get(route('informes-uso.show', $informe))
            ->assertOk()
            ->assertSee('MOUSE-REPORT-01')
            ->assertSee('Faltante / Pérdida de componente')
            ->assertSee('Moderado (requiere reposición o revisión)')
            ->assertSee('Mouse')
            ->assertSee('Se recibe el equipo sin mouse.');
    }

    public function test_novelty_return_uses_components_for_desktop_laptop_and_classroom(): void
    {
        Notification::fake();
        $staff = $this->createUserWithPermissions([
            'registrar-devoluciones',
            'ver-entregas',
            'ver-disponibilidad',
        ]);
        $student = User::factory()->create(['estado' => 'activo']);
        $lab = Aula::create([
            'bloque' => 'Bloque D',
            'nombre' => 'LAB-EQUIPOS-NOVEDAD',
            'capacidad' => 28,
            'estado' => 'activo',
        ]);
        $classroom = Aula::create([
            'bloque' => 'Bloque E',
            'nombre' => 'AULA-NOVEDAD',
            'capacidad' => 35,
            'estado' => 'activo',
        ]);
        $block = BloqueHorario::create([
            'nombre' => '14:00 - 16:00',
            'hora_inicio' => '14:00',
            'hora_fin' => '16:00',
            'activo' => true,
        ]);
        $fecha = today()->addDay()->toDateString();
        $computerScenarios = [
            [
                'tipo_equipo' => 'escritorio',
                'serial' => 'NOV-DESKTOP-01',
                'componente' => 'cable_poder_video',
                'tipo_novedad' => 'faltante_perdida',
                'nivel_gravedad' => 'moderado',
                'marcar_mantenimiento' => false,
            ],
            [
                'tipo_equipo' => 'portatil',
                'serial' => 'NOV-LAPTOP-01',
                'componente' => 'bateria',
                'tipo_novedad' => 'dano_hardware',
                'nivel_gravedad' => 'critico',
                'marcar_mantenimiento' => true,
            ],
        ];

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->get(route('entregas.index'))
            ->assertOk()
            ->assertSee('data-component-group="escritorio"', false)
            ->assertSee('data-component-group="portatil"', false)
            ->assertSee('data-component-group="aula"', false)
            ->assertSee('Cable de poder / Video')
            ->assertSee('Cargador / Adaptador')
            ->assertSee('Equipos de cómputo del aula');

        foreach ($computerScenarios as $scenario) {
            $computer = Computador::create([
                'serial' => $scenario['serial'],
                'aula_id' => $lab->id,
                'tipo_equipo' => $scenario['tipo_equipo'],
                'marca' => 'Lenovo',
                'modelo' => 'ThinkCentre',
                'estado' => 'prestado',
                'condicion' => 'bueno',
            ]);
            $reserva = Reserva::create([
                'user_id' => $student->id,
                'computador_id' => $computer->id,
                'bloque_horario_id' => $block->id,
                'fecha' => $fecha,
                'estado' => 'entregada',
                'entregado_at' => now()->subHour(),
                'clave_unica' => 'novelty-'.$scenario['serial'],
            ]);

            $componentGroup = $scenario['tipo_equipo'] === 'portatil' ? 'portatil' : 'escritorio';
            $this->get(route('entregas.index'))
                ->assertOk()
                ->assertSee('data-reserva-id="'.$reserva->id.'"', false)
                ->assertSee('data-component-group="'.$componentGroup.'"', false);

            $this->post(route('entregas.devolver', $reserva), [
                'resultado_revision' => 'con_novedad',
                'tipo_novedad' => $scenario['tipo_novedad'],
                'nivel_gravedad' => $scenario['nivel_gravedad'],
                'componentes_novedad' => [$scenario['componente']],
                'observaciones' => 'Revisión técnica de '.$scenario['serial'].'.',
                'marcar_mantenimiento' => $scenario['marcar_mantenimiento'] ? '1' : '0',
            ])->assertRedirect(route('entregas.index'))
                ->assertSessionHas('success');

            $informe = $reserva->fresh()->informeUso;
            $this->assertSame([$scenario['componente']], $informe->componentes_novedad);
            $this->assertSame($scenario['tipo_novedad'], $informe->tipo_novedad);
            $this->assertSame($scenario['nivel_gravedad'], $informe->nivel_gravedad);
            $this->assertSame($scenario['marcar_mantenimiento'], $informe->marcar_mantenimiento);
            $this->get(route('informes-uso.show', $informe))
                ->assertOk()
                ->assertSee($computer->serial)
                ->assertSee(InformeUsoEquipo::TIPOS_NOVEDAD[$scenario['tipo_novedad']])
                ->assertSee(InformeUsoEquipo::NIVELES_GRAVEDAD[$scenario['nivel_gravedad']])
                ->assertSee(InformeUsoEquipo::ETIQUETAS_COMPONENTES[$scenario['componente']]);
            $this->assertDatabaseHas('computadores', [
                'id' => $computer->id,
                'estado' => $scenario['marcar_mantenimiento'] ? 'mantenimiento' : 'disponible',
            ]);
        }

        $classroomReservation = Reserva::create([
            'user_id' => $student->id,
            'aula_id' => $classroom->id,
            'bloque_horario_id' => $block->id,
            'fecha' => $fecha,
            'estado' => 'entregada',
            'entregado_at' => now()->subHour(),
            'clave_unica' => 'novelty-classroom',
        ]);

        $this->get(route('entregas.index'))
            ->assertOk()
            ->assertSee('data-reserva-id="'.$classroomReservation->id.'"', false)
            ->assertSee('data-component-group="aula"', false);

        $this->post(route('entregas.devolver', $classroomReservation), [
            'resultado_revision' => 'con_novedad',
            'tipo_novedad' => 'uso_indebido_software',
            'nivel_gravedad' => 'leve',
            'componentes_novedad' => ['video_beam_pantalla'],
            'observaciones' => 'El control del video beam presenta una configuración alterada.',
        ])->assertRedirect(route('entregas.index'))
            ->assertSessionHas('success');

        $classroomReport = $classroomReservation->fresh()->informeUso;
        $this->assertSame(['video_beam_pantalla'], $classroomReport->componentes_novedad);
        $this->assertSame('uso_indebido_software', $classroomReport->tipo_novedad);
        $this->assertSame('leve', $classroomReport->nivel_gravedad);
        $this->assertSame('activo', $classroom->fresh()->estado);

        $laptop = Computador::where('serial', 'NOV-LAPTOP-01')->firstOrFail();
        $this->get(route('disponibilidad.index', [
            'fecha_inicio' => $fecha.'T14:00',
            'fecha_fin' => $fecha.'T16:00',
        ]))
            ->assertOk()
            ->assertDontSee($laptop->serial);

        $this->get(route('informes-uso.show', $classroomReport))
            ->assertOk()
            ->assertSee('Aula · AULA-NOVEDAD')
            ->assertSee('Uso indebido / software')
            ->assertSee('Leve (equipo operativo)')
            ->assertSee('Video Beam / Pantalla');
    }

    public function test_delivery_index_searches_across_pages_and_keeps_global_counts(): void
    {
        $staff = $this->createUserWithPermissions(['ver-entregas']);
        $aula = Aula::create([
            'bloque' => 'Bloque A',
            'nombre' => 'LAB-ENTREGAS-PAGINACION',
            'capacidad' => 24,
            'estado' => 'activo',
        ]);
        $computer = Computador::create([
            'serial' => 'DELIVERY-PAGINATION-01',
            'aula_id' => $aula->id,
            'tipo_equipo' => 'escritorio',
            'marca' => 'Dell',
            'modelo' => 'OptiPlex',
            'estado' => 'prestado',
            'condicion' => 'bueno',
        ]);
        $block = BloqueHorario::create([
            'nombre' => '09:00 - 11:00',
            'hora_inicio' => '09:00',
            'hora_fin' => '11:00',
            'activo' => true,
        ]);
        $targetUser = User::factory()->create([
            'name' => 'Target Delivery Student',
            'email' => 'target-delivery@example.test',
            'estado' => 'activo',
        ]);

        Reserva::create([
            'user_id' => $targetUser->id,
            'computador_id' => $computer->id,
            'bloque_horario_id' => $block->id,
            'fecha' => today()->toDateString(),
            'estado' => 'entregada',
            'entregado_at' => now(),
            'clave_unica' => 'delivery-pagination-target',
        ]);

        for ($number = 1; $number <= 12; $number++) {
            $user = User::factory()->create(['estado' => 'activo']);
            Reserva::create([
                'user_id' => $user->id,
                'computador_id' => $computer->id,
                'bloque_horario_id' => $block->id,
                'fecha' => today()->addDays($number)->toDateString(),
                'estado' => 'entregada',
                'entregado_at' => now(),
                'clave_unica' => 'delivery-pagination-'.$number,
            ]);
        }

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->get(route('entregas.index'))
            ->assertOk()
            ->assertSee('Mostrando del 1 al 12 de 13 registros')
            ->assertSee('Por entregar')
            ->assertDontSee($targetUser->email);

        $this->get(route('entregas.index', ['search' => 'target-delivery@example.test']))
            ->assertOk()
            ->assertSee($targetUser->email)
            ->assertSee('Mostrando del 1 al 1 de 1 registros')
            ->assertSee('name="search" value="target-delivery@example.test"', false);
    }

    public function test_classroom_reservation_uses_the_same_delivery_and_return_lifecycle(): void
    {
        Notification::fake();
        $staff = $this->createUserWithPermissions([
            'ver-entregas',
            'registrar-entregas',
            'registrar-devoluciones',
        ]);
        $staff->assignRole(Role::firstOrCreate([
            'name' => 'Celador',
            'guard_name' => 'web',
        ]));
        $student = User::factory()->create(['estado' => 'activo']);
        $aula = Aula::create([
            'bloque' => 'Bloque B',
            'nombre' => 'LAB-AULA-ENTREGA',
            'capacidad' => 24,
            'estado' => 'activo',
        ]);
        $bloque = BloqueHorario::create([
            'nombre' => 'Bloque aula 10:00 - 12:00',
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'activo' => true,
        ]);
        $fecha = today()->addDay()->toDateString();
        $reserva = Reserva::create([
            'user_id' => $student->id,
            'aula_id' => $aula->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => $fecha,
            'estado' => 'pendiente',
            'clave_unica' => Reserva::claveAula($aula->id, $fecha, $bloque->id),
        ]);

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->get(route('entregas.index'))
            ->assertOk()
            ->assertSee('Aula completa · LAB-AULA-ENTREGA')
            ->assertSee('Reservada');

        $this->post(route('entregas.entregar', $reserva))
            ->assertRedirect(route('entregas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reservas', [
            'id' => $reserva->id,
            'estado' => 'entregada',
            'clave_unica' => Reserva::claveAula($aula->id, $fecha, $bloque->id),
        ]);
        $this->assertNotNull($reserva->fresh()->entregado_at);
        Notification::assertSentTo(
            $student,
            ReservaEstadoActualizado::class,
            fn (ReservaEstadoActualizado $notification): bool => $notification->toArray($student)['tipo'] === 'entregada'
        );

        $this->post(route('entregas.devolver', $reserva))
            ->assertRedirect(route('entregas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reservas', [
            'id' => $reserva->id,
            'estado' => 'devuelta',
            'clave_unica' => null,
        ]);
        $this->assertNotNull($reserva->fresh()->devuelto_at);
        Notification::assertSentTo(
            $student,
            ReservaEstadoActualizado::class,
            fn (ReservaEstadoActualizado $notification): bool => $notification->toArray($student)['tipo'] === 'devuelta'
        );
        $informe = $reserva->fresh()->informeUso;
        $this->assertNotNull($informe);
        $this->assertSame('completo_sin_novedades', $informe->resultado_revision);
        $this->get(route('informes-uso.show', $informe))
            ->assertOk()
            ->assertSee('Aula · LAB-AULA-ENTREGA')
            ->assertSee('Bloque B');
        Notification::assertSentToTimes($student, ReservaEstadoActualizado::class, 2);
    }

    public function test_delivery_index_orders_newer_reservations_before_schedule_dates(): void
    {
        $staff = $this->createUserWithPermissions(['ver-entregas']);
        $olderOwner = User::factory()->create(['estado' => 'activo']);
        $recentOwner = User::factory()->create(['estado' => 'activo']);
        $aula = Aula::create([
            'bloque' => 'Bloque A',
            'nombre' => 'LAB-ORDEN-RECIENTE',
            'capacidad' => 24,
            'estado' => 'activo',
        ]);
        $computer = Computador::create([
            'serial' => 'ORDEN-ANTIGUO-01',
            'aula_id' => $aula->id,
            'tipo_equipo' => 'escritorio',
            'marca' => 'Dell',
            'modelo' => 'OptiPlex',
            'estado' => 'disponible',
            'condicion' => 'bueno',
        ]);
        $bloque = BloqueHorario::create([
            'nombre' => 'Bloque de orden',
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'activo' => true,
        ]);
        $fechaAntigua = today()->addDays(3)->toDateString();
        $fechaReciente = today()->addDay()->toDateString();
        $olderReservation = Reserva::create([
            'user_id' => $olderOwner->id,
            'computador_id' => $computer->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => $fechaAntigua,
            'estado' => 'pendiente',
            'clave_unica' => 'delivery-order-old',
        ]);
        $recentReservation = Reserva::create([
            'user_id' => $recentOwner->id,
            'aula_id' => $aula->id,
            'bloque_horario_id' => $bloque->id,
            'fecha' => $fechaReciente,
            'estado' => 'pendiente',
            'clave_unica' => 'delivery-order-new',
        ]);
        $olderReservation->forceFill(['created_at' => now()->subDay()])->saveQuietly();
        $recentReservation->forceFill(['created_at' => now()])->saveQuietly();

        $this->actingAs($staff)
            ->withSession(['two_factor_passed' => true])
            ->get(route('entregas.index'))
            ->assertOk()
            ->assertSeeInOrder(['LAB-ORDEN-RECIENTE', 'ORDEN-ANTIGUO-01']);
    }

    private function createUserWithPermissions(array $permissionNames): User
    {
        $user = User::factory()->create(['estado' => 'activo']);

        foreach ($permissionNames as $permissionName) {
            $user->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        return $user;
    }
}
