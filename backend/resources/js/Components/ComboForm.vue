<script setup>
import { computed } from 'vue';
import Boton from './Boton.vue';
import Input from './Input.vue';
import Tarjeta from './Tarjeta.vue';
import { formatearPrecio } from '../Composables/formatearPrecio';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    servicios: {
        type: Array,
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

function serviciosDeCategoria(categoria) {
    return props.servicios.filter((servicio) => servicio.categoria === categoria);
}

// Vista previa informativa (RF-C02): el precio real lo calcula el servidor.
const precioEstimado = computed(() => {
    const elegidos = props.servicios.filter((servicio) => props.form.servicios.includes(servicio.id));

    return Math.round(elegidos.reduce((total, servicio) => total + Number(servicio.precio), 0) * 0.8);
});
</script>

<template>
    <Tarjeta como="form" class="flex w-full max-w-2xl flex-col gap-5" @submit.prevent="$emit('submit')">
        <Input id="nombre" label="Nombre" v-model="form.nombre" type="text" :error="form.errors.nombre" />

        <fieldset v-for="categoria in categorias" :key="categoria.value" class="flex flex-col gap-2">
            <legend class="mb-1 font-semibold">{{ categoria.label }}</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                <label
                    v-for="servicio in serviciosDeCategoria(categoria.value)"
                    :key="servicio.id"
                    class="flex cursor-pointer items-start gap-3 rounded-control border border-borde p-3 has-[:checked]:border-primario has-[:checked]:bg-superficie-suave"
                >
                    <input v-model="form.servicios" type="checkbox" :value="servicio.id" class="mt-1 h-4 w-4 accent-primario" />
                    <span class="flex flex-1 flex-col">
                        <span>{{ servicio.nombre }}</span>
                        <span class="text-sm text-texto-suave">{{ formatearPrecio(servicio.precio) }}</span>
                    </span>
                </label>
            </div>
        </fieldset>
        <p v-if="form.errors.servicios" class="text-sm text-peligro">{{ form.errors.servicios }}</p>

        <div class="flex flex-wrap items-center justify-between gap-4 rounded-control bg-superficie-suave p-4">
            <div>
                <p class="text-sm text-texto-suave">Precio estimado (suma menos 20 %)</p>
                <p class="text-2xl font-semibold">{{ formatearPrecio(precioEstimado) }}</p>
            </div>
            <p class="text-sm text-texto-suave">Duración fija: 120 min</p>
        </div>

        <Boton type="submit" :disabled="form.processing" class="self-end">{{ submitLabel }}</Boton>
    </Tarjeta>
</template>
