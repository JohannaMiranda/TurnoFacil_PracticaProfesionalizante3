import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';

// Configuración de las pruebas del frontend (Vitest). Se mantiene separada de
// vite.config.js para no cargar el plugin de Laravel ni Tailwind al testear.
export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'jsdom',
        include: ['tests/js/**/*.test.js'],
        setupFiles: ['tests/js/ayudas/setup.js'],
        coverage: {
            provider: 'v8',
            reporter: [['text', { skipFull: false }], 'text-summary'],
            include: ['resources/js/**/*.{js,vue}'],
        },
    },
});
