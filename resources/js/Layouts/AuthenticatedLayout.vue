<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const settings = computed(() => page.props.settings || {});
const auth = computed(() => page.props.auth || {});
const user = computed(() => page.props.auth?.user || {});

const userRoles = computed(() => {
    const roles = auth.value.user?.roles || [];
    return roles.map(r => (typeof r === 'object' && r !== null ? r.name : r));
});

const userPermissions = computed(() => {
    const perms = auth.value.user?.permissions || [];
    return perms.map(p => (typeof p === 'object' && p !== null ? p.name : p));
});

const isSuperAdmin = computed(() => userRoles.value.includes('Super Administrador'));
const isCoordinator = computed(() => userRoles.value.includes('Coordinador'));

const can = (permission) => {
    if (isSuperAdmin.value) return true;
    return userPermissions.value.includes(permission);
};

// Estado responsivo del sidebar (móvil/tablet)
const mobileMenuOpen = ref(false);
</script>

<template>
    <div class="min-h-screen bg-slate-100 flex text-slate-800 relative">

        <!-- BACKDROP OSCURO EN MÓVIL CUANDO EL MENÚ ESTÁ ABIERTO -->
        <div v-if="mobileMenuOpen" @click="mobileMenuOpen = false"
            class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-xs lg:hidden transition-opacity"></div>

        <!-- SIDEBAR RESPONSIVO (DESLIZANTE EN MÓVIL, FIJO EN ESCRITORIO) -->
        <aside :class="[
            'fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-300 flex flex-col shrink-0 border-r border-slate-800 transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 lg:min-h-screen',
            mobileMenuOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full'
        ]">
            <!-- Logo y Título AkouDATA -->
            <div class="p-5 border-b border-slate-800 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <img :src="settings.logo_url || '/images/akoudata-icon.png'" alt="AkouData"
                        class="h-10 w-10 object-contain shrink-0 drop-shadow" />
                    <div class="min-w-0">
                        <div class="font-extrabold text-base tracking-tight text-white truncate leading-none">
                            Akou<span
                                class="bg-gradient-to-r from-rose-500 via-amber-500 to-yellow-400 bg-clip-text text-transparent">DATA</span>
                        </div>
                        <p class="text-[10px] text-slate-400 truncate mt-1">
                            Escucha activa en territorio
                        </p>
                    </div>
                </div>

                <!-- Botón cerrar menú en móvil -->
                <button type="button" @click="mobileMenuOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
                    aria-label="Cerrar menú">
                    ✕
                </button>
            </div>

            <!-- Menú de Navegación -->
            <nav class="flex-1 p-3 space-y-1 text-sm font-medium overflow-y-auto">

                <Link :href="route('dashboard')" @click="mobileMenuOpen = false"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors"
                    :class="route().current('dashboard') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60 text-slate-400 hover:text-white'">
                    📊 Dashboard
                </Link>

                <!-- Operación de Campo -->
                <div v-if="isSuperAdmin || isCoordinator || can('gestionar encuestas')"
                    class="pt-4 pb-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">
                    Operación de Campo
                </div>

                <Link v-if="can('gestionar encuestas') || isCoordinator" :href="route('admin.surveys.index')"
                    @click="mobileMenuOpen = false"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.surveys.*') ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-slate-800/60 text-slate-400 hover:text-white'">
                    📋 Gestión de Encuestas
                </Link>

                <!-- Administración General -->
                <div v-if="isSuperAdmin || can('gestionar configuracion del motor') || can('gestionar roles y permisos') || can('gestionar usuarios')"
                    class="pt-4 pb-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">
                    Administración
                </div>

                <Link v-if="can('gestionar configuracion del motor')" :href="route('admin.settings.index')"
                    @click="mobileMenuOpen = false"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.settings.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60 text-slate-400 hover:text-white'">
                    ⚙️ Configuración del Motor
                </Link>

                <Link v-if="can('gestionar roles y permisos')" :href="route('admin.roles.index')"
                    @click="mobileMenuOpen = false"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.roles.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60 text-slate-400 hover:text-white'">
                    🛡️ Roles y Permisos
                </Link>

                <Link v-if="can('gestionar usuarios') || can('gestionar roles y permisos')"
                    :href="route('admin.users.index')" @click="mobileMenuOpen = false"
                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors"
                    :class="route().current('admin.users.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60 text-slate-400 hover:text-white'">
                    👥 Gestión de Usuarios
                </Link>

                <!-- Módulos Activos -->
                <div class="pt-4 pb-1.5 text-[11px] font-bold text-slate-400 uppercase tracking-wider px-3">
                    Módulos Activos
                </div>

                <template v-if="settings.modules_status?.pqr ?? true">
                    <Link :href="route('pqr.index')" @click="mobileMenuOpen = false"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors"
                        :class="route().current('pqr.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60 text-slate-400 hover:text-white'">
                        💬 Soporte y PQRS
                    </Link>
                </template>

                <template v-if="(settings.modules_status?.legal ?? true) && can('gestionar documentos legales')">
                    <Link :href="route('admin.legal.index')" @click="mobileMenuOpen = false"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition-colors"
                        :class="route().current('admin.legal.*') ? 'bg-slate-800 text-white font-semibold' : 'hover:bg-slate-800/60 text-slate-400 hover:text-white'">
                        ⚖️ Documentos Legales
                    </Link>
                </template>
            </nav>

            <!-- Pie de Usuario -->
            <div class="p-4 border-t border-slate-800 bg-slate-950/60">
                <div class="mb-2 px-1">
                    <p class="text-xs font-semibold text-white truncate">{{ user.name }}</p>
                    <p class="text-[11px] text-slate-400 truncate">{{ user.email }}</p>
                </div>
                <div class="flex gap-2">
                    <Link :href="route('profile.edit')" @click="mobileMenuOpen = false"
                        class="flex-1 text-center text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 py-1.5 rounded transition">
                        Perfil
                    </Link>
                    <Link :href="route('logout')" method="post" as="button"
                        class="flex-1 text-center text-xs bg-red-950/80 hover:bg-red-900 text-red-200 py-1.5 rounded transition">
                        Salir
                    </Link>
                </div>
            </div>
        </aside>

        <!-- ÁREA PRINCIPAL -->
        <div class="flex-1 flex flex-col min-w-0 bg-slate-100">
            <!-- Barra superior -->
            <header
                class="bg-white shadow-sm border-b border-slate-200 px-4 sm:px-6 py-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <!-- Botón hamburguesa visible solo en pantallas < lg -->
                    <button type="button" @click="mobileMenuOpen = true"
                        class="lg:hidden inline-flex items-center justify-center p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 transition shrink-0"
                        aria-label="Abrir menú de navegación">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0 flex-1">
                        <slot name="header" />
                    </div>
                </div>

                <span
                    class="hidden sm:inline-block shrink-0 bg-amber-50 text-amber-800 px-3 py-1 rounded-full text-xs font-bold border border-amber-200/80">
                    AkouData v1.0
                </span>
            </header>

            <!-- Contenido -->
            <main class="flex-1 p-4 sm:p-6 overflow-y-auto">
                <slot />
            </main>
        </div>

    </div>
</template>