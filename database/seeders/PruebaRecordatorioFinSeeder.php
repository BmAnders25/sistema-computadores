<?php

namespace Database\Seeders;

use Illuminate\Support\Carbon;

class PruebaRecordatorioFinSeeder extends BasePruebaSeeder
{
    public function run(): void
    {
        $this->protegerEntorno();
        $ahora = Carbon::now(config('app.timezone'));

        foreach ([
            15 => ['fin', 'Prueba Recordatorio Fin 15'],
            10 => ['fin10', 'Prueba Recordatorio Fin 10'],
            5 => ['fin5', 'Prueba Recordatorio Fin 5'],
        ] as $minutos => [$sufijo, $nombre]) {
            $inicio = $ahora->copy()->subHour();
            $fin = $ahora->copy()->addMinutes($minutos);

            if ($inicio->toDateString() !== $ahora->toDateString()
                || $fin->toDateString() !== $ahora->toDateString()) {
                $this->command?->warn("Escenario prueba.{$sufijo} omitido: el bloque de prueba cruzaría la medianoche.");

                continue;
            }

            $user = $this->usuario("prueba.{$sufijo}@unipamplona.edu.co", $nombre, 'Estudiante');
            $bloque = $this->bloque("PRUEBA-FIN-{$minutos}", $inicio, $fin);
            $equipo = $this->equipoLibre($user, $ahora->toDateString(), $bloque);
            $reserva = $equipo
                ? $this->guardarReserva(
                    $user,
                    $bloque,
                    $ahora->toDateString(),
                    'entregada',
                    $equipo,
                    entregadoAt: $ahora->copy()->subMinutes(55)
                )
                : null;

            if (! $equipo) {
                $this->command?->warn("Escenario prueba.{$sufijo} omitido: no hay computador libre para ese bloque.");
            }

            $this->resumen($user, 'Estudiante', "Fin en {$minutos} minutos", $reserva);
        }
    }
}
