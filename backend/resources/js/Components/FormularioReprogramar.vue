<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';
import Boton from './Boton.vue';
import EncabezadoPagina from './EncabezadoPagina.vue';
import Input from './Input.vue';
import Tarjeta from './Tarjeta.vue';
import { useFechaEfectiva } from '../Composables/useFechaEfectiva';
import { fechaLarga } from '../Composables/fechasDeReserva';

const props = defineProps({
    turno: Object,
    servicio: Object,
    fecha: String,
    horarios: Array,
    // Prefijo de las rutas del rol: '/turnos', '/admin/turnos' o '/profesional/turnos'.
    rutaBase: { type: String, required: true },
    volverHref: { type: String, required: true },
    volverTexto: { type: String, required: true },
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);
const horarioElegido = ref(null);
// Hoy según el servidor (la fecha simulada si hay simulación), nunca new Date().
const { hoy } = useFechaEfectiva();

const form = useForm({
    fecha: props.fecha,
    hora_inicio: '',
});

function cambiarFecha(event) {
    router.get(`${props.rutaBase}/${props.turno.id}/reprogramar`, { fecha: event.target.value });
}

function elegir(horario) {
    horarioElegido.value = horario;
    form.hora_inicio = horario;
}

function confirmarReprogramacion() {
    form.fecha = props.fecha;
    form.put(`${props.rutaBase}/${props.turno.id}/reprogramar`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-5 p-4 sm:p-6">
            <EncabezadoPagina
                titulo="Reprogramar turno"
                :volver-href="volverHref"
                :volver-texto="volverTexto"
            />

            <p v-if="exito" class="rounded-control bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <Tarjeta class="flex flex-col gap-1 bg-superficie-suave">
                <p class="text-sm text-texto-suave">Turno actual</p>
                <p class="font-semibold">
                    <template v-if="turno.clienta">{{ turno.clienta.nombre }} {{ turno.clienta.apellido }} · </template>{{ servicio.nombre }}
                </p>
                <p class="text-sm text-texto-suave">
                    <span class="inline-block first-letter:uppercase">{{ fechaLarga(turno.fecha) }}</span> a las {{ turno.hora_inicio }} hs
                </p>
            </Tarjeta>

            <Tarjeta class="flex flex-col gap-4">
                <Input id="fecha" label="Nueva fecha" :model-value="fecha" :min="hoy" type="date" @change="cambiarFecha" />

                <p v-if="horarios.length === 0" class="text-texto-suave">No hay horarios libres para esta fecha.</p>

                <div v-else>
                    <p class="mb-2 text-sm text-texto-suave">Horarios libres</p>
                    <ul class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                        <li v-for="horario in horarios" :key="horario">
                            <Boton
                                type="button"
                                class="w-full"
                                :variante="horarioElegido === horario ? 'primario' : 'secundario'"
                                :aria-pressed="horarioElegido === horario"
                                @click="elegir(horario)"
                            >
                                {{ horario }}
                            </Boton>
                        </li>
                    </ul>
                </div>

                <p v-if="form.errors.hora_inicio" class="text-sm text-peligro">{{ form.errors.hora_inicio }}</p>

                <Boton
                    v-if="horarioElegido"
                    type="button"
                    :disabled="form.processing"
                    class="self-end"
                    @click="confirmarReprogramacion"
                >
                    Confirmar nuevo horario de las {{ horarioElegido }} hs
                </Boton>
            </Tarjeta>
        </div>
    </AuthenticatedLayout>
</template>
