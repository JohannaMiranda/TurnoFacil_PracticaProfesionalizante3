import { describe, expect, it } from 'vitest';
import { botonCon, formularios, montarPagina, router } from '../../ayudas/montarPagina.js';
import Horarios from '../../../../resources/js/Pages/Reserva/Horarios.vue';

const props = {
    servicio: { id: 1, nombre: 'Esmaltado', precio: '10000.00', duracion_minutos: 60 },
    fecha: '2026-11-20',
    profesionales: [{ id: 2, nombre: 'Doris', apellido: 'Gómez' }],
    profesionalId: null,
    adicionalesDisponibles: [],
    horarios: ['09:00'],
    recargoServicioAjeno: 3000,
};

describe('Reserva: navegación entre fechas y confirmación', () => {
    it('consulta otra fecha desde el selector', async () => {
        const pagina = montarPagina(Horarios, { props, rol: 'clienta' });

        await pagina.find('#fecha').setValue('2026-11-27');

        expect(router.get).toHaveBeenCalledWith('/reservar/1/horarios', { fecha: '2026-11-27', profesional_id: undefined });
    });

    it('sin horarios sugiere otra fecha y conserva la profesional', () => {
        const pagina = montarPagina(Horarios, { props: { ...props, horarios: [], profesionalId: 2 }, rol: 'clienta' });

        pagina.findComponent({ name: 'AvisoSinTurnos' }).vm.$emit('otra-fecha', '2026-11-30');

        expect(router.get).toHaveBeenCalledWith('/reservar/1/horarios', { fecha: '2026-11-30', profesional_id: 2 });
    });

    it('tras reservar con éxito limpia el horario elegido', async () => {
        const pagina = montarPagina(Horarios, { props, rol: 'clienta' });

        await botonCon(pagina, '09:00').trigger('click');
        await botonCon(pagina, 'Confirmar reserva').trigger('click');

        const form = formularios[0];

        expect(form.post).toHaveBeenCalledWith('/turnos', expect.any(Object));

        form.post.mock.calls[0][1].onSuccess();
        await pagina.vm.$nextTick();

        expect(form.reset).toHaveBeenCalledWith('hora_inicio');
        expect(pagina.text()).toContain('Elegí un horario para confirmar.');
    });
});
