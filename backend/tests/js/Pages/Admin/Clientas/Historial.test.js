import { describe, expect, it } from 'vitest';
import { montarPagina } from '../../../ayudas/montarPagina.js';
import Historial from '../../../../../resources/js/Pages/Admin/Clientas/Historial.vue';

const clienta = { nombre: 'Ana', apellido: 'Pérez', email: 'ana@example.com' };

describe('Historial de una clienta (administradora)', () => {
    it('muestra los turnos con servicio, fecha, hora y estado', () => {
        const pagina = montarPagina(Historial, {
            props: {
                clienta,
                turnos: [
                    { id: 1, servicio: 'Esmaltado', fecha: '2026-11-18', hora_inicio: '10:00', estado: 'atendido' },
                    { id: 2, servicio: 'Lifting', fecha: '2026-11-20', hora_inicio: '15:30', estado: 'cancelado' },
                ],
            },
            rol: 'administradora',
        });

        expect(pagina.text()).toContain('Historial de Ana Pérez');
        expect(pagina.text()).toContain('ana@example.com');
        expect(pagina.text()).toContain('Esmaltado');
        expect(pagina.text()).toContain('10:00 hs');
        expect(pagina.text()).toContain('Atendido');
        expect(pagina.text()).toContain('Cancelado');
        expect(pagina.find('a[href="/admin/clientas"]').exists()).toBe(true);
    });

    it('muestra el estado vacío', () => {
        const pagina = montarPagina(Historial, { props: { clienta, turnos: [] }, rol: 'administradora' });

        expect(pagina.text()).toContain('Esta clienta todavía no tiene turnos registrados.');
    });
});
