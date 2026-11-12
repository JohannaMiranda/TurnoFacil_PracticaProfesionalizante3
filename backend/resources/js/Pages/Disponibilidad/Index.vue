<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';

const props = defineProps({
    profesionales: Array,
    franjas: Array,
});

const dias = [
    { value: 'lunes', label: 'Lunes' },
    { value: 'martes', label: 'Martes' },
    { value: 'miercoles', label: 'Miércoles' },
    { value: 'jueves', label: 'Jueves' },
    { value: 'viernes', label: 'Viernes' },
    { value: 'sabado', label: 'Sábado' },
    { value: 'domingo', label: 'Domingo' },
];

const etiquetasCategoria = {
    unas: 'Uñas',
    pestanas_cejas: 'Pestañas y cejas',
};

const form = useForm({
    profesional_id: props.profesionales[0]?.id ?? '',
    categoria: props.profesionales[0]?.especialidades[0] ?? '',
    dia_semana: 'lunes',
    hora_inicio: '',
    hora_fin: '',
    permite_combo_mixto: false,
    solo_combos: false,
});

// Solo se ofrecen las categorías que la profesional elegida tiene como especialidad (RF-D01).
const categoriasDeLaProfesional = computed(
    () => props.profesionales.find((p) => p.id === Number(form.profesional_id))?.especialidades ?? [],
);

watch(categoriasDeLaProfesional, (categorias) => {
    if (!categorias.includes(form.categoria)) {
        form.categoria = categorias[0] ?? '';
    }
});

function franjasDe(profesional) {
    return props.franjas.filter((f) => f.profesional_id === profesional.id);
}

function etiquetaDia(valor) {
    return dias.find((d) => d.value === valor)?.label ?? valor;
}

function submit() {
    form.post('/disponibilidad', {
        preserveScroll: true,
        onSuccess: () => form.reset('hora_inicio', 'hora_fin', 'permite_combo_mixto', 'solo_combos'),
    });
}

function eliminar(franja) {
    if (confirm('¿Eliminar esta franja horaria?')) {
        router.delete(`/disponibilidad/${franja.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center gap-6 p-6">
            <h1 class="text-2xl font-semibold">Disponibilidad de las profesionales — TurnoFácil</h1>

            <p class="max-w-md text-center text-sm text-texto-suave">
                Las profesionales no cargan sus propios horarios: te los piden por el chat y los configurás acá.
            </p>

            <p v-if="profesionales.length === 0" class="text-texto-suave">
                Todavía no hay profesionales activas. Cargalas primero en "Profesionales".
            </p>

            <form v-else class="flex w-full max-w-md flex-col gap-4" @submit.prevent="submit">
                <div class="flex gap-4">
                    <div class="flex-1">
                        <label for="profesional_id" class="mb-1 block text-sm text-texto-suave">Profesional</label>
                        <select
                            id="profesional_id"
                            v-model="form.profesional_id"
                            class="w-full rounded border border-borde bg-superficie px-3 py-2"
                        >
                            <option v-for="profesional in profesionales" :key="profesional.id" :value="profesional.id">
                                {{ profesional.nombre }} {{ profesional.apellido }}
                            </option>
                        </select>
                        <p v-if="form.errors.profesional_id" class="mt-1 text-sm text-peligro">{{ form.errors.profesional_id }}</p>
                    </div>
                    <div class="flex-1">
                        <label for="categoria" class="mb-1 block text-sm text-texto-suave">Categoría</label>
                        <select id="categoria" v-model="form.categoria" class="w-full rounded border border-borde bg-superficie px-3 py-2">
                            <option v-for="categoria in categoriasDeLaProfesional" :key="categoria" :value="categoria">
                                {{ etiquetasCategoria[categoria] }}
                            </option>
                        </select>
                        <p v-if="form.errors.categoria" class="mt-1 text-sm text-peligro">{{ form.errors.categoria }}</p>
                    </div>
                </div>

                <div>
                    <label for="dia_semana" class="mb-1 block text-sm text-texto-suave">Día</label>
                    <select
                        id="dia_semana"
                        v-model="form.dia_semana"
                        class="w-full rounded border border-borde bg-superficie px-3 py-2"
                    >
                        <option v-for="dia in dias" :key="dia.value" :value="dia.value">{{ dia.label }}</option>
                    </select>
                    <p v-if="form.errors.dia_semana" class="mt-1 text-sm text-peligro">{{ form.errors.dia_semana }}</p>
                </div>

                <div class="flex gap-4">
                    <div class="flex-1">
                        <label for="hora_inicio" class="mb-1 block text-sm text-texto-suave">Desde</label>
                        <input
                            id="hora_inicio"
                            v-model="form.hora_inicio"
                            type="time"
                            class="w-full rounded border border-borde bg-superficie px-3 py-2"
                        />
                        <p v-if="form.errors.hora_inicio" class="mt-1 text-sm text-peligro">{{ form.errors.hora_inicio }}</p>
                    </div>
                    <div class="flex-1">
                        <label for="hora_fin" class="mb-1 block text-sm text-texto-suave">Hasta</label>
                        <input
                            id="hora_fin"
                            v-model="form.hora_fin"
                            type="time"
                            class="w-full rounded border border-borde bg-superficie px-3 py-2"
                        />
                        <p v-if="form.errors.hora_fin" class="mt-1 text-sm text-peligro">{{ form.errors.hora_fin }}</p>
                    </div>
                </div>

                <label class="flex items-center gap-2">
                    <input v-model="form.permite_combo_mixto" type="checkbox" />
                    Admite combo mixto (uñas + pestañas y cejas a la vez)
                </label>

                <label class="flex items-center gap-2">
                    <input v-model="form.solo_combos" type="checkbox" />
                    Solo combos (no se reservan servicios sueltos)
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded bg-primario px-4 py-2 text-primario-texto disabled:opacity-50"
                >
                    Agregar franja
                </button>
            </form>

            <section v-for="profesional in profesionales" :key="profesional.id" class="flex w-full max-w-md flex-col gap-3">
                <h2 class="text-lg font-semibold">{{ profesional.nombre }} {{ profesional.apellido }}</h2>

                <p v-if="franjasDe(profesional).length === 0" class="text-sm text-texto-suave">Sin franjas configuradas.</p>

                <ul v-else class="flex flex-col gap-3">
                    <Tarjeta
                        como="li"
                        sin-padding
                        v-for="franja in franjasDe(profesional)"
                        :key="franja.id"
                        class="flex items-center justify-between px-4 py-3"
                    >
                        <div>
                            <p>{{ etiquetaDia(franja.dia_semana) }}: {{ franja.hora_inicio }} a {{ franja.hora_fin }}</p>
                            <p class="text-sm text-texto-suave">
                                {{ etiquetasCategoria[franja.categoria] }}
                                <span v-if="franja.permite_combo_mixto"> · combo mixto</span>
                                <span v-if="franja.solo_combos"> · solo combos</span>
                            </p>
                        </div>
                        <button class="text-sm text-peligro underline" @click="eliminar(franja)">Eliminar</button>
                    </Tarjeta>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
