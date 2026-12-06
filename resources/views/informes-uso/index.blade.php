@extends('adminlte::page')

@section('title', 'Informes de uso y estado')

@section('content_header')
    <x-src-page-hero
        eyebrow="Trazabilidad de recursos"
        title="Informes de uso y estado"
        description="Consulta las inspecciones registradas al devolver computadores y aulas."
        icon="fas fa-clipboard-list" />
@stop

@section('content')
    <style>
        .src-usage-reports {
            display: grid;
            gap: 1rem;
        }
        .src-usage-report-filters,
        .src-usage-report-table-wrap {
            background: #fff;
            border: 1px solid #e8e1e1;
            border-radius: 0.9rem;
            box-shadow: 0 7px 22px rgba(49, 18, 20, 0.06);
            padding: 1rem;
        }
        .src-usage-report-filters {
            align-items: end;
            display: grid;
            gap: 0.75rem;
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }
        .src-usage-report-filters label {
            color: #475569;
            display: grid;
            font-size: 0.78rem;
            font-weight: 700;
            gap: 0.3rem;
        }
        .src-usage-report-filters .form-control {
            min-width: 0;
        }
        .src-usage-filter-actions {
            display: flex;
            gap: 0.45rem;
        }
        .src-usage-filter-actions button,
        .src-usage-filter-actions a {
            align-items: center;
            border-radius: 0.5rem;
            display: inline-flex;
            font-size: 0.78rem;
            font-weight: 750;
            justify-content: center;
            min-height: 38px;
            padding: 0.45rem 0.7rem;
            text-decoration: none;
        }
        .src-usage-filter-actions button {
            background: #9e1b24;
            border: 1px solid #9e1b24;
            color: #fff;
        }
        .src-usage-filter-actions a {
            border: 1px solid #d5c6c7;
            color: #596677;
        }
        .src-usage-report-table {
            margin: 0;
            min-width: 760px;
        }
        .src-usage-report-table thead th {
            background: #fbf7f7;
            border-top: 0;
            color: #5b3033;
            font-size: 0.74rem;
            text-transform: uppercase;
        }
        .src-usage-report-table td {
            vertical-align: middle;
        }
        .src-usage-report-table small {
            color: #778191;
            display: block;
        }
        .src-usage-report-status {
            border-radius: 999px;
            display: inline-flex;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 0.34rem 0.58rem;
            white-space: nowrap;
        }
        .src-usage-report-status.is-clear {
            background: #e7f6ed;
            color: #176b36;
        }
        .src-usage-report-status.has-issue {
            background: #fff0e3;
            color: #995111;
        }
        .src-usage-report-open {
            color: #8e1921;
            font-weight: 750;
            text-decoration: underline;
        }
        @media (max-width: 991.98px) {
            .src-usage-report-filters {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 575.98px) {
            .src-usage-report-filters {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>

    <main class="src-usage-reports">
        <form class="src-usage-report-filters" method="GET" action="{{ route('informes-uso.index') }}" aria-label="Filtrar informes">
            <label>
                Desde la fecha de devolución
                <input class="form-control" type="date" name="fecha_desde" value="{{ request('fecha_desde') }}">
            </label>
            <label>
                Hasta la fecha de devolución
                <input class="form-control" type="date" name="fecha_hasta" value="{{ request('fecha_hasta') }}">
            </label>
            <label>
                Serial, equipo o usuario
                <input class="form-control" type="search" name="search" value="{{ request('search') }}" maxlength="150" placeholder="Buscar...">
            </label>
            <label>
                Estado de revisión
                <select class="form-control" name="novedad">
                    <option value="todos" @selected(request('novedad', 'todos') === 'todos')>Todos</option>
                    <option value="sin_novedad" @selected(request('novedad') === 'sin_novedad')>Sin novedades</option>
                    <option value="con_novedad" @selected(request('novedad') === 'con_novedad')>Con novedad</option>
                </select>
            </label>
            <div class="src-usage-filter-actions">
                <button type="submit"><i class="fas fa-filter mr-1" aria-hidden="true"></i> Filtrar</button>
                <a href="{{ route('informes-uso.index') }}">Limpiar</a>
            </div>
        </form>

        <section class="src-usage-report-table-wrap" aria-label="Historial de informes">
            <div class="table-responsive">
                <table class="table src-usage-report-table">
                    <thead>
                        <tr>
                            <th>Informe / Reserva</th>
                            <th>Fecha de devolución</th>
                            <th>Recurso</th>
                            <th>Usuario</th>
                            <th>Revisión</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($informes as $informe)
                            @php
                                $reserva = $informe->reserva;
                                $computador = $reserva->computador;
                                $nombreRecurso = $computador
                                    ? trim(($computador->marca ?? '').' '.($computador->modelo ?? ''))
                                    : ($reserva->aula->nombre ?? 'Aula completa');
                                $fechaDevolucion = $reserva->devuelto_at?->locale('es')->translatedFormat('d M Y · H:i');
                            @endphp
                            <tr>
                                <td>
                                    <strong>INF-{{ $informe->created_at?->format('Y') }}-{{ str_pad((string) $informe->id, 4, '0', STR_PAD_LEFT) }}</strong>
                                    <small>Reserva #{{ $reserva->id }}</small>
                                </td>
                                <td>{{ $fechaDevolucion ?? 'No registrada' }}</td>
                                <td>
                                    <strong>{{ $nombreRecurso ?: 'Computador' }}</strong>
                                    <small>{{ $computador?->serial ?? ($reserva->aula->bloque ?? 'Aula reservada') }}</small>
                                </td>
                                <td>
                                    <strong>{{ $reserva->user->name ?? 'Usuario no disponible' }}</strong>
                                    <small>{{ $reserva->user->email ?? '' }}</small>
                                </td>
                                <td>
                                    <span class="src-usage-report-status {{ $informe->resultado_revision === 'con_novedad' ? 'has-issue' : 'is-clear' }}">
                                        {{ $informe->resultado_etiqueta }}
                                    </span>
                                    @if ($informe->resultado_revision === 'con_novedad')
                                        <small>{{ $informe->tipo_novedad_etiqueta }} · {{ $informe->nivel_gravedad_etiqueta }}</small>
                                    @endif
                                </td>
                                <td><a class="src-usage-report-open" href="{{ route('informes-uso.show', $informe) }}">Ver informe</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-5 text-center text-muted">No hay informes para los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-src-pagination :items="$informes" />
        </section>
    </main>
@stop
