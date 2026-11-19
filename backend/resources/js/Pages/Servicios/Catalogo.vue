<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import UbicacionLocal from '../../Components/UbicacionLocal.vue';
import { formatearPrecio } from '../../Composables/formatearPrecio';
import { useFechaEfectiva } from '../../Composables/useFechaEfectiva';

const props = defineProps({
    categoria: [String, null],
    servicios: Array,
    combos: Array,
});

// Los íconos son trazos simples y decorativos (el texto ya dice qué es cada rubro).
const categorias = [
    {
        value: 'unas',
        label: 'Uñas',
        descripcion: 'Esmaltado, semipermanente y diseños.',
        icono: 'M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9ZM19 16l.7 1.8 1.8.7-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7Z',
    },
    {
        value: 'pestanas_cejas',
        label: 'Pestañas y cejas',
        descripcion: 'Lifting, extensiones y diseño de cejas.',
        icono: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
    },
];

const categoriaElegida = computed(() => categorias.find((c) => c.value === props.categoria) ?? null);
const serviciosDeCategoria = computed(() => props.servicios.filter((s) => s.categoria === props.categoria));
const combosDeCategoria = computed(() => props.combos.filter((c) => c.categorias.includes(props.categoria)));

function cantidadDeServicios(categoria) {
    return props.servicios.filter((s) => s.categoria === categoria).length;
}

// Hoy según el servidor (la fecha simulada si hay simulación), nunca new Date().
const { hoy } = useFechaEfectiva();

const claseBotonReservar =
    'rounded-control bg-primario px-4 py-2 text-sm font-medium text-primario-texto transition-colors duration-150 hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario';
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-8 p-6">
            <header class="flex flex-col items-center gap-1 text-center">
                <h1 class="text-3xl font-semibold">Catálogo de servicios</h1>
                <p v-if="!categoriaElegida" class="text-texto-suave">¿Qué servicio querés reservar?</p>
            </header>

            <template v-if="!categoriaElegida">
                <div class="grid w-full max-w-2xl gap-4 sm:grid-cols-2">
                    <Link
                        v-for="opcion in categorias"
                        :key="opcion.value"
                        :href="`/servicios?categoria=${opcion.value}`"
                        class="group flex flex-col items-center gap-3 rounded-tarjeta border border-borde bg-superficie p-8 text-center shadow-tarjeta transition-shadow duration-150 hover:shadow-tarjeta-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primario"
                    >
                        <span
                            class="flex h-14 w-14 items-center justify-center rounded-full bg-superficie-suave text-primario transition-transform duration-150 group-hover:scale-105"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                class="h-7 w-7"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path :d="opcion.icono" />
                            </svg>
                        </span>
                        <span class="text-xl font-semibold">{{ opcion.label }}</span>
                        <span class="text-texto-suave">{{ opcion.descripcion }}</span>
                        <span class="rounded-full bg-superficie-suave px-3 py-1 text-sm">
                            {{ cantidadDeServicios(opcion.value) }} servicios
                        </span>
                    </Link>
                </div>
            </template>

            <template v-else>
                <div class="flex w-full max-w-2xl items-center justify-between">
                    <h2 class="text-xl font-semibold">{{ categoriaElegida.label }}</h2>
                    <Link href="/servicios" class="text-sm underline">Cambiar categoría</Link>
                </div>

                <p v-if="serviciosDeCategoria.length === 0" class="text-texto-suave">
                    Todavía no hay servicios disponibles para reservar en esta categoría.
                </p>

                <ul v-else class="grid w-full max-w-2xl gap-3">
                    <Tarjeta
                        como="li"
                        interactiva
                        v-for="servicio in serviciosDeCategoria"
                        :key="servicio.id"
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div>
                            <p class="font-medium">{{ servicio.nombre }}</p>
                            <p class="text-sm text-texto-suave">{{ servicio.duracion_min }} a {{ servicio.duracion_max }} min</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <p class="text-lg font-semibold">{{ formatearPrecio(servicio.precio) }}</p>
                            <a :href="`/reservar/${servicio.id}/horarios?fecha=${hoy}`" :class="claseBotonReservar">
                                Reservar
                            </a>
                        </div>
                    </Tarjeta>
                </ul>

                <h3 v-if="combosDeCategoria.length > 0" class="w-full max-w-2xl text-lg font-semibold">Combos</h3>

                <ul v-if="combosDeCategoria.length > 0" class="grid w-full max-w-2xl gap-3">
                    <Tarjeta
                        como="li"
                        interactiva
                        v-for="combo in combosDeCategoria"
                        :key="combo.id"
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div>
                            <p class="font-medium">{{ combo.nombre }}</p>
                            <p class="text-sm text-texto-suave">{{ combo.duracion_minutos }} min</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <p class="text-lg font-semibold">{{ formatearPrecio(combo.precio) }}</p>
                            <a :href="`/reservar/combo/${combo.id}/horarios?fecha=${hoy}`" :class="claseBotonReservar">
                                Reservar
                            </a>
                        </div>
                    </Tarjeta>
                </ul>
            </template>

            <UbicacionLocal v-if="!categoriaElegida" />
        </div>
    </AuthenticatedLayout>
</template>
