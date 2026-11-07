<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    combo: Object,
    fecha: String,
    profesionales: Array,
    profesionalId: [Number, String, null],
    mixto: Boolean,
    horarios: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);
const horarioElegido = ref(null);
const ahora = new Date();
const hoy = `${ahora.getFullYear()}-${String(ahora.getMonth() + 1).padStart(2, '0')}-${String(ahora.getDate()).padStart(2, '0')}`;

const form = useForm({
    combo_id: props.combo.id,
    profesional_id: props.profesionalId ?? '',
    fecha: props.fecha,
    hora_inicio: '',
});

function cambiarFecha(event) {
    router.get(`/reservar/combo/${props.combo.id}/horarios`, {
        fecha: event.target.value,
        profesional_id: form.profesional_id || undefined,
    });
}

function cambiarProfesional(event) {
    router.get(`/reservar/combo/${props.combo.id}/horarios`, {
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

            <p class="text-gray-600">{{ combo.nombre }} · {{ combo.duracion_minutos }} min · ${{ combo.precio }}</p>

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

            <p v-if="mixto" class="text-sm text-gray-600">
                Este combo lo atienden dos profesionales a la vez; el sistema asigna la pareja disponible.
            </p>

            <div v-else class="flex w-full max-w-md flex-col">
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
