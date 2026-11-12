<script setup>
import { computed, useAttrs } from 'vue';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    label: {
        type: String,
        required: true,
    },
    id: {
        type: String,
        required: true,
    },
    type: {
        type: String,
        default: 'text',
    },
    error: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue']);

const attrs = useAttrs();

// class y style van al contenedor (layout); el resto de atributos al <input>.
const atributosInput = computed(() => {
    const { class: _clase, style: _estilo, ...resto } = attrs;

    return resto;
});

const idError = computed(() => `${props.id}-error`);

function actualizar(evento) {
    const valor = evento.target.value;

    emit('update:modelValue', props.type === 'number' && valor !== '' ? Number(valor) : valor);
}
</script>

<template>
    <div :class="attrs.class" :style="attrs.style">
        <label :for="id" class="mb-1 block text-sm text-texto-suave">{{ label }}</label>
        <input
            :id="id"
            :type="type"
            :value="modelValue"
            v-bind="atributosInput"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? idError : undefined"
            class="w-full rounded-control border bg-superficie px-3 py-2 transition-colors duration-150 focus:border-primario focus:outline-none"
            :class="error ? 'border-peligro' : 'border-borde'"
            @input="actualizar"
        />
        <p v-if="error" :id="idError" class="mt-1 text-sm text-peligro">{{ error }}</p>
    </div>
</template>
