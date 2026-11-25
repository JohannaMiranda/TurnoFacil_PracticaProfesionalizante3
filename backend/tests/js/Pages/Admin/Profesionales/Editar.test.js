import { describe, expect, it } from 'vitest';
import { formularios, montarPagina } from '../../../ayudas/montarPagina.js';
import Editar from '../../../../../resources/js/Pages/Admin/Profesionales/Editar.vue';

const servicios = [
    { id: 1, nombre: 'Esmaltado', categoria: 'unas' },
    { id: 2, nombre: 'Lifting', categoria: 'pestanas_cejas' },
];

const profesional = {
    id: 7,
    nombre: 'Doris',
    apellido: 'Gómez',
    email: 'doris@example.com',
    telefono: null,
    especialidades: ['unas'],
    servicios_ofrecidos: [1],
};

function montar() {
    return montarPagina(Editar, { props: { profesional, servicios }, rol: 'administradora' });
}

describe('Edición de profesional', () => {
    it('carga los datos actuales y solo ofrece servicios de sus especialidades', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Doris Gómez');
        expect(pagina.find('#email').element.value).toBe('doris@example.com');
        expect(pagina.find('#telefono').element.value).toBe('');
        expect(pagina.text()).toContain('Esmaltado');
        expect(pagina.text()).not.toContain('Servicios que ofrece · Pestañas y cejas');
    });

    it('guarda los cambios por PUT', async () => {
        const pagina = montar();

        await pagina.find('#nombre').setValue('Dora');
        await pagina.find('form').trigger('submit');

        expect(formularios[0].put).toHaveBeenCalledWith('/admin/profesionales/7');
        expect(formularios[0].nombre).toBe('Dora');
    });

    it('descarta los servicios de una especialidad que se desmarca', async () => {
        const pagina = montar();

        await pagina.findAll('input[type=checkbox]')[0].setValue(false);

        expect(formularios[0].servicios).toEqual([]);
    });

    it('muestra los errores del servidor', async () => {
        const pagina = montar();

        formularios[0].errors = { email: 'Email en uso', especialidades: 'Elegí una' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Email en uso');
        expect(pagina.text()).toContain('Elegí una');
    });
});
