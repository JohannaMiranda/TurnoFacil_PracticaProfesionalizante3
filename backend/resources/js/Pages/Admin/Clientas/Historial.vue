<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';

defineProps({
    clienta: Object,
    turnos: Array,
});

const etiquetasEstado = {
    pendiente: 'Pendiente',
    confirmado: 'Confirmado',
    cancelado: 'Cancelado',
    atendido: 'Atendido',
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Historial de {{ clienta.nombre }} {{ clienta.apellido }}</h1>
            <p class="text-sm text-texto-suave">{{ clienta.email }}</p>

            <Link href="/admin/clientas" class="text-sm text-texto-suave hover:underline">‹ Volver a clientas</Link>

            <p v-if="turnos.length === 0" class="text-texto-suave">Esta clienta todavía no tiene turnos registrados.</p>

            <ul v-else class="flex w-full max-w-2xl flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="turno in turnos"
                    :key="turno.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <p class="font-medium">{{ turno.fecha }} {{ turno.hora_inicio }} · {{ turno.servicio }}</p>
                    <span class="text-sm text-texto-suave">{{ etiquetasEstado[turno.estado] }}</span>
                </Tarjeta>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
