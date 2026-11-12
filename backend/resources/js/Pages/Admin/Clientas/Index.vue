<script setup>
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';

defineProps({
    clientas: Array,
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Clientas — TurnoFácil</h1>

            <p v-if="clientas.length === 0" class="text-texto-suave">Todavía no hay clientas registradas.</p>

            <ul v-else class="flex w-full max-w-2xl flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="clienta in clientas"
                    :key="clienta.id"
                    class="flex items-center justify-between gap-4 px-4 py-3"
                >
                    <div>
                        <p class="font-medium">{{ clienta.nombre }} {{ clienta.apellido }}</p>
                        <p class="text-sm text-texto-suave">{{ clienta.email }}</p>
                    </div>

                    <Link
                        :href="`/admin/clientas/${clienta.id}`"
                        class="rounded border border-borde px-3 py-1 text-sm hover:bg-superficie-suave"
                    >
                        Ver historial
                    </Link>
                </Tarjeta>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
