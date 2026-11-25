<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import EncabezadoPagina from '../../Components/EncabezadoPagina.vue';
import Tarjeta from '../../Components/Tarjeta.vue';

defineProps({
    conversaciones: Array,
});

const page = usePage();
const esClienta = computed(() => page.props.auth.user.rol === 'clienta');

function inicial(conversacion) {
    return conversacion.nombre.charAt(0).toUpperCase();
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4 sm:p-6">
            <EncabezadoPagina
                titulo="Mensajes"
                :subtitulo="esClienta ? 'Elegí con qué profesional querés hablar.' : 'Elegí a qué clienta querés responder.'"
            />

            <Tarjeta v-if="conversaciones.length === 0" class="py-8 text-center text-texto-suave">
                <template v-if="esClienta">Todavía no hay profesionales disponibles para chatear.</template>
                <template v-else>Todavía no te escribió ninguna clienta.</template>
            </Tarjeta>

            <ul v-else class="flex w-full flex-col gap-3">
                <li v-for="conversacion in conversaciones" :key="conversacion.id">
                    <Link
                        :href="`/mensajes/${conversacion.id}`"
                        class="flex items-center gap-4 rounded-tarjeta border border-borde bg-superficie p-4 shadow-tarjeta transition-shadow duration-150 hover:shadow-tarjeta-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario"
                    >
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-superficie-suave text-lg font-semibold text-primario"
                            aria-hidden="true"
                        >
                            {{ inicial(conversacion) }}
                        </span>

                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="flex items-baseline justify-between gap-2">
                                <span class="truncate font-semibold">
                                    {{ conversacion.nombre }} {{ conversacion.apellido }}
                                    <span v-if="!conversacion.activo" class="text-sm font-normal text-texto-suave">
                                        (ya no atiende)
                                    </span>
                                </span>
                                <span v-if="conversacion.ultimo_mensaje" class="shrink-0 text-xs text-texto-suave">
                                    {{ conversacion.ultimo_mensaje.hora }}
                                </span>
                            </span>
                            <span class="truncate text-sm text-texto-suave">
                                <template v-if="conversacion.ultimo_mensaje">
                                    <span v-if="conversacion.ultimo_mensaje.propio">Vos: </span>{{ conversacion.ultimo_mensaje.texto }}
                                </template>
                                <template v-else>Todavía no hay mensajes. ¡Escribile!</template>
                            </span>
                        </span>

                        <span
                            v-if="conversacion.no_leidos > 0"
                            class="shrink-0 rounded-full bg-peligro px-2 py-0.5 text-xs text-peligro-texto"
                            :aria-label="`${conversacion.no_leidos} mensajes sin leer`"
                        >
                            {{ conversacion.no_leidos }}
                        </span>
                    </Link>
                </li>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
