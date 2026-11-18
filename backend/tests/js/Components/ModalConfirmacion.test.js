import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ModalConfirmacion from '../../../resources/js/Components/ModalConfirmacion.vue';

const estadoBase = {
    abierto: true,
    titulo: '¿Dar de baja el combo?',
    mensaje: 'Deja de ofrecerse.',
    textoAceptar: 'Dar de baja',
    peligro: true,
    pedirMotivo: false,
    etiquetaMotivo: 'Motivo (opcional)',
    motivo: '',
};

describe('ModalConfirmacion', () => {
    it('no se dibuja si está cerrado', () => {
        const modal = mount(ModalConfirmacion, { props: { estado: { ...estadoBase, abierto: false } } });

        expect(modal.find('[role="dialog"]').exists()).toBe(false);
    });

    it('muestra título, mensaje y botones cuando está abierto', () => {
        const modal = mount(ModalConfirmacion, { props: { estado: estadoBase } });

        expect(modal.find('[role="dialog"]').attributes('aria-modal')).toBe('true');
        expect(modal.text()).toContain('¿Dar de baja el combo?');
        expect(modal.text()).toContain('Deja de ofrecerse.');
        expect(modal.text()).toContain('Volver');
        expect(modal.text()).toContain('Dar de baja');
    });

    it('el botón de aceptar es de peligro cuando la acción es destructiva', () => {
        const modal = mount(ModalConfirmacion, { props: { estado: estadoBase } });
        const botones = modal.findAll('button');

        expect(botones[1].classes()).toContain('bg-peligro');
    });

    it('emite cerrar y aceptar desde sus botones', async () => {
        const modal = mount(ModalConfirmacion, { props: { estado: estadoBase } });
        const botones = modal.findAll('button');

        await botones[0].trigger('click');
        await botones[1].trigger('click');

        expect(modal.emitted('cerrar')).toHaveLength(1);
        expect(modal.emitted('aceptar')).toHaveLength(1);
    });

    it('emite cerrar al hacer clic en el fondo y con Esc', async () => {
        const modal = mount(ModalConfirmacion, { props: { estado: estadoBase } });

        await modal.trigger('click');
        await modal.trigger('keydown.esc');

        expect(modal.emitted('cerrar')).toHaveLength(2);
    });

    it('solo muestra el campo de motivo si se pidió', () => {
        const sin = mount(ModalConfirmacion, { props: { estado: estadoBase } });
        const con = mount(ModalConfirmacion, { props: { estado: { ...estadoBase, pedirMotivo: true } } });

        expect(sin.find('textarea').exists()).toBe(false);
        expect(con.find('textarea').exists()).toBe(true);
    });
});
