import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, nextTick, reactive } from 'vue';

const page = reactive({
    props: { fechaEfectiva: { hoy: '2026-11-18', ahora: '2026-11-18T13:00:00.000Z', simulacion: null } },
});

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }));

import { useFechaEfectiva } from '../../../resources/js/Composables/useFechaEfectiva';
import { useFechaStore } from '../../../resources/js/Stores/fechaEfectiva';

function montar(opciones) {
    const pinia = createPinia();
    setActivePinia(pinia);

    let resultado;
    const componente = defineComponent({
        setup() {
            resultado = useFechaEfectiva(opciones);

            return () => null;
        },
    });
    const envoltorio = mount(componente, { global: { plugins: [pinia] } });

    return { envoltorio, resultado };
}

describe('useFechaEfectiva', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        page.props.fechaEfectiva = { hoy: '2026-11-18', ahora: '2026-11-18T13:00:00.000Z', simulacion: null };
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('expone hoy, ahora y simulacion tomados de las props de la página', () => {
        const { resultado } = montar();

        expect(resultado.hoy.value).toBe('2026-11-18');
        expect(resultado.ahora.value.toISOString()).toBe('2026-11-18T13:00:00.000Z');
        expect(resultado.simulacion.value).toBeNull();
    });

    it('se actualiza cuando el servidor envía una nueva fecha', async () => {
        const { resultado } = montar();

        page.props.fechaEfectiva = { hoy: '2026-12-01', ahora: '2026-12-01T09:00:00.000Z', simulacion: { simulando: true } };
        await nextTick();

        expect(resultado.hoy.value).toBe('2026-12-01');
        expect(resultado.simulacion.value).toEqual({ simulando: true });
    });

    it('con reloj: true avanza la hora cada segundo y se detiene al desmontar', () => {
        const { envoltorio } = montar({ reloj: true });
        const avanzar = vi.spyOn(useFechaStore(), 'avanzarReloj');

        vi.advanceTimersByTime(3000);
        expect(avanzar).toHaveBeenCalledTimes(3);

        envoltorio.unmount();
        vi.advanceTimersByTime(3000);
        expect(avanzar).toHaveBeenCalledTimes(3);
    });

    it('sin reloj no programa ningún intervalo', () => {
        montar();
        const avanzar = vi.spyOn(useFechaStore(), 'avanzarReloj');

        vi.advanceTimersByTime(5000);

        expect(avanzar).not.toHaveBeenCalled();
    });
});
