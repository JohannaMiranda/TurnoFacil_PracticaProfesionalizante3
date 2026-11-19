<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import EncabezadoPagina from '../../../Components/EncabezadoPagina.vue';

defineProps({
    clientas: Array,
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
            <EncabezadoPagina titulo="Clientas" subtitulo="Quienes se registraron en TurnoFácil." />

            <p v-if="clientas.length === 0" class="py-8 text-center text-texto-suave">Todavía no hay clientas registradas.</p>

            <ul v-else class="flex w-full flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="clienta in clientas"
                    :key="clienta.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-superficie-suave font-semibold text-primario"
                            aria-hidden="true"
                        >
                            {{ clienta.nombre.charAt(0).toUpperCase() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ clienta.nombre }} {{ clienta.apellido }}</p>
                            <p class="truncate text-sm text-texto-suave">{{ clienta.email }}</p>
                        </div>
                    </div>

                    <Link
                        :href="`/admin/clientas/${clienta.id}`"
                        class="shrink-0 rounded-control border border-borde px-3 py-2 text-sm hover:bg-superficie-suave"
                    >
                        Ver historial
                    </Link>
                </Tarjeta>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
