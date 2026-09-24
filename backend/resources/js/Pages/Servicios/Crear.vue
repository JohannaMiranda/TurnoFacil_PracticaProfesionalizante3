<script setup>
import { useForm } from '@inertiajs/vue3';
import ServicioForm from '../../Components/ServicioForm.vue';

const form = useForm({
    nombre: '',
    duracion_minutos: '',
    precio: '',
});

function submit() {
    form.post('/servicios', {
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 p-6">
        <h1 class="text-2xl font-semibold">Nuevo servicio — TurnoFácil</h1>

        <ServicioForm :form="form" submit-label="Guardar servicio" @submit="submit" />
    </div>
</template>
