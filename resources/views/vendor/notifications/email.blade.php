<x-mail::message>
@if (! empty($greeting))
# {{ $greeting }}
@else
# ¡Hola!
@endif

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:12px 0 24px;border:1px solid #f0dcde;border-left:4px solid #9e1b24;border-radius:10px;background-color:#fff8f8;">
    @foreach ($introLines as $line)
        <tr>
            <td style="padding:11px 15px;color:#374151;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;border-bottom:1px solid #f3e7e8;">
                {{ $line }}
            </td>
        </tr>
    @endforeach
</table>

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
