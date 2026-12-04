@php
    $expirationMinutes = config(
        'auth.passwords.'.config('auth.defaults.passwords', 'users').'.expire',
        60
    );
@endphp

<x-mail::message>
# ¡Hola!

Recibimos una solicitud para restablecer la contraseña de tu cuenta del **Sistema de Reserva de Computadores (S.R.C.)**. Usa el botón para elegir una contraseña nueva.

@isset($actionText)
<x-mail::button :url="$actionUrl" color="primary">
Restablecer contraseña
</x-mail::button>
@endisset

**Vigencia:** este enlace vence en {{ $expirationMinutes }} minutos.

> Si no solicitaste el cambio, puedes ignorar este mensaje. Tu contraseña actual seguirá siendo válida.

Atentamente,<br>
Equipo S.R.C. · Universidad de Pamplona

@isset($actionText)
<x-slot:subcopy>
Si el botón no funciona, copia y pega este enlace en tu navegador:

[Restablecer contraseña]({{ $actionUrl }})
</x-slot:subcopy>
@endisset
</x-mail::message>
