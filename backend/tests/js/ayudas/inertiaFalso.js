import { createPinia, setActivePinia } from 'pinia';
import { vi } from 'vitest';
import { h, reactive } from 'vue';

/**
 * Doble de @inertiajs/vue3 y del layout para probar las páginas sin servidor.
 * El mock de '@inertiajs/vue3' se registra una sola vez para toda la suite en
 * tests/js/ayudas/setup.js (vi.mock se hoistea y no puede vivir acá). Para
 * montar una página con este doble, lo más simple es montarPagina().
 */
export const page = reactive({
    url: '/',
    props: {},
});

export const router = {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
    visit: vi.fn(),
};

// Formularios creados con useForm en la prueba en curso, en orden de creación.
export const formularios = [];

function useForm(datos) {
    const valoresIniciales = { ...datos };
    const form = reactive({
        ...datos,
        errors: {},
        processing: false,
        hasErrors: false,
        post: vi.fn(),
        put: vi.fn(),
        patch: vi.fn(),
        delete: vi.fn(),
        get: vi.fn(),
        reset: vi.fn((...campos) => {
            (campos.length > 0 ? campos : Object.keys(valoresIniciales)).forEach((campo) => {
                form[campo] = valoresIniciales[campo];
            });
        }),
        clearErrors: vi.fn(() => {
            form.errors = {};
        }),
        setError: vi.fn((campo, mensaje) => {
            form.errors = { ...form.errors, [campo]: mensaje };
        }),
        transform: vi.fn(() => form),
    });

    formularios.push(form);

    return form;
}

const Link = {
    props: { href: { type: String, default: '' }, method: { type: String, default: 'get' } },
    setup(props, { slots, attrs }) {
        return () => h('a', { ...attrs, href: props.href, 'data-method': props.method }, slots.default?.());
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
