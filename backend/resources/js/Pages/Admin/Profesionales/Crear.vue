<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    servicios: Array,
});

const categorias = [
    { value: 'unas', label: 'Uñas' },
    { value: 'pestanas_cejas', label: 'Pestañas y cejas' },
];

const form = useForm({
    nombre: '',
    apellido: '',
    email: '',
    password: '',
    especialidades: [],
    servicios: [],
});

function serviciosDeCategoria(categoria) {
    return props.servicios.filter((servicio) => servicio.categoria === categoria);
}

function submit() {
    form.post('/admin/profesionales');
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center justify-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Nueva profesional — TurnoFácil</h1>

            <form class="flex w-full max-w-sm flex-col gap-4" @submit.prevent="submit">
                <div>
                    <label for="nombre" class="mb-1 block text-sm text-texto-suave">Nombre</label>
                    <input id="nombre" v-model="form.nombre" type="text" class="w-full rounded border border-borde bg-superficie px-3 py-2" />
                    <p v-if="form.errors.nombre" class="mt-1 text-sm text-peligro">{{ form.errors.nombre }}</p>
                </div>

                <div>
                    <label for="apellido" class="mb-1 block text-sm text-texto-suave">Apellido</label>
                    <input id="apellido" v-model="form.apellido" type="text" class="w-full rounded border border-borde bg-superficie px-3 py-2" />
                    <p v-if="form.errors.apellido" class="mt-1 text-sm text-peligro">{{ form.errors.apellido }}</p>
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm text-texto-suave">Email</label>
                    <input id="email" v-model="form.email" type="email" class="w-full rounded border border-borde bg-superficie px-3 py-2" />
                    <p v-if="form.errors.email" class="mt-1 text-sm text-peligro">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm text-texto-suave">Contraseña inicial</label>
                    <input id="password" v-model="form.password" type="password" class="w-full rounded border border-borde bg-superficie px-3 py-2" />
                    <p v-if="form.errors.password" class="mt-1 text-sm text-peligro">{{ form.errors.password }}</p>
                </div>

                <fieldset>
                    <legend class="mb-1 block text-sm text-texto-suave">Especialidades</legend>
                    <label v-for="categoria in categorias" :key="categoria.value" class="flex items-center gap-2">
                        <input v-model="form.especialidades" type="checkbox" :value="categoria.value" />
                        {{ categoria.label }}
                    </label>
                    <p v-if="form.errors.especialidades" class="mt-1 text-sm text-peligro">{{ form.errors.especialidades }}</p>
                </fieldset>

                <fieldset v-for="categoria in categorias" :key="categoria.value">
                    <legend class="mb-1 block text-sm text-texto-suave">Servicios que ofrece — {{ categoria.label }}</legend>
                    <label
                        v-for="servicio in serviciosDeCategoria(categoria.value)"
                        :key="servicio.id"
                        class="flex items-center gap-2"
                    >
                        <input v-model="form.servicios" type="checkbox" :value="servicio.id" />
                        {{ servicio.nombre }}
                    </label>
                </fieldset>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
                >
                    Guardar profesional
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
