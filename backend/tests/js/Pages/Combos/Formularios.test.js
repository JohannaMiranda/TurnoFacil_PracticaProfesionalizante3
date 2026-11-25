import { describe, expect, it } from 'vitest';
import { formularios, montarPagina } from '../../ayudas/montarPagina.js';
import Crear from '../../../../resources/js/Pages/Combos/Crear.vue';
import Editar from '../../../../resources/js/Pages/Combos/Editar.vue';

const servicios = [
    { id: 1, nombre: 'Esmaltado', categoria: 'unas', precio: '10000.00' },
    { id: 2, nombre: 'Lifting', categoria: 'pestanas_cejas', precio: '20000.00' },
];

describe('Alta de combo', () => {
    it('lista los servicios por categoría, estima el precio y envía por POST', async () => {
        const pagina = montarPagina(Crear, { props: { servicios }, rol: 'administradora' });

        expect(pagina.text()).toContain('Nuevo combo');
        expect(pagina.text()).toContain('Esmaltado');

        await pagina.findAll('input[type=checkbox]')[0].setValue(true);
        await pagina.findAll('input[type=checkbox]')[1].setValue(true);

        expect(pagina.text()).toMatch(/24\.000/);

        await pagina.find('#nombre').setValue('Combo novia');
        await pagina.find('form').trigger('submit');

        expect(formularios[0].post).toHaveBeenCalledWith('/combos');
        expect(formularios[0].servicios).toEqual([1, 2]);
    });

    it('muestra los errores de nombre y de servicios', async () => {
        const pagina = montarPagina(Crear, { props: { servicios }, rol: 'administradora' });

        formularios[0].errors = { nombre: 'Falta el nombre', servicios: 'Elegí dos servicios' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Falta el nombre');
        expect(pagina.text()).toContain('Elegí dos servicios');
    });
});

describe('Edición de combo', () => {
    it('carga los servicios actuales y guarda por PUT', async () => {
        const combo = { id: 5, nombre: 'Combo viejo', servicios: [{ id: 1 }, { id: 2 }] };
        const pagina = montarPagina(Editar, { props: { combo, servicios }, rol: 'administradora' });

        expect(pagina.text()).toContain('Combo viejo');
        expect(formularios[0].servicios).toEqual([1, 2]);

        await pagina.find('form').trigger('submit');

        expect(formularios[0].put).toHaveBeenCalledWith('/combos/5');
    });
});
