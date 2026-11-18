<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import ModalConfirmacion from '../../Components/ModalConfirmacion.vue';
import { useConfirmacion } from '../../Composables/useConfirmacion';

defineProps({
    combos: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);

const { estado: confirmacion, pedir, aceptar, cerrar } = useConfirmacion();

function darDeBaja(combo) {
    pedir({
        titulo: `¿Dar de baja el combo "${combo.nombre}"?`,
        mensaje: 'Deja de ofrecerse para nuevas reservas. Los turnos ya reservados no cambian.',
        textoAceptar: 'Dar de baja',
        peligro: true,
        alAceptar: () => router.delete(`/combos/${combo.id}`),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Combos — TurnoFácil</h1>

            <p v-if="exito" class="rounded bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <Link href="/combos/nuevo" class="rounded bg-primario px-4 py-2 text-sm text-primario-texto">
                Nuevo combo
            </Link>

            <p v-if="combos.length === 0" class="text-texto-suave">Todavía no hay combos cargados.</p>

            <ul v-else class="flex w-full max-w-lg flex-col gap-3">
                <Tarjeta
                    como="li"
                    sin-padding
                    v-for="combo in combos"
                    :key="combo.id"
                    class="flex items-center justify-between px-4 py-3"
                    :class="{ 'opacity-50': !combo.activo }"
                >
                    <div>
                        <p class="font-medium">
                            {{ combo.nombre }}
                            <span v-if="!combo.activo" class="text-sm text-peligro">(dado de baja)</span>
                        </p>
                        <p class="text-sm text-texto-suave">
                            {{ combo.servicios.map((s) => s.nombre).join(' + ') }} · {{ combo.duracion_minutos }} min
                        </p>
                        <p class="text-sm text-texto-suave">${{ combo.precio }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <Link v-if="combo.activo" :href="`/combos/${combo.id}/editar`" class="text-sm underline">
                            Editar
                        </Link>
                        <button
                            v-if="combo.activo"
                            class="text-sm text-peligro underline"
                            @click="darDeBaja(combo)"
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
