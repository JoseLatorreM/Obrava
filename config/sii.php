<?php

return [
    'enabled' => (bool) env('SII_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Ambiente SII Chile ('certificacion' => Maullín | 'produccion' => Palena)
    |--------------------------------------------------------------------------
    */
    'environment' => env('SII_ENVIRONMENT', 'certificacion'),

    'emitter' => [
        'rut' => env('SII_EMITTER_RUT', ''),
        'razon_social' => env('SII_EMITTER_RAZON_SOCIAL', 'OBRAVA SPA'),
        'giro' => env('SII_EMITTER_GIRO', 'COMERCIALIZACION DE INSUMOS Y SOLUCIONES INDUSTRIALES'),
        'acteco' => (int) env('SII_EMITTER_ACTECO', 466302),
        'direccion' => env('SII_EMITTER_DIRECCION', 'Santiago'),
        'comuna' => env('SII_EMITTER_COMUNA', 'Santiago'),
        'ciudad' => env('SII_EMITTER_CIUDAD', 'Santiago'),
        'resolucion_fecha' => env('SII_RESOLUCION_FECHA', '2026-01-01'),
        'resolucion_numero' => (int) env('SII_RESOLUCION_NUMERO', 0),
    ],

    'auto_issue_on_payment' => (bool) env('SII_AUTO_ISSUE_ON_PAYMENT', false),
    'auto_send_to_sii' => (bool) env('SII_AUTO_SEND_TO_SII', false),
];
