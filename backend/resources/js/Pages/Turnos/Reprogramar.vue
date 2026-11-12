<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';
import { useFechaEfectiva } from '../../Composables/useFechaEfectiva';

const props = defineProps({
    turno: Object,
    servicio: Object,
    fecha: String,
    horarios: Array,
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

            <Input
                class="w-full max-w-md"
                id="fecha"
                label="Nueva fecha"
                :model-value="fecha"
                :min="hoy"
                type="date"
                @change="cambiarFecha"
            />

            <p v-if="horarios.length === 0" class="text-texto-suave">
                No hay horarios libres para esta fecha.
            </p>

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
                @click="confirmarReprogramacion"
            >
                Confirmar nuevo horario de las {{ horarioElegido }} hs
            </Boton>

            <Link href="/mis-turnos" class="text-sm text-texto-suave underline">Volver a mis turnos</Link>
        </div>
    </AuthenticatedLayout>
</template>
