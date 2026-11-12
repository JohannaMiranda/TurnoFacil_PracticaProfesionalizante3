<script setup>
defineProps({
    // Tarjetas de lista (turnos, profesionales, servicios) suelen reaccionar
    // al hover; los paneles estáticos (formularios) no necesitan esa sombra.
    interactiva: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div
        class="rounded-tarjeta border border-borde bg-superficie p-4 shadow-tarjeta"
        :class="interactiva ? 'transition-shadow duration-150 hover:shadow-tarjeta-hover' : ''"
    >
        <slot />
    </div>
</template>
