<script setup>
import FormularioReprogramar from '../../../Components/FormularioReprogramar.vue';

defineProps({
    turno: Object,
    servicio: Object,
    fecha: String,
    horarios: Array,
});
</script>

<template>
    <FormularioReprogramar
        :turno="turno"
        :servicio="servicio"
        :fecha="fecha"
        :horarios="horarios"
        ruta-base="/profesional/turnos"
        volver-href="/mi-agenda"
        volver-texto="Volver a mi agenda"
    />
</template>
