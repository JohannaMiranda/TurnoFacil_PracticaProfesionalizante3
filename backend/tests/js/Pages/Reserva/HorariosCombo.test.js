import { describe, expect, it } from 'vitest';
import { botonCon, formularios, montarPagina, router } from '../../ayudas/montarPagina.js';
import HorariosCombo from '../../../../resources/js/Pages/Reserva/HorariosCombo.vue';

const base = {
    combo: { id: 7, nombre: 'Combo novia', duracion_minutos: 120, precio: '24000.00' },
    fecha: '2026-11-19',
    profesionales: [{ id: 1, nombre: 'Doris', apellido: 'Gómez' }],
    profesionalId: null,
    mixto: false,
    horarios: ['09:00', '11:00'],
};

function montar(props = {}, pagina = {}) {
    return montarPagina(HorariosCombo, { props: { ...base, ...props }, pagina, rol: 'clienta' });
}

describe('Horarios de un combo (clienta)', () => {
    it('muestra el combo, su precio y los horarios libres', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Combo novia');
        expect(pagina.text()).toContain('120 min estimados');
        expect(pagina.text()).toMatch(/24\.000/);
        expect(pagina.text()).toContain('Elegí un horario para confirmar.');
        expect(pagina.text()).toContain('09:00');
    });

    it('elige un horario y confirma la reserva por POST', async () => {
        const pagina = montar();

        await botonCon(pagina, '11:00').trigger('click');
        await botonCon(pagina, 'Confirmar reserva de las 11:00 hs').trigger('click');

        const form = formularios[0];

        expect(form.hora_inicio).toBe('11:00');
        expect(form.post).toHaveBeenCalledWith('/turnos', expect.any(Object));

        form.post.mock.calls[0][1].onSuccess();
        await pagina.vm.$nextTick();

        expect(form.reset).toHaveBeenCalledWith('hora_inicio');
        expect(pagina.text()).toContain('Elegí un horario para confirmar.');
    });

    it('en un combo mixto no pide profesional', () => {
        const pagina = montar({ mixto: true });

        expect(pagina.text()).toContain('lo atienden dos profesionales a la vez');
        expect(pagina.find('#profesional_id').exists()).toBe(false);
    });

    it('cambia de fecha y de profesional consultando de nuevo', async () => {
        const pagina = montar();

        await pagina.find('#fecha').setValue('2026-11-25');
        expect(router.get).toHaveBeenCalledWith('/reservar/combo/7/horarios', { fecha: '2026-11-25', profesional_id: undefined });

        await pagina.find('#profesional_id').setValue('1');
        expect(router.get).toHaveBeenLastCalledWith('/reservar/combo/7/horarios', { fecha: '2026-11-19', profesional_id: '1' });
    });

    it('sin horarios muestra el aviso y permite buscar con cualquier profesional u otra fecha', () => {
        const pagina = montar({ horarios: [], profesionalId: 1 });

        expect(pagina.find('ul.grid').exists()).toBe(false);

        pagina.findComponent({ name: 'AvisoSinTurnos' }).vm.$emit('cualquier-profesional');
        expect(router.get).toHaveBeenCalledWith('/reservar/combo/7/horarios', { fecha: '2026-11-19', profesional_id: undefined });

        pagina.findComponent({ name: 'AvisoSinTurnos' }).vm.$emit('otra-fecha', '2026-11-26');
        expect(router.get).toHaveBeenLastCalledWith('/reservar/combo/7/horarios', { fecha: '2026-11-26', profesional_id: 1 });
    });

    it('muestra los errores del formulario y los avisos flash', async () => {
        const pagina = montar({}, { flash: { error: 'Ese horario se ocupó' } });

        formularios[0].errors = { hora_inicio: 'Horario no disponible', profesional_id: 'Profesional inválida' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Ese horario se ocupó');
        expect(pagina.text()).toContain('Horario no disponible');
        expect(pagina.text()).toContain('Profesional inválida');
    });
});
