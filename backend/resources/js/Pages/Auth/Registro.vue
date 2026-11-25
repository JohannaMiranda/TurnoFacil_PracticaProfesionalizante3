<script setup>
import { Link } from '@inertiajs/vue3';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';
import MarcoAcceso from '../../Components/MarcoAcceso.vue';
import { useFormulario } from '../../Composables/useFormulario';

const { form, enviar } = useFormulario({
    nombre: '',
    apellido: '',
    email: '',
    telefono: '',
    password: '',
}, { reiniciarAlTerminar: ['password'] });

function submit() {
    enviar('post', '/registro');
}
</script>

<template>
    <MarcoAcceso titulo="Crear cuenta" subtitulo="Registrate para reservar tus turnos online.">
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <Input
                    id="nombre"
                    label="Nombre"
                    v-model="form.nombre"
                    type="text"
                    autocomplete="given-name"
                    :error="form.errors.nombre"
                />
                <Input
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

            <Boton type="submit" :disabled="form.processing" class="w-full py-3">Registrarme</Boton>
        </form>

        <template #pie>
            ¿Ya tenés cuenta?
            <Link href="/login" class="font-medium text-primario underline">Iniciar sesión</Link>
        </template>
    </MarcoAcceso>
</template>
