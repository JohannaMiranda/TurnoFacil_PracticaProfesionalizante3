<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';

defineProps({
    turnos: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);

const etiquetasEstado = {
    pendiente: 'Pendiente',
    confirmado: 'Confirmado',
    cancelado: 'Cancelado',
    atendido: 'Atendido',
};

function cancelar(turno) {
    if (confirm('¿Cancelar este turno?')) {
        router.put(`/turnos/${turno.id}/cancelar`);
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Mis turnos — TurnoFácil</h1>

            <p v-if="exito" class="rounded bg-green-50 px-4 py-2 text-green-800">{{ exito }}</p>

            <p v-if="turnos.length === 0" class="text-gray-600">Todavía no hay turnos registrados.</p>

            <ul v-else class="flex w-full max-w-2xl flex-col gap-3">
                <li
                    v-for="turno in turnos"
                    :key="turno.id"
                    class="flex items-center justify-between gap-4 rounded border border-gray-300 px-4 py-3"
                >
                    <div>
                        <p class="font-medium">{{ turno.servicio }}</p>
                        <p class="text-sm text-gray-600">
                            {{ turno.fecha }} · {{ turno.hora_inicio }} a {{ turno.hora_fin }} hs
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="text-sm text-gray-700">{{ etiquetasEstado[turno.estado] }}</span>
                        <span class="font-semibold">${{ turno.precio_servicio }}</span>
                        <Link
                            v-if="turno.puedeCancelar"
                            :href="`/turnos/${turno.id}/reprogramar`"
                            class="rounded border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100"
                        >
                            Reprogramar
                        </Link>
                        <button
                            v-if="turno.puedeCancelar"
                            type="button"
                            class="rounded border border-gray-300 px-3 py-1 text-sm hover:bg-gray-100"
                            @click="cancelar(turno)"
                        >
                            Cancelar
                        </button>
                    </div>
                </li>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
