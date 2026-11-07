<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    servicio: Object,
    fecha: String,
    profesionales: Array,
    profesionalId: [Number, String, null],
    adicionalesDisponibles: Array,
    horarios: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);
const horarioElegido = ref(null);
// No usa toISOString(): convierte a UTC y corre la fecha un día en zonas
// horarias adelantadas respecto de UTC. Se calcula a partir de los
// componentes locales de la fecha actual, como en Admin/Agenda/Index.vue.
const ahora = new Date();
const hoy = `${ahora.getFullYear()}-${String(ahora.getMonth() + 1).padStart(2, '0')}-${String(ahora.getDate()).padStart(2, '0')}`;

const form = useForm({
    servicio_id: props.servicio.id,
    profesional_id: props.profesionalId ?? '',
    fecha: props.fecha,
    hora_inicio: '',
    adicionales: [],
    a_domicilio: false,
    direccion: '',
    servicio_ajeno: false,
    recargo_servicio_ajeno: '',
});

// Resumen informativo (RF-R06): precio y duración estimados con los
// adicionales elegidos. No valida disponibilidad por sí solo — eso lo hace
// el servidor al confirmar, con la duración total real (ver TurnoController).
const duracionEstimada = computed(() => {
    const adicionales = props.adicionalesDisponibles.filter((a) => form.adicionales.includes(a.id));

    return Number(props.servicio.duracion_minutos) + adicionales.reduce((total, a) => total + Number(a.duracion_max), 0);
});

const precioEstimado = computed(() => {
    const adicionales = props.adicionalesDisponibles.filter((a) => form.adicionales.includes(a.id));
    const recargo = form.servicio_ajeno ? Number(form.recargo_servicio_ajeno || 0) : 0;

    return adicionales.reduce((total, a) => total + Number(a.precio), 0) + recargo;
});

function cambiarFecha(event) {
    router.get(`/reservar/${props.servicio.id}/horarios`, {
        fecha: event.target.value,
        profesional_id: form.profesional_id || undefined,
    });
}

function cambiarProfesional(event) {
    router.get(`/reservar/${props.servicio.id}/horarios`, {
        fecha: props.fecha,
        profesional_id: event.target.value || undefined,
    });
}

function elegir(horario) {
    horarioElegido.value = horario;
    form.hora_inicio = horario;
}

function confirmarReserva() {
    form.post('/turnos', {
        preserveScroll: true,
        onSuccess: () => {
            horarioElegido.value = null;
            form.reset('hora_inicio');
        },
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Horarios disponibles — TurnoFácil</h1>

            <p class="text-gray-600">{{ servicio.nombre }} · {{ duracionEstimada }} min estimados</p>

            <p v-if="exito" class="rounded bg-green-50 px-4 py-2 text-green-800">{{ exito }}</p>

            <div class="flex w-full max-w-md flex-col">
                <label for="fecha" class="mb-1 block text-sm text-gray-700">Fecha</label>
                <input
                    id="fecha"
                    :value="fecha"
                    :min="hoy"
                    type="date"
                    class="w-full rounded border border-gray-300 px-3 py-2"
                    @change="cambiarFecha"
                />
            </div>

            <div class="flex w-full max-w-md flex-col">
                <label for="profesional_id" class="mb-1 block text-sm text-gray-700">Profesional</label>
                <select
                    id="profesional_id"
                    :value="profesionalId ?? ''"
                    class="w-full rounded border border-gray-300 px-3 py-2"
                    @change="cambiarProfesional"
                >
                    <option value="">Cualquiera disponible</option>
                    <option v-for="profesional in profesionales" :key="profesional.id" :value="profesional.id">
                        {{ profesional.nombre }} {{ profesional.apellido }}
                    </option>
                </select>
                <p v-if="form.errors.profesional_id" class="mt-1 text-sm text-red-600">{{ form.errors.profesional_id }}</p>
            </div>

            <fieldset v-if="adicionalesDisponibles.length > 0" class="w-full max-w-md">
                <legend class="mb-1 block text-sm text-gray-700">Adicionales</legend>
                <label v-for="adicional in adicionalesDisponibles" :key="adicional.id" class="flex items-center gap-2">
                    <input v-model="form.adicionales" type="checkbox" :value="adicional.id" />
                    {{ adicional.nombre }} (+{{ adicional.duracion_max }} min, +${{ adicional.precio }})
                </label>
            </fieldset>

            <div class="w-full max-w-md">
                <label class="flex items-center gap-2">
                    <input v-model="form.a_domicilio" type="checkbox" />
                    A domicilio
                </label>
                <div v-if="form.a_domicilio" class="mt-2">
                    <label for="direccion" class="mb-1 block text-sm text-gray-700">Dirección</label>
                    <input
                        id="direccion"
                        v-model="form.direccion"
                        type="text"
                        class="w-full rounded border border-gray-300 px-3 py-2"
                    />
                    <p v-if="form.errors.direccion" class="mt-1 text-sm text-red-600">{{ form.errors.direccion }}</p>
                </div>
            </div>

            <div class="w-full max-w-md">
                <label class="flex items-center gap-2">
                    <input v-model="form.servicio_ajeno" type="checkbox" />
                    Servicio ajeno (trabajo hecho en otro lugar)
                </label>
                <div v-if="form.servicio_ajeno" class="mt-2">
                    <label for="recargo_servicio_ajeno" class="mb-1 block text-sm text-gray-700">Recargo</label>
                    <input
                        id="recargo_servicio_ajeno"
                        v-model="form.recargo_servicio_ajeno"
                        type="number"
                        min="0"
                        step="0.01"
                        class="w-full rounded border border-gray-300 px-3 py-2"
                    />
                    <p v-if="form.errors.recargo_servicio_ajeno" class="mt-1 text-sm text-red-600">
                        {{ form.errors.recargo_servicio_ajeno }}
                    </p>
                </div>
            </div>

            <p class="text-gray-700">
                Precio estimado: ${{ servicio.precio }} + ${{ precioEstimado }} de adicionales/recargo
            </p>

            <p v-if="horarios.length === 0" class="text-gray-600">
                No hay horarios libres para esta fecha.
            </p>

            <ul v-else class="grid w-full max-w-md grid-cols-3 gap-3">
                <li v-for="horario in horarios" :key="horario">
                    <button
                        type="button"
                        class="w-full rounded border px-3 py-2 text-center"
                        :class="horarioElegido === horario ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300'"
                        @click="elegir(horario)"
                    >
                        {{ horario }}
                    </button>
                </li>
            </ul>

            <p v-if="form.errors.hora_inicio" class="text-sm text-red-600">{{ form.errors.hora_inicio }}</p>

            <button
                v-if="horarioElegido"
                type="button"
                class="rounded bg-gray-900 px-4 py-2 text-white disabled:opacity-50"
                :disabled="form.processing"
                @click="confirmarReserva"
            >
                Confirmar reserva de las {{ horarioElegido }} hs
            </button>
        </div>
    </AuthenticatedLayout>
</template>
