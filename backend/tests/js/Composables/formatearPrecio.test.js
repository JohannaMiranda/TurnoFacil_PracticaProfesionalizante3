import { describe, expect, it } from 'vitest';
import { formatearPrecio } from '../../../resources/js/Composables/formatearPrecio';

// Intl usa un espacio no separable entre el símbolo y el número.
const normalizar = (texto) => texto.replace(/ /g, ' ');

describe('formatearPrecio', () => {
    it('quita los decimales de un precio entero y separa los miles', () => {
        expect(normalizar(formatearPrecio('18000.00'))).toBe('$ 18.000');
    });

    it('acepta números', () => {
        expect(normalizar(formatearPrecio(3000))).toBe('$ 3.000');
    });

    it('conserva los centavos cuando los hay', () => {
        expect(normalizar(formatearPrecio('4480.50'))).toBe('$ 4.480,50');
    });

    it('devuelve vacío si el valor no es un número', () => {
        expect(formatearPrecio(null)).toBe('');
        expect(formatearPrecio('abc')).toBe('');
    });
});
