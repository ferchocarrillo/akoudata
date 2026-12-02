<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import axios from 'axios';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    survey: Object,
    metrics: Object,
});

const mapContainer = ref(null);
let mapInstance = null;
const isLoadingMap = ref(true);
const pointsCount = ref(0);

const initMap = async () => {
    try {
        const response = await axios.get(route('admin.surveys.audit.heatmap.data', props.survey.id));
        const points = response.data;
        pointsCount.value = points.length;

        // Coordenadas base (primer punto levantado o centro por defecto en Colombia)
        const defaultLat = points.length > 0 ? points[0].lat : 4.7110;
        const defaultLng = points.length > 0 ? points[0].lng : -74.0721;

        mapInstance = L.map(mapContainer.value).setView([defaultLat, defaultLng], 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors',
        }).addTo(mapInstance);

        const markersGroup = L.featureGroup();

        // Renderizar puntos: Verde (normal) o Rojo (alerta de auditoría)
        points.forEach((p) => {
            const markerColor = p.is_flagged ? '#ef4444' : '#10b981';

            const circleMarker = L.circleMarker([p.lat, p.lng], {
                radius: 7,
                fillColor: markerColor,
                color: '#ffffff',
                weight: 1.5,
                opacity: 1,
                fillOpacity: 0.85,
            });

            const popupContent = `
                <div style="font-size: 12px; line-height: 1.4; color: #1e293b;">
                    <strong>Encuestador:</strong> ${p.surveyor ?? 'N/A'}<br/>
                    <strong>Hora:</strong> ${p.time ?? 'N/A'}<br/>
                    <strong>Duración:</strong> ${p.duration} seg<br/>
                    <strong>Estado:</strong> ${p.is_flagged ? '<span style="color:#ef4444;font-weight:bold;">Alerta de Fraude</span>' : '<span style="color:#10b981;font-weight:bold;">Válida</span>'}
                </div>
            `;

            circleMarker.bindPopup(popupContent);
            markersGroup.addLayer(circleMarker);
        });

        markersGroup.addTo(mapInstance);

        if (points.length > 0) {
            mapInstance.fitBounds(markersGroup.getBounds().pad(0.1));
        }
    } catch (error) {
        console.error("Error al obtener puntos georreferenciados:", error);
    } finally {
        isLoadingMap.value = false;
    }
};

onMounted(() => {
    initMap();
});
</script>

<template>

    <Head :title="`Auditoría - ${survey.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-start gap-3">
                    <!-- Botón de retroceso al Centro de Mando de la Campaña -->
                    <Link :href="route('admin.surveys.show', survey.id)"
                        class="mt-0.5 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 hover:text-slate-900 transition shrink-0">
                        <span>←</span>
                        <span>Centro de Mando</span>
                    </Link>

                    <div>
                        <h2 class="text-xl font-bold text-slate-900 dark:text-gray-100 leading-tight">
                            Auditoría y Tablero de Campo: {{ survey.title }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-gray-400 mt-1">
                            Monitoreo de avance, tiempos de respuesta, consistencia física y mapa satelital.
                        </p>
                    </div>
                </div>

                <!-- Grupo Unificado de Navegación y Descarga -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80">
                        <Link :href="route('admin.surveys.analytics', survey.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-slate-700 hover:bg-white hover:text-sky-600 hover:shadow-sm transition">
                            <span>📊</span>
                            <span>Resultados</span>
                        </Link>

                        <div class="h-4 w-px bg-slate-300/80 mx-0.5"></div>

                        <Link :href="route('admin.surveys.audit.payroll', survey.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-slate-700 hover:bg-white hover:text-indigo-600 hover:shadow-sm transition">
                            <span>💰</span>
                            <span>Nómina</span>
                        </Link>
                    </div>

                    <a :href="route('admin.surveys.export.consolidated', { survey: survey.id, format: 'xlsx' })"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm transition">
                        <span>📥</span>
                        <span>Excel Consolidado</span>
                    </a>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Fila de Tarjetas de Auditoría -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <span class="text-xs font-semibold text-gray-500 uppercase">Avance vs Meta</span>
                    <div class="mt-2 flex items-baseline justify-between">
                        <span class="text-2xl font-black text-gray-900 dark:text-gray-100">
                            {{ metrics.total_responses }} / {{ metrics.target_responses }}
                        </span>
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                            {{ metrics.progress_percentage }}%
                        </span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 h-1.5 rounded-full mt-3 overflow-hidden">
                        <div class="bg-indigo-600 h-1.5 rounded-full"
                            :style="{ width: `${Math.min(metrics.progress_percentage, 100)}%` }"></div>
                    </div>
                </div>

                <div
                    class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <span class="text-xs font-semibold text-gray-500 uppercase">Tiempo Promedio</span>
                    <div class="mt-2 text-2xl font-black text-gray-900 dark:text-gray-100">
                        {{ metrics.avg_duration_minutes }} min
                    </div>
                    <p class="text-xs text-gray-400 mt-2">Duración por cuestionario tomado</p>
                </div>

                <div
                    class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <span class="text-xs font-semibold text-red-500 uppercase">Alertas Antifraude</span>
                    <div class="mt-2 text-2xl font-black text-red-600 dark:text-red-400">
                        {{ metrics.flagged_responses }}
                    </div>
                    <p class="text-xs text-gray-400 mt-2">Tiempos récord o anomalías de GPS</p>
                </div>

                <div
                    class="bg-white dark:bg-gray-800 p-5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                    <span class="text-xs font-semibold text-amber-500 uppercase">Planillas con Discrepancia</span>
                    <div class="mt-2 text-2xl font-black text-amber-600 dark:text-amber-400">
                        {{ metrics.inconsistent_sheets }} / {{ metrics.closed_sheets }}
                    </div>
                    <p class="text-xs text-gray-400 mt-2">Firmas en papel vs encuestas digitales</p>
                </div>
            </div>

            <!-- Mapa de Calor / Puntos GPS -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-800 dark:text-gray-100">
                            Georreferenciación de Tomas en Terreno
                        </h3>
                        <p class="text-xs text-gray-400">
                            {{ pointsCount }} encuestas representadas (Verde: Conforme | Rojo: Marcada con sospecha de
                            fraude).
                        </p>
                    </div>
                </div>

                <div
                    class="relative w-full h-[520px] rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
                    <div v-show="isLoadingMap"
                        class="absolute inset-0 bg-gray-100/70 dark:bg-gray-900/70 z-10 flex items-center justify-center text-sm font-semibold text-gray-600 dark:text-gray-300">
                        Cargando coordenadas GPS...
                    </div>
                    <div ref="mapContainer" class="w-full h-full"></div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>