@extends('adminlte::page')

@section('title', 'Entregas y devoluciones')

@section('content_header')
    <x-src-page-hero
        eyebrow="Control de reservas"
        title="Entregas y devoluciones"
        description="Registra la entrega y devolución de computadores y aulas reservadas."
        icon="fas fa-hand-holding" />
@stop

@section('content')
    <style>
        .src-delivery-report-link {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 0.9rem;
        }
        .src-delivery-report-link a,
        .src-delivery-report-view {
            align-items: center;
            border: 1px solid #9e1b24;
            border-radius: 0.55rem;
            color: #8e1921;
            display: inline-flex;
            font-size: 0.78rem;
            font-weight: 750;
            gap: 0.4rem;
            padding: 0.5rem 0.75rem;
            text-decoration: none;
        }
        .src-delivery-report-link a:hover,
        .src-delivery-report-view:hover {
            background: #9e1b24;
            color: #fff;
        }
        .src-return-actions {
            display: grid;
            gap: 0.4rem;
            min-width: 205px;
        }
        .src-return-actions form {
            margin: 0;
        }
        .src-return-quick,
        .src-return-open-modal {
            border-radius: 0.5rem;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 750;
            line-height: 1.3;
            padding: 0.55rem 0.65rem;
            width: 100%;
        }
        .src-return-quick {
            background: #15977c;
            border: 1px solid #15977c;
            color: #fff;
        }
        .src-return-quick:hover {
            background: #107a65;
            border-color: #107a65;
        }
        .src-return-open-modal {
            background: #fff;
            border: 1px solid #9e1b24;
            color: #8e1921;
        }
        .src-return-open-modal:hover {
            background: #fff6f6;
        }
        .src-return-modal[hidden],
        .src-return-component-group[hidden] {
            display: none !important;
        }
        .src-return-modal {
            align-items: center;
            background: rgba(25, 16, 17, 0.68);
            display: flex;
            inset: 0;
            justify-content: center;
            padding: 1rem;
            position: fixed;
            z-index: 1200;
        }
        .src-return-dialog {
            background: #fff;
            border: 1px solid #eadfe0;
            border-radius: 0.9rem;
            box-shadow: 0 24px 70px rgba(20, 10, 11, 0.3);
            max-height: min(92vh, 900px);
            max-width: 900px;
            overflow-y: auto;
            width: 100%;
        }
        .src-return-modal-header {
            align-items: center;
            background: linear-gradient(110deg, #7b1e24, #9e1b24);
            color: #fff;
            display: flex;
            gap: 0.9rem;
            padding: 0.9rem 1.1rem;
            position: sticky;
            top: 0;
            z-index: 1;
        }
        .src-return-modal-header img {
            background: #fff;
            border-radius: 0.4rem;
            height: 56px;
            object-fit: contain;
            padding: 0.15rem;
            width: 46px;
        }
        .src-return-modal-heading {
            flex: 1;
            text-align: center;
        }
        .src-return-modal-heading h2 {
            font-size: 1.15rem;
            font-weight: 850;
            margin: 0;
        }
        .src-return-modal-heading p {
            font-size: 0.8rem;
            margin: 0.12rem 0 0;
            opacity: 0.88;
        }
        .src-return-modal-close {
            background: transparent;
            border: 0;
            color: #fff;
            font-size: 1.4rem;
            line-height: 1;
            padding: 0.4rem;
        }
        .src-return-modal-body {
            display: grid;
            gap: 1rem;
            padding: 1rem 1.1rem;
        }
        .src-return-context {
            background: #f5f5f6;
            border: 1px solid #e3e3e5;
            border-radius: 0.6rem;
            display: grid;
            gap: 0.65rem;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            padding: 0.75rem;
        }
        .src-return-context-item {
            min-width: 0;
        }
        .src-return-context-item span {
            color: #657080;
            display: block;
            font-size: 0.68rem;
            font-weight: 750;
            text-transform: uppercase;
        }
        .src-return-context-item strong {
            display: block;
            font-size: 0.78rem;
            overflow-wrap: anywhere;
        }
        .src-return-section {
            border: 0;
            margin: 0;
            min-width: 0;
            padding: 0;
        }
        .src-return-section legend,
        .src-return-section-title {
            color: #303846;
            font-size: 0.82rem;
            font-weight: 850;
            margin-bottom: 0.45rem;
        }
        .src-return-type-options {
            display: grid;
            gap: 0.45rem;
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
        .src-return-type-option {
            align-items: center;
            background: #fff;
            border: 1px solid #d6d9df;
            border-radius: 0.5rem;
            color: #303846;
            cursor: pointer;
            display: flex;
            font-size: 0.73rem;
            gap: 0.4rem;
            min-height: 42px;
            padding: 0.45rem 0.55rem;
        }
        .src-return-type-option:has(input:checked) {
            background: #fff4f4;
            border-color: #9e1b24;
            color: #7b1e24;
        }
        .src-return-type-option input,
        .src-return-component input {
            accent-color: #9e1b24;
            flex: 0 0 auto;
        }
        .src-return-component-group {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }
        .src-return-component {
            align-items: center;
            background: #f1f2f4;
            border: 1px solid #e0e2e6;
            border-radius: 999px;
            color: #303846;
            cursor: pointer;
            display: inline-flex;
            font-size: 0.74rem;
            gap: 0.35rem;
            padding: 0.4rem 0.65rem;
        }
        .src-return-component:has(input:checked) {
            background: #7b1e24;
            border-color: #7b1e24;
            color: #fff;
        }
        .src-return-severity-options {
            border: 1px solid #b8bdc6;
            border-radius: 0.5rem;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            overflow: hidden;
        }
        .src-return-severity-option {
            align-content: center;
            background: #fff;
            border-right: 1px solid #b8bdc6;
            color: #303846;
            cursor: pointer;
            display: grid;
            font-size: 0.78rem;
            font-weight: 750;
            gap: 0.1rem;
            padding: 0.55rem 0.35rem;
            text-align: center;
        }
        .src-return-severity-option:last-child {
            border-right: 0;
        }
        .src-return-severity-option small {
            font-size: 0.65rem;
            font-weight: 500;
        }
        .src-return-severity-option:has(input:checked) {
            background: #9e1b24;
            color: #fff;
        }
        .src-return-severity-option input {
            opacity: 0;
            position: absolute;
        }
        .src-return-severity-option:focus-within,
        .src-return-type-option:focus-within {
            outline: 2px solid #c54850;
            outline-offset: 2px;
        }
        .src-return-description {
            font-size: 0.8rem;
            min-height: 95px;
            resize: vertical;
        }
        .src-return-follow-up {
            align-items: flex-start;
            display: flex;
            gap: 0.55rem;
        }
        .src-return-follow-up input {
            accent-color: #9e1b24;
            flex: 0 0 auto;
            margin-top: 0.24rem;
        }
        .src-return-follow-up strong {
            display: block;
            font-size: 0.8rem;
        }
        .src-return-follow-up small {
            color: #687486;
            display: block;
            font-size: 0.7rem;
        }
        .src-return-modal-error {
            background: #fff0f0;
            border: 1px solid #e4a6a9;
            border-radius: 0.5rem;
            color: #8e1921;
            font-size: 0.78rem;
            padding: 0.65rem 0.75rem;
        }
        .src-return-modal-footer {
            border-top: 1px solid #eee6e6;
            display: flex;
            gap: 0.55rem;
            justify-content: flex-end;
            padding: 0.8rem 1.1rem 1rem;
        }
        .src-return-modal-footer button {
            border-radius: 0.5rem;
            font-size: 0.78rem;
            font-weight: 750;
            padding: 0.58rem 0.8rem;
        }
        .src-return-modal-cancel {
            background: #fff;
            border: 1px solid #b8bdc6;
            color: #303846;
        }
        .src-return-modal-confirm {
            background: #9e1b24;
            border: 1px solid #9e1b24;
            color: #fff;
        }
        body.src-return-modal-open {
            overflow: hidden;
        }
        @media (max-width: 767.98px) {
            .src-return-type-options {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .src-return-context {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 575.98px) {
            .src-return-modal {
                align-items: flex-end;
                padding: 0;
            }
            .src-return-dialog {
                border-radius: 0.9rem 0.9rem 0 0;
                max-height: 95vh;
            }
            .src-return-modal-header,
            .src-return-modal-body,
            .src-return-modal-footer {
                padding-left: 0.8rem;
                padding-right: 0.8rem;
            }
            .src-return-modal-heading h2 {
                font-size: 0.95rem;
            }
            .src-return-modal-heading p {
                font-size: 0.7rem;
            }
            .src-return-type-options {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>

    @php
        $selectedEstado = request()->query('estado', '');
    @endphp

    <div class="src-deliveries-page">
        @can('ver-entregas')
            <div class="src-delivery-report-link">
                <a href="{{ route('informes-uso.index') }}"><i class="fas fa-clipboard-list" aria-hidden="true"></i> Informes de uso y estado</a>
            </div>
        @endcan
        <section class="src-delivery-kpis" aria-label="Resumen de entregas">
            <article class="src-delivery-kpi src-delivery-kpi-ready">
                <div class="src-delivery-kpi-label"><span></span>Por entregar</div>
                <strong>{{ $porEntregar }}</strong>
                <small>Reservas listas para entrega</small>
            </article>
            <article class="src-delivery-kpi src-delivery-kpi-in-use">
                <div class="src-delivery-kpi-label"><span></span>En uso actualmente</div>
                <strong>{{ $enUso }}</strong>
                <small>Recursos en manos de usuarios</small>
            </article>
            <article class="src-delivery-kpi src-delivery-kpi-finished">
                <div class="src-delivery-kpi-label"><span></span>Devueltos / Finalizados</div>
                <strong>{{ $finalizadas }}</strong>
                <small>Reservas finalizadas</small>
            </article>
        </section>

        <form class="src-delivery-toolbar" aria-label="Filtros de entregas" action="{{ url()->current() }}" method="GET" data-delivery-server-form>
            @foreach (request()->except(['estado', 'search', 'page']) as $key => $value)
                @if (is_array($value))
                    @foreach ($value as $nestedKey => $nestedValue)
                        <input type="hidden" name="{{ $key }}[{{ $nestedKey }}]" value="{{ $nestedValue }}">
                    @endforeach
                @else
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="estado" value="{{ $selectedEstado }}" data-delivery-state>
            <div class="src-delivery-tabs" role="group" aria-label="Filtrar por estado">
                <button type="button" class="src-delivery-tab {{ $selectedEstado === '' ? 'is-active' : '' }}" data-delivery-filter="all" data-delivery-query-value="" aria-pressed="{{ $selectedEstado === '' ? 'true' : 'false' }}">
                    Todas <span>{{ $totalReservas }}</span>
                </button>
                <button type="button" class="src-delivery-tab {{ $selectedEstado === 'pendiente' ? 'is-active' : '' }}" data-delivery-filter="pending" data-delivery-query-value="pendiente" aria-pressed="{{ $selectedEstado === 'pendiente' ? 'true' : 'false' }}">
                    Por entregar <span>{{ $porEntregar }}</span>
                </button>
                <button type="button" class="src-delivery-tab {{ $selectedEstado === 'entregada' ? 'is-active' : '' }}" data-delivery-filter="in-use" data-delivery-query-value="entregada" aria-pressed="{{ $selectedEstado === 'entregada' ? 'true' : 'false' }}">
                    Por devolver (En uso) <span>{{ $enUso }}</span>
                </button>
                <button type="button" class="src-delivery-tab {{ $selectedEstado === 'finalizadas' ? 'is-active' : '' }}" data-delivery-filter="finished" data-delivery-query-value="finalizadas" aria-pressed="{{ $selectedEstado === 'finalizadas' ? 'true' : 'false' }}">
                    Finalizadas <span>{{ $finalizadas }}</span>
                </button>
            </div>

            <label class="src-delivery-search" for="deliverySearch">
                <i class="fas fa-search" aria-hidden="true"></i>
                <span class="sr-only">Buscar por usuario, computador o aula</span>
                <input type="search" id="deliverySearch" name="search" value="{{ request()->query('search', '') }}" placeholder="Buscar por usuario, computador o aula..." autocomplete="off">
            </label>
        </form>

        <section class="src-delivery-list" id="deliveryList" aria-label="Reservas por atender">
            @forelse ($reservas as $reserva)
                @php
                    $nombreUsuario = $reserva->user->name ?? 'Usuario no disponible';
                    $correoUsuario = $reserva->user->email ?? '';
                    $esReservaAula = $reserva->aula_id !== null;
                    $tipoEquipo = $reserva->computador->tipo_equipo ?? null;
                    $tipoComponente = \App\Models\InformeUsoEquipo::tipoComponenteParaReserva($reserva);
                    $etiquetaTipoEquipo = $esReservaAula
                        ? 'Aula completa'
                        : match ($tipoEquipo) {
                            'portatil' => 'Computador portátil',
                            'all_in_one' => 'Computador todo en uno',
                            default => 'Computador de escritorio',
                        };
                    $nombreEquipo = $esReservaAula
                        ? 'Aula completa · '.($reserva->aula->nombre ?? 'Aula')
                        : trim(($reserva->computador->marca ?? 'Computador').' '.($reserva->computador->modelo ?? ''));
                    $serial = $esReservaAula ? 'Reserva de aula' : ($reserva->computador->serial ?? 'Sin serial');
                    $bloqueUbicacion = $esReservaAula
                        ? ($reserva->aula->bloque ?? 'Sin bloque')
                        : ($reserva->computador->aula->bloque ?? 'Sin bloque');
                    $aulaUbicacion = $esReservaAula
                        ? ($reserva->aula->nombre ?? 'Sin aula')
                        : ($reserva->computador->aula->nombre ?? 'Sin laboratorio');
                    $iniciales = collect(preg_split('/\s+/', trim($nombreUsuario)) ?: [])
                        ->filter()
                        ->take(2)
                        ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1, 'UTF-8'), 'UTF-8'))
                        ->implode('');
                    $fechaLabel = \Illuminate\Support\Carbon::parse($reserva->fecha)
                        ->locale('es')
                        ->translatedFormat('d M Y');
                    $horaInicio = $reserva->bloque
                        ? \Illuminate\Support\Carbon::parse($reserva->bloque->hora_inicio)->format('H:i')
                        : '';
                    $horaFin = $reserva->bloque
                        ? \Illuminate\Support\Carbon::parse($reserva->bloque->hora_fin)->format('H:i')
                        : '';
                    $duracionHoras = $reserva->bloque
                        ? (int) round(\Illuminate\Support\Carbon::parse($reserva->bloque->hora_inicio)
                            ->diffInMinutes(\Illuminate\Support\Carbon::parse($reserva->bloque->hora_fin)) / 60)
                        : 0;
                    $filtroEstado = match ($reserva->estado) {
                        'pendiente' => 'pending',
                        'entregada' => 'in-use',
                        default => 'finished',
                    };
                    $textoBusqueda = \Illuminate\Support\Str::lower(implode(' ', [
                        $nombreUsuario,
                        $correoUsuario,
                        $nombreEquipo,
                        $serial,
                        $bloqueUbicacion,
                        $aulaUbicacion,
                    ]));
                @endphp

                <article
                    class="src-delivery-card"
                    data-delivery-status="{{ $filtroEstado }}"
                    data-delivery-search="{{ $textoBusqueda }}"
                >
                    <div class="src-delivery-details">
                        <div class="src-delivery-user">
                            <span class="src-delivery-avatar" aria-hidden="true">{{ $iniciales }}</span>
                            <div>
                                <strong>{{ $nombreUsuario }}</strong>
                                <span>{{ $correoUsuario }}</span>
                            </div>
                        </div>

                        <div class="src-delivery-equipment">
                            <span class="src-delivery-equipment-icon" aria-hidden="true">
                                <i class="fas {{ $esReservaAula ? 'fa-door-open' : 'fa-desktop' }}"></i>
                            </span>
                            <div>
                                <strong>{{ $nombreEquipo }}</strong>
                                <div class="src-delivery-equipment-meta">
                                    <span class="src-delivery-serial">Serial: {{ $serial }}</span>
                                    <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $bloqueUbicacion }} · {{ $aulaUbicacion }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="src-delivery-schedule">
                        <span class="src-delivery-clock" aria-hidden="true"><i class="far fa-clock"></i></span>
                        <div>
                            <strong>{{ ucwords($fechaLabel) }}</strong>
                            <span>{{ $horaInicio }} - {{ $horaFin }}@if ($duracionHoras) <small>({{ $duracionHoras }} horas)</small>@endif</span>
                            @if ($reserva->entregado_at)
                                <small>Entrega registrada: {{ $reserva->entregado_at->locale('es')->translatedFormat('d M · H:i') }}</small>
                            @endif
                            @if ($reserva->devuelto_at)
                                <small>Devolución registrada: {{ $reserva->devuelto_at->locale('es')->translatedFormat('d M · H:i') }}</small>
                            @endif
                        </div>
                    </div>

                    <div class="src-delivery-actions">
                        @if ($reserva->estado === 'pendiente')
                            <span class="src-delivery-badge src-delivery-badge-{{ $reserva->estado_color }}">
                                <span aria-hidden="true"></span>{{ $reserva->estado_etiqueta }}
                            </span>
                            @can('registrar-entregas')
                                <form method="POST" action="{{ route('entregas.entregar', $reserva) }}">
                                    @csrf
                                    <button type="submit" class="src-delivery-action src-delivery-action-handover">
                                        Registrar entrega <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endcan
                        @elseif ($reserva->estado === 'entregada')
                            <span class="src-delivery-badge src-delivery-badge-in-use">
                                <span aria-hidden="true"></span>{{ $reserva->estado_etiqueta }}
                            </span>
                            @can('registrar-devoluciones')
                                <div class="src-return-actions">
                                    <form method="POST" action="{{ route('entregas.devolver', $reserva) }}">
                                        @csrf
                                        <input type="hidden" name="resultado_revision" value="completo_sin_novedades">
                                        <button type="submit" class="src-return-quick">
                                            <i class="fas fa-check-circle mr-1" aria-hidden="true"></i>
                                            Completo sin novedades · Confirmar
                                        </button>
                                    </form>
                                    <button
                                        type="button"
                                        class="src-return-open-modal"
                                        data-open-return-modal
                                        data-action="{{ route('entregas.devolver', $reserva) }}"
                                        data-reserva-id="{{ $reserva->id }}"
                                        data-reservation="#{{ $reserva->id }}"
                                        data-user="{{ $nombreUsuario }}"
                                        data-resource="{{ $nombreEquipo }}"
                                        data-serial="{{ $serial }}"
                                        data-location="{{ $bloqueUbicacion }} · {{ $aulaUbicacion }}"
                                        data-kind="{{ $esReservaAula ? 'Aula' : 'Computador' }}"
                                        data-equipment-type="{{ $etiquetaTipoEquipo }}"
                                        data-component-group="{{ $tipoComponente }}"
                                    >
                                        <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>
                                        Con novedad o faltante
                                    </button>
                                </div>
                            @endcan
                        @else
                            <span class="src-delivery-badge src-delivery-badge-{{ $reserva->estado_color }}">
                                <span aria-hidden="true"></span>{{ $reserva->estado_etiqueta }}
                            </span>
                            @if ($reserva->informeUso)
                                <a class="src-delivery-report-view" href="{{ route('informes-uso.show', $reserva->informeUso) }}">
                                    <i class="fas fa-file-alt" aria-hidden="true"></i> Ver informe
                                </a>
                            @endif
                        @endif
                    </div>
                </article>
            @empty
                <div class="src-delivery-empty">
                    <i class="fas fa-hand-holding" aria-hidden="true"></i>
                    <strong>No hay reservas por atender</strong>
                    <span>Las reservas pendientes, en uso y finalizadas de computadores y aulas aparecerán aquí.</span>
                </div>
            @endforelse

            @if ($reservas->isNotEmpty())
                <div class="src-delivery-empty src-delivery-filter-empty" id="deliveryFilterEmpty" hidden>
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <strong>No encontramos registros</strong>
                    <span>Prueba con otro estado, nombre, serial o aula.</span>
                </div>
            @endif
        </section>
        <x-src-pagination :items="$reservas" />

        @can('registrar-devoluciones')
            @php
                $oldReturnId = old('_return_reserva_id');
            @endphp
            <div
                class="src-return-modal"
                id="returnNoveltyModal"
                role="dialog"
                aria-modal="true"
                aria-labelledby="returnNoveltyTitle"
                aria-describedby="returnNoveltyDescription"
                data-old-reserva-id="{{ $oldReturnId }}"
                hidden
            >
                <div class="src-return-dialog">
                    <header class="src-return-modal-header">
                        <img src="{{ asset('vendor/adminlte/dist/img/logo.png') }}" alt="Escudo de la Universidad de Pamplona">
                        <div class="src-return-modal-heading">
                            <h2 id="returnNoveltyTitle">Reportar novedad en devolución</h2>
                            <p id="returnNoveltyDescription">S.R.C. · Universidad de Pamplona</p>
                        </div>
                        <button type="button" class="src-return-modal-close" data-close-return-modal aria-label="Cerrar modal">&times;</button>
                    </header>

                    <form id="returnNoveltyForm" method="POST" action="">
                        @csrf
                        <input type="hidden" name="_return_reserva_id" value="">
                        <input type="hidden" name="resultado_revision" value="con_novedad">

                        <div class="src-return-modal-body">
                            <section class="src-return-context" aria-label="Datos de la reserva">
                                <div class="src-return-context-item">
                                    <span>Reservación</span>
                                    <strong data-return-context="reservation">—</strong>
                                </div>
                                <div class="src-return-context-item">
                                    <span>Solicitante</span>
                                    <strong data-return-context="user">—</strong>
                                </div>
                                <div class="src-return-context-item">
                                    <span>Recurso</span>
                                    <strong data-return-context="resource">—</strong>
                                </div>
                                <div class="src-return-context-item">
                                    <span>Tipo</span>
                                    <strong data-return-context="equipment-type">—</strong>
                                </div>
                                <div class="src-return-context-item">
                                    <span>Serial</span>
                                    <strong data-return-context="serial">—</strong>
                                </div>
                                <div class="src-return-context-item">
                                    <span>Ubicación</span>
                                    <strong data-return-context="location">—</strong>
                                </div>
                            </section>

                            <fieldset class="src-return-section">
                                <legend>Tipo de novedad</legend>
                                <div class="src-return-type-options">
                                    @foreach (\App\Models\InformeUsoEquipo::TIPOS_NOVEDAD as $valor => $etiqueta)
                                        <label class="src-return-type-option">
                                            <input type="radio" name="tipo_novedad" value="{{ $valor }}" required>
                                            <span>{{ $etiqueta }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <fieldset class="src-return-section">
                                <legend data-return-component-legend>Componentes afectados</legend>
                                @foreach (\App\Models\InformeUsoEquipo::COMPONENTES_POR_TIPO as $grupo => $componentes)
                                    <div class="src-return-component-group" data-component-group="{{ $grupo }}" hidden>
                                        @foreach ($componentes as $componente)
                                            <label class="src-return-component">
                                                <input type="checkbox" name="componentes_novedad[]" value="{{ $componente }}" disabled>
                                                <span>{{ \App\Models\InformeUsoEquipo::ETIQUETAS_COMPONENTES[$componente] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endforeach
                            </fieldset>

                            <fieldset class="src-return-section">
                                <legend>Nivel de gravedad</legend>
                                <div class="src-return-severity-options">
                                    @foreach (\App\Models\InformeUsoEquipo::NIVELES_GRAVEDAD as $valor => $etiqueta)
                                        <label class="src-return-severity-option">
                                            <input type="radio" name="nivel_gravedad" value="{{ $valor }}" required>
                                            <span>{{ \Illuminate\Support\Str::before($etiqueta, ' (') }}</span>
                                            <small>{{ \Illuminate\Support\Str::between($etiqueta, '(', ')') }}</small>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <label class="src-return-section" for="returnNoveltyDescriptionField">
                                <span class="src-return-section-title">Descripción detallada</span>
                                <textarea
                                    class="form-control src-return-description"
                                    id="returnNoveltyDescriptionField"
                                    name="observaciones"
                                    maxlength="2000"
                                    placeholder="Describe qué ocurrió, qué componente falta o cuál es el daño observado."
                                    required
                                ></textarea>
                            </label>

                            <label class="src-return-follow-up">
                                <input type="checkbox" name="marcar_mantenimiento" value="1">
                                <span>
                                    <strong data-return-follow-up-label>Marcar equipo en mantenimiento / no disponible</strong>
                                    <small data-return-follow-up-help>Esta acción impedirá nuevas reservas del recurso hasta que se habilite nuevamente.</small>
                                </span>
                            </label>

                            @if ($oldReturnId && $errors->any())
                                <div class="src-return-modal-error" role="alert">{{ $errors->first() }}</div>
                            @endif
                        </div>

                        <footer class="src-return-modal-footer">
                            <button type="button" class="src-return-modal-cancel" data-close-return-modal>Cancelar</button>
                            <button type="submit" class="src-return-modal-confirm">
                                <i class="fas fa-undo-alt mr-1" aria-hidden="true"></i> Confirmar devolución con novedad
                            </button>
                        </footer>
                    </form>
                </div>
            </div>
        @endcan
    </div>
@stop

@section('js')
    <script>
        (function () {
            var modal = document.getElementById('returnNoveltyModal');
            var noveltyForm = document.getElementById('returnNoveltyForm');
            var previousFocus = null;
            var oldReturnState = {
                tipoNovedad: @json(old('tipo_novedad')),
                nivelGravedad: @json(old('nivel_gravedad')),
                componentes: @json(old('componentes_novedad', [])),
                observaciones: @json(old('observaciones')),
                marcarMantenimiento: @json(old('marcar_mantenimiento') == '1')
            };

            if (modal && noveltyForm) {
                var closeButtons = modal.querySelectorAll('[data-close-return-modal]');
                var triggers = document.querySelectorAll('[data-open-return-modal]');
                var componentGroups = modal.querySelectorAll('[data-component-group]');
                var componentLegend = modal.querySelector('[data-return-component-legend]');
                var actionLabel = modal.querySelector('[data-return-follow-up-label]');

                function setContext(name, value) {
                    var target = modal.querySelector('[data-return-context="' + name + '"]');
                    if (target) target.textContent = value || '—';
                }

                function setComponentGroup(activeGroup) {
                    componentGroups.forEach(function (group) {
                        var isActive = group.dataset.componentGroup === activeGroup;
                        group.hidden = !isActive;
                        group.querySelectorAll('input[name="componentes_novedad[]"]').forEach(function (component) {
                            component.disabled = !isActive;
                            component.checked = false;
                            component.setCustomValidity('');
                        });
                    });
                }

                function openModal(trigger, restoreValues) {
                    if (!restoreValues) noveltyForm.reset();

                    noveltyForm.action = trigger.dataset.action;
                    noveltyForm.querySelector('[name="_return_reserva_id"]').value = trigger.dataset.reservaId;
                    setContext('reservation', trigger.dataset.reservation);
                    setContext('user', trigger.dataset.user);
                    setContext('resource', trigger.dataset.resource);
                    setContext('equipment-type', trigger.dataset.equipmentType);
                    setContext('serial', trigger.dataset.serial);
                    setContext('location', trigger.dataset.location);
                    setComponentGroup(trigger.dataset.componentGroup);
                    componentLegend.textContent = 'Componentes afectados (' + trigger.dataset.equipmentType + ')';
                    actionLabel.textContent = trigger.dataset.kind === 'Aula'
                        ? 'Marcar aula en mantenimiento / no disponible'
                        : 'Marcar equipo en mantenimiento / no disponible';

                    if (restoreValues) {
                        noveltyForm.querySelectorAll('input[name="tipo_novedad"]').forEach(function (input) {
                            input.checked = input.value === oldReturnState.tipoNovedad;
                        });
                        noveltyForm.querySelectorAll('input[name="nivel_gravedad"]').forEach(function (input) {
                            input.checked = input.value === oldReturnState.nivelGravedad;
                        });
                        noveltyForm.querySelectorAll('input[name="componentes_novedad[]"]').forEach(function (input) {
                            input.checked = input.disabled === false && oldReturnState.componentes.indexOf(input.value) !== -1;
                        });
                        noveltyForm.querySelector('[name="observaciones"]').value = oldReturnState.observaciones || '';
                        noveltyForm.querySelector('[name="marcar_mantenimiento"]').checked = oldReturnState.marcarMantenimiento;
                    }

                    previousFocus = trigger;
                    modal.hidden = false;
                    document.body.classList.add('src-return-modal-open');
                    var firstType = noveltyForm.querySelector('input[name="tipo_novedad"]');
                    if (firstType) firstType.focus();
                }

                function closeModal() {
                    modal.hidden = true;
                    document.body.classList.remove('src-return-modal-open');
                    if (previousFocus) previousFocus.focus();
                }

                triggers.forEach(function (trigger) {
                    trigger.addEventListener('click', function () {
                        openModal(trigger, false);
                    });
                });
                closeButtons.forEach(function (button) {
                    button.addEventListener('click', closeModal);
                });
                modal.addEventListener('click', function (event) {
                    if (event.target === modal) closeModal();
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !modal.hidden) closeModal();
                });
                noveltyForm.querySelectorAll('input[name="componentes_novedad[]"]').forEach(function (input) {
                    input.addEventListener('change', function () {
                        var activeGroup = modal.querySelector('[data-component-group]:not([hidden])');
                        var firstComponent = activeGroup && activeGroup.querySelector('input[name="componentes_novedad[]"]');
                        if (firstComponent) firstComponent.setCustomValidity('');
                    });
                });
                noveltyForm.addEventListener('submit', function (event) {
                    var activeGroup = modal.querySelector('[data-component-group]:not([hidden])');
                    var components = activeGroup ? activeGroup.querySelectorAll('input[name="componentes_novedad[]"]') : [];
                    var hasComponent = Array.from(components).some(function (component) {
                        return component.checked;
                    });

                    if (!hasComponent && components.length) {
                        event.preventDefault();
                        components[0].setCustomValidity('Selecciona al menos un componente afectado.');
                        components[0].reportValidity();
                    }
                });

                var oldReturnId = modal.dataset.oldReservaId;
                if (oldReturnId) {
                    var oldTrigger = Array.from(triggers).find(function (trigger) {
                        return trigger.dataset.reservaId === oldReturnId;
                    });
                    if (oldTrigger) openModal(oldTrigger, true);
                }
            }

            var filterForm = document.querySelector('[data-delivery-server-form]');
            var stateInput = document.querySelector('[data-delivery-state]');
            var tabs = document.querySelectorAll('[data-delivery-filter]');
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    if (!filterForm || !stateInput) return;
                    stateInput.value = tab.dataset.deliveryQueryValue || '';
                    tabs.forEach(function (item) {
                        var selected = item === tab;
                        item.classList.toggle('is-active', selected);
                        item.setAttribute('aria-pressed', selected ? 'true' : 'false');
                    });
                    filterForm.submit();
                });
            });

            var search = document.getElementById('deliverySearch');
            if (filterForm && search) {
                var searchTimeout;
                search.addEventListener('input', function () {
                    window.clearTimeout(searchTimeout);
                    searchTimeout = window.setTimeout(function () {
                        filterForm.submit();
                    }, 350);
                });
            }
        })();
    </script>
@stop
