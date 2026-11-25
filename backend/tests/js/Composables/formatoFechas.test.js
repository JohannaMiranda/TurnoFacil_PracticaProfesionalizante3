import { describe, expect, it } from 'vitest';
import { formatearComoISO, formatearFecha, moverDias } from '../../../resources/js/Composables/formatoFechas';

describe('formatoFechas', () => {
    it('formatearFecha da la etiqueta larga con la primera letra en mayúscula', () => {
        expect(formatearFecha('2026-11-18')).toMatch(/^Miércoles\D+18\D+11$/);
    });

    it('formatearComoISO usa los componentes locales y rellena con ceros', () => {
        expect(formatearComoISO(new Date(2026, 0, 5))).toBe('2026-01-05');
        expect(formatearComoISO(new Date(2026, 11, 31))).toBe('2026-12-31');
    });

    it('moverDias suma y resta días cruzando meses y años', () => {
        expect(moverDias('2026-11-30', 7)).toBe('2026-12-07');
        expect(moverDias('2026-01-03', -7)).toBe('2025-12-27');
    });
});
