<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import ServicioForm from '../../Components/ServicioForm.vue';

const form = useForm({
    nombre: '',
    categoria: 'unas',
    duracion_min: '',
    duracion_max: '',
    es_adicional: false,
    precio: '',
});

function submit() {
    form.post('/servicios', {
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center justify-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Nuevo servicio — TurnoFácil</h1>

            <ServicioForm :form="form" submit-label="Guardar servicio" @submit="submit" />

            <Link href="/admin/servicios" class="text-sm underline">Volver al listado de servicios</Link>
        </div>
    </AuthenticatedLayout>
</template>
