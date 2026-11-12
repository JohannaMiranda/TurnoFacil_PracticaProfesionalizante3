<script setup>
defineOptions({ inheritAttrs: false });

defineProps({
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

defineEmits(['update:modelValue']);
</script>

<template>
    <div>
        <label :for="id" class="mb-1 block text-sm text-texto-suave">{{ label }}</label>
        <input
            :id="id"
            :type="type"
            :value="modelValue"
            v-bind="$attrs"
            class="w-full rounded-control border border-borde bg-superficie px-3 py-2 transition-colors duration-150 focus:border-primario focus:outline-none"
            @input="$emit('update:modelValue', $event.target.value)"
        />
        <p v-if="error" class="mt-1 text-sm text-peligro">{{ error }}</p>
    </div>
</template>
