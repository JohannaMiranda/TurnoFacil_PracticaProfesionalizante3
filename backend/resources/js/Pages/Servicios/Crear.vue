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
        <div class="mx-auto flex w-full max-w-lg flex-col gap-5 p-4 sm:p-6">
            <header>
                <Link href="/admin/servicios" class="text-sm underline">&larr; Volver a los servicios</Link>
                <h1 class="mt-2 text-3xl font-semibold">Nuevo servicio</h1>
            </header>

            <ServicioForm :form="form" submit-label="Guardar servicio" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
