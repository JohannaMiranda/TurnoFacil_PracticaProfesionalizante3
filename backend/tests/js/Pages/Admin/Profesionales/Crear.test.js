import { describe, expect, it } from 'vitest';
import { botonCon, formularios, montarPagina } from '../../../ayudas/montarPagina.js';
import Crear from '../../../../../resources/js/Pages/Admin/Profesionales/Crear.vue';

const servicios = [
    { id: 1, nombre: 'Esmaltado', categoria: 'unas' },
    { id: 2, nombre: 'Lifting', categoria: 'pestanas_cejas' },
];

function montar() {
    return montarPagina(Crear, { props: { servicios }, rol: 'administradora' });
}

async function completarDatos(pagina, telefono = '3644123456') {
    await pagina.find('#nombre').setValue('Laura');
    await pagina.find('#apellido').setValue('Paz');
    await pagina.find('#email').setValue('laura@example.com');
    await pagina.find('#telefono').setValue(telefono);
    await pagina.find('#password').setValue('secreto123');
}

describe('Alta de profesional', () => {
    it('empieza en el paso 1 y no avanza con los datos vacíos', async () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Paso 1 de 3');

        await botonCon(pagina, 'Continuar').trigger('click');

        expect(pagina.text()).toContain('Paso 1 de 3');
        expect(pagina.text()).toContain('Ingresá el nombre.');
        expect(pagina.text()).toContain('Ingresá la contraseña inicial.');
    });

    it('rechaza un celular con caracteres inválidos', async () => {
        const pagina = montar();

        await completarDatos(pagina, 'abc');
        await botonCon(pagina, 'Continuar').trigger('click');

        expect(pagina.text()).toContain('El celular solo puede tener números');
        expect(pagina.text()).toContain('Paso 1 de 3');
    });

    it('recorre los tres pasos y envía el alta por POST', async () => {
        const pagina = montar();

        await completarDatos(pagina);
        await botonCon(pagina, 'Continuar').trigger('click');
        expect(pagina.text()).toContain('Paso 2 de 3');

        await botonCon(pagina, 'Continuar').trigger('click');
        expect(pagina.text()).toContain('Elegí al menos una especialidad.');

        await pagina.findAll('input[type=checkbox]')[0].setValue(true);
        await botonCon(pagina, 'Continuar').trigger('click');
        expect(pagina.text()).toContain('Paso 3 de 3');
        expect(pagina.text()).toContain('Esmaltado');
        expect(pagina.text()).not.toContain('Lifting');

        await pagina.find('input[type=checkbox]').setValue(true);
        await pagina.find('form').trigger('submit');

        expect(formularios[0].post).toHaveBeenCalledWith('/admin/profesionales');
        expect(formularios[0].servicios).toEqual([1]);
    });

    it('permite volver a un paso anterior', async () => {
        const pagina = montar();

        await completarDatos(pagina);
        await botonCon(pagina, 'Continuar').trigger('click');
        await botonCon(pagina, 'Volver').trigger('click');

        expect(pagina.text()).toContain('Paso 1 de 3');
    });

    it('avisa cuando el rubro elegido no tiene servicios y vuelve al paso del error', async () => {
        const pagina = montarPagina(Crear, { props: { servicios: [] }, rol: 'administradora' });

        await completarDatos(pagina);
        await botonCon(pagina, 'Continuar').trigger('click');
        await pagina.findAll('input[type=checkbox]')[0].setValue(true);
        await botonCon(pagina, 'Continuar').trigger('click');

        expect(pagina.text()).toContain('Todavía no hay servicios cargados en este rubro.');

        formularios[0].errors = { email: 'El email ya existe' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Paso 1 de 3');
        expect(pagina.text()).toContain('El email ya existe');
    });
});
