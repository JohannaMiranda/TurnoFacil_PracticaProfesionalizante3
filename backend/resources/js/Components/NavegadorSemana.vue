<script setup>
import { computed } from 'vue';
import Boton from './Boton.vue';

const props = defineProps({
    // Fechas 'aaaa-mm-dd' del lunes y el domingo de la semana mostrada.
    desde: { type: String, required: true },
    hasta: { type: String, required: true },
});

defineEmits(['anterior', 'siguiente']);

// 'aaaa-mm-dd' → '16/11', sin pasar por Date para que la zona horaria no corra el día.
function diaYMes(fecha) {
    const [, mes, dia] = fecha.split('-');

    return `${dia}/${mes}`;
}

const rango = computed(() => `${diaYMes(props.desde)} al ${diaYMes(props.hasta)}`);
</script>

<template>
    <div class="flex items-center justify-between gap-3">
        <Boton type="button" variante="secundario" aria-label="Semana anterior" @click="$emit('anterior')">
            ‹<span class="hidden sm:inline"> Semana anterior</span>
        </Boton>

        <p class="text-center font-medium">
            <span class="block text-xs font-normal text-texto-suave">Semana del</span>
            {{ rango }}
        </p>

        <Boton type="button" variante="secundario" aria-label="Semana siguiente" @click="$emit('siguiente')">
            <span class="hidden sm:inline">Semana siguiente </span>›
        </Boton>
    </div>
</template>
