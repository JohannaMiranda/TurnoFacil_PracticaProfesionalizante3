import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { reiniciar, router } from '../../../ayudas/inertiaFalso.js';

vi.mock('@inertiajs/vue3', async () => (await import('../../../ayudas/inertiaFalso.js')).inertiaFalso);
vi.mock('../../../../../resources/js/Layouts/AuthenticatedLayout.vue', async () => ({
    default: (await import('../../../ayudas/inertiaFalso.js')).layoutFalso,
}));

import Index from '../../../../../resources/js/Pages/Admin/Servicios/Index.vue';

const servicios = [
    { id: 1, nombre: 'Esmaltado', categoria: 'unas', duracion_min: 45, duracion_max: 60, es_adicional: false, precio: '9000.00' },
    { id: 2, nombre: 'Diseño de uñas', categoria: 'unas', duracion_min: 15, duracion_max: 15, es_adicional: true, precio: '2000.00' },
    { id: 3, nombre: 'Lifting', categoria: 'pestanas_cejas', duracion_min: 60, duracion_max: 90, es_adicional: false, precio: '15000.00' },
];

function montar(props = { servicios }) {
    const pinia = reiniciar();

    return mount(Index, { props, global: { plugins: [pinia] } });
}

describe('Gestión de servicios', () => {
    it('agrupa los servicios por categoría con su duración y precio', () => {
        const pagina = montar();
        const secciones = pagina.findAll('section');

        expect(secciones).toHaveLength(2);
        expect(secciones[0].text()).toContain('Uñas');
        expect(secciones[0].text()).toContain('Esmaltado');
        expect(secciones[0].text()).toContain('45 a 60 min');
        expect(secciones[1].text()).toContain('Lifting');
        expect(pagina.text()).toMatch(/15\.000/);
    });

    it('marca los adicionales', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Adicional');
    });

    it('enlaza a la edición y al alta de servicios', () => {
        const pagina = montar();

        expect(pagina.find('a[href="/servicios/1/editar"]').exists()).toBe(true);
        expect(pagina.find('a[href="/servicios/nuevo"]').exists()).toBe(true);
    });

    it('avisa cuando todavía no hay servicios', () => {
        const pagina = montar({ servicios: [] });

        expect(pagina.text()).toContain('Todavía no hay servicios cargados.');
    });

    it('indica las categorías sin servicios', () => {
        const pagina = montar({ servicios: [servicios[0]] });

        expect(pagina.text()).toContain('Sin servicios en esta categoría.');
    });

    it('pide confirmación antes de dar de baja y recién entonces lo hace', async () => {
        const pagina = montar();

        await pagina.findAll('button').find((boton) => boton.text() === 'Dar de baja').trigger('click');

        expect(router.delete).not.toHaveBeenCalled();
        expect(pagina.find('[role="dialog"]').text()).toContain('¿Dar de baja el servicio "Esmaltado"?');

        await pagina.findAll('[role="dialog"] button').find((boton) => boton.text() === 'Dar de baja').trigger('click');

        expect(router.delete).toHaveBeenCalledWith('/servicios/1');
    });
});
