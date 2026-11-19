<script setup>
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';

defineProps({
    perfil: Object,
});

const etiquetasCategoria = {
    unas: 'Uñas',
    pestanas_cejas: 'Pestañas y cejas',
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Mi perfil — TurnoFácil</h1>

            <Tarjeta class="flex w-full max-w-lg flex-col gap-6">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-texto-suave">Nombre</dt>
                        <dd class="font-medium">{{ perfil.nombre }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-texto-suave">Apellido</dt>
                        <dd class="font-medium">{{ perfil.apellido }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-texto-suave">Celular</dt>
                        <dd class="font-medium">{{ perfil.telefono || 'Sin cargar' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-texto-suave">Correo</dt>
                        <dd class="font-medium break-all">{{ perfil.email }}</dd>
                    </div>
                </dl>

                <section>
                    <h2 class="mb-2 text-sm text-texto-suave">Lo que realizo</h2>
                    <ul class="flex flex-wrap gap-2">
                        <li
                            v-for="categoria in perfil.especialidades"
                            :key="categoria"
                            class="rounded-full bg-superficie-suave px-3 py-1 text-sm font-medium"
                        >
                            {{ etiquetasCategoria[categoria] }}
                        </li>
                    </ul>
                </section>

                <section v-if="perfil.servicios.length > 0">
                    <h2 class="mb-2 text-sm text-texto-suave">Servicios que ofrezco</h2>
                    <ul class="flex flex-col gap-1">
                        <li v-for="servicio in perfil.servicios" :key="servicio.id">
                            {{ servicio.nombre }}
                            <span class="text-sm text-texto-suave">· {{ etiquetasCategoria[servicio.categoria] }}</span>
                        </li>
                    </ul>
                </section>
            </Tarjeta>
        </div>
    </AuthenticatedLayout>
</template>
