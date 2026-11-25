<script setup>
import { usePoll } from '@inertiajs/vue3';
import { nextTick, onMounted, ref, watch } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Boton from '../../Components/Boton.vue';
import EncabezadoPagina from '../../Components/EncabezadoPagina.vue';
import { useFormulario } from '../../Composables/useFormulario';

const props = defineProps({
    interlocutora: Object,
    mensajes: Array,
    puedeEscribir: Boolean,
});

const { form, enviar: enviarFormulario } = useFormulario({
    texto: '',
}, { reiniciarAlExito: ['texto'] });

// Se actualiza solo cada 5 segundos mientras la pestaña está visible.
usePoll(5000, { only: ['mensajes'] });

const lista = ref(null);

function irAlFinal() {
    nextTick(() => {
        if (lista.value) {
            lista.value.scrollTop = lista.value.scrollHeight;
        }
    });
}

onMounted(irAlFinal);
watch(() => props.mensajes.length, irAlFinal);

function enviar() {
    if (form.texto.trim() === '') {
        return;
    }

    enviarFormulario('post', `/mensajes/${props.interlocutora.id}`, { preserveScroll: true });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-4 p-4 sm:p-6">
            <EncabezadoPagina
                :titulo="`${interlocutora.nombre} ${interlocutora.apellido}`"
                volver-href="/mensajes"
                volver-texto="Mensajes"
            />

            <div
                ref="lista"
                class="flex h-[55vh] flex-col gap-2 overflow-y-auto rounded-tarjeta border border-borde bg-superficie p-4 shadow-tarjeta"
                aria-live="polite"
            >
                <p v-if="mensajes.length === 0" class="m-auto text-texto-suave">
                    Todavía no hay mensajes. ¡Escribí el primero!
                </p>

                <div
                    v-for="mensaje in mensajes"
                    :key="mensaje.id"
                    class="flex max-w-[80%] flex-col gap-1 rounded-tarjeta px-3 py-2"
                    :class="mensaje.propio ? 'self-end bg-primario text-primario-texto' : 'self-start bg-superficie-suave text-texto'"
                >
                    <p class="whitespace-pre-wrap break-words">{{ mensaje.texto }}</p>
                    <p class="self-end text-xs opacity-80">
                        {{ mensaje.hora }}
                        <span v-if="mensaje.propio && mensaje.visto"> · Visto</span>
                    </p>
                </div>
            </div>

            <form v-if="puedeEscribir" class="flex flex-col gap-2" @submit.prevent="enviar">
                <label for="texto" class="sr-only">Mensaje</label>
                <textarea
                    id="texto"
                    v-model="form.texto"
                    rows="3"
                    class="w-full rounded-control border border-borde bg-superficie px-3 py-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario"
                    placeholder="Escribir un mensaje... (Ctrl + Enter para enviar)"
                    @keydown.ctrl.enter.prevent="enviar"
                ></textarea>
                <p v-if="form.errors.texto" class="text-sm text-peligro">{{ form.errors.texto }}</p>

                <Boton type="submit" :disabled="form.processing || form.texto.trim() === ''" class="self-end">
                    Enviar
                </Boton>
            </form>
            <p v-else class="text-center text-sm text-texto-suave">Esta profesional ya no atiende, no podés enviarle mensajes.</p>
        </div>
    </AuthenticatedLayout>
</template>
