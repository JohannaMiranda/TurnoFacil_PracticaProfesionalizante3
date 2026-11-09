<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    turno: Object,
    servicio: Object,
    fecha: String,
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
    fecha: props.fecha,
    hora_inicio: '',
});

function cambiarFecha(event) {
    router.get(`/turnos/${props.turno.id}/reprogramar`, { fecha: event.target.value });
}

function elegir(horario) {
    horarioElegido.value = horario;
    form.hora_inicio = horario;
}

function confirmarReprogramacion() {
    form.fecha = props.fecha;
    form.put(`/turnos/${props.turno.id}/reprogramar`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Reprogramar turno — TurnoFácil</h1>

            <p class="text-texto-suave">
                {{ servicio.nombre }} · actualmente {{ turno.fecha }} a las {{ turno.hora_inicio }} hs
            </p>

            <p v-if="exito" class="rounded bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <div class="flex w-full max-w-md flex-col">
                <label for="fecha" class="mb-1 block text-sm text-texto-suave">Nueva fecha</label>
                <input
                    id="fecha"
                    :value="fecha"
                    :min="hoy"
                    type="date"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                    @change="cambiarFecha"
                />
            </div>

            <p v-if="horarios.length === 0" class="text-texto-suave">
                No hay horarios libres para esta fecha.
            </p>

            <ul v-else class="grid w-full max-w-md grid-cols-3 gap-3">
                <li v-for="horario in horarios" :key="horario">
                    <button
                        type="button"
                        class="w-full rounded border px-3 py-2 text-center"
                        :class="horarioElegido === horario ? 'border-primario bg-primario text-primario-texto' : 'border-borde'"
                        @click="elegir(horario)"
                    >
                        {{ horario }}
                    </button>
                </li>
            </ul>

            <p v-if="form.errors.hora_inicio" class="text-sm text-peligro">{{ form.errors.hora_inicio }}</p>

            <button
                v-if="horarioElegido"
                type="button"
                class="rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
                :disabled="form.processing"
                @click="confirmarReprogramacion"
            >
                Confirmar nuevo horario de las {{ horarioElegido }} hs
            </button>

            <Link href="/mis-turnos" class="text-sm text-texto-suave underline">Volver a mis turnos</Link>
        </div>
    </AuthenticatedLayout>
</template>
