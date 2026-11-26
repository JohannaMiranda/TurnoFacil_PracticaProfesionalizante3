import { describe, expect, it } from 'vitest';
import { botonCon, formularios, montarPagina } from '../../../ayudas/montarPagina.js';
import Reprogramar from '../../../../../resources/js/Pages/Profesional/Turnos/Reprogramar.vue';

const props = {
    turno: { id: 8, fecha: '2026-11-18', hora_inicio: '10:00', clienta: { nombre: 'Ana', apellido: 'Pérez' } },
    servicio: { nombre: 'Esmaltado' },
    fecha: '2026-11-19',
    horarios: ['09:00'],
};

describe('Reprogramar turno (profesional)', () => {
    it('usa la ruta de la profesional y vuelve a su agenda', async () => {
        const pagina = montarPagina(Reprogramar, { props, rol: 'profesional' });

        expect(pagina.find('a[href="/mi-agenda"]').exists()).toBe(true);

        await botonCon(pagina, '09:00').trigger('click');
        await botonCon(pagina, 'Confirmar nuevo horario').trigger('click');

        expect(formularios[0].put).toHaveBeenCalledWith('/profesional/turnos/8/reprogramar', { preserveScroll: true });
    });
});
