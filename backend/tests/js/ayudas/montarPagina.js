import { mount } from '@vue/test-utils';
import { formularios, layoutFalso, page, reiniciar, router } from './inertiaFalso.js';

export { formularios, page, router };

/**
 * Usuarias de ejemplo por rol, con la forma que comparte el servidor en
 * page.props.auth.user.
 */
export const usuarios = {
    clienta: { id: 10, nombre: 'Ana', apellido: 'Pérez', rol: 'clienta' },
    profesional: { id: 20, nombre: 'Doris', apellido: 'Gómez', rol: 'profesional' },
    administradora: { id: 30, nombre: 'Cynthia', apellido: 'Ruiz', rol: 'administradora' },
};

/**
 * Monta una página (o un componente) con el doble de Inertia, un Pinia nuevo
 * y el layout autenticado reemplazado por un contenedor simple.
 *
 * @param {object} Componente componente a montar
 * @param {object} opciones
 * @param {object} opciones.props props del componente (lo que manda el controlador)
 * @param {object} opciones.pagina props compartidas de Inertia (flash, errors, negocio, …)
 * @param {string} opciones.rol rol de la usuaria autenticada (clienta por defecto)
 * @param {object} opciones.slots slots del componente
 * @param {object} opciones.stubs stubs adicionales
 */
export function montarPagina(Componente, { props = {}, pagina = {}, rol = 'clienta', slots = {}, stubs = {} } = {}) {
    const pinia = reiniciar({ auth: { user: usuarios[rol] ?? usuarios.clienta }, ...pagina });

    return mount(Componente, {
        props,
        slots,
        global: {
            plugins: [pinia],
            stubs: { AuthenticatedLayout: layoutFalso, ...stubs },
        },
    });
}

/**
 * Busca un botón por su texto (visible, sin espacios de los bordes).
 */
export function botonCon(envoltorio, texto) {
    return envoltorio.findAll('button').find((boton) => boton.text().includes(texto));
}
