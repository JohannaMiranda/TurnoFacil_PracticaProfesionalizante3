import { vi } from 'vitest';

// Setup global de la suite (vitest.config.js → setupFiles): todo archivo de
// prueba que importe @inertiajs/vue3, directa o indirectamente, recibe el
// doble de tests/js/ayudas/inertiaFalso.js. Una prueba puede sobrescribirlo
// con su propio vi.mock.
vi.mock('@inertiajs/vue3', async () => (await import('./inertiaFalso.js')).inertiaFalso);
