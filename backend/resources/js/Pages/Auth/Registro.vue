<script setup>
import { useForm } from '@inertiajs/vue3';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';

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
                <Input
                    class="flex-1"
                    id="nombre"
                    label="Nombre"
                    v-model="form.nombre"
                    type="text"
                    autocomplete="given-name"
                    :error="form.errors.nombre"
                />
                <Input
                    class="flex-1"
                    id="apellido"
                    label="Apellido"
                    v-model="form.apellido"
                    type="text"
                    autocomplete="family-name"
                    :error="form.errors.apellido"
                />
            </div>

            <Input
                id="email"
                label="Email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                :error="form.errors.email"
            />

            <Input
                id="telefono"
                label="Teléfono (opcional)"
                v-model="form.telefono"
                type="tel"
                autocomplete="tel"
                :error="form.errors.telefono"
            />

            <Input
                id="password"
                label="Contraseña"
                v-model="form.password"
                type="password"
                autocomplete="new-password"
                :error="form.errors.password"
            />

            <Boton type="submit" :disabled="form.processing">Registrarme</Boton>
        </form>

        <p class="text-sm text-texto-suave">
            ¿Ya tenés cuenta?
            <a href="/login" class="underline">Iniciar sesión</a>
        </p>
    </div>
</template>
