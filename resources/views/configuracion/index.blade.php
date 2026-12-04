@extends('adminlte::page')

@section('title', 'Integrantes del Equipo')

@section('content_header')
    <div class="src-team-heading">
        <nav class="src-team-breadcrumb" aria-label="Ruta de navegación">
            <a href="{{ route('configuracion.index') }}">Configuración</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Integrantes del Equipo</span>
        </nav>

        <div class="src-team-heading-row">
            <div>
                <h1>Integrantes del Equipo</h1>
                <p>Conoce a las personas que hacen posible el Sistema de Reserva de Computadores.</p>
            </div>
            <button
                type="button"
                class="src-team-add-button"
                disabled
                title="La gestión de integrantes aún no está habilitada."
                aria-label="Añadir nuevo integrante; acción aún no disponible"
            >
                <i class="fas fa-plus" aria-hidden="true"></i>
                Añadir Nuevo Integrante
            </button>
        </div>
    </div>
@stop

@section('css')
    <style>
        .src-team-heading {
            padding: 8px 0 18px;
        }

        .src-team-breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 12px;
            color: #6c757d;
            font-size: 13px;
        }

        .src-team-breadcrumb a {
            color: #8e1921;
            text-decoration: none;
        }

        .src-team-breadcrumb a:hover {
            color: #7d131a;
            text-decoration: underline;
        }

        .src-team-heading-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .src-team-heading-row h1 {
            margin: 0;
            color: #212529;
            font-size: clamp(24px, 3vw, 30px);
            font-weight: 700;
        }

        .src-team-heading-row p {
            margin: 6px 0 0;
            color: #6c757d;
            font-size: 14px;
        }

        .src-team-add-button {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 10px 16px;
            border: 0;
            border-radius: 9px;
            background: #9e1b24;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
        }

        .src-team-add-button:not(:disabled):hover {
            background: #7d131a;
        }

        .src-team-add-button:disabled {
            cursor: not-allowed;
            opacity: .78;
        }

        .src-team-add-button:focus-visible,
        .src-team-search:focus-visible,
        .src-team-contact-link:focus-visible,
        .src-team-profile summary:focus-visible {
            outline: 3px solid rgba(158, 27, 36, .25);
            outline-offset: 2px;
        }

        .src-team-page {
            padding: 20px;
            border: 1px solid #eceff1;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 5px 20px rgba(27, 39, 51, .045);
        }

        .src-team-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        .src-team-toolbar-copy strong {
            display: block;
            color: #212529;
            font-size: 16px;
        }

        .src-team-toolbar-copy span {
            display: block;
            margin-top: 3px;
            color: #6c757d;
            font-size: 13px;
        }

        .src-team-search-wrap {
            position: relative;
            width: min(100%, 300px);
        }

        .src-team-search-wrap > i {
            position: absolute;
            top: 50%;
            left: 13px;
            color: #8e1921;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .src-team-search {
            width: 100%;
            min-height: 42px;
            padding: 9px 13px 9px 38px;
            border: 1px solid #d8c6c8;
            border-radius: 9px;
            background: #fffafa;
            color: #212529;
            font-size: 14px;
            transition: border-color .18s ease, box-shadow .18s ease;
        }

        .src-team-search::placeholder {
            color: #6c757d;
            opacity: 1;
        }

        .src-team-search:focus {
            border-color: #9e1b24;
            box-shadow: 0 0 0 3px rgba(158, 27, 36, .1);
            outline: 0;
        }

        .src-team-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .src-team-card {
            min-width: 0;
            padding: 19px;
            border: 1px solid #eceff1;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 5px 14px rgba(27, 39, 51, .07);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }

        .src-team-card:hover {
            transform: translateY(-3px);
            border-color: #e5c4c7;
            box-shadow: 0 10px 24px rgba(27, 39, 51, .12);
        }

        .src-team-card-header {
            display: flex;
            align-items: flex-start;
            gap: 13px;
        }

        .src-team-avatar {
            display: grid;
            width: 62px;
            height: 62px;
            flex: 0 0 62px;
            place-items: center;
            overflow: hidden;
            border: 2px solid #fdecec;
            border-radius: 50%;
            background: linear-gradient(145deg, #8e1921, #c44a52);
            color: #fff;
            font-size: 18px;
            font-weight: 700;
        }

        .src-team-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .src-team-person {
            min-width: 0;
            flex: 1;
            padding-top: 3px;
        }

        .src-team-person h2 {
            margin: 0;
            color: #212529;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .src-team-person p {
            margin: 5px 0 0;
            color: #6c757d;
            font-size: 13px;
            line-height: 1.45;
        }

        .src-team-status {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 6px;
            padding: 5px 8px;
            border-radius: 999px;
            background: #e8f8ef;
            color: #1e8449;
            font-size: 11px;
            font-weight: 700;
        }

        .src-team-status::before {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
            content: "";
        }

        .src-team-status-inactive {
            background: #f4f6f7;
            color: #5a6268;
        }

        .src-team-meta {
            margin-top: 18px;
            padding: 12px 0;
            border-top: 1px solid #edf0f2;
            border-bottom: 1px solid #edf0f2;
        }

        .src-team-area {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            color: #5a6268;
            font-size: 13px;
            line-height: 1.45;
        }

        .src-team-area i {
            margin-top: 2px;
            color: #9e1b24;
        }

        .src-team-contact-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 13px;
        }

        .src-team-contact-link,
        .src-team-contact-unavailable,
        .src-team-profile summary {
            display: inline-flex;
            width: 34px;
            height: 34px;
            align-items: center;
            justify-content: center;
            border: 1px solid #f3dfe1;
            border-radius: 9px;
            background: #fffafa;
            color: #9e1b24;
            font-size: 14px;
            text-decoration: none;
            transition: background .18s ease, color .18s ease, border-color .18s ease;
        }

        .src-team-contact-link:hover,
        .src-team-profile[open] summary,
        .src-team-profile summary:hover {
            border-color: #9e1b24;
            background: #9e1b24;
            color: #fff;
        }

        .src-team-contact-unavailable {
            border-color: #eceff1;
            background: #f7f8f9;
            color: #8a9298;
            cursor: not-allowed;
        }

        .src-team-profile {
            position: relative;
        }

        .src-team-profile summary {
            cursor: pointer;
            list-style: none;
        }

        .src-team-profile summary::-webkit-details-marker {
            display: none;
        }

        .src-team-profile-panel {
            position: absolute;
            z-index: 2;
            bottom: calc(100% + 9px);
            left: 0;
            width: min(250px, 72vw);
            padding: 12px;
            border: 1px solid #eceff1;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(27, 39, 51, .15);
            color: #5a6268;
            font-size: 12px;
            line-height: 1.5;
        }

        .src-team-profile-panel strong {
            display: block;
            margin-bottom: 3px;
            color: #212529;
        }

        .src-team-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 14px;
        }

        .src-team-role {
            display: inline-flex;
            max-width: 100%;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border: 1px solid #f3dfe1;
            border-radius: 999px;
            background: #fdecec;
            color: #8e1921;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .src-team-empty,
        .src-team-no-results {
            grid-column: 1 / -1;
            padding: 38px 20px;
            border: 1px dashed #e2c6c8;
            border-radius: 12px;
            background: #fffafa;
            color: #6c757d;
            text-align: center;
        }

        .src-team-empty i,
        .src-team-no-results i {
            display: block;
            margin-bottom: 10px;
            color: #9e1b24;
            font-size: 25px;
        }

        .src-team-empty strong,
        .src-team-no-results strong {
            display: block;
            margin-bottom: 4px;
            color: #212529;
        }

        .src-team-grid [hidden] {
            display: none !important;
        }

        .src-team-footnote {
            margin: 17px 0 0;
            color: #6c757d;
            font-size: 12px;
        }

        @media (max-width: 991.98px) {
            .src-team-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 767.98px) {
            .src-team-heading-row,
            .src-team-toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .src-team-add-button {
                align-self: flex-start;
            }

            .src-team-search-wrap {
                width: 100%;
            }
        }

        @media (max-width: 575.98px) {
            .src-team-page {
                padding: 14px;
            }

            .src-team-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 13px;
            }

            .src-team-card {
                padding: 16px;
            }

            .src-team-status {
                padding: 5px 7px;
                font-size: 10px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .src-team-card,
            .src-team-contact-link,
            .src-team-profile summary,
            .src-team-search {
                transition: none;
            }
        }
    </style>
@stop

@section('content')
    @php
        if (!isset($integrantes)) {
            $integrantes = collect([
                [
                    'nombre' => 'Leonardo Prado Rodríguez',
                    'cargo' => 'Director del proyecto',
                    'area' => 'Dirección y coordinación del proyecto S.R.C.',
                    'rol' => 'Dirección del proyecto',
                    'estado' => 'activo',
                    'foto' => asset('vendor/adminlte/dist/img/Leonardo.jpeg'),
                ],
                [
                    'nombre' => 'Breekman Anderson Martínez Pérez',
                    'cargo' => 'Desarrollador del sistema y CEO del sistema',
                    'area' => 'Desarrollo y dirección del sistema S.R.C.',
                    'rol' => 'Desarrollo · CEO',
                    'estado' => 'activo',
                    'foto' => asset('vendor/adminlte/dist/img/Breekman.jpeg'),
                ],
                [
                    'nombre' => 'Kevin Snneider Gelves Sánchez',
                    'cargo' => 'Recursos humanos',
                    'area' => 'Gestión de recursos humanos del proyecto.',
                    'rol' => 'Recursos humanos',
                    'estado' => 'activo',
                    'foto' => asset('vendor/adminlte/dist/img/Kevin.jpeg'),
                ],
                [
                    'nombre' => 'Julián Andrés Borrero Trigos',
                    'cargo' => 'Diseñador UX/UI',
                    'area' => 'Diseño de experiencia e interfaz de usuario.',
                    'rol' => 'Diseño UX/UI',
                    'estado' => 'activo',
                    'foto' => null,
                ],
            ]);
        }
    @endphp

    <main class="src-team-page" aria-label="Integrantes del equipo S.R.C.">
        <div class="src-team-toolbar">
            <div class="src-team-toolbar-copy">
                <strong>Equipo del proyecto</strong>
                <span>Busca por nombre, cargo o área de trabajo.</span>
            </div>
            <label class="src-team-search-wrap">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input
                    class="src-team-search"
                    id="src-team-search"
                    type="search"
                    placeholder="Search"
                    aria-label="Buscar integrantes por nombre, cargo o área"
                    autocomplete="off"
                    data-team-search
                >
            </label>
        </div>

        <section class="src-team-grid" aria-label="Integrantes registrados" data-team-grid>
            @forelse ($integrantes as $integrante)
                @php
                    $nombre = data_get($integrante, 'nombre', data_get($integrante, 'name', 'Integrante'));
                    $cargo = data_get($integrante, 'cargo', data_get($integrante, 'rol', 'Integrante del equipo'));
                    $area = data_get($integrante, 'area', '');
                    $rol = data_get($integrante, 'rol', $cargo);
                    $estado = \Illuminate\Support\Str::lower((string) data_get($integrante, 'estado', 'activo'));
                    $activo = in_array($estado, ['activo', 'active', 'online', 'en línea'], true);
                    $estadoEtiqueta = in_array($estado, ['online'], true) ? 'Online' : ($activo ? 'Activo' : 'Inactivo');
                    $foto = data_get($integrante, 'foto');
                    $email = data_get($integrante, 'email');
                    $telefono = data_get($integrante, 'telefono');
                    $nombrePartes = preg_split('/\s+/', trim((string) $nombre), -1, PREG_SPLIT_NO_EMPTY);
                    $iniciales = collect($nombrePartes)
                        ->take(2)
                        ->map(fn ($parte) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($parte, 0, 1)))
                        ->implode('');
                    $textoBusqueda = \Illuminate\Support\Str::lower(implode(' ', [$nombre, $cargo, $area, $rol]));
                @endphp

                <article class="src-team-card" data-team-card data-team-search-text="{{ $textoBusqueda }}">
                    <header class="src-team-card-header">
                        <div class="src-team-avatar" aria-hidden="true">
                            @if ($foto)
                                <img src="{{ $foto }}" alt="" loading="lazy">
                            @else
                                {{ $iniciales }}
                            @endif
                        </div>
                        <div class="src-team-person">
                            <h2>{{ $nombre }}</h2>
                            <p>{{ $cargo }}</p>
                        </div>
                        <span class="src-team-status {{ $activo ? '' : 'src-team-status-inactive' }}">
                            {{ $estadoEtiqueta }}
                        </span>
                    </header>

                    <div class="src-team-meta">
                        <div class="src-team-area">
                            <i class="fas fa-briefcase" aria-hidden="true"></i>
                            <span>{{ $area ?: 'Equipo del Sistema de Reserva de Computadores' }}</span>
                        </div>

                        <div class="src-team-contact-row" aria-label="Accesos de contacto y perfil">
                            @if ($email)
                                <a class="src-team-contact-link" href="mailto:{{ $email }}" aria-label="Enviar correo a {{ $nombre }}" title="Enviar correo">
                                    <i class="fas fa-envelope" aria-hidden="true"></i>
                                </a>
                            @else
                                <span class="src-team-contact-unavailable" aria-label="Correo no registrado" title="Correo no registrado">
                                    <i class="fas fa-envelope" aria-hidden="true"></i>
                                </span>
                            @endif

                            @if ($telefono)
                                <a class="src-team-contact-link" href="tel:{{ $telefono }}" aria-label="Llamar a {{ $nombre }}" title="Llamar">
                                    <i class="fas fa-phone" aria-hidden="true"></i>
                                </a>
                            @else
                                <span class="src-team-contact-unavailable" aria-label="Teléfono no registrado" title="Teléfono no registrado">
                                    <i class="fas fa-phone" aria-hidden="true"></i>
                                </span>
                            @endif

                            <details class="src-team-profile">
                                <summary aria-label="Ver detalles de {{ $nombre }}" title="Ver detalles">
                                    <i class="fas fa-id-card" aria-hidden="true"></i>
                                </summary>
                                <div class="src-team-profile-panel">
                                    <strong>{{ $nombre }}</strong>
                                    <span>{{ $cargo }}</span>
                                    @if ($area)
                                        <br><span>{{ $area }}</span>
                                    @endif
                                </div>
                            </details>
                        </div>
                    </div>

                    <footer class="src-team-card-footer">
                        <span class="src-team-role"><i class="fas fa-user-tag" aria-hidden="true"></i>{{ $rol }}</span>
                    </footer>
                </article>
            @empty
                <div class="src-team-empty">
                    <i class="fas fa-users" aria-hidden="true"></i>
                    <strong>Aún no hay integrantes para mostrar</strong>
                    <span>Cuando se agreguen al equipo, aparecerán aquí.</span>
                </div>
            @endforelse

            @if (count($integrantes))
                <div class="src-team-no-results" data-team-no-results hidden>
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <strong>No encontramos integrantes</strong>
                    <span>Prueba con otro nombre, cargo o área.</span>
                </div>
            @endif
        </section>

        <p class="src-team-footnote">
            S.R.C. · Universidad de Pamplona, Sede Villa del Rosario
        </p>
    </main>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.querySelector('[data-team-search]');
            const cards = Array.from(document.querySelectorAll('[data-team-card]'));
            const noResults = document.querySelector('[data-team-no-results]');

            if (!searchInput || !noResults) {
                return;
            }

            searchInput.addEventListener('input', function () {
                const query = searchInput.value.trim().toLocaleLowerCase();
                let visibleCount = 0;

                cards.forEach(function (card) {
                    const matches = card.dataset.teamSearchText.includes(query);
                    card.hidden = !matches;
                    if (matches) {
                        visibleCount += 1;
                    }
                });

                noResults.hidden = visibleCount > 0;
            });
        });
    </script>
@stop
