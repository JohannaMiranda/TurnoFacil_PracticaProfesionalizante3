<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import Tarjeta from '../../Components/Tarjeta.vue';
import EncabezadoPagina from '../../Components/EncabezadoPagina.vue';
import Boton from '../../Components/Boton.vue';
import Input from '../../Components/Input.vue';
import ModalConfirmacion from '../../Components/ModalConfirmacion.vue';
import { useConfirmacion } from '../../Composables/useConfirmacion';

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

const page = usePage();
const exito = computed(() => page.props.flash.exito);

// Id de la franja que se está editando (null = se está agregando una nueva).
const editando = ref(null);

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

function editar(franja) {
    editando.value = franja.id;
    form.clearErrors();
    form.profesional_id = franja.profesional_id;
    form.categoria = franja.categoria;
    form.dia_semana = franja.dia_semana;
    form.hora_inicio = franja.hora_inicio.slice(0, 5);
    form.hora_fin = franja.hora_fin.slice(0, 5);
    form.permite_combo_mixto = Boolean(franja.permite_combo_mixto);
    form.solo_combos = Boolean(franja.solo_combos);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cancelarEdicion() {
    editando.value = null;
    form.clearErrors();
    form.reset('hora_inicio', 'hora_fin', 'permite_combo_mixto', 'solo_combos');
}

function submit() {
    if (editando.value !== null) {
        form.put(`/disponibilidad/${editando.value}`, {
            preserveScroll: true,
            onSuccess: () => cancelarEdicion(),
        });

        return;
    }

    form.post('/disponibilidad', {
        preserveScroll: true,
        onSuccess: () => form.reset('hora_inicio', 'hora_fin', 'permite_combo_mixto', 'solo_combos'),
    });
}

const { estado: confirmacion, pedir, aceptar, cerrar } = useConfirmacion();

function eliminar(franja) {
    pedir({
        titulo: '¿Eliminar esta franja horaria?',
        textoAceptar: 'Eliminar',
        peligro: true,
        alAceptar: () => router.delete(`/disponibilidad/${franja.id}`, { preserveScroll: true }),
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
            <EncabezadoPagina
                titulo="Disponibilidad"
                subtitulo="Las profesionales no cargan sus propios horarios: te los piden por el chat y los configurás acá."
            />

            <p v-if="exito" class="rounded-control bg-exito-fondo px-4 py-2 text-exito-texto">{{ exito }}</p>

            <p v-if="profesionales.length === 0" class="py-8 text-center text-texto-suave">
                Todavía no hay profesionales activas. Cargalas primero en "Profesionales".
            </p>

            <Tarjeta v-else como="form" class="flex w-full flex-col gap-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="profesional_id" class="mb-1 block text-sm text-texto-suave">Profesional</label>
                        <select
                            id="profesional_id"
                            v-model="form.profesional_id"
                            :disabled="editando !== null"
                            class="w-full rounded-control border border-borde bg-superficie px-3 py-2 disabled:opacity-60"
                        >
                            <option v-for="profesional in profesionales" :key="profesional.id" :value="profesional.id">
                                {{ profesional.nombre }} {{ profesional.apellido }}
                            </option>
                        </select>
                        <p v-if="form.errors.profesional_id" class="mt-1 text-sm text-peligro">{{ form.errors.profesional_id }}</p>
                    </div>
                    <div>
                        <label for="categoria" class="mb-1 block text-sm text-texto-suave">Categoría</label>
                        <select id="categoria" v-model="form.categoria" class="w-full rounded-control border border-borde bg-superficie px-3 py-2">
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
                        class="w-full rounded-control border border-borde bg-superficie px-3 py-2"
                    >
                        <option v-for="dia in dias" :key="dia.value" :value="dia.value">{{ dia.label }}</option>
                    </select>
                    <p v-if="form.errors.dia_semana" class="mt-1 text-sm text-peligro">{{ form.errors.dia_semana }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Input
                        id="hora_inicio"
                        label="Desde"
                        v-model="form.hora_inicio"
                        type="time"
                        :error="form.errors.hora_inicio"
                    />
                    <Input
                        id="hora_fin"
                        label="Hasta"
                        v-model="form.hora_fin"
                        type="time"
                        :error="form.errors.hora_fin"
                    />
                </div>

                <label class="flex cursor-pointer items-start gap-3 rounded-control border border-borde p-3 has-[:checked]:border-primario has-[:checked]:bg-superficie-suave">
                    <input v-model="form.permite_combo_mixto" type="checkbox" class="mt-1 h-4 w-4 accent-primario" />
                    <span>
                        Admite combo mixto
                        <span class="block text-sm text-texto-suave">Uñas + pestañas y cejas a la vez.</span>
                    </span>
                </label>

                <label class="flex cursor-pointer items-start gap-3 rounded-control border border-borde p-3 has-[:checked]:border-primario has-[:checked]:bg-superficie-suave">
                    <input v-model="form.solo_combos" type="checkbox" class="mt-1 h-4 w-4 accent-primario" />
                    <span>
                        Solo combos
                        <span class="block text-sm text-texto-suave">No se reservan servicios sueltos en esta franja.</span>
                    </span>
                </label>

                <p v-if="editando !== null" class="text-sm text-texto-suave">
                    Estás editando una franja existente. La profesional no se puede cambiar.
                </p>

                <div class="flex flex-wrap justify-end gap-3">
                    <Boton type="submit" :disabled="form.processing">
                        {{ editando !== null ? 'Guardar cambios' : 'Agregar franja' }}
                    </Boton>
                    <Boton v-if="editando !== null" type="button" variante="secundario" @click="cancelarEdicion">
                        Cancelar
                    </Boton>
                </div>
            </Tarjeta>

            <section v-for="profesional in profesionales" :key="profesional.id" class="flex w-full flex-col gap-3">
                <h2 class="text-lg font-semibold">{{ profesional.nombre }} {{ profesional.apellido }}</h2>

                <p v-if="franjasDe(profesional).length === 0" class="text-sm text-texto-suave">Sin franjas configuradas.</p>

                <ul v-else class="flex flex-col gap-3">
                    <Tarjeta
                        como="li"
                        sin-padding
                        v-for="franja in franjasDe(profesional)"
                        :key="franja.id"
                        class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                    >
                        <div>
                            <p class="font-semibold">
                                {{ etiquetaDia(franja.dia_semana) }}
                                <span class="font-normal">· {{ franja.hora_inicio.slice(0, 5) }} a {{ franja.hora_fin.slice(0, 5) }} hs</span>
                            </p>
                            <p class="text-sm text-texto-suave">
                                {{ etiquetasCategoria[franja.categoria] }}
                                <span v-if="franja.permite_combo_mixto"> · combo mixto</span>
                                <span v-if="franja.solo_combos"> · solo combos</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <button class="text-sm underline" @click="editar(franja)">Editar</button>
                            <button class="text-sm text-peligro underline" @click="eliminar(franja)">Eliminar</button>
                        </div>
                    </Tarjeta>
                </ul>
            </section>
        </div>
        <ModalConfirmacion :estado="confirmacion" @aceptar="aceptar" @cerrar="cerrar" />
    </AuthenticatedLayout>
</template>
