{{--
    Detección de la estación del año (hemisferio sur) para el tema de colores.
    Corre inline en el <head>, antes de los estilos y de que se dibuje la
    página, así no hay parpadeo de colores al cargar. Toma la fecha del
    dispositivo y no guarda nada: sin selector manual, sin localStorage ni
    cookies.

    Primavera 21/09–20/12 · Verano 21/12–20/03 · Otoño 21/03–20/06 ·
    Invierno 21/06–20/09.

    Con una fecha simulada activa (SIMULAR_FECHA=true, solo para la
    presentación) se usa esa fecha en lugar de la del dispositivo.

    Solo con APP_ENV=local se puede forzar una estación con ?estacion=invierno
    (para probar y mostrar las cuatro); en producción el parámetro se ignora,
    porque esta decisión la toma el servidor al renderizar la plantilla.
--}}
@php
    $fechaSimuladaParaEstacion = \App\Support\FechaSimulada::simulando(request())
        ? ['anio' => now()->year, 'mes' => now()->month, 'dia' => now()->day]
        : null;
@endphp
<script>
    (function () {
        var permiteForzar = @json(app()->isLocal());
        var estaciones = ['primavera', 'verano', 'otono', 'invierno'];
        var raiz = document.documentElement;

        function estacionDe(fecha) {
            var mesDia = (fecha.getMonth() + 1) * 100 + fecha.getDate();

            if (mesDia >= 1221 || mesDia <= 320) {
                return 'verano';
            }
            if (mesDia <= 620) {
                return 'otono';
            }
            if (mesDia <= 920) {
                return 'invierno';
            }

            return 'primavera';
        }

        var forzada = null;
        if (permiteForzar) {
            var pedida = new URLSearchParams(window.location.search).get('estacion');
            forzada = estaciones.indexOf(pedida) !== -1 ? pedida : null;
        }

        // Con una fecha simulada (SIMULAR_FECHA, solo para la presentación) la
        // estación sale de esa fecha, que manda el servidor, y no del
        // dispositivo. Ver docs/fecha-simulada.md.
        var simulada = @json($fechaSimuladaParaEstacion);
        var fechaSimulada = simulada ? new Date(simulada.anio, simulada.mes - 1, simulada.dia) : null;

        raiz.setAttribute('data-estacion', forzada || estacionDe(fechaSimulada || new Date()));

        if (forzada || fechaSimulada) {
            return;
        }

        // Si la fecha cambia con la página abierta, el tema pasa a la nueva
        // estación con una transición suave (.cambiando-estacion en app.css).
        function actualizar() {
            var actual = estacionDe(new Date());

            if (raiz.getAttribute('data-estacion') === actual) {
                return;
            }

            raiz.classList.add('cambiando-estacion');
            raiz.setAttribute('data-estacion', actual);
            window.setTimeout(function () {
                raiz.classList.remove('cambiando-estacion');
            }, 700);
        }

        window.setInterval(actualizar, 60000);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                actualizar();
            }
        });
    })();
</script>
