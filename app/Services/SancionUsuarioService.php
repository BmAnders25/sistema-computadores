<?php

namespace App\Services;

use App\Models\SancionUsuario;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SancionUsuarioService
{
    public function aplicar(
        User $usuario,
        User $administrador,
        string $tipo,
        ?int $dias,
        string $motivo,
        ?int $informeUsoId = null,
        ?int $reservaId = null
    ): SancionUsuario {
        if (! in_array($tipo, ['temporal', 'definitiva'], true)) {
            throw ValidationException::withMessages([
                'tipo' => 'Selecciona un tipo de sanción válido.',
            ]);
        }

        if ($tipo === 'temporal' && ($dias === null || $dias < 1 || $dias > 3650)) {
            throw ValidationException::withMessages([
                'dias' => 'La duración temporal debe estar entre 1 y 3650 días.',
            ]);
        }

        if (trim($motivo) === '') {
            throw ValidationException::withMessages([
                'motivo' => 'El motivo de la sanción es obligatorio.',
            ]);
        }

        return DB::transaction(function () use ($usuario, $administrador, $tipo, $dias, $motivo, $informeUsoId, $reservaId) {
            User::query()->lockForUpdate()->findOrFail($usuario->id);

            if ($usuario->sanciones()->vigente()->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'tipo' => 'El usuario ya tiene una sanción vigente. Levántala antes de aplicar otra.',
                ]);
            }

            $aplicadaAt = Carbon::now(config('app.timezone'));

            return SancionUsuario::create([
                'user_id' => $usuario->id,
                'reserva_id' => $reservaId,
                'informe_uso_equipo_id' => $informeUsoId,
                'aplicada_por_user_id' => $administrador->id,
                'tipo' => $tipo,
                'dias' => $tipo === 'temporal' ? $dias : null,
                'motivo' => $motivo,
                'aplicada_at' => $aplicadaAt,
                'vence_at' => $tipo === 'temporal' ? $aplicadaAt->copy()->addDays((int) $dias) : null,
            ]);
        });
    }

    public function levantar(SancionUsuario $sancion, User $administrador): void
    {
        DB::transaction(function () use ($sancion, $administrador) {
            $sancion = SancionUsuario::query()->lockForUpdate()->findOrFail($sancion->id);

            if ($sancion->levantada_at !== null) {
                return;
            }

            $sancion->update([
                'levantada_por_user_id' => $administrador->id,
                'levantada_at' => Carbon::now(config('app.timezone')),
            ]);
        });
    }
}
