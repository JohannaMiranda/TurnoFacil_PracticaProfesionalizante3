import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import UbicacionLocal from '../../../resources/js/Components/UbicacionLocal.vue';

const page = { props: { negocio: {} } };

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
}));

describe('UbicacionLocal', () => {
    beforeEach(() => {
        page.props.negocio = { ubicacion: { nombre: 'Sho@', latitud: -25.9370093, longitud: -60.603598 } };
    });

    it('muestra el mapa incrustado con las coordenadas del local', () => {
        const ubicacion = mount(UbicacionLocal);
        const mapa = ubicacion.find('iframe');

        expect(mapa.attributes('src')).toBe('https://www.google.com/maps?q=-25.9370093,-60.603598&z=17&output=embed');
        expect(mapa.attributes('title')).toBe('Mapa de Sho@');
        expect(ubicacion.text()).toContain('Dónde estamos');
    });

    it('el botón Cómo llegar abre las indicaciones hacia el local', () => {
        const enlace = mount(UbicacionLocal).find('a');

        expect(enlace.attributes('href')).toBe(
            `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent('-25.9370093,-60.603598')}`,
        );
        expect(enlace.attributes('target')).toBe('_blank');
        expect(enlace.attributes('rel')).toContain('noopener');
    });

    it('no se dibuja si no hay ubicación configurada', () => {
        page.props.negocio = { ubicacion: null };

        expect(mount(UbicacionLocal).find('section').exists()).toBe(false);
    });
});
