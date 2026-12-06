<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SweetAlertNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_flash_is_rendered_with_sweetalert_without_bootstrap_alert_markup(): void
    {
        $user = User::factory()->create(['estado' => 'activo']);

        $this->actingAs($user)
            ->withSession([
                'two_factor_passed' => true,
                'success' => 'Integrante guardado correctamente.',
            ])
            ->get(route('configuracion.index'))
            ->assertOk()
            ->assertSee('Swal.fire', false)
            ->assertSee('Integrante guardado correctamente.')
            ->assertDontSee('class="alert alert-success"', false);
    }

    public function test_validation_errors_are_rendered_with_sweetalert_without_bootstrap_alert_markup(): void
    {
        $user = User::factory()->create(['estado' => 'activo']);
        $errors = (new ViewErrorBag())->put(
            'default',
            new MessageBag(['email' => 'El correo es obligatorio.'])
        );

        $this->actingAs($user)
            ->withSession([
                'two_factor_passed' => true,
                'errors' => $errors,
            ])
            ->get(route('configuracion.index'))
            ->assertOk()
            ->assertSee('Swal.fire', false)
            ->assertSee('Revisa los datos ingresados')
            ->assertSee('El correo es obligatorio.')
            ->assertDontSee('class="alert alert-danger"', false);
    }
}
