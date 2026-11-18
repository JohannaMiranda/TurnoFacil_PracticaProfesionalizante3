import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import Tarjeta from '../../../resources/js/Components/Tarjeta.vue';

describe('Tarjeta', () => {
    it('renderiza un div con padding y el contenido del slot', () => {
        const tarjeta = mount(Tarjeta, { slots: { default: 'Contenido' } });

        expect(tarjeta.element.tagName).toBe('DIV');
        expect(tarjeta.text()).toBe('Contenido');
        expect(tarjeta.classes()).toContain('p-4');
    });

    it('permite elegir el elemento HTML con la prop como', () => {
        const tarjeta = mount(Tarjeta, { props: { como: 'li' } });

        expect(tarjeta.element.tagName).toBe('LI');
    });

    it('con sinPadding no aplica el padding', () => {
        const tarjeta = mount(Tarjeta, { props: { sinPadding: true } });

        expect(tarjeta.classes()).not.toContain('p-4');
    });

    it('solo reacciona al hover si es interactiva', () => {
        const estatica = mount(Tarjeta);
        const interactiva = mount(Tarjeta, { props: { interactiva: true } });

        expect(estatica.classes()).not.toContain('hover:shadow-tarjeta-hover');
        expect(interactiva.classes()).toContain('hover:shadow-tarjeta-hover');
    });
});
