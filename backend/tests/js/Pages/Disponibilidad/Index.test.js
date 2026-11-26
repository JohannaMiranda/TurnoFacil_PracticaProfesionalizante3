import { beforeEach, describe, expect, it, vi } from 'vitest';
import { botonCon, formularios, montarPagina, router } from '../../ayudas/montarPagina.js';
import Index from '../../../../resources/js/Pages/Disponibilidad/Index.vue';

const profesionales = [
    { id: 1, nombre: 'Doris', apellido: 'Gómez', especialidades: ['unas'] },
    { id: 2, nombre: 'Laura', apellido: 'Paz', especialidades: ['pestanas_cejas'] },
];

const franjas = [
    {
        id: 5,
        profesional_id: 1,
        categoria: 'unas',
        dia_semana: 'martes',
        hora_inicio: '09:00:00',
        hora_fin: '13:00:00',
        permite_combo_mixto: true,
        solo_combos: false,
    },
];

function montar(props = { profesionales, franjas }, pagina = {}) {
    return montarPagina(Index, { props, pagina, rol: 'administradora' });
}

describe('Disponibilidad (administradora)', () => {
    beforeEach(() => {
        window.scrollTo = vi.fn();
    });

    it('lista las franjas de cada profesional y marca las que no tienen', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Martes · 09:00 a 13:00 hs');
        expect(pagina.text()).toContain('combo mixto');
        expect(pagina.text()).toContain('Sin franjas configuradas.');
    });

    it('avisa cuando todavía no hay profesionales', () => {
        const pagina = montar({ profesionales: [], franjas: [] });

        expect(pagina.text()).toContain('Todavía no hay profesionales activas.');
        expect(pagina.find('form').exists()).toBe(false);
    });

    it('agrega una franja nueva enviando el formulario por POST', async () => {
        const pagina = montar();

        await pagina.find('#hora_inicio').setValue('10:00');
        await pagina.find('#hora_fin').setValue('12:00');
        await pagina.find('form').trigger('submit');

        const form = formularios[0];

        expect(form.post).toHaveBeenCalledWith('/disponibilidad', expect.any(Object));
        expect(form.hora_inicio).toBe('10:00');

        form.post.mock.calls[0][1].onSuccess();
        expect(form.reset).toHaveBeenCalledWith('hora_inicio', 'hora_fin', 'permite_combo_mixto', 'solo_combos');
    });

    it('edita una franja existente por PUT y vuelve al modo alta al cancelar', async () => {
        const pagina = montar();

        await botonCon(pagina, 'Editar').trigger('click');

        expect(pagina.text()).toContain('Estás editando una franja existente');
        expect(pagina.text()).toContain('Guardar cambios');
        expect(formularios[0].hora_inicio).toBe('09:00');

        await pagina.find('form').trigger('submit');
        expect(formularios[0].put).toHaveBeenCalledWith('/disponibilidad/5', expect.any(Object));

        await botonCon(pagina, 'Cancelar').trigger('click');
        expect(pagina.text()).toContain('Agregar franja');
    });

    it('pide confirmación antes de eliminar una franja', async () => {
        const pagina = montar();

        await botonCon(pagina, 'Eliminar').trigger('click');
        expect(pagina.text()).toContain('¿Eliminar esta franja horaria?');

        await pagina.find('[role=dialog]').findAll('button')[1].trigger('click');

        expect(router.delete).toHaveBeenCalledWith('/disponibilidad/5', { preserveScroll: true });
    });

    it('muestra los errores del servidor junto a cada campo', () => {
        const pagina = montar();

        formularios[0].errors = { hora_inicio: 'Hora inválida', dia_semana: 'Día inválido' };

        return pagina.vm.$nextTick().then(() => {
            expect(pagina.text()).toContain('Hora inválida');
            expect(pagina.text()).toContain('Día inválido');
        });
    });

    it('al cambiar de profesional ofrece solo sus categorías', async () => {
        const pagina = montar();

        await pagina.find('#profesional_id').setValue('2');

        expect(formularios[0].categoria).toBe('pestanas_cejas');
    });

    it('al guardar la edición sale del modo edición y los demás campos se pueden cambiar', async () => {
        const pagina = montar();

        await botonCon(pagina, 'Editar').trigger('click');
        await pagina.find('#dia_semana').setValue('jueves');
        await pagina.find('#categoria').setValue('unas');
        await pagina.findAll('input[type=checkbox]')[1].setValue(true);
        await pagina.find('form').trigger('submit');

        expect(formularios[0].dia_semana).toBe('jueves');
        expect(formularios[0].solo_combos).toBe(true);

        formularios[0].put.mock.calls[0][1].onSuccess();
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Agregar franja');
        expect(pagina.text()).not.toContain('Estás editando');
    });
});
