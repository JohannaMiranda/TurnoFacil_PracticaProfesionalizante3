import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import BarraFechaSimulada from './Components/BarraFechaSimulada.vue';

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        // La barra de fecha simulada va junto a la página, no dentro de un
        // layout, para que aparezca en todas (también sin sesión).
        createApp({ render: () => [h(App, props), h(BarraFechaSimulada)] })
            .use(plugin)
            .use(createPinia())
            .mount(el);
    },
});
