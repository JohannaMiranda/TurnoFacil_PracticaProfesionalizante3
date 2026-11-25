<script setup>
import { usePage } from '@inertiajs/vue3';
import { storeToRefs } from 'pinia';
import { watch } from 'vue';
import { useAvisosStore } from '../Stores/avisos';

const page = usePage();
const avisos = useAvisosStore();
const { exito, error } = storeToRefs(avisos);

// Cada navegación trae su flash: el store lo toma y reemplaza al anterior.
watch(() => page.props.flash, (flash) => avisos.sincronizar(flash), { immediate: true });
</script>

<template>
    <div v-if="exito || error" class="flex flex-col gap-2">
        <p
            v-if="exito"
            role="status"
            class="flex items-start justify-between gap-3 rounded-control bg-exito-fondo px-4 py-2 text-exito-texto"
        >
            <span>{{ exito }}</span>
            <button
                type="button"
                class="shrink-0 rounded-control px-1 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario"
                aria-label="Cerrar aviso"
                @click="avisos.descartar('exito')"
            >
                &times;
            </button>
        </p>

        <p
            v-if="error"
            role="alert"
            class="flex items-start justify-between gap-3 rounded-control bg-peligro px-4 py-2 text-peligro-texto"
        >
            <span>{{ error }}</span>
            <button
                type="button"
                class="shrink-0 rounded-control px-1 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario"
                aria-label="Cerrar aviso"
                @click="avisos.descartar('error')"
            >
                &times;
            </button>
        </p>
    </div>
</template>
