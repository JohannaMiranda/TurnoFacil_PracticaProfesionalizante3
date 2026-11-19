<script setup>
import Tarjeta from './Tarjeta.vue';

defineProps({
    numero: { type: Number, required: true },
    titulo: { type: String, required: true },
});
</script>

<template>
    <Tarjeta como="section" class="flex flex-col gap-4">
        <h2 class="flex items-center gap-3 text-lg font-semibold">
            <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primario text-sm text-primario-texto"
                aria-hidden="true"
            >
                {{ numero }}
            </span>
            {{ titulo }}
        </h2>
        <slot />
    </Tarjeta>
</template>
