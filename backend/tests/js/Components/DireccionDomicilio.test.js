import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import DireccionDomicilio from '../../../resources/js/Components/DireccionDomicilio.vue';

describe('DireccionDomicilio', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('sin dirección no muestra el mapa y explica qué escribir', () => {
        const direccion = mount(DireccionDomicilio, { props: { modelValue: '' } });

        expect(direccion.find('iframe').exists()).toBe(false);
        expect(direccion.text()).toContain('Escribí calle, número y localidad');
    });

    it('con una dirección inicial muestra el mapa y el enlace para verificar', () => {
        const direccion = mount(DireccionDomicilio, { props: { modelValue: 'Av. Sarmiento 123, Resistencia' } });

        expect(direccion.find('iframe').attributes('src')).toBe(
            `https://www.google.com/maps?q=${encodeURIComponent('Av. Sarmiento 123, Resistencia')}&z=16&output=embed`,
        );

        const enlace = direccion.find('a');
        expect(enlace.attributes('href')).toBe(
            `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent('Av. Sarmiento 123, Resistencia')}`,
        );
        expect(enlace.attributes('target')).toBe('_blank');
        expect(enlace.attributes('rel')).toContain('noopener');
    });

    it('espera a que se deje de escribir antes de actualizar el mapa', async () => {
        const direccion = mount(DireccionDomicilio, { props: { modelValue: '' } });

        await direccion.setProps({ modelValue: 'Mitre 450, Sáenz Peña' });
        expect(direccion.find('iframe').exists()).toBe(false);

        await vi.advanceTimersByTimeAsync(700);

        expect(direccion.find('iframe').exists()).toBe(true);
    });

    it('no muestra el mapa con direcciones demasiado cortas', async () => {
        const direccion = mount(DireccionDomicilio, { props: { modelValue: '' } });

        await direccion.setProps({ modelValue: 'Av' });
        await vi.advanceTimersByTimeAsync(700);

        expect(direccion.find('iframe').exists()).toBe(false);
    });

    it('emite update:modelValue al escribir en el campo', async () => {
        const direccion = mount(DireccionDomicilio, { props: { modelValue: '' } });

        await direccion.find('input').setValue('Mitre 450');

        expect(direccion.emitted('update:modelValue')[0]).toEqual(['Mitre 450']);
    });

    it('muestra el error de validación', () => {
        const direccion = mount(DireccionDomicilio, { props: { modelValue: '', error: 'La dirección es obligatoria.' } });

        expect(direccion.text()).toContain('La dirección es obligatoria.');
    });
});
