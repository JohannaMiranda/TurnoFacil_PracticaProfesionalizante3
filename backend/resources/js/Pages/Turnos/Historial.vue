<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import Boton from '../../Components/Boton.vue';
import InsigniaEstado from '../../Components/InsigniaEstado.vue';
import { fechaLarga } from '../../Composables/fechasDeReserva';
import ModalConfirmacion from '../../Components/ModalConfirmacion.vue';
import { useConfirmacion } from '../../Composables/useConfirmacion';
import { formatearPrecio } from '../../Composables/formatearPrecio';

defineProps({
    turnos: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);
const error = computed(() => page.props.flash.error);

const { estado: confirmacion, pedir, aceptar, cerrar } = useConfirmacion();

function cancelar(turno) {
    pedir({
        titulo: '¿Cancelar este turno?',
        textoAceptar: 'Cancelar turno',
        peligro: true,
        alAceptar: () => router.put(`/turnos/${turno.id}/cancelar`),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-6">
            <header>
                <h1 class="text-3xl font-semibold">Mis turnos</h1>
                <p class="text-texto-suave">Tus reservas, de la más reciente a la más antigua.</p>
            </header>

            <p v-if="exito" class="rounded-control bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <p v-if="error" class="rounded-control bg-peligro px-4 py-2 text-peligro-texto">{{ error }}</p>

            <div v-if="turnos.length === 0" class="flex flex-col items-center gap-3 py-10 text-center">
                <p class="text-texto-suave">Todavía no hay turnos registrados.</p>
                <Link href="/servicios" class="rounded-control bg-primario px-4 py-2 font-medium text-primario-texto">
                    Reservar un turno
                </Link>
            </div>

            <ul v-else class="flex w-full flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="turno in turnos"
                    :key="turno.id"
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-4"
                >
                    <div class="flex min-w-0 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold">{{ turno.servicio }}</p>
                            <InsigniaEstado :estado="turno.estado" />
                        </div>
                        <p class="text-sm text-texto-suave first-letter:uppercase">{{ fechaLarga(turno.fecha) }}</p>
                        <p class="text-sm text-texto-suave">{{ turno.hora_inicio }} a {{ turno.hora_fin }} hs</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-lg font-semibold">{{ formatearPrecio(turno.precio_total) }}</span>
                        <span v-if="turno.pagado" class="rounded-control bg-exito-fondo px-3 py-1 text-sm text-exito-texto">
                            Pagado
                        </span>
                        <Boton
                            v-if="turno.puedePagar"
                            type="button"
                            @click="router.post(`/turnos/${turno.id}/pagar`)"
                        >
                            Pagar ahora
                        </Boton>
                        <Link
                            v-if="turno.puedeCancelar"
                            :href="`/turnos/${turno.id}/reprogramar`"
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
        </div>
        <ModalConfirmacion :estado="confirmacion" @aceptar="aceptar" @cerrar="cerrar" />
    </AuthenticatedLayout>
</template>
