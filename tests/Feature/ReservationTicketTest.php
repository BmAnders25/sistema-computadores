<?php

namespace Tests\Feature;

use App\Models\Aula;
use App\Models\BloqueHorario;
use App\Models\Computador;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReservationTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_an_individual_printable_ticket_from_reservations(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00', config('app.timezone')));

        try {
            $user = $this->userWithReservationPermission();
            $reservation = $this->reservationFor($user);
            $expiresAt = Carbon::parse(
                $reservation->fecha->toDateString().' 12:00',
                config('app.timezone')
            )->addDays(30);
            $verificationUrl = URL::temporarySignedRoute(
                'tickets.reservas.validar',
                $expiresAt,
                ['reserva' => $reservation->getKey()]
            );

            $this->actingAs($user)
                ->withSession(['two_factor_passed' => true])
                ->get(route('reservas.index'))
                ->assertOk()
                ->assertSee(route('reservas.ticket', $reservation), false);

            $this->get(route('reservas.ticket', $reservation))
                ->assertOk()
                ->assertSee('<svg', false)
                ->assertSee('SRC-TICKET-SERIAL-01')
                ->assertSee('Reserva #'.$reservation->id)
                ->assertSee(e($verificationUrl), false);

            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('TICKET VÁLIDO')
                ->assertSee('SRC-TICKET-SERIAL-01');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_user_cannot_open_another_users_ticket(): void
    {
        $owner = $this->userWithReservationPermission();
        $otherUser = $this->userWithReservationPermission();
        $reservation = $this->reservationFor($owner);

        $this->actingAs($otherUser)
            ->withSession(['two_factor_passed' => true])
            ->get(route('reservas.ticket', $reservation))
            ->assertForbidden();
    }

    public function test_public_signed_validation_shows_current_status_without_personal_data(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00', 'America/Bogota'));

        try {
            $owner = $this->userWithReservationPermission();
            $reservation = $this->reservationFor($owner);
            $verificationUrl = URL::temporarySignedRoute(
                'tickets.reservas.validar',
                now('America/Bogota')->addDays(1),
                ['reserva' => $reservation->getKey()]
            );

            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('TICKET VÁLIDO')
                ->assertSee('Reservada')
                ->assertSee('Computador · Dell OptiPlex')
                ->assertSee('SRC-TICKET-SERIAL-01')
                ->assertDontSee($owner->name)
                ->assertDontSee($owner->email);

            $reservation->update(['estado' => 'entregada']);
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('TICKET VÁLIDO')
                ->assertSee('En uso');

            $reservation->update(['estado' => 'devuelta']);
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('TICKET YA UTILIZADO / FINALIZADO')
                ->assertSee('Devuelta');

            $reservation->update(['estado' => 'cancelada']);
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('TICKET CANCELADO / NO VÁLIDO')
                ->assertSee('Cancelada');

            $reservation->update(['estado' => 'no_show']);
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('RESERVA NO PRESENTADA / TICKET NO VÁLIDO')
                ->assertSee('No se presentó');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pending_ticket_expires_after_its_block_in_bogota_time_but_delivered_stays_active(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 12:01:00', 'America/Bogota'));

        try {
            $user = $this->userWithReservationPermission();
            $reservation = $this->reservationFor($user);
            $reservation->update(['fecha' => today('America/Bogota')->toDateString()]);
            $verificationUrl = URL::temporarySignedRoute(
                'tickets.reservas.validar',
                now('America/Bogota')->addDays(1),
                ['reserva' => $reservation->getKey()]
            );

            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('TICKET VENCIDO / FINALIZADO')
                ->assertSee('Reservada');

            $reservation->update(['estado' => 'entregada']);
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSee('TICKET VÁLIDO')
                ->assertSee('En uso');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_public_validation_rejects_expired_or_modified_signatures(): void
    {
        $owner = $this->userWithReservationPermission();
        $reservation = $this->reservationFor($owner);
        $expiredUrl = URL::temporarySignedRoute(
            'tickets.reservas.validar',
            now(config('app.timezone'))->subMinute(),
            ['reserva' => $reservation->getKey()]
        );

        $this->get($expiredUrl)->assertForbidden();

        $validUrl = URL::temporarySignedRoute(
            'tickets.reservas.validar',
            now(config('app.timezone'))->addDay(),
            ['reserva' => $reservation->getKey()]
        );
        $modifiedUrl = preg_replace('/signature=[^&]+/', 'signature=modified', $validUrl);

        $this->get($modifiedUrl)->assertForbidden();
    }

    public function test_classroom_ticket_shows_room_details_without_a_computer_serial(): void
    {
        $user = $this->userWithReservationPermission();
        $room = Aula::create([
            'bloque' => 'Bloque B',
            'nombre' => 'AULA-TICKET-01',
            'capacidad' => 28,
            'estado' => 'activo',
        ]);
        $block = BloqueHorario::create([
            'nombre' => 'Bloque de aula',
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'activo' => true,
        ]);
        $reservation = Reserva::create([
            'user_id' => $user->id,
            'aula_id' => $room->id,
            'bloque_horario_id' => $block->id,
            'fecha' => today()->addDay()->toDateString(),
            'estado' => 'pendiente',
            'clave_unica' => Reserva::claveAula($room->id, today()->addDay()->toDateString(), $block->id),
        ]);

        $expiresAt = Carbon::parse(
            $reservation->fecha->toDateString().' 12:00',
            config('app.timezone')
        )->addDays(30);
        $verificationUrl = URL::temporarySignedRoute(
            'tickets.reservas.validar',
            $expiresAt,
            ['reserva' => $reservation->getKey()]
        );

        $this->actingAs($user)
            ->withSession(['two_factor_passed' => true])
            ->get(route('reservas.ticket', $reservation))
            ->assertOk()
            ->assertSee('AULA-TICKET-01')
            ->assertSee('Bloque B')
            ->assertDontSee('Serial del computador')
            ->assertSee(e($verificationUrl), false);

        $this->get($verificationUrl)
            ->assertOk()
            ->assertSee('TICKET VÁLIDO')
            ->assertSee('Aula · AULA-TICKET-01')
            ->assertSee('Bloque B');
    }

    private function userWithReservationPermission(): User
    {
        $user = User::factory()->create(['estado' => 'activo']);
        $user->givePermissionTo(Permission::firstOrCreate([
            'name' => 'ver-reservas',
            'guard_name' => 'web',
        ]));

        return $user;
    }

    private function reservationFor(User $user): Reserva
    {
        $room = Aula::create([
            'bloque' => 'Bloque A',
            'nombre' => 'LAB-TICKET-01',
            'capacidad' => 24,
            'estado' => 'activo',
        ]);
        $computer = Computador::create([
            'serial' => 'SRC-TICKET-SERIAL-01',
            'aula_id' => $room->id,
            'tipo_equipo' => 'escritorio',
            'marca' => 'Dell',
            'modelo' => 'OptiPlex',
            'estado' => 'disponible',
            'condicion' => 'bueno',
        ]);
        $block = BloqueHorario::create([
            'nombre' => 'Bloque de ticket',
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'activo' => true,
        ]);
        $date = today()->addDay()->toDateString();

        return Reserva::create([
            'user_id' => $user->id,
            'computador_id' => $computer->id,
            'bloque_horario_id' => $block->id,
            'fecha' => $date,
            'estado' => 'pendiente',
            'clave_unica' => Reserva::claveEquipo($computer->id, $date, $block->id),
        ]);
    }
}
