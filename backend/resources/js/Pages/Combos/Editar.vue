<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    combo: Object,
    servicios: Array,
});

const categorias = [
    { value: 'unas', label: 'Uñas' },
    { value: 'pestanas_cejas', label: 'Pestañas y cejas' },
];

const form = useForm({
    nombre: props.combo.nombre,
    servicios: props.combo.servicios.map((servicio) => servicio.id),
});

function serviciosDeCategoria(categoria) {
    return props.servicios.filter((servicio) => servicio.categoria === categoria);
}

const precioEstimado = computed(() => {
    const elegidos = props.servicios.filter((servicio) => form.servicios.includes(servicio.id));

    return Math.round(elegidos.reduce((total, servicio) => total + Number(servicio.precio), 0) * 0.8);
});

function submit() {
    form.put(`/combos/${props.combo.id}`);
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center justify-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Editar combo — TurnoFácil</h1>

            <form class="flex w-full max-w-sm flex-col gap-4" @submit.prevent="submit">
                <div>
                    <label for="nombre" class="mb-1 block text-sm text-texto-suave">Nombre</label>
                    <input id="nombre" v-model="form.nombre" type="text" class="w-full rounded border border-borde bg-superficie px-3 py-2" />
                    <p v-if="form.errors.nombre" class="mt-1 text-sm text-peligro">{{ form.errors.nombre }}</p>
                </div>

                <fieldset v-for="categoria in categorias" :key="categoria.value">
                    <legend class="mb-1 block text-sm text-texto-suave">{{ categoria.label }}</legend>
                    <label
                        v-for="servicio in serviciosDeCategoria(categoria.value)"
                        :key="servicio.id"
                        class="flex items-center gap-2"
                    >
                        <input v-model="form.servicios" type="checkbox" :value="servicio.id" />
                        {{ servicio.nombre }} (${{ servicio.precio }})
                    </label>
                </fieldset>
                <p v-if="form.errors.servicios" class="text-sm text-peligro">{{ form.errors.servicios }}</p>

                <p class="text-texto-suave">
                    Precio estimado (suma menos 20 %): ${{ precioEstimado }} · Duración fija: 120 min
                </p>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
                >
                    Guardar cambios
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
