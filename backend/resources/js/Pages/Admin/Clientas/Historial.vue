<script setup>
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import EncabezadoPagina from '../../../Components/EncabezadoPagina.vue';
import InsigniaEstado from '../../../Components/InsigniaEstado.vue';
import { fechaLarga } from '../../../Composables/fechasDeReserva';

defineProps({
    clienta: Object,
    turnos: Array,
});

</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
            <EncabezadoPagina
                :titulo="`Historial de ${clienta.nombre} ${clienta.apellido}`"
                :subtitulo="clienta.email"
                volver-href="/admin/clientas"
                volver-texto="Volver a clientas"
            />

            <p v-if="turnos.length === 0" class="py-8 text-center text-texto-suave">
                Esta clienta todavía no tiene turnos registrados.
            </p>

            <ul v-else class="flex w-full flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="turno in turnos"
                    :key="turno.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <div>
                        <p class="font-semibold">{{ turno.servicio }}</p>
                        <p class="text-sm text-texto-suave">
                            <span class="inline-block first-letter:uppercase">{{ fechaLarga(turno.fecha) }}</span> · {{ turno.hora_inicio }} hs
                        </p>
                    </div>
                    <InsigniaEstado :estado="turno.estado" />
                </Tarjeta>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
