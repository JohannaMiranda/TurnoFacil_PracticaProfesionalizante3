<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

const ubicacion = computed(() => page.props.negocio?.ubicacion ?? null);

const coordenadas = computed(() => `${ubicacion.value.latitud},${ubicacion.value.longitud}`);

// Mapa incrustado de Google Maps; no necesita clave de API.
const urlMapa = computed(() => `https://www.google.com/maps?q=${coordenadas.value}&z=17&output=embed`);

const urlComoLlegar = computed(
    () => `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(coordenadas.value)}`,
);
</script>

<template>
    <section v-if="ubicacion" class="flex w-full max-w-2xl flex-col items-center gap-3 text-center" aria-labelledby="ubicacion-titulo">
        <h2 id="ubicacion-titulo" class="text-lg font-semibold">Dónde estamos</h2>

        <p v-if="ubicacion.nombre" class="text-texto-suave">{{ ubicacion.nombre }}</p>

        <iframe
            :src="urlMapa"
            :title="`Mapa de ${ubicacion.nombre || 'nuestro local'}`"
            class="h-64 w-full rounded-tarjeta border border-borde"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen
        ></iframe>

        <a
            :href="urlComoLlegar"
            target="_blank"
            rel="noopener noreferrer"
            class="rounded-control bg-primario px-4 py-2 text-sm font-medium text-primario-texto transition-colors duration-150 hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario"
        >
            Cómo llegar
        </a>
    </section>
</template>
