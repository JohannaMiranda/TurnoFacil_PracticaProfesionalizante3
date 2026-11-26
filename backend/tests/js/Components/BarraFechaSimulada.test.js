import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { botonCon, montarPagina, router } from '../ayudas/montarPagina.js';
import BarraFechaSimulada from '../../../resources/js/Components/BarraFechaSimulada.vue';

const simulada = { hoy: '2026-12-01', ahora: '2026-12-01T13:00:00.000Z', simulacion: { simulando: true } };

function montar(fechaEfectiva = simulada, errors = {}) {
    return montarPagina(BarraFechaSimulada, { pagina: { fechaEfectiva, errors } });
}

describe('BarraFechaSimulada', () => {
    beforeEach(() => window.localStorage.clear());
    afterEach(() => window.localStorage.clear());

    it('no se muestra sin simulación', () => {
        const pagina = montar({ ...simulada, simulacion: null });

        expect(pagina.find('aside').exists()).toBe(false);
    });

    it('indica si el día es simulado o real', () => {
        expect(montar().text()).toContain('Hoy (simulado):');
        expect(montar({ ...simulada, simulacion: { simulando: false } }).text()).toContain('Hoy (real):');
    });

    it('viaja a la fecha elegida por POST', async () => {
        const pagina = montar();

        await pagina.find('#fecha-simulada').setValue('2026-12-05');
        await pagina.find('#hora-simulada').setValue('09:30');
        await pagina.find('form').trigger('submit');

        expect(router.post).toHaveBeenCalledWith(
            '/fecha-simulada',
            { fecha: '2026-12-05', hora: '09:30' },
            expect.objectContaining({ errorBag: 'fechaSimulada' }),
        );

        const opciones = router.post.mock.calls[0][2];
        opciones.onStart();
        await pagina.vm.$nextTick();
        expect(botonCon(pagina, 'Ir a ese día').attributes('disabled')).toBeDefined();
        opciones.onFinish();
    });

    it('vuelve a hoy real por DELETE solo si se está simulando', async () => {
        const pagina = montar();

        await botonCon(pagina, 'Volver a hoy real').trigger('click');
        expect(router.delete).toHaveBeenCalledWith('/fecha-simulada', expect.any(Object));

        const real = montar({ ...simulada, simulacion: { simulando: false } });
        expect(botonCon(real, 'Volver a hoy real').attributes('disabled')).toBeDefined();
    });

    it('muestra el error de la fecha simulada', () => {
        const pagina = montar(simulada, { fechaSimulada: { fecha: 'Fecha fuera de rango' } });

        expect(pagina.find('[role=alert]').text()).toBe('Fecha fuera de rango');
    });

    it('se colapsa y recuerda el estado en localStorage', async () => {
        const pagina = montar();

        await pagina.find('[aria-expanded]').trigger('click');

        expect(pagina.find('form').exists()).toBe(false);
        expect(window.localStorage.getItem('turnofacil.barraFechaColapsada')).toBe('1');

        const otra = montar();
        expect(otra.find('form').exists()).toBe(false);

        await otra.find('[aria-expanded]').trigger('click');
        expect(otra.find('form').exists()).toBe(true);
    });

    it('sigue funcionando si el almacenamiento falla', () => {
        const original = Storage.prototype.getItem;
        Storage.prototype.getItem = () => {
            throw new Error('bloqueado');
        };

        try {
            expect(montar().find('form').exists()).toBe(true);
        } finally {
            Storage.prototype.getItem = original;
        }
    });
});
