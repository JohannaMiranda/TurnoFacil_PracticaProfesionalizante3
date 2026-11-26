import { beforeEach, describe, expect, it, vi } from 'vitest';

const configuracion = vi.hoisted(() => ({ valor: null }));

vi.mock('@inertiajs/vue3', () => ({
    createInertiaApp: (opciones) => {
        configuracion.valor = opciones;
    },
    usePage: () => ({
        props: { errors: {}, fechaEfectiva: { hoy: '2026-11-18', ahora: '2026-11-18T13:00:00.000Z', simulacion: null } },
    }),
    router: {},
}));
vi.mock('../../resources/css/app.css', () => ({}));

describe('app.js (arranque de Inertia)', () => {
    beforeEach(async () => {
        configuracion.valor = null;
        vi.resetModules();
        await import('../../resources/js/app.js');
    });

    it('registra la aplicación de Inertia con resolve y setup', () => {
        expect(configuracion.valor).not.toBeNull();
        expect(typeof configuracion.valor.resolve).toBe('function');
        expect(typeof configuracion.valor.setup).toBe('function');
    });

    it('resuelve las páginas por nombre dentro de Pages', () => {
        const pagina = configuracion.valor.resolve('Auth/Login');

        expect(pagina.default).toBeDefined();
        expect(configuracion.valor.resolve('NoExiste')).toBeUndefined();
    });

    it('monta la página junto a la barra de fecha simulada con Pinia y el plugin de Inertia', () => {
        const el = document.createElement('div');
        const plugin = { install: vi.fn() };
        const Pagina = { render: () => null };

        configuracion.valor.setup({ el, App: Pagina, props: {}, plugin });

        expect(plugin.install).toHaveBeenCalledTimes(1);
    });
});
