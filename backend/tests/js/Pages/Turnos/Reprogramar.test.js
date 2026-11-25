import { describe, expect, it } from 'vitest';
import { botonCon, formularios, montarPagina } from '../../ayudas/montarPagina.js';
import Reprogramar from '../../../../resources/js/Pages/Turnos/Reprogramar.vue';

describe('Reprogramar turno (clienta)', () => {
    it('usa la ruta de la clienta y vuelve a Mis turnos', async () => {
        const pagina = montarPagina(Reprogramar, {
            props: {
                turno: { id: 4, fecha: '2026-11-18', hora_inicio: '10:00' },
                servicio: { nombre: 'Esmaltado' },
                fecha: '2026-11-19',
                horarios: ['09:00'],
            },
            rol: 'clienta',
        });

        expect(pagina.find('a[href="/mis-turnos"]').exists()).toBe(true);

        await botonCon(pagina, '09:00').trigger('click');
        await botonCon(pagina, 'Confirmar nuevo horario').trigger('click');

        expect(formularios[0].put).toHaveBeenCalledWith('/turnos/4/reprogramar', { preserveScroll: true });
    });
});
