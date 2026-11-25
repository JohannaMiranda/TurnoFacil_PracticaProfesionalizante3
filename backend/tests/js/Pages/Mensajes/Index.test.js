import { describe, expect, it } from 'vitest';
import { montarPagina } from '../../ayudas/montarPagina.js';
import Index from '../../../../resources/js/Pages/Mensajes/Index.vue';

const conversaciones = [
    {
        id: 2,
        nombre: 'doris',
        apellido: 'Gómez',
        activo: true,
        no_leidos: 3,
        ultimo_mensaje: { texto: 'Hola', hora: '10:15', propio: true },
    },
    { id: 3, nombre: 'Laura', apellido: 'Paz', activo: false, no_leidos: 0, ultimo_mensaje: null },
];

describe('Mensajes (listado)', () => {
    it('la clienta ve a sus profesionales con último mensaje, no leídos y bajas', () => {
        const pagina = montarPagina(Index, { props: { conversaciones }, rol: 'clienta' });

        expect(pagina.text()).toContain('Elegí con qué profesional querés hablar.');
        expect(pagina.text()).toContain('doris Gómez');
        expect(pagina.text()).toContain('Vos: Hola');
        expect(pagina.text()).toContain('10:15');
        expect(pagina.find('[aria-label="3 mensajes sin leer"]').exists()).toBe(true);
        expect(pagina.text()).toContain('(ya no atiende)');
        expect(pagina.text()).toContain('Todavía no hay mensajes. ¡Escribile!');
        expect(pagina.find('a[href="/mensajes/2"]').find('[aria-hidden=true]').text()).toBe('D');
    });

    it('la profesional ve a las clientas que le escribieron', () => {
        const pagina = montarPagina(Index, {
            props: { conversaciones: [{ ...conversaciones[0], ultimo_mensaje: { texto: 'Hola', hora: '10:15', propio: false } }] },
            rol: 'profesional',
        });

        expect(pagina.text()).toContain('Elegí a qué clienta querés responder.');
        expect(pagina.text()).not.toContain('Vos:');
    });

    it('muestra un estado vacío distinto para cada rol', () => {
        expect(montarPagina(Index, { props: { conversaciones: [] }, rol: 'clienta' }).text()).toContain(
            'Todavía no hay profesionales disponibles para chatear.',
        );
        expect(montarPagina(Index, { props: { conversaciones: [] }, rol: 'profesional' }).text()).toContain(
            'Todavía no te escribió ninguna clienta.',
        );
    });
});
