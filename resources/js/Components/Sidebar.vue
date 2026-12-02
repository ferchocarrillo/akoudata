<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const settings = computed(() => page.props.settings || {});
const auth = computed(() => page.props.auth || {});

// Normaliza roles vengan como array de strings o array de objetos { name: '...' }
const userRoles = computed(() => {
    const roles = auth.value.user?.roles || [];
    return roles.map(r => (typeof r === 'object' && r !== null ? r.name : r));
});

// Normaliza permisos vengan como array de strings o array de objetos { name: '...' }
const userPermissions = computed(() => {
    const perms = auth.value.user?.permissions || [];
    return perms.map(p => (typeof p === 'object' && p !== null ? p.name : p));
});

// Helper insensible a mayúsculas/minúsculas para validar roles
const hasRole = (roleName) => {
    const target = roleName.toLowerCase();
    return userRoles.value.some(r => String(r).toLowerCase() === target);
};

const isSuperAdmin = computed(() => hasRole('Super Administrador'));
const isCoordinator = computed(() => hasRole('Coordinador'));
const isCampaignManager = computed(() =>
    hasRole('Gerente de Campaña') || hasRole('GERENTE DE CAMPAÑA')
);

// Valida si tiene el permiso o si es Super Administrador con acceso total
const can = (permission) => {
    if (isSuperAdmin.value) return true;
    return userPermissions.value.includes(permission);
};

// Valida si puede acceder a cualquier módulo de Operación de Campo (Encuestas / Planillas / Reportes)
const canAccessSurveys = computed(() => {
    return (
        isSuperAdmin.value ||
        isCoordinator.value ||
        isCampaignManager.value ||
        can('gestionar encuestas') ||
        can('ver encuestas asignadas') ||
        can('editar encuestas') ||
        can('crear encuestas') ||
        can('generar planillas de firmas') ||
        can('ver control de gestion') ||
        can('ver mapa de calor')
    );
});

// Valida si puede ver la sección de Tropas de Campo
const canAccessTroops = computed(() => {
    return (
        isSuperAdmin.value ||
        isCoordinator.value ||
        isCampaignManager.value ||
        can('gestionar tropas') ||
        can('asignar planillas a encuestadores') ||
        can('ver control de gestion')
    );
});

// Muestra el encabezado "Administración" solo si tiene al menos uno de sus enlaces visibles
const showAdminSection = computed(() => {
    return (
        can('gestionar configuracion del motor') ||
        can('gestionar roles y permisos') ||
        can('gestionar usuarios')
    );
});
</script>

<template>
    <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col min-h-screen border-r border-slate-800">
        <!-- Encabezado con Identidad de Marca -->
        <div class="p-6 border-b border-slate-800 flex items-center gap-3">
            <div class="h-8 w-8 rounded-lg flex items-center justify-center font-bold text-white shadow-sm"
                :style="{ backgroundColor: settings.colors?.primary || '#D99A24' }">
                ⚡
            </div>
            <span class="font-bold text-lg text-white truncate">{{ settings.site_name || 'SaaS Core' }}</span>
        </div>

        <!-- Enlaces de Navegación -->
        <nav class="flex-1 p-4 space-y-1 text-sm font-medium overflow-y-auto">
            <!-- Dashboard General -->
            <Link :href="route('dashboard')" class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('dashboard') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                📊 Dashboard
            </Link>

            <!-- SECCIÓN ADMINISTRACIÓN -->
            <div v-if="showAdminSection"
                class="pt-4 pb-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Administración
            </div>

            <!-- Configuración del Motor -->
            <Link v-if="can('gestionar configuracion del motor')" :href="route('admin.settings.index')"
                class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('admin.settings.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                ⚙️ Configuración del Motor
            </Link>

            <!-- Roles y Permisos -->
            <Link v-if="can('gestionar roles y permisos')" :href="route('admin.roles.index')"
                class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('admin.roles.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                🛡️ Roles y Permisos
            </Link>

            <!-- Gestión de Usuarios -->
            <Link v-if="can('gestionar usuarios')" :href="route('admin.users.index')"
                class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('admin.users.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                👥 Gestión de Usuarios
            </Link>

            <!-- SECCIÓN OPERACIÓN DE CAMPO -->
            <div v-if="canAccessSurveys || canAccessTroops"
                class="pt-4 pb-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Operación de Campo
            </div>

            <!-- Gestión de Encuestas -->
            <Link v-if="canAccessSurveys" :href="route('admin.surveys.index')"
                class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('admin.surveys.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                📋 Gestión de Encuestas
            </Link>

            <!-- Gestión de Tropas y Cuadrillas -->
            <Link v-if="canAccessTroops" :href="route('admin.troops.index')"
                class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                :class="route().current('admin.troops.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                🚩 Tropas de Campo
            </Link>

            <!-- SECCIÓN MÓDULOS ACTIVOS -->
            <div class="pt-4 pb-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                Módulos del Sistema
            </div>

            <!-- PQRS -->
            <template v-if="settings.modules_status?.pqr ?? true">
                <Link :href="route('pqr.index')"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                    :class="route().current('pqr.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                    💬 Soporte y PQRS
                </Link>
            </template>

            <!-- Documentos Legales -->
            <template v-if="(settings.modules_status?.legal ?? true) && can('gestionar documentos legales')">
                <Link :href="route('admin.legal.index')"
                    class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.legal.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/50 text-slate-400 hover:text-white'">
                    ⚖️ Documentos Legales
                </Link>
            </template>
        </nav>

        <!-- Pie de navegación con sesión activa -->
        <div class="p-4 border-t border-slate-800 flex flex-col gap-2">
            <div class="flex items-center justify-between text-xs text-slate-400">
                <div class="truncate">
                    <p class="font-bold text-white truncate">{{ auth.user?.name || 'Invitado' }}</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ auth.user?.email || '' }}</p>
                </div>
                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 font-mono text-[10px]">v1.0</span>
            </div>

            <div class="flex gap-2 pt-1">
                <Link :href="route('profile.edit')"
                    class="flex-1 text-center py-1.5 text-xs font-semibold rounded bg-slate-800 hover:bg-slate-700 text-slate-300 transition">
                    Perfil
                </Link>
                <Link :href="route('logout')" method="post" as="button"
                    class="flex-1 text-center py-1.5 text-xs font-semibold rounded bg-red-950/60 hover:bg-red-900 text-red-300 transition">
                    Salir
                </Link>
            </div>
        </div>
    </aside>
</template>