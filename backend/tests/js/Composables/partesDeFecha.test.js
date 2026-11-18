import { describe, expect, it } from 'vitest';
import { ZONA, partesDeFecha } from '../../../resources/js/Composables/useFechaEfectiva';

describe('partesDeFecha (zona horaria del negocio)', () => {
    it('usa la zona horaria argentina', () => {
        expect(ZONA).toBe('America/Argentina/Buenos_Aires');
    });

    it('convierte un instante UTC a la fecha y hora de Buenos Aires', () => {
        const partes = partesDeFecha(new Date('2026-11-18T13:05:00Z'));

        expect(partes.fecha).toBe('2026-11-18');
        expect(partes.hora).toBe('10:05');
        expect(partes.fechaLegible).toBe('18/11/2026');
    });

    it('en el límite del día respeta la zona: 01:30 UTC sigue siendo el día anterior en Argentina', () => {
        const partes = partesDeFecha(new Date('2026-11-18T01:30:00Z'));

        expect(partes.fecha).toBe('2026-11-17');
        expect(partes.hora).toBe('22:30');
    });

    it('a medianoche argentina usa 00:00 (ciclo de 24 horas)', () => {
        const partes = partesDeFecha(new Date('2026-11-18T03:00:00Z'));

        expect(partes.fecha).toBe('2026-11-18');
        expect(partes.hora).toBe('00:00');
    });

    it('informa el día de la semana en español', () => {
        const partes = partesDeFecha(new Date('2026-11-18T13:00:00Z'));

        expect(partes.diaSemana).toBe('miércoles');
    });
});
