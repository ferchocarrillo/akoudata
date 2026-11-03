<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

// Obtenemos los props globales compartidos (settings y auth del usuario)
const page = usePage();
const settings = computed(() => page.props.settings || {});
const auth = computed(() => page.props.auth || {});

// Validamos si un usuario tiene un rol o permiso específico (Spatie)
const hasRole = (role) => {
    return auth.value.user?.roles?.includes(role) || false;
};
</script>

<template>
    <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col min-h-screen border-r border-slate-800">
        <!-- Logo / Título dinámico heredado del motor -->
        <div class="p-6 border-b border-slate-800 flex items-center gap-3">
            <div class="h-8 w-8 rounded-lg flex items-center justify-center font-bold text-white"
                :style="{ backgroundColor: settings.colors?.primary || '#D99A24' }">
                ⚡
            </div>
            <span class="font-bold text-lg text-white truncate">{{ settings.site_name || 'SaaS Core' }}</span>
        </div>

        <!-- Enlaces de Navegación -->
        <nav class="flex-1 p-4 space-y-1 text-sm font-medium">
            <!-- Dashboard General -->
            <Link :href="route('dashboard')" class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('dashboard') ? 'bg-slate-800 text-white' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                📊 Dashboard
            </Link>

            <!-- Panel de Administración (Visible solo para administradores) -->
            <div class="pt-4 pb-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Administración
            </div>

            <Link :href="route('admin.settings.index')"
                class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('admin.settings.*') ? 'bg-slate-800 text-white' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                ⚙️ Configuración del Motor
            </Link>

          <!-- Enlace Panel de Roles y Permisos (Protegido por Permiso o Rol) -->
            <template
                v-if="auth.user?.permissions?.includes('gestionar roles y permisos') || auth.user?.roles?.includes('Super Administrador')">
                <Link :href="route('admin.roles.index')"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.roles.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                    🛡️ Roles y Permisos
                </Link>
            </template>
            <!-- Módulos Transversales Dinámicos (Se muestran según el interruptor del motor) -->
            <div class="pt-4 pb-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Módulos del Sistema
            </div>

            <!-- Módulo PQRS (Sugerencias y Errores) -->
            <template v-if="settings.modules_status?.pqr">
                <a href="#"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg hover:bg-slate-800/50 text-slate-400 hover:text-white transition-colors">
                    💬 Soporte y PQRS
                </a>
            </template>

            <!-- Módulo Legal -->
            <template v-if="settings.modules_status?.legal">
                <a href="#"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg hover:bg-slate-800/50 text-slate-400 hover:text-white transition-colors">
                    ⚖️ Documentación Legal
                </a>
            </template>

        </nav>

        <!-- Pie del Sidebar con info de usuario -->
        <div class="p-4 border-t border-slate-800 text-xs text-slate-500 flex items-center justify-between">
            <span class="truncate">{{ auth.user?.name || 'Invitado' }}</span>
            <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 font-mono">v1.0</span>
        </div>
    </aside>
</template>