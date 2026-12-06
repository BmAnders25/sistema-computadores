@extends('adminlte::page')

@section('title', 'Informe de uso y estado')

@section('content')
    @php
        $reserva = $informeUso->reserva;
        $computador = $reserva->computador;
        $aula = $reserva->aula ?? $computador?->aula;
        $esComputador = $reserva->computador_id !== null;
        $nombreRecurso = $esComputador
            ? trim(($computador?->marca ?? '').' '.($computador?->modelo ?? '')) ?: 'Computador'
            : ($aula?->nombre ?? 'Aula completa');
        $ubicacion = $computador?->bloque ?? $aula?->bloque ?? 'No especificada';
        $fechaReserva = \Illuminate\Support\Carbon::parse($reserva->fecha)->locale('es');
        $horaInicio = $reserva->bloque ? \Illuminate\Support\Carbon::parse($reserva->bloque->hora_inicio)->format('H:i') : null;
        $horaFin = $reserva->bloque ? \Illuminate\Support\Carbon::parse($reserva->bloque->hora_fin)->format('H:i') : null;
        $rolesSolicitante = $reserva->user?->getRoleNames()->implode(', ') ?: 'No registrado';
    @endphp

    <style>
        .src-usage-report-detail {
            color: #263142;
            margin: 0 auto;
            max-width: 1120px;
            padding: 0.5rem 0 2.5rem;
        }
        .src-usage-report-toolbar {
            display: flex;
            gap: 0.55rem;
            justify-content: flex-end;
            margin-bottom: 0.85rem;
        }
        .src-usage-report-toolbar a,
        .src-usage-report-toolbar button {
            align-items: center;
            border-radius: 0.55rem;
            display: inline-flex;
            font-size: 0.8rem;
            font-weight: 750;
            gap: 0.4rem;
            padding: 0.62rem 0.9rem;
            text-decoration: none;
        }
        .src-usage-report-toolbar a {
            border: 1px solid #d4c6c7;
            color: #586475;
        }
        .src-usage-report-toolbar button {
            background: #9e1b24;
            border: 1px solid #9e1b24;
            color: #fff;
        }
        .src-usage-report-sheet {
            background: #fff;
            border: 1px solid #e8e1e1;
            border-radius: 1rem;
            box-shadow: 0 14px 36px rgba(49, 18, 20, 0.1);
            overflow: hidden;
        }
        .src-usage-report-heading {
            align-items: center;
            background: linear-gradient(125deg, #7b1e24, #a6262e);
            color: #fff;
            display: flex;
            gap: 1rem;
            padding: 1.15rem 1.5rem;
        }
        .src-usage-report-heading img {
            background: #fff;
            border-radius: 0.45rem;
            height: 66px;
            object-fit: contain;
            padding: 0.25rem;
            width: 52px;
        }
        .src-usage-report-heading p {
            font-size: 0.75rem;
            font-weight: 750;
            letter-spacing: 0.1em;
            margin: 0 0 0.2rem;
            opacity: 0.86;
            text-transform: uppercase;
        }
        .src-usage-report-heading h1 {
            font-size: clamp(1.2rem, 3vw, 1.65rem);
            font-weight: 850;
            margin: 0;
        }
        .src-usage-report-summary {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            padding: 1rem 1.4rem 0;
        }
        .src-usage-report-number {
            color: #7b1e24;
            font-size: 1.25rem;
            font-weight: 850;
            margin-right: auto;
        }
        .src-usage-report-badge {
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 800;
            padding: 0.45rem 0.75rem;
        }
        .src-usage-report-badge.is-clear {
            background: #e7f6ed;
            color: #176b36;
        }
        .src-usage-report-badge.has-issue {
            background: #fff0e3;
            color: #995111;
        }
        .src-usage-report-grid {
            display: grid;
            gap: 0.9rem;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            padding: 1rem 1.4rem 1.4rem;
        }
        .src-usage-report-card {
            border: 1px solid #e8e1e1;
            border-radius: 0.8rem;
            min-width: 0;
            padding: 1rem;
        }
        .src-usage-report-card h2 {
            border-bottom: 1px solid #eee6e6;
            color: #7b1e24;
            font-size: 0.95rem;
            font-weight: 800;
            margin: 0 0 0.75rem;
            padding-bottom: 0.55rem;
        }
        .src-usage-report-value {
            margin: 0 0 0.8rem;
            overflow-wrap: anywhere;
        }
        .src-usage-report-value:last-child {
            margin-bottom: 0;
        }
        .src-usage-report-value span {
            color: #687486;
            display: block;
            font-size: 0.68rem;
            font-weight: 750;
            letter-spacing: 0.04em;
            margin-bottom: 0.15rem;
            text-transform: uppercase;
        }
        .src-usage-report-value strong {
            display: block;
            font-size: 0.82rem;
        }
        .src-usage-report-value small {
            color: #687486;
            display: block;
            font-size: 0.74rem;
            line-height: 1.4;
            margin-top: 0.18rem;
        }
        .src-usage-report-serial {
            color: #7b1e24;
            font-size: 1rem !important;
            letter-spacing: 0.04em;
        }
        .src-usage-report-components {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-bottom: 0.8rem;
        }
        .src-usage-report-component {
            background: #fff0e3;
            border-radius: 999px;
            color: #844412;
            font-size: 0.7rem;
            font-weight: 750;
            padding: 0.35rem 0.55rem;
        }
        .src-usage-report-gravity {
            border-radius: 999px;
            display: inline-flex;
            font-size: 0.74rem;
            font-weight: 800;
            padding: 0.36rem 0.62rem;
        }
        .src-usage-report-value strong.src-usage-report-gravity {
            display: inline-flex;
        }
        .src-usage-report-gravity.is-leve {
            background: #e7f6ed;
            color: #176b36;
        }
        .src-usage-report-gravity.is-moderado {
            background: #fff3d8;
            color: #81500a;
        }
        .src-usage-report-gravity.is-critico {
            background: #ffe8e8;
            color: #9b1c25;
        }
        .src-usage-report-observations {
            background: #fbf8f8;
            border: 1px solid #eee6e6;
            border-radius: 0.65rem;
            min-height: 65px;
            padding: 0.7rem;
            white-space: pre-wrap;
        }
        .src-usage-report-footer {
            background: #fbf8f8;
            border-top: 1px solid #eee6e6;
            color: #697586;
            font-size: 0.72rem;
            padding: 0.75rem 1.4rem;
            text-align: center;
        }
        .src-sanction-admin-panel {
            background: #fff;
            border: 1px solid #e8e1e1;
            border-radius: 0.8rem;
            box-shadow: 0 8px 24px rgba(49, 18, 20, 0.07);
            margin-top: 1rem;
            padding: 1rem 1.4rem;
        }
        .src-sanction-admin-panel h2 {
            color: #7b1e24;
            font-size: 1rem;
            font-weight: 800;
            margin: 0 0 0.85rem;
        }
        .src-sanction-context {
            display: grid;
            gap: 0.6rem;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            margin-bottom: 1rem;
        }
        .src-sanction-context div {
            background: #fbf8f8;
            border: 1px solid #eee6e6;
            border-radius: 0.55rem;
            min-width: 0;
            padding: 0.65rem;
        }
        .src-sanction-context span,
        .src-sanction-context strong {
            display: block;
            overflow-wrap: anywhere;
        }
        .src-sanction-context span {
            color: #687486;
            font-size: 0.68rem;
            font-weight: 750;
            text-transform: uppercase;
        }
        .src-sanction-context strong {
            font-size: 0.8rem;
            margin-top: 0.2rem;
        }
        @media (max-width: 900px) {
            .src-usage-report-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 600px) {
            .src-usage-report-grid {
                grid-template-columns: minmax(0, 1fr);
                padding: 0.8rem;
            }
            .src-usage-report-heading {
                padding: 1rem;
            }
            .src-usage-report-heading img {
                height: 58px;
                width: 46px;
            }
            .src-usage-report-summary {
                padding: 0.8rem 0.8rem 0;
            }
        }
        @media print {
            @page {
                margin: 12mm;
            }
            body,
            .content-wrapper {
                background: #fff !important;
                margin: 0 !important;
                min-height: auto !important;
            }
            .main-header,
            .main-sidebar,
            .main-footer,
            .content-header,
            .control-sidebar,
            .src-usage-report-toolbar {
                display: none !important;
            }
            .src-sanction-admin-panel {
                display: none !important;
            }
            .content,
            .content-wrapper {
                padding: 0 !important;
            }
            .src-usage-report-detail {
                max-width: none;
                padding: 0;
            }
            .src-usage-report-sheet {
                border: 1px solid #aaa;
                box-shadow: none;
                break-inside: avoid;
            }
            .src-usage-report-heading {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>

    <main class="src-usage-report-detail">
        <div class="src-usage-report-toolbar">
            <a href="{{ route('informes-uso.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al historial</a>
            <button type="button" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> Imprimir / PDF</button>
        </div>

        <article class="src-usage-report-sheet">
            <header class="src-usage-report-heading">
                <img src="{{ asset('vendor/adminlte/dist/img/logo.png') }}" alt="Escudo de la Universidad de Pamplona">
                <div>
                    <p>S.R.C. · Universidad de Pamplona</p>
                    <h1>Informe de Uso y Estado del Equipo</h1>
                </div>
            </header>

            <div class="src-usage-report-summary">
                <strong class="src-usage-report-number">INF-{{ $informeUso->created_at?->format('Y') }}-{{ str_pad((string) $informeUso->id, 4, '0', STR_PAD_LEFT) }}</strong>
                <span class="src-usage-report-badge {{ $informeUso->resultado_revision === 'con_novedad' ? 'has-issue' : 'is-clear' }}">
                    {{ $informeUso->resultado_etiqueta }}
                </span>
            </div>

            <div class="src-usage-report-grid">
                <section class="src-usage-report-card">
                    <h2>Identificación del recurso</h2>
                    <p class="src-usage-report-value"><span>Reserva</span><strong>#{{ $reserva->id }}</strong></p>
                    <p class="src-usage-report-value"><span>Tipo y recurso</span><strong>{{ $esComputador ? 'Computador · ' : 'Aula · ' }}{{ $nombreRecurso }}</strong></p>
                    @if ($esComputador)
                        <p class="src-usage-report-value"><span>Serial</span><strong class="src-usage-report-serial">{{ $computador?->serial ?? 'No disponible' }}</strong></p>
                    @endif
                    <p class="src-usage-report-value"><span>Aula / laboratorio</span><strong>{{ $aula?->nombre ?? ($esComputador ? 'No asignada' : $nombreRecurso) }}</strong></p>
                    <p class="src-usage-report-value"><span>Ubicación</span><strong>{{ $ubicacion }}</strong></p>
                </section>

                <section class="src-usage-report-card">
                    <h2>Responsables y horarios</h2>
                    <p class="src-usage-report-value">
                        <span>Solicitante</span>
                        <strong>{{ $reserva->user->name ?? 'No disponible' }}</strong>
                        <small>{{ $reserva->user->email ?? 'Correo no disponible' }}</small>
                        <small>Rol: {{ $rolesSolicitante }}</small>
                    </p>
                    <p class="src-usage-report-value"><span>Motivo de uso</span><strong>{{ $reserva->motivo ?: 'No registrado' }}</strong></p>
                    <p class="src-usage-report-value"><span>Horario reservado</span><strong>{{ $fechaReserva->translatedFormat('d M Y') }} · {{ $horaInicio && $horaFin ? $horaInicio.' - '.$horaFin : 'No especificado' }}</strong></p>
                    <p class="src-usage-report-value"><span>Entrega real</span><strong>{{ $reserva->entregado_at?->locale('es')->translatedFormat('d M Y · H:i') ?? 'No registrada' }}</strong></p>
                    <p class="src-usage-report-value"><span>Devolución real</span><strong>{{ $reserva->devuelto_at?->locale('es')->translatedFormat('d M Y · H:i') ?? 'No registrada' }}</strong></p>
                    <p class="src-usage-report-value"><span>Duración efectiva</span><strong>{{ $informeUso->duracion_efectiva ?? 'No disponible' }}</strong></p>
                    <p class="src-usage-report-value">
                        <span>Entregado por</span>
                        <strong>{{ $reserva->entregadoPor->name ?? 'No registrado' }}</strong>
                        <small>Rol: {{ $reserva->entregadoPor?->getRoleNames()->implode(', ') ?: 'No registrado' }}</small>
                    </p>
                    <p class="src-usage-report-value">
                        <span>Recibido por</span>
                        <strong>{{ $informeUso->recibidoPor->name ?? 'No registrado' }}</strong>
                        <small>Rol: {{ $informeUso->recibidoPor?->getRoleNames()->implode(', ') ?: 'No registrado' }}</small>
                    </p>
                </section>

                <section class="src-usage-report-card">
                    <h2>Estado físico e integridad</h2>
                    <p class="src-usage-report-value"><span>Resultado de revisión</span><strong>{{ $informeUso->resultado_etiqueta }}</strong></p>
                    @if ($informeUso->resultado_revision === 'con_novedad')
                        <p class="src-usage-report-value"><span>Tipo de novedad</span><strong>{{ $informeUso->tipo_novedad_etiqueta }}</strong></p>
                        <p class="src-usage-report-value">
                            <span>Nivel de gravedad</span>
                            <strong class="src-usage-report-gravity is-{{ $informeUso->nivel_gravedad }}">{{ $informeUso->nivel_gravedad_etiqueta }}</strong>
                        </p>
                    @endif
                    @if ($informeUso->componentes_novedad_etiquetas)
                        <div class="src-usage-report-components">
                            @foreach ($informeUso->componentes_novedad_etiquetas as $componente)
                                <span class="src-usage-report-component">{{ $componente }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="src-usage-report-value"><strong>Sin componentes faltantes o con daño reportado.</strong></p>
                    @endif
                    <p class="src-usage-report-value"><span>Descripción detallada</span></p>
                    <div class="src-usage-report-observations">{{ $informeUso->observaciones ?: 'Sin observaciones reportadas.' }}</div>
                    @if ($informeUso->resultado_revision === 'con_novedad')
                        <p class="src-usage-report-value mt-3">
                            <span>Acción de seguimiento</span>
                            <strong>{{ $informeUso->marcar_mantenimiento ? 'Recurso marcado en mantenimiento / no disponible' : 'No se solicitó mantenimiento' }}</strong>
                        </p>
                    @endif
                </section>
            </div>

            <footer class="src-usage-report-footer">
                Informe generado automáticamente al registrar la devolución de la reserva. Reserva #{{ $reserva->id }} · {{ $informeUso->created_at?->locale('es')->translatedFormat('d M Y · H:i') }}
            </footer>
        </article>

        @can('editar-usuarios')
            @role('Administracion')
                <section class="src-sanction-admin-panel">
                    <h2><i class="fas fa-user-lock mr-1" aria-hidden="true"></i> Sanción del solicitante</h2>
                    @if ($sancionActiva)
                        <div class="alert alert-danger">
                            <strong>{{ $sancionActiva->tipo_etiqueta }} vigente.</strong>
                            @if ($sancionActiva->tipo === 'temporal')
                                Por {{ $sancionActiva->dias }} días, hasta {{ $sancionActiva->vence_at?->locale('es')->translatedFormat('d \d\e F \d\e Y \a \l\a\s H:i') }}.
                            @else
                                Sin fecha de vencimiento; requiere levantamiento manual.
                            @endif
                            <div class="mt-2">Motivo: {{ $sancionActiva->motivo }}</div>
                        </div>
                        <form method="POST" action="{{ route('sanciones.levantar', $sancionActiva) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-outline-danger" type="submit">Levantar sanción</button>
                        </form>
                    @elseif ($reserva->user && $reserva->user->id === auth()->id())
                        <div class="alert alert-warning">
                            No puedes suspender tu propia cuenta.
                            @error('tipo')<div class="mt-1"><strong>{{ $message }}</strong></div>@enderror
                        </div>
                    @elseif ($reserva->user)
                        @include('sanciones._form', ['user' => $reserva->user, 'informeUso' => $informeUso])
                    @endif
                </section>
            @endrole
        @endcan
    </main>
@stop
