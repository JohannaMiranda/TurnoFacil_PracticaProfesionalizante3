import { describe, expect, it } from 'vitest';
import { formularios, montarPagina } from '../../ayudas/montarPagina.js';
import Index from '../../../../resources/js/Pages/Chat/Index.vue';

const mensajes = [
    { id: 1, texto: 'Precio del combo?', fecha: '18/11', hora: '10:00', autor: { nombre: 'Doris', apellido: 'Gómez', rol: 'profesional' } },
    { id: 2, texto: 'Veinte mil', fecha: '18/11', hora: '10:02', autor: { nombre: 'Cynthia', apellido: 'Ruiz', rol: 'administradora' } },
];

describe('Chat interno', () => {
    it('lo ve la administradora con autor, rol y horario de cada mensaje', () => {
        const pagina = montarPagina(Index, { props: { mensajes }, rol: 'administradora' });

        expect(pagina.text()).toContain('Chat interno');
        expect(pagina.text()).toContain('Doris Gómez');
        expect(pagina.text()).toContain('(profesional)');
        expect(pagina.text()).toContain('18/11 10:02 hs');
        expect(pagina.text()).toContain('Veinte mil');
    });

    it('lo ve la profesional con el estado vacío', () => {
        const pagina = montarPagina(Index, { props: { mensajes: [] }, rol: 'profesional' });

        expect(pagina.text()).toContain('Todavía no hay mensajes.');
        expect(pagina.find('ul').exists()).toBe(false);
    });

    it('envía el mensaje por POST y vacía el texto al enviarse', async () => {
        const pagina = montarPagina(Index, { props: { mensajes }, rol: 'profesional' });

        await pagina.find('textarea').setValue('Gracias');
        await pagina.find('form').trigger('submit');

        const form = formularios[0];

        expect(form.post).toHaveBeenCalledWith('/chat', expect.any(Object));
        expect(form.texto).toBe('Gracias');

        form.post.mock.calls[0][1].onSuccess();
        expect(form.reset).toHaveBeenCalledWith('texto');
    });

    it('muestra el error de validación', async () => {
        const pagina = montarPagina(Index, { props: { mensajes }, rol: 'administradora' });

        formularios[0].errors = { texto: 'Escribí algo' };
        await pagina.vm.$nextTick();

        expect(pagina.text()).toContain('Escribí algo');
    });
});
