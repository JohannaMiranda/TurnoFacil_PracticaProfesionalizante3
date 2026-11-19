<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import AvisoSinTurnos from '../../Components/AvisoSinTurnos.vue';
import Boton from '../../Components/Boton.vue';
import DireccionDomicilio from '../../Components/DireccionDomicilio.vue';
import Input from '../../Components/Input.vue';
import PasoReserva from '../../Components/PasoReserva.vue';
import { useFechaEfectiva } from '../../Composables/useFechaEfectiva';
import { formatearPrecio } from '../../Composables/formatearPrecio';
import { fechaLarga } from '../../Composables/fechasDeReserva';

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

const precioTotal = computed(() => Number(props.servicio.precio) + precioEstimado.value);
const hayExtras = computed(() => form.adicionales.length > 0 || form.servicio_ajeno);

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

// Clases compartidas por las opciones tipo casilla (adicionales, domicilio, trabajo ajeno).
const claseOpcion =
    'flex cursor-pointer items-start gap-3 rounded-control border border-borde p-3 has-[:checked]:border-primario has-[:checked]:bg-superficie-suave';
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-5 p-4 sm:p-6">
            <header>
                <p class="text-sm text-texto-suave">Reservar turno</p>
                <h1 class="text-3xl font-semibold">{{ servicio.nombre }}</h1>
                <p class="text-texto-suave">{{ duracionEstimada }} min estimados</p>
            </header>

            <p v-if="exito" class="rounded-control bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <PasoReserva :numero="1" titulo="Profesional y fecha">
                <div class="flex flex-col">
                    <label for="profesional_id" class="mb-1 block text-sm text-texto-suave">Profesional</label>
                    <select
                        id="profesional_id"
                        :value="profesionalId ?? ''"
                        class="w-full rounded-control border border-borde bg-superficie px-3 py-2"
                        @change="cambiarProfesional"
                    >
                        <option value="">Cualquiera disponible</option>
                        <option v-for="profesional in profesionales" :key="profesional.id" :value="profesional.id">
                            {{ profesional.nombre }} {{ profesional.apellido }}
                        </option>
                    </select>
                    <p v-if="form.errors.profesional_id" class="mt-1 text-sm text-peligro">{{ form.errors.profesional_id }}</p>
                </div>

                <Input id="fecha" label="Fecha" :model-value="fecha" :min="hoy" type="date" @change="cambiarFecha" />
            </PasoReserva>

            <PasoReserva :numero="2" titulo="Personalizá tu turno">
                <fieldset v-if="adicionalesDisponibles.length > 0" class="flex flex-col gap-2">
                    <legend class="mb-1 text-sm text-texto-suave">Adicionales (opcionales)</legend>
                    <label v-for="adicional in adicionalesDisponibles" :key="adicional.id" :class="claseOpcion">
                        <input v-model="form.adicionales" type="checkbox" :value="adicional.id" class="mt-1 h-4 w-4 accent-primario" />
                        <span class="flex flex-1 flex-wrap items-baseline justify-between gap-x-3">
                            <span>{{ adicional.nombre }}</span>
                            <span class="text-sm text-texto-suave">
                                +{{ adicional.duracion_max }} min · +{{ formatearPrecio(adicional.precio) }}
                            </span>
                        </span>
                    </label>
                </fieldset>

                <div>
                    <label :class="claseOpcion">
                        <input v-model="form.a_domicilio" type="checkbox" class="mt-1 h-4 w-4 accent-primario" />
                        <span>
                            A domicilio
                            <span class="block text-sm text-texto-suave">La profesional va hasta tu casa.</span>
                        </span>
                    </label>
                    <DireccionDomicilio
                        v-if="form.a_domicilio"
                        class="mt-3"
                        v-model="form.direccion"
                        :error="form.errors.direccion"
                    />
                </div>

                <label :class="claseOpcion">
                    <input v-model="form.servicio_ajeno" type="checkbox" class="mt-1 h-4 w-4 accent-primario" />
                    <span class="flex flex-1 flex-wrap items-baseline justify-between gap-x-3">
                        <span>
                            Vengo con un trabajo hecho en otro salón
                            <span class="block text-sm text-texto-suave">Para retiro o corrección.</span>
                        </span>
                        <span class="text-sm text-texto-suave">+{{ formatearPrecio(recargoServicioAjeno) }}</span>
                    </span>
                </label>
            </PasoReserva>

            <PasoReserva :numero="3" titulo="Elegí el horario">
                <p class="-mt-2 text-sm text-texto-suave first-letter:uppercase">{{ fechaLarga(fecha) }}</p>

                <AvisoSinTurnos
                    v-if="horarios.length === 0"
                    :fecha="fecha"
                    :detalle="servicio.nombre"
                    :con-profesional="Boolean(profesionalId)"
                    @otra-fecha="verOtraFecha"
                    @cualquier-profesional="cambiarProfesional({ target: { value: '' } })"
                />

                <ul v-else class="grid grid-cols-3 gap-3 sm:grid-cols-4">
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

                <p v-if="form.errors.hora_inicio" class="text-sm text-peligro">{{ form.errors.hora_inicio }}</p>
            </PasoReserva>

            <section
                class="sticky bottom-20 flex flex-wrap sm:bottom-2 items-center justify-between gap-4 rounded-tarjeta border border-borde bg-superficie p-4 shadow-tarjeta"
                aria-label="Resumen de la reserva"
            >
                <div>
                    <p class="text-sm text-texto-suave">
                        Precio estimado
                        <span v-if="hayExtras">
                            (base {{ formatearPrecio(servicio.precio) }} + {{ formatearPrecio(precioEstimado) }} extras)
                        </span>
                    </p>
                    <p class="text-2xl font-semibold">{{ formatearPrecio(precioTotal) }}</p>
                </div>

                <Boton v-if="horarioElegido" type="button" :disabled="form.processing" @click="confirmarReserva">
                    Confirmar reserva de las {{ horarioElegido }} hs
                </Boton>
                <p v-else class="text-sm text-texto-suave">Elegí un horario para confirmar.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
