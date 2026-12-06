@props(['url'])
<tr>
<td class="header" bgcolor="#8E1921" style="padding:16px 24px;background-color:#8E1921;background-image:linear-gradient(135deg,#8E1921 0%,#9E1B24 100%);">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td width="52" valign="middle" style="width:52px;padding-right:18px;text-align:left;vertical-align:middle;">
<img src="{{ asset('vendor/adminlte/dist/img/logo.png') }}?v={{ filemtime(public_path('vendor/adminlte/dist/img/logo.png')) }}" width="48" height="56" alt="Escudo de la Universidad de Pamplona" style="display:block;width:48px;height:56px;max-width:none;object-fit:contain;object-position:center;vertical-align:middle;background-color:transparent;border:0;">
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
