@extends('emails.layout')

@section('preheader')
{{ $titulo }} · S.R.C. Universidad de Pamplona
@endsection

@section('content')
<h1 style="margin:0 0 18px;color:#8E1921;font-size:23px;line-height:1.3;">{{ $titulo }}</h1>
<p style="margin:0 0 14px;font-size:15px;line-height:1.65;">Hola {{ $nombre }},</p>
<p style="margin:0 0 18px;font-size:15px;line-height:1.65;">{{ $mensaje }}</p>
<div style="margin:0 0 22px;padding:14px 16px;background-color:#F4F4F5;border-left:4px solid #9E1B24;border-radius:6px;">
    <strong style="display:block;margin-bottom:5px;color:#7B1E24;">Motivo de la sanción</strong>
    <span style="font-size:14px;line-height:1.55;">{{ $motivo }}</span>
</div>
<a href="{{ $url }}" style="display:inline-block;padding:12px 20px;background-color:#9E1B24;border-radius:6px;color:#FFFFFF;font-size:14px;font-weight:bold;text-decoration:none;">Volver al inicio de sesión</a>
@endsection
