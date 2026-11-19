import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import BotonWhatsApp from '../../../resources/js/Components/BotonWhatsApp.vue';

const page = { props: { negocio: { whatsapp: '543644683988' } } };

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
}));

describe('BotonWhatsApp', () => {
    beforeEach(() => {
        page.props.negocio.whatsapp = '543644683988';
    });

    it('enlaza a wa.me con el número del negocio y el mensaje predeterminado', () => {
        const boton = mount(BotonWhatsApp);

        expect(boton.attributes('href')).toBe(
            `https://wa.me/543644683988?text=${encodeURIComponent('Hola! Quisiera consultar por un turno.')}`,
        );
    });

    it('abre en otra pestaña de forma segura', () => {
        const boton = mount(BotonWhatsApp);

        expect(boton.attributes('target')).toBe('_blank');
        expect(boton.attributes('rel')).toContain('noopener');
    });

    it('acepta un mensaje propio', () => {
        const boton = mount(BotonWhatsApp, { props: { mensaje: 'Consulta' } });

        expect(boton.attributes('href')).toContain('?text=Consulta');
    });

    it('no se dibuja si no hay número configurado', () => {
        page.props.negocio.whatsapp = '';

        const boton = mount(BotonWhatsApp);

        expect(boton.find('a').exists()).toBe(false);
    });
});
