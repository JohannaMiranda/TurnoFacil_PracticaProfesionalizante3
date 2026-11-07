<script setup>
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

defineProps({
    servicios: Array,
    combos: Array,
});

// No usa toISOString(): convierte a UTC y corre la fecha un día en zonas
// horarias adelantadas respecto de UTC. Se calcula a partir de los
// componentes locales de la fecha actual, como en Admin/Agenda/Index.vue.
const ahora = new Date();
const hoy = `${ahora.getFullYear()}-${String(ahora.getMonth() + 1).padStart(2, '0')}-${String(ahora.getDate()).padStart(2, '0')}`;
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Catálogo de servicios — TurnoFácil</h1>

            <p v-if="servicios.length === 0" class="text-gray-600">
                Todavía no hay servicios disponibles para reservar.
            </p>

            <ul v-else class="flex w-full max-w-md flex-col gap-3">
                <li
                    v-for="servicio in servicios"
                    :key="servicio.id"
                    class="flex items-center justify-between rounded border border-gray-300 px-4 py-3"
                >
                    <div>
                        <p class="font-medium">{{ servicio.nombre }}</p>
                        <p class="text-sm text-gray-600">
                            {{ servicio.duracion_min }} a {{ servicio.duracion_max }} min
                            <span v-if="servicio.es_adicional">· adicional</span>
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <p class="font-semibold">${{ servicio.precio }}</p>
                        <a
                            :href="`/reservar/${servicio.id}/horarios?fecha=${hoy}`"
                            class="rounded border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100"
                        >
                            Ver horarios
                        </a>
                    </div>
                </li>
            </ul>

            <h2 v-if="combos.length > 0" class="text-xl font-semibold">Combos</h2>

            <ul v-if="combos.length > 0" class="flex w-full max-w-md flex-col gap-3">
                <li
                    v-for="combo in combos"
                    :key="combo.id"
                    class="flex items-center justify-between rounded border border-gray-300 px-4 py-3"
                >
                    <div>
                        <p class="font-medium">{{ combo.nombre }}</p>
                        <p class="text-sm text-gray-600">{{ combo.duracion_minutos }} min</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <p class="font-semibold">${{ combo.precio }}</p>
                        <a
                            :href="`/reservar/combo/${combo.id}/horarios?fecha=${hoy}`"
                            class="rounded border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100"
                        >
                            Ver horarios
                        </a>
                    </div>
                </li>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
