import { describe, expect, it } from 'vitest';
import { montarPagina, router } from '../../../ayudas/montarPagina.js';
import Index from '../../../../../resources/js/Pages/Admin/Resumen/Index.vue';

const base = {
    desde: '2026-11-01',
    hasta: '2026-11-30',
    turnosPorEstado: { pendiente: 2, confirmado: 3, atendido: 5, cancelado: 1 },
    serviciosMasSolicitados: [
        { clave: 's1', servicio: 'Esmaltado', esCombo: false, cantidad: 4 },
        { clave: 'c1', servicio: 'Combo novia', esCombo: true, cantidad: 2 },
    ],
    ingresoEstimado: '35000.00',
    resumenPorProfesional: [
        { profesional_id: 1, profesional: 'Doris Gómez', cantidad: 1, ingresoEstimado: '10000.00' },
        { profesional_id: 2, profesional: 'Laura Paz', cantidad: 3, ingresoEstimado: '25000.00' },
    ],
};

function montar(props = {}) {
    return montarPagina(Index, { props: { ...base, ...props }, rol: 'administradora' });
}

describe('Resumen de actividad', () => {
    it('muestra turnos por estado, ingreso, servicios y profesionales', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Atendido');
        expect(pagina.text()).toMatch(/35\.000/);
        expect(pagina.text()).toContain('Esmaltado');
        expect(pagina.text()).toContain('· combo');
        expect(pagina.text()).toContain('1 turno');
        expect(pagina.text()).toContain('3 turnos');
    });

    it('proporciona las barras respecto del servicio más pedido', () => {
        const barras = montar().findAll('[aria-hidden=true] > div');

        expect(barras[0].attributes('style')).toContain('width: 100%');
        expect(barras[1].attributes('style')).toContain('width: 50%');
    });

    it('muestra mensajes cuando no hay datos', () => {
        const pagina = montar({ serviciosMasSolicitados: [], resumenPorProfesional: [] });

        expect(pagina.text()).toContain('No hay turnos registrados en este rango.');
        expect(pagina.text()).toContain('No hay profesionales activas.');
    });

    it('vuelve a consultar al cambiar el rango de fechas', async () => {
        const pagina = montar();

        // jsdom no resuelve form.desde por nombre: se simula lo que hace el navegador.
        const formulario = pagina.find('form').element;
        Object.defineProperty(formulario, 'desde', { value: { value: '2026-11-05' } });
        Object.defineProperty(formulario, 'hasta', { value: { value: '2026-11-30' } });

        await pagina.find('#desde').trigger('change');

        expect(router.get).toHaveBeenCalledWith('/admin/resumen', { desde: '2026-11-05', hasta: '2026-11-30' });
    });
});
