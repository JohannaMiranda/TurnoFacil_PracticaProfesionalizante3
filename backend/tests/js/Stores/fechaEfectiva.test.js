import { createPinia, setActivePinia } from 'pinia';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useFechaStore } from '../../../resources/js/Stores/fechaEfectiva';

const fechaReal = { hoy: '2026-11-18', ahora: '2026-11-18T13:00:00.000Z', simulacion: null };

describe('store de fecha efectiva', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('arranca sin datos hasta sincronizarse con el servidor', () => {
        const fecha = useFechaStore();

        expect(fecha.hoy).toBeNull();
        expect(fecha.ahora).toBeNull();
        expect(fecha.simulacion).toBeNull();
    });

    it('sincronizar toma hoy, ahora y simulacion de la fecha del servidor', () => {
        const fecha = useFechaStore();

        fecha.sincronizar(fechaReal);

        expect(fecha.hoy).toBe('2026-11-18');
        expect(fecha.ahora.toISOString()).toBe('2026-11-18T13:00:00.000Z');
        expect(fecha.simulacion).toBeNull();
    });

    it('avanzarReloj suma el tiempo transcurrido desde la fecha recibida', () => {
        const reloj = vi.spyOn(performance, 'now');
        const fecha = useFechaStore();

        reloj.mockReturnValue(1000);
        fecha.sincronizar(fechaReal);
        reloj.mockReturnValue(4500);
        fecha.avanzarReloj();

        expect(fecha.ahora.toISOString()).toBe('2026-11-18T13:00:03.500Z');
    });

    it('al sincronizar con una simulación activa reemplaza la fecha real', () => {
        const fecha = useFechaStore();
        fecha.sincronizar(fechaReal);

        fecha.sincronizar({ hoy: '2026-12-01', ahora: '2026-12-01T09:00:00.000Z', simulacion: { simulando: true } });

        expect(fecha.hoy).toBe('2026-12-01');
        expect(fecha.simulacion).toEqual({ simulando: true });
        expect(fecha.ahora.toISOString()).toBe('2026-12-01T09:00:00.000Z');
    });

    it('al resincronizar reinicia el reloj desde la nueva fecha', () => {
        const reloj = vi.spyOn(performance, 'now');
        const fecha = useFechaStore();

        reloj.mockReturnValue(0);
        fecha.sincronizar(fechaReal);
        reloj.mockReturnValue(10000);
        fecha.sincronizar({ ...fechaReal, ahora: '2026-11-18T15:00:00.000Z' });
        reloj.mockReturnValue(12000);
        fecha.avanzarReloj();

        expect(fecha.ahora.toISOString()).toBe('2026-11-18T15:00:02.000Z');
    });
});
