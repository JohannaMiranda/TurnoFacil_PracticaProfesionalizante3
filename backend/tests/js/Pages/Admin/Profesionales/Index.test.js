import { describe, expect, it } from 'vitest';
import { botonCon, montarPagina, router } from '../../../ayudas/montarPagina.js';
import Index from '../../../../../resources/js/Pages/Admin/Profesionales/Index.vue';

const profesionales = [
    { id: 1, nombre: 'Doris', apellido: 'Gómez', email: 'doris@example.com', activo: true, especialidades: ['unas', 'pestanas_cejas'] },
    { id: 2, nombre: 'Laura', apellido: 'Paz', email: 'laura@example.com', activo: false, especialidades: ['unas'] },
];

describe('Profesionales (administradora)', () => {
    it('lista al equipo con sus especialidades y marca a las dadas de baja', () => {
        const pagina = montarPagina(Index, { props: { profesionales }, rol: 'administradora' });

        expect(pagina.text()).toContain('Doris Gómez');
        expect(pagina.text()).toContain('Uñas · Pestañas y cejas');
        expect(pagina.text()).toContain('Dada de baja');
        expect(pagina.findAll('button').filter((b) => b.text() === 'Dar de baja')).toHaveLength(1);
        expect(pagina.find('a[href="/admin/profesionales/1/editar"]').exists()).toBe(true);
    });

    it('muestra el estado vacío', () => {
        const pagina = montarPagina(Index, { props: { profesionales: [] }, rol: 'administradora' });

        expect(pagina.text()).toContain('Todavía no hay profesionales cargadas.');
        expect(pagina.find('a[href="/admin/profesionales/nuevo"]').exists()).toBe(true);
    });

    it('da de baja a una profesional tras confirmar', async () => {
        const pagina = montarPagina(Index, { props: { profesionales }, rol: 'administradora' });

        await botonCon(pagina, 'Dar de baja').trigger('click');
        expect(pagina.text()).toContain('¿Dar de baja a Doris Gómez?');

        await pagina.find('[role=dialog]').findAll('button')[1].trigger('click');

        expect(router.delete).toHaveBeenCalledWith('/admin/profesionales/1');
    });

    it('no da de baja si se cierra el diálogo', async () => {
        const pagina = montarPagina(Index, { props: { profesionales }, rol: 'administradora' });

        await botonCon(pagina, 'Dar de baja').trigger('click');
        await pagina.find('[role=dialog]').findAll('button')[0].trigger('click');

        expect(router.delete).not.toHaveBeenCalled();
        expect(pagina.find('[role=dialog]').exists()).toBe(false);
    });
});
