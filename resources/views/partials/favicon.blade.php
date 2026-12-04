@php
    $srcLogoPath = 'vendor/adminlte/dist/img/logo.png';
@endphp
<link rel="icon" type="image/png" href="{{ asset($srcLogoPath) }}?v={{ filemtime(public_path($srcLogoPath)) }}">
