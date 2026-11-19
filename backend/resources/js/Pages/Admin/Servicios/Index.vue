<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthenticatedLayout from '../../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../../Components/Tarjeta.vue';
import ModalConfirmacion from '../../../Components/ModalConfirmacion.vue';
import { useConfirmacion } from '../../../Composables/useConfirmacion';
import { formatearPrecio } from '../../../Composables/formatearPrecio';

const props = defineProps({
    servicios: Array,
});

const page = usePage();
const exito = computed(() => page.props.flash.exito);

const categorias = [
    { value: 'unas', label: 'Uñas' },
    { value: 'pestanas_cejas', label: 'Pestañas y cejas' },
];

function serviciosDe(categoria) {
    return props.servicios.filter((s) => s.categoria === categoria);
}

const { estado: confirmacion, pedir, aceptar, cerrar } = useConfirmacion();

function darDeBaja(servicio) {
    pedir({
        titulo: `¿Dar de baja el servicio "${servicio.nombre}"?`,
        mensaje: 'Deja de ofrecerse para nuevas reservas.',
        textoAceptar: 'Dar de baja',
        peligro: true,
        alAceptar: () => router.delete(`/servicios/${servicio.id}`),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Servicios — TurnoFácil</h1>

            <p v-if="exito" class="rounded bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <Link href="/servicios/nuevo" class="rounded bg-primario px-4 py-2 text-sm text-primario-texto">
                Nuevo servicio
            </Link>

            <p v-if="servicios.length === 0" class="text-texto-suave">Todavía no hay servicios cargados.</p>

            <template v-else>
                <section v-for="categoria in categorias" :key="categoria.value" class="flex w-full max-w-lg flex-col gap-3">
                    <h2 class="text-lg font-semibold">{{ categoria.label }}</h2>

                    <p v-if="serviciosDe(categoria.value).length === 0" class="text-sm text-texto-suave">
                        Sin servicios en esta categoría.
                    </p>

                    <ul v-else class="flex flex-col gap-3">
                        <Tarjeta
                            como="li"
                            sin-padding
                            v-for="servicio in serviciosDe(categoria.value)"
                            :key="servicio.id"
                            class="flex items-center justify-between px-4 py-3"
                        >
                            <div>
                                <p class="font-medium">
                                    {{ servicio.nombre }}
                                    <span v-if="servicio.es_adicional" class="text-sm text-texto-suave">(adicional)</span>
                                </p>
                                <p class="text-sm text-texto-suave">
                                    {{ servicio.duracion_min }} a {{ servicio.duracion_max }} min · {{ formatearPrecio(servicio.precio) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <Link :href="`/servicios/${servicio.id}/editar`" class="text-sm underline">Editar</Link>
                                <button class="text-sm text-peligro underline" @click="darDeBaja(servicio)">Dar de baja</button>
                            </div>
                        </Tarjeta>
                    </ul>
                </section>
            </template>
        </div>
        <ModalConfirmacion :estado="confirmacion" @aceptar="aceptar" @cerrar="cerrar" />
    </AuthenticatedLayout>
</template>
