<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import Input from './Input.vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    error: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);

// Largo mínimo para empezar a mostrar el mapa, y demora (ms) desde la última
// tecla, para no recargar el mapa en cada letra.
const LARGO_MINIMO = 5;
const DEMORA = 600;

const direccionParaMapa = ref(props.modelValue.trim());
let temporizador = null;

watch(
    () => props.modelValue,
    (valor) => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => {
            direccionParaMapa.value = valor.trim();
        }, DEMORA);
    },
);

onUnmounted(() => clearTimeout(temporizador));

const hayMapa = computed(() => direccionParaMapa.value.length >= LARGO_MINIMO);

// Mapa incrustado de Google Maps; no necesita clave de API.
const urlMapa = computed(
    () => `https://www.google.com/maps?q=${encodeURIComponent(direccionParaMapa.value)}&z=16&output=embed`,
);

const urlVerificar = computed(
    () => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(direccionParaMapa.value)}`,
);
</script>

<template>
    <div class="flex flex-col gap-2">
        <Input
            id="direccion"
            label="Dirección"
            :model-value="modelValue"
            type="text"
            autocomplete="street-address"
            placeholder="Calle, número y localidad"
            :error="error"
            @update:model-value="emit('update:modelValue', $event)"
        />

        <template v-if="hayMapa">
            <iframe
                :src="urlMapa"
                title="Vista previa de la dirección en el mapa"
                class="h-48 w-full rounded-tarjeta border border-borde"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
            ></iframe>

            <p class="text-sm text-texto-suave">
                Revisá que el mapa marque tu casa.
                <a :href="urlVerificar" target="_blank" rel="noopener noreferrer" class="underline">
                    Verificar en Google Maps
                </a>
            </p>
        </template>
        <p v-else class="text-sm text-texto-suave">
            Escribí calle, número y localidad para ver la ubicación en el mapa.
        </p>
    </div>
</template>
