<x-mail::message>
@if (! empty($greeting))
# {{ $greeting }}
@else
# ¡Hola!
@endif

@foreach ($introLines as $line)
@if ($loop->first)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:12px 0 18px;">
<tr>
<td bgcolor="#fff8f8" style="padding:15px 17px;background-color:#fff8f8;border:1px solid #f0dcde;border-left:4px solid #9e1b24;border-radius:9px;color:#343d4a;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:600;line-height:1.6;">
{{ $line }}
</td>
</tr>
</table>
@else
@php
$separator = strpos($line, ':');
$fieldLabel = $separator !== false ? trim(substr($line, 0, $separator)) : null;
$fieldValue = $separator !== false ? trim(substr($line, $separator + 1)) : $line;
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 9px;">
<tr>
<td bgcolor="#ffffff" style="padding:12px 15px;background-color:#ffffff;border:1px solid #e8e2e3;border-radius:8px;font-family:Arial,Helvetica,sans-serif;">
@if ($fieldLabel !== null)
<span style="display:block;margin-bottom:4px;color:#8e1921;font-size:11px;font-weight:700;letter-spacing:.04em;line-height:1.4;text-transform:uppercase;">
{{ $fieldLabel }}
</span>
@endif
<strong style="display:block;color:#303947;font-size:14px;font-weight:600;line-height:1.55;overflow-wrap:anywhere;">
{{ $fieldValue }}
</strong>
</td>
</tr>
</table>
@endif
@endforeach

@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

@if (! empty($salutation))
{{ $salutation }}
@else
Atentamente,<br>
S.R.C. · Universidad de Pamplona
@endif

@isset($actionText)
<x-slot:subcopy>
Si el botón no funciona, copia y pega este enlace en tu navegador:

[{{ $displayableActionUrl }}]({{ $actionUrl }})
</x-slot:subcopy>
@endisset
</x-mail::message>
