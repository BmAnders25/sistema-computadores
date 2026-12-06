<x-mail::message>
@if (! empty($greeting))
# {{ $greeting }}
@else
# ¡Hola!
@endif

@foreach ($introLines as $line)
{{ $line }}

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
