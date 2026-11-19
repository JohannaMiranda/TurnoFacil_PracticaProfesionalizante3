<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import AvisoSinTurnos from '../../Components/AvisoSinTurnos.vue';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';
import PasoReserva from '../../Components/PasoReserva.vue';
import { useFechaEfectiva } from '../../Composables/useFechaEfectiva';
import { formatearPrecio } from '../../Composables/formatearPrecio';
import { fechaLarga } from '../../Composables/fechasDeReserva';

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
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-5 p-4 sm:p-6">
            <header>
                <p class="text-sm text-texto-suave">Reservar combo</p>
                <h1 class="text-3xl font-semibold">{{ combo.nombre }}</h1>
                <p class="text-texto-suave">{{ combo.duracion_minutos }} min estimados</p>
            </header>

            <p v-if="exito" class="rounded-control bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <PasoReserva :numero="1" :titulo="mixto ? 'Fecha' : 'Profesional y fecha'">
                <p v-if="mixto" class="text-sm text-texto-suave">
                    Este combo lo atienden dos profesionales a la vez; el sistema asigna la pareja disponible.
                </p>

                <div v-else class="flex flex-col">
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

            <PasoReserva :numero="2" titulo="Elegí el horario">
                <p class="-mt-2 text-sm text-texto-suave first-letter:uppercase">{{ fechaLarga(fecha) }}</p>

                <AvisoSinTurnos
                    v-if="horarios.length === 0"
                    :fecha="fecha"
                    :detalle="combo.nombre"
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
                    <p class="text-sm text-texto-suave">Precio del combo</p>
                    <p class="text-2xl font-semibold">{{ formatearPrecio(combo.precio) }}</p>
                </div>

                <Boton v-if="horarioElegido" type="button" :disabled="form.processing" @click="confirmarReserva">
                    Confirmar reserva de las {{ horarioElegido }} hs
                </Boton>
                <p v-else class="text-sm text-texto-suave">Elegí un horario para confirmar.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
