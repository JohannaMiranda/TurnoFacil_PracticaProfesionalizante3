import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { page, reiniciar, router } from '../../ayudas/inertiaFalso.js';

vi.mock('@inertiajs/vue3', async () => (await import('../../ayudas/inertiaFalso.js')).inertiaFalso);
vi.mock('../../../../resources/js/Layouts/AuthenticatedLayout.vue', async () => ({
    default: (await import('../../ayudas/inertiaFalso.js')).layoutFalso,
}));

import Historial from '../../../../resources/js/Pages/Turnos/Historial.vue';

const turno = {
    id: 7,
    servicio: 'Esmaltado semipermanente',
    fecha: '2026-11-20',
    hora_inicio: '10:00',
    hora_fin: '11:00',
    precio_total: '18000.00',
    estado: 'pendiente',
    puedeCancelar: true,
    pagado: false,
    puedePagar: true,
};

function montar(turnos) {
    const pinia = reiniciar();

    return mount(Historial, { props: { turnos }, global: { plugins: [pinia] } });
}

describe('Mis turnos', () => {
    beforeEach(() => {
        reiniciar();
    });

    it('invita a reservar cuando todavía no hay turnos', () => {
        const pagina = montar([]);

        expect(pagina.text()).toContain('Todavía no hay turnos registrados.');
        expect(pagina.find('a[href="/servicios"]').exists()).toBe(true);
    });

    it('muestra el servicio, el horario y el precio con formato argentino', () => {
        const pagina = montar([turno]);

        expect(pagina.text()).toContain('Esmaltado semipermanente');
        expect(pagina.text()).toContain('10:00 a 11:00 hs');
        expect(pagina.text()).toMatch(/18\.000/);
    });

    it('permite reprogramar con un enlace y pagar con un botón solo cuando corresponde', async () => {
        const pagina = montar([turno]);

        expect(pagina.find('a[href="/turnos/7/reprogramar"]').exists()).toBe(true);

        const pagar = pagina.findAll('button').find((boton) => boton.text() === 'Pagar ahora');
        await pagar.trigger('click');

        expect(router.post).toHaveBeenCalledWith('/turnos/7/pagar');
    });

    it('no ofrece acciones sobre un turno que ya no se puede modificar y marca el pago', () => {
        const pagina = montar([{ ...turno, puedeCancelar: false, puedePagar: false, pagado: true }]);

        expect(pagina.text()).toContain('Pagado');
        expect(pagina.text()).not.toContain('Pagar ahora');
        expect(pagina.text()).not.toContain('Reprogramar');
        expect(pagina.findAll('button').some((boton) => boton.text() === 'Cancelar')).toBe(false);
    });

    it('pide confirmación antes de cancelar y recién entonces lo cancela', async () => {
        const pagina = montar([turno]);

        await pagina.findAll('button').find((boton) => boton.text() === 'Cancelar').trigger('click');

        expect(router.put).not.toHaveBeenCalled();
        expect(pagina.find('[role="dialog"]').text()).toContain('¿Cancelar este turno?');

        await pagina.findAll('[role="dialog"] button').find((boton) => boton.text() === 'Cancelar turno').trigger('click');

        expect(router.put).toHaveBeenCalledWith('/turnos/7/cancelar');
    });

    it('muestra el aviso que dejó el servidor', () => {
        const pinia = reiniciar({ flash: { exito: 'Turno cancelado.' } });
        const pagina = mount(Historial, { props: { turnos: [turno] }, global: { plugins: [pinia] } });

        expect(pagina.find('[role="status"]').text()).toContain('Turno cancelado.');
        expect(page.props.flash.exito).toBe('Turno cancelado.');
    });
});
