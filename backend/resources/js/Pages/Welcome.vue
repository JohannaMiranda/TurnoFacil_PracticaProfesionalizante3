<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import BotonWhatsApp from '../Components/BotonWhatsApp.vue';
import UbicacionLocal from '../Components/UbicacionLocal.vue';

defineProps({
    appName: {
        type: String,
        default: 'TurnoFácil',
    },
});

// Piezas de la decoración por estación (estilos en app.css): posición
// horizontal, tamaño, duración y demora de la caída, y posición vertical
// fija para cuando se prefiere movimiento reducido.
const piezas = [
    { x: '6%', tam: '0.9rem', duracion: '16s', demora: '0s', y: '12%' },
    { x: '18%', tam: '0.7rem', duracion: '13s', demora: '-4s', y: '64%' },
    { x: '31%', tam: '1rem', duracion: '18s', demora: '-9s', y: '30%' },
    { x: '47%', tam: '0.6rem', duracion: '14s', demora: '-2s', y: '82%' },
    { x: '62%', tam: '0.85rem', duracion: '17s', demora: '-11s', y: '18%' },
    { x: '74%', tam: '0.7rem', duracion: '12s', demora: '-6s', y: '56%' },
    { x: '86%', tam: '1rem', duracion: '19s', demora: '-14s', y: '38%' },
    { x: '94%', tam: '0.65rem', duracion: '15s', demora: '-8s', y: '74%' },
];

// Con la pestaña oculta la decoración queda en pausa (.pausada en app.css).
const pausada = ref(false);

function actualizarPausa() {
    pausada.value = document.visibilityState === 'hidden';
}

onMounted(() => {
    actualizarPausa();
    document.addEventListener('visibilitychange', actualizarPausa);
});

onUnmounted(() => {
    document.removeEventListener('visibilitychange', actualizarPausa);
});
</script>

<template>
    <div class="relative flex min-h-screen flex-col items-center justify-center gap-6 p-6 text-center">
        <div class="decoracion-estacion" :class="{ pausada }" aria-hidden="true">
            <span
                v-for="(pieza, indice) in piezas"
                :key="indice"
                :style="{ '--x': pieza.x, '--tam': pieza.tam, '--duracion': pieza.duracion, '--demora': pieza.demora, '--y': pieza.y }"
            ></span>
        </div>

        <div class="relative z-10 flex flex-col gap-2">
            <h1 class="text-3xl font-semibold">{{ appName }}</h1>
            <p class="text-texto-suave">Gestión de turnos, clientas y servicios para un emprendimiento de manicura.</p>
        </div>

        <div class="relative z-10 flex gap-3">
            <a href="/login" class="rounded bg-primario px-4 py-2 text-primario-texto">Iniciar sesión</a>
            <a href="/registro" class="rounded border border-borde bg-superficie px-4 py-2 hover:bg-superficie-suave">Crear cuenta</a>
        </div>

        <UbicacionLocal class="relative z-10" />

        <BotonWhatsApp />
    </div>
</template>
