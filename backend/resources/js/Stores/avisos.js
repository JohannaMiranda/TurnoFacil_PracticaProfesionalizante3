import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

/**
 * Avisos que el servidor deja al redirigir (flash de Inertia): `exito` tras
 * guardar, cancelar o reprogramar, y `error` cuando una acción no pudo
 * completarse. Guarda el aviso vigente y encapsula cómo se toma del
 * servidor y cómo la usuaria lo descarta.
 */
export const useAvisosStore = defineStore('avisos', () => {
    const exito = ref(null);
    const error = ref(null);

    const hayAvisos = computed(() => Boolean(exito.value || error.value));

    /**
     * Toma el flash compartido por el servidor (props.flash de Inertia). Cada
     * navegación trae su propio flash, así que reemplaza al anterior.
     */
    function sincronizar(flash) {
        exito.value = flash?.exito ?? null;
        error.value = flash?.error ?? null;
    }

    /**
     * Oculta un aviso ('exito' o 'error') sin esperar a la próxima navegación.
     */
    function descartar(tipo) {
        if (tipo === 'exito') {
            exito.value = null;
        } else if (tipo === 'error') {
            error.value = null;
        }
    }

    return { exito, error, hayAvisos, sincronizar, descartar };
});
