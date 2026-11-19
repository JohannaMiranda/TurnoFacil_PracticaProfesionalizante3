<script setup>
import Boton from './Boton.vue';
import Input from './Input.vue';
import Tarjeta from './Tarjeta.vue';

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
    <Tarjeta como="form" class="flex w-full max-w-lg flex-col gap-5" @submit.prevent="$emit('submit')">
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
                class="w-full rounded-control border border-borde bg-superficie px-3 py-2"
            >
                <option v-for="categoria in categorias" :key="categoria.value" :value="categoria.value">
                    {{ categoria.label }}
                </option>
            </select>
            <p v-if="form.errors.categoria" class="mt-1 text-sm text-peligro">{{ form.errors.categoria }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <Input
                id="duracion_min"
                label="Duración mínima (min)"
                v-model="form.duracion_min"
                type="number"
                min="1"
                :error="form.errors.duracion_min"
            />
            <Input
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
            label="Precio ($)"
            v-model="form.precio"
            type="number"
            min="0"
            step="0.01"
            :error="form.errors.precio"
        />

        <label
            for="es_adicional"
            class="flex cursor-pointer items-start gap-3 rounded-control border border-borde p-3 has-[:checked]:border-primario has-[:checked]:bg-superficie-suave"
        >
            <input id="es_adicional" v-model="form.es_adicional" type="checkbox" class="mt-1 h-4 w-4 accent-primario" />
            <span>
                Es un adicional
                <span class="block text-sm text-texto-suave">
                    Se ofrece como extra de otro servicio, no se reserva por sí solo.
                </span>
            </span>
        </label>

        <Boton type="submit" :disabled="form.processing" class="self-end">{{ submitLabel }}</Boton>
    </Tarjeta>
</template>
