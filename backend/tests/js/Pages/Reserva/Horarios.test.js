import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { formularios, reiniciar, router } from '../../ayudas/inertiaFalso.js';

vi.mock('@inertiajs/vue3', async () => (await import('../../ayudas/inertiaFalso.js')).inertiaFalso);
vi.mock('../../../../resources/js/Layouts/AuthenticatedLayout.vue', async () => ({
    default: (await import('../../ayudas/inertiaFalso.js')).layoutFalso,
}));

import Horarios from '../../../../resources/js/Pages/Reserva/Horarios.vue';

const propsBase = {
    servicio: { id: 1, nombre: 'Esmaltado semipermanente', precio: '10000.00', duracion_minutos: 60 },
    fecha: '2026-11-20',
    profesionales: [{ id: 2, nombre: 'Doris', apellido: 'Gómez' }],
    profesionalId: null,
    adicionalesDisponibles: [{ id: 5, nombre: 'Diseño', duracion_max: 15, precio: '2000.00' }],
    horarios: ['09:00', '10:00'],
    recargoServicioAjeno: 3000,
};

function montar(props = {}) {
    const pinia = reiniciar();

    return mount(Horarios, { props: { ...propsBase, ...props }, global: { plugins: [pinia] } });
}

function boton(pagina, texto) {
    return pagina.findAll('button').find((b) => b.text().includes(texto));
}

describe('Reserva: elegir horario', () => {
    it('muestra el servicio, su duración y los horarios libres', () => {
        const pagina = montar();

        expect(pagina.find('h1').text()).toBe('Esmaltado semipermanente');
        expect(pagina.text()).toContain('60 min estimados');
        expect(boton(pagina, '09:00')).toBeDefined();
        expect(boton(pagina, '10:00')).toBeDefined();
        expect(pagina.text()).toContain('Elegí un horario para confirmar.');
    });

    it('al elegir un horario ofrece confirmar la reserva y la envía', async () => {
        const pagina = montar();

        await boton(pagina, '09:00').trigger('click');

        const confirmar = boton(pagina, 'Confirmar reserva de las 09:00 hs');
        expect(confirmar).toBeDefined();

        await confirmar.trigger('click');

        expect(formularios[0].hora_inicio).toBe('09:00');
        expect(formularios[0].post).toHaveBeenCalledWith('/turnos', expect.objectContaining({ preserveScroll: true }));
    });

    it('suma los adicionales y el recargo al precio y a la duración estimados', async () => {
        const pagina = montar();

        expect(pagina.find('section[aria-label="Resumen de la reserva"]').text()).toMatch(/10\.000/);

        const casillas = pagina.findAll('input[type="checkbox"]');
        await casillas[0].setValue(true);
        await casillas[2].setValue(true);

        const resumen = pagina.find('section[aria-label="Resumen de la reserva"]').text();
        expect(resumen).toMatch(/15\.000/);
        expect(pagina.text()).toContain('75 min estimados');
    });

    it('pide la dirección cuando el turno es a domicilio', async () => {
        const pagina = montar();

        expect(pagina.text()).not.toContain('Dirección');

        await pagina.findAll('input[type="checkbox"]')[1].setValue(true);

        expect(pagina.text()).toContain('Dirección');
    });

    it('muestra el aviso de que no hay turnos cuando no quedan horarios', () => {
        const pagina = montar({ horarios: [] });

        expect(pagina.text()).toContain('No hay turnos disponibles');
        expect(pagina.findAll('ul li button')).toHaveLength(0);
    });

    it('recarga los horarios al cambiar de profesional', async () => {
        const pagina = montar();

        await pagina.find('select').setValue('2');

        expect(router.get).toHaveBeenCalledWith('/reservar/1/horarios', { fecha: '2026-11-20', profesional_id: '2' });
    });
});
