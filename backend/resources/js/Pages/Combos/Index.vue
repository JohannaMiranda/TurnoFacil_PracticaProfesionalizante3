<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import EncabezadoPagina from '../../Components/EncabezadoPagina.vue';
import ModalConfirmacion from '../../Components/ModalConfirmacion.vue';
import { useConfirmacion } from '../../Composables/useConfirmacion';
import { formatearPrecio } from '../../Composables/formatearPrecio';

const props = defineProps({
    combos: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);
const errorHabilitar = computed(() => page.props.errors?.habilitar);

const activos = computed(() => props.combos.filter((combo) => combo.activo));
const bajas = computed(() => props.combos.filter((combo) => !combo.activo));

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

function habilitar(combo) {
    router.put(`/combos/${combo.id}/habilitar`);
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
            <EncabezadoPagina titulo="Combos" subtitulo="Paquetes de servicios con descuento.">
                <Link href="/combos/nuevo" class="rounded-control bg-primario px-4 py-2 text-sm font-medium text-primario-texto">Nuevo combo</Link>
            </EncabezadoPagina>

            <p v-if="exito" class="rounded-control bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>
            <p v-if="errorHabilitar" role="alert" class="rounded-control bg-peligro px-4 py-2 text-peligro-texto">
                {{ errorHabilitar }}
            </p>

            <section class="flex w-full flex-col gap-3">
                <h2 class="text-lg font-semibold">Activos ({{ activos.length }})</h2>

                <p v-if="activos.length === 0" class="text-texto-suave">No hay combos activos.</p>

                <ul v-else class="flex flex-col gap-3">
                    <Tarjeta
                        como="li"
                        sin-padding
                        v-for="combo in activos"
                        :key="combo.id"
                        class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                    >
                        <div>
                            <p class="font-medium">{{ combo.nombre }}</p>
                            <p class="text-sm text-texto-suave">
                                {{ combo.servicios.map((s) => s.nombre).join(' + ') }} · {{ combo.duracion_minutos }} min
                            </p>
                            <p class="text-sm text-texto-suave">{{ formatearPrecio(combo.precio) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <Link :href="`/combos/${combo.id}/editar`" class="text-sm underline">Editar</Link>
                            <button class="text-sm text-peligro underline" @click="darDeBaja(combo)">
                                Dar de baja
                            </button>
                        </div>
                    </Tarjeta>
                </ul>
            </section>

            <details v-if="bajas.length > 0" class="flex w-full flex-col gap-3">
                <summary class="cursor-pointer text-lg font-semibold">Bajas ({{ bajas.length }})</summary>

                <ul class="mt-3 flex flex-col gap-3">
                    <Tarjeta
                        como="li"
                        sin-padding
                        v-for="combo in bajas"
                        :key="combo.id"
                        class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                    >
                        <div>
                            <p class="font-medium">{{ combo.nombre }}</p>
                            <p class="text-sm text-texto-suave">
                                {{ combo.servicios.map((s) => s.nombre).join(' + ') }} · {{ combo.duracion_minutos }} min
                            </p>
                            <p class="text-sm text-texto-suave">{{ formatearPrecio(combo.precio) }}</p>
                        </div>
                        <button class="text-sm text-primario underline" @click="habilitar(combo)">Habilitar</button>
                    </Tarjeta>
                </ul>
            </details>
        </div>

        <ModalConfirmacion :estado="confirmacion" @aceptar="aceptar" @cerrar="cerrar" />
    </AuthenticatedLayout>
</template>
