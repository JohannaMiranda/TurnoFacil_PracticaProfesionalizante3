<script setup>
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    servicio: Object,
});

const form = useForm({
    nombre: props.servicio.nombre,
    duracion_minutos: props.servicio.duracion_minutos,
    precio: props.servicio.precio,
});

function submit() {
    form.put(`/servicios/${props.servicio.id}`);
}
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 p-6">
        <h1 class="text-2xl font-semibold">Editar servicio — TurnoFácil</h1>

        <form class="flex w-full max-w-sm flex-col gap-4" @submit.prevent="submit">
            <div>
                <label for="nombre" class="mb-1 block text-sm text-gray-700">Nombre</label>
                <input
                    id="nombre"
                    v-model="form.nombre"
                    type="text"
                    class="w-full rounded border border-gray-300 px-3 py-2"
                />
                <p v-if="form.errors.nombre" class="mt-1 text-sm text-red-600">{{ form.errors.nombre }}</p>
            </div>

            <div>
                <label for="duracion_minutos" class="mb-1 block text-sm text-gray-700">Duración (minutos)</label>
                <input
                    id="duracion_minutos"
                    v-model="form.duracion_minutos"
                    type="number"
                    min="1"
                    class="w-full rounded border border-gray-300 px-3 py-2"
                />
                <p v-if="form.errors.duracion_minutos" class="mt-1 text-sm text-red-600">{{ form.errors.duracion_minutos }}</p>
            </div>

            <div>
                <label for="precio" class="mb-1 block text-sm text-gray-700">Precio</label>
                <input
                    id="precio"
                    v-model="form.precio"
                    type="number"
                    min="0"
                    step="0.01"
                    class="w-full rounded border border-gray-300 px-3 py-2"
                />
                <p v-if="form.errors.precio" class="mt-1 text-sm text-red-600">{{ form.errors.precio }}</p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="rounded bg-gray-900 px-4 py-2 text-white disabled:opacity-50"
            >
                Guardar cambios
            </button>
        </form>
    </div>
</template>
