<?php

namespace App\Http\Controllers;

use App\Models\InformeUsoEquipo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InformeUsoController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:ver-entregas');
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
            'search' => ['nullable', 'string', 'max:150'],
            'novedad' => ['nullable', 'in:todos,sin_novedad,con_novedad'],
        ]);

        $query = InformeUsoEquipo::query()->with([
            'reserva.user.roles',
            'reserva.aula',
            'reserva.computador.aula',
            'reserva.bloque',
            'reserva.entregadoPor.roles',
            'recibidoPor.roles',
        ]);

        if (! empty($filters['fecha_desde'])) {
            $query->whereHas('reserva', fn (Builder $reserva) => $reserva->whereDate('devuelto_at', '>=', $filters['fecha_desde']));
        }

        if (! empty($filters['fecha_hasta'])) {
            $query->whereHas('reserva', fn (Builder $reserva) => $reserva->whereDate('devuelto_at', '<=', $filters['fecha_hasta']));
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $like = '%'.$search.'%';
            $query->whereHas('reserva', function (Builder $reserva) use ($search, $like) {
                $reserva->whereHas('user', fn (Builder $user) => $user
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like))
                    ->orWhereHas('computador', fn (Builder $computador) => $computador
                        ->where('serial', 'like', $like)
                        ->orWhere('marca', 'like', $like)
                        ->orWhere('modelo', 'like', $like)
                        ->orWhereHas('aula', fn (Builder $aula) => $aula
                            ->where('nombre', 'like', $like)
                            ->orWhere('bloque', 'like', $like)))
                    ->orWhereHas('aula', fn (Builder $aula) => $aula
                        ->where('nombre', 'like', $like)
                        ->orWhere('bloque', 'like', $like))
                    ->orWhere('motivo', 'like', $like);

                if (ctype_digit($search)) {
                    $reserva->orWhereKey((int) $search);
                }
            });
        }

        if (($filters['novedad'] ?? 'todos') === 'sin_novedad') {
            $query->where('resultado_revision', 'completo_sin_novedades');
        } elseif (($filters['novedad'] ?? 'todos') === 'con_novedad') {
            $query->where('resultado_revision', 'con_novedad');
        }

        $informes = $query->latest('created_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('informes-uso.index', compact('informes'));
    }

    public function show(InformeUsoEquipo $informeUso): View
    {
        $informeUso->load([
            'reserva.user.roles',
            'reserva.user.sanciones.aplicadaPor.roles',
            'reserva.user.sanciones.levantadaPor.roles',
            'reserva.aula',
            'reserva.computador.aula',
            'reserva.bloque',
            'reserva.entregadoPor.roles',
            'recibidoPor.roles',
        ]);

        $sancionActiva = $informeUso->reserva->user?->sancionActiva();

        return view('informes-uso.show', compact('informeUso', 'sancionActiva'));
    }
}
