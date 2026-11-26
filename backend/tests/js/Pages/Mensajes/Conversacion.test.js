import { describe, expect, it } from 'vitest';
import { formularios, montarPagina } from '../../ayudas/montarPagina.js';
import Conversacion from '../../../../resources/js/Pages/Mensajes/Conversacion.vue';

const mensajes = [
    { id: 1, texto: 'Hola, ¿tenés turno?', hora: '10:00', propio: true, visto: true },
    { id: 2, texto: 'Sí, mañana', hora: '10:05', propio: false, visto: false },
];

function montar(props = {}, rol = 'clienta') {
    return montarPagina(Conversacion, {
        props: { interlocutora: { id: 5, nombre: 'Doris', apellido: 'Gómez' }, mensajes, puedeEscribir: true, ...props },
        rol,
    });
}

describe('Conversación de mensajes', () => {
    it('muestra los mensajes, quién los escribió y cuáles fueron vistos', () => {
        const pagina = montar();

        expect(pagina.text()).toContain('Doris Gómez');
        expect(pagina.text()).toContain('Hola, ¿tenés turno?');
        expect(pagina.text()).toContain('· Visto');
        expect(pagina.text()).toContain('Sí, mañana');
        expect(pagina.find('a[href="/mensajes"]').exists()).toBe(true);
    });

    it('invita a escribir el primer mensaje si la conversación está vacía', () => {
        expect(montar({ mensajes: [] }).text()).toContain('Todavía no hay mensajes. ¡Escribí el primero!');
    });

    it('no envía un texto vacío y mantiene el botón deshabilitado', async () => {
        const pagina = montar();

        expect(pagina.find('button[type=submit]').attributes('disabled')).toBeDefined();

        await pagina.find('#texto').setValue('   ');
        await pagina.find('form').trigger('submit');

        expect(formularios[0].post).not.toHaveBeenCalled();
    });

    it('envía el mensaje por POST y vacía el texto al enviarse', async () => {
        const pagina = montar();

        await pagina.find('#texto').setValue('Perfecto, gracias');
        await pagina.find('form').trigger('submit');

        const form = formularios[0];

        expect(form.post).toHaveBeenCalledWith('/mensajes/5', expect.objectContaining({ preserveScroll: true }));

        form.post.mock.calls[0][1].onSuccess();
        expect(form.reset).toHaveBeenCalledWith('texto');
    });

    it('también envía con Ctrl + Enter', async () => {
        const pagina = montar({}, 'profesional');

        await pagina.find('#texto').setValue('Listo');
        await pagina.find('#texto').trigger('keydown', { key: 'Enter', ctrlKey: true });

        expect(formularios[0].post).toHaveBeenCalledWith('/mensajes/5', expect.any(Object));
    });

    it('muestra el error del texto', async () => {
        const pagina = montar();

        formularios[0].errors = { texto: 'El mensaje es muy largo' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('El mensaje es muy largo');
    });

    it('si la profesional ya no atiende, no ofrece el formulario', () => {
        const pagina = montar({ puedeEscribir: false });

        expect(pagina.find('form').exists()).toBe(false);
        expect(pagina.text()).toContain('Esta profesional ya no atiende');
    });

    it('al llegar mensajes nuevos baja al final de la lista', async () => {
        const pagina = montar();
        const lista = pagina.find('[aria-live=polite]').element;

        Object.defineProperty(lista, 'scrollHeight', { value: 900, configurable: true });
        await pagina.setProps({ mensajes: [...mensajes, { id: 3, texto: 'Nuevo', hora: '10:10', propio: false, visto: false }] });
        await pagina.vm.$nextTick();
        await pagina.vm.$nextTick();

        expect(lista.scrollTop).toBe(900);
    });
});
