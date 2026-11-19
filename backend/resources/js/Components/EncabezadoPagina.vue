<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    titulo: { type: String, required: true },
    subtitulo: { type: String, default: '' },
    // Enlace opcional para volver al listado de donde se viene.
    volverHref: { type: String, default: '' },
    volverTexto: { type: String, default: 'Volver' },
});
</script>

<template>
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <Link v-if="volverHref" :href="volverHref" class="text-sm underline">&larr; {{ volverTexto }}</Link>
            <h1 class="text-3xl font-semibold" :class="{ 'mt-2': volverHref }">{{ titulo }}</h1>
            <p v-if="subtitulo" class="text-texto-suave">{{ subtitulo }}</p>
        </div>

        <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </header>
</template>
