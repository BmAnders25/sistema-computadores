<?php

namespace App\Http\Controllers;

use App\Models\InformeUsoEquipo;
use App\Models\SancionUsuario;
use App\Models\User;
use App\Notifications\CuentaSuspendida;
use App\Services\SancionUsuarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SancionUsuarioController extends Controller
{
    public function __construct(private SancionUsuarioService $sancionUsuarioService)
    {
        $this->middleware(['role:Administracion', 'permission:editar-usuarios']);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:sin_sancion,temporal,definitiva'],
            'dias' => ['required_if:tipo,temporal', 'nullable', 'integer', 'min:1', 'max:3650'],
            'motivo' => ['required_unless:tipo,sin_sancion', 'nullable', 'string', 'max:2000'],
            'informe_uso_id' => ['nullable', 'integer', 'exists:informes_uso_equipo,id'],
        ]);

        if ($datos['tipo'] === 'sin_sancion') {
            return back()->with('status', 'No se aplicó ninguna sanción.');
        }

        if ($user->is(auth()->user())) {
            throw ValidationException::withMessages([
                'tipo' => 'No puedes suspender tu propia cuenta.',
            ]);
        }

        $informe = isset($datos['informe_uso_id'])
            ? InformeUsoEquipo::with('reserva')->findOrFail($datos['informe_uso_id'])
            : null;

        if ($informe && (int) $informe->reserva->user_id !== (int) $user->id) {
            throw ValidationException::withMessages([
                'informe_uso_id' => 'El informe seleccionado no corresponde a este usuario.',
            ]);
        }

        $sancion = $this->sancionUsuarioService->aplicar(
            $user,
            $request->user(),
            $datos['tipo'],
            isset($datos['dias']) ? (int) $datos['dias'] : null,
            trim($datos['motivo']),
            $informe?->id,
            $informe?->reserva_id
        );

        $user->notify(new CuentaSuspendida($sancion));

        return back()->with('success', 'La sanción fue aplicada y notificada al usuario.');
    }

    public function levantar(Request $request, SancionUsuario $sancion): RedirectResponse
    {
        $this->sancionUsuarioService->levantar($sancion, $request->user());

        return back()->with('success', 'La sanción fue levantada. El usuario puede volver a iniciar sesión.');
    }
}
