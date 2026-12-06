<?php

namespace Database\Seeders;

use Illuminate\Support\Carbon;

class PruebaRecordatorioUsoSeeder extends BasePruebaSeeder
{
    public function run(): void
    {
        $this->protegerEntorno();
        $ahora = Carbon::now(config('app.timezone'));
        $inicio = $ahora->copy()->subMinutes(45);
        $fin = $ahora->copy()->addMinutes(45);

        if ($inicio->toDateString() !== $ahora->toDateString() || $fin->toDateString() !== $ahora->toDateString()) {
            $this->command?->warn('Escenario prueba.uso omitido: el bloque de prueba cruzaría la medianoche.');

            return;
        }

        $user = $this->usuario('prueba.uso@unipamplona.edu.co', 'Prueba Reserva en Uso', 'Estudiante');
        $bloque = $this->bloque('PRUEBA-USO', $inicio, $fin);
        $equipo = $this->equipoLibre($user, $ahora->toDateString(), $bloque);
        $reserva = $equipo
            ? $this->guardarReserva(
                $user,
                $bloque,
                $ahora->toDateString(),
                'entregada',
                $equipo,
                entregadoAt: $ahora->copy()->subMinutes(45)
            )
            : null;

        if (! $equipo) {
            $this->command?->warn('Escenario prueba.uso omitido: no hay computador libre para ese bloque.');
        }

        $this->resumen($user, 'Estudiante', 'Reserva en uso; fin en 45 minutos', $reserva);
    }
}
