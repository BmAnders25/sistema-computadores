<?php

return [
    'recordatorios' => [
        'inicio_minutos' => max(1, (int) env('RESERVAS_RECORDATORIO_INICIO_MINUTOS', 30)),
        'fin_minutos' => max(1, (int) env('RESERVAS_RECORDATORIO_FIN_MINUTOS', 15)),
        'uso_intervalo_minutos' => max(1, (int) env('RESERVAS_RECORDATORIO_USO_INTERVALO_MINUTOS', 30)),
    ],
];
