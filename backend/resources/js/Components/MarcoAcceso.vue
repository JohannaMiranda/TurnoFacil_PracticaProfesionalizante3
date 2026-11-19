<script setup>
import { Link } from '@inertiajs/vue3';
import Tarjeta from './Tarjeta.vue';

defineProps({
    titulo: { type: String, required: true },
    subtitulo: { type: String, default: '' },
});
</script>

<template>
    <main class="flex min-h-screen flex-col items-center justify-center gap-6 bg-fondo px-4 py-10">
        <Link href="/" class="text-2xl font-semibold text-primario" aria-label="TurnoFácil, ir al inicio">
            TurnoFácil
        </Link>

        <Tarjeta class="flex w-full max-w-md flex-col gap-6 p-6 sm:p-8">
            <header class="flex flex-col gap-1">
                <h1 class="text-2xl font-semibold">{{ titulo }}</h1>
                <p v-if="subtitulo" class="text-texto-suave">{{ subtitulo }}</p>
            </header>

            <slot />
        </Tarjeta>

        <p class="text-sm text-texto-suave">
            <slot name="pie" />
        </p>
    </main>
</template>
