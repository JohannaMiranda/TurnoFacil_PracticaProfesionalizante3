<script setup>
import { Link } from '@inertiajs/vue3';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';
import MarcoAcceso from '../../Components/MarcoAcceso.vue';
import { useFormulario } from '../../Composables/useFormulario';

const { form, enviar } = useFormulario({
    email: '',
    password: '',
}, { reiniciarAlTerminar: ['password'] });

function submit() {
    enviar('post', '/login');
}
</script>

<template>
    <MarcoAcceso titulo="Iniciar sesión" subtitulo="Entrá para reservar y ver tus turnos.">
        <form class="flex flex-col gap-4" @submit.prevent="submit">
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

            <Boton type="submit" :disabled="form.processing" class="w-full py-3">Iniciar sesión</Boton>
        </form>

        <template #pie>
            ¿No tenés cuenta?
            <Link href="/registro" class="font-medium text-primario underline">Crear cuenta</Link>
        </template>
    </MarcoAcceso>
</template>
