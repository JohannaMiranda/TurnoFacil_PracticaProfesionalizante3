<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Boton from '../../../Components/Boton.vue';
import Input from '../../../Components/Input.vue';
import { computed, watch } from 'vue';

const props = defineProps({
    profesional: Object,
    servicios: Array,
});

const categorias = [
    { value: 'unas', label: 'Uñas' },
    { value: 'pestanas_cejas', label: 'Pestañas y cejas' },
];

const form = useForm({
    nombre: props.profesional.nombre,
    apellido: props.profesional.apellido,
    email: props.profesional.email,
    telefono: props.profesional.telefono ?? '',
    especialidades: [...props.profesional.especialidades],
    servicios: [...props.profesional.servicios_ofrecidos],
});

const categoriasElegidas = computed(() => categorias.filter((categoria) => form.especialidades.includes(categoria.value)));

// Solo se ofrecen servicios de las especialidades marcadas.
watch(
    () => [...form.especialidades],
    (elegidas) => {
        const permitidos = props.servicios.filter((s) => elegidas.includes(s.categoria)).map((s) => s.id);

        form.servicios = form.servicios.filter((id) => permitidos.includes(id));
    },
);

function serviciosDeCategoria(categoria) {
    return props.servicios.filter((servicio) => servicio.categoria === categoria);
}

function submit() {
    form.put(`/admin/profesionales/${props.profesional.id}`);
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center justify-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Editar profesional — TurnoFácil</h1>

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
                    id="telefono"
                    label="Celular"
                    v-model="form.telefono"
                    type="tel"
                    autocomplete="tel"
                    :error="form.errors.telefono"
                />

                <fieldset>
                    <legend class="mb-1 block text-sm text-texto-suave">Especialidades</legend>
                    <label v-for="categoria in categorias" :key="categoria.value" class="flex items-center gap-2">
                        <input v-model="form.especialidades" type="checkbox" :value="categoria.value" />
                        {{ categoria.label }}
                    </label>
                    <p v-if="form.errors.especialidades" class="mt-1 text-sm text-peligro">{{ form.errors.especialidades }}</p>
                </fieldset>

                <fieldset v-for="categoria in categoriasElegidas" :key="categoria.value">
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

                <Boton type="submit" :disabled="form.processing">Guardar cambios</Boton>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
