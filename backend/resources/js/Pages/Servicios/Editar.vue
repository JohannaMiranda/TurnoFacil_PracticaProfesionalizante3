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
        <div class="mx-auto flex w-full max-w-lg flex-col gap-5 p-4 sm:p-6">
            <header>
                <Link href="/admin/servicios" class="text-sm underline">&larr; Volver a los servicios</Link>
                <h1 class="mt-2 text-3xl font-semibold">Editar servicio</h1>
                <p class="text-texto-suave">{{ servicio.nombre }}</p>
            </header>

            <ServicioForm :form="form" submit-label="Guardar cambios" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
