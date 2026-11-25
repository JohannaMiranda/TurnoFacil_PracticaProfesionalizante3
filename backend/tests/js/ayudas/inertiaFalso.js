import { createPinia, setActivePinia } from 'pinia';
import { vi } from 'vitest';
import { h, reactive } from 'vue';

/**
 * Doble de @inertiajs/vue3 y del layout para probar las páginas sin servidor.
 * Cada archivo de prueba lo conecta con vi.mock (que se hoistea y no puede
 * vivir acá):
 *
 *   vi.mock('@inertiajs/vue3', async () => (await import('../../ayudas/inertiaFalso.js')).inertiaFalso);
 *   vi.mock('../../../../resources/js/Layouts/AuthenticatedLayout.vue',
 *       async () => ({ default: (await import('../../ayudas/inertiaFalso.js')).layoutFalso }));
 */
export const page = reactive({
    url: '/',
    props: {},
});

export const router = {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    delete: vi.fn(),
};

// Formularios creados con useForm en la prueba en curso, en orden de creación.
export const formularios = [];

function useForm(datos) {
    const form = reactive({
        ...datos,
        errors: {},
        processing: false,
        post: vi.fn(),
        put: vi.fn(),
        reset: vi.fn(),
    });

    formularios.push(form);

    return form;
}

const Link = {
    props: { href: { type: String, default: '' } },
    setup(props, { slots }) {
        return () => h('a', { href: props.href }, slots.default?.());
    },
};

export const inertiaFalso = {
    Link,
    router,
    useForm,
    usePage: () => page,
    usePoll: vi.fn(),
};

export const layoutFalso = {
    name: 'AuthenticatedLayout',
    setup(_, { slots }) {
        return () => h('div', slots.default?.());
    },
};

/**
 * Deja la página, el router y los formularios como al empezar una prueba, y
 * activa un Pinia nuevo (lo usan el store de avisos y el de la fecha).
 */
export function reiniciar(props = {}) {
    vi.clearAllMocks();
    formularios.length = 0;

    page.url = '/';
    page.props = {
        flash: {},
        errors: {},
        auth: { user: { rol: 'clienta' } },
        fechaEfectiva: { hoy: '2026-11-18', ahora: '2026-11-18T13:00:00.000Z', simulacion: null },
        negocio: { whatsapp: '543644683988' },
        ...props,
    };

    const pinia = createPinia();
    setActivePinia(pinia);

    return pinia;
}
