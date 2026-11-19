<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import Boton from '../../../Components/Boton.vue';
import InsigniaEstado from '../../../Components/InsigniaEstado.vue';
import ModalConfirmacion from '../../../Components/ModalConfirmacion.vue';
import NavegadorSemana from '../../../Components/NavegadorSemana.vue';
import { useConfirmacion } from '../../../Composables/useConfirmacion';

const props = defineProps({
    desde: String,
    hasta: String,
    profesionalId: [Number, String, null],
    profesionales: Array,
    turnosPorFecha: Object,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);

const fechas = computed(() => Object.keys(props.turnosPorFecha).sort());

function formatearFecha(fecha) {
    const [anio, mes, dia] = fecha.split('-').map(Number);
    const etiqueta = new Intl.DateTimeFormat('es-AR', {
        weekday: 'long',
        day: '2-digit',
        month: '2-digit',
    }).format(new Date(anio, mes - 1, dia));

    return etiqueta.charAt(0).toUpperCase() + etiqueta.slice(1);
}

function irASemana(desde) {
    router.get('/admin/agenda', { desde, profesional_id: props.profesionalId || undefined });
}

function cambiarProfesional(event) {
    router.get('/admin/agenda', { desde: props.desde, hasta: props.hasta, profesional_id: event.target.value || undefined });
}

// No usa toISOString(): convierte a UTC y corre la fecha un día en zonas
// horarias adelantadas respecto de UTC. Se formatea en base a los
// componentes locales de la fecha, como se calculó con setDate().
function formatearComoISO(fecha) {
    const anio = fecha.getFullYear();
    const mes = String(fecha.getMonth() + 1).padStart(2, '0');
    const dia = String(fecha.getDate()).padStart(2, '0');

    return `${anio}-${mes}-${dia}`;
}

function semanaAnterior() {
    const fecha = new Date(`${props.desde}T00:00:00`);
    fecha.setDate(fecha.getDate() - 7);
    irASemana(formatearComoISO(fecha));
}

function semanaSiguiente() {
    const fecha = new Date(`${props.desde}T00:00:00`);
    fecha.setDate(fecha.getDate() + 7);
    irASemana(formatearComoISO(fecha));
}

const { estado: confirmacion, pedir, aceptar, cerrar } = useConfirmacion();

function confirmar(turno) {
    pedir({
        titulo: '¿Confirmar este turno?',
        textoAceptar: 'Confirmar',
        alAceptar: () => router.put(`/admin/turnos/${turno.id}/confirmar`, {}, { preserveScroll: true }),
    });
}

function atender(turno) {
    pedir({
        titulo: '¿Marcar este turno como atendido?',
        textoAceptar: 'Marcar como atendido',
        alAceptar: () => router.put(`/admin/turnos/${turno.id}/atender`, {}, { preserveScroll: true }),
    });
}

function cancelar(turno) {
    pedir({
        titulo: '¿Cancelar este turno?',
        textoAceptar: 'Cancelar turno',
        peligro: true,
        pedirMotivo: true,
        etiquetaMotivo: 'Motivo de la cancelación (opcional)',
        alAceptar: (motivo) =>
            router.put(
                `/admin/turnos/${turno.id}/cancelar`,
                { motivo_cancelacion: motivo === '' ? null : motivo },
                { preserveScroll: true },
            ),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
            <header>
                <h1 class="text-3xl font-semibold">Agenda</h1>
                <p class="text-texto-suave">Los turnos de la semana, día por día.</p>
            </header>

            <p v-if="exito" class="rounded-control bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <Tarjeta class="flex flex-col gap-4">
                <div class="flex flex-col">
                    <label for="profesional_id" class="mb-1 block text-sm text-texto-suave">Profesional</label>
                    <select
                        id="profesional_id"
                        :value="profesionalId ?? ''"
                        class="w-full rounded-control border border-borde bg-superficie px-3 py-2"
                        @change="cambiarProfesional"
                    >
                        <option value="">Todas</option>
                        <option v-for="profesional in profesionales" :key="profesional.id" :value="profesional.id">
                            {{ profesional.nombre }} {{ profesional.apellido }}
                        </option>
                    </select>
                </div>

                <NavegadorSemana :desde="desde" :hasta="hasta" @anterior="semanaAnterior" @siguiente="semanaSiguiente" />
            </Tarjeta>

            <p v-if="fechas.length === 0" class="py-8 text-center text-texto-suave">No hay turnos en esta semana.</p>

            <div v-else class="flex flex-col gap-6">
                <section v-for="fecha in fechas" :key="fecha" class="flex flex-col gap-3">
                    <h2 class="border-b border-borde/40 pb-1 text-lg font-semibold">{{ formatearFecha(fecha) }}</h2>

                    <ul class="flex flex-col gap-3">
                        <Tarjeta
                            como="li"
                            sin-padding
                            v-for="turno in turnosPorFecha[fecha]"
                            :key="turno.id"
                            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3"
                            :class="{ 'opacity-70': turno.estado === 'cancelado' }"
                        >
                            <div class="flex min-w-0 items-start gap-4">
                                <p class="w-14 shrink-0 text-xl font-semibold">{{ turno.hora_inicio }}</p>
                                <div class="flex min-w-0 flex-col gap-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold" :class="{ 'line-through': turno.estado === 'cancelado' }">
                                            {{ turno.clienta.nombre }} {{ turno.clienta.apellido }}
                                        </p>
                                        <InsigniaEstado :estado="turno.estado" />
                                    </div>
                                    <p class="text-sm" :class="{ 'line-through': turno.estado === 'cancelado' }">
                                        {{ turno.servicio }}
                                        <span v-if="turno.profesional" class="text-texto-suave">
                                            · con {{ turno.profesional.nombre }} {{ turno.profesional.apellido }}
                                        </span>
                                    </p>
                                    <p v-if="turno.motivo_cancelacion" class="text-sm text-texto-suave">
                                        Motivo: {{ turno.motivo_cancelacion }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <Boton
                                    v-if="turno.puedeConfirmar"
                                    type="button"
                                    variante="secundario"
                                    @click="confirmar(turno)"
                                >
                                    Confirmar
                                </Boton>
                                <Boton
                                    v-if="turno.puedeAtender"
                                    type="button"
                                    variante="secundario"
                                    @click="atender(turno)"
                                >
                                    Atender
                                </Boton>
                                <Link
                                    v-if="turno.puedeReprogramar"
                                    :href="`/admin/turnos/${turno.id}/reprogramar`"
                                    class="rounded-control border border-borde px-3 py-2 text-sm hover:bg-superficie-suave"
                                >
                                    Reprogramar
                                </Link>
                                <Boton
                                    v-if="turno.puedeCancelar"
                                    type="button"
                                    variante="secundario"
                                    @click="cancelar(turno)"
                                >
                                    Cancelar
                                </Boton>
                            </div>
                        </Tarjeta>
                    </ul>
                </section>
            </div>
        </div>
        <ModalConfirmacion :estado="confirmacion" @aceptar="aceptar" @cerrar="cerrar" />
    </AuthenticatedLayout>
</template>
