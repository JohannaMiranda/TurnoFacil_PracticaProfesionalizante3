import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import NavegadorSemana from '../../../resources/js/Components/NavegadorSemana.vue';

describe('NavegadorSemana', () => {
    it('muestra el rango como día/mes sin pasar por Date', () => {
        const componente = mount(NavegadorSemana, { props: { desde: '2026-11-16', hasta: '2026-11-22' } });

        expect(componente.text()).toContain('16/11 al 22/11');
    });

    it('emite anterior y siguiente', async () => {
        const componente = mount(NavegadorSemana, { props: { desde: '2026-11-16', hasta: '2026-11-22' } });

        await componente.find('[aria-label="Semana anterior"]').trigger('click');
        await componente.find('[aria-label="Semana siguiente"]').trigger('click');

        expect(componente.emitted('anterior')).toHaveLength(1);
        expect(componente.emitted('siguiente')).toHaveLength(1);
    });
});
