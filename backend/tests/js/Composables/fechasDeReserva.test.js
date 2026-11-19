import { describe, expect, it } from 'vitest';
import { fechaLarga, sumarDias } from '../../../resources/js/Composables/fechasDeReserva';

describe('sumarDias', () => {
    it('suma un día dentro del mes', () => {
        expect(sumarDias('2026-11-18', 1)).toBe('2026-11-19');
    });

    it('pasa al mes y al año siguiente', () => {
        expect(sumarDias('2026-11-30', 1)).toBe('2026-12-01');
        expect(sumarDias('2026-12-31', 1)).toBe('2027-01-01');
    });

    it('respeta los años bisiestos', () => {
        expect(sumarDias('2028-02-28', 1)).toBe('2028-02-29');
        expect(sumarDias('2027-02-28', 1)).toBe('2027-03-01');
    });

    it('también resta', () => {
        expect(sumarDias('2026-03-01', -1)).toBe('2026-02-28');
    });
});

describe('fechaLarga', () => {
    it('muestra día de la semana, día y mes en español', () => {
        expect(fechaLarga('2026-11-18')).toBe('miércoles, 18 de noviembre');
    });

    it('no corre el día por la zona horaria', () => {
        expect(fechaLarga('2026-01-01')).toBe('jueves, 1 de enero');
    });
});
