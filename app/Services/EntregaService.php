<?php

namespace App\Services;

use App\Models\Computador;
use App\Models\Reserva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EntregaService
{
    public function registrarEntrega(Reserva $reserva): void
    {
        DB::transaction(function () use ($reserva) {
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
            ]);
        });
    }

    public function registrarDevolucion(Reserva $reserva): void
    {
        DB::transaction(function () use ($reserva) {
            $reserva = Reserva::query()->lockForUpdate()->findOrFail($reserva->id);

            if ($reserva->estado !== 'entregada') {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se pueden registrar devoluciones de reservas en uso.',
                ]);
            }

            $this->validarRecurso($reserva);

            $reserva->update([
                'estado' => 'devuelta',
                'entregado_at' => $reserva->entregado_at ?? now(),
                'devuelto_at' => now(),
                'clave_unica' => null,
            ]);

            if ($reserva->computador_id) {
                $computador = Computador::query()->lockForUpdate()->findOrFail($reserva->computador_id);

                if ($computador->estado === 'prestado') {
                    $computador->update(['estado' => 'disponible']);
                }
            }
        });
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
