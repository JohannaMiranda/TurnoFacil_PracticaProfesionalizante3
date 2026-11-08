<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div class="min-h-screen">
        <header class="flex items-center justify-between border-b border-gray-200 px-6 py-3">
            <div class="flex items-center gap-6">
                <span class="font-semibold">TurnoFácil</span>

                <nav v-if="page.props.auth.user.rol === 'clienta'" class="flex items-center gap-4 text-sm">
                    <Link href="/servicios" class="hover:underline">Catálogo</Link>
                    <Link href="/mis-turnos" class="hover:underline">Mis turnos</Link>
                </nav>

                <nav v-else-if="page.props.auth.user.rol === 'administradora'" class="flex items-center gap-4 text-sm">
                    <Link href="/admin/profesionales" class="hover:underline">Profesionales</Link>
                    <Link href="/admin/servicios" class="hover:underline">Servicios</Link>
                    <Link href="/combos" class="hover:underline">Combos</Link>
                    <Link href="/admin/agenda" class="hover:underline">Agenda</Link>
                    <Link href="/disponibilidad" class="hover:underline">Disponibilidad</Link>
                    <Link href="/admin/clientas" class="hover:underline">Clientas</Link>
                    <Link href="/admin/resumen" class="hover:underline">Resumen</Link>
                    <Link href="/chat" class="hover:underline">
                        Chat
                        <span v-if="page.props.chat.noLeidos > 0" class="ml-1 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">
                            {{ page.props.chat.noLeidos }}
                        </span>
                    </Link>
                </nav>

                <nav v-else-if="page.props.auth.user.rol === 'profesional'" class="flex items-center gap-4 text-sm">
                    <Link href="/mi-agenda" class="hover:underline">Mi agenda</Link>
                    <Link href="/combos" class="hover:underline">Combos</Link>
                    <Link href="/chat" class="hover:underline">
                        Chat
                        <span v-if="page.props.chat.noLeidos > 0" class="ml-1 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">
                            {{ page.props.chat.noLeidos }}
                        </span>
                    </Link>
                </nav>
            </div>

            <div class="flex items-center gap-4">
                <span class="text-sm text-gray-700">
                    {{ page.props.auth.user.nombre }} {{ page.props.auth.user.apellido }}
                    <span class="text-gray-400">·</span>
                    <span class="capitalize">{{ page.props.auth.user.rol }}</span>
                </span>

                <Link href="/logout" method="post" as="button" class="text-sm text-red-600 underline">
                    Cerrar sesión
                </Link>
            </div>
        </header>

        <slot />
    </div>
</template>
