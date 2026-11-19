<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import Boton from '../../Components/Boton.vue';
import ModalConfirmacion from '../../Components/ModalConfirmacion.vue';
import { useConfirmacion } from '../../Composables/useConfirmacion';
import { formatearPrecio } from '../../Composables/formatearPrecio';

defineProps({
    turnos: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);

const etiquetasEstado = {
    pendiente: 'Pendiente',
    confirmado: 'Confirmado',
    cancelado: 'Cancelado',
    atendido: 'Atendido',
};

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
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Mis turnos — TurnoFácil</h1>

            <p v-if="exito" class="rounded bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <p v-if="turnos.length === 0" class="text-texto-suave">Todavía no hay turnos registrados.</p>

            <ul v-else class="flex w-full max-w-2xl flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="turno in turnos"
                    :key="turno.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <div>
                        <p class="font-medium">{{ turno.servicio }}</p>
                        <p class="text-sm text-texto-suave">
                            {{ turno.fecha }} · {{ turno.hora_inicio }} a {{ turno.hora_fin }} hs
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="text-sm text-texto-suave">{{ etiquetasEstado[turno.estado] }}</span>
                        <span class="font-semibold">{{ formatearPrecio(turno.precio_total) }}</span>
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
