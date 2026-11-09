<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({
    nombre: '',
    apellido: '',
    email: '',
    telefono: '',
    password: '',
});

function submit() {
    form.post('/registro', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center gap-6 p-6">
        <h1 class="text-2xl font-semibold">Crear cuenta — TurnoFácil</h1>

        <form class="flex w-full max-w-sm flex-col gap-4" @submit.prevent="submit">
            <div class="flex gap-4">
                <div class="flex-1">
                    <label for="nombre" class="mb-1 block text-sm text-texto-suave">Nombre</label>
                    <input
                        id="nombre"
                        v-model="form.nombre"
                        type="text"
                        autocomplete="given-name"
                        class="w-full rounded border border-borde bg-superficie px-3 py-2"
                    />
                    <p v-if="form.errors.nombre" class="mt-1 text-sm text-peligro">{{ form.errors.nombre }}</p>
                </div>
                <div class="flex-1">
                    <label for="apellido" class="mb-1 block text-sm text-texto-suave">Apellido</label>
                    <input
                        id="apellido"
                        v-model="form.apellido"
                        type="text"
                        autocomplete="family-name"
                        class="w-full rounded border border-borde bg-superficie px-3 py-2"
                    />
                    <p v-if="form.errors.apellido" class="mt-1 text-sm text-peligro">{{ form.errors.apellido }}</p>
                </div>
            </div>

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
                <label for="telefono" class="mb-1 block text-sm text-texto-suave">Teléfono (opcional)</label>
                <input
                    id="telefono"
                    v-model="form.telefono"
                    type="tel"
                    autocomplete="tel"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                />
                <p v-if="form.errors.telefono" class="mt-1 text-sm text-peligro">{{ form.errors.telefono }}</p>
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm text-texto-suave">Contraseña</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                />
                <p v-if="form.errors.password" class="mt-1 text-sm text-peligro">{{ form.errors.password }}</p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
            >
                Registrarme
            </button>
        </form>

        <p class="text-sm text-texto-suave">
            ¿Ya tenés cuenta?
            <a href="/login" class="underline">Iniciar sesión</a>
        </p>
    </div>
</template>
