<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import ComboForm from '../../Components/ComboForm.vue';

const props = defineProps({
    combo: Object,
    servicios: Array,
});

const form = useForm({
    nombre: props.combo.nombre,
    servicios: props.combo.servicios.map((servicio) => servicio.id),
});

function submit() {
    form.put(`/combos/${props.combo.id}`);
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-5 p-4 sm:p-6">
            <header>
                <Link href="/combos" class="text-sm underline">&larr; Volver a los combos</Link>
                <h1 class="mt-2 text-3xl font-semibold">Editar combo</h1>
                <p class="text-texto-suave">{{ combo.nombre }}</p>
            </header>

            <ComboForm :form="form" :servicios="servicios" submit-label="Guardar cambios" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
