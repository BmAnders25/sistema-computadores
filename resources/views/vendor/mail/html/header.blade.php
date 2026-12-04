@props(['url'])
<tr>
<td class="header" bgcolor="#7B1E24" style="padding:18px 24px;background-color:#7B1E24;background-image:linear-gradient(135deg,#7B1E24 0%,#A6262E 100%);">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td width="55" valign="middle" style="width:55px;padding-right:24px;text-align:left;vertical-align:middle;">
<img src="{{ asset('vendor/adminlte/dist/img/logo.png') }}?v={{ filemtime(public_path('vendor/adminlte/dist/img/logo.png')) }}" height="64" alt="Escudo de la Universidad de Pamplona" style="display:block;height:64px;width:auto;max-width:none;object-fit:contain;object-position:center;vertical-align:middle;background-color:transparent;border:0;">
</td>
<td valign="middle" style="vertical-align:middle;">
<a href="{{ $url }}" style="display:inline-block;color:#FFFFFF;font-family:Arial,Helvetica,sans-serif;font-size:17px;font-weight:bold;line-height:1.4;text-decoration:none;">
S.R.C. · Universidad de Pamplona
</a>
</td>
</tr>
</table>
</td>
</tr>
