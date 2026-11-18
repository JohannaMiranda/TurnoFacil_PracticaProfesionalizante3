<script setup>
import { nextTick, ref, watch } from 'vue';
import Boton from './Boton.vue';

// `estado` es el objeto reactivo de useConfirmacion().
const props = defineProps({
    estado: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['aceptar', 'cerrar']);

const botonCancelar = ref(null);

// Al abrir, el foco va a "Volver": la opción segura para acciones destructivas.
watch(
    () => props.estado.abierto,
    async (abierto) => {
        if (abierto) {
            await nextTick();
            botonCancelar.value?.$el?.focus();
        }
    },
);
</script>

<template>
    <div
        v-if="estado.abierto"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @click.self="emit('cerrar')"
        @keydown.esc="emit('cerrar')"
    >
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-confirmacion-titulo"
            class="flex w-full max-w-sm flex-col gap-4 rounded-tarjeta border border-borde bg-superficie p-5 shadow-tarjeta-hover"
        >
            <h2 id="modal-confirmacion-titulo" class="text-lg font-semibold">{{ estado.titulo }}</h2>

            <p v-if="estado.mensaje" class="text-texto-suave">{{ estado.mensaje }}</p>

            <label v-if="estado.pedirMotivo" class="flex flex-col gap-1 text-sm text-texto-suave">
                {{ estado.etiquetaMotivo }}
                <textarea
                    v-model="estado.motivo"
                    rows="3"
                    class="rounded-control border border-borde bg-superficie p-2 text-texto"
                ></textarea>
            </label>

            <div class="flex justify-end gap-3">
                <Boton ref="botonCancelar" variante="secundario" @click="emit('cerrar')">Volver</Boton>
                <Boton :variante="estado.peligro ? 'peligro' : 'primario'" @click="emit('aceptar')">
                    {{ estado.textoAceptar }}
                </Boton>
            </div>
        </div>
    </div>
</template>
