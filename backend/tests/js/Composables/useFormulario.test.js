import { beforeEach, describe, expect, it, vi } from 'vitest';

const form = {
    post: vi.fn(),
    put: vi.fn(),
    reset: vi.fn(),
};

vi.mock('@inertiajs/vue3', () => ({ useForm: () => form }));

import { useFormulario } from '../../../resources/js/Composables/useFormulario';

describe('useFormulario', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('envía con el método y la URL indicados y pasa las opciones', () => {
        const { enviar } = useFormulario({ texto: '' });

        enviar('put', '/chat', { preserveScroll: true });

        expect(form.put).toHaveBeenCalledWith('/chat', expect.objectContaining({ preserveScroll: true }));
    });

    it('reinicia los campos indicados solo cuando el envío tiene éxito', () => {
        const { enviar } = useFormulario({ texto: '' }, { reiniciarAlExito: ['texto'] });

        enviar('post', '/chat');
        form.post.mock.calls[0][1].onSuccess({});

        expect(form.reset).toHaveBeenCalledWith('texto');
    });

    it('reinicia los campos al terminar aunque haya errores', () => {
        const { enviar } = useFormulario({ email: '', password: '' }, { reiniciarAlTerminar: ['password'] });

        enviar('post', '/login');
        form.post.mock.calls[0][1].onFinish({});

        expect(form.reset).toHaveBeenCalledWith('password');
    });

    it('sin campos a reiniciar no llama a reset y respeta los callbacks propios', () => {
        const alExito = vi.fn();
        const alTerminar = vi.fn();
        const { enviar } = useFormulario({ texto: '' });

        enviar('post', '/chat', { onSuccess: alExito, onFinish: alTerminar });
        form.post.mock.calls[0][1].onSuccess({ ok: true });
        form.post.mock.calls[0][1].onFinish({ visita: 1 });

        expect(form.reset).not.toHaveBeenCalled();
        expect(alExito).toHaveBeenCalledWith({ ok: true });
        expect(alTerminar).toHaveBeenCalledWith({ visita: 1 });
    });
});
