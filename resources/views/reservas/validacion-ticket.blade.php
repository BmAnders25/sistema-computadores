@extends('adminlte::page')

@section('title', 'Validación de ticket')

@section('content')
    <style>
        .src-ticket-validation {
            background: #fff;
            border: 1px solid #eadede;
            border-radius: 1rem;
            box-shadow: 0 12px 36px rgba(49, 18, 20, 0.1);
            margin: 3rem auto;
            max-width: 560px;
            overflow: hidden;
        }
        .src-ticket-validation-header {
            background: #7b1e24;
            color: #fff;
            padding: 1.3rem 1.5rem;
        }
        .src-ticket-validation-header h1 {
            font-size: 1.3rem;
            font-weight: 800;
            margin: 0;
        }
        .src-ticket-validation-body {
            padding: 1.5rem;
        }
        .src-ticket-validation-result {
            border-radius: 0.7rem;
            font-size: 1.1rem;
            font-weight: 800;
            margin-bottom: 1.2rem;
            padding: 0.8rem 1rem;
        }
        .src-ticket-validation-result.is-valid {
            background: #e8f6ed;
            color: #176b36;
        }
        .src-ticket-validation-result.is-finalized {
            background: #edf0f5;
            color: #46546a;
        }
        .src-ticket-validation-result.is-expired {
            background: #fff3d9;
            color: #805a00;
        }
        .src-ticket-validation-result.is-invalid {
            background: #f9e9e9;
            color: #8e1921;
        }
        .src-ticket-validation-fields {
            display: grid;
            gap: 0.9rem;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .src-ticket-validation-fields span {
            color: #777;
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            margin-bottom: 0.2rem;
            text-transform: uppercase;
        }
        @media (max-width: 480px) {
            .src-ticket-validation-fields {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <main class="src-ticket-validation">
        <header class="src-ticket-validation-header">
            <h1>Validación de reserva · S.R.C.</h1>
        </header>
        <section class="src-ticket-validation-body" aria-live="polite">
            <div class="src-ticket-validation-result {{ match ($resultadoTicket) {
                'valido' => 'is-valid',
                'finalizado' => 'is-finalized',
                'vencido' => 'is-expired',
                default => 'is-invalid',
            } }}">
                <i class="fas {{ $esValido ? 'fa-check-circle' : ($resultadoTicket === 'finalizado' ? 'fa-check-circle' : 'fa-times-circle') }}" aria-hidden="true"></i>
                {{ $mensajeTicket }}
            </div>
            <div class="src-ticket-validation-fields">
                <div>
                    <span>Reserva</span>
                    <strong>#{{ $reserva->id }}</strong>
                </div>
                <div>
                    <span>Estado actual</span>
                    <strong>{{ $reserva->estado_etiqueta }}</strong>
                </div>
                <div>
                    <span>Recurso</span>
                    <strong>{{ $tipoRecurso }} · {{ $nombreRecurso }}</strong>
                </div>
                @if ($serialComputador)
                    <div>
                        <span>Serial del computador</span>
                        <strong>{{ $serialComputador }}</strong>
                    </div>
                @endif
                @if ($ubicacion)
                    <div>
                        <span>Bloque</span>
                        <strong>{{ $ubicacion }}</strong>
                    </div>
                @endif
                <div>
                    <span>Fecha</span>
                    <strong>{{ $fechaReserva }}</strong>
                </div>
                <div>
                    <span>Horario</span>
                    <strong>{{ $horaInicio && $horaFin ? $horaInicio.' - '.$horaFin : 'No especificado' }}</strong>
                </div>
            </div>
            <p class="text-muted mt-4 mb-0">Esta consulta muestra el estado actual del ticket y no incluye datos personales del usuario.</p>
        </section>
    </main>
@stop
