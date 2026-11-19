<script setup>
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Input from '../../../Components/Input.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import InsigniaEstado from '../../../Components/InsigniaEstado.vue';
import { formatearPrecio } from '../../../Composables/formatearPrecio';

const props = defineProps({
    desde: String,
    hasta: String,
    turnosPorEstado: Object,
    serviciosMasSolicitados: Array,
    ingresoEstimado: String,
    resumenPorProfesional: Array,
});

function cambiarRango(event) {
    router.get('/admin/resumen', {
        desde: event.target.form.desde.value,
        hasta: event.target.form.hasta.value,
    });
}

// Los servicios se muestran con una barra proporcional al más pedido.
const maximoServicio = computed(() => Math.max(1, ...props.serviciosMasSolicitados.map((item) => item.cantidad)));
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-6">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-semibold">Resumen de actividad</h1>
                    <p class="text-texto-suave">Cómo viene el negocio en el período elegido.</p>
                </div>

                <form class="flex items-end gap-3 text-sm">
                    <Input id="desde" label="Desde" name="desde" type="date" :model-value="desde" @change="cambiarRango" />
                    <Input id="hasta" label="Hasta" name="hasta" type="date" :model-value="hasta" @change="cambiarRango" />
                </form>
            </header>

            <section aria-labelledby="titulo-estados" class="flex flex-col gap-3">
                <h2 id="titulo-estados" class="text-lg font-semibold">Turnos por estado</h2>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Tarjeta v-for="(cantidad, estado) in turnosPorEstado" :key="estado" como="li" class="flex flex-col items-start gap-2">
                        <InsigniaEstado :estado="estado" />
                        <span class="text-4xl font-semibold">{{ cantidad }}</span>
                    </Tarjeta>
                </ul>
            </section>

            <section aria-labelledby="titulo-ingreso">
                <Tarjeta class="flex flex-col gap-1">
                    <h2 id="titulo-ingreso" class="text-sm font-medium text-texto-suave">Ingreso estimado del período</h2>
                    <p class="text-4xl font-semibold text-primario">{{ formatearPrecio(ingresoEstimado) }}</p>
                    <p class="text-sm text-texto-suave">Suma del precio de los turnos atendidos en el rango seleccionado.</p>
                </Tarjeta>
            </section>

            <div class="grid gap-8 md:grid-cols-2">
                <section aria-labelledby="titulo-servicios" class="flex flex-col gap-3">
                    <h2 id="titulo-servicios" class="text-lg font-semibold">Servicios más solicitados</h2>
                    <p v-if="serviciosMasSolicitados.length === 0" class="text-sm text-texto-suave">
                        No hay turnos registrados en este rango.
                    </p>
                    <Tarjeta v-else como="div">
                        <ol class="flex flex-col gap-4">
                            <li v-for="item in serviciosMasSolicitados" :key="item.clave" class="flex flex-col gap-1">
                                <div class="flex items-baseline justify-between gap-2 text-sm">
                                    <span>
                                        {{ item.servicio }}<span v-if="item.esCombo" class="text-texto-suave"> · combo</span>
                                    </span>
                                    <span class="font-semibold">{{ item.cantidad }}</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-superficie-suave" aria-hidden="true">
                                    <div
                                        class="h-full rounded-full bg-primario"
                                        :style="{ width: `${(item.cantidad / maximoServicio) * 100}%` }"
                                    ></div>
                                </div>
                            </li>
                        </ol>
                    </Tarjeta>
                </section>

                <section aria-labelledby="titulo-profesionales" class="flex flex-col gap-3">
                    <h2 id="titulo-profesionales" class="text-lg font-semibold">Por profesional</h2>
                    <p v-if="resumenPorProfesional.length === 0" class="text-sm text-texto-suave">
                        No hay profesionales activas.
                    </p>
                    <Tarjeta v-else como="div">
                        <ul class="flex flex-col divide-y divide-borde/40">
                            <li
                                v-for="item in resumenPorProfesional"
                                :key="item.profesional_id"
                                class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0"
                            >
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ item.profesional }}</span>
                                    <span class="text-sm text-texto-suave">{{ item.cantidad }} {{ item.cantidad === 1 ? 'turno' : 'turnos' }}</span>
                                </span>
                                <span class="shrink-0 font-semibold">{{ formatearPrecio(item.ingresoEstimado) }}</span>
                            </li>
                        </ul>
                    </Tarjeta>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
