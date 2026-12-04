<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>S.R.C. · Universidad de Pamplona</title>
</head>
<body style="margin:0;padding:0;background-color:#F8F9FB;color:#212529;font-family:Arial,Helvetica,sans-serif;">
    <div style="display:none!important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;max-height:0;max-width:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;">
        @yield('preheader')
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F8F9FB" style="width:100%;margin:0;padding:0;background-color:#F8F9FB;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px;background-color:#FFFFFF;border:1px solid #E5E7EB;border-radius:14px;border-collapse:separate;overflow:hidden;">
                    <tr>
                        <td bgcolor="#7B1E24" style="padding:18px 24px;background-color:#7B1E24;background-image:linear-gradient(135deg,#7B1E24 0%,#A6262E 100%);">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="55" align="left" valign="middle" style="width:55px;padding-right:23px;text-align:left;vertical-align:middle;">
                                        <img src="{{ $message->embed(public_path('vendor/adminlte/dist/img/logo.png')) }}" height="64" alt="Escudo de la Universidad de Pamplona" style="display:block;height:64px;width:auto;max-width:100%;border:0;">
                                    </td>
                                    <td valign="middle" style="color:#FFFFFF;font-family:Arial,Helvetica,sans-serif;font-size:17px;font-weight:bold;line-height:1.4;">
                                        S.R.C. · Universidad de Pamplona
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 30px 24px;background-color:#FFFFFF;color:#212529;font-family:Arial,Helvetica,sans-serif;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td align="center" bgcolor="#F8F9FB" style="padding:17px 20px;background-color:#F8F9FB;border-top:1px solid #E5E7EB;color:#6C757D;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;">
                            <strong style="color:#495057;font-size:14px;">Sistema de Reserva de Computadores (S.R.C.)</strong><br>
                            Mensaje automático, no respondas a este correo.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
