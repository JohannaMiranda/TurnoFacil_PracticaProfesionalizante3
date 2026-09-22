<script setup>
defineProps({
    appName: {
        type: String,
        default: 'TurnoFácil',
    },
});
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center gap-2 p-6 text-center">
        <h1 class="text-3xl font-semibold">{{ appName }}</h1>
        <p class="text-gray-600">Gestión de turnos, clientas y servicios para un emprendimiento de manicura.</p>
    </div>
</template>
