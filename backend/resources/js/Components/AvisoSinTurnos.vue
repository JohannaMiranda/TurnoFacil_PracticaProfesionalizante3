<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Boton from './Boton.vue';
import { fechaLarga, sumarDias } from '../Composables/fechasDeReserva';

const props = defineProps({
    // Fecha consultada, 'aaaa-mm-dd'.
    fecha: {
        type: String,
        required: true,
    },
    // Qué se quería reservar (para el mensaje de WhatsApp).
    detalle: {
        type: String,
        default: '',
    },
    // Si la clienta eligió una profesional puntual, se le sugiere "cualquiera".
    conProfesional: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['otraFecha', 'cualquierProfesional']);

const page = usePage();

const diaSiguiente = computed(() => sumarDias(props.fecha, 1));

const numero = computed(() => page.props.negocio?.whatsapp ?? '');

const enlaceWhatsApp = computed(() => {
    const que = props.detalle ? ` de ${props.detalle}` : '';
    const mensaje = `Hola! Quisiera consultar por un turno${que} para el ${fechaLarga(props.fecha)}.`;

    return `https://wa.me/${numero.value}?text=${encodeURIComponent(mensaje)}`;
});
</script>

<template>
    <div
        role="status"
        class="flex w-full max-w-md flex-col gap-3 rounded-tarjeta border border-borde bg-superficie-suave p-4"
    >
        <p class="font-semibold">No hay turnos disponibles para el {{ fechaLarga(fecha) }}.</p>

        <p class="text-sm text-texto-suave">Probá con otra opción:</p>

        <div class="flex flex-wrap gap-2">
            <Boton type="button" @click="emit('otraFecha', diaSiguiente)">
                Ver el {{ fechaLarga(diaSiguiente) }}
            </Boton>
            <Boton v-if="conProfesional" type="button" variante="secundario" @click="emit('cualquierProfesional')">
                Cualquier profesional
            </Boton>
        </div>

        <p v-if="numero" class="text-sm text-texto-suave">
            ¿Necesitás un horario especial?
            <a :href="enlaceWhatsApp" target="_blank" rel="noopener noreferrer" class="underline">
                Consultanos por WhatsApp
            </a>
        </p>
    </div>
</template>
