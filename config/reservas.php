<?php

return [
    'recordatorios' => [
        'inicio_minutos' => max(1, (int) env('RESERVAS_RECORDATORIO_INICIO_MINUTOS', 30)),
        'uso_intervalo_minutos' => max(1, (int) env('RESERVAS_RECORDATORIO_USO_INTERVALO_MINUTOS', 30)),
    ],
];
