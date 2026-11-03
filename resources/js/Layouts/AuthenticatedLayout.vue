<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

// Obtenemos los props globales compartidos (settings, auth y usuario)
const page = usePage();
const settings = computed(() => page.props.settings || {});
const auth = computed(() => page.props.auth || {});
const user = computed(() => page.props.auth?.user || {});
</script>

<template>
    <div class="min-h-screen bg-gray-100 flex">

        <!-- SIDEBAR LATERAL IZQUIERDO -->
        <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col fixed inset-y-0 z-50 border-r border-slate-800">

            <!-- Logo y Título Dinámico del Motor -->
            <div class="p-6 border-b border-slate-800 flex items-center gap-3">
                <div class="h-9 w-9 rounded-lg flex items-center justify-center font-bold text-white shadow"
                    :style="{ backgroundColor: settings.colors?.primary || '#D99A24' }">
                    ⚡
                </div>
                <span class="font-bold text-base text-white truncate">{{ settings.site_name || 'SaaS Core' }}</span>
            </div>

            <!-- Menú de Navegación -->
            <nav class="flex-1 p-4 space-y-1.5 text-sm font-medium overflow-y-auto">

                <!-- Dashboard General -->
                <Link :href="route('dashboard')"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                    :class="route().current('dashboard') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                    📊 Dashboard
                </Link>

                <!-- Sección: Administración -->
                <div class="pt-5 pb-2 text-xs font-semibold text-slate-500 uppercase tracking-wider px-4">
                    Administración
                </div>

                <Link :href="route('admin.settings.index')"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.settings.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                    ⚙️ Configuración del Motor
                </Link>

                <Link :href="route('admin.roles.index')"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.roles.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                    🛡️ Roles y Permisos
                </Link>

                <!-- Enlace Panel de Usuarios (Protegido por Permiso) -->
                <template
                    v-if="auth.user?.permissions?.includes('gestionar roles y permisos') || auth.user?.roles?.includes('Super Administrador')">
                    <Link :href="route('admin.users.index')"
                        class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                        :class="route().current('admin.users.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                        👥 Gestión de Usuarios
                    </Link>
                </template>

                <!-- Sección: Módulos Transversales Dinámicos -->
                <div class="pt-5 pb-2 text-xs font-semibold text-slate-500 uppercase tracking-wider px-4">
                    Módulos Activos
                </div>

                <!-- Módulo PQRS (Condicionado por el interruptor global y el permiso) -->
                <template v-if="settings.modules_status?.pqr">
                    <Link :href="route('pqr.index')"
                        class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                        :class="route().current('pqr.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                        💬 Soporte y PQRS
                    </Link>
                </template>

                <!-- Módulo Legal -->
                <template v-if="settings.modules_status?.legal">
                    <Link :href="route('admin.legal.index')"
                        class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                        :class="route().current('admin.legal.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                        ⚖️ Documentos Legales
                    </Link>
                </template>

            </nav>

            <!-- Pie del Sidebar (Usuario y Salir) -->
            <div class="p-4 border-t border-slate-800 bg-slate-950/40">
                <div class="flex items-center justify-between mb-3 px-2">
                    <div class="truncate">
                        <p class="text-xs font-semibold text-white truncate">{{ user.name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ user.email }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Link :href="route('profile.edit')"
                        class="flex-1 text-center text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 py-1.5 rounded transition-colors">
                        Perfil
                    </Link>
                    <Link :href="route('logout')" method="post" as="button"
                        class="flex-1 text-center text-xs bg-red-900/40 hover:bg-red-900/60 text-red-300 py-1.5 rounded transition-colors">
                        Salir
                    </Link>
                </div>
            </div>

        </aside>

        <!-- CONTENIDO PRINCIPAL (Desplazado a la derecha por el ancho del Sidebar) -->
        <div class="flex-1 ml-64 flex flex-col min-h-screen">

            <!-- Barra superior limpia -->
            <header
                class="bg-white shadow-sm h-16 flex items-center justify-between px-8 border-b border-gray-200 z-10">
                <div>
                    <!-- Slot para el título de la página -->
                    <slot name="header" />
                </div>

                <div class="flex items-center gap-4 text-sm text-gray-600">
                    <span
                        class="bg-indigo-50 text-indigo-700 px-3 py-1 rounded-full text-xs font-medium border border-indigo-100">
                        SaaS Boilerplate v1.0
                    </span>
                </div>
            </header>

            <!-- Cuerpo principal de la vista -->
            <main class="flex-1 p-8">
                <slot />
            </main>

        </div>

    </div>
</template>