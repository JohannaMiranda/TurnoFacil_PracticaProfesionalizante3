<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Boton from '../../../Components/Boton.vue';
import Input from '../../../Components/Input.vue';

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
                <Input
                    id="nombre"
                    label="Nombre"
                    v-model="form.nombre"
                    type="text"
                    :error="form.errors.nombre"
                />

                <Input
                    id="apellido"
                    label="Apellido"
                    v-model="form.apellido"
                    type="text"
                    :error="form.errors.apellido"
                />

                <Input
                    id="email"
                    label="Email"
                    v-model="form.email"
                    type="email"
                    :error="form.errors.email"
                />

                <Input
                    id="password"
                    label="Contraseña inicial"
                    v-model="form.password"
                    type="password"
                    :error="form.errors.password"
                />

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

                <Boton type="submit" :disabled="form.processing">Guardar profesional</Boton>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
