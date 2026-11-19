import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import AvisoSinTurnos from '../../../resources/js/Components/AvisoSinTurnos.vue';

const page = { props: { negocio: { whatsapp: '543644683988' } } };

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
}));

describe('AvisoSinTurnos', () => {
    beforeEach(() => {
        page.props.negocio.whatsapp = '543644683988';
    });

    it('avisa que no hay turnos para la fecha consultada', () => {
        const aviso = mount(AvisoSinTurnos, { props: { fecha: '2026-11-18' } });

        expect(aviso.attributes('role')).toBe('status');
        expect(aviso.text()).toContain('No hay turnos disponibles para el miércoles, 18 de noviembre.');
    });

    it('sugiere el día siguiente y lo emite al elegirlo', async () => {
        const aviso = mount(AvisoSinTurnos, { props: { fecha: '2026-11-30' } });
        const boton = aviso.findAll('button')[0];

        expect(boton.text()).toContain('martes, 1 de diciembre');

        await boton.trigger('click');

        expect(aviso.emitted('otraFecha')[0]).toEqual(['2026-12-01']);
    });

    it('ofrece "Cualquier profesional" solo si se había elegido una', async () => {
        const sin = mount(AvisoSinTurnos, { props: { fecha: '2026-11-18' } });
        const con = mount(AvisoSinTurnos, { props: { fecha: '2026-11-18', conProfesional: true } });

        expect(sin.findAll('button')).toHaveLength(1);
        expect(con.findAll('button')).toHaveLength(2);

        await con.findAll('button')[1].trigger('click');

        expect(con.emitted('cualquierProfesional')).toHaveLength(1);
    });

    it('arma un enlace de WhatsApp con el servicio y la fecha', () => {
        const aviso = mount(AvisoSinTurnos, { props: { fecha: '2026-11-18', detalle: 'Semipermanente' } });
        const enlace = aviso.find('a');
        const mensaje = decodeURIComponent(enlace.attributes('href').split('?text=')[1]);

        expect(enlace.attributes('href')).toContain('https://wa.me/543644683988?text=');
        expect(mensaje).toBe('Hola! Quisiera consultar por un turno de Semipermanente para el miércoles, 18 de noviembre.');
        expect(enlace.attributes('rel')).toContain('noopener');
    });

    it('sin número de WhatsApp no muestra la consulta', () => {
        page.props.negocio.whatsapp = '';

        const aviso = mount(AvisoSinTurnos, { props: { fecha: '2026-11-18' } });

        expect(aviso.find('a').exists()).toBe(false);
    });
});
