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

const servicios = [
    {
        titulo: 'Uñas',
        descripcion: 'Esmaltado, semipermanente y diseños para manos y pies, con la profesional que prefieras.',
        // Destello (brillo del esmalte); decorativo.
        icono: 'M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9ZM19 16l.7 1.8 1.8.7-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7Z',
    },
    {
        titulo: 'Pestañas y cejas',
        descripcion: 'Lifting, extensiones y diseño de cejas para una mirada cuidada todos los días.',
        // Ojo con pestañas; decorativo.
        icono: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
    },
];

const pasos = [
    { numero: 1, titulo: 'Creá tu cuenta', descripcion: 'Te registrás en un minuto, solo con tus datos de contacto.' },
    { numero: 2, titulo: 'Elegí tu servicio', descripcion: 'Mirá el catálogo, sumá adicionales y elegí profesional, día y horario.' },
    { numero: 3, titulo: 'Recibí tu turno', descripcion: 'Reservás y listo. Podés reprogramar o cancelar desde "Mis turnos".' },
];

// Con la pestaña oculta la decoración queda en pausa (.pausada en app.css).
const pausada = ref(false);

function actualizarPausa() {
    pausada.value = document.visibilityState === 'hidden';
}

// Las secciones con .aparecer entran con un fundido al llegar a pantalla.
// Mientras no esté listo (o sin IntersectionObserver) todo se ve normal.
const raiz = ref(null);
const animar = ref(false);
let observador = null;

onMounted(() => {
    actualizarPausa();
    document.addEventListener('visibilitychange', actualizarPausa);

    if (typeof IntersectionObserver === 'undefined' || !raiz.value) {
        return;
    }

    animar.value = true;
    observador = new IntersectionObserver(
        (entradas) => {
            entradas.forEach((entrada) => {
                if (entrada.isIntersecting) {
                    entrada.target.classList.add('visible');
                    observador.unobserve(entrada.target);
                }
            });
        },
        { threshold: 0.15 },
    );
    raiz.value.querySelectorAll('.aparecer').forEach((elemento) => observador.observe(elemento));
});

onUnmounted(() => {
    document.removeEventListener('visibilitychange', actualizarPausa);
    observador?.disconnect();
});
</script>

<template>
    <div ref="raiz" class="relative flex min-h-screen flex-col" :class="{ animar }">
        <div class="decoracion-estacion" :class="{ pausada }" aria-hidden="true">
            <span
                v-for="(pieza, indice) in piezas"
                :key="indice"
                :style="{ '--x': pieza.x, '--tam': pieza.tam, '--duracion': pieza.duracion, '--demora': pieza.demora, '--y': pieza.y }"
            ></span>
        </div>

        <header class="relative z-10 flex items-center justify-between px-6 py-4">
            <span class="text-lg font-semibold">{{ appName }}</span>
            <nav class="flex items-center gap-3 text-sm">
                <a href="/login" class="rounded-control px-3 py-2 hover:bg-superficie-suave">Iniciar sesión</a>
                <a
                    href="/registro"
                    class="rounded-control bg-primario px-4 py-2 font-medium text-primario-texto transition-colors duration-150 hover:opacity-90"
                >
                    Crear cuenta
                </a>
            </nav>
        </header>

        <main class="relative z-10 flex flex-1 flex-col items-center gap-20 px-6 pb-16">
            <section class="flex max-w-2xl flex-col items-center gap-6 pt-12 text-center sm:pt-20">
                <p class="rounded-full border border-borde bg-superficie px-4 py-1 text-sm text-texto-suave">
                    Uñas · Pestañas · Cejas · A domicilio
                </p>
                <h1 class="text-4xl font-semibold leading-tight sm:text-5xl">
                    Reservá tu turno de belleza en minutos
                </h1>
                <p class="text-lg text-texto-suave">
                    Elegí el servicio, la profesional y el horario que mejor te quede, sin llamadas ni mensajes de ida y vuelta.
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a
                        href="/registro"
                        class="rounded-control bg-primario px-6 py-3 font-medium text-primario-texto shadow-tarjeta transition-shadow duration-150 hover:shadow-tarjeta-hover"
                    >
                        Reservar mi turno
                    </a>
                    <a
                        href="/login"
                        class="rounded-control border border-borde bg-superficie px-6 py-3 font-medium transition-colors duration-150 hover:bg-superficie-suave"
                    >
                        Ya tengo cuenta
                    </a>
                </div>
            </section>

            <section class="aparecer flex w-full max-w-4xl flex-col items-center gap-6" aria-labelledby="titulo-servicios">
                <h2 id="titulo-servicios" class="text-2xl font-semibold">Nuestros servicios</h2>
                <ul class="grid w-full gap-4 sm:grid-cols-2">
                    <li
                        v-for="servicio in servicios"
                        :key="servicio.titulo"
                        class="flex flex-col gap-3 rounded-tarjeta border border-borde bg-superficie p-6 shadow-tarjeta transition-shadow duration-150 hover:shadow-tarjeta-hover"
                    >
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-superficie-suave text-primario">
                            <svg
                                viewBox="0 0 24 24"
                                class="h-6 w-6"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path :d="servicio.icono" />
                            </svg>
                        </span>
                        <h3 class="text-lg font-semibold">{{ servicio.titulo }}</h3>
                        <p class="text-texto-suave">{{ servicio.descripcion }}</p>
                    </li>
                </ul>
            </section>

            <section class="aparecer flex w-full max-w-4xl flex-col items-center gap-6" aria-labelledby="titulo-pasos">
                <h2 id="titulo-pasos" class="text-2xl font-semibold">Cómo funciona</h2>
                <ol class="grid w-full gap-4 sm:grid-cols-3">
                    <li
                        v-for="paso in pasos"
                        :key="paso.numero"
                        class="flex flex-col items-center gap-2 rounded-tarjeta bg-superficie-suave p-6 text-center"
                    >
                        <span
                            class="flex h-10 w-10 items-center justify-center rounded-full bg-primario font-semibold text-primario-texto"
                            aria-hidden="true"
                        >
                            {{ paso.numero }}
                        </span>
                        <h3 class="font-semibold">{{ paso.titulo }}</h3>
                        <p class="text-sm text-texto-suave">{{ paso.descripcion }}</p>
                    </li>
                </ol>
            </section>

            <UbicacionLocal class="aparecer" />
        </main>

        <footer class="relative z-10 border-t border-borde bg-superficie px-6 py-6 text-center text-sm text-texto-suave">
            {{ appName }} · Gestión de turnos para tu emprendimiento de belleza
        </footer>

        <BotonWhatsApp />
    </div>
</template>
