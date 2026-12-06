@extends('adminlte::page')

@section('title', 'Notificaciones')

@section('css')
    <style>
        .src-notifications-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            margin: 0 0 18px;
            padding: 20px 24px;
            color: #fff;
            background: linear-gradient(120deg, #8e1921 0%, #9e1b24 100%);
            border: 1px solid #8e1921;
            border-radius: 14px;
            box-shadow: 0 10px 24px rgba(142, 25, 33, 0.16);
        }

        .src-notifications-hero-main {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .src-notifications-brand-logo {
            display: grid;
            flex: 0 0 52px;
            width: 52px;
            height: 58px;
            place-items: center;
            padding: 4px;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 9px;
        }

        .src-notifications-brand-logo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .src-notifications-hero-icon {
            display: grid;
            flex: 0 0 46px;
            width: 46px;
            height: 46px;
            place-items: center;
            color: #fff;
            background: rgba(255, 255, 255, 0.13);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            font-size: 1.15rem;
        }

        .src-notifications-hero .src-availability-eyebrow {
            margin-bottom: 4px;
            color: rgba(255, 255, 255, 0.78);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.12em;
        }

        .src-notifications-hero h1 {
            margin: 0;
            color: #fff;
            font-size: clamp(1.55rem, 2.5vw, 2rem);
            font-weight: 750;
            line-height: 1.15;
        }

        .src-notifications-hero p {
            margin: 6px 0 0;
            color: rgba(255, 255, 255, 0.88);
            font-size: 0.94rem;
        }

        .src-notification-filters {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 3px;
            padding: 4px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.26);
            border-radius: 999px;
        }

        .src-notification-filters span {
            display: inline-flex;
            min-height: 36px;
            align-items: center;
            justify-content: center;
            padding: 0 14px;
            color: #fff;
            border-radius: 999px;
            font-size: 0.83rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .src-notification-filters .is-active {
            color: #8e1921;
            background: #fff;
            box-shadow: 0 1px 5px rgba(34, 39, 45, 0.12);
        }

        .src-notifications-view .src-notifications-card {
            padding: 24px;
            background: #fff;
            border: 1px solid #e7e9ec;
            border-radius: 16px;
            box-shadow: 0 10px 28px rgba(34, 39, 45, 0.06);
        }

        .src-notifications-view .src-notifications-card-heading {
            gap: 20px;
            margin-bottom: 20px;
        }

        .src-notifications-view .src-notifications-card-heading h2 {
            margin-bottom: 5px;
            color: #232930;
            font-size: 1.2rem;
            font-weight: 700;
        }

        .src-notifications-view .src-notifications-card-heading p {
            color: #6b737d;
            font-size: 0.9rem;
        }

        .src-notifications-view .src-notification-read-all-button {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 15px;
            color: #fff;
            background: #9e1b24;
            border: 1px solid #9e1b24;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 650;
            transition: background-color 160ms ease, border-color 160ms ease, box-shadow 160ms ease;
        }

        .src-notifications-view .src-notification-read-all-button:hover {
            color: #fff;
            background: #8e1921;
            border-color: #8e1921;
            box-shadow: 0 4px 10px rgba(142, 25, 33, 0.22);
        }

        .src-notifications-view .src-notification-read-all-button:focus-visible,
        .src-notifications-view .src-notification-open-button:focus-visible {
            outline: 3px solid rgba(158, 27, 36, 0.24);
            outline-offset: 2px;
        }

        .src-notifications-view .src-notification-list {
            display: grid;
            gap: 12px;
        }

        .src-notifications-view .src-notification-row {
            position: relative;
            gap: 16px;
            min-width: 0;
            padding: 17px 18px;
            background: #fff;
            border: 1px solid #e7e9ec;
            border-left: 4px solid transparent;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(34, 39, 45, 0.025);
            transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
        }

        .src-notifications-view .src-notification-row:hover {
            transform: translateY(-1px);
            box-shadow: 0 7px 18px rgba(34, 39, 45, 0.07);
        }

        .src-notifications-view .src-notification-row.is-unread {
            background: #fffafa;
            border-left-color: #9e1b24;
        }

        .src-notifications-view .src-notification-icon {
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            color: #8e1921;
            background: #f7e9ea;
            border: 1px solid #f0dcde;
            border-radius: 50%;
            font-size: 1rem;
        }

        .src-notifications-view .src-notification-content {
            align-self: center;
        }

        .src-notifications-view .src-notification-title-row {
            gap: 9px;
        }

        .src-notifications-view .src-notification-title-row h3 {
            color: #242a31;
            font-size: 0.98rem;
            font-weight: 700;
        }

        .src-notifications-view .src-notification-content p {
            margin: 5px 0 7px;
            color: #4c5560;
            font-size: 0.92rem;
            font-weight: 500;
            line-height: 1.55;
        }

        .src-notifications-view .src-notification-new-badge {
            padding: 4px 9px;
            color: #8e1921;
            background: #f7e9ea;
            font-size: 0.7rem;
            letter-spacing: 0.01em;
        }

        .src-notifications-view .src-notification-content time {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 9px;
            color: #69727d;
            background: #f1f3f5;
            border-radius: 999px;
            font-size: 0.75rem;
        }

        .src-notifications-view .src-notification-row > form {
            flex: 0 0 auto;
            margin: 0;
        }

        .src-notifications-view .src-notification-open-button {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 13px;
            color: #414952;
            background: #fff;
            border: 1px solid #d9dde2;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: color 160ms ease, background-color 160ms ease, border-color 160ms ease;
        }

        .src-notifications-view .src-notification-open-button:hover {
            color: #8e1921;
            background: #fffafa;
            border-color: #d7b5b8;
        }

        .src-notifications-view .src-notifications-empty {
            padding: 52px 16px;
        }

        .src-notifications-view .src-pagination {
            margin: 18px 0 0;
            padding: 12px 14px;
            border-color: #e7e9ec;
            border-radius: 12px;
        }

        .src-notifications-view .src-pagination-size select {
            min-height: 36px;
            padding: 6px 28px 6px 10px;
            border-color: #d9dde2;
            border-radius: 8px;
            font-size: 0.82rem;
        }

        .src-notifications-view .src-pagination-links nav a,
        .src-notifications-view .src-pagination-links nav li > span {
            min-width: 36px;
            min-height: 36px;
            border-radius: 8px;
        }

        .src-notifications-footer {
            padding: 18px 12px 4px;
            color: #737b85;
            font-size: 0.78rem;
            text-align: center;
        }

        @media (max-width: 767.98px) {
            .src-notifications-hero {
                align-items: flex-start;
                flex-direction: column;
                gap: 16px;
                padding: 18px;
            }

            .src-notification-filters {
                max-width: 100%;
                overflow-x: auto;
            }

            .src-notification-filters span {
                padding: 0 12px;
            }

            .src-notifications-view .src-notifications-card {
                padding: 17px;
            }

            .src-notifications-view .src-notifications-card-heading {
                align-items: stretch;
                flex-direction: column;
                gap: 14px;
            }

            .src-notifications-view .src-notifications-card-heading form,
            .src-notifications-view .src-notification-read-all-button {
                width: 100%;
            }

            .src-notifications-view .src-notification-row {
                align-items: flex-start;
                flex-wrap: wrap;
                gap: 12px;
                padding: 15px;
            }

            .src-notifications-view .src-notification-content {
                flex: 1 1 calc(100% - 58px);
            }

            .src-notifications-view .src-notification-row > form {
                width: 100%;
                margin-left: 56px;
            }

            .src-notifications-view .src-notification-open-button {
                width: 100%;
            }

            .src-notifications-view .src-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .src-notifications-view .src-pagination-size {
                flex-wrap: wrap;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .src-notifications-view *,
            .src-notifications-hero * {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
@stop

@section('content_header')
    <section class="src-page-hero src-notifications-hero">
        <div class="src-notifications-hero-main">
            <span class="src-notifications-brand-logo">
                <img src="{{ asset('vendor/adminlte/dist/img/logo.png') }}" alt="Escudo de la Universidad de Pamplona">
            </span>
            <span class="src-notifications-hero-icon" aria-hidden="true">
                <i class="fas fa-bell src-page-hero-icon"></i>
            </span>
            <div>
                <span class="src-availability-eyebrow">AVISOS Y RECORDATORIOS</span>
                <h1>Notificaciones</h1>
                <p>Consulta confirmaciones, recordatorios y novedades de tus reservas.</p>
            </div>
        </div>
        <div class="src-notification-filters" role="group" aria-label="Filtros visuales de notificaciones">
            <span class="is-active" aria-current="true">Todas</span>
            <span>No leídas</span>
            <span>Leídas</span>
        </div>
    </section>
@stop

@section('content')
    <div class="src-notifications-view">
        <section class="src-notifications-card">
            <div class="src-notifications-card-heading">
                <div>
                    <h2>Historial de notificaciones</h2>
                    <p>Las notificaciones nuevas aparecen resaltadas.</p>
                </div>
                @if ($notificaciones->isNotEmpty())
                    <form action="{{ route('notificaciones.leer-todas') }}" method="POST">
                        @csrf
                        <button class="src-notification-read-all-button" type="submit">
                            <i class="fas fa-check-double" aria-hidden="true"></i>
                            Marcar todas como leídas
                        </button>
                    </form>
                @endif
            </div>

            <div class="src-notification-list">
                @forelse ($notificaciones as $notificacion)
                    @php($datos = $notificacion->data)
                    <article class="src-notification-row {{ $notificacion->read_at ? '' : 'is-unread' }}">
                        <span class="src-notification-icon">
                            <i class="fas {{ match ($datos['tipo'] ?? '') {
                                'fin' => 'fa-hourglass-end',
                                'fin_15', 'fin_10', 'fin_5' => 'fa-hourglass-end',
                                'inicio' => 'fa-clock',
                                'confirmacion' => 'fa-calendar-check',
                                'no_show' => 'fa-user-clock',
                                default => 'fa-bell',
                            } }}" aria-hidden="true"></i>
                        </span>
                        <div class="src-notification-content">
                            <div class="src-notification-title-row">
                                <h3>{{ $datos['titulo'] ?? 'Notificación' }}</h3>
                                @unless ($notificacion->read_at)
                                    <span class="src-notification-new-badge">Nueva</span>
                                @endunless
                            </div>
                            <p>{{ $datos['mensaje'] ?? '' }}</p>
                            <time datetime="{{ $notificacion->created_at->toIso8601String() }}">
                                <i class="far fa-clock" aria-hidden="true"></i>
                                {{ $notificacion->created_at->locale('es')->diffForHumans() }}
                            </time>
                        </div>
                        <form action="{{ route('notificaciones.leer', $notificacion->id) }}" method="POST">
                            @csrf
                            <button class="src-notification-open-button" type="submit">
                                <i class="far fa-eye" aria-hidden="true"></i>
                                Ver detalle
                            </button>
                        </form>
                    </article>
                @empty
                    <div class="src-notifications-empty">
                        <span><i class="far fa-bell-slash" aria-hidden="true"></i></span>
                        <h3>Todo al día</h3>
                        <p>Cuando haya novedades sobre tus reservas, aparecerán aquí.</p>
                    </div>
                @endforelse
            </div>

            <x-src-pagination :items="$notificaciones" />
        </section>
        <footer class="src-notifications-footer">
            © {{ date('Y') }} Sistema de Reserva de Computadores (S.R.C.) · Universidad de Pamplona
        </footer>
    </div>
@stop
