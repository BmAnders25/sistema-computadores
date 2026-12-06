<style>
    .src-notification-dropdown {
        max-height: 390px;
        overflow-y: auto;
        color: #344054;
        background: #fff;
    }

    .src-notification-dropdown-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        color: #fff;
        background: linear-gradient(120deg, #8e1921, #9e1b24);
        font-size: 0.84rem;
        font-weight: 700;
    }

    .src-notification-dropdown-brand img {
        width: 28px;
        height: 32px;
        object-fit: contain;
        padding: 2px;
        background: #fff;
        border-radius: 5px;
    }

    .src-notification-dropdown form {
        margin: 0;
    }

    .src-notification-dropdown-item {
        display: flex;
        width: 100%;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        color: inherit;
        text-align: left;
        background: #fff;
        border: 0;
        border-bottom: 1px solid #edf0f3;
    }

    .src-notification-dropdown-item:hover,
    .src-notification-dropdown-item.is-unread {
        background: #fff8f8;
    }

    .src-notification-dropdown-item.is-unread {
        border-left: 3px solid #9e1b24;
    }

    .src-notification-dropdown-item:focus-visible,
    .src-notification-read-all button:focus-visible {
        outline: 3px solid rgba(158, 27, 36, 0.25);
        outline-offset: -3px;
    }

    .src-notification-dropdown .src-notification-icon {
        display: inline-flex;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        color: #8e1921;
        background: #f8e9ea;
        border-radius: 10px;
    }

    .src-notification-dropdown-copy {
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 3px;
    }

    .src-notification-dropdown-copy strong {
        color: #252b33;
        font-size: 0.82rem;
    }

    .src-notification-dropdown-copy span {
        color: #4b5563;
        font-size: 0.76rem;
        line-height: 1.4;
    }

    .src-notification-dropdown-copy small,
    .src-notification-dropdown-empty {
        color: #68717d;
        font-size: 0.72rem;
    }

    .src-notification-dropdown-empty {
        margin: 0;
        padding: 18px;
        text-align: center;
    }

    .src-notification-read-all {
        padding: 11px 14px;
        text-align: center;
        background: #fff;
    }

    .src-notification-read-all button {
        width: 100%;
        padding: 9px 12px;
        color: #fff;
        background: #9e1b24;
        border: 1px solid #9e1b24;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 700;
    }

    .src-notification-read-all button:hover {
        background: #8e1921;
        border-color: #8e1921;
    }
</style>

<div class="src-notification-dropdown">
    <div class="src-notification-dropdown-brand">
        <img src="{{ asset('vendor/adminlte/dist/img/logo.png') }}" alt="">
        <span>Notificaciones · S.R.C. Universidad de Pamplona</span>
    </div>
    @forelse ($notificaciones as $notificacion)
        @php($datos = $notificacion->data)
        <form action="{{ route('notificaciones.leer', $notificacion->id) }}" method="POST">
            @csrf
            <button type="submit" class="src-notification-dropdown-item {{ $notificacion->read_at ? '' : 'is-unread' }}">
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
                <span class="src-notification-dropdown-copy">
                    <strong>{{ $datos['titulo'] ?? 'Notificación' }}</strong>
                    <span>{{ $datos['mensaje'] ?? '' }}</span>
                    <small>{{ $notificacion->created_at->locale('es')->diffForHumans() }}</small>
                </span>
            </button>
        </form>
    @empty
        <p class="src-notification-dropdown-empty">No tienes notificaciones recientes.</p>
    @endforelse

    <form action="{{ route('notificaciones.leer-todas') }}" method="POST" class="src-notification-read-all">
        @csrf
        <button type="submit"><i class="fas fa-check-double" aria-hidden="true"></i> Marcar todas como leídas</button>
    </form>
</div>
