import { defineStore } from 'pinia';
import { ref } from 'vue';

/**
 * Estado de dominio del cliente: la fecha y hora efectivas del negocio (la
 * simulada si hay una simulación activa, o la real). Guarda el estado y
 * encapsula su comportamiento: sincronizarse con lo que envía el servidor y
 * hacer correr el reloj desde la hora recibida.
 *
 * - hoy: 'aaaa-mm-dd' en la zona del negocio.
 * - ahora: Date que avanza con avanzarReloj() desde la fecha recibida.
 * - simulacion: null con el modo apagado; { simulando } si está activo.
 */
export const useFechaStore = defineStore('fecha', () => {
    const hoy = ref(null);
    const ahora = ref(null);
    const simulacion = ref(null);

    let recibidaMs = 0;
    let recibidaEn = 0;

    /**
     * Toma la fecha compartida por el servidor (props.fecha de Inertia).
     */
    function sincronizar(fecha) {
        hoy.value = fecha.hoy;
        simulacion.value = fecha.simulacion;
        recibidaMs = Date.parse(fecha.ahora);
        recibidaEn = performance.now();
        ahora.value = new Date(recibidaMs);
    }

    /**
     * Suma a la fecha recibida el tiempo transcurrido en la página.
     */
    function avanzarReloj() {
        ahora.value = new Date(recibidaMs + (performance.now() - recibidaEn));
    }

    return { hoy, ahora, simulacion, sincronizar, avanzarReloj };
});
