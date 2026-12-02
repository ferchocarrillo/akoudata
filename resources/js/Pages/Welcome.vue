<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});

const assets = {
    marca: '/images/marca.png',
    icon: '/images/akoudata-icon.png',
    landing1: '/images/landing1.jpg',
    landing2: '/images/landing2.jpg',
    landing3: '/images/landing3.jpg',
    akoudata: '/images/akoudata-icon.png',
};

const showMarcaFallback = ref(false);
const showIconFallback = ref(false);
const showOrsoFallback = ref(false);

const activeTab = ref('calor');
const scrollY = ref(0);

const handleScroll = () => {
    scrollY.value = window.scrollY;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});

const campaignStats = [
    { label: 'Muestras Totales', value: '6,420', delta: 'Calle + Virtual', color: 'text-orange-700 bg-orange-100 border-orange-200' },
    { label: 'Tropa GPS', value: '168', delta: '99.4% ruta', color: 'text-violet-700 bg-violet-100 border-violet-200' },
    { label: 'Canales Activos', value: '100%', delta: 'QR + Web Link', color: 'text-amber-700 bg-amber-100 border-amber-200' },
    { label: 'Municipios', value: '42', delta: 'En vivo', color: 'text-rose-700 bg-rose-100 border-rose-200' },
];

const pollResults = [
    { option: 'Prioridad Vial y Transporte', pct: 44, votes: '2,825', bar: 'from-violet-700 via-rose-600 to-orange-500' },
    { option: 'Seguridad y Espacio Público', pct: 31, votes: '1,990', bar: 'from-orange-600 to-amber-500' },
    { option: 'Salud y Atención Primaria', pct: 16, votes: '1,027', bar: 'from-indigo-700 to-violet-600' },
    { option: 'Reactivación Comercial Local', pct: 9, votes: '578', bar: 'from-amber-500 to-yellow-500' },
];

const heatZones = [
    { zone: 'Comuna 1 - Centro Histórico', density: 'Alta Densidad', count: '1,840 muestras', x: '28%', y: '34%', pulse: 'bg-rose-600', ring: 'bg-rose-500/50', size: 'h-24 w-24' },
    { zone: 'Zona Norte - Corredor Comercial', density: 'Meta Cumplida', count: '1,520 muestras', x: '62%', y: '26%', pulse: 'bg-orange-500', ring: 'bg-orange-400/50', size: 'h-20 w-20' },
    { zone: 'Sector Occidental - Residencial', density: 'Calle + Digital', count: '1,310 muestras', x: '42%', y: '64%', pulse: 'bg-violet-600', ring: 'bg-violet-500/50', size: 'h-28 w-28' },
    { zone: 'Corregimiento Sur - Rural Offline', density: 'Sincronizado', count: '890 muestras', x: '74%', y: '68%', pulse: 'bg-amber-500', ring: 'bg-amber-400/50', size: 'h-16 w-16' },
];

const captureChannels = [
    {
        name: 'Operación en Calle (App Offline)',
        role: 'Tropa en terreno • GPS + Actas QR',
        progress: 94,
        count: '3,842 encuestas',
        status: '168 encuestadores activos',
        avatar: 'CA',
        badge: 'bg-gradient-to-br from-orange-600 to-rose-600',
    },
    {
        name: 'Encuestas Virtuales (Web & Enlaces)',
        role: 'Difusión masiva • WhatsApp, Redes y QR',
        progress: 88,
        count: '2,578 respuestas',
        status: 'Control anti-duplicados activo',
        avatar: 'VI',
        badge: 'bg-gradient-to-br from-violet-700 to-indigo-700',
    },
    {
        name: 'Consolidación Híbrida Unificada',
        role: 'Cruce automático calle + panel digital',
        progress: 100,
        count: '6,420 válidas',
        status: 'Tablero unificado en vivo',
        avatar: 'HU',
        badge: 'bg-gradient-to-br from-amber-500 to-orange-600',
    },
];

const environments = [
    { title: 'Operativos en Calle', desc: 'Despliegue de encuestadores con captura 100% offline, GPS y planillas con código QR.' },
    { title: 'Encuestas Virtuales', desc: 'Enlaces dinámicos para WhatsApp, redes sociales, correo y códigos QR de acceso directo.' },
    { title: 'Sector Rural y Urbano', desc: 'Cobertura sin puntos ciegos desde centros comerciales y hogares hasta veredas sin señal.' },
    { title: 'Analítica Unificada', desc: 'Consolida datos presenciales y digitales en un mismo mapa de calor y tablero estadístico.' },
];
</script>

<template>

    <Head title="AkouData — Inteligencia Territorial y Encuestas Presenciales y Virtuales" />

    <div class="min-h-screen bg-slate-950 text-slate-900 selection:bg-orange-500 selection:text-white">
        <!-- Navbar Oscura para resaltar el texto blanco de "Akou" y el degradado de "DATA" -->
        <header class="sticky top-0 z-50 border-b border-white/10 bg-slate-950/95 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-3.5">
                <Link href="/" class="group flex items-center gap-3">
                    <img v-if="!showMarcaFallback" :src="assets.marca" alt="AkouData"
                        class="h-16 w-auto object-contain drop-shadow-[0_0_2px_rgba(255,255,255,0.65)] transition-transform duration-300 group-hover:scale-105 sm:h-20"
                        @error="showMarcaFallback = true" />
                    <div v-else class="flex items-center gap-2.5">
                        <img v-if="!showIconFallback" :src="assets.icon" alt="AkouData Icono"
                            class="h-12 w-12 object-contain" @error="showIconFallback = true" />
                        <span class="text-2xl font-black tracking-tight text-white">
                            Akou<span
                                class="bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400 bg-clip-text text-transparent">DATA</span>
                        </span>
                    </div>
                </Link>

                <!-- Menú -->
                <nav class="hidden items-center gap-8 text-sm font-bold text-slate-200 lg:flex">
                    <a href="#tablero-vivo" class="transition hover:text-orange-400">Tablero en Vivo</a>
                    <a href="#cobertura-nacional" class="transition hover:text-orange-400">Mapa Nacional</a>
                    <a href="#canales-captura" class="transition hover:text-orange-400">Calle y Virtual</a>
                    <a href="#operacion-multientorno" class="transition hover:text-orange-400">Despliegue</a>
                </nav>

                <!-- Auth -->
                <div v-if="canLogin" class="flex items-center gap-3">
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-violet-700 via-rose-600 to-orange-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-orange-600/25 transition hover:brightness-110">
                        <span>Entrar al Tablero</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </Link>

                    <template v-else>
                        <Link :href="route('login')"
                            class="rounded-xl border border-white/15 bg-white/5 px-4 py-2.5 text-sm font-bold text-white transition hover:border-orange-400/50 hover:bg-white/10 hover:text-orange-300">
                            Iniciar Sesión
                        </Link>

                        <Link v-if="canRegister" :href="route('register')"
                            class="rounded-xl bg-gradient-to-r from-rose-600 via-orange-500 to-amber-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-orange-600/25 transition hover:brightness-110">
                            Crear Campaña
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main>
            <!-- SECCIÓN 1: HERO CON PARALLAX DE LANDING1.JPG -->
            <section class="relative isolate overflow-hidden pt-14 pb-24 lg:pt-20">
                <div class="pointer-events-none absolute inset-0 -z-20 bg-cover bg-center will-change-transform" :style="{
                    backgroundImage: `url('${assets.landing1}')`,
                    transform: `translate3d(0, ${scrollY * 0.32}px, 0) scale(1.18)`,
                }"></div>
                <div class="pointer-events-none absolute inset-0 -z-10 bg-slate-950/40"></div>

                <div class="mx-auto max-w-7xl px-6">
                    <div class="grid items-stretch gap-8 lg:grid-cols-12">
                        <!-- Card Izquierda Blanco -->
                        <div class="lg:col-span-6">
                            <div
                                class="flex h-full flex-col justify-between rounded-3xl border border-white bg-white/95 p-7 shadow-2xl backdrop-blur-md sm:p-8">
                                <div>
                                    <div
                                        class="inline-flex items-center gap-2.5 rounded-full border border-orange-200 bg-orange-50 px-4 py-1.5 text-xs font-extrabold text-orange-700">
                                        <img v-if="!showIconFallback" :src="assets.icon" alt="AkouData"
                                            class="h-4 w-4 object-contain" @error="showIconFallback = true" />
                                        <span v-else class="h-2 w-2 rounded-full bg-orange-600"></span>
                                        <span>Calle Offline • Encuestas Virtuales • Mapas de Calor</span>
                                    </div>

                                    <h1
                                        class="mt-5 text-4xl font-black tracking-tight text-slate-900 sm:text-5xl lg:leading-[1.1]">
                                        Convierte cada respuesta en calle y digital en
                                        <span
                                            class="bg-gradient-to-r from-violet-700 via-rose-600 to-orange-500 bg-clip-text text-transparent">
                                            inteligencia territorial
                                        </span>
                                    </h1>

                                    <p class="mt-5 text-base leading-relaxed text-slate-700 sm:text-lg">
                                        Combina operativos presenciales con captura
                                        <strong class="font-extrabold text-slate-900">100% offline</strong> y
                                        <strong class="font-extrabold text-slate-900">encuestas virtuales</strong> en
                                        una sola plataforma auditada con GPS, código QR y analítica en tiempo real.
                                    </p>

                                    <div class="mt-8 flex flex-wrap items-center gap-4">
                                        <Link v-if="canLogin"
                                            :href="$page.props.auth.user ? route('dashboard') : route('login')"
                                            class="inline-flex items-center gap-2.5 rounded-2xl bg-gradient-to-r from-violet-700 via-rose-600 to-orange-500 px-7 py-4 text-base font-extrabold text-white shadow-xl shadow-orange-600/25 transition hover:-translate-y-0.5 hover:brightness-110">
                                            <span>{{ $page.props.auth.user ? 'Abrir Centro de Analítica' : 'Ingresar a la Plataforma' }}</span>
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                            </svg>
                                        </Link>

                                        <a href="#cobertura-nacional"
                                            class="inline-flex items-center gap-2 rounded-2xl border border-slate-300 bg-white px-6 py-4 text-base font-bold text-slate-800 shadow-sm transition hover:border-violet-500 hover:bg-violet-50 hover:text-violet-700">
                                            <span>Ver Mapa Nacional</span>
                                        </a>
                                    </div>
                                </div>

                                <div class="mt-8 grid grid-cols-3 gap-3 border-t border-slate-200 pt-6">
                                    <div class="rounded-2xl border border-violet-200/80 bg-violet-50/70 p-3">
                                        <p class="text-xl font-black text-violet-800">Híbrido</p>
                                        <p class="text-xs font-semibold text-slate-600">Calle + Virtual</p>
                                    </div>
                                    <div class="rounded-2xl border border-orange-200/80 bg-orange-50/70 p-3">
                                        <p class="text-xl font-black text-orange-700">0% Pérdida</p>
                                        <p class="text-xs font-semibold text-slate-600">Sync Offline</p>
                                    </div>
                                    <div class="rounded-2xl border border-amber-200/80 bg-amber-50/70 p-3">
                                        <p class="text-xl font-black text-amber-700">QR + Web</p>
                                        <p class="text-xs font-semibold text-slate-600">Auditoría Total</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Derecha: Monitor Interactivo Blanco -->
                        <div id="tablero-vivo" class="lg:col-span-6">
                            <div
                                class="flex h-full flex-col justify-between rounded-3xl border border-white bg-white/95 p-6 shadow-2xl backdrop-blur-md sm:p-8">
                                <div>
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-4">
                                        <div class="flex items-center gap-2.5">
                                            <img v-if="!showIconFallback" :src="assets.icon" alt="AkouData"
                                                class="h-5 w-5 object-contain" />
                                            <span v-else class="flex h-3 w-3 rounded-full bg-orange-600"></span>
                                            <span class="text-sm font-extrabold text-slate-900">
                                                Monitor Territorial en Vivo
                                            </span>
                                        </div>

                                        <div class="flex rounded-xl bg-slate-100 p-1 text-xs font-bold">
                                            <button type="button" @click="activeTab = 'calor'"
                                                :class="activeTab === 'calor' ? 'bg-gradient-to-r from-rose-600 to-orange-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                                class="rounded-lg px-3 py-1.5 transition">
                                                Mapa de Calor
                                            </button>
                                            <button type="button" @click="activeTab = 'sondeo'"
                                                :class="activeTab === 'sondeo' ? 'bg-gradient-to-r from-violet-700 to-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                                class="rounded-lg px-3 py-1.5 transition">
                                                Resultados Sondeo
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Vista 1: Mapa de Calor -->
                                    <div v-if="activeTab === 'calor'" class="mt-4">
                                        <div
                                            class="relative h-72 overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-violet-50 via-orange-50/60 to-amber-50">
                                            <svg class="absolute inset-0 h-full w-full opacity-45"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <defs>
                                                    <pattern id="map-grid" width="32" height="32"
                                                        patternUnits="userSpaceOnUse">
                                                        <path d="M 32 0 L 0 0 0 32" fill="none" stroke="#94a3b8"
                                                            stroke-width="0.7" />
                                                    </pattern>
                                                </defs>
                                                <rect width="100%" height="100%" fill="url(#map-grid)" />
                                                <path d="M0,180 Q150,120 300,190 T600,140" fill="none" stroke="#7c3aed"
                                                    stroke-width="4" stroke-opacity="0.3" />
                                                <path d="M120,0 Q180,150 140,300" fill="none" stroke="#ea580c"
                                                    stroke-width="3" stroke-opacity="0.3" />
                                            </svg>

                                            <div v-for="(z, i) in heatZones" :key="i" :style="{ left: z.x, top: z.y }"
                                                class="group absolute -translate-x-1/2 -translate-y-1/2 cursor-pointer">
                                                <span :class="[z.size, z.ring]"
                                                    class="absolute -inset-4 animate-pulse rounded-full blur-md"></span>
                                                <span :class="z.pulse"
                                                    class="relative flex h-4 w-4 items-center justify-center rounded-full ring-4 ring-white shadow-md"></span>

                                                <div
                                                    class="pointer-events-none absolute bottom-6 left-1/2 z-10 w-44 -translate-x-1/2 rounded-xl border border-slate-200 bg-white/95 p-2.5 text-left shadow-lg backdrop-blur-md">
                                                    <p class="text-[11px] font-extrabold text-slate-900">{{ z.zone }}
                                                    </p>
                                                    <p class="text-[10px] font-bold text-orange-700">{{ z.count }} • {{
                                                        z.density }}</p>
                                                </div>
                                            </div>

                                            <div
                                                class="absolute bottom-3 left-3 right-3 flex items-center justify-between rounded-xl border border-slate-200 bg-white/95 px-3.5 py-2 text-[11px] font-bold text-slate-700 shadow-sm">
                                                <span>Cobertura Híbrida: 4 Sectores</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="flex items-center gap-1"><i
                                                            class="h-2.5 w-2.5 rounded-full bg-violet-600"></i>
                                                        Activo</span>
                                                    <span class="flex items-center gap-1"><i
                                                            class="h-2.5 w-2.5 rounded-full bg-amber-500"></i>
                                                        Medio</span>
                                                    <span class="flex items-center gap-1"><i
                                                            class="h-2.5 w-2.5 rounded-full bg-rose-600"></i>
                                                        Alto</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Vista 2: Resultados Sondeo -->
                                    <div v-else
                                        class="mt-4 flex h-72 flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                        <div class="flex items-center justify-between">
                                            <span
                                                class="text-xs font-extrabold uppercase tracking-wider text-slate-600">
                                                Pregunta #1 • Prioridad Ciudadana
                                            </span>
                                            <span
                                                class="rounded-full bg-violet-100 px-2.5 py-0.5 text-xs font-bold text-violet-700">
                                                n = 6,420 válidas
                                            </span>
                                        </div>

                                        <div class="space-y-3">
                                            <div v-for="(item, idx) in pollResults" :key="idx" class="space-y-1">
                                                <div class="flex justify-between text-xs font-bold">
                                                    <span class="text-slate-800">{{ item.option }}</span>
                                                    <span class="text-slate-900">
                                                        {{ item.pct }}%
                                                        <span class="font-normal text-slate-500">({{ item.votes
                                                            }})</span>
                                                    </span>
                                                </div>
                                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                                                    <div :style="{ width: item.pct + '%' }" :class="item.bar"
                                                        class="h-full rounded-full bg-gradient-to-r transition-all duration-500">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- KPIs Rápidos Uniformes -->
                                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    <div v-for="(stat, idx) in campaignStats" :key="idx"
                                        class="flex h-full flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50 p-3">
                                        <p class="text-[11px] font-bold text-slate-600">{{ stat.label }}</p>
                                        <p class="mt-1 text-lg font-black text-slate-900">{{ stat.value }}</p>
                                        <span :class="stat.color"
                                            class="mt-1.5 inline-block w-fit rounded-md border px-1.5 py-0.5 text-[10px] font-bold">
                                            {{ stat.delta }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SECCIÓN 2: VENTANA PARALLAX FIJA CON EL MAPA DE COLOMBIA (landing2.jpg) -->
            <section id="cobertura-nacional"
                class="relative isolate min-h-[78vh] overflow-hidden border-t border-white/15 bg-cover bg-fixed bg-center py-24"
                :style="{ backgroundImage: `url('${assets.landing2}')` }">
                <div class="pointer-events-none absolute inset-0 -z-10 bg-slate-950/30"></div>

                <div class="mx-auto max-w-7xl px-6">
                    <div class="grid items-stretch gap-8 lg:grid-cols-12">
                        <!-- Card Izquierda Blanco -->
                        <div class="lg:col-span-5">
                            <div
                                class="flex h-full flex-col justify-between rounded-3xl border border-white bg-white/95 p-7 shadow-2xl backdrop-blur-md">
                                <div>
                                    <div
                                        class="inline-flex items-center gap-2 rounded-full border border-violet-200 bg-violet-50 px-4 py-1.5 text-xs font-extrabold text-violet-700">
                                        <span class="h-2 w-2 animate-ping rounded-full bg-violet-600"></span>
                                        Conectividad Nacional • Presencial y Digital
                                    </div>

                                    <h2 class="mt-5 text-3xl font-black tracking-tight text-slate-900 sm:text-4xl">
                                        Cobertura demográfica real en toda Colombia
                                    </h2>

                                    <p class="mt-4 text-sm leading-relaxed text-slate-700 sm:text-base">
                                        Desde las principales capitales hasta zonas rurales y San Andrés y Providencia,
                                        integramos encuestas presenciales y digitales en una sola red viva de mapas de
                                        calor.
                                    </p>
                                </div>

                                <div class="mt-6 grid grid-cols-2 gap-3">
                                    <div
                                        class="flex flex-col justify-between rounded-2xl border border-violet-200/80 bg-violet-50/70 p-4">
                                        <p class="text-xl font-black text-violet-800">32 Dptos + Islas</p>
                                        <p class="mt-1 text-xs font-semibold text-slate-600">Red territorial unificada
                                        </p>
                                    </div>
                                    <div
                                        class="flex flex-col justify-between rounded-2xl border border-orange-200/80 bg-orange-50/70 p-4">
                                        <p class="text-xl font-black text-orange-700">Multicanal</p>
                                        <p class="mt-1 text-xs font-semibold text-slate-600">Tropa en campo + enlaces
                                            web</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Derecha Blanco -->
                        <div class="lg:col-span-7 lg:flex lg:justify-end">
                            <div
                                class="flex h-full w-full max-w-md flex-col justify-between rounded-3xl border border-white bg-white/95 p-7 shadow-2xl backdrop-blur-md">
                                <div>
                                    <div class="flex items-center justify-between border-b border-slate-200 pb-3.5">
                                        <span class="text-xs font-extrabold uppercase tracking-wider text-violet-700">
                                            Nodos Demográficos Activos
                                        </span>
                                        <span
                                            class="rounded-full bg-orange-100 px-2.5 py-0.5 text-[11px] font-bold text-orange-700">
                                            En Línea
                                        </span>
                                    </div>

                                    <div class="mt-5 space-y-3 text-xs sm:text-sm">
                                        <div
                                            class="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                                            <span class="font-bold text-slate-800">Región Andina &amp; Centro</span>
                                            <span class="font-black text-rose-600">Alta Densidad</span>
                                        </div>
                                        <div
                                            class="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                                            <span class="font-bold text-slate-800">Caribe &amp; San Andrés</span>
                                            <span class="font-black text-violet-700">Conectado</span>
                                        </div>
                                        <div
                                            class="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                                            <span class="font-bold text-slate-800">Pacífico &amp; Sur</span>
                                            <span class="font-black text-orange-600">Sincronizado</span>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-3.5 text-xs font-medium text-slate-600">
                                    Consolidación automática de capturas en terreno y respuestas virtuales hacia el
                                    tablero central.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SECCIÓN 3: CANALES DE CAPTURA (CALLE + VIRTUAL) CON PARALLAX CONTINUO (landing1.jpg) -->
            <section id="canales-captura"
                class="relative isolate overflow-hidden border-t border-white/15 bg-cover bg-fixed bg-center py-24"
                :style="{ backgroundImage: `url('${assets.landing1}')` }">
                <div class="pointer-events-none absolute inset-0 -z-10 bg-slate-950/40"></div>

                <div class="mx-auto max-w-7xl px-6">
                    <div class="grid items-stretch gap-8 lg:grid-cols-12">
                        <!-- Card Izquierda Blanco -->
                        <div class="lg:col-span-6">
                            <div
                                class="flex h-full flex-col justify-between rounded-3xl border border-white bg-white/95 p-7 shadow-2xl backdrop-blur-md">
                                <div>
                                    <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                                        <div>
                                            <h3 class="text-base font-extrabold text-slate-900">
                                                Recolección Presencial y Virtual
                                            </h3>
                                            <p class="text-xs font-medium text-slate-500">
                                                App móvil offline + Enlaces web y sondeos digitales
                                            </p>
                                        </div>
                                        <span
                                            class="rounded-xl border border-orange-200 bg-orange-50 px-3 py-1 text-xs font-bold text-orange-700">
                                            2 Canales Activos
                                        </span>
                                    </div>

                                    <div class="mt-5 space-y-3.5">
                                        <div v-for="(channel, i) in captureChannels" :key="i"
                                            class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-slate-50 p-4">
                                            <div class="flex items-center gap-3.5">
                                                <div :class="channel.badge"
                                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-sm font-black text-white shadow-sm">
                                                    {{ channel.avatar }}
                                                </div>
                                                <div>
                                                    <p class="text-sm font-extrabold text-slate-900">{{ channel.name }}
                                                    </p>
                                                    <p class="text-xs font-medium text-slate-600">{{ channel.role }}</p>
                                                    <span
                                                        class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-violet-700">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                                                        {{ channel.status }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="text-right">
                                                <span class="text-xs font-extrabold text-slate-800">{{ channel.count
                                                    }}</span>
                                                <div class="mt-1.5 h-2 w-24 overflow-hidden rounded-full bg-slate-200">
                                                    <div :style="{ width: channel.progress + '%' }"
                                                        class="h-full rounded-full bg-gradient-to-r from-violet-700 via-rose-600 to-orange-500">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bloque Auditoría Híbrida -->
                                <div id="auditoria-qr"
                                    class="mt-6 flex items-center gap-4 rounded-2xl border border-violet-200 bg-violet-50 p-4">
                                    <div
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-700 to-indigo-800 text-white shadow-md">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-extrabold text-slate-900">
                                            Trazabilidad QR en Calle y Enlaces Verificados
                                        </p>
                                        <p class="text-xs leading-relaxed text-slate-700">
                                            Respalda tus operativos físicos con planillas QR y amplía tu alcance
                                            mediante
                                            encuestas virtuales con control de cuotas y anti-duplicados.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Derecha Blanco -->
                        <div class="lg:col-span-6">
                            <div
                                class="flex h-full flex-col justify-between rounded-3xl border border-white bg-white/95 p-7 shadow-2xl backdrop-blur-md">
                                <div>
                                    <span class="text-xs font-extrabold uppercase tracking-widest text-orange-600">
                                        Plataforma Omnicanal de Investigación
                                    </span>
                                    <h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900 sm:text-4xl">
                                        Alcance masivo en digital y precisión quirúrgica en territorio
                                    </h2>
                                    <p class="mt-4 text-base leading-relaxed text-slate-700">
                                        Lanza sondeos virtuales para captar opinión rápida en redes o WhatsApp mientras
                                        tu
                                        equipo en campo cubre zonas estratégicas offline. Todo se unifica
                                        automáticamente en un solo panel.
                                    </p>
                                </div>

                                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                                    <div
                                        class="flex h-full flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50 p-5">
                                        <div>
                                            <div
                                                class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-orange-100 text-orange-700">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </div>
                                            <h3 class="text-base font-extrabold text-slate-900">
                                                Encuestas Virtuales ágiles
                                            </h3>
                                        </div>
                                        <p class="mt-2 text-sm text-slate-600">
                                            Comparte enlaces personalizados por campaña, segmenta por municipio y recibe
                                            respuestas al instante desde cualquier dispositivo.
                                        </p>
                                    </div>

                                    <div
                                        class="flex h-full flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50 p-5">
                                        <div>
                                            <div
                                                class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-700">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <h3 class="text-base font-extrabold text-slate-900">
                                                Cruces y Mapas Unificados
                                            </h3>
                                        </div>
                                        <p class="mt-2 text-sm text-slate-600">
                                            Compara resultados entre canal presencial y virtual, filtra por demografía y
                                            exporta informes ejecutivos en un clic.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- SECCIÓN 4: VENTANA PARALLAX FIJA CON LANDING3.JPG -->
            <section id="operacion-multientorno"
                class="relative isolate min-h-[72vh] overflow-hidden border-t border-white/15 bg-cover bg-fixed bg-center py-24"
                :style="{ backgroundImage: `url('${assets.landing3}')` }">
                <div class="pointer-events-none absolute inset-0 -z-10 bg-slate-950/35"></div>

                <div class="mx-auto max-w-7xl px-6">
                    <!-- 4 Cards Blancos Uniformes -->
                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        <div v-for="(env, idx) in environments" :key="idx"
                            class="flex h-full flex-col justify-between rounded-3xl border border-white bg-white/95 p-6 shadow-2xl backdrop-blur-md">
                            <div>
                                <span
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-violet-700 to-orange-500 text-xs font-black text-white shadow-sm">
                                    0{{ idx + 1 }}
                                </span>
                                <h3 class="mt-4 text-lg font-extrabold text-slate-900">{{ env.title }}</h3>
                            </div>
                            <p class="mt-2 text-sm leading-relaxed text-slate-700">
                                {{ env.desc }}
                            </p>
                        </div>
                    </div>

                    <!-- Card CTA Principal Blanco -->
                    <div
                        class="mt-8 rounded-3xl border border-white bg-white/95 p-8 shadow-2xl backdrop-blur-md sm:p-10">
                        <div class="flex flex-col items-center justify-between gap-8 lg:flex-row">
                            <div class="max-w-2xl text-center lg:text-left">
                                <span
                                    class="inline-block rounded-full border border-orange-200 bg-orange-50 px-3.5 py-1 text-xs font-extrabold text-orange-700">
                                    Calle Offline • Web &amp; Redes • Comercio • Hogares
                                </span>
                                <h2 class="mt-4 text-3xl font-black tracking-tight text-slate-900 sm:text-4xl">
                                    ¿Listo para lanzar tu próxima campaña presencial o virtual?
                                </h2>
                                <p class="mt-3 text-base text-slate-700">
                                    Activa tu equipo de campo y tus enlaces digitales con auditoría en tiempo real y
                                    tableros unificados.
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap justify-center gap-4">
                                <Link v-if="canLogin"
                                    :href="$page.props.auth.user ? route('dashboard') : route('login')"
                                    class="rounded-2xl bg-gradient-to-r from-violet-700 via-rose-600 to-orange-500 px-8 py-4 text-base font-extrabold text-white shadow-xl shadow-orange-600/25 transition hover:scale-105 hover:brightness-110">
                                    {{ $page.props.auth.user ? 'Ir al Panel Principal' : 'Comenzar Ahora' }}
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer Oscuro en sintonía con la identidad del logo -->
        <footer class="border-t border-white/10 bg-slate-950 py-10">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-6 sm:flex-row">
                <div class="flex items-center gap-3">
                    <img v-if="!showMarcaFallback" :src="assets.marca" alt="AkouData"
                        class="h-9 w-auto object-contain" />
                    <span v-else class="text-lg font-black text-white">
                        Akou<span class="text-orange-500">DATA</span>
                    </span>
                    <span class="text-xs font-medium text-slate-400">
                        &copy; {{ new Date().getFullYear() }} Todos los derechos reservados.
                    </span>
                </div>

                <!-- Sello tecnológico -->
                <div class="flex items-center gap-3 rounded-full border border-white/15 bg-white/5 px-4 py-1.5">
                    <span class="text-xs font-semibold text-slate-300">Desarrollado por</span>
                    <img v-if="!showOrsoFallback" :src="assets.akoudata" alt="AkouData"
                        class="h-6 w-auto object-contain" @error="showOrsoFallback = true" />
                    <span v-else class="text-xs font-extrabold tracking-wide text-white">
                        AKOUDATA
                    </span>
                </div>
            </div>
        </footer>
    </div>
</template>