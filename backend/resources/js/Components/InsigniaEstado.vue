<script setup>
import { computed } from 'vue';

const props = defineProps({
    estado: { type: String, required: true },
});

const etiquetas = {
    pendiente: 'Pendiente',
    confirmado: 'Confirmado',
    atendido: 'Atendido',
    cancelado: 'Cancelado',
};

// Cada estado usa un par de colores del tema (con contraste verificado), así
// se ve bien en las cuatro estaciones. No se usa solo el color: el texto
// siempre dice el estado.
const clases = {
    pendiente: 'border-borde bg-superficie-suave text-texto',
    confirmado: 'border-transparent bg-exito-fondo text-exito-texto',
    atendido: 'border-transparent bg-primario text-primario-texto',
    cancelado: 'border-peligro bg-superficie text-peligro',
};

const etiqueta = computed(() => etiquetas[props.estado] ?? props.estado);
const clase = computed(() => clases[props.estado] ?? clases.pendiente);
</script>

<template>
    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold" :class="clase">
        {{ etiqueta }}
    </span>
</template>
