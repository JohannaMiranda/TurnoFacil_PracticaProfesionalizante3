import { describe, expect, it, vi } from 'vitest';
import { useConfirmacion } from '../../../resources/js/Composables/useConfirmacion';

describe('useConfirmacion', () => {
    it('arranca cerrado', () => {
        const { estado } = useConfirmacion();

        expect(estado.abierto).toBe(false);
    });

    it('pedir() abre el diálogo con los textos indicados y valores por defecto', () => {
        const { estado, pedir } = useConfirmacion();

        pedir({ titulo: '¿Cancelar este turno?', peligro: true });

        expect(estado.abierto).toBe(true);
        expect(estado.titulo).toBe('¿Cancelar este turno?');
        expect(estado.peligro).toBe(true);
        expect(estado.textoAceptar).toBe('Aceptar');
        expect(estado.pedirMotivo).toBe(false);
    });

    it('aceptar() cierra y ejecuta la acción con el motivo sin espacios sobrantes', () => {
        const { estado, pedir, aceptar } = useConfirmacion();
        const alAceptar = vi.fn();

        pedir({ titulo: 'x', pedirMotivo: true, alAceptar });
        estado.motivo = '  llovía  ';
        aceptar();

        expect(estado.abierto).toBe(false);
        expect(alAceptar).toHaveBeenCalledWith('llovía');
    });

    it('cerrar() cierra sin ejecutar la acción', () => {
        const { estado, pedir, cerrar } = useConfirmacion();
        const alAceptar = vi.fn();

        pedir({ titulo: 'x', alAceptar });
        cerrar();

        expect(estado.abierto).toBe(false);
        expect(alAceptar).not.toHaveBeenCalled();
    });

    it('un nuevo pedir() no arrastra el motivo ni las opciones anteriores', () => {
        const { estado, pedir } = useConfirmacion();

        pedir({ titulo: 'a', pedirMotivo: true, peligro: true });
        estado.motivo = 'viejo';
        pedir({ titulo: 'b' });

        expect(estado.motivo).toBe('');
        expect(estado.pedirMotivo).toBe(false);
        expect(estado.peligro).toBe(false);
    });
    it('aceptar() sin acción solo cierra el diálogo', () => {
        const { estado, pedir, aceptar } = useConfirmacion();

        pedir({ titulo: 'x' });
        aceptar();

        expect(estado.abierto).toBe(false);
    });
});
