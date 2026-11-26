import { describe, expect, it, vi } from 'vitest';
import { formularios, montarPagina, router } from '../ayudas/montarPagina.js';
import AgendaAdmin from '../../../resources/js/Pages/Admin/Agenda/Index.vue';
import CrearProfesional from '../../../resources/js/Pages/Admin/Profesionales/Crear.vue';
import Registro from '../../../resources/js/Pages/Auth/Registro.vue';
import Disponibilidad from '../../../resources/js/Pages/Disponibilidad/Index.vue';
import Conversacion from '../../../resources/js/Pages/Mensajes/Conversacion.vue';
import Horarios from '../../../resources/js/Pages/Reserva/Horarios.vue';
import HorariosCombo from '../../../resources/js/Pages/Reserva/HorariosCombo.vue';

// Casos límite de las páginas: sin profesional elegida, errores del servidor
// en campos poco usados y valores fuera de lo esperado.
describe('Páginas: casos límite', () => {
    describe('Agenda de la administradora', () => {
        it('al cambiar de semana sin profesional elegida no manda el filtro', async () => {
            const pagina = montarPagina(AgendaAdmin, {
                props: { desde: '2026-11-16', hasta: '2026-11-22', profesionalId: null, profesionales: [], turnosPorFecha: {} },
                rol: 'administradora',
            });

            await pagina.find('button[aria-label="Semana siguiente"]').trigger('click');

            expect(router.get).toHaveBeenCalledWith('/admin/agenda', { desde: '2026-11-23', profesional_id: undefined });
        });
    });

    describe('Alta de profesional', () => {
        it('al cambiar las especialidades conserva los servicios que siguen permitidos', async () => {
            const pagina = montarPagina(CrearProfesional, {
                props: {
                    servicios: [
                        { id: 1, nombre: 'Esmaltado', categoria: 'unas' },
                        { id: 2, nombre: 'Lifting', categoria: 'pestanas_cejas' },
                    ],
                },
                rol: 'administradora',
            });
            const form = formularios[0];

            form.especialidades = ['unas', 'pestanas_cejas'];
            await pagina.vm.$nextTick();
            form.servicios = [1, 2];
            form.especialidades = ['unas'];
            await pagina.vm.$nextTick();

            expect(form.servicios).toEqual([1]);
        });
    });

    describe('Registro', () => {
        it('guarda el teléfono opcional en el formulario', async () => {
            const pagina = montarPagina(Registro);

            await pagina.find('#telefono').setValue('3644123456');

            expect(formularios[0].telefono).toBe('3644123456');
        });
    });

    describe('Disponibilidad', () => {
        const profesionales = [
            { id: 1, nombre: 'Doris', apellido: 'Gómez', especialidades: ['unas'] },
            { id: 2, nombre: 'Laura', apellido: 'Paz', especialidades: [] },
            { id: 3, nombre: 'Sofía', apellido: 'Ríos', especialidades: ['pestanas_cejas', 'unas'] },
        ];

        function montar(franjas = []) {
            window.scrollTo = vi.fn();

            return montarPagina(Disponibilidad, { props: { profesionales, franjas }, rol: 'administradora' });
        }

        it('si la profesional no tiene especialidades deja la categoría vacía', async () => {
            const pagina = montar();

            await pagina.find('#profesional_id').setValue(2);

            expect(formularios[0].categoria).toBe('');
        });

        it('conserva la categoría si la nueva profesional también la tiene', async () => {
            const pagina = montar();

            await pagina.find('#profesional_id').setValue(3);

            expect(formularios[0].categoria).toBe('unas');
        });

        it('marca el combo mixto y muestra los errores de profesional y categoría', async () => {
            const pagina = montar();
            const casilla = pagina.findAll('input[type=checkbox]').find((c) => c.element.closest('label').textContent.includes('combo mixto'));

            await casilla.setValue(true);
            formularios[0].errors = { profesional_id: 'Profesional inválida', categoria: 'Categoría inválida' };
            await pagina.vm.$nextTick();

            expect(formularios[0].permite_combo_mixto).toBe(true);
            expect(pagina.text()).toContain('Profesional inválida');
            expect(pagina.text()).toContain('Categoría inválida');
        });

        it('indica las franjas de solo combos y muestra un día desconocido tal cual', () => {
            const pagina = montar([
                {
                    id: 9,
                    profesional_id: 1,
                    categoria: 'unas',
                    dia_semana: 'feriado',
                    hora_inicio: '09:00:00',
                    hora_fin: '12:00:00',
                    permite_combo_mixto: false,
                    solo_combos: true,
                },
            ]);

            expect(pagina.text()).toContain('feriado');
            expect(pagina.text()).toContain('· solo combos');
        });
    });

    describe('Conversación', () => {
        it('no falla si la página se cierra antes de bajar al último mensaje', async () => {
            const pagina = montarPagina(Conversacion, {
                props: { interlocutora: { id: 5, nombre: 'Doris', apellido: 'Gómez' }, mensajes: [], puedeEscribir: true },
            });

            pagina.unmount();
            await Promise.resolve();

            expect(pagina.exists()).toBe(false);
        });
    });

    describe('Reserva de un servicio', () => {
        const props = {
            servicio: { id: 1, nombre: 'Esmaltado', precio: '10000.00', duracion_minutos: 60 },
            fecha: '2026-11-20',
            profesionales: [{ id: 2, nombre: 'Doris', apellido: 'Gómez' }],
            profesionalId: null,
            adicionalesDisponibles: [],
            horarios: [],
            recargoServicioAjeno: 3000,
        };

        it('sin horarios sugiere otra fecha sin filtrar por profesional', () => {
            const pagina = montarPagina(Horarios, { props });

            pagina.findComponent({ name: 'AvisoSinTurnos' }).vm.$emit('otra-fecha', '2026-11-21');

            expect(router.get).toHaveBeenCalledWith('/reservar/1/horarios', { fecha: '2026-11-21', profesional_id: undefined });
        });

        it('"Cualquier profesional" vuelve a buscar sin filtrar', () => {
            const pagina = montarPagina(Horarios, { props: { ...props, profesionalId: 2 } });

            pagina.findComponent({ name: 'AvisoSinTurnos' }).vm.$emit('cualquier-profesional');

            expect(router.get).toHaveBeenCalledWith('/reservar/1/horarios', { fecha: '2026-11-20', profesional_id: undefined });
        });

        it('a domicilio guarda la dirección escrita', async () => {
            const pagina = montarPagina(Horarios, { props: { ...props, horarios: ['09:00'] } });

            formularios[0].a_domicilio = true;
            await pagina.vm.$nextTick();
            await pagina.find('#direccion').setValue('Mitre 450');

            expect(formularios[0].direccion).toBe('Mitre 450');
        });

        it('muestra los errores de profesional y de horario', async () => {
            const pagina = montarPagina(Horarios, { props: { ...props, horarios: ['09:00'] } });

            formularios[0].errors = { profesional_id: 'Profesional no disponible', hora_inicio: 'Horario ocupado' };
            await pagina.vm.$nextTick();

            expect(pagina.text()).toContain('Profesional no disponible');
            expect(pagina.text()).toContain('Horario ocupado');
        });
    });

    describe('Reserva de un combo', () => {
        it('sin horarios sugiere otra fecha sin filtrar por profesional', () => {
            const pagina = montarPagina(HorariosCombo, {
                props: {
                    combo: { id: 7, nombre: 'Combo novia', duracion_minutos: 120, precio: '24000.00' },
                    fecha: '2026-11-19',
                    profesionales: [],
                    profesionalId: null,
                    mixto: false,
                    horarios: [],
                },
            });

            pagina.findComponent({ name: 'AvisoSinTurnos' }).vm.$emit('otra-fecha', '2026-11-20');

            expect(router.get).toHaveBeenCalledWith('/reservar/combo/7/horarios', { fecha: '2026-11-20', profesional_id: undefined });
        });
    });
});
