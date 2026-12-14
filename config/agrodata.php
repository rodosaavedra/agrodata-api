<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
     'price_range' => [
        // Qué hacer si el precio queda fuera del rango vigente: 'review' (queda en revisión) | 'reject'
        // Más adelante se moverá a la tabla de configuración editable desde el admin.
        'out_of_range_action' => env('PRICE_OUT_OF_RANGE_ACTION', 'review'),
    ],
   
    // Motor de índices (todos los valores son calibrables)
    'index' => [
        'window_days' => 14,            // ventana de reportes considerados
        'half_life_days' => 5,          // decaimiento por antigüedad
        'influence_cap' => 0.20,        // máx. % del peso total que puede aportar un usuario
        'min_reports_for_cap' => 5,
        'mad_threshold' => 3.0,         // atípicos: múltiplos de MAD
        'min_reports_for_outliers' => 5,
        'limited_cap' => 49,            // confianza máxima con menos de 3 reportes
    ],

    // Peso base por nivel de usuario (directriz del proyecto)
    'weights' => ['new' => 1, 'verified' => 10, 'historical' => 25, 'company' => 30],
    'historical' => ['min_score' => 200, 'min_account_days' => 180],

    // Pesos del puntaje de confianza (suman 100)
    'confidence' => ['volume' => 40, 'verified' => 25, 'dispersion' => 20, 'recency' => 15, 'volume_target' => 30],

    'edit_window_minutes' => 10,
    'duplicate_hours' => 24,

    // Puntos de reputación por evento
    'reputation' => [
        'report_created' => 1,
        'validation_confirm' => 2,
        'validation_similar' => 1,
        'validation_disagree' => -2,
        'report_approved' => 1,
        'report_rejected' => -5,
        'verified' => 20,
    ],

    'weather' => [
        'url' => 'https://api.open-meteo.com/v1/forecast', // revisar condiciones de uso comercial
        'timezone' => 'America/La_Paz',
    ],

    'road' => [
        'report_ttl_hours' => 12,
        'min_block_weight' => 2,        // peso mínimo para declarar "bloqueada"
    ],
];
