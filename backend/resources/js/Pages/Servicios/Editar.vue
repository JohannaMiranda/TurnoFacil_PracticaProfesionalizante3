<script setup>
import { useForm } from '@inertiajs/vue3';
import ServicioForm from '../../Components/ServicioForm.vue';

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

        <ServicioForm :form="form" submit-label="Guardar cambios" @submit="submit" />
    </div>
</template>
