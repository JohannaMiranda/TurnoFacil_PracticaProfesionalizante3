<script setup>
import { partesDeFecha, useFechaEfectiva } from '../Composables/useFechaEfectiva';
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

// Barra de fecha y hora simuladas, solo para la presentación: aparece en
// todas las páginas únicamente con SIMULAR_FECHA=true (props.fecha.simulacion
// no es null). Ver docs/fecha-simulada.md.
const page = usePage();
const { ahora, simulacion } = useFechaEfectiva({ reloj: true });

const partes = computed(() => partesDeFecha(ahora.value));
const errores = computed(() => page.props.errors?.fechaSimulada ?? {});

const fecha = ref(partes.value.fecha);
const hora = ref(partes.value.hora);
const enviando = ref(false);

// Al cambiar de simulación (o volver a hoy real), los selectores arrancan
// desde la nueva fecha efectiva.
watch(
    () => page.props.fecha.ahora,
    () => {
        fecha.value = partes.value.fecha;
        hora.value = partes.value.hora;
    },
);

const CLAVE_COLAPSADA = 'turnofacil.barraFechaColapsada';
const colapsada = ref(leerColapsada());

function leerColapsada() {
    try {
        return window.localStorage.getItem(CLAVE_COLAPSADA) === '1';
    } catch {
        return false;
    }
}

function alternar() {
    colapsada.value = !colapsada.value;
    try {
        window.localStorage.setItem(CLAVE_COLAPSADA, colapsada.value ? '1' : '0');
    } catch {
        // Sin almacenamiento disponible, el estado dura solo esta página.
    }
}

const opciones = {
    preserveScroll: true,
    errorBag: 'fechaSimulada',
    onStart: () => (enviando.value = true),
    onFinish: () => (enviando.value = false),
    // Recarga completa: el tema por estación se calcula en el <head>
    // (partials/estacion.blade.php) y solo se recalcula al cargar la página.
    onSuccess: () => window.location.reload(),
};

function irAEseDia() {
    router.post('/fecha-simulada', { fecha: fecha.value, hora: hora.value }, opciones);
}

function volverAHoyReal() {
    router.delete('/fecha-simulada', opciones);
}
</script>

<template>
    <aside
        v-if="simulacion"
        class="fixed right-4 bottom-4 left-4 z-50 rounded border border-borde bg-superficie p-3 text-sm text-texto shadow-lg sm:left-auto sm:max-w-md"
        aria-label="Fecha y hora simuladas para la presentación"
    >
        <div class="flex items-center justify-between gap-3">
            <p>
                <span class="font-semibold">{{ simulacion.simulando ? 'Hoy (simulado):' : 'Hoy (real):' }}</span>
                {{ partes.diaSemana }}, {{ partes.fechaLegible }} {{ partes.hora }}
            </p>
            <button
                type="button"
                class="rounded border border-borde px-2 leading-6 hover:bg-superficie-suave"
                :aria-expanded="!colapsada"
                :aria-label="colapsada ? 'Expandir la barra de fecha simulada' : 'Colapsar la barra de fecha simulada'"
                @click="alternar"
            >
                {{ colapsada ? '+' : '−' }}
            </button>
        </div>

        <form v-if="!colapsada" class="mt-3 flex flex-wrap items-end gap-2" @submit.prevent="irAEseDia">
            <label class="flex flex-col gap-1">
                <span class="text-xs text-texto-suave">Fecha</span>
                <input v-model="fecha" type="date" required class="rounded border border-borde bg-superficie px-2 py-1" />
            </label>
            <label class="flex flex-col gap-1">
                <span class="text-xs text-texto-suave">Hora</span>
                <input v-model="hora" type="time" required class="rounded border border-borde bg-superficie px-2 py-1" />
            </label>
            <button type="submit" :disabled="enviando" class="rounded bg-primario px-3 py-1 text-primario-texto disabled:opacity-60">
                Ir a ese día
            </button>
            <button
                type="button"
                :disabled="enviando || !simulacion.simulando"
                class="rounded border border-borde px-3 py-1 hover:bg-superficie-suave disabled:opacity-60"
                @click="volverAHoyReal"
            >
                Volver a hoy real
            </button>
            <p v-if="errores.fecha || errores.hora" class="w-full text-peligro" role="alert">
                {{ errores.fecha || errores.hora }}
            </p>
        </form>
    </aside>
</template>
