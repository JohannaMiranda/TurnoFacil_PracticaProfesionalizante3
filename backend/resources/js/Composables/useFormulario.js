import { useForm } from '@inertiajs/vue3';

/**
 * Formulario de Inertia con el patrón que repiten las pantallas: enviar con
 * un método HTTP y dejar vacíos ciertos campos, ya sea al guardar con éxito
 * (un mensaje enviado) o al terminar la petición haya o no errores (la
 * contraseña de un login fallido).
 *
 *   const { form, enviar } = useFormulario({ email: '', password: '' }, { reiniciarAlTerminar: ['password'] });
 *   enviar('post', '/login');
 *
 * Los errores de validación quedan en `form.errors`, como en useForm.
 */
export function useFormulario(valoresIniciales, { reiniciarAlExito = [], reiniciarAlTerminar = [] } = {}) {
    const form = useForm(valoresIniciales);

    function enviar(metodo, url, opciones = {}) {
        form[metodo](url, {
            ...opciones,
            onSuccess: (pagina) => {
                if (reiniciarAlExito.length > 0) {
                    form.reset(...reiniciarAlExito);
                }

                opciones.onSuccess?.(pagina);
            },
            onFinish: (visita) => {
                if (reiniciarAlTerminar.length > 0) {
                    form.reset(...reiniciarAlTerminar);
                }

                opciones.onFinish?.(visita);
            },
        });
    }

    return { form, enviar };
}
