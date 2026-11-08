<script setup>
defineProps({
    appName: {
        type: String,
        default: 'TurnoFácil',
    },
});
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 p-6 text-center">
        <div class="flex flex-col gap-2">
            <h1 class="text-3xl font-semibold">{{ appName }}</h1>
            <p class="text-gray-600">Gestión de turnos, clientas y servicios para un emprendimiento de manicura.</p>
        </div>

        <div class="flex gap-3">
            <a href="/login" class="rounded bg-gray-900 px-4 py-2 text-white">Iniciar sesión</a>
            <a href="/registro" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-100">Crear cuenta</a>
        </div>
    </div>
</template>
