<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import ServicioForm from '../../Components/ServicioForm.vue';

const props = defineProps({
    servicio: Object,
});

const form = useForm({
    nombre: props.servicio.nombre,
    categoria: props.servicio.categoria,
    duracion_min: props.servicio.duracion_min,
    duracion_max: props.servicio.duracion_max,
    es_adicional: props.servicio.es_adicional,
    precio: props.servicio.precio,
});

function submit() {
    form.put(`/servicios/${props.servicio.id}`);
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center justify-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Editar servicio — TurnoFácil</h1>

            <ServicioForm :form="form" submit-label="Guardar cambios" @submit="submit" />

            <Link href="/admin/servicios" class="text-sm underline">Volver al listado de servicios</Link>
        </div>
    </AuthenticatedLayout>
</template>
