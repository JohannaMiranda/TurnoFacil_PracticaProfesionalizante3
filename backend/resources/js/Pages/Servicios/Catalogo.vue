<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import UbicacionLocal from '../../Components/UbicacionLocal.vue';
import { useFechaEfectiva } from '../../Composables/useFechaEfectiva';

const props = defineProps({
    categoria: [String, null],
    servicios: Array,
    combos: Array,
});

const categorias = [
    { value: 'unas', label: 'Uñas' },
    { value: 'pestanas_cejas', label: 'Pestañas y cejas' },
];

const categoriaElegida = computed(() => categorias.find((c) => c.value === props.categoria) ?? null);
const serviciosDeCategoria = computed(() => props.servicios.filter((s) => s.categoria === props.categoria));
const combosDeCategoria = computed(() => props.combos.filter((c) => c.categorias.includes(props.categoria)));

function cantidadDeServicios(categoria) {
    return props.servicios.filter((s) => s.categoria === categoria).length;
}

// Hoy según el servidor (la fecha simulada si hay simulación), nunca new Date().
const { hoy } = useFechaEfectiva();
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Catálogo de servicios — TurnoFácil</h1>

            <template v-if="!categoriaElegida">
                <p class="text-texto-suave">¿Qué servicio querés reservar?</p>

                <div class="grid w-full max-w-md grid-cols-2 gap-4">
                    <Link
                        v-for="opcion in categorias"
                        :key="opcion.value"
                        :href="`/servicios?categoria=${opcion.value}`"
                        class="flex flex-col items-center gap-1 rounded border border-borde px-4 py-8 hover:bg-superficie-suave"
                    >
                        <span class="text-lg font-medium">{{ opcion.label }}</span>
                        <span class="text-sm text-texto-suave">{{ cantidadDeServicios(opcion.value) }} servicios</span>
                    </Link>
                </div>
            </template>

            <template v-else>
                <div class="flex w-full max-w-md items-center justify-between">
                    <h2 class="text-xl font-semibold">{{ categoriaElegida.label }}</h2>
                    <Link href="/servicios" class="text-sm underline">Cambiar categoría</Link>
                </div>

                <p v-if="serviciosDeCategoria.length === 0" class="text-texto-suave">
                    Todavía no hay servicios disponibles para reservar en esta categoría.
                </p>

                <ul v-else class="flex w-full max-w-md flex-col gap-3">
                    <Tarjeta
                        como="li"
                        sin-padding
                        v-for="servicio in serviciosDeCategoria"
                        :key="servicio.id"
                        class="flex items-center justify-between px-4 py-3"
                    >
                        <div>
                            <p class="font-medium">{{ servicio.nombre }}</p>
                            <p class="text-sm text-texto-suave">{{ servicio.duracion_min }} a {{ servicio.duracion_max }} min</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <p class="font-semibold">${{ servicio.precio }}</p>
                            <a
                                :href="`/reservar/${servicio.id}/horarios?fecha=${hoy}`"
                                class="rounded border border-borde px-3 py-1 text-sm hover:bg-superficie-suave"
                            >
                                Elegir
                            </a>
                        </div>
                    </Tarjeta>
                </ul>

                <h3 v-if="combosDeCategoria.length > 0" class="text-lg font-semibold">Combos</h3>

                <ul v-if="combosDeCategoria.length > 0" class="flex w-full max-w-md flex-col gap-3">
                    <Tarjeta
                        como="li"
                        sin-padding
                        v-for="combo in combosDeCategoria"
                        :key="combo.id"
                        class="flex items-center justify-between px-4 py-3"
                    >
                        <div>
                            <p class="font-medium">{{ combo.nombre }}</p>
                            <p class="text-sm text-texto-suave">{{ combo.duracion_minutos }} min</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <p class="font-semibold">${{ combo.precio }}</p>
                            <a
                                :href="`/reservar/combo/${combo.id}/horarios?fecha=${hoy}`"
                                class="rounded border border-borde px-3 py-1 text-sm hover:bg-superficie-suave"
                            >
                                Elegir
                            </a>
                        </div>
                    </Tarjeta>
                </ul>
            </template>

            <UbicacionLocal v-if="!categoriaElegida" />
        </div>
    </AuthenticatedLayout>
</template>
