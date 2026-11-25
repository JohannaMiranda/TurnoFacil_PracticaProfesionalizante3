import { describe, expect, it } from 'vitest';
import { formularios, montarPagina } from '../../ayudas/montarPagina.js';
import Login from '../../../../resources/js/Pages/Auth/Login.vue';
import Registro from '../../../../resources/js/Pages/Auth/Registro.vue';

describe('Inicio de sesión', () => {
    it('muestra el formulario con el enlace para crear cuenta', () => {
        const pagina = montarPagina(Login);

        expect(pagina.find('h1').text()).toBe('Iniciar sesión');
        expect(pagina.find('#email').exists()).toBe(true);
        expect(pagina.find('#password').attributes('type')).toBe('password');
        expect(pagina.find('a[href="/registro"]').exists()).toBe(true);
        expect(pagina.find('a[href="/"]').text()).toBe('TurnoFácil');
    });

    it('envía las credenciales por POST y vacía la contraseña al terminar', async () => {
        const pagina = montarPagina(Login);

        await pagina.find('#email').setValue('ana@example.com');
        await pagina.find('#password').setValue('secreto123');
        await pagina.find('form').trigger('submit');

        const form = formularios[0];

        expect(form.post).toHaveBeenCalledWith('/login', expect.any(Object));
        expect(form.email).toBe('ana@example.com');

        form.post.mock.calls[0][1].onFinish();
        expect(form.reset).toHaveBeenCalledWith('password');
    });

    it('muestra los errores de validación y deshabilita el botón mientras envía', async () => {
        const pagina = montarPagina(Login);

        formularios[0].errors = { email: 'Credenciales incorrectas', password: 'Demasiados intentos' };
        formularios[0].processing = true;
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Credenciales incorrectas');
        expect(pagina.text()).toContain('Demasiados intentos');
        expect(pagina.find('#email').attributes('aria-invalid')).toBe('true');
        expect(pagina.find('button[type=submit]').attributes('disabled')).toBeDefined();
    });
});

describe('Registro', () => {
    it('muestra los campos y el enlace para iniciar sesión', () => {
        const pagina = montarPagina(Registro);

        expect(pagina.find('h1').text()).toBe('Crear cuenta');

        ['nombre', 'apellido', 'email', 'telefono', 'password'].forEach((id) => {
            expect(pagina.find(`#${id}`).exists()).toBe(true);
        });

        expect(pagina.find('a[href="/login"]').exists()).toBe(true);
    });

    it('envía el alta por POST y vacía la contraseña al terminar', async () => {
        const pagina = montarPagina(Registro);

        await pagina.find('#nombre').setValue('Ana');
        await pagina.find('#apellido').setValue('Pérez');
        await pagina.find('#email').setValue('ana@example.com');
        await pagina.find('#password').setValue('secreto123');
        await pagina.find('form').trigger('submit');

        const form = formularios[0];

        expect(form.post).toHaveBeenCalledWith('/registro', expect.any(Object));
        expect(form.nombre).toBe('Ana');

        form.post.mock.calls[0][1].onFinish();
        expect(form.reset).toHaveBeenCalledWith('password');
    });

    it('muestra el error de cada campo', async () => {
        const pagina = montarPagina(Registro);

        formularios[0].errors = {
            nombre: 'Falta el nombre',
            apellido: 'Falta el apellido',
            email: 'Email en uso',
            telefono: 'Teléfono inválido',
            password: 'Contraseña corta',
        };
        await pagina.vm.$nextTick();

        ['Falta el nombre', 'Falta el apellido', 'Email en uso', 'Teléfono inválido', 'Contraseña corta'].forEach((texto) => {
            expect(pagina.text()).toContain(texto);
        });
    });
});
