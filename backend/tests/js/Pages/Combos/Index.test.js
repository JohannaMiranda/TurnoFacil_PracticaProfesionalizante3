import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { page, reiniciar, router } from '../../ayudas/inertiaFalso.js';

vi.mock('@inertiajs/vue3', async () => (await import('../../ayudas/inertiaFalso.js')).inertiaFalso);
vi.mock('../../../../resources/js/Layouts/AuthenticatedLayout.vue', async () => ({
    default: (await import('../../ayudas/inertiaFalso.js')).layoutFalso,
}));

import Index from '../../../../resources/js/Pages/Combos/Index.vue';

const combos = [
    {
        id: 1,
        nombre: 'Combo novia',
        precio: '24000.00',
        duracion_minutos: 120,
        activo: true,
        servicios: [{ id: 1, nombre: 'Esmaltado' }, { id: 2, nombre: 'Lifting' }],
    },
    {
        id: 2,
        nombre: 'Combo viejo',
        precio: '10000.00',
        duracion_minutos: 120,
        activo: false,
        servicios: [{ id: 3, nombre: 'Diseño' }, { id: 4, nombre: 'Cejas' }],
    },
];

function montar(propsPagina = {}, props = { combos }) {
    const pinia = reiniciar(propsPagina);

    return mount(Index, { props, global: { plugins: [pinia] } });
}

describe('Combos', () => {
    it('separa los combos en activos y bajas con su cantidad', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Activos (1)');
        expect(pagina.text()).toContain('Bajas (1)');
        expect(pagina.text()).toContain('Esmaltado + Lifting · 120 min');
        expect(pagina.text()).toMatch(/24\.000/);
    });

    it('avisa cuando no hay combos activos y oculta las bajas si no hay ninguna', () => {
        const pagina = montar({}, { combos: [] });

        expect(pagina.text()).toContain('No hay combos activos.');
        expect(pagina.find('details').exists()).toBe(false);
    });

    it('pide confirmación antes de dar de baja y recién entonces lo hace', async () => {
        const pagina = montar();

        await pagina.findAll('button').find((boton) => boton.text() === 'Dar de baja').trigger('click');

        expect(router.delete).not.toHaveBeenCalled();
        expect(pagina.find('[role="dialog"]').text()).toContain('¿Dar de baja el combo "Combo novia"?');

        await pagina.findAll('[role="dialog"] button').find((boton) => boton.text() === 'Dar de baja').trigger('click');

        expect(router.delete).toHaveBeenCalledWith('/combos/1');
    });

    it('vuelve a habilitar un combo dado de baja', async () => {
        const pagina = montar();

        await pagina.findAll('button').find((boton) => boton.text() === 'Habilitar').trigger('click');

        expect(router.put).toHaveBeenCalledWith('/combos/2/habilitar');
    });

    it('muestra el motivo cuando no se puede habilitar', () => {
        const pagina = montar({ errors: { habilitar: 'No se puede habilitar "Combo viejo".' } });

        expect(pagina.find('[role="alert"]').text()).toContain('No se puede habilitar "Combo viejo".');
        expect(page.props.errors.habilitar).toBeDefined();
    });
});
