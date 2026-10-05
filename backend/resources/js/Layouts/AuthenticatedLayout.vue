<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div class="min-h-screen">
        <header class="flex items-center justify-between border-b border-gray-200 px-6 py-3">
            <span class="text-sm text-gray-700">
                {{ page.props.auth.user.nombre }} {{ page.props.auth.user.apellido }}
                <span class="text-gray-400">·</span>
                <span class="capitalize">{{ page.props.auth.user.rol }}</span>
            </span>

            <Link href="/logout" method="post" as="button" class="text-sm text-red-600 underline">
                Cerrar sesión
            </Link>
        </header>

        <slot />
    </div>
</template>
