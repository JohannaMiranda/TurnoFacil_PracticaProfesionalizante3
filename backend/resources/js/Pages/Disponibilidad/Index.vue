<script setup>
import { router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

defineProps({
    franjas: Array,
});

const dias = [
    { value: 'lunes', label: 'Lunes' },
    { value: 'martes', label: 'Martes' },
    { value: 'miercoles', label: 'Miércoles' },
    { value: 'jueves', label: 'Jueves' },
    { value: 'viernes', label: 'Viernes' },
    { value: 'sabado', label: 'Sábado' },
    { value: 'domingo', label: 'Domingo' },
];

const form = useForm({
    dia_semana: 'lunes',
    hora_inicio: '',
    hora_fin: '',
});

function submit() {
    form.post('/disponibilidad', {
        onSuccess: () => form.reset('hora_inicio', 'hora_fin'),
    });
}

function eliminar(franja) {
    if (confirm('¿Eliminar esta franja horaria?')) {
        router.delete(`/disponibilidad/${franja.id}`);
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Mi disponibilidad horaria — TurnoFácil</h1>

            <form class="flex w-full max-w-md flex-col gap-4" @submit.prevent="submit">
                <div>
                    <label for="dia_semana" class="mb-1 block text-sm text-gray-700">Día</label>
                    <select
                        id="dia_semana"
                        v-model="form.dia_semana"
                        class="w-full rounded border border-gray-300 px-3 py-2"
                    >
                        <option v-for="dia in dias" :key="dia.value" :value="dia.value">{{ dia.label }}</option>
                    </select>
                    <p v-if="form.errors.dia_semana" class="mt-1 text-sm text-red-600">{{ form.errors.dia_semana }}</p>
                </div>

                <div class="flex gap-4">
                    <div class="flex-1">
                        <label for="hora_inicio" class="mb-1 block text-sm text-gray-700">Desde</label>
                        <input
                            id="hora_inicio"
                            v-model="form.hora_inicio"
                            type="time"
                            class="w-full rounded border border-gray-300 px-3 py-2"
                        />
                        <p v-if="form.errors.hora_inicio" class="mt-1 text-sm text-red-600">{{ form.errors.hora_inicio }}</p>
                    </div>
                    <div class="flex-1">
                        <label for="hora_fin" class="mb-1 block text-sm text-gray-700">Hasta</label>
                        <input
                            id="hora_fin"
                            v-model="form.hora_fin"
                            type="time"
                            class="w-full rounded border border-gray-300 px-3 py-2"
                        />
                        <p v-if="form.errors.hora_fin" class="mt-1 text-sm text-red-600">{{ form.errors.hora_fin }}</p>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded bg-gray-900 px-4 py-2 text-white disabled:opacity-50"
                >
                    Agregar franja
                </button>
            </form>

            <p v-if="franjas.length === 0" class="text-gray-600">Todavía no configuraste ninguna franja horaria.</p>

            <ul v-else class="flex w-full max-w-md flex-col gap-3">
                <li
                    v-for="franja in franjas"
                    :key="franja.id"
                    class="flex items-center justify-between rounded border border-gray-300 px-4 py-3"
                >
                    <span class="capitalize">{{ franja.dia_semana }}: {{ franja.hora_inicio }} a {{ franja.hora_fin }}</span>
                    <button class="text-sm text-red-600 underline" @click="eliminar(franja)">Eliminar</button>
                </li>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
