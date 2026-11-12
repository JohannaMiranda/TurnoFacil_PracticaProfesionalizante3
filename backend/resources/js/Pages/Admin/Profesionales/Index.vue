<script setup>
import { Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';

defineProps({
    profesionales: Array,
});

const etiquetasCategoria = {
    unas: 'Uñas',
    pestanas_cejas: 'Pestañas y cejas',
};

function darDeBaja(profesional) {
    if (confirm(`¿Dar de baja a ${profesional.nombre} ${profesional.apellido}?`)) {
        router.delete(`/admin/profesionales/${profesional.id}`);
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Profesionales — TurnoFácil</h1>

            <Link
                href="/admin/profesionales/nuevo"
                class="rounded bg-primario px-4 py-2 text-sm text-primario-texto"
            >
                Nueva profesional
            </Link>

            <p v-if="profesionales.length === 0" class="text-texto-suave">Todavía no hay profesionales cargadas.</p>

            <ul v-else class="flex w-full max-w-lg flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="profesional in profesionales"
                    :key="profesional.id"
                    class="flex items-center justify-between px-4 py-3"
                    :class="{ 'opacity-50': !profesional.activo }"
                >
                    <div>
                        <p class="font-medium">
                            {{ profesional.nombre }} {{ profesional.apellido }}
                            <span v-if="!profesional.activo" class="text-sm text-peligro">(dada de baja)</span>
                        </p>
                        <p class="text-sm text-texto-suave">{{ profesional.email }}</p>
                        <p class="text-sm text-texto-suave">
                            {{ profesional.especialidades.map((c) => etiquetasCategoria[c]).join(' · ') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <Link :href="`/admin/profesionales/${profesional.id}/editar`" class="text-sm underline">
                            Editar
                        </Link>
                        <button
                            v-if="profesional.activo"
                            class="text-sm text-peligro underline"
                            @click="darDeBaja(profesional)"
                        >
                            Dar de baja
                        </button>
                    </div>
                </Tarjeta>
            </ul>
        </div>
    </AuthenticatedLayout>
</template>
