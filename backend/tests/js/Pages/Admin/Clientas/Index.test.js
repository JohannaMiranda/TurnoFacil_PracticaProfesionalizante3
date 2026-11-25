import { describe, expect, it } from 'vitest';
import { montarPagina } from '../../../ayudas/montarPagina.js';
import Index from '../../../../../resources/js/Pages/Admin/Clientas/Index.vue';

describe('Clientas (administradora)', () => {
    it('lista a las clientas con su inicial y el enlace a su historial', () => {
        const pagina = montarPagina(Index, {
            props: { clientas: [{ id: 4, nombre: 'ana', apellido: 'Pérez', email: 'ana@example.com' }] },
            rol: 'administradora',
        });

        expect(pagina.text()).toContain('ana Pérez');
        expect(pagina.text()).toContain('ana@example.com');
        expect(pagina.find('[aria-hidden=true]').text()).toBe('A');
        expect(pagina.find('a[href="/admin/clientas/4"]').text()).toBe('Ver historial');
    });

    it('muestra el estado vacío', () => {
        const pagina = montarPagina(Index, { props: { clientas: [] }, rol: 'administradora' });

        expect(pagina.text()).toContain('Todavía no hay clientas registradas.');
        expect(pagina.find('ul').exists()).toBe(false);
    });
});
