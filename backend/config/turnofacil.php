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

];
