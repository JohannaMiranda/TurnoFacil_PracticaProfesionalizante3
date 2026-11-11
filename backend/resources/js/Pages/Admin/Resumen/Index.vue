<script setup>
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    desde: String,
    hasta: String,
    turnosPorEstado: Object,
    serviciosMasSolicitados: Array,
    ingresoEstimado: String,
    resumenPorProfesional: Array,
});

const etiquetasEstado = {
    pendiente: 'Pendiente',
    confirmado: 'Confirmado',
    atendido: 'Atendido',
    cancelado: 'Cancelado',
};

function cambiarRango(event) {
    router.get('/admin/resumen', {
        desde: event.target.form.desde.value,
        hasta: event.target.form.hasta.value,
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Resumen de actividad — TurnoFácil</h1>

            <form class="flex items-center gap-3 text-sm">
                <label>
                    Desde
                    <input name="desde" type="date" :value="desde" class="rounded border border-borde bg-superficie px-2 py-1" @change="cambiarRango" />
                </label>
                <label>
                    Hasta
                    <input name="hasta" type="date" :value="hasta" class="rounded border border-borde bg-superficie px-2 py-1" @change="cambiarRango" />
                </label>
            </form>

            <div class="flex w-full max-w-2xl flex-col gap-6">
                <section>
                    <h2 class="mb-2 font-medium">Turnos por estado</h2>
                    <ul class="flex gap-6 text-sm">
                        <li v-for="(cantidad, estado) in turnosPorEstado" :key="estado">
                            {{ etiquetasEstado[estado] }}: <span class="font-semibold">{{ cantidad }}</span>
                        </li>
                    </ul>
                </section>

                <section>
                    <h2 class="mb-2 font-medium">Servicios más solicitados</h2>
                    <p v-if="serviciosMasSolicitados.length === 0" class="text-sm text-texto-suave">
                        No hay turnos registrados en este rango.
                    </p>
                    <ol v-else class="flex flex-col gap-1 text-sm">
                        <li v-for="item in serviciosMasSolicitados" :key="item.clave">
                            {{ item.servicio }}<span v-if="item.esCombo" class="text-texto-suave"> · combo</span> ({{ item.cantidad }})
                        </li>
                    </ol>
                </section>

                <section>
                    <h2 class="font-medium">
                        Ingreso estimado del período: <span class="font-semibold">${{ ingresoEstimado }}</span>
                    </h2>
                    <p class="text-sm text-texto-suave">Suma del precio de los turnos atendidos en el rango seleccionado.</p>
                </section>

                <section>
                    <h2 class="mb-2 font-medium">Por profesional</h2>
                    <p v-if="resumenPorProfesional.length === 0" class="text-sm text-texto-suave">
                        No hay profesionales activas.
                    </p>
                    <ul v-else class="flex flex-col gap-1 text-sm">
                        <li v-for="item in resumenPorProfesional" :key="item.profesional_id">
                            {{ item.profesional }}: {{ item.cantidad }} turnos · ${{ item.ingresoEstimado }}
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
