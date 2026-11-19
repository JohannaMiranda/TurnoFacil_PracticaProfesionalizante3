<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Boton from '../../../Components/Boton.vue';
import EncabezadoPagina from '../../../Components/EncabezadoPagina.vue';
import Input from '../../../Components/Input.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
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
        <div class="mx-auto flex w-full max-w-lg flex-col gap-5 p-4 sm:p-6">
            <EncabezadoPagina
                titulo="Editar profesional"
                :subtitulo="`${profesional.nombre} ${profesional.apellido}`"
                volver-href="/admin/profesionales"
                volver-texto="Volver a las profesionales"
            />

            <Tarjeta como="form" class="flex w-full flex-col gap-5" @submit.prevent="submit">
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

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 font-semibold">Especialidades</legend>
                    <label v-for="categoria in categorias" :key="categoria.value" class="flex cursor-pointer items-start gap-3 rounded-control border border-borde p-3 has-[:checked]:border-primario has-[:checked]:bg-superficie-suave">
                        <input v-model="form.especialidades" type="checkbox" :value="categoria.value" class="mt-1 h-4 w-4 accent-primario" />
                        {{ categoria.label }}
                    </label>
                    <p v-if="form.errors.especialidades" class="mt-1 text-sm text-peligro">{{ form.errors.especialidades }}</p>
                </fieldset>

                <fieldset v-for="categoria in categoriasElegidas" :key="categoria.value" class="flex flex-col gap-2">
                    <legend class="mb-1 font-semibold">Servicios que ofrece · {{ categoria.label }}</legend>
                    <label
                        v-for="servicio in serviciosDeCategoria(categoria.value)"
                        :key="servicio.id"
                        class="flex cursor-pointer items-start gap-3 rounded-control border border-borde p-3 has-[:checked]:border-primario has-[:checked]:bg-superficie-suave"
                    >
                        <input v-model="form.servicios" type="checkbox" :value="servicio.id" class="mt-1 h-4 w-4 accent-primario" />
                        {{ servicio.nombre }}
                    </label>
                </fieldset>

                <Boton type="submit" :disabled="form.processing" class="self-end">Guardar cambios</Boton>
            </Tarjeta>
        </div>
    </AuthenticatedLayout>
</template>
