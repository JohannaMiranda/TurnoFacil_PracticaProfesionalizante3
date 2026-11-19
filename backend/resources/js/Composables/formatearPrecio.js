const opciones = { style: 'currency', currency: 'ARS' };

const sinCentavos = new Intl.NumberFormat('es-AR', { ...opciones, minimumFractionDigits: 0, maximumFractionDigits: 0 });
const conCentavos = new Intl.NumberFormat('es-AR', { ...opciones, minimumFractionDigits: 2, maximumFractionDigits: 2 });

/**
 * Da formato de pesos argentinos a un precio que llega del servidor como
 * número o como texto ("18000.00" → "$ 18.000"). Sin centavos si es entero.
 * Devuelve '' si el valor falta o no es un número.
 */
export function formatearPrecio(valor) {
    if (valor === null || valor === undefined || valor === '') {
        return '';
    }

    const numero = Number(valor);

    if (!Number.isFinite(numero)) {
        return '';
    }

    return Number.isInteger(numero) ? sinCentavos.format(numero) : conCentavos.format(numero);
}
