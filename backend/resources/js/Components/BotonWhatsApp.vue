<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    mensaje: {
        type: String,
        default: 'Hola! Quisiera consultar por un turno.',
    },
});

const page = usePage();

const numero = computed(() => page.props.negocio?.whatsapp ?? '');

// Con la fecha simulada activa, la barra de simulación ocupa la esquina
// inferior derecha: el botón se corre para no quedar tapado.
const simulando = computed(() => Boolean(page.props.fechaEfectiva?.simulacion));

const enlace = computed(() => `https://wa.me/${numero.value}?text=${encodeURIComponent(props.mensaje)}`);
</script>

<template>
    <a
        v-if="numero"
        :href="enlace"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Escribirnos por WhatsApp"
        :class="simulando ? 'bottom-52 right-4 sm:right-auto sm:bottom-4 sm:left-4' : 'bottom-4 right-4'"
        class="fixed z-40 flex items-center gap-2 rounded-full border border-borde bg-superficie px-4 py-3 text-sm font-medium text-texto shadow-tarjeta-hover transition-shadow duration-150 hover:bg-superficie-suave focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario"
    >
        <svg viewBox="0 0 24 24" class="h-5 w-5 text-acento" fill="currentColor" aria-hidden="true">
            <path d="M4 3h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
        </svg>
        WhatsApp
    </a>
</template>
