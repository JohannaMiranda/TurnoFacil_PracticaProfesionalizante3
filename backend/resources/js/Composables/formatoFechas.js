/**
 * Etiqueta larga de una fecha 'aaaa-mm-dd' para las agendas, en español de
 * Argentina y con la primera letra en mayúscula ("Lunes 12-10").
 */
export function formatearFecha(fecha) {
    const [anio, mes, dia] = fecha.split('-').map(Number);
    const etiqueta = new Intl.DateTimeFormat('es-AR', {
        weekday: 'long',
        day: '2-digit',
        month: '2-digit',
    }).format(new Date(anio, mes - 1, dia));

    return etiqueta.charAt(0).toUpperCase() + etiqueta.slice(1);
}

/**
 * Convierte una fecha a 'aaaa-mm-dd'.
 *
 * No usa toISOString(): convierte a UTC y corre la fecha un día en zonas
 * horarias adelantadas respecto de UTC. Se formatea con los componentes
 * locales de la fecha.
 */
export function formatearComoISO(fecha) {
    const anio = fecha.getFullYear();
    const mes = String(fecha.getMonth() + 1).padStart(2, '0');
    const dia = String(fecha.getDate()).padStart(2, '0');

    return `${anio}-${mes}-${dia}`;
}

/**
 * Suma (o resta, con un número negativo) días a una fecha 'aaaa-mm-dd' y
 * devuelve la nueva fecha en el mismo formato.
 */
export function moverDias(fecha, dias) {
    const destino = new Date(`${fecha}T00:00:00`);
    destino.setDate(destino.getDate() + dias);

    return formatearComoISO(destino);
}
