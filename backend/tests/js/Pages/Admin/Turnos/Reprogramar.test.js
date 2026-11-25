import { describe, expect, it } from 'vitest';
import { botonCon, formularios, montarPagina, router } from '../../../ayudas/montarPagina.js';
import Reprogramar from '../../../../../resources/js/Pages/Admin/Turnos/Reprogramar.vue';

const props = {
    turno: { id: 3, fecha: '2026-11-18', hora_inicio: '10:00', clienta: { nombre: 'Ana', apellido: 'Pérez' } },
    servicio: { nombre: 'Esmaltado' },
    fecha: '2026-11-19',
    horarios: ['09:00', '10:30'],
};

describe('Reprogramar turno (administradora)', () => {
    it('muestra el turno actual, los horarios libres y el enlace de vuelta a la agenda', () => {
        const pagina = montarPagina(Reprogramar, { props, rol: 'administradora' });

        expect(pagina.text()).toContain('Ana Pérez · Esmaltado');
        expect(pagina.text()).toContain('a las 10:00 hs');
        expect(pagina.text()).toContain('09:00');
        expect(pagina.find('a[href="/admin/agenda"]').exists()).toBe(true);
    });

    it('avisa cuando no hay horarios libres', () => {
        const pagina = montarPagina(Reprogramar, { props: { ...props, horarios: [] }, rol: 'administradora' });

        expect(pagina.text()).toContain('No hay horarios libres para esta fecha.');
        expect(botonCon(pagina, 'Confirmar nuevo horario')).toBeUndefined();
    });

    it('elige un horario y confirma por PUT a la ruta del rol', async () => {
        const pagina = montarPagina(Reprogramar, { props, rol: 'administradora' });

        await botonCon(pagina, '10:30').trigger('click');
        await botonCon(pagina, 'Confirmar nuevo horario de las 10:30 hs').trigger('click');

        expect(formularios[0].hora_inicio).toBe('10:30');
        expect(formularios[0].put).toHaveBeenCalledWith('/admin/turnos/3/reprogramar', { preserveScroll: true });
    });

    it('consulta los horarios de otra fecha', async () => {
        const pagina = montarPagina(Reprogramar, { props, rol: 'administradora' });

        await pagina.find('#fecha').setValue('2026-11-25');

        expect(router.get).toHaveBeenCalledWith('/admin/turnos/3/reprogramar', { fecha: '2026-11-25' });
    });

    it('muestra el error del horario', async () => {
        const pagina = montarPagina(Reprogramar, { props, rol: 'administradora' });

        formularios[0].errors = { hora_inicio: 'El horario ya no está libre' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('El horario ya no está libre');
    });
});
