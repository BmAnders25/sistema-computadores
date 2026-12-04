@extends('adminlte::auth.passwords.email')

@include('partials.toggle-password-script')

@php
    $passwordEmailUrl = View::getSection('password_email_url') ?? config('adminlte.password_email_url', 'password/email');

    if (config('adminlte.use_route_url', false)) {
        $passwordEmailUrl = $passwordEmailUrl ? route($passwordEmailUrl) : '';
    } else {
        $passwordEmailUrl = $passwordEmailUrl ? url($passwordEmailUrl) : '';
    }
@endphp

@section('auth_header')
    <div class="login-box-msg">Recuperar contraseña</div>
@stop

@section('auth_body')
    <div class="auth-body-container">
        <p class="password-form-description">
            Ingresa el correo asociado a tu cuenta y te enviaremos un enlace para crear una contraseña nueva.
        </p>

        @if (session('status'))
            <div class="alert alert-success border-0 small py-2 px-3 mb-3 text-center" role="status">
                Te enviamos un enlace para restablecer tu contraseña. Revisa tu correo.
            </div>
        @endif

        <form action="{{ $passwordEmailUrl }}" method="post">
            @csrf

            <div class="form-group mb-4">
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

            <button type="submit" class="btn btn-restablecer">
                <span class="fas fa-paper-plane" aria-hidden="true"></span>
                Enviar enlace de recuperación
            </button>
        </form>
    </div>
@stop
