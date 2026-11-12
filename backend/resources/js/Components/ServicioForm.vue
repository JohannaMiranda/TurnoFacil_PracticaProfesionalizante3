<script setup>
import Boton from './Boton.vue';
import Input from './Input.vue';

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
        <Input
            id="nombre"
            label="Nombre"
            v-model="form.nombre"
            type="text"
            :error="form.errors.nombre"
        />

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
            <Input
                class="flex-1"
                id="duracion_min"
                label="Duración mínima (min)"
                v-model="form.duracion_min"
                type="number"
                min="1"
                :error="form.errors.duracion_min"
            />
            <Input
                class="flex-1"
                id="duracion_max"
                label="Duración máxima (min)"
                v-model="form.duracion_max"
                type="number"
                min="1"
                :error="form.errors.duracion_max"
            />
        </div>

        <Input
            id="precio"
            label="Precio"
            v-model="form.precio"
            type="number"
            min="0"
            step="0.01"
            :error="form.errors.precio"
        />

        <div class="flex items-center gap-2">
            <input id="es_adicional" v-model="form.es_adicional" type="checkbox" />
            <label for="es_adicional" class="text-sm text-texto-suave">Es un adicional (no un servicio principal)</label>
        </div>

        <Boton type="submit" :disabled="form.processing">{{ submitLabel }}</Boton>
    </form>
</template>
