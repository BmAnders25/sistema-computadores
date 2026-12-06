@extends('adminlte::page')

@section('title', 'Ticket de reserva')

@section('content')
    @php
        $fechaReserva = \Illuminate\Support\Carbon::parse($reserva->fecha)->locale('es');
        $horaInicio = $reserva->bloque
            ? \Illuminate\Support\Carbon::parse($reserva->bloque->hora_inicio)->format('H:i')
            : null;
        $horaFin = $reserva->bloque
            ? \Illuminate\Support\Carbon::parse($reserva->bloque->hora_fin)->format('H:i')
            : null;
        $esComputador = (bool) $reserva->computador_id;
        $aula = $esComputador ? $reserva->computador?->aula : $reserva->aula;
        $nombreRecurso = $esComputador
            ? trim(($reserva->computador->marca ?? 'Computador').' '.($reserva->computador->modelo ?? ''))
            : ($aula->nombre ?? 'Aula completa');
        $estadoEtiqueta = $reserva->estado_etiqueta;
        $serial = $reserva->computador?->serial;
    @endphp

    <style>
        .src-ticket-page {
            color: #252525;
            margin: 0 auto;
            max-width: 860px;
            padding: 1.5rem 0 3rem;
        }
        .src-ticket-toolbar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1rem;
        }
        .src-ticket-print-button,
        .src-ticket-back-link {
            align-items: center;
            background: #9e1b24;
            border: 0;
            border-radius: 0.6rem;
            color: #fff;
            cursor: pointer;
            display: inline-flex;
            font-weight: 700;
            gap: 0.55rem;
            padding: 0.75rem 1rem;
            text-decoration: none;
        }
        .src-ticket-print-button:hover,
        .src-ticket-back-link:hover {
            background: #8e1921;
            color: #fff;
        }
        .src-ticket-card {
            background: #fff;
            border: 1px solid #e8e1e1;
            border-radius: 1.2rem;
            box-shadow: 0 16px 42px rgba(49, 18, 20, 0.12);
            overflow: hidden;
        }
        .src-ticket-header {
            align-items: center;
            background: linear-gradient(130deg, #7b1e24, #a6262e);
            color: #fff;
            display: flex;
            gap: 1rem;
            padding: 1.5rem 2rem;
        }
        .src-ticket-logo {
            background: #fff;
            border-radius: 50%;
            height: 84px;
            object-fit: contain;
            padding: 0.3rem;
            width: 68px;
        }
        .src-ticket-institution {
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            margin: 0 0 0.25rem;
            opacity: 0.85;
            text-transform: uppercase;
        }
        .src-ticket-header h1 {
            font-size: clamp(1.35rem, 3vw, 1.8rem);
            font-weight: 800;
            margin: 0;
        }
        .src-ticket-body {
            display: grid;
            gap: 2rem;
            grid-template-columns: minmax(0, 1fr) 230px;
            padding: 2rem;
        }
        .src-ticket-number {
            color: #7b1e24;
            font-size: 1.25rem;
            font-weight: 800;
            margin: 0 0 1.2rem;
        }
        .src-ticket-status {
            background: #f7eeee;
            border: 1px solid #ead3d4;
            border-radius: 999px;
            color: #7b1e24;
            display: inline-flex;
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            margin-bottom: 1.25rem;
            padding: 0.45rem 0.8rem;
            text-transform: uppercase;
        }
        .src-ticket-fields {
            display: grid;
            gap: 1rem 1.5rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .src-ticket-field {
            border-bottom: 1px solid #eee8e8;
            min-width: 0;
            padding-bottom: 0.7rem;
        }
        .src-ticket-field span {
            color: #777;
            display: block;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            margin-bottom: 0.25rem;
            text-transform: uppercase;
        }
        .src-ticket-field strong {
            overflow-wrap: anywhere;
        }
        .src-ticket-serial {
            color: #7b1e24;
            font-size: 1.12rem;
            letter-spacing: 0.04em;
        }
        .src-ticket-qr-panel {
            align-items: center;
            align-self: start;
            border: 1px solid #eee4e4;
            border-radius: 1rem;
            display: flex;
            flex-direction: column;
            padding: 1rem;
            text-align: center;
        }
        .src-ticket-qr {
            line-height: 0;
            max-width: 100%;
        }
        .src-ticket-qr svg {
            height: auto;
            max-width: 100%;
            width: 190px;
        }
        .src-ticket-qr-panel strong {
            color: #7b1e24;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        .src-ticket-qr-panel p {
            color: #666;
            font-size: 0.78rem;
            margin: 0.35rem 0 0.65rem;
        }
        .src-ticket-verify-link {
            color: #8e1921;
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: underline;
        }
        .src-ticket-footer {
            background: #fbf8f8;
            border-top: 1px solid #eee8e8;
            color: #666;
            font-size: 0.8rem;
            padding: 1rem 2rem;
            text-align: center;
        }
        @media (max-width: 640px) {
            .src-ticket-page {
                padding-top: 0.5rem;
            }
            .src-ticket-header {
                padding: 1.2rem;
            }
            .src-ticket-logo {
                height: 66px;
                width: 54px;
            }
            .src-ticket-body {
                gap: 1.5rem;
                grid-template-columns: 1fr;
                padding: 1.2rem;
            }
            .src-ticket-fields {
                grid-template-columns: 1fr;
            }
            .src-ticket-qr-panel {
                justify-self: center;
                width: min(100%, 260px);
            }
            .src-ticket-footer {
                padding: 1rem 1.2rem;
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
            .src-ticket-toolbar {
                display: none !important;
            }
            .content,
            .content-wrapper {
                padding: 0 !important;
            }
            .src-ticket-page {
                max-width: none;
                padding: 0;
            }
            .src-ticket-card {
                border: 1px solid #bbb;
                box-shadow: none;
                break-inside: avoid;
            }
            .src-ticket-header {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>

    <main class="src-ticket-page">
        <div class="src-ticket-toolbar no-print">
            <button type="button" class="src-ticket-print-button" onclick="window.print()">
                <i class="fas fa-print" aria-hidden="true"></i> Imprimir o guardar como PDF
            </button>
        </div>

        <article class="src-ticket-card">
            <header class="src-ticket-header">
                <img class="src-ticket-logo" src="{{ asset('vendor/adminlte/dist/img/logo.png') }}" alt="Escudo de la Universidad de Pamplona">
                <div>
                    <p class="src-ticket-institution">Universidad de Pamplona · S.R.C.</p>
                    <h1>Ticket de reserva</h1>
                </div>
            </header>

            <div class="src-ticket-body">
                <section aria-label="Datos de la reserva">
                    <p class="src-ticket-number">Reserva #{{ $reserva->id }}</p>
                    <span class="src-ticket-status">{{ $estadoEtiqueta }}</span>

                    <div class="src-ticket-fields">
                        <div class="src-ticket-field">
                            <span>Usuario</span>
                            <strong>{{ $reserva->user->name ?? 'Usuario' }}</strong>
                        </div>
                        <div class="src-ticket-field">
                            <span>Fecha</span>
                            <strong>{{ $fechaReserva->translatedFormat('d M Y') }}</strong>
                        </div>
                        <div class="src-ticket-field">
                            <span>Horario</span>
                            <strong>{{ $horaInicio && $horaFin ? $horaInicio.' - '.$horaFin : 'No especificado' }}</strong>
                        </div>
                        <div class="src-ticket-field">
                            <span>Bloque</span>
                            <strong>{{ $aula->bloque ?? 'No especificado' }}</strong>
                        </div>
                        <div class="src-ticket-field">
                            <span>{{ $esComputador ? 'Aula / laboratorio' : 'Aula reservada' }}</span>
                            <strong>{{ $aula->nombre ?? 'No especificada' }}</strong>
                        </div>
                        <div class="src-ticket-field">
                            <span>Recurso</span>
                            <strong>{{ $nombreRecurso ?: 'Aula completa' }}</strong>
                        </div>
                        @if ($serial)
                            <div class="src-ticket-field">
                                <span>Serial del computador</span>
                                <strong class="src-ticket-serial">{{ $serial }}</strong>
                            </div>
                        @endif
                    </div>
                </section>

                <aside class="src-ticket-qr-panel" aria-label="Código QR de verificación">
                    <div class="src-ticket-qr">{!! $qrSvg !!}</div>
                    <strong>Verificación individual</strong>
                    <p>Escanea para consultar la validez y el estado actual de esta reserva.</p>
                    <a class="src-ticket-verify-link" href="{{ $urlValidacion }}">Validar ticket</a>
                </aside>
            </div>

            <footer class="src-ticket-footer">
                Presenta este ticket al personal responsable. El código QR verifica el estado actual de la reserva.
            </footer>
        </article>
    </main>
@stop
