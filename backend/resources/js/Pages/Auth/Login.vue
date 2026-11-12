<script setup>
import { useForm } from '@inertiajs/vue3';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';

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
            <Input
                id="email"
                label="Email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                :error="form.errors.email"
            />

            <Input
                id="password"
                label="Contraseña"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                :error="form.errors.password"
            />

            <Boton type="submit" :disabled="form.processing">Iniciar sesión</Boton>
        </form>

        <p class="text-sm text-texto-suave">
            ¿No tenés cuenta?
            <a href="/registro" class="underline">Crear cuenta</a>
        </p>
    </div>
</template>
