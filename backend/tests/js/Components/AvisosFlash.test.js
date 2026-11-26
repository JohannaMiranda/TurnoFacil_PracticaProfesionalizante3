import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick, reactive } from 'vue';

const page = reactive({ props: { flash: {} } });

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }));

import AvisosFlash from '../../../resources/js/Components/AvisosFlash.vue';

function montar() {
    const pinia = createPinia();
    setActivePinia(pinia);

    return mount(AvisosFlash, { global: { plugins: [pinia] } });
}

describe('AvisosFlash', () => {
    beforeEach(() => {
        page.props.flash = {};
    });

    it('no dibuja nada si el servidor no dejó avisos', () => {
        const avisos = montar();

        expect(avisos.find('p').exists()).toBe(false);
    });

    it('muestra el éxito como estado y el error como alerta', () => {
        page.props.flash = { exito: 'Turno confirmado.', error: 'No se pudo pagar.' };

        const avisos = montar();

        expect(avisos.find('[role="status"]').text()).toContain('Turno confirmado.');
        expect(avisos.find('[role="alert"]').text()).toContain('No se pudo pagar.');
    });

    it('se actualiza con la siguiente navegación', async () => {
        const avisos = montar();

        page.props.flash = { exito: 'Guardado.' };
        await nextTick();

        expect(avisos.text()).toContain('Guardado.');
    });

    it('permite cerrar un aviso', async () => {
        page.props.flash = { exito: 'Guardado.' };
        const avisos = montar();

        await avisos.find('button[aria-label="Cerrar aviso"]').trigger('click');

        expect(avisos.find('[role="status"]').exists()).toBe(false);
    });

    it('permite cerrar un aviso de error', async () => {
        page.props.flash = { error: 'No se pudo.' };
        const avisos = montar();

        await avisos.find('[role="alert"] button[aria-label="Cerrar aviso"]').trigger('click');

        expect(avisos.find('[role="alert"]').exists()).toBe(false);
    });
});
