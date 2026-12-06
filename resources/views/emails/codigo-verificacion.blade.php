@extends('emails.layout')

@section('preheader')
    Tu código de verificación vence en 5 minutos. Ingresa los 6 dígitos para iniciar sesión.
@endsection

@section('content')
    <p style="margin:0 0 10px;color:#212529;font-family:Arial,Helvetica,sans-serif;font-size:18px;font-weight:bold;line-height:1.4;">
        Hola, {{ $nombre }}
    </p>
    <p style="margin:0 0 20px;color:#343A40;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;">
        Usa este código para iniciar sesión en el Sistema de Reserva de Computadores.
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFF8F8" style="width:100%;margin:0 0 18px;background-color:#FFF8F8;border:1px dashed #9E1B24;border-radius:10px;">
        <tr>
            <td align="center" style="padding:18px 10px;color:#8E1921;font-family:'Courier New',Courier,monospace;font-size:36px;font-weight:bold;letter-spacing:6px;line-height:1.25;white-space:nowrap;user-select:all;-webkit-user-select:all;">
                {{ $codigo }}
            </td>
        </tr>
    </table>
    <p style="margin:0 0 18px;padding:12px 14px;background-color:#FFF8F8;border:1px solid #F0DCDE;border-radius:8px;color:#8E1921;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;line-height:1.5;">
        <span aria-hidden="true">&#9200;</span>&nbsp; Vence en 5 minutos.
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#FFF8F8" style="width:100%;background-color:#FFF8F8;border-left:4px solid #9E1B24;">
        <tr>
            <td style="padding:13px 15px;color:#495057;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;">
                Si no fuiste tú, ignora este mensaje y no compartas este código con nadie. El equipo de S.R.C. nunca te lo pedirá.
            </td>
        </tr>
    </table>
@endsection
