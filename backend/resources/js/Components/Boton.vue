<script setup>
defineProps({
    variante: {
        type: String,
        default: 'primario',
        validator: (valor) => ['primario', 'secundario', 'peligro'].includes(valor),
    },
    type: {
        type: String,
        default: 'button',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const clasesPorVariante = {
    primario: 'bg-primario text-primario-texto enabled:hover:opacity-90',
    secundario: 'border border-borde bg-superficie enabled:hover:bg-superficie-suave',
    peligro: 'bg-peligro text-peligro-texto enabled:hover:opacity-90',
};
</script>

<template>
    <button
        :type="type"
        :disabled="disabled"
        :class="clasesPorVariante[variante]"
        class="rounded-control px-4 py-2 text-sm font-medium transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario disabled:cursor-not-allowed disabled:opacity-50"
    >
        <slot />
    </button>
</template>
