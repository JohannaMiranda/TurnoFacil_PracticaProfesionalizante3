import { usePage } from '@inertiajs/vue3';
import { storeToRefs } from 'pinia';
import { onMounted, onUnmounted, watch } from 'vue';
import { useFechaStore } from '../Stores/fechaEfectiva';

// Zona horaria del negocio: la misma que usa el servidor (App\Support\FechaSimulada).
export const ZONA = 'America/Argentina/Buenos_Aires';

/**
 * Fecha y hora efectivas compartidas por el servidor (props.fechaEfectiva): la
 * simulada si hay una simulación activa, o la real. Las pantallas la usan
 * en vez de new Date() para cualquier cálculo de fecha.
 *
 * - hoy: 'aaaa-mm-dd' en la zona del negocio.
 * - ahora: Date que, con { reloj: true }, sigue corriendo desde la fecha
 *   recibida (se suma el tiempo transcurrido en la página).
 * - simulacion: null con el modo apagado; { simulando } si está activo.
 */
export function useFechaEfectiva({ reloj = false } = {}) {
    const page = usePage();
    const fecha = useFechaStore();

    // El estado vive en el store (Stores/fechaEfectiva.js): acá solo se lo
    // mantiene sincronizado con lo que envía el servidor en cada visita.
    watch(
        () => page.props.fechaEfectiva.ahora,
        () => fecha.sincronizar(page.props.fechaEfectiva),
        { immediate: true },
    );

    let intervalo = null;
    if (reloj) {
        onMounted(() => {
            intervalo = window.setInterval(() => fecha.avanzarReloj(), 1000);
        });
        onUnmounted(() => window.clearInterval(intervalo));
    }

    const { hoy, ahora, simulacion } = storeToRefs(fecha);

    return { hoy, ahora, simulacion };
}

/**
 * Partes de una fecha en la zona del negocio, para mostrarla o armar
 * valores de inputs sin depender de la zona horaria del dispositivo.
 */
export function partesDeFecha(fecha) {
    const partes = Object.fromEntries(
        new Intl.DateTimeFormat('es-AR', {
            timeZone: ZONA,
            weekday: 'long',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(fecha)
            .map((parte) => [parte.type, parte.value]),
    );

    return {
        diaSemana: partes.weekday,
        fecha: `${partes.year}-${partes.month}-${partes.day}`,
        fechaLegible: `${partes.day}/${partes.month}/${partes.year}`,
        hora: `${partes.hour}:${partes.minute}`,
    };
}
