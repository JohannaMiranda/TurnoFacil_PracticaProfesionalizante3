import { describe, expect, it } from 'vitest';
import { montarPagina } from '../ayudas/montarPagina.js';
import AuthenticatedLayout from '../../../resources/js/Layouts/AuthenticatedLayout.vue';

function montar(rol, pagina = {}, url = '/') {
    const montada = montarPagina(AuthenticatedLayout, { rol, pagina, slots: { default: '<p id="contenido">Contenido</p>' } });

    return { montada, url };
}

function enlacesDelMenu(pagina) {
    return pagina.find('nav[aria-label=Principal]').findAll('a').map((a) => a.attributes('href'));
}

describe('AuthenticatedLayout', () => {
    it('muestra el menú de la clienta y el botón de WhatsApp', () => {
        const { montada } = montar('clienta');

        expect(enlacesDelMenu(montada)).toEqual(['/servicios', '/mis-turnos', '/mensajes']);
        expect(montada.find('#contenido').exists()).toBe(true);
        expect(montada.find('a[href*="wa.me"]').exists()).toBe(true);
    });

    it('muestra el menú de la administradora sin WhatsApp', () => {
        const { montada } = montar('administradora');

        expect(enlacesDelMenu(montada)).toEqual([
            '/admin/profesionales',
            '/admin/servicios',
            '/combos',
            '/admin/agenda',
            '/disponibilidad',
            '/admin/clientas',
            '/admin/resumen',
            '/chat',
        ]);
        expect(montada.find('a[href*="wa.me"]').exists()).toBe(false);
    });

    it('muestra el menú de la profesional', () => {
        const { montada } = montar('profesional');

        expect(enlacesDelMenu(montada)).toEqual(['/mi-agenda', '/mi-perfil', '/combos', '/mensajes', '/chat']);
    });

    it('muestra el nombre y el rol de la usuaria y el cierre de sesión por POST', () => {
        const { montada } = montar('administradora');

        expect(montada.text()).toContain('Cynthia Ruiz');
        expect(montada.find('a[href="/logout"]').attributes('data-method')).toBe('post');
    });

    it('resalta la sección actual ignorando el query string', async () => {
        const { montada } = montar('clienta');
        const { page } = await import('../ayudas/inertiaFalso.js');

        page.url = '/servicios?categoria=unas';
        await montada.vm.$forceUpdate();

        expect(montada.find('a[href="/servicios"]').attributes('aria-current')).toBe('page');
        expect(montada.find('a[href="/mis-turnos"]').attributes('aria-current')).toBeUndefined();
    });

    it('muestra los mensajes sin leer en el enlace correspondiente', () => {
        const { montada } = montar('profesional', { mensajes: { noLeidos: 4 }, chat: { noLeidos: 0 } });

        expect(montada.find('a[href="/mensajes"]').text()).toContain('4');
        expect(montada.find('a[href="/chat"]').text()).not.toMatch(/\d/);
    });

    it('abre y cierra el menú móvil', async () => {
        const { montada } = montar('clienta');

        expect(montada.find('#menu-movil').exists()).toBe(false);

        await montada.find('button[aria-label=Menú]').trigger('click');
        expect(montada.find('#menu-movil').exists()).toBe(true);
        expect(montada.find('#menu-movil').text()).toContain('Ana Pérez');

        await montada.find('button[aria-label=Menú]').trigger('click');
        expect(montada.find('#menu-movil').exists()).toBe(false);
    });
    it('no muestra enlaces si el rol no tiene menú', () => {
        const { montada } = montar('clienta', { auth: { user: { nombre: 'Eva', apellido: 'Sosa', rol: 'invitada' } } });

        expect(enlacesDelMenu(montada)).toEqual([]);
    });

    it('en el menú móvil resalta la sección actual y muestra los no leídos', async () => {
        const { montada } = montar('profesional', { mensajes: { noLeidos: 2 }, chat: { noLeidos: 0 } });
        const { page } = await import('../ayudas/inertiaFalso.js');

        page.url = '/mensajes/5';
        await montada.find('button[aria-label=Menú]').trigger('click');

        const menu = montada.find('#menu-movil');
        expect(menu.find('a[href="/mensajes"]').attributes('aria-current')).toBe('page');
        expect(menu.find('a[href="/mensajes"]').text()).toContain('2');
        expect(menu.find('a[href="/mi-agenda"]').attributes('aria-current')).toBeUndefined();
    });
});
