import { describe, expect, it } from 'vitest';
import { botonCon, montarPagina, router } from '../../../ayudas/montarPagina.js';
import Index from '../../../../../resources/js/Pages/Profesional/Agenda/Index.vue';

const turno = {
    id: 8,
    clienta: { nombre: 'Ana', apellido: 'Pérez' },
    servicio: 'Esmaltado',
    esCombo: false,
    precio_total: '8000.00',
    adicionales: [],
    a_domicilio: false,
    direccion: null,
    hora_inicio: '10:00',
    estado: 'pendiente',
    motivo_cancelacion: null,
    puedeConfirmar: true,
    puedeAtender: false,
    puedeCancelar: true,
    puedeReprogramar: true,
};

const base = { desde: '2026-11-16', hasta: '2026-11-22', turnosPorFecha: { '2026-11-18': [turno] } };

function montar(props = {}, pagina = {}) {
    return montarPagina(Index, { props: { ...base, ...props }, pagina, rol: 'profesional' });
}

function aceptarDialogo(pagina) {
    return pagina.find('[role=dialog]').findAll('button')[1].trigger('click');
}

describe('Agenda de la profesional', () => {
    it('muestra los turnos con precio', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Ana Pérez');
        expect(pagina.text()).toMatch(/8\.000/);
        expect(pagina.text()).toContain('16/11 al 22/11');
    });

    it('muestra combo, adicionales, domicilio y motivo de cancelación', () => {
        const pagina = montar({
            turnosPorFecha: {
                '2026-11-18': [
                    {
                        ...turno,
                        esCombo: true,
                        adicionales: ['Diseño', 'Strass'],
                        a_domicilio: true,
                        direccion: 'Calle 1',
                        estado: 'cancelado',
                        motivo_cancelacion: 'Viaje',
                    },
                ],
            },
        });

        expect(pagina.text()).toContain('(combo)');
        expect(pagina.text()).toContain('Adicionales: Diseño, Strass');
        expect(pagina.text()).toContain('A domicilio: Calle 1');
        expect(pagina.text()).toContain('Motivo: Viaje');
    });

    it('muestra el estado vacío y los avisos', () => {
        const pagina = montar({ turnosPorFecha: {} }, { flash: { error: 'No se pudo' } });

        expect(pagina.text()).toContain('No tenés turnos en esta semana.');
        expect(pagina.text()).toContain('No se pudo');
    });

    it('confirma, atiende y cancela usando las rutas de la profesional', async () => {
        const pagina = montar();

        await botonCon(pagina, 'Confirmar').trigger('click');
        await aceptarDialogo(pagina);
        expect(router.put).toHaveBeenCalledWith('/profesional/turnos/8/confirmar', {}, { preserveScroll: true });

        await botonCon(pagina, 'Cancelar').trigger('click');
        await pagina.find('textarea').setValue('Imprevisto');
        await aceptarDialogo(pagina);
        expect(router.put).toHaveBeenLastCalledWith(
            '/profesional/turnos/8/cancelar',
            { motivo_cancelacion: 'Imprevisto' },
            { preserveScroll: true },
        );

        await botonCon(pagina, 'Cancelar').trigger('click');
        await aceptarDialogo(pagina);
        expect(router.put).toHaveBeenLastCalledWith(
            '/profesional/turnos/8/cancelar',
            { motivo_cancelacion: null },
            { preserveScroll: true },
        );

        const atendible = montar({
            turnosPorFecha: { '2026-11-18': [{ ...turno, puedeConfirmar: false, puedeAtender: true }] },
        });

        await botonCon(atendible, 'Atender').trigger('click');
        await aceptarDialogo(atendible);
        expect(router.put).toHaveBeenLastCalledWith('/profesional/turnos/8/atender', {}, { preserveScroll: true });
    });

    it('enlaza a reprogramar y navega entre semanas', async () => {
        const pagina = montar();

        expect(pagina.find('a[href="/profesional/turnos/8/reprogramar"]').exists()).toBe(true);

        await pagina.find('[aria-label="Semana siguiente"]').trigger('click');
        expect(router.get).toHaveBeenCalledWith('/mi-agenda', { desde: '2026-11-23' });

        await pagina.find('[aria-label="Semana anterior"]').trigger('click');
        expect(router.get).toHaveBeenLastCalledWith('/mi-agenda', { desde: '2026-11-09' });
    });
});
