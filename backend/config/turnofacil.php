<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Recargo por servicio ajeno (RF-R05)
    |--------------------------------------------------------------------------
    |
    | Monto fijo que se suma al turno cuando la clienta indica que viene con un
    | trabajo hecho en otro salón (retiro o corrección). La clienta solo marca
    | la opción; el monto lo define el negocio y no se puede ajustar al reservar.
    |
    */

    'recargo_servicio_ajeno' => (float) env('RECARGO_SERVICIO_AJENO', 4000),

    /*
    |--------------------------------------------------------------------------
    | WhatsApp del negocio
    |--------------------------------------------------------------------------
    |
    | Número al que escriben las clientas desde el botón de WhatsApp, con código
    | de país y sin signos (para Argentina: 54 y el número; los celulares suelen
    | llevar un 9 después del 54). Vacío oculta el botón.
    |
    */

    'whatsapp' => env('NEGOCIO_WHATSAPP', '543644683988'),

];
