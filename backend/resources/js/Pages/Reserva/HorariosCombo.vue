<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import AvisoSinTurnos from '../../Components/AvisoSinTurnos.vue';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';
import { useFechaEfectiva } from '../../Composables/useFechaEfectiva';
import { formatearPrecio } from '../../Composables/formatearPrecio';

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
// Hoy según el servidor (la fecha simulada si hay simulación), nunca new Date().
const { hoy } = useFechaEfectiva();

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

function verOtraFecha(nuevaFecha) {
    router.get(`/reservar/combo/${props.combo.id}/horarios`, {
        fecha: nuevaFecha,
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

            <p class="text-texto-suave">{{ combo.nombre }} · {{ combo.duracion_minutos }} min · {{ formatearPrecio(combo.precio) }}</p>

            <p v-if="exito" class="rounded bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <Input
                class="w-full max-w-md"
                id="fecha"
                label="Fecha"
                :model-value="fecha"
                :min="hoy"
                type="date"
                @change="cambiarFecha"
            />

            <p v-if="mixto" class="text-sm text-texto-suave">
                Este combo lo atienden dos profesionales a la vez; el sistema asigna la pareja disponible.
            </p>

            <div v-else class="flex w-full max-w-md flex-col">
                <label for="profesional_id" class="mb-1 block text-sm text-texto-suave">Profesional</label>
                <select
                    id="profesional_id"
                    :value="profesionalId ?? ''"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                    @change="cambiarProfesional"
                >
                    <option value="">Cualquiera disponible</option>
                    <option v-for="profesional in profesionales" :key="profesional.id" :value="profesional.id">
                        {{ profesional.nombre }} {{ profesional.apellido }}
                    </option>
                </select>
                <p v-if="form.errors.profesional_id" class="mt-1 text-sm text-peligro">{{ form.errors.profesional_id }}</p>
            </div>

            <AvisoSinTurnos
                v-if="horarios.length === 0"
                :fecha="fecha"
                :detalle="combo.nombre"
                :con-profesional="Boolean(profesionalId)"
                @otra-fecha="verOtraFecha"
                @cualquier-profesional="cambiarProfesional({ target: { value: '' } })"
            />

            <ul v-else class="grid w-full max-w-md grid-cols-3 gap-3">
                <li v-for="horario in horarios" :key="horario">
                    <Boton
                        type="button"
                        class="w-full"
                        :variante="horarioElegido === horario ? 'primario' : 'secundario'"
                        @click="elegir(horario)"
                    >
                        {{ horario }}
                    </Boton>
                </li>
            </ul>

            <p v-if="form.errors.hora_inicio" class="text-sm text-peligro">{{ form.errors.hora_inicio }}</p>

            <Boton
                v-if="horarioElegido"
                type="button"
                :disabled="form.processing"
                @click="confirmarReserva"
            >
                Confirmar reserva de las {{ horarioElegido }} hs
            </Boton>
        </div>
    </AuthenticatedLayout>
</template>
