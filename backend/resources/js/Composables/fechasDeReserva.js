/**
 * Suma `dias` a una fecha 'aaaa-mm-dd' y devuelve otra 'aaaa-mm-dd'. Trabaja
 * en UTC con la fecha como texto, para que la zona horaria del navegador no
 * pueda correr el día.
 */
export function sumarDias(fecha, dias) {
    const [anio, mes, dia] = fecha.split('-').map(Number);
    const resultado = new Date(Date.UTC(anio, mes - 1, dia + dias));

    return resultado.toISOString().slice(0, 10);
}

const formatoLargo = new Intl.DateTimeFormat('es-AR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    timeZone: 'UTC',
});

/**
 * 'aaaa-mm-dd' → "miércoles, 18 de noviembre" (para mostrarle a la clienta).
 */
export function fechaLarga(fecha) {
    const [anio, mes, dia] = fecha.split('-').map(Number);

    return formatoLargo.format(new Date(Date.UTC(anio, mes - 1, dia)));
}
