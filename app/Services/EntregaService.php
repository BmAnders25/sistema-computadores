<?php

namespace App\Services;

use App\Models\Aula;
use App\Models\Computador;
use App\Models\InformeUsoEquipo;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EntregaService
{
    public function registrarEntrega(Reserva $reserva, User $actor): void
    {
        DB::transaction(function () use ($reserva, $actor) {
            $reserva = Reserva::query()->lockForUpdate()->findOrFail($reserva->id);

            if ($reserva->estado !== 'pendiente') {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se pueden registrar entregas de reservas pendientes.',
                ]);
            }

            $this->validarRecurso($reserva);

            if ($reserva->computador_id) {
                $computador = Computador::query()->lockForUpdate()->findOrFail($reserva->computador_id);

                if ($computador->estado !== 'disponible') {
                    throw ValidationException::withMessages([
                        'reserva' => 'El computador no está disponible para registrar esta entrega.',
                    ]);
                }

                $computador->update(['estado' => 'prestado']);
            }

            $reserva->update([
                'estado' => 'entregada',
                'entregado_at' => now(),
                'entregado_por_user_id' => $actor->id,
            ]);
        });
    }

    public function registrarDevolucion(Reserva $reserva, User $actor, array $inspeccion = []): void
    {
        DB::transaction(function () use ($reserva, $actor, $inspeccion) {
            $reserva = Reserva::query()->lockForUpdate()->findOrFail($reserva->id);

            if ($reserva->estado !== 'entregada') {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se pueden registrar devoluciones de reservas en uso.',
                ]);
            }

            $this->validarRecurso($reserva);
            $inspeccion = $this->normalizarInspeccion($reserva, $inspeccion);

            InformeUsoEquipo::create([
                'reserva_id' => $reserva->id,
                'recibido_por_user_id' => $actor->id,
                ...$inspeccion,
            ]);

            $reserva->update([
                'estado' => 'devuelta',
                'entregado_at' => $reserva->entregado_at ?? now(),
                'devuelto_at' => now(),
                'clave_unica' => null,
            ]);

            if ($reserva->computador_id) {
                $computador = Computador::query()->lockForUpdate()->findOrFail($reserva->computador_id);

                if ($inspeccion['marcar_mantenimiento']) {
                    $computador->update(['estado' => 'mantenimiento']);
                } elseif ($computador->estado === 'prestado') {
                    $computador->update(['estado' => 'disponible']);
                }
            } elseif ($inspeccion['marcar_mantenimiento']) {
                Aula::query()->lockForUpdate()->findOrFail($reserva->aula_id)
                    ->update(['estado' => 'mantenimiento']);
            }
        });
    }

    private function normalizarInspeccion(Reserva $reserva, array $inspeccion): array
    {
        $resultado = $inspeccion['resultado_revision'] ?? 'completo_sin_novedades';
        if (! in_array($resultado, ['completo_sin_novedades', 'con_novedad'], true)) {
            throw ValidationException::withMessages([
                'resultado_revision' => 'Selecciona un resultado de revisión válido.',
            ]);
        }

        if ($resultado === 'completo_sin_novedades') {
            return [
                'resultado_revision' => $resultado,
                'tipo_novedad' => null,
                'nivel_gravedad' => null,
                'componentes_novedad' => null,
                'observaciones' => null,
                'marcar_mantenimiento' => false,
            ];
        }

        $tipoNovedad = $inspeccion['tipo_novedad'] ?? null;
        if (! is_string($tipoNovedad) || ! array_key_exists($tipoNovedad, InformeUsoEquipo::TIPOS_NOVEDAD)) {
            throw ValidationException::withMessages([
                'tipo_novedad' => 'Selecciona un tipo de novedad válido.',
            ]);
        }

        $nivelGravedad = $inspeccion['nivel_gravedad'] ?? null;
        if (! is_string($nivelGravedad) || ! array_key_exists($nivelGravedad, InformeUsoEquipo::NIVELES_GRAVEDAD)) {
            throw ValidationException::withMessages([
                'nivel_gravedad' => 'Selecciona el nivel de gravedad.',
            ]);
        }

        $componentes = $inspeccion['componentes_novedad'] ?? [];
        if (! is_array($componentes)) {
            throw ValidationException::withMessages([
                'componentes_novedad' => 'Selecciona los componentes con novedad.',
            ]);
        }

        $tipoComponente = InformeUsoEquipo::tipoComponenteParaReserva($reserva);
        $componentesPermitidos = InformeUsoEquipo::COMPONENTES_POR_TIPO[$tipoComponente];
        if (! $componentes || array_filter($componentes, fn ($componente) => ! is_string($componente) || ! in_array($componente, $componentesPermitidos, true))) {
            throw ValidationException::withMessages([
                'componentes_novedad' => 'Selecciona al menos un componente válido para este recurso.',
            ]);
        }

        $componentes = array_values(array_unique($componentes));
        $observaciones = trim((string) ($inspeccion['observaciones'] ?? ''));
        if ($observaciones === '') {
            throw ValidationException::withMessages([
                'observaciones' => 'Describe detalladamente la novedad.',
            ]);
        }

        return [
            'resultado_revision' => $resultado,
            'tipo_novedad' => $tipoNovedad,
            'nivel_gravedad' => $nivelGravedad,
            'componentes_novedad' => $componentes,
            'observaciones' => $observaciones,
            'marcar_mantenimiento' => in_array($inspeccion['marcar_mantenimiento'] ?? false, [true, 1, '1'], true),
        ];
    }

    private function validarRecurso(Reserva $reserva): void
    {
        if (($reserva->computador_id === null) === ($reserva->aula_id === null)) {
            throw ValidationException::withMessages([
                'reserva' => 'La reserva debe corresponder a un computador o a un aula.',
            ]);
        }
    }
}
