<script setup>
import { Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import EncabezadoPagina from '../../../Components/EncabezadoPagina.vue';
import ModalConfirmacion from '../../../Components/ModalConfirmacion.vue';
import { useConfirmacion } from '../../../Composables/useConfirmacion';

defineProps({
    profesionales: Array,
});

const etiquetasCategoria = {
    unas: 'Uñas',
    pestanas_cejas: 'Pestañas y cejas',
};

const { estado: confirmacion, pedir, aceptar, cerrar } = useConfirmacion();

function darDeBaja(profesional) {
    pedir({
        titulo: `¿Dar de baja a ${profesional.nombre} ${profesional.apellido}?`,
        textoAceptar: 'Dar de baja',
        peligro: true,
        alAceptar: () => router.delete(`/admin/profesionales/${profesional.id}`),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
            <EncabezadoPagina titulo="Profesionales" subtitulo="El equipo que atiende en TurnoFácil.">
                <Link href="/admin/profesionales/nuevo" class="rounded-control bg-primario px-4 py-2 text-sm font-medium text-primario-texto">Nueva profesional</Link>
            </EncabezadoPagina>

            <p v-if="profesionales.length === 0" class="py-8 text-center text-texto-suave">
                Todavía no hay profesionales cargadas.
            </p>

            <ul v-else class="flex w-full flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="profesional in profesionales"
                    :key="profesional.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                    :class="{ 'opacity-60': !profesional.activo }"
                >
                    <div>
                        <p class="font-semibold">
                            {{ profesional.nombre }} {{ profesional.apellido }}
                            <span
                                v-if="!profesional.activo"
                                class="ml-1 rounded-full border border-peligro px-2 py-0.5 text-xs font-semibold text-peligro"
                            >
                                Dada de baja
                            </span>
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
        <ModalConfirmacion :estado="confirmacion" @aceptar="aceptar" @cerrar="cerrar" />
    </AuthenticatedLayout>
</template>
