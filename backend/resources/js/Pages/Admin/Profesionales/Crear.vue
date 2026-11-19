<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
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

// El alta se hace en tres pasos dentro de un único formulario: datos
// personales, especialidad y, según la especialidad elegida, los servicios.
const paso = ref(1);

const form = useForm({
    nombre: '',
    apellido: '',
    email: '',
    telefono: '',
    password: '',
    especialidades: [],
    servicios: [],
});

const categoriasElegidas = computed(() => categorias.filter((categoria) => form.especialidades.includes(categoria.value)));

function serviciosDeCategoria(categoria) {
    return props.servicios.filter((servicio) => servicio.categoria === categoria);
}

// Si se desmarca una especialidad, se descartan los servicios de ese rubro.
watch(
    () => [...form.especialidades],
    (elegidas) => {
        const permitidos = props.servicios.filter((s) => elegidas.includes(s.categoria)).map((s) => s.id);

        form.servicios = form.servicios.filter((id) => permitidos.includes(id));
    },
);

// Si el servidor rechaza algún dato, se vuelve al paso donde está el error.
watch(
    () => form.errors,
    (errores) => {
        if (['nombre', 'apellido', 'email', 'telefono', 'password'].some((campo) => errores[campo])) {
            paso.value = 1;
        } else if (errores.especialidades) {
            paso.value = 2;
        }
    },
);

const patronTelefono = /^[0-9+()\s-]{6,30}$/;

function continuarDesdeDatos() {
    form.clearErrors();

    const faltantes = {
        nombre: 'Ingresá el nombre.',
        apellido: 'Ingresá el apellido.',
        email: 'Ingresá el email.',
        telefono: 'Ingresá el número de celular.',
        password: 'Ingresá la contraseña inicial.',
    };

    Object.entries(faltantes).forEach(([campo, mensaje]) => {
        if (String(form[campo]).trim() === '') {
            form.setError(campo, mensaje);
        }
    });

    if (!form.errors.telefono && !patronTelefono.test(form.telefono)) {
        form.setError('telefono', 'El celular solo puede tener números, espacios y los símbolos + - ( ).');
    }

    if (Object.keys(form.errors).length === 0) {
        paso.value = 2;
    }
}

function continuarDesdeEspecialidad() {
    form.clearErrors();

    if (form.especialidades.length === 0) {
        form.setError('especialidades', 'Elegí al menos una especialidad.');

        return;
    }

    paso.value = 3;
}

function submit() {
    // Enter en los pasos 1 y 2 avanza de paso; solo el último guarda.
    if (paso.value === 1) {
        continuarDesdeDatos();

        return;
    }

    if (paso.value === 2) {
        continuarDesdeEspecialidad();

        return;
    }

    form.post('/admin/profesionales');
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center justify-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Nueva profesional — TurnoFácil</h1>

            <p class="text-sm text-texto-suave" aria-live="polite">Paso {{ paso }} de 3</p>

            <form class="flex w-full max-w-sm flex-col gap-4" @submit.prevent="submit">
                <template v-if="paso === 1">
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

                    <Input
                        id="password"
                        label="Contraseña inicial"
                        v-model="form.password"
                        type="password"
                        :error="form.errors.password"
                    />

                    <Boton type="button" @click="continuarDesdeDatos">Continuar</Boton>
                </template>

                <template v-else-if="paso === 2">
                    <fieldset>
                        <legend class="mb-1 block text-sm text-texto-suave">Especialidad</legend>
                        <label v-for="categoria in categorias" :key="categoria.value" class="flex items-center gap-2">
                            <input v-model="form.especialidades" type="checkbox" :value="categoria.value" />
                            {{ categoria.label }}
                        </label>
                        <p v-if="form.errors.especialidades" class="mt-1 text-sm text-peligro">
                            {{ form.errors.especialidades }}
                        </p>
                    </fieldset>

                    <div class="flex gap-3">
                        <Boton type="button" variante="secundario" @click="paso = 1">Volver</Boton>
                        <Boton type="button" @click="continuarDesdeEspecialidad">Continuar</Boton>
                    </div>
                </template>

                <template v-else>
                    <fieldset v-for="categoria in categoriasElegidas" :key="categoria.value">
                        <legend class="mb-1 block text-sm text-texto-suave">
                            Servicios que ofrece — {{ categoria.label }}
                        </legend>
                        <p v-if="serviciosDeCategoria(categoria.value).length === 0" class="text-sm text-texto-suave">
                            Todavía no hay servicios cargados en este rubro.
                        </p>
                        <label
                            v-for="servicio in serviciosDeCategoria(categoria.value)"
                            :key="servicio.id"
                            class="flex items-center gap-2"
                        >
                            <input v-model="form.servicios" type="checkbox" :value="servicio.id" />
                            {{ servicio.nombre }}
                        </label>
                    </fieldset>

                    <div class="flex gap-3">
                        <Boton type="button" variante="secundario" @click="paso = 2">Volver</Boton>
                        <Boton type="submit" :disabled="form.processing">Guardar profesional</Boton>
                    </div>
                </template>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
