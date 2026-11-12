<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';

defineProps({
    mensajes: Array,
});

const form = useForm({
    texto: '',
});

function enviar() {
    form.post('/chat', {
        onSuccess: () => form.reset('texto'),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Chat interno — TurnoFácil</h1>
            <p class="text-sm text-texto-suave">
                Un solo grupo entre la administradora y las profesionales, para acordar combos y precios antes de cargarlos.
            </p>

            <p v-if="mensajes.length === 0" class="text-texto-suave">Todavía no hay mensajes.</p>

            <ul v-else class="flex w-full max-w-2xl flex-col gap-3">
                <Tarjeta como="li" sin-padding class="px-4 py-3" v-for="mensaje in mensajes" :key="mensaje.id">
                    <div class="flex items-baseline justify-between text-sm text-texto-suave">
                        <span class="font-semibold text-texto">
                            {{ mensaje.autor.nombre }} {{ mensaje.autor.apellido }}
                            <span class="font-normal capitalize text-texto-suave">({{ mensaje.autor.rol }})</span>
                        </span>
                        <span>{{ mensaje.fecha }} {{ mensaje.hora }} hs</span>
                    </div>
                    <p class="mt-1 whitespace-pre-wrap">{{ mensaje.texto }}</p>
                </Tarjeta>
            </ul>

            <form class="flex w-full max-w-2xl flex-col gap-2" @submit.prevent="enviar">
                <textarea
                    v-model="form.texto"
                    rows="3"
                    class="w-full rounded border border-borde bg-superficie px-3 py-2"
                    placeholder="Escribir un mensaje..."
                ></textarea>
                <p v-if="form.errors.texto" class="text-sm text-peligro">{{ form.errors.texto }}</p>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="self-end rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
                >
                    Enviar
                </button>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
