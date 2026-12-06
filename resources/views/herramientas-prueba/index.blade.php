@extends('adminlte::page')

@section('title', 'Herramientas de prueba')

@section('content_header')
    <x-src-page-hero
        eyebrow="ADMINISTRACIÓN · ENTORNO LOCAL"
        title="Herramientas de prueba"
        description="Ejecuta recordatorios y escenarios controlados sin usar la terminal."
        icon="fas fa-vial" />
@stop

@section('content')
    <div class="src-test-tools">
        @if (session('resultado'))
            <section class="src-test-tools-result" role="status">
                <strong>Resultado de la ejecución</strong>
                <pre>{{ session('resultado') }}</pre>
            </section>
        @endif

        <section class="src-test-tools-card">
            <header>
                <span><i class="fas fa-bell" aria-hidden="true"></i></span>
                <div>
                    <h2>Recordatorios</h2>
                    <p>Incluye inicio dinámico, fin a 15/10/5 minutos y uso. Reinicia los escenarios y ejecuta la evaluación para generar los avisos pendientes.</p>
                </div>
            </header>
            <div class="src-test-tools-actions">
                <form action="{{ route('herramientas.prueba.recordatorios') }}" method="POST">
                    @csrf
                    <button class="src-test-tools-primary" type="submit">
                        <i class="fas fa-play" aria-hidden="true"></i> Ejecutar recordatorios ahora
                    </button>
                </form>
                <form action="{{ route('herramientas.prueba.reiniciar') }}" method="POST">
                    @csrf
                    <button class="src-test-tools-secondary" type="submit">
                        <i class="fas fa-redo" aria-hidden="true"></i> Reiniciar escenarios
                    </button>
                </form>
            </div>
        </section>

        <section class="src-test-tools-card">
            <header>
                <span><i class="fas fa-users" aria-hidden="true"></i></span>
                <div>
                    <h2>Usuarios de prueba</h2>
                    <p>Impersonación limitada a cuentas con el prefijo <code>prueba.</code>. Para avisos de inicio, fin y uso, reinicia los escenarios y ejecuta los recordatorios; la confirmación de reserva es una prueba distinta.</p>
                </div>
            </header>

            <div class="table-responsive">
                <table class="table src-test-tools-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Escenario</th>
                            <th>Estado de reserva</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($usuarios as $usuario)
                            @php
                                $reservasUsuario = $reservasPorUsuario->get($usuario->id, collect());
                                $reservaActual = $reservasUsuario->first();
                                $escenario = \Illuminate\Support\Str::before(
                                    \Illuminate\Support\Str::after($usuario->email, 'prueba.'),
                                    '@'
                                );
                                $escenario = match ($escenario) {
                                    'fin' => 'Fin · 15 minutos',
                                    'fin10' => 'Fin · 10 minutos',
                                    'fin5' => 'Fin · 5 minutos',
                                    'inicio' => 'Inicio · tiempo dinámico',
                                    'uso' => 'En uso · periódico',
                                    default => $escenario,
                                };
                            @endphp
                            <tr>
                                <td><strong>{{ $usuario->name }}</strong><small>{{ $usuario->email }}</small></td>
                                <td>{{ optional($usuario->roles->first())->name ?? 'Sin rol' }}</td>
                                <td>{{ $escenario }}</td>
                                <td>
                                    @if ($reservasUsuario->isNotEmpty())
                                        {{ $reservasUsuario->map(fn ($reserva) => $reserva->estado_etiqueta)->unique()->implode(', ') }}
                                    @else
                                        <span class="text-muted">Sin reserva</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="src-test-tools-row-actions">
                                        <form action="{{ route('herramientas.prueba.impersonar', $usuario) }}" method="POST">
                                            @csrf
                                            <button class="src-test-tools-small-action" type="submit">Entrar como</button>
                                        </form>
                                        @if ($reservasUsuario->isNotEmpty())
                                            <form action="{{ route('herramientas.prueba.confirmacion', $usuario) }}" method="POST">
                                                @csrf
                                                <button class="src-test-tools-small-action is-secondary" type="submit">Probar reserva registrada</button>
                                            </form>
                                        @endif
                                    </div>
                                    @if ($reservaActual)
                                        <div class="src-test-tools-row-actions src-test-tools-lifecycle-actions">
                                            @if ($reservaActual->estado === 'pendiente')
                                                @if ($reservaActual->aula_id && auth()->user()->can('editar-reservas'))
                                                    <form action="{{ route('reservas.update', $reservaActual) }}" method="POST" class="js-test-transition-confirm" data-confirm-title="¿Marcar el aula en uso?" data-confirm-text="Se cambiará la reserva de prueba a entregada y se notificará a su propietario." data-confirm-button="Sí, marcar en uso">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="estado" value="entregada">
                                                        <button class="src-test-tools-small-action is-secondary" type="submit">Probar entregada</button>
                                                    </form>
                                                @endif
                                                @can('aprobar-reservas')
                                                    <form action="{{ route('reservas.confirmar', $reservaActual) }}" method="POST" class="js-test-transition-confirm" data-confirm-title="¿Aprobar esta reserva de prueba?" data-confirm-text="La reserva quedará preparada para registrar la entrega." data-confirm-button="Sí, aprobar">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="src-test-tools-small-action is-secondary" type="submit">Aprobar para entrega</button>
                                                    </form>
                                                @endcan
                                                @can('cancelar-reservas')
                                                    <form action="{{ route('reservas.destroy', $reservaActual) }}" method="POST" class="js-test-transition-confirm" data-confirm-title="¿Cancelar esta reserva de prueba?" data-confirm-text="Se liberará el recurso y el propietario recibirá la notificación de cancelación." data-confirm-button="Sí, cancelar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="src-test-tools-small-action is-secondary" type="submit">Probar cancelación</button>
                                                    </form>
                                                @endcan
                                                @if (auth()->user()->hasAnyRole(['Administracion', 'Celador']) && auth()->user()->can('registrar-entregas'))
                                                    <form action="{{ route('reservas.no-presentada', $reservaActual) }}" method="POST" class="js-test-transition-confirm" data-confirm-title="¿Marcar como no presentada?" data-confirm-text="Se liberará el recurso y el propietario recibirá el aviso de inasistencia." data-confirm-button="Sí, marcar">
                                                        @csrf
                                                        <button class="src-test-tools-small-action is-secondary" type="submit">Probar no presentación</button>
                                                    </form>
                                                @endif
                                            @elseif ($reservaActual->estado === 'confirmada' && $reservaActual->computador_id)
                                                @can('registrar-entregas')
                                                    <form action="{{ route('entregas.entregar', $reservaActual) }}" method="POST" class="js-test-transition-confirm" data-confirm-title="¿Registrar la entrega?" data-confirm-text="El propietario recibirá la notificación de entrega." data-confirm-button="Sí, entregar">
                                                        @csrf
                                                        <button class="src-test-tools-small-action is-secondary" type="submit">Probar entrega</button>
                                                    </form>
                                                @endcan
                                            @elseif ($reservaActual->estado === 'entregada' && $reservaActual->computador_id)
                                                @can('registrar-devoluciones')
                                                    <form action="{{ route('entregas.devolver', $reservaActual) }}" method="POST" class="js-test-transition-confirm" data-confirm-title="¿Registrar la devolución?" data-confirm-text="El propietario recibirá la notificación de devolución." data-confirm-button="Sí, devolver">
                                                        @csrf
                                                        <button class="src-test-tools-small-action is-secondary" type="submit">Probar devolución</button>
                                                    </form>
                                                @endcan
                                            @elseif ($reservaActual->estado === 'entregada' && $reservaActual->aula_id && auth()->user()->can('editar-reservas'))
                                                <form action="{{ route('reservas.update', $reservaActual) }}" method="POST" class="js-test-transition-confirm" data-confirm-title="¿Finalizar esta reserva de aula?" data-confirm-text="El propietario recibirá la notificación de devolución." data-confirm-button="Sí, finalizar">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="estado" value="devuelta">
                                                    <button class="src-test-tools-small-action is-secondary" type="submit">Probar devolución</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="src-test-tools-empty">No hay usuarios de prueba. Reinicia los escenarios para crearlos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@stop

@section('js')
    <script>
        document.querySelectorAll('.js-test-transition-confirm').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.Swal) {
                    return;
                }

                event.preventDefault();
                Swal.fire({
                    title: form.dataset.confirmTitle,
                    text: form.dataset.confirmText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#9e1b24',
                    cancelButtonColor: '#778087',
                    confirmButtonText: form.dataset.confirmButton,
                    cancelButtonText: 'Volver'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@stop
