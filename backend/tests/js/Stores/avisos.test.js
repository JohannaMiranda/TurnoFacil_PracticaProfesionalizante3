import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it } from 'vitest';
import { useAvisosStore } from '../../../resources/js/Stores/avisos';

describe('store de avisos', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
    });

    it('arranca sin avisos', () => {
        const avisos = useAvisosStore();

        expect(avisos.exito).toBeNull();
        expect(avisos.error).toBeNull();
        expect(avisos.hayAvisos).toBe(false);
    });

    it('sincronizar toma el éxito y el error del flash del servidor', () => {
        const avisos = useAvisosStore();

        avisos.sincronizar({ exito: 'Turno confirmado.', error: null });

        expect(avisos.exito).toBe('Turno confirmado.');
        expect(avisos.error).toBeNull();
        expect(avisos.hayAvisos).toBe(true);
    });

    it('cada sincronización reemplaza el flash anterior', () => {
        const avisos = useAvisosStore();

        avisos.sincronizar({ exito: 'Guardado.' });
        avisos.sincronizar({ error: 'No se pudo cancelar.' });

        expect(avisos.exito).toBeNull();
        expect(avisos.error).toBe('No se pudo cancelar.');
    });

    it('tolera un flash ausente', () => {
        const avisos = useAvisosStore();

        avisos.sincronizar({ exito: 'Guardado.' });
        avisos.sincronizar(undefined);

        expect(avisos.hayAvisos).toBe(false);
    });

    it('descartar oculta solo el aviso indicado', () => {
        const avisos = useAvisosStore();
        avisos.sincronizar({ exito: 'Guardado.', error: 'Otro problema.' });

        avisos.descartar('exito');

        expect(avisos.exito).toBeNull();
        expect(avisos.error).toBe('Otro problema.');

        avisos.descartar('error');
        avisos.descartar('inexistente');

        expect(avisos.hayAvisos).toBe(false);
    });
});
