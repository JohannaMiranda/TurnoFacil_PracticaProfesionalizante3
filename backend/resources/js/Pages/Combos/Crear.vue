<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import ComboForm from '../../Components/ComboForm.vue';

defineProps({
    servicios: Array,
});

const form = useForm({
    nombre: '',
    servicios: [],
});

function submit() {
    form.post('/combos');
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-5 p-4 sm:p-6">
            <header>
                <Link href="/combos" class="text-sm underline">&larr; Volver a los combos</Link>
                <h1 class="mt-2 text-3xl font-semibold">Nuevo combo</h1>
                <p class="text-texto-suave">Elegí los servicios que lo componen.</p>
            </header>

            <ComboForm :form="form" :servicios="servicios" submit-label="Guardar combo" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
