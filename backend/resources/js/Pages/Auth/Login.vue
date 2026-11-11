<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 p-6">
        <h1 class="text-2xl font-semibold">Iniciar sesión — TurnoFácil</h1>

        <form class="flex w-full max-w-sm flex-col gap-4" @submit.prevent="submit">
            <div>
                <label for="email" class="mb-1 block text-sm text-texto-suave">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                />
                <p v-if="form.errors.email" class="mt-1 text-sm text-peligro">{{ form.errors.email }}</p>
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm text-texto-suave">Contraseña</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                />
                <p v-if="form.errors.password" class="mt-1 text-sm text-peligro">{{ form.errors.password }}</p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
            >
                Iniciar sesión
            </button>
        </form>

        <p class="text-sm text-texto-suave">
            ¿No tenés cuenta?
            <a href="/registro" class="underline">Crear cuenta</a>
        </p>
    </div>
</template>
