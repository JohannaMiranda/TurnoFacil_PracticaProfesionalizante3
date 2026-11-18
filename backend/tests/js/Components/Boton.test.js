import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import Boton from '../../../resources/js/Components/Boton.vue';

describe('Boton', () => {
    it('muestra el contenido del slot', () => {
        const boton = mount(Boton, { slots: { default: 'Reservar' } });

        expect(boton.text()).toBe('Reservar');
    });

    it('por defecto es de tipo button, primario y habilitado', () => {
        const boton = mount(Boton);

        expect(boton.attributes('type')).toBe('button');
        expect(boton.classes()).toContain('bg-primario');
        expect(boton.attributes('disabled')).toBeUndefined();
    });

    it.each([
        ['secundario', 'border-borde'],
        ['peligro', 'bg-peligro'],
    ])('la variante %s aplica su clase %s', (variante, clase) => {
        const boton = mount(Boton, { props: { variante } });

        expect(boton.classes()).toContain(clase);
    });

    it('acepta type submit', () => {
        const boton = mount(Boton, { props: { type: 'submit' } });

        expect(boton.attributes('type')).toBe('submit');
    });

    it('con disabled queda deshabilitado', () => {
        const boton = mount(Boton, { props: { disabled: true } });

        expect(boton.attributes('disabled')).toBeDefined();
    });

    it('rechaza una variante que no existe (validador de la prop)', () => {
        const validador = Boton.props.variante.validator;

        expect(validador('primario')).toBe(true);
        expect(validador('inexistente')).toBe(false);
    });
});
