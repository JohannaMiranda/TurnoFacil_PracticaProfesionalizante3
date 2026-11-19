<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';
import { formatearPrecio } from '../../Composables/formatearPrecio';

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
                <Input
                    id="nombre"
                    label="Nombre"
                    v-model="form.nombre"
                    type="text"
                    :error="form.errors.nombre"
                />

                <fieldset v-for="categoria in categorias" :key="categoria.value">
                    <legend class="mb-1 block text-sm text-texto-suave">{{ categoria.label }}</legend>
                    <label
                        v-for="servicio in serviciosDeCategoria(categoria.value)"
                        :key="servicio.id"
                        class="flex items-center gap-2"
                    >
                        <input v-model="form.servicios" type="checkbox" :value="servicio.id" />
                        {{ servicio.nombre }} ({{ formatearPrecio(servicio.precio) }})
                    </label>
                </fieldset>
                <p v-if="form.errors.servicios" class="text-sm text-peligro">{{ form.errors.servicios }}</p>

                <p class="text-texto-suave">
                    Precio estimado (suma menos 20 %): {{ formatearPrecio(precioEstimado) }} · Duración fija: 120 min
                </p>

                <Boton type="submit" :disabled="form.processing">Guardar cambios</Boton>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
