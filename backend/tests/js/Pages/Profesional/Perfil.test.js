import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { reiniciar } from '../../ayudas/inertiaFalso.js';

vi.mock('@inertiajs/vue3', async () => (await import('../../ayudas/inertiaFalso.js')).inertiaFalso);
vi.mock('../../../../resources/js/Layouts/AuthenticatedLayout.vue', async () => ({
    default: (await import('../../ayudas/inertiaFalso.js')).layoutFalso,
}));

import Perfil from '../../../../resources/js/Pages/Profesional/Perfil.vue';

const perfil = {
    nombre: 'Romina',
    apellido: 'Gómez',
    telefono: '3644 123456',
    email: 'gomez.romy@gmail.com',
    especialidades: ['unas', 'pestanas_cejas'],
    servicios: [
        { id: 1, nombre: 'Esmaltado', categoria: 'unas' },
        { id: 2, nombre: 'Lifting', categoria: 'pestanas_cejas' },
    ],
};

function montar(datos = perfil) {
    reiniciar();

    return mount(Perfil, { props: { perfil: datos } });
}

describe('Perfil de la profesional', () => {
    it('muestra nombre, apellido, celular y correo', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Romina');
        expect(pagina.text()).toContain('Gómez');
        expect(pagina.text()).toContain('3644 123456');
        expect(pagina.text()).toContain('gomez.romy@gmail.com');
    });

    it('muestra lo que realiza con la etiqueta de cada rubro', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Uñas');
        expect(pagina.text()).toContain('Pestañas y cejas');
    });

    it('lista los servicios que ofrece con su rubro', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Servicios que ofrezco');
        expect(pagina.text()).toContain('Esmaltado');
        expect(pagina.text()).toContain('· Pestañas y cejas');
    });

    it('avisa cuando el celular no está cargado y oculta los servicios si no ofrece ninguno', () => {
        const pagina = montar({ ...perfil, telefono: null, servicios: [] });

        expect(pagina.text()).toContain('Sin cargar');
        expect(pagina.text()).not.toContain('Servicios que ofrezco');
    });
});
