import { describe, expect, it } from 'vitest';
import { botonCon, montarPagina, router } from '../../../ayudas/montarPagina.js';
import Index from '../../../../../resources/js/Pages/Admin/Agenda/Index.vue';

const turno = {
    id: 3,
    clienta: { nombre: 'Ana', apellido: 'Pérez' },
    profesional: { nombre: 'Doris', apellido: 'Gómez' },
    servicio: 'Esmaltado',
    hora_inicio: '10:00',
    hora_fin: '11:00',
    estado: 'pendiente',
    motivo_cancelacion: null,
    puedeConfirmar: true,
    puedeAtender: false,
    puedeCancelar: true,
    puedeReprogramar: true,
};

const base = {
    desde: '2026-11-16',
    hasta: '2026-11-22',
    profesionalId: null,
    profesionales: [{ id: 1, nombre: 'Doris', apellido: 'Gómez' }],
    turnosPorFecha: { '2026-11-18': [turno] },
};

function montar(props = {}, pagina = {}) {
    return montarPagina(Index, { props: { ...base, ...props }, pagina, rol: 'administradora' });
}

function aceptarDialogo(pagina) {
    return pagina.find('[role=dialog]').findAll('button')[1].trigger('click');
}

describe('Agenda de la administradora', () => {
    it('muestra los turnos agrupados por día', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Ana Pérez');
        expect(pagina.text()).toContain('Esmaltado');
        expect(pagina.text()).toContain('con Doris Gómez');
        expect(pagina.text()).toContain('10:00');
        expect(pagina.text()).toContain('16/11 al 22/11');
    });

    it('muestra el estado vacío y los avisos flash', () => {
        const pagina = montar({ turnosPorFecha: {} }, { flash: { exito: 'Turno confirmado' } });

        expect(pagina.text()).toContain('No hay turnos en esta semana.');
        expect(pagina.text()).toContain('Turno confirmado');
    });

    it('confirma un turno tras aceptar el diálogo', async () => {
        const pagina = montar();

        await botonCon(pagina, 'Confirmar').trigger('click');
        await aceptarDialogo(pagina);

        expect(router.put).toHaveBeenCalledWith('/admin/turnos/3/confirmar', {}, { preserveScroll: true });
    });

    it('atiende un turno confirmado', async () => {
        const pagina = montar({
            turnosPorFecha: { '2026-11-18': [{ ...turno, estado: 'confirmado', puedeConfirmar: false, puedeAtender: true }] },
        });

        await botonCon(pagina, 'Atender').trigger('click');
        await aceptarDialogo(pagina);

        expect(router.put).toHaveBeenCalledWith('/admin/turnos/3/atender', {}, { preserveScroll: true });
    });

    it('cancela con motivo y sin motivo', async () => {
        const pagina = montar();

        await botonCon(pagina, 'Cancelar').trigger('click');
        await pagina.find('textarea').setValue('Se enfermó');
        await aceptarDialogo(pagina);

        expect(router.put).toHaveBeenCalledWith(
            '/admin/turnos/3/cancelar',
            { motivo_cancelacion: 'Se enfermó' },
            { preserveScroll: true },
        );

        await botonCon(pagina, 'Cancelar').trigger('click');
        await aceptarDialogo(pagina);

        expect(router.put).toHaveBeenLastCalledWith(
            '/admin/turnos/3/cancelar',
            { motivo_cancelacion: null },
            { preserveScroll: true },
        );
    });

    it('oculta las acciones que el estado no permite y tacha los cancelados', () => {
        const pagina = montar({
            turnosPorFecha: {
                '2026-11-18': [
                    { ...turno, estado: 'cancelado', motivo_cancelacion: 'Viaje', puedeConfirmar: false, puedeCancelar: false, puedeReprogramar: false },
                ],
            },
        });

        expect(pagina.text()).toContain('Motivo: Viaje');
        expect(botonCon(pagina, 'Confirmar')).toBeUndefined();
        expect(pagina.find('a[href="/admin/turnos/3/reprogramar"]').exists()).toBe(false);
    });

    it('ofrece reprogramar los turnos activos', () => {
        expect(montar().find('a[href="/admin/turnos/3/reprogramar"]').exists()).toBe(true);
    });

    it('navega entre semanas y filtra por profesional', async () => {
        const pagina = montar({ profesionalId: 1 });

        await pagina.find('[aria-label="Semana siguiente"]').trigger('click');
        expect(router.get).toHaveBeenCalledWith('/admin/agenda', { desde: '2026-11-23', profesional_id: 1 });

        await pagina.find('[aria-label="Semana anterior"]').trigger('click');
        expect(router.get).toHaveBeenLastCalledWith('/admin/agenda', { desde: '2026-11-09', profesional_id: 1 });

        await pagina.find('#profesional_id').setValue('');
        expect(router.get).toHaveBeenLastCalledWith('/admin/agenda', {
            desde: '2026-11-16',
            hasta: '2026-11-22',
            profesional_id: undefined,
        });
    });
});
