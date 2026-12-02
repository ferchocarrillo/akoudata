<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    globalStats: {
        type: Object,
        default: null,
    },
    campaigns: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});
const userRoles = computed(() => {
    const roles = user.value.roles || [];
    return roles.map(r => (typeof r === 'object' && r !== null ? r.name : r));
});

const isSuperAdmin = computed(() => userRoles.value.includes('Super Administrador'));
</script>

<template>

    <Head title="Inicio - AkouData" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 tracking-tight">
                        {{ isSuperAdmin ? 'Centro de Control Global' : 'Bienvenido a AkouData' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Hola, <strong class="text-slate-700">{{ user.name }}</strong> · Plataforma de Inteligencia de
                        Opinión y Auditoría en Terreno
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <Link :href="route('admin.surveys.index')"
                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold rounded-xl bg-gradient-to-r from-rose-600 via-amber-500 to-amber-600 text-white hover:opacity-95 shadow-sm transition">
                        <span>🚀</span>
                        <span>{{ isSuperAdmin ? 'Gestionar Campañas' : 'Explorar Mis Encuestas' }}</span>
                    </Link>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto space-y-8 pb-8">

            <!-- ================================================================= -->
            <!-- VISTA 1: SUPER ADMINISTRADOR (MÉTRICAS GLOBALES DE PLATAFORMA)    -->
            <!-- ================================================================= -->
            <template v-if="isSuperAdmin && globalStats">
                <div
                    class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 p-7 text-white shadow-lg border border-slate-800">
                    <img src="/images/akoudata-icon.png" alt="" aria-hidden="true"
                        class="pointer-events-none select-none absolute -right-8 -bottom-10 w-64 h-64 object-contain opacity-15" />
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <img src="/images/akoudata-icon.png" alt="AkouData" class="h-14 w-14 object-contain" />
                            <div>
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-400">
                                    Vista Global · Super Administrador
                                </span>
                                <h1 class="text-2xl font-extrabold tracking-tight">
                                    Akou<span
                                        class="bg-gradient-to-r from-rose-500 via-amber-500 to-yellow-400 bg-clip-text text-transparent">DATA</span>
                                    Operations
                                </h1>
                                <p class="text-xs text-slate-300 mt-0.5">
                                    Consolidado en tiempo real de todas las campañas, tropas desplegadas y auditoría
                                    antifraude.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KPIs Globales -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Campañas
                            Totales</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-3xl font-black text-slate-900">{{ globalStats.total_surveys }}</span>
                            <span class="text-xs font-bold text-emerald-600">({{ globalStats.active_surveys }}
                                activas)</span>
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Encuestas
                            Capturadas</span>
                        <div class="mt-2 text-3xl font-black text-slate-900">
                            {{ Number(globalStats.total_responses).toLocaleString() }}
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Integridad
                            Antifraude</span>
                        <div class="mt-2 text-3xl font-black text-emerald-600">{{ globalStats.valid_rate }}%</div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tropas /
                            Encuestadores</span>
                        <div class="mt-2 text-3xl font-black text-slate-900">
                            {{ globalStats.total_troops }} <span class="text-sm font-semibold text-slate-500">/ {{
                                globalStats.total_surveyors }}</span>
                        </div>
                    </div>
                </div>

                <!-- Campañas Recientes (Super Admin) -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Campañas Recientes en el Sistema</h3>
                        <Link :href="route('admin.surveys.index')"
                            class="text-xs font-bold text-indigo-600 hover:underline">
                            Ver todas →
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <div v-for="camp in campaigns" :key="camp.id"
                            class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50">
                            <div>
                                <div class="font-bold text-sm text-slate-900">{{ camp.title }}</div>
                                <p class="text-xs text-slate-500">
                                    {{ camp.responses_count ?? 0 }} / {{ camp.target_responses ?? 0 }} respuestas
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <Link :href="route('admin.surveys.analytics', camp.id)"
                                    class="px-3 py-1.5 text-xs font-bold rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100">
                                    📊 Resultados
                                </Link>
                                <Link :href="route('admin.surveys.audit.dashboard', camp.id)"
                                    class="px-3 py-1.5 text-xs font-bold rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100">
                                    🛡️ Auditoría
                                </Link>
                                <Link :href="route('admin.surveys.show', camp.id)"
                                    class="px-3 py-1.5 text-xs font-bold rounded-lg bg-slate-900 text-white hover:bg-slate-800">
                                    Centro de Mando
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- ================================================================= -->
            <!-- VISTA 2: LANDING PAGE COMERCIAL (ADMINISTRADORES Y CLIENTES)      -->
            <!-- ================================================================= -->
            <template v-else>

                <!-- 1. HERO COMERCIAL DE ALTO IMPACTO -->
                <div
                    class="relative overflow-hidden rounded-3xl bg-slate-950 p-8 sm:p-12 text-white shadow-2xl border border-slate-800">
                    <!-- Efectos de luz estilo mapa de calor -->
                    <div
                        class="pointer-events-none absolute -top-32 -left-24 w-96 h-96 rounded-full bg-purple-600/25 blur-3xl">
                    </div>
                    <div
                        class="pointer-events-none absolute -bottom-32 right-0 w-[28rem] h-[28rem] rounded-full bg-gradient-to-tr from-rose-600/30 via-amber-500/25 to-yellow-400/20 blur-3xl">
                    </div>

                    <!-- Marca de agua gigante del isotipo -->
                    <img src="/images/akoudata-icon.png" alt="" aria-hidden="true"
                        class="pointer-events-none select-none absolute right-4 bottom-2 w-80 h-80 object-contain opacity-15" />

                    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-8 space-y-5">
                            <div
                                class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-white/10 text-amber-300 border border-white/15 backdrop-blur">
                                <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                Tecnología de Escucha Activa · 100% Auditable
                            </div>

                            <h1 class="text-3xl sm:text-5xl font-black tracking-tight leading-[1.1]">
                                La verdad de tu territorio,
                                <span
                                    class="block bg-gradient-to-r from-rose-500 via-amber-400 to-yellow-300 bg-clip-text text-transparent">
                                    medida con precisión real.
                                </span>
                            </h1>

                            <p class="text-sm sm:text-base text-slate-300 max-w-2xl leading-relaxed">
                                <strong class="text-white">AkouData</strong> combina captura móvil offline-first,
                                geolocalización GPS en vivo y doble verificación documental con códigos QR para que
                                tomes decisiones sobre datos reales, transparentes y libres de manipulación.
                            </p>

                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <Link :href="route('admin.surveys.index')"
                                    class="inline-flex items-center gap-2 px-6 py-3 text-sm font-extrabold rounded-xl bg-gradient-to-r from-rose-600 via-amber-500 to-yellow-500 text-slate-950 hover:brightness-110 shadow-lg shadow-amber-500/20 transition">
                                    <span>📊</span>
                                    <span>Ver Mis Resultados y Mapas</span>
                                </Link>

                                <Link :href="route('pqr.index')"
                                    class="inline-flex items-center gap-2 px-5 py-3 text-sm font-bold rounded-xl bg-white/10 hover:bg-white/15 text-white border border-white/15 backdrop-blur transition">
                                    <span>💬</span>
                                    <span>Buzón de Atención y PQRS</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Tarjeta flotante de sello tecnológico -->
                        <div class="lg:col-span-4 flex justify-center lg:justify-end">
                            <div
                                class="w-full max-w-xs rounded-2xl bg-slate-900/90 border border-slate-700/80 p-6 backdrop-blur-md shadow-xl space-y-4">
                                <div class="flex items-center gap-3.5">
                                    <img src="/images/akoudata-icon.png" alt="AkouData"
                                        class="h-14 w-14 object-contain" />
                                    <div>
                                        <div class="text-xl font-black tracking-tight text-white">
                                            Akou<span
                                                class="bg-gradient-to-r from-rose-500 via-amber-400 to-yellow-300 bg-clip-text text-transparent">DATA</span>
                                        </div>
                                        <p class="text-[11px] text-slate-400">Oídos y ojos en territorio</p>
                                    </div>
                                </div>

                                <div class="space-y-2.5 pt-2 border-t border-slate-800 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400">Trazabilidad GPS</span>
                                        <span class="font-bold text-emerald-400">✓ Activa en cada toma</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400">Respaldo Físico QR</span>
                                        <span class="font-bold text-amber-400">✓ Acta Inicial + Firmada</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-400">Ficha Técnica PDF</span>
                                        <span class="font-bold text-sky-400">✓ Exportación Inmediata</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. TUS CAMPAÑAS DISPONIBLES (ACCESO DIRECTO PARA EL CLIENTE) -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <div
                        class="px-6 sm:px-8 py-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-600">Acceso
                                Directo</span>
                            <h2 class="text-lg font-extrabold text-slate-900">Tus Estudios y Tableros en Vivo</h2>
                        </div>
                        <Link :href="route('admin.surveys.index')"
                            class="text-xs font-bold text-indigo-600 hover:underline">
                            Ir al directorio completo →
                        </Link>
                    </div>

                    <div v-if="campaigns.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4 p-6">
                        <div v-for="camp in campaigns" :key="camp.id"
                            class="rounded-2xl border border-slate-200 p-5 hover:border-amber-400/80 hover:shadow-md transition bg-slate-50/50 flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 text-[10px] font-extrabold uppercase rounded-full"
                                        :class="camp.status === 'published' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'">
                                        {{ camp.status === 'published' ? '● En Recolección' : camp.status }}
                                    </span>
                                    <span class="text-xs font-mono font-bold text-slate-500">
                                        {{ camp.responses_count ?? 0 }} / {{ camp.target_responses ?? 0 }} tomas
                                    </span>
                                </div>
                                <h3 class="text-base font-extrabold text-slate-900 mt-2">{{ camp.title }}</h3>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                                    {{ camp.description || 'Estudio estadístico con georreferenciación y control documental.' }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-200/70">
                                <Link :href="route('admin.surveys.analytics', camp.id)"
                                    class="flex-1 text-center px-3 py-2 text-xs font-bold rounded-xl bg-slate-900 text-white hover:bg-slate-800 transition">
                                    📊 Ver Resultados
                                </Link>
                                <Link :href="route('admin.surveys.audit.dashboard', camp.id)"
                                    class="flex-1 text-center px-3 py-2 text-xs font-bold rounded-xl bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition">
                                    🔥 Mapa de Calor
                                </Link>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-10 text-center space-y-2">
                        <p class="text-sm font-bold text-slate-700">Aún no hay estudios publicados en tu cuenta</p>
                        <p class="text-xs text-slate-400">Tan pronto inicie el trabajo de campo de tu campaña, podrás
                            visualizar aquí las gráficas y mapas en tiempo real.</p>
                    </div>
                </div>

                <!-- 3. ¿POR QUÉ AKOUDATA? (PROPUESTA DE VALOR COMERCIAL) -->
                <div class="space-y-4">
                    <div class="text-center max-w-2xl mx-auto">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-600">Transparencia
                            Metodológica</span>
                        <h2 class="text-2xl font-black text-slate-900 mt-1">Tecnología diseñada para eliminar la duda
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">
                            Cada cifra que ves en pantalla está respaldada por protocolos técnicos verificables en
                            terreno.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div
                            class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition space-y-3">
                            <div
                                class="h-12 w-12 rounded-2xl bg-gradient-to-br from-rose-500 to-amber-500 text-white flex items-center justify-center text-xl shadow-sm">
                                📍
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900">Mapas de Calor Reales</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Visualiza exactamente en qué barrios, veredas o municipios se realizó cada entrevista.
                                Sin encuestas de escritorio ni rellenos artificiales.
                            </p>
                        </div>

                        <div
                            class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition space-y-3">
                            <div
                                class="h-12 w-12 rounded-2xl bg-gradient-to-br from-amber-500 to-yellow-400 text-slate-950 flex items-center justify-center text-xl shadow-sm">
                                🛡️
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900">Auditoría Visual con QR</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Cada cuadrilla registra fotográficamente su planilla física antes y después de la
                                jornada, cruzando las firmas ciudadanas contra los datos digitales.
                            </p>
                        </div>

                        <div
                            class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition space-y-3">
                            <div
                                class="h-12 w-12 rounded-2xl bg-gradient-to-br from-purple-600 to-rose-500 text-white flex items-center justify-center text-xl shadow-sm">
                                📑
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900">Reportes y Ficha Técnica</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Descarga tus bases de datos en Excel o CSV y genera al instante la Ficha Técnica oficial
                                en PDF con muestra efectiva, tiempos y cobertura.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 4. EXPERIENCIA DEL CLIENTE: PQRS Y SOPORTE TÉCNICO -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div
                        class="rounded-3xl bg-gradient-to-br from-indigo-950 to-slate-900 p-7 text-white flex flex-col justify-between gap-5 shadow-md">
                        <div class="space-y-2">
                            <span
                                class="inline-block px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                Voz del Cliente
                            </span>
                            <h3 class="text-xl font-extrabold">Quejas, Sugerencias y Felicitaciones</h3>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Tu opinión mejora nuestro despliegue. Radica cualquier observación sobre el servicio,
                                sugerencia para futuros estudios o reconocimiento a nuestros equipos en campo.
                            </p>
                        </div>

                        <div>
                            <Link :href="route('pqr.index')"
                                class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-extrabold rounded-xl bg-white text-slate-900 hover:bg-slate-100 transition">
                                <span>💬</span>
                                <span>Ir al Canal de PQRS</span>
                            </Link>
                        </div>
                    </div>

                    <div
                        class="rounded-3xl bg-white border border-slate-200 p-7 flex flex-col justify-between gap-5 shadow-sm">
                        <div class="space-y-2">
                            <span
                                class="inline-block px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider rounded-full bg-rose-50 text-rose-600 border border-rose-200">
                                Ingeniería y Soporte
                            </span>
                            <h3 class="text-xl font-extrabold text-slate-900">¿Encontraste algún error o novedad?</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Si notas alguna anomalía en una gráfica, descarga o visualización de datos, repórtalo
                                directamente a nuestro equipo técnico para solucionarlo de inmediato.
                            </p>
                        </div>

                        <div>
                            <Link :href="route('pqr.index', { type: 'error' })"
                                class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-extrabold rounded-xl bg-rose-600 text-white hover:bg-rose-700 transition">
                                <span>🛠️</span>
                                <span>Reportar un Error Técnico</span>
                            </Link>
                        </div>
                    </div>
                </div>

            </template>

        </div>
    </AuthenticatedLayout>
</template>