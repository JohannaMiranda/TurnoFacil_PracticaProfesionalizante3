import { reactive } from 'vue';

/**
 * Estado de un diálogo de confirmación propio (reemplaza a confirm() y
 * prompt() del navegador). Se usa junto con Components/ModalConfirmacion.vue:
 *
 *   const { estado, pedir, aceptar, cerrar } = useConfirmacion();
 *   pedir({ titulo: '…', mensaje: '…', alAceptar: (motivo) => {…} });
 *
 * `alAceptar` recibe el texto del motivo ('' si no se pidió o se dejó vacío).
 */
export function useConfirmacion() {
    const estado = reactive({
        abierto: false,
        titulo: '',
        mensaje: '',
        textoAceptar: 'Aceptar',
        peligro: false,
        pedirMotivo: false,
        etiquetaMotivo: 'Motivo (opcional)',
        motivo: '',
        alAceptar: null,
    });

    function pedir(opciones) {
        Object.assign(estado, {
            titulo: '',
            mensaje: '',
            textoAceptar: 'Aceptar',
            peligro: false,
            pedirMotivo: false,
            etiquetaMotivo: 'Motivo (opcional)',
            alAceptar: null,
            ...opciones,
            motivo: '',
            abierto: true,
        });
    }

    function cerrar() {
        estado.abierto = false;
        estado.alAceptar = null;
    }

    function aceptar() {
        const accion = estado.alAceptar;
        const motivo = estado.motivo.trim();

        cerrar();

        if (accion) {
            accion(motivo);
        }
    }

    return { estado, pedir, aceptar, cerrar };
}
