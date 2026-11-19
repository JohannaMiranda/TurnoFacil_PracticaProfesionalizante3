<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import AvisoSinTurnos from '../../Components/AvisoSinTurnos.vue';
import Boton from '../../Components/Boton.vue';
import DireccionDomicilio from '../../Components/DireccionDomicilio.vue';
import Input from '../../Components/Input.vue';
import { useFechaEfectiva } from '../../Composables/useFechaEfectiva';
import { formatearPrecio } from '../../Composables/formatearPrecio';

const props = defineProps({
    servicio: Object,
    fecha: String,
    profesionales: Array,
    profesionalId: [Number, String, null],
    adicionalesDisponibles: Array,
    horarios: Array,
    recargoServicioAjeno: Number,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);
const horarioElegido = ref(null);
// Hoy según el servidor (la fecha simulada si hay simulación), nunca new Date().
const { hoy } = useFechaEfectiva();

const form = useForm({
    servicio_id: props.servicio.id,
    profesional_id: props.profesionalId ?? '',
    fecha: props.fecha,
    hora_inicio: '',
    adicionales: [],
    a_domicilio: false,
    direccion: '',
    servicio_ajeno: false,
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
    const recargo = form.servicio_ajeno ? Number(props.recargoServicioAjeno) : 0;

    return adicionales.reduce((total, a) => total + Number(a.precio), 0) + recargo;
});

function cambiarFecha(event) {
    router.get(`/reservar/${props.servicio.id}/horarios`, {
        fecha: event.target.value,
        profesional_id: form.profesional_id || undefined,
    });
}

function verOtraFecha(nuevaFecha) {
    router.get(`/reservar/${props.servicio.id}/horarios`, {
        fecha: nuevaFecha,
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

            <p class="text-texto-suave">{{ servicio.nombre }} · {{ duracionEstimada }} min estimados</p>

            <p v-if="exito" class="rounded bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <div class="flex w-full max-w-md flex-col">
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

            <Input
                class="w-full max-w-md"
                id="fecha"
                label="Fecha"
                :model-value="fecha"
                :min="hoy"
                type="date"
                @change="cambiarFecha"
            />

            <AvisoSinTurnos
                v-if="horarios.length === 0"
                :fecha="fecha"
                :detalle="servicio.nombre"
                :con-profesional="Boolean(profesionalId)"
                @otra-fecha="verOtraFecha"
                @cualquier-profesional="cambiarProfesional({ target: { value: '' } })"
            />

            <fieldset v-if="adicionalesDisponibles.length > 0" class="w-full max-w-md">
                <legend class="mb-1 block text-sm text-texto-suave">Adicionales</legend>
                <label v-for="adicional in adicionalesDisponibles" :key="adicional.id" class="flex items-center gap-2">
                    <input v-model="form.adicionales" type="checkbox" :value="adicional.id" />
                    {{ adicional.nombre }} (+{{ adicional.duracion_max }} min, +{{ formatearPrecio(adicional.precio) }})
                </label>
            </fieldset>

            <div class="w-full max-w-md">
                <label class="flex items-center gap-2">
                    <input v-model="form.a_domicilio" type="checkbox" />
                    A domicilio
                </label>
                <DireccionDomicilio
                    v-if="form.a_domicilio"
                    class="mt-2"
                    v-model="form.direccion"
                    :error="form.errors.direccion"
                />
            </div>

            <div class="w-full max-w-md">
                <label class="flex items-center gap-2">
                    <input v-model="form.servicio_ajeno" type="checkbox" />
                    Vengo con un trabajo hecho en otro salón (retiro o corrección, +{{ formatearPrecio(recargoServicioAjeno) }})
                </label>
            </div>

            <p class="text-texto-suave">
                Precio estimado: {{ formatearPrecio(servicio.precio) }} + {{ formatearPrecio(precioEstimado) }} de adicionales/recargo
            </p>

            <ul v-if="horarios.length > 0" class="grid w-full max-w-md grid-cols-3 gap-3">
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
