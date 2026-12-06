@extends('adminlte::auth.login')

@section('css')
    <style>
        .login-page .auth-body-container .invalid-feedback {
            color: #fff !important;
            font-weight: 600;
            line-height: 1.45;
        }
    </style>
@stop

@include('partials.toggle-password-script')