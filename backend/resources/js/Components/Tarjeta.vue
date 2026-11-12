<script setup>
defineProps({
    // Tarjetas de lista (turnos, profesionales, servicios) suelen reaccionar
    // al hover; los paneles estáticos (formularios) no necesitan esa sombra.
    interactiva: {
        type: Boolean,
        default: false,
    },
    // Elemento HTML a renderizar (div, li, article, a...).
    como: {
        type: String,
        default: 'div',
    },
    sinPadding: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <component
        :is="como"
        class="rounded-tarjeta border border-borde bg-superficie shadow-tarjeta"
        :class="[
            sinPadding ? '' : 'p-4',
            interactiva ? 'transition-shadow duration-150 hover:shadow-tarjeta-hover' : '',
        ]"
    >
        <slot />
    </component>
</template>
