import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { montarPagina, page, router } from '../ayudas/montarPagina.js';
import AvisoSinTurnos from '../../../resources/js/Components/AvisoSinTurnos.vue';
import BarraFechaSimulada from '../../../resources/js/Components/BarraFechaSimulada.vue';
import BotonWhatsApp from '../../../resources/js/Components/BotonWhatsApp.vue';
import DireccionDomicilio from '../../../resources/js/Components/DireccionDomicilio.vue';
import InsigniaEstado from '../../../resources/js/Components/InsigniaEstado.vue';
import UbicacionLocal from '../../../resources/js/Components/UbicacionLocal.vue';

// Casos límite de los componentes: datos del negocio sin configurar, valores
// desconocidos y limpieza al desmontar.
describe('Componentes: casos límite', () => {
    afterEach(() => {
        vi.useRealTimers();
        window.localStorage.clear();
    });

    it('AvisoSinTurnos no ofrece WhatsApp si el negocio no tiene datos', () => {
        const aviso = montarPagina(AvisoSinTurnos, { props: { fecha: '2026-11-18' }, pagina: { negocio: undefined } });

        expect(aviso.text()).toContain('No hay turnos disponibles');
        expect(aviso.find('a[href*="wa.me"]').exists()).toBe(false);
    });

    it('BotonWhatsApp no se dibuja si el negocio no tiene datos', () => {
        const boton = montarPagina(BotonWhatsApp, { pagina: { negocio: undefined } });

        expect(boton.find('a').exists()).toBe(false);
    });

    it('BotonWhatsApp se corre de lugar mientras se simula la fecha', () => {
        const boton = montarPagina(BotonWhatsApp, {
            pagina: { fechaEfectiva: { hoy: '2026-12-01', ahora: '2026-12-01T13:00:00.000Z', simulacion: { simulando: true } } },
        });

        expect(boton.find('a').classes()).toContain('bottom-52');
    });

    it('UbicacionLocal usa un título genérico si el local no tiene nombre', () => {
        const ubicacion = montarPagina(UbicacionLocal, {
            pagina: { negocio: { ubicacion: { nombre: '', latitud: -25.9, longitud: -60.6 } } },
        });

        expect(ubicacion.find('iframe').attributes('title')).toBe('Mapa de nuestro local');
    });

    it('InsigniaEstado muestra un estado desconocido tal cual, con el estilo de pendiente', () => {
        const insignia = mount(InsigniaEstado, { props: { estado: 'reprogramado' } });

        expect(insignia.text()).toBe('reprogramado');
        expect(insignia.classes()).toContain('bg-superficie-suave');
    });

    it('DireccionDomicilio cancela la actualización pendiente del mapa al desmontarse', async () => {
        vi.useFakeTimers();
        const direccion = mount(DireccionDomicilio, { props: { modelValue: '' } });

        await direccion.setProps({ modelValue: 'Mitre 450, Sáenz Peña' });
        expect(vi.getTimerCount()).toBe(1);

        direccion.unmount();

        expect(vi.getTimerCount()).toBe(0);
    });

    it('BarraFechaSimulada actualiza los selectores al cambiar la fecha efectiva', async () => {
        const barra = montarPagina(BarraFechaSimulada, {
            pagina: { fechaEfectiva: { hoy: '2026-12-01', ahora: '2026-12-01T13:00:00.000Z', simulacion: { simulando: true } } },
        });

        page.props.fechaEfectiva = { hoy: '2026-12-10', ahora: '2026-12-10T15:30:00.000Z', simulacion: { simulando: true } };
        await barra.vm.$nextTick();
        await barra.vm.$nextTick();

        expect(barra.find('#fecha-simulada').element.value).toBe('2026-12-10');
    });

    it('BarraFechaSimulada recarga la página al aplicar la fecha (el tema depende de la estación)', async () => {
        const barra = montarPagina(BarraFechaSimulada, {
            pagina: { fechaEfectiva: { hoy: '2026-12-01', ahora: '2026-12-01T13:00:00.000Z', simulacion: { simulando: true } } },
        });
        vi.stubGlobal('location', { reload: vi.fn() });

        await barra.find('form').trigger('submit');
        router.post.mock.calls[0][2].onSuccess();

        expect(window.location.reload).toHaveBeenCalled();
        vi.unstubAllGlobals();
    });

    it('BarraFechaSimulada muestra el error de la hora si la fecha es válida', () => {
        const barra = montarPagina(BarraFechaSimulada, {
            pagina: {
                fechaEfectiva: { hoy: '2026-12-01', ahora: '2026-12-01T13:00:00.000Z', simulacion: { simulando: true } },
                errors: { fechaSimulada: { hora: 'La hora no es válida.' } },
            },
        });

        expect(barra.find('[role=alert]').text()).toBe('La hora no es válida.');
    });
});
