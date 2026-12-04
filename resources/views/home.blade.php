@extends('adminlte::page')

@section('title', 'S.R.C')

@section('content_header')
    <x-src-page-hero
        eyebrow="Administración"
        title="Panel de control"
        description="Resumen del Sistema de Reserva de Computadores."
        icon="fas fa-chart-line" />
@stop

@section('content')
<div class="row">
    <div class="col text-right">
        <h4>Día Actual : {{ now()->format('d/m/Y') }}</h4>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

@stop

@section('footer')
    <div class="text-center text-muted">
        <p>
            <img src="{{ asset('vendor/adminlte/dist/img/logo.png') }}?v={{ filemtime(public_path('vendor/adminlte/dist/img/logo.png')) }}" alt="Escudo de la Universidad de Pamplona" class="mr-2 src-logo src-logo--large">
            © {{ date('Y') }} S.R.C - Sistema de Reserva de Computadores - Universidad de Pamplona Sede Villa del Rosario. Todos los derechos reservados.
        </p>
    </div>
@stop

@section('js')
@if ($message = Session::get('success'))
<script>
Swal.fire({
    title: "Operación Exitosa!",
    text: "{{ $message }}",
    timer: 2000,
    icon: "success"
});
</script>
@endif
@stop
