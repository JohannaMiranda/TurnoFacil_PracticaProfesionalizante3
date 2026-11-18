import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import Input from '../../../resources/js/Components/Input.vue';

const propsBase = { id: 'email', label: 'Email' };

describe('Input', () => {
    it('asocia la etiqueta con el campo por el id', () => {
        const input = mount(Input, { props: propsBase });

        expect(input.get('label').attributes('for')).toBe('email');
        expect(input.get('input').attributes('id')).toBe('email');
        expect(input.get('label').text()).toBe('Email');
    });

    it('muestra el valor recibido en modelValue', () => {
        const input = mount(Input, { props: { ...propsBase, modelValue: 'ana@ejemplo.test' } });

        expect(input.get('input').element.value).toBe('ana@ejemplo.test');
    });

    it('emite update:modelValue con el texto escrito', async () => {
        const input = mount(Input, { props: propsBase });

        await input.get('input').setValue('hola');

        expect(input.emitted('update:modelValue')[0]).toEqual(['hola']);
    });

    it('en un campo number emite un número', async () => {
        const input = mount(Input, { props: { ...propsBase, type: 'number' } });

        await input.get('input').setValue('42');

        expect(input.emitted('update:modelValue')[0]).toEqual([42]);
    });

    it('en un campo number vacío emite texto vacío y no 0', async () => {
        const input = mount(Input, { props: { ...propsBase, type: 'number' } });

        await input.get('input').setValue('');

        expect(input.emitted('update:modelValue')[0]).toEqual(['']);
    });

    it('con error marca el campo como inválido y muestra el mensaje accesible', () => {
        const input = mount(Input, { props: { ...propsBase, error: 'Email inválido' } });

        const campo = input.get('input');
        const mensaje = input.get('#email-error');

        expect(campo.attributes('aria-invalid')).toBe('true');
        expect(campo.attributes('aria-describedby')).toBe('email-error');
        expect(mensaje.text()).toBe('Email inválido');
        expect(campo.classes()).toContain('border-peligro');
    });

    it('sin error no marca el campo como inválido', () => {
        const input = mount(Input, { props: propsBase });

        expect(input.get('input').attributes('aria-invalid')).toBeUndefined();
        expect(input.find('#email-error').exists()).toBe(false);
    });

    it('la clase va al contenedor y el resto de atributos al input', () => {
        const input = mount(Input, {
            props: propsBase,
            attrs: { class: 'mt-4', placeholder: 'tu@correo' },
        });

        expect(input.classes()).toContain('mt-4');
        expect(input.get('input').classes()).not.toContain('mt-4');
        expect(input.get('input').attributes('placeholder')).toBe('tu@correo');
    });
});
