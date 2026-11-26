import { describe, expect, it } from 'vitest';
import { montarPagina } from '../../ayudas/montarPagina.js';
import Catalogo from '../../../../resources/js/Pages/Servicios/Catalogo.vue';

const servicios = [
    { id: 1, nombre: 'Esmaltado', categoria: 'unas', duracion_min: 60, duracion_max: 90, precio: '8000.00' },
    { id: 2, nombre: 'Lifting', categoria: 'pestanas_cejas', duracion_min: 45, duracion_max: 60, precio: '12000.00' },
    { id: 3, nombre: 'Semipermanente', categoria: 'unas', duracion_min: 60, duracion_max: 80, precio: '9000.00' },
];

const combos = [{ id: 7, nombre: 'Combo novia', duracion_minutos: 120, precio: '24000.00', categorias: ['unas', 'pestanas_cejas'] }];

function montar(props) {
    return montarPagina(Catalogo, { props: { servicios, combos, ...props }, rol: 'clienta' });
}

describe('Catálogo de servicios (clienta)', () => {
    it('sin categoría ofrece las dos categorías con su cantidad de servicios', () => {
        const pagina = montar({ categoria: null });

        expect(pagina.text()).toContain('¿Qué servicio querés reservar?');
        expect(pagina.find('a[href="/servicios?categoria=unas"]').text()).toContain('2 servicios');
        expect(pagina.find('a[href="/servicios?categoria=pestanas_cejas"]').text()).toContain('1 servicios');
    });

    it('con una categoría lista sus servicios con enlace a reservar usando la fecha efectiva', () => {
        const pagina = montar({ categoria: 'unas' });

        expect(pagina.text()).toContain('Esmaltado');
        expect(pagina.text()).toContain('60 a 90 min');
        expect(pagina.text()).not.toContain('Lifting');
        expect(pagina.find('a[href="/reservar/1/horarios?fecha=2026-11-18"]').exists()).toBe(true);
        expect(pagina.find('a[href="/servicios"]').text()).toBe('Cambiar categoría');
    });

    it('muestra los combos de la categoría elegida', () => {
        const pagina = montar({ categoria: 'pestanas_cejas' });

        expect(pagina.text()).toContain('Combos');
        expect(pagina.text()).toContain('Combo novia');
        expect(pagina.find('a[href="/reservar/combo/7/horarios?fecha=2026-11-18"]').exists()).toBe(true);
    });

    it('avisa cuando la categoría no tiene servicios y no muestra combos', () => {
        const pagina = montar({ categoria: 'unas', servicios: [], combos: [] });

        expect(pagina.text()).toContain('Todavía no hay servicios disponibles para reservar en esta categoría.');
        expect(pagina.text()).not.toContain('Combos');
    });
});
