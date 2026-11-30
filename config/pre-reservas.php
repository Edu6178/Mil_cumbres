<?php

return [
    'horas_vigencia' => max(1, (int) env('PRE_RESERVA_HORAS_VIGENCIA', 24)),
    'zona_horaria' => 'America/Mexico_City',
];
