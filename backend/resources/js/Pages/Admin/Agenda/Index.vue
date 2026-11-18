<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import Boton from '../../../Components/Boton.vue';
import ModalConfirmacion from '../../../Components/ModalConfirmacion.vue';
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

const etiquetasEstado = {
    pendiente: 'Pendiente',
    confirmado: 'Confirmado',
    atendido: 'Atendido',
    cancelado: 'Cancelado',
};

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
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Agenda — TurnoFácil</h1>

            <p v-if="exito" class="rounded bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <div class="flex w-full max-w-2xl flex-col">
                <label for="profesional_id" class="mb-1 block text-sm text-texto-suave">Profesional</label>
                <select
                    id="profesional_id"
                    :value="profesionalId ?? ''"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                    @change="cambiarProfesional"
                >
                    <option value="">Todas</option>
                    <option v-for="profesional in profesionales" :key="profesional.id" :value="profesional.id">
                        {{ profesional.nombre }} {{ profesional.apellido }}
                    </option>
                </select>
            </div>

            <div class="flex w-full max-w-2xl items-center justify-between">
                <Boton type="button" variante="secundario" @click="semanaAnterior">
                    ‹ Semana anterior
                </Boton>
                <p class="text-sm text-texto-suave">Semana del {{ desde }} al {{ hasta }}</p>
                <Boton type="button" variante="secundario" @click="semanaSiguiente">
                    Semana siguiente ›
                </Boton>
            </div>

            <p v-if="fechas.length === 0" class="text-texto-suave">No hay turnos en esta semana.</p>

            <div v-else class="flex w-full max-w-2xl flex-col gap-6">
                <section v-for="fecha in fechas" :key="fecha" class="flex flex-col gap-3">
                    <h2 class="font-medium">{{ formatearFecha(fecha) }}</h2>

                    <ul class="flex flex-col gap-3">
                        <Tarjeta
                            como="li"
                            sin-padding
                            v-for="turno in turnosPorFecha[fecha]"
                            :key="turno.id"
                            class="flex items-center justify-between gap-4 px-4 py-3"
                            :class="{ 'opacity-60': turno.estado === 'cancelado' }"
                        >
                            <div :class="{ 'line-through': turno.estado === 'cancelado' }">
                                <p class="font-medium">
                                    {{ turno.hora_inicio }} {{ turno.clienta.nombre }} {{ turno.clienta.apellido }} · {{ turno.servicio }}
                                    <span v-if="turno.profesional" class="font-normal text-texto-suave">
                                        · {{ turno.profesional.nombre }} {{ turno.profesional.apellido }}
                                    </span>
                                </p>
                                <p class="text-sm text-texto-suave">
                                    {{ etiquetasEstado[turno.estado] }}
                                    <span v-if="turno.motivo_cancelacion"> · {{ turno.motivo_cancelacion }}</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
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
                                    class="rounded border border-borde px-3 py-1 text-sm hover:bg-superficie-suave"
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
