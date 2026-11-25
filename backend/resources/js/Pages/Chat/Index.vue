<script setup>
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import Boton from '../../Components/Boton.vue';
import EncabezadoPagina from '../../Components/EncabezadoPagina.vue';
import { useFormulario } from '../../Composables/useFormulario';

defineProps({
    mensajes: Array,
});

const { form, enviar: enviarFormulario } = useFormulario({
    texto: '',
}, { reiniciarAlExito: ['texto'] });

function enviar() {
    enviarFormulario('post', '/chat');
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4 sm:p-6">
            <EncabezadoPagina
                titulo="Chat interno"
                subtitulo="Un solo grupo entre la administradora y las profesionales, para acordar combos y precios antes de cargarlos."
            />

            <p v-if="mensajes.length === 0" class="py-8 text-center text-texto-suave">Todavía no hay mensajes.</p>

            <ul v-else class="flex w-full flex-col gap-3">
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

            <form class="flex w-full flex-col gap-2" @submit.prevent="enviar">
                <textarea
                    v-model="form.texto"
                    rows="3"
                    class="w-full rounded-control border border-borde bg-superficie px-3 py-2"
                    placeholder="Escribir un mensaje..."
                ></textarea>
                <p v-if="form.errors.texto" class="text-sm text-peligro">{{ form.errors.texto }}</p>

                <Boton
                    type="submit"
                    :disabled="form.processing"
                    class="self-end"
                >
                    Enviar
                </Boton>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
