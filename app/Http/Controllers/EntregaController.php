<?php

namespace App\Http\Controllers;

use App\Models\InformeUsoEquipo;
use App\Models\Reserva;
use App\Services\EntregaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EntregaController extends Controller
{
    public function __construct(private EntregaService $entregaService)
    {
        $this->middleware('permission:ver-entregas', ['only' => ['index']]);
        $this->middleware('permission:registrar-entregas', ['only' => ['registrarEntrega']]);
        $this->middleware('permission:registrar-devoluciones', ['only' => ['registrarDevolucion']]);
    }

    public function index(Request $request): View
    {
        $baseQuery = Reserva::query()
            ->whereIn('estado', ['pendiente', 'entregada', 'devuelta']);

        $totalReservas = (clone $baseQuery)->count();
        $porEntregar = (clone $baseQuery)->where('estado', 'pendiente')->count();
        $enUso = (clone $baseQuery)->where('estado', 'entregada')->count();
        $finalizadas = (clone $baseQuery)->where('estado', 'devuelta')->count();

        $query = clone $baseQuery;
        $estado = $request->query('estado');
        if ($estado === 'pendiente' || $estado === 'entregada') {
            $query->where('estado', $estado);
        } elseif ($estado === 'finalizadas') {
            $query->where('estado', 'devuelta');
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($query) use ($like) {
                $query->whereHas('user', function ($users) use ($like) {
                    $users->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })->orWhereHas('computador', function ($computadores) use ($like) {
                    $computadores->where('marca', 'like', $like)
                        ->orWhere('modelo', 'like', $like)
                        ->orWhere('serial', 'like', $like)
                        ->orWhereHas('aula', function ($aulas) use ($like) {
                            $aulas->where('nombre', 'like', $like)
                                ->orWhere('bloque', 'like', $like);
                        });
                })->orWhereHas('aula', function ($aulas) use ($like) {
                    $aulas->where('nombre', 'like', $like)
                        ->orWhere('bloque', 'like', $like);
                });
            });
        }

        $reservas = $query->with(['user', 'aula', 'computador.aula', 'bloque', 'informeUso'])
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->catalogPerPage($request))
            ->withQueryString();

        return view('entregas.index', compact(
            'reservas',
            'totalReservas',
            'porEntregar',
            'enUso',
            'finalizadas'
        ));
    }

    public function registrarEntrega(Request $request, Reserva $reserva): RedirectResponse
    {
        $this->entregaService->registrarEntrega($reserva, $request->user());

        return back()->with('success', 'Entrega registrada correctamente.');
    }

    public function registrarDevolucion(Request $request, Reserva $reserva): RedirectResponse
    {
        $tipoComponente = InformeUsoEquipo::tipoComponenteParaReserva($reserva);
        $componentesPermitidos = InformeUsoEquipo::COMPONENTES_POR_TIPO[$tipoComponente];
        $inspeccion = $request->validate([
            'resultado_revision' => ['nullable', Rule::in(['completo_sin_novedades', 'con_novedad'])],
            'tipo_novedad' => ['required_if:resultado_revision,con_novedad', Rule::in(array_keys(InformeUsoEquipo::TIPOS_NOVEDAD))],
            'nivel_gravedad' => ['required_if:resultado_revision,con_novedad', Rule::in(array_keys(InformeUsoEquipo::NIVELES_GRAVEDAD))],
            'componentes_novedad' => ['required_if:resultado_revision,con_novedad', 'array', 'min:1'],
            'componentes_novedad.*' => ['string', Rule::in($componentesPermitidos)],
            'observaciones' => ['required_if:resultado_revision,con_novedad', 'nullable', 'string', 'max:2000'],
            'marcar_mantenimiento' => ['nullable', 'boolean'],
        ]);
        $this->entregaService->registrarDevolucion($reserva, $request->user(), $inspeccion);

        return back()->with('success', 'Devolución registrada correctamente.');
    }
}
