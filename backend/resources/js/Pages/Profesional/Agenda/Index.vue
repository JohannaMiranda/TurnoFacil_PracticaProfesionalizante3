<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import Boton from '../../../Components/Boton.vue';
import InsigniaEstado from '../../../Components/InsigniaEstado.vue';
import ModalConfirmacion from '../../../Components/ModalConfirmacion.vue';
import NavegadorSemana from '../../../Components/NavegadorSemana.vue';
import { useConfirmacion } from '../../../Composables/useConfirmacion';
import { formatearPrecio } from '../../../Composables/formatearPrecio';
import { formatearFecha, moverDias } from '../../../Composables/formatoFechas';
import AvisosFlash from '../../../Components/AvisosFlash.vue';

const props = defineProps({
    desde: String,
    hasta: String,
    turnosPorFecha: Object,
});

const fechas = computed(() => Object.keys(props.turnosPorFecha).sort());

function irASemana(desde) {
    router.get('/mi-agenda', { desde });
}

function semanaAnterior() {
    irASemana(moverDias(props.desde, -7));
}

function semanaSiguiente() {
    irASemana(moverDias(props.desde, 7));
}

const { estado: confirmacion, pedir, aceptar, cerrar } = useConfirmacion();

function confirmar(turno) {
    pedir({
        titulo: '¿Confirmar este turno?',
        textoAceptar: 'Confirmar',
        alAceptar: () => router.put(`/profesional/turnos/${turno.id}/confirmar`, {}, { preserveScroll: true }),
    });
}

function atender(turno) {
    pedir({
        titulo: '¿Marcar este turno como atendido?',
        textoAceptar: 'Marcar como atendido',
        alAceptar: () => router.put(`/profesional/turnos/${turno.id}/atender`, {}, { preserveScroll: true }),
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
                `/profesional/turnos/${turno.id}/cancelar`,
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
                <h1 class="text-3xl font-semibold">Mi agenda</h1>
                <p class="text-texto-suave">Tus turnos de la semana, día por día.</p>
            </header>

            <AvisosFlash />

            <Tarjeta>
                <NavegadorSemana :desde="desde" :hasta="hasta" @anterior="semanaAnterior" @siguiente="semanaSiguiente" />
            </Tarjeta>

            <p v-if="fechas.length === 0" class="py-8 text-center text-texto-suave">No tenés turnos en esta semana.</p>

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
                                        {{ turno.servicio }}<span v-if="turno.esCombo" class="text-texto-suave"> (combo)</span>
                                        <span class="text-texto-suave"> · {{ formatearPrecio(turno.precio_total) }}</span>
                                    </p>
                                    <p v-if="turno.adicionales.length > 0" class="text-sm text-texto-suave">
                                        Adicionales: {{ turno.adicionales.join(', ') }}
                                    </p>
                                    <p v-if="turno.a_domicilio" class="text-sm text-texto-suave">A domicilio: {{ turno.direccion }}</p>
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
                                    :href="`/profesional/turnos/${turno.id}/reprogramar`"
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
