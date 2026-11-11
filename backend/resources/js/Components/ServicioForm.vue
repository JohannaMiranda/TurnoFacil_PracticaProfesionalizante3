<script setup>
defineProps({
    form: {
        type: Object,
        required: true,
    },
    submitLabel: {
        type: String,
        required: true,
    },
});

defineEmits(['submit']);

const categorias = [
    { value: 'unas', label: 'Uñas' },
    { value: 'pestanas_cejas', label: 'Pestañas y cejas' },
];
</script>

<template>
    <form class="flex w-full max-w-sm flex-col gap-4" @submit.prevent="$emit('submit')">
        <div>
            <label for="nombre" class="mb-1 block text-sm text-texto-suave">Nombre</label>
            <input
                id="nombre"
                v-model="form.nombre"
                type="text"
                class="w-full rounded border border-borde bg-superficie px-3 py-2"
            />
            <p v-if="form.errors.nombre" class="mt-1 text-sm text-peligro">{{ form.errors.nombre }}</p>
        </div>

        <div>
            <label for="categoria" class="mb-1 block text-sm text-texto-suave">Categoría</label>
            <select
                id="categoria"
                v-model="form.categoria"
                class="w-full rounded border border-borde bg-superficie px-3 py-2"
            >
                <option v-for="categoria in categorias" :key="categoria.value" :value="categoria.value">
                    {{ categoria.label }}
                </option>
            </select>
            <p v-if="form.errors.categoria" class="mt-1 text-sm text-peligro">{{ form.errors.categoria }}</p>
        </div>

        <div class="flex gap-4">
            <div class="flex-1">
                <label for="duracion_min" class="mb-1 block text-sm text-texto-suave">Duración mínima (min)</label>
                <input
                    id="duracion_min"
                    v-model="form.duracion_min"
                    type="number"
                    min="1"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                />
                <p v-if="form.errors.duracion_min" class="mt-1 text-sm text-peligro">{{ form.errors.duracion_min }}</p>
            </div>
            <div class="flex-1">
                <label for="duracion_max" class="mb-1 block text-sm text-texto-suave">Duración máxima (min)</label>
                <input
                    id="duracion_max"
                    v-model="form.duracion_max"
                    type="number"
                    min="1"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                />
                <p v-if="form.errors.duracion_max" class="mt-1 text-sm text-peligro">{{ form.errors.duracion_max }}</p>
            </div>
        </div>

        <div>
            <label for="precio" class="mb-1 block text-sm text-texto-suave">Precio</label>
            <input
                id="precio"
                v-model="form.precio"
                type="number"
                min="0"
                step="0.01"
                class="w-full rounded border border-borde bg-superficie px-3 py-2"
            />
            <p v-if="form.errors.precio" class="mt-1 text-sm text-peligro">{{ form.errors.precio }}</p>
        </div>

        <div class="flex items-center gap-2">
            <input id="es_adicional" v-model="form.es_adicional" type="checkbox" />
            <label for="es_adicional" class="text-sm text-texto-suave">Es un adicional (no un servicio principal)</label>
        </div>

        <button
            type="submit"
            :disabled="form.processing"
            class="rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
        >
            {{ submitLabel }}
        </button>
    </form>
</template>
