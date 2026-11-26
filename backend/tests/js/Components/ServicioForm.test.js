import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { reactive } from 'vue';
import ServicioForm from '../../../resources/js/Components/ServicioForm.vue';

function montar(errors = {}, processing = false) {
    const form = reactive({
        nombre: '',
        categoria: 'unas',
        duracion_min: '',
        duracion_max: '',
        es_adicional: false,
        precio: '',
        errors,
        processing,
    });

    return { form, componente: mount(ServicioForm, { props: { form, submitLabel: 'Guardar servicio' } }) };
}

describe('ServicioForm', () => {
    it('edita todos los campos del formulario recibido', async () => {
        const { form, componente } = montar();

        await componente.find('#nombre').setValue('Gel');
        await componente.find('#categoria').setValue('pestanas_cejas');
        await componente.find('#duracion_min').setValue('30');
        await componente.find('#duracion_max').setValue('45');
        await componente.find('#precio').setValue('1500.5');
        await componente.find('#es_adicional').setValue(true);

        expect(form).toMatchObject({
            nombre: 'Gel',
            categoria: 'pestanas_cejas',
            duracion_min: 30,
            duracion_max: 45,
            precio: 1500.5,
            es_adicional: true,
        });
    });

    it('emite submit y muestra el texto del botón', async () => {
        const { componente } = montar();

        expect(componente.find('button[type=submit]').text()).toBe('Guardar servicio');

        await componente.find('form').trigger('submit');

        expect(componente.emitted('submit')).toHaveLength(1);
    });

    it('muestra los errores y deshabilita el botón mientras guarda', () => {
        const { componente } = montar({ nombre: 'Falta', categoria: 'Mala', duracion_min: 'Mín', duracion_max: 'Máx', precio: 'Precio' }, true);

        ['Falta', 'Mala', 'Mín', 'Máx', 'Precio'].forEach((texto) => expect(componente.text()).toContain(texto));
        expect(componente.find('button[type=submit]').attributes('disabled')).toBeDefined();
    });
});
