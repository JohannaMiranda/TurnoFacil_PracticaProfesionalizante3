<script setup>
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    servicio: Object,
    fecha: String,
    horarios: Array,
});

const hoy = new Date().toISOString().slice(0, 10);

function cambiarFecha(event) {
    router.get(`/reservar/${props.servicio.id}/horarios`, { fecha: event.target.value });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Horarios disponibles — TurnoFácil</h1>

            <p class="text-gray-600">{{ servicio.nombre }} · {{ servicio.duracion_minutos }} min</p>

            <div class="flex w-full max-w-md flex-col">
                <label for="fecha" class="mb-1 block text-sm text-gray-700">Fecha</label>
                <input
                    id="fecha"
                    :value="fecha"
                    :min="hoy"
                    type="date"
                    class="w-full rounded border border-gray-300 px-3 py-2"
                    @change="cambiarFecha"
                />
            </div>

            <p v-if="horarios.length === 0" class="text-gray-600">
                No hay horarios libres para esta fecha.
            </p>

            <ul v-else class="grid w-full max-w-md grid-cols-3 gap-3">
                <li
                    v-for="horario in horarios"
                    :key="horario"
                    class="rounded border border-gray-300 px-3 py-2 text-center"
                >
                    {{ horario }}
                </li>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
