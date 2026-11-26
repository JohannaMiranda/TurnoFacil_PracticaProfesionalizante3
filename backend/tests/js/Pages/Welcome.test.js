import { afterEach, describe, expect, it, vi } from 'vitest';
import { montarPagina } from '../ayudas/montarPagina.js';
import Welcome from '../../../resources/js/Pages/Welcome.vue';

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('Pantalla de bienvenida', () => {
    it('presenta el negocio con enlaces para ingresar y registrarse', () => {
        const pagina = montarPagina(Welcome);

        expect(pagina.text()).toContain('Reservá tu turno de belleza en minutos');
        expect(pagina.text()).toContain('TurnoFácil');
        expect(pagina.find('a[href="/login"]').exists()).toBe(true);
        expect(pagina.find('a[href="/registro"]').exists()).toBe(true);
        expect(pagina.findAll('h3').map((h) => h.text())).toEqual(
            expect.arrayContaining(['Uñas', 'Pestañas y cejas', 'Creá tu cuenta', 'Recibí tu turno']),
        );
    });

    it('usa el nombre de la aplicación recibido', () => {
        const pagina = montarPagina(Welcome, { props: { appName: 'Mi Salón' } });

        expect(pagina.text()).toContain('Mi Salón · Gestión de turnos');
    });

    it('anima las secciones al entrar en pantalla cuando hay IntersectionObserver', async () => {
        let alVer;
        const observar = vi.fn();
        const dejarDeObservar = vi.fn();
        const desconectar = vi.fn();

        vi.stubGlobal(
            'IntersectionObserver',
            class {
                constructor(callback) {
                    alVer = callback;
                }
                observe = observar;
                unobserve = dejarDeObservar;
                disconnect = desconectar;
            },
        );

        const pagina = montarPagina(Welcome);
        const secciones = pagina.findAll('.aparecer');

        await pagina.vm.$nextTick();

        expect(observar).toHaveBeenCalledTimes(secciones.length);
        expect(pagina.classes()).toContain('animar');

        alVer([
            { isIntersecting: true, target: secciones[0].element },
            { isIntersecting: false, target: secciones[1].element },
        ]);

        expect(secciones[0].classes()).toContain('visible');
        expect(secciones[1].classes()).not.toContain('visible');
        expect(dejarDeObservar).toHaveBeenCalledTimes(1);

        pagina.unmount();
        expect(desconectar).toHaveBeenCalled();
    });

    it('pausa la decoración con la pestaña oculta', async () => {
        const pagina = montarPagina(Welcome);

        Object.defineProperty(document, 'visibilityState', { value: 'hidden', configurable: true });
        document.dispatchEvent(new Event('visibilitychange'));
        await pagina.vm.$nextTick();

        expect(pagina.find('.decoracion-estacion').classes()).toContain('pausada');

        Object.defineProperty(document, 'visibilityState', { value: 'visible', configurable: true });
        pagina.unmount();
    });
});
