import { describe, expect, it } from 'vitest';
import { formularios, montarPagina } from '../../ayudas/montarPagina.js';
import Crear from '../../../../resources/js/Pages/Servicios/Crear.vue';
import Editar from '../../../../resources/js/Pages/Servicios/Editar.vue';

const servicio = {
    id: 9,
    nombre: 'Esmaltado',
    categoria: 'unas',
    duracion_min: 60,
    duracion_max: 90,
    es_adicional: false,
    precio: '8000.00',
};

describe('Alta de servicio', () => {
    it('muestra el formulario vacío y envía por POST', async () => {
        const pagina = montarPagina(Crear, { rol: 'administradora' });

        expect(pagina.text()).toContain('Nuevo servicio');
        expect(pagina.find('#nombre').element.value).toBe('');

        await pagina.find('#nombre').setValue('Gel');
        await pagina.find('form').trigger('submit');

        expect(formularios[0].post).toHaveBeenCalledWith('/servicios', expect.any(Object));

        formularios[0].post.mock.calls[0][1].onSuccess();
        expect(formularios[0].reset).toHaveBeenCalled();
    });

    it('muestra los errores de validación', async () => {
        const pagina = montarPagina(Crear, { rol: 'administradora' });

        formularios[0].errors = { nombre: 'Falta el nombre', precio: 'Precio inválido', categoria: 'Categoría inválida' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Falta el nombre');
        expect(pagina.text()).toContain('Precio inválido');
        expect(pagina.text()).toContain('Categoría inválida');
    });
});

describe('Edición de servicio', () => {
    it('carga los datos y guarda por PUT', async () => {
        const pagina = montarPagina(Editar, { props: { servicio }, rol: 'administradora' });

        expect(pagina.find('#nombre').element.value).toBe('Esmaltado');
        expect(pagina.find('#precio').element.value).toBe('8000.00');

        await pagina.find('#es_adicional').setValue(true);
        await pagina.find('form').trigger('submit');

        expect(formularios[0].es_adicional).toBe(true);
        expect(formularios[0].put).toHaveBeenCalledWith('/servicios/9');
    });

    it('deshabilita el botón mientras se guarda', async () => {
        const pagina = montarPagina(Editar, { props: { servicio }, rol: 'administradora' });

        formularios[0].processing = true;
        await pagina.vm.$nextTick();

        expect(pagina.find('button[type=submit]').attributes('disabled')).toBeDefined();
    });
});
