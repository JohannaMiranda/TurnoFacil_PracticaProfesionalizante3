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
            <p class="text-texto-suave">Gestión de turnos, clientas y servicios para un emprendimiento de manicura.</p>
        </div>

        <div class="flex gap-3">
            <a href="/login" class="rounded bg-primario px-4 py-2 text-primario-texto">Iniciar sesión</a>
            <a href="/registro" class="rounded border border-borde px-4 py-2 hover:bg-superficie-suave">Crear cuenta</a>
        </div>
    </div>
</template>
