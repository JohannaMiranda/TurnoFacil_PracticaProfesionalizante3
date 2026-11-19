<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BotonWhatsApp from '../Components/BotonWhatsApp.vue';

const page = usePage();

const rol = computed(() => page.props.auth.user.rol);

// Enlaces del menú según el rol. `chat` muestra el contador de no leídos.
const enlacesPorRol = {
    clienta: [
        { href: '/servicios', etiqueta: 'Catálogo' },
        { href: '/mis-turnos', etiqueta: 'Mis turnos' },
    ],
    administradora: [
        { href: '/admin/profesionales', etiqueta: 'Profesionales' },
        { href: '/admin/servicios', etiqueta: 'Servicios' },
        { href: '/combos', etiqueta: 'Combos' },
        { href: '/admin/agenda', etiqueta: 'Agenda' },
        { href: '/disponibilidad', etiqueta: 'Disponibilidad' },
        { href: '/admin/clientas', etiqueta: 'Clientas' },
        { href: '/admin/resumen', etiqueta: 'Resumen' },
        { href: '/chat', etiqueta: 'Chat', chat: true },
    ],
    profesional: [
        { href: '/mi-agenda', etiqueta: 'Mi agenda' },
        { href: '/mi-perfil', etiqueta: 'Mi perfil' },
        { href: '/combos', etiqueta: 'Combos' },
        { href: '/chat', etiqueta: 'Chat', chat: true },
    ],
};

const enlaces = computed(() => enlacesPorRol[rol.value] ?? []);

// El enlace de la sección actual se resalta (ignora el query string).
function esActual(href) {
    const ruta = page.url.split('?')[0];

    return ruta === href || ruta.startsWith(`${href}/`);
}

// En pantallas chicas el menú se despliega con el botón de hamburguesa.
// Cada página monta su propio layout, así que al navegar queda cerrado.
const menuAbierto = ref(false);
</script>

<template>
    <div class="min-h-screen">
        <header class="sticky top-0 z-30 border-b border-borde bg-superficie">
            <div class="flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <div class="flex items-center gap-6">
                    <span class="text-lg font-semibold">TurnoFácil</span>

                    <nav class="hidden items-center gap-1 text-sm md:flex" aria-label="Principal">
                        <Link
                            v-for="enlace in enlaces"
                            :key="enlace.href"
                            :href="enlace.href"
                            class="rounded-control px-3 py-2 transition-colors duration-150 hover:bg-superficie-suave"
                            :class="esActual(enlace.href) ? 'bg-superficie-suave font-medium' : ''"
                            :aria-current="esActual(enlace.href) ? 'page' : undefined"
                        >
                            {{ enlace.etiqueta }}
                            <span
                                v-if="enlace.chat && page.props.chat.noLeidos > 0"
                                class="ml-1 rounded-full bg-peligro px-2 py-0.5 text-xs text-peligro-texto"
                            >
                                {{ page.props.chat.noLeidos }}
                            </span>
                        </Link>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-texto-suave sm:inline">
                        {{ page.props.auth.user.nombre }} {{ page.props.auth.user.apellido }} ·
                        <span class="capitalize">{{ rol }}</span>
                    </span>

                    <Link href="/logout" method="post" as="button" class="text-sm text-peligro underline">
                        Cerrar sesión
                    </Link>

                    <button
                        type="button"
                        class="rounded-control border border-borde p-2 md:hidden"
                        :aria-expanded="menuAbierto"
                        aria-controls="menu-movil"
                        aria-label="Menú"
                        @click="menuAbierto = !menuAbierto"
                    >
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path v-if="!menuAbierto" d="M4 6h16M4 12h16M4 18h16" />
                            <path v-else d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <nav
                v-if="menuAbierto"
                id="menu-movil"
                class="flex flex-col gap-1 border-t border-borde px-4 py-3 text-sm md:hidden"
                aria-label="Principal"
            >
                <p class="px-3 py-1 text-texto-suave sm:hidden">
                    {{ page.props.auth.user.nombre }} {{ page.props.auth.user.apellido }}
                    · <span class="capitalize">{{ rol }}</span>
                </p>
                <Link
                    v-for="enlace in enlaces"
                    :key="enlace.href"
                    :href="enlace.href"
                    class="rounded-control px-3 py-2 hover:bg-superficie-suave"
                    :class="esActual(enlace.href) ? 'bg-superficie-suave font-medium' : ''"
                    :aria-current="esActual(enlace.href) ? 'page' : undefined"
                >
                    {{ enlace.etiqueta }}
                    <span
                        v-if="enlace.chat && page.props.chat.noLeidos > 0"
                        class="ml-1 rounded-full bg-peligro px-2 py-0.5 text-xs text-peligro-texto"
                    >
                        {{ page.props.chat.noLeidos }}
                    </span>
                </Link>
            </nav>
        </header>

        <slot />

        <BotonWhatsApp v-if="rol === 'clienta'" />
    </div>
</template>
