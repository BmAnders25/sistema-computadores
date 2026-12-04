@extends('adminlte::auth.passwords.reset')

@include('partials.toggle-password-script')

@php
    $passResetUrl = View::getSection('password_reset_url') ?? config('adminlte.password_reset_url', 'password/reset');

    if (config('adminlte.use_route_url', false)) {
        $passResetUrl = $passResetUrl ? route($passResetUrl) : '';
    } else {
        $passResetUrl = $passResetUrl ? url($passResetUrl) : '';
    }
@endphp

@section('auth_header')
    <div class="login-box-msg">Crear nueva contraseña</div>
@stop

@section('auth_body')
    <div class="auth-body-container">
        <p class="password-form-description">
            Elige una contraseña segura para volver a acceder a tu cuenta.
        </p>

        <form action="{{ $passResetUrl }}" method="post">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group mb-3">
                <label class="password-form-label" for="email">Correo electrónico</label>
                <div class="input-group">
                    <input id="email" type="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" placeholder="nombre@unipamplona.edu.co"
                           autocomplete="email" autofocus>
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-envelope" aria-hidden="true"></span>
                        </div>
                    </div>
                    @error('email')
                        <span class="invalid-feedback text-left font-weight-normal mt-2 d-block" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>

            <div class="form-group mb-3">
                <label class="password-form-label" for="password">Nueva contraseña</label>
                <div class="input-group">
                    <input id="password" type="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Ingresa tu nueva contraseña" autocomplete="new-password">
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-lock" aria-hidden="true"></span>
                        </div>
                    </div>
                    @error('password')
                        <span class="invalid-feedback text-left font-weight-normal mt-2 d-block" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>

            <div class="form-group mb-4">
                <label class="password-form-label" for="password_confirmation">Confirmar nueva contraseña</label>
                <div class="input-group">
                    <input id="password_confirmation" type="password" name="password_confirmation"
                           class="form-control @error('password_confirmation') is-invalid @enderror"
                           placeholder="Repite tu nueva contraseña" autocomplete="new-password">
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-lock" aria-hidden="true"></span>
                        </div>
                    </div>
                    @error('password_confirmation')
                        <span class="invalid-feedback text-left font-weight-normal mt-2 d-block" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-restablecer">
                <span class="fas fa-key" aria-hidden="true"></span>
                Guardar nueva contraseña
            </button>
        </form>
    </div>
@stop