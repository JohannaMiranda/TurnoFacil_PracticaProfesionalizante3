import { describe, expect, it } from 'vitest';
import { botonCon, formularios, montarPagina } from '../../../ayudas/montarPagina.js';
import Crear from '../../../../../resources/js/Pages/Admin/Profesionales/Crear.vue';
import Editar from '../../../../../resources/js/Pages/Admin/Profesionales/Editar.vue';

const servicios = [
    { id: 1, nombre: 'Esmaltado', categoria: 'unas' },
    { id: 2, nombre: 'Lifting', categoria: 'pestanas_cejas' },
];

describe('Alta de profesional: casos de borde', () => {
    it('Enter en los pasos 1 y 2 avanza de paso en vez de guardar', async () => {
        const pagina = montarPagina(Crear, { props: { servicios }, rol: 'administradora' });

        await pagina.find('#nombre').setValue('Laura');
        await pagina.find('#apellido').setValue('Paz');
        await pagina.find('#email').setValue('laura@example.com');
        await pagina.find('#telefono').setValue('3644123456');
        await pagina.find('#password').setValue('secreto123');
        await pagina.find('form').trigger('submit');

        expect(pagina.text()).toContain('Paso 2 de 3');

        await pagina.find('form').trigger('submit');
        expect(pagina.text()).toContain('Elegí al menos una especialidad.');
        expect(formularios[0].post).not.toHaveBeenCalled();
    });

    it('un error de especialidades del servidor lleva al paso 2', async () => {
        const pagina = montarPagina(Crear, { props: { servicios }, rol: 'administradora' });

        formularios[0].errors = { especialidades: 'Especialidad inválida' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Paso 2 de 3');
        expect(pagina.text()).toContain('Especialidad inválida');
    });

    it('volver desde el paso 3 regresa al paso 2', async () => {
        const pagina = montarPagina(Crear, { props: { servicios }, rol: 'administradora' });

        formularios[0].especialidades = ['unas'];
        await pagina.find('#nombre').setValue('Laura');
        await pagina.find('#apellido').setValue('Paz');
        await pagina.find('#email').setValue('laura@example.com');
        await pagina.find('#telefono').setValue('3644123456');
        await pagina.find('#password').setValue('secreto123');
        await botonCon(pagina, 'Continuar').trigger('click');
        await botonCon(pagina, 'Continuar').trigger('click');
        await botonCon(pagina, 'Volver').trigger('click');

        expect(pagina.text()).toContain('Paso 2 de 3');
    });
});

describe('Edición de profesional: casos de borde', () => {
    it('permite cambiar teléfono, sumar una especialidad y elegir sus servicios', async () => {
        const profesional = {
            id: 7,
            nombre: 'Doris',
            apellido: 'Gómez',
            email: 'doris@example.com',
            telefono: '3644111111',
            especialidades: ['unas'],
            servicios_ofrecidos: [],
        };
        const pagina = montarPagina(Editar, { props: { profesional, servicios }, rol: 'administradora' });

        await pagina.find('#apellido').setValue('Gomez');
        await pagina.find('#email').setValue('nuevo@example.com');
        await pagina.find('#telefono').setValue('3644222222');
        await pagina.findAll('input[type=checkbox]')[1].setValue(true);

        expect(pagina.text()).toContain('Servicios que ofrece · Pestañas y cejas');

        const casillas = pagina.findAll('input[type=checkbox]');
        await casillas[casillas.length - 1].setValue(true);

        expect(formularios[0]).toMatchObject({
            apellido: 'Gomez',
            email: 'nuevo@example.com',
            telefono: '3644222222',
            especialidades: ['unas', 'pestanas_cejas'],
            servicios: [2],
        });
    });
});
