<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import axios from 'axios'

const props = defineProps({
    survey: {
        type: Object,
        required: true,
    },
})

const page = usePage()

// Control de visibilidad: Exclusivo Super Administrador y Gerente de Campaña
const canDownloadExecutiveReports = computed(() => {
    const roles = page.props.auth?.user?.roles || []
    const roleNames = roles.map(r => (typeof r === 'string' ? r : r.name))
    return roleNames.some(name =>
        ['Super Administrador', 'GERENTE DE CAMPAÑA', 'Gerente de Campaña'].includes(name)
    )
})

// Estados Reactivos
const loadingSummary = ref(true)
const loadingMap = ref(false)
const summary = ref({
    filters: {
        today: new Date().toISOString().slice(0, 10),
        sheet_date: new Date().toISOString().slice(0, 10),
        date: null,
        surveyor_id: null,
        all_sheets: false,
    },
    kpis: {
        total_responses: 0,
        progress_pct: 0,
        total_sheets: 0,
        closed_sheets: 0,
        avg_seconds: 0,
        anomalies_count: 0,
    },
    timeline: [],
    surveyors_progress: [],
    daily_sheets: [],
    widgets: [],
})

// =========================================================================
// FILTROS OPERATIVOS DE COORDINADOR (Fecha / Jornada y Encuestador)
// =========================================================================
const selectedDate = ref(null)         // null = toda la campaña; 'YYYY-MM-DD' = día específico
const selectedSurveyorId = ref(null)   // null = todos; ID = encuestador específico
const showAllSheets = ref(false)       // false = solo planillas de la jornada vigente (HOY)

const selectedSurveyorName = computed(() => {
    if (!selectedSurveyorId.value) return ''
    const found = (summary.value.surveyors_progress || []).find(
        s => Number(s.surveyor_id) === Number(selectedSurveyorId.value)
    )
    return found ? found.surveyor_name : ''
})

// Serie de la línea de tiempo calculada (respetando encuestador seleccionado)
const computedTimeline = computed(() => {
    const raw = summary.value.timeline || []
    if (raw.length === 0) return []

    const mapped = raw.map(day => {
        if (!selectedSurveyorId.value) {
            return {
                date: day.date,
                total: Number(day.total || 0),
            }
        }
        const match = (day.by_surveyor || []).find(
            s => Number(s.surveyor_id) === Number(selectedSurveyorId.value)
        )
        return {
            date: day.date,
            total: match ? Number(match.count || 0) : 0,
        }
    })

    const maxVal = Math.max(...mapped.map(d => d.total), 1)
    return mapped.map(d => ({
        ...d,
        heightPct: Math.max(Math.round((d.total / maxVal) * 100), d.total > 0 ? 12 : 4),
    }))
})

const toggleDateFilter = (dateStr) => {
    selectedDate.value = selectedDate.value === dateStr ? null : dateStr
    showAllSheets.value = false
    refreshAll()
}

const toggleSurveyorFilter = (surveyorId) => {
    const id = surveyorId ? Number(surveyorId) : null
    selectedSurveyorId.value = Number(selectedSurveyorId.value) === id ? null : id
    refreshAll()
}

const toggleAllSheets = () => {
    showAllSheets.value = !showAllSheets.value
    fetchSummary()
}

const clearOperationalFilters = () => {
    selectedDate.value = null
    selectedSurveyorId.value = null
    showAllSheets.value = false
    refreshAll()
}

const formatShortDate = (dateStr) => {
    if (!dateStr) return ''
    const parts = dateStr.split('-')
    if (parts.length !== 3) return dateStr
    const months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic']
    return `${parts[2]} ${months[Number(parts[1]) - 1] || parts[1]}`
}

// =========================================================================
// ESTADOS MODAL INFORME GERENCIAL PDF
// =========================================================================
const showExecutiveModal = ref(false)
const pdfChartStyle = ref('bars') // 'bars' | 'pie'
const pdfOnlyValid = ref(false)
const selectedPdfQuestionIds = ref([])

const availablePdfQuestions = computed(() => {
    if (Array.isArray(props.survey.questions) && props.survey.questions.length > 0) {
        return props.survey.questions.map((q, idx) => ({
            id: q.id,
            number: idx + 1,
            title: q.title,
        }))
    }
    return (summary.value.widgets || []).map((w, idx) => ({
        id: w.question_id,
        number: idx + 1,
        title: w.title,
    }))
})

const allPdfQuestionsSelected = computed(() => {
    const total = availablePdfQuestions.value.length
    return total > 0 && selectedPdfQuestionIds.value.length === total
})

const openExecutiveModal = () => {
    if (selectedPdfQuestionIds.value.length === 0 && availablePdfQuestions.value.length > 0) {
        selectedPdfQuestionIds.value = availablePdfQuestions.value.map(q => q.id)
    }
    showExecutiveModal.value = true
}

const toggleAllPdfQuestions = () => {
    if (allPdfQuestionsSelected.value) {
        selectedPdfQuestionIds.value = []
    } else {
        selectedPdfQuestionIds.value = availablePdfQuestions.value.map(q => q.id)
    }
}

const downloadExecutivePdf = () => {
    if (selectedPdfQuestionIds.value.length === 0) return

    const params = new URLSearchParams()
    params.append('chart_style', pdfChartStyle.value)

    if (pdfOnlyValid.value) {
        params.append('only_valid', '1')
    }

    selectedPdfQuestionIds.value.forEach(id => {
        params.append('question_ids[]', id)
    })

    const url = `${route('admin.surveys.export.executive.pdf', props.survey.id)}?${params.toString()}`
    window.open(url, '_blank')
    showExecutiveModal.value = false
}

// =========================================================================
// FILTRO CRUZADO GLOBAL (Cross-Filtering entre Gráficas y Mapa)
// =========================================================================
const crossFilter = ref({
    questionId: null,
    questionTitle: '',
    value: null,
    label: '',
})

// Estados del Mapa
const mapContainer = ref(null)
let mapInstance = null
let heatLayer = null
let markersLayer = null
let hasInitialMapFit = false

const mapMode = ref('heat') // 'heat' | 'markers'
const filterableQuestions = ref([])
const selectedMapQuestionId = ref(null)
const showOnlyAlerts = ref(false)
const heatRadius = ref(50)
const heatBlur = ref(38)
const pointsCount = ref(0)
let cachedPoints = []

// Control de Tipo de Gráfico por Pregunta ('pie' | 'bar')
const chartModes = ref({})
const widgetSearch = ref({})

const chartPalette = [
    '#4F46E5', // Indigo
    '#10B981', // Emerald
    '#F59E0B', // Amber
    '#EC4899', // Pink
    '#06B6D4', // Cyan
    '#8B5CF6', // Violet
    '#F97316', // Orange
    '#14B8A6', // Teal
    '#EF4444', // Red
    '#6366F1', // Soft Indigo
]

const getChartMode = (widget) => {
    if (chartModes.value[widget.question_id]) {
        return chartModes.value[widget.question_id]
    }
    return widget.data.length <= 5 ? 'pie' : 'bar'
}

const setChartMode = (questionId, mode) => {
    chartModes.value[questionId] = mode
}

const getPieSegments = (data) => {
    const total = data.reduce((sum, item) => sum + Number(item.count || 0), 0)
    if (total === 0) return []

    const radius = 36
    const circumference = 2 * Math.PI * radius
    let accumulatedPercent = 0

    return data.map((item, idx) => {
        const pct = (Number(item.count) / total) * 100
        const dashLength = (pct / 100) * circumference
        const dashOffset = -((accumulatedPercent / 100) * circumference)

        const midPercent = accumulatedPercent + pct / 2
        const angleRad = ((midPercent / 100) * 360 - 90) * (Math.PI / 180)
        const labelX = 50 + radius * Math.cos(angleRad)
        const labelY = 50 + radius * Math.sin(angleRad)

        accumulatedPercent += pct

        return {
            ...item,
            pct,
            color: chartPalette[idx % chartPalette.length],
            dashArray: `${dashLength} ${circumference}`,
            dashOffset,
            labelX,
            labelY,
        }
    })
}

const getFilteredWidgetData = (widget) => {
    const term = (widgetSearch.value[widget.question_id] || '').toLowerCase().trim()
    if (!term) return widget.data
    return widget.data.filter(item => item.label.toLowerCase().includes(term))
}

const selectedMapQuestion = computed(() => {
    return filterableQuestions.value.find(q => Number(q.id) === Number(selectedMapQuestionId.value)) || null
})

const toggleCrossFilter = (questionId, questionTitle, value, label) => {
    if (
        Number(crossFilter.value.questionId) === Number(questionId) &&
        crossFilter.value.value === value
    ) {
        clearCrossFilter()
        return
    }

    crossFilter.value = {
        questionId,
        questionTitle,
        value,
        label,
    }
    selectedMapQuestionId.value = questionId
    refreshAll()
}

const clearCrossFilter = () => {
    crossFilter.value = {
        questionId: null,
        questionTitle: '',
        value: null,
        label: '',
    }
    refreshAll()
}

const refreshAll = () => {
    fetchSummary()
    fetchHeatmapData()
}

const ensureHeatPlugin = () => {
    return new Promise((resolve) => {
        if (window.L && typeof window.L.heatLayer === 'function') {
            resolve(true)
            return
        }

        const existingScript = document.querySelector('script[data-leaflet-heat]')
        if (existingScript) {
            existingScript.addEventListener('load', () => resolve(true), { once: true })
            setTimeout(() => resolve(Boolean(window.L?.heatLayer)), 350)
            return
        }

        const script = document.createElement('script')
        script.src = 'https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js'
        script.dataset.leafletHeat = 'true'
        script.onload = () => resolve(true)
        script.onerror = () => resolve(false)
        document.head.appendChild(script)
    })
}

const buildFilterParams = () => {
    const params = {}
    if (crossFilter.value.questionId && crossFilter.value.value) {
        params.filter_question_id = crossFilter.value.questionId
        params.filter_value = crossFilter.value.value
    }
    if (selectedDate.value) {
        params.date = selectedDate.value
    }
    if (selectedSurveyorId.value) {
        params.surveyor_id = selectedSurveyorId.value
    }
    return params
}

const fetchSummary = async () => {
    try {
        loadingSummary.value = true
        const params = buildFilterParams()
        if (showAllSheets.value) {
            params.all_sheets = 1
        }

        const response = await axios.get(`/api/v1/analytics/surveys/${props.survey.id}/dashboard`, { params })
        summary.value = response.data

        if (selectedPdfQuestionIds.value.length === 0 && availablePdfQuestions.value.length > 0) {
            selectedPdfQuestionIds.value = availablePdfQuestions.value.map(q => q.id)
        }
    } catch (error) {
        console.error('Error al cargar métricas del dashboard:', error)
    } finally {
        loadingSummary.value = false
    }
}

const fetchHeatmapData = async () => {
    if (!props.survey.requires_gps) return

    try {
        loadingMap.value = true
        const params = buildFilterParams()
        if (showOnlyAlerts.value) params.alerts = 1

        const response = await axios.get(`/api/v1/analytics/surveys/${props.survey.id}/heatmap-points`, { params })

        if (response.data.enabled) {
            filterableQuestions.value = response.data.filterable_questions || []
            if (!selectedMapQuestionId.value && filterableQuestions.value.length > 0) {
                selectedMapQuestionId.value = filterableQuestions.value[0].id
            }
            pointsCount.value = response.data.total_points || 0
            cachedPoints = response.data.points || []

            const shouldFit = !hasInitialMapFit && cachedPoints.length > 0
            await renderMapLayers(shouldFit)
            if (shouldFit) {
                hasInitialMapFit = true
            }
        }
    } catch (error) {
        console.error('Error al cargar puntos geográficos:', error)
    } finally {
        loadingMap.value = false
    }
}

const initMap = () => {
    if (!mapContainer.value) return

    if (mapInstance) {
        mapInstance.remove()
        mapInstance = null
    }

    hasInitialMapFit = false
    heatLayer = null

    const L = window.L
    if (!L) {
        console.error('window.L no está disponible. Verifica los scripts en app.blade.php.')
        return
    }

    mapInstance = L.map(mapContainer.value, {
        zoomControl: false,
    }).setView([4.73245, -74.26419], 13)

    L.control.zoom({ position: 'topright' }).addTo(mapInstance)

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(mapInstance)

    markersLayer = L.layerGroup().addTo(mapInstance)

    setTimeout(() => {
        if (mapInstance) mapInstance.invalidateSize()
    }, 150)
}

const renderMapLayers = async (fitCamera = false) => {
    const L = window.L
    if (!mapInstance || !L) return

    if (markersLayer) {
        markersLayer.clearLayers()
    }

    if (mapMode.value === 'heat') {
        await ensureHeatPlugin()

        if (typeof L.heatLayer === 'function') {
            const heatData = cachedPoints.map(p => [p.lat, p.lng, p.is_anomaly ? 1.0 : 0.85])
            const heatOptions = {
                radius: Number(heatRadius.value),
                blur: Number(heatBlur.value),
                minOpacity: 0.5,
                max: 1.0,
                maxZoom: 16,
                gradient: {
                    0.2: '#2563EB',
                    0.45: '#10B981',
                    0.65: '#F59E0B',
                    0.85: '#EA580C',
                    1.0: '#DC2626',
                },
            }

            if (heatLayer) {
                heatLayer.setOptions(heatOptions)
                heatLayer.setLatLngs(heatData)
            } else {
                heatLayer = L.heatLayer(heatData, heatOptions).addTo(mapInstance)
            }
        }
    } else {
        if (heatLayer) {
            mapInstance.removeLayer(heatLayer)
            heatLayer = null
        }

        cachedPoints.forEach(p => {
            const color = p.is_anomaly ? '#EF4444' : '#4F46E5'
            const marker = L.circleMarker([p.lat, p.lng], {
                radius: 7,
                fillColor: color,
                color: '#FFFFFF',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9,
            })

            marker.bindPopup(`
                <div class="text-xs p-1 space-y-1">
                    <p class="font-bold text-gray-800">Folio: ${p.sheet_code || 'N/A'}</p>
                    <p class="text-gray-600">Registro: #${p.row_number || 1}</p>
                    <p class="text-gray-600">Duración: ${p.duration_seconds} seg</p>
                    ${p.is_anomaly ? '<span class="text-red-600 font-bold">⚠️ Alerta: Velocidad anómala</span>' : '<span class="text-emerald-600 font-bold">✓ Válido</span>'}
                </div>
            `)

            markersLayer.addLayer(marker)
        })
    }

    if (fitCamera && cachedPoints.length > 0) {
        const validLatLngs = cachedPoints.map(p => [p.lat, p.lng])
        mapInstance.fitBounds(L.latLngBounds(validLatLngs), { padding: [50, 50], maxZoom: 15 })
    }
}

const recenterMapToPoints = () => {
    const L = window.L
    if (!mapInstance || !L || cachedPoints.length === 0) return
    const validLatLngs = cachedPoints.map(p => [p.lat, p.lng])
    mapInstance.flyToBounds(L.latLngBounds(validLatLngs), { padding: [50, 50], maxZoom: 15, duration: 0.6 })
}

const setMapMode = (mode) => {
    mapMode.value = mode
    renderMapLayers(false)
}

const toggleAlerts = () => {
    showOnlyAlerts.value = !showOnlyAlerts.value
    fetchHeatmapData()
}

const updateHeatCalibration = () => {
    heatBlur.value = Math.round(Number(heatRadius.value) * 0.78)
    renderMapLayers(false)
}

onMounted(async () => {
    fetchSummary()
    if (props.survey.requires_gps) {
        await nextTick()
        initMap()
        fetchHeatmapData()
    }
})

onBeforeUnmount(() => {
    if (mapInstance) {
        mapInstance.remove()
        mapInstance = null
    }
})
</script>

<template>
    <AuthenticatedLayout :title="`Analítica - ${survey.title}`">
        <template #header>
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span
                            class="px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider bg-indigo-100 text-indigo-700">
                            Tablero Interactivo
                        </span>
                        <span v-if="survey.requires_gps"
                            class="px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-700">
                            GPS Activo
                        </span>
                    </div>
                    <h2 class="font-bold text-xl text-gray-900 mt-1">
                        {{ survey.title }}
                    </h2>
                </div>

                <!-- ACCIONES DE CABECERA + REPORTES EXCLUSIVOS GERENCIA / SUPER ADMIN -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <Link :href="route('admin.surveys.show', survey.id)"
                        class="px-3.5 py-1.5 border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                        ← Volver al Centro de Mando
                    </Link>

                    <template v-if="canDownloadExecutiveReports">
                        <a :href="route('admin.surveys.export.raw', survey.id)"
                            class="px-3.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-1.5"
                            title="Descargar sábana plana completa con todas las respuestas y auditoría">
                            <span>📊</span>
                            <span>Sábana Plana (Excel)</span>
                        </a>

                        <button type="button" @click="openExecutiveModal"
                            class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer"
                            title="Configurar y descargar informe gerencial narrativo con gráficas en PDF">
                            <span>📑</span>
                            <span>Informe Gerencial (PDF)</span>
                        </button>
                    </template>

                    <button @click="refreshAll"
                        class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
                        ↻ Actualizar Datos
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6 space-y-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- BANNER DE FILTROS OPERATIVOS ACTIVOS (FECHA / ENCUESTADOR) -->
            <div v-if="selectedDate || selectedSurveyorId"
                class="bg-slate-900 text-white px-4 py-3 rounded-xl shadow-md flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
                    <span class="px-2 py-0.5 bg-indigo-500 rounded font-bold uppercase text-[10px]">
                        Filtro de Operación Activo
                    </span>
                    <span v-if="selectedDate" class="bg-white/10 px-2.5 py-0.5 rounded-md font-semibold">
                        📅 Fecha: {{ selectedDate }}
                    </span>
                    <span v-if="selectedSurveyorId" class="bg-white/10 px-2.5 py-0.5 rounded-md font-semibold">
                        👤 Encuestador: {{ selectedSurveyorName }}
                    </span>
                </div>
                <button type="button" @click="clearOperationalFilters"
                    class="px-3 py-1 bg-white text-slate-900 hover:bg-slate-100 rounded-lg text-xs font-bold transition cursor-pointer">
                    ✕ Limpiar filtros de jornada
                </button>
            </div>

            <!-- BANNER DE SEGMENTO ACTIVO (CRUCE DE VARIABLES) -->
            <div v-if="crossFilter.questionId"
                class="bg-indigo-600 text-white px-4 py-3 rounded-xl shadow-md flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs sm:text-sm">
                    <span class="px-2 py-0.5 bg-white/20 rounded font-bold uppercase text-[10px]">Filtro de Muestra
                        Activo</span>
                    <span>
                        Mostrando preferencias y ubicación de:
                        <strong class="underline">{{ crossFilter.label }}</strong>
                        <span class="opacity-80 text-xs ml-1">({{ crossFilter.questionTitle }})</span>
                    </span>
                </div>
                <button @click="clearCrossFilter"
                    class="px-3 py-1 bg-white text-indigo-700 hover:bg-indigo-50 rounded-lg text-xs font-bold transition">
                    ✕ Ver toda la muestra
                </button>
            </div>

            <!-- 1. TARJETAS KPI TELEMETRÍA -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
                    <p class="text-xs font-semibold text-gray-500 uppercase">
                        {{ crossFilter.questionId || selectedDate || selectedSurveyorId ? 'Encuestas Filtradas' : 'Encuestas Levantadas' }}
                    </p>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-2xl font-black text-gray-900">{{ summary.kpis.total_responses }}</span>
                        <span class="text-xs font-semibold text-gray-400">/ {{ survey.target_responses }}</span>
                    </div>
                    <div class="w-full bg-gray-100 h-1.5 rounded-full mt-2 overflow-hidden">
                        <div class="bg-indigo-600 h-full rounded-full transition-all duration-500"
                            :style="{ width: `${summary.kpis.progress_pct}%` }"></div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
                    <p class="text-xs font-semibold text-gray-500 uppercase">
                        Planillas ({{ showAllSheets ? 'Histórico' : (selectedDate || 'Hoy') }})
                    </p>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-2xl font-black text-gray-900">{{ summary.kpis.closed_sheets }}</span>
                        <span class="text-xs font-semibold text-gray-400">cerradas de {{ summary.kpis.total_sheets
                        }}</span>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-2">
                        {{ showAllSheets ? 'Acumulado total de la campaña' : 'Planillas vigentes de la jornada' }}
                    </p>
                </div>

                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
                    <p class="text-xs font-semibold text-gray-500 uppercase">Tiempo Promedio</p>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-2xl font-black text-gray-900">{{ summary.kpis.avg_seconds }}</span>
                        <span class="text-xs font-semibold text-gray-500">segundos</span>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-2">Por encuestado abordado</p>
                </div>

                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
                    <p class="text-xs font-semibold text-gray-500 uppercase">Alertas de Velocidad</p>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-2xl font-black"
                            :class="summary.kpis.anomalies_count > 0 ? 'text-red-600' : 'text-emerald-600'">
                            {{ summary.kpis.anomalies_count }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-2">Diligenciados por debajo del umbral mínimo</p>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- 1.5 CONTROL OPERATIVO DE COORDINADORES: LÍNEA DE TIEMPO + EQUIPO + PLANILLAS -->
            <!-- ========================================================================= -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

                <!-- COLUMNA IZQUIERDA (2/3): LÍNEA DE TIEMPO DIARIA + RENDIMIENTO ENCUESTADORES -->
                <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-5">
                    <div
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">
                                Avance Diario y Productividad por Encuestador
                            </h3>
                            <p class="text-xs text-slate-500">
                                Haz clic en una fecha para filtrar la jornada o selecciona un encuestador de tu equipo
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Selector rápido de Encuestador -->
                            <select :value="selectedSurveyorId || ''"
                                @change="toggleSurveyorFilter($event.target.value)"
                                class="text-xs font-semibold text-slate-700 bg-white border-slate-300 rounded-xl py-1.5 px-3 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">👥 Todos los encuestadores ({{ summary.surveyors_progress?.length || 0
                                }})
                                </option>
                                <option v-for="s in summary.surveyors_progress" :key="s.surveyor_id"
                                    :value="s.surveyor_id">
                                    {{ s.surveyor_name }} ({{ s.selected_date_responses }} hoy · {{ s.total_responses }}
                                    total)
                                </option>
                            </select>

                            <!-- Selector de Fecha puntual -->
                            <input type="date" :value="selectedDate || ''"
                                @change="toggleDateFilter($event.target.value || null)"
                                class="text-xs font-semibold text-slate-700 bg-white border-slate-300 rounded-xl py-1.5 px-2.5 focus:ring-indigo-500 focus:border-indigo-500"
                                title="Filtrar por día específico" />
                        </div>
                    </div>

                    <!-- GRÁFICA LÍNEA DE TIEMPO POR FECHA -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                Línea de Tiempo de Encuestas por Fecha
                            </span>
                            <button v-if="selectedDate" type="button" @click="toggleDateFilter(selectedDate)"
                                class="text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer">
                                Ver todas las fechas
                            </button>
                        </div>

                        <div v-if="computedTimeline.length === 0"
                            class="h-36 flex items-center justify-center bg-slate-50 rounded-xl border border-dashed border-slate-200 text-xs text-slate-400">
                            Aún no hay registros diarios para mostrar en la línea de tiempo.
                        </div>

                        <div v-else class="overflow-x-auto pb-2">
                            <div
                                class="min-w-full flex items-end gap-2.5 h-40 pt-6 px-2 bg-slate-50/70 rounded-xl border border-slate-100">
                                <button v-for="day in computedTimeline" :key="day.date" type="button"
                                    @click="toggleDateFilter(day.date)"
                                    class="flex-1 min-w-[54px] h-full flex flex-col items-center justify-end group cursor-pointer focus:outline-none">
                                    <!-- Cantidad encima de la barra -->
                                    <span class="text-[11px] font-extrabold mb-1 transition"
                                        :class="selectedDate === day.date ? 'text-indigo-700 scale-110' : 'text-slate-700 group-hover:text-indigo-600'">
                                        {{ day.total }}
                                    </span>

                                    <!-- Barra -->
                                    <div class="w-full max-w-[36px] rounded-t-lg transition-all duration-300" :class="selectedDate === day.date
                                        ? 'bg-indigo-600 ring-2 ring-indigo-300 shadow-sm'
                                        : day.date === summary.filters?.today
                                            ? 'bg-emerald-500 group-hover:bg-emerald-600'
                                            : 'bg-indigo-400/75 group-hover:bg-indigo-500'"
                                        :style="{ height: `${day.heightPct}%` }">
                                    </div>

                                    <!-- Etiqueta de Fecha -->
                                    <span class="text-[10px] font-bold mt-1.5 whitespace-nowrap"
                                        :class="selectedDate === day.date ? 'text-indigo-700' : 'text-slate-500'">
                                        {{ day.date === summary.filters?.today ? 'Hoy' : formatShortDate(day.date) }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- TARJETAS RÁPIDAS POR ENCUESTADOR -->
                    <div class="pt-2 border-t border-slate-100">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">
                            Encuestas por Encuestador ({{ selectedDate || 'Jornada de Hoy' }} vs Total)
                        </span>

                        <div v-if="!summary.surveyors_progress || summary.surveyors_progress.length === 0"
                            class="text-xs text-slate-400 py-3">
                            No hay encuestadores con registros aún.
                        </div>

                        <div v-else
                            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 max-h-52 overflow-y-auto pr-1">
                            <button v-for="surveyor in summary.surveyors_progress" :key="surveyor.surveyor_id"
                                type="button" @click="toggleSurveyorFilter(surveyor.surveyor_id)" :class="Number(selectedSurveyorId) === Number(surveyor.surveyor_id)
                                    ? 'border-indigo-600 bg-indigo-50/90 ring-1 ring-indigo-600'
                                    : 'border-slate-200 bg-white hover:border-indigo-300 hover:bg-slate-50'"
                                class="p-3 rounded-xl border text-left transition cursor-pointer flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate"
                                        :title="surveyor.surveyor_name">
                                        {{ surveyor.surveyor_name }}
                                    </p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        Acumulado: <strong class="text-slate-600">{{ surveyor.total_responses
                                        }}</strong>
                                    </p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-lg font-black text-indigo-600 leading-none">
                                        {{ surveyor.selected_date_responses }}
                                    </span>
                                    <span class="block text-[9px] font-bold uppercase text-slate-400 mt-0.5">
                                        {{ selectedDate ? 'en fecha' : 'hoy' }}
                                    </span>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA (1/3): PLANILLAS VIGENTES DE LA JORNADA -->
                <div
                    class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-base font-extrabold text-slate-900">
                                        Planillas de Jornada
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="showAllSheets ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700'">
                                        {{ showAllSheets ? 'Histórico' : (selectedDate || 'Solo Hoy') }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ showAllSheets
                                        ? 'Mostrando todas las planillas generadas'
                                        : 'Solo planillas correspondientes a la fecha activa' }}
                                </p>
                            </div>
                        </div>

                        <!-- LISTADO DE PLANILLAS DE LA FECHA -->
                        <div v-if="!summary.daily_sheets || summary.daily_sheets.length === 0"
                            class="py-10 px-4 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200 space-y-1">
                            <p class="text-xs font-bold text-slate-600">
                                Sin planillas para esta fecha
                            </p>
                            <p class="text-[11px] text-slate-400">
                                No hay planillas generadas el {{ selectedDate || summary.filters?.today }}.
                            </p>
                        </div>

                        <div v-else class="space-y-2.5 max-h-[340px] overflow-y-auto pr-1">
                            <div v-for="sheet in summary.daily_sheets" :key="sheet.id"
                                class="p-3 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-white transition flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-extrabold text-slate-900 font-mono">
                                            {{ sheet.code }}
                                        </span>
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold uppercase" :class="sheet.status === 'closed'
                                            ? 'bg-slate-200 text-slate-700'
                                            : 'bg-emerald-100 text-emerald-700'">
                                            {{ sheet.status === 'closed' ? 'Cerrada' : 'Activa' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 truncate mt-0.5">
                                        {{ sheet.surveyor_name || 'Sin asignar' }}
                                    </p>
                                    <p class="text-[10px] text-slate-400">
                                        Fecha: {{ sheet.sheet_date }}
                                    </p>
                                </div>

                                <div
                                    class="text-right shrink-0 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200">
                                    <span class="text-sm font-black text-indigo-600 block leading-none">
                                        {{ sheet.responses_count }}
                                    </span>
                                    <span class="text-[9px] font-bold uppercase text-slate-400">
                                        encuestas
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BOTÓN PARA ALTERNAR HISTÓRICO VS JORNADA VIGENTE -->
                    <div class="pt-3 border-t border-slate-100">
                        <button type="button" @click="toggleAllSheets"
                            class="w-full py-2 px-3 rounded-xl border text-xs font-bold transition cursor-pointer"
                            :class="showAllSheets
                                ? 'bg-slate-900 text-white border-slate-900 hover:bg-slate-800'
                                : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'">
                            {{ showAllSheets ? '📅 Volver a solo planillas del día' : '🗂️ Ver planillas de fechas anteriores' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. CONSOLA DE MAPA TERRITORIAL (CONTROLES FUERA DEL MAPA + LEYENDA CLARA) -->
            <div v-if="survey.requires_gps"
                class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                <!-- CABECERA Y BARRA DE ESTADO EXPLÍCITA -->
                <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/70 space-y-4">

                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-extrabold text-slate-900">
                                    Mapa Territorial de Resultados
                                </h3>
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                    {{ pointsCount }} puntos georreferenciados
                                </span>
                                <span v-if="showOnlyAlerts"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                    ⚠️ Solo anomalías
                                </span>
                            </div>

                            <p class="text-xs text-slate-600">
                                <template v-if="crossFilter.questionId">
                                    Mostrando únicamente encuestados que respondieron
                                    <strong class="text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded">
                                        “{{ crossFilter.label }}”
                                    </strong>
                                    a la pregunta <span class="italic text-slate-700">«{{ crossFilter.questionTitle
                                        }}»</span>.
                                    <button type="button" @click="clearCrossFilter"
                                        class="ml-2 text-rose-600 font-bold hover:underline">
                                        ✕ Quitar filtro
                                    </button>
                                </template>
                                <template v-else>
                                    Mostrando <strong>toda la muestra recolectada</strong> sin filtros activos.
                                    Selecciona una variable abajo o haz clic en las gráficas.
                                </template>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            <div class="inline-flex p-1 bg-slate-200/80 rounded-xl border border-slate-200">
                                <button type="button" @click="setMapMode('heat')"
                                    :class="mapMode === 'heat' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-3 py-1.5 text-xs font-bold rounded-lg transition cursor-pointer">
                                    🔥 Mapa de Calor
                                </button>
                                <button type="button" @click="setMapMode('markers')"
                                    :class="mapMode === 'markers' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-3 py-1.5 text-xs font-bold rounded-lg transition cursor-pointer">
                                    📍 Puntos Exactos
                                </button>
                            </div>

                            <button type="button" @click="toggleAlerts" :class="showOnlyAlerts
                                ? 'bg-rose-600 text-white border-rose-600 shadow-xs'
                                : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-xs font-bold transition cursor-pointer">
                                <span>⚠️ Solo Anomalías</span>
                                <span class="text-[10px] px-1.5 py-0.2 rounded-full"
                                    :class="showOnlyAlerts ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'">
                                    {{ showOnlyAlerts ? 'ON' : 'OFF' }}
                                </span>
                            </button>

                            <button type="button" @click="recenterMapToPoints" :disabled="pointsCount === 0"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-40 text-xs font-bold transition cursor-pointer"
                                title="Ajustar vista para ver todos los puntos filtrados">
                                <span>🎯</span>
                                <span>Centrar</span>
                            </button>
                        </div>
                    </div>

                    <div
                        class="pt-3 border-t border-slate-200/80 flex flex-col xl:flex-row xl:items-center justify-between gap-4">

                        <div v-if="filterableQuestions.length > 0"
                            class="flex flex-col md:flex-row md:items-center gap-3 flex-1 min-w-0">
                            <div class="w-full md:w-80 shrink-0">
                                <label
                                    class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">
                                    1. Elige la pregunta a cruzar
                                </label>
                                <select v-model="selectedMapQuestionId"
                                    class="w-full text-xs font-semibold text-slate-800 bg-white border-slate-300 rounded-xl py-2 px-3 focus:ring-indigo-500 focus:border-indigo-500">
                                    <option v-for="q in filterableQuestions" :key="q.id" :value="q.id">
                                        {{ q.title }}
                                    </option>
                                </select>
                            </div>

                            <div v-if="selectedMapQuestion" class="flex-1 min-w-0">
                                <span
                                    class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">
                                    2. Filtra por respuesta
                                </span>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" @click="clearCrossFilter" :class="!crossFilter.questionId
                                        ? 'bg-slate-900 text-white shadow-xs'
                                        : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer">
                                        Todas ({{ summary.kpis.total_responses }})
                                    </button>

                                    <button v-for="opt in selectedMapQuestion.options" :key="opt.value" type="button"
                                        @click="toggleCrossFilter(selectedMapQuestion.id, selectedMapQuestion.title, opt.value, opt.label)"
                                        :class="Number(crossFilter.questionId) === Number(selectedMapQuestion.id) && crossFilter.value === opt.value
                                            ? 'bg-indigo-600 text-white shadow-xs ring-2 ring-indigo-300'
                                            : 'bg-white text-slate-700 border border-slate-300 hover:border-indigo-300 hover:bg-indigo-50/40'"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                                        {{ opt.label }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="mapMode === 'heat'"
                            class="w-full xl:w-56 shrink-0 bg-white px-3.5 py-2 rounded-xl border border-slate-200">
                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-600 mb-1">
                                <span>Radio de calor</span>
                                <span class="text-indigo-600 font-mono">{{ heatRadius }}px</span>
                            </div>
                            <input v-model="heatRadius" @input="updateHeatCalibration" type="range" min="25" max="90"
                                class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-indigo-600" />
                        </div>
                    </div>
                </div>

                <div class="relative w-full h-[460px] sm:h-[540px]">
                    <div ref="mapContainer" class="w-full h-full z-0"></div>

                    <div v-if="loadingMap"
                        class="absolute inset-0 bg-white/60 backdrop-blur-[2px] z-20 flex items-center justify-center">
                        <div
                            class="flex items-center gap-2 px-4 py-2 bg-white rounded-xl shadow-md border border-slate-200 text-xs font-bold text-slate-700">
                            <svg class="animate-spin h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4">
                                </circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            Actualizando mapa y muestra...
                        </div>
                    </div>

                    <div
                        class="absolute bottom-3 left-3 z-10 bg-white/95 backdrop-blur-md px-3.5 py-2.5 rounded-xl shadow-md border border-slate-200/90 text-[11px] space-y-1.5 max-w-xs pointer-events-none">
                        <div class="font-extrabold text-slate-800 truncate">
                            {{ crossFilter.questionId ? `Filtro: ${crossFilter.label}` : 'Cobertura Total de Campo' }}
                        </div>

                        <div v-if="mapMode === 'heat'" class="space-y-1">
                            <div
                                class="h-2 w-44 rounded-full bg-gradient-to-r from-blue-600 via-emerald-500 via-amber-500 to-red-600">
                            </div>
                            <div class="flex justify-between text-[10px] font-semibold text-slate-500">
                                <span>Baja densidad</span>
                                <span>Alta concentración</span>
                            </div>
                        </div>

                        <div v-else class="flex items-center gap-3 text-[10px] font-semibold text-slate-600">
                            <span class="inline-flex items-center gap-1">
                                <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span> Toma válida
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Anomalía velocidad
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. WIDGETS DINÁMICOS POR PREGUNTA (CON CONMUTADOR TORTA / BARRAS) -->
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider">
                        Resultados por Pregunta
                    </h3>
                    <span class="text-xs text-indigo-600 font-medium">
                        💡 Haz clic en cualquier barra o porción de torta para filtrar el mapa y las demás preguntas
                    </span>
                </div>

                <div v-if="loadingSummary" class="text-center py-12 text-sm text-gray-500">
                    Cargando tableros analíticos...
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                    <div v-for="widget in summary.widgets" :key="widget.question_id"
                        :class="getChartMode(widget) === 'bar' && widget.data.length > 8 ? 'lg:col-span-2' : ''"
                        class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm flex flex-col justify-between space-y-4">

                        <div
                            class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-gray-100 pb-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span v-if="Number(crossFilter.questionId) === Number(widget.question_id)"
                                        class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-600 text-white">
                                        Pregunta Filtrada
                                    </span>
                                    <span v-if="widget.type === 'bar_chart' && widget.data.length > 0"
                                        class="text-[11px] font-semibold text-gray-400">
                                        {{ widget.data.length }} con datos
                                        <template v-if="widget.zero_count > 0"> · {{ widget.zero_count }} en
                                            0</template>
                                    </span>
                                </div>
                                <h4 class="text-sm font-bold text-gray-900 leading-snug">
                                    {{ widget.title }}
                                </h4>
                            </div>

                            <div v-if="widget.type === 'bar_chart' && widget.data.length > 0"
                                class="flex items-center gap-2 shrink-0 flex-wrap">

                                <div class="inline-flex p-0.5 bg-gray-100 rounded-lg border border-gray-200/80">
                                    <button type="button" @click="setChartMode(widget.question_id, 'pie')" :class="getChartMode(widget) === 'pie'
                                        ? 'bg-white text-indigo-600 shadow-sm'
                                        : 'text-gray-500 hover:text-gray-800'"
                                        class="px-2 py-1 rounded-md text-[11px] font-bold transition flex items-center gap-1"
                                        title="Ver como gráfico de torta">
                                        <span>🥧</span>
                                        <span>Torta</span>
                                    </button>
                                    <button type="button" @click="setChartMode(widget.question_id, 'bar')" :class="getChartMode(widget) === 'bar'
                                        ? 'bg-white text-indigo-600 shadow-sm'
                                        : 'text-gray-500 hover:text-gray-800'"
                                        class="px-2 py-1 rounded-md text-[11px] font-bold transition flex items-center gap-1"
                                        title="Ver como barras">
                                        <span>📊</span>
                                        <span>Barras</span>
                                    </button>
                                </div>

                                <input v-if="getChartMode(widget) === 'bar' && widget.data.length > 6"
                                    v-model="widgetSearch[widget.question_id]" type="text" placeholder="Filtrar..."
                                    class="w-36 sm:w-44 px-2.5 py-1 text-xs border border-gray-200 rounded-lg focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500" />
                            </div>
                        </div>

                        <div v-if="widget.data.length === 0"
                            class="py-6 text-center bg-gray-50/70 rounded-lg border border-dashed border-gray-200">
                            <p class="text-xs font-medium text-gray-400">
                                Sin respuestas registradas para este segmento.
                            </p>
                        </div>

                        <div v-else-if="widget.type === 'bar_chart' && getChartMode(widget) === 'pie'"
                            class="flex flex-col sm:flex-row items-center gap-6 py-2">

                            <div class="relative w-44 h-44 shrink-0">
                                <svg viewBox="0 0 100 100" class="w-full h-full overflow-visible">
                                    <circle cx="50" cy="50" r="36" fill="transparent" stroke="#F1F5F9"
                                        stroke-width="19" />
                                    <circle v-for="seg in getPieSegments(widget.data)" :key="seg.value" cx="50" cy="50"
                                        r="36" fill="transparent" transform="rotate(-90 50 50)" :stroke="seg.color"
                                        :stroke-width="Number(crossFilter.questionId) === Number(widget.question_id) && crossFilter.value === seg.value ? 23 : 19"
                                        :stroke-dasharray="seg.dashArray" :stroke-dashoffset="seg.dashOffset"
                                        class="cursor-pointer transition-all duration-300 hover:opacity-85"
                                        @click="toggleCrossFilter(widget.question_id, widget.title, seg.value, seg.label)">
                                        <title>{{ seg.label }}: {{ seg.count }} ({{ seg.percentage }}%)</title>
                                    </circle>

                                    <template v-for="seg in getPieSegments(widget.data)" :key="`lbl-${seg.value}`">
                                        <text v-if="seg.pct >= 6" :x="seg.labelX" :y="seg.labelY" text-anchor="middle"
                                            dominant-baseline="central" fill="#FFFFFF" font-size="7" font-weight="800"
                                            class="pointer-events-none select-none drop-shadow-[0_1px_1px_rgba(0,0,0,0.45)]">
                                            {{ seg.count }}
                                        </text>
                                    </template>
                                </svg>

                                <div
                                    class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                    <span class="text-lg font-black text-gray-900">
                                        {{widget.data.reduce((acc, i) => acc + Number(i.count || 0), 0)}}
                                    </span>
                                    <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">
                                        Total
                                    </span>
                                </div>
                            </div>

                            <div class="flex-1 w-full space-y-1.5 max-h-56 overflow-y-auto pr-1">
                                <button v-for="seg in getPieSegments(widget.data)" :key="seg.value" type="button"
                                    @click="toggleCrossFilter(widget.question_id, widget.title, seg.value, seg.label)"
                                    :class="Number(crossFilter.questionId) === Number(widget.question_id) && crossFilter.value === seg.value
                                        ? 'bg-indigo-50 border-indigo-400 ring-1 ring-indigo-400'
                                        : 'border-transparent hover:bg-gray-50'"
                                    class="w-full flex items-center justify-between gap-2 p-2 rounded-lg border text-left transition cursor-pointer">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-3 h-3 rounded-sm shrink-0"
                                            :style="{ backgroundColor: seg.color }"></span>
                                        <span class="text-xs font-medium text-gray-700 truncate" :title="seg.label">
                                            {{ seg.label }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-xs font-bold shrink-0">
                                        <span class="text-gray-900">{{ seg.percentage }}%</span>
                                        <span class="text-gray-400 font-normal">({{ seg.count }})</span>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <template v-else-if="widget.type === 'bar_chart'">
                            <div v-if="widget.data.length > 6"
                                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 max-h-80 overflow-y-auto pr-1">
                                <button v-for="(item, idx) in getFilteredWidgetData(widget)" :key="item.value"
                                    type="button"
                                    @click="toggleCrossFilter(widget.question_id, widget.title, item.value, item.label)"
                                    :class="Number(crossFilter.questionId) === Number(widget.question_id) && crossFilter.value === item.value
                                        ? 'border-indigo-600 bg-indigo-50 ring-1 ring-indigo-600'
                                        : 'border-gray-100 bg-gray-50/60 hover:bg-indigo-50/40 hover:border-indigo-200'"
                                    class="text-left p-2.5 rounded-lg border transition space-y-1.5 cursor-pointer">
                                    <div class="flex items-start justify-between gap-2 text-xs">
                                        <span class="font-semibold text-gray-800 line-clamp-1" :title="item.label">
                                            <span class="text-gray-400 font-normal mr-1">#{{ idx + 1 }}</span>{{
                                                item.label }}
                                        </span>
                                        <span class="font-black text-indigo-600 shrink-0">{{ item.percentage }}%</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 bg-gray-200/80 h-1.5 rounded-full overflow-hidden">
                                            <div class="bg-indigo-600 h-full rounded-full transition-all duration-500"
                                                :style="{ width: `${item.percentage}%` }"></div>
                                        </div>
                                        <span class="text-[11px] font-semibold text-gray-500 shrink-0">
                                            {{ item.count }}
                                        </span>
                                    </div>
                                </button>
                            </div>

                            <div v-else class="space-y-2.5 pt-1">
                                <button v-for="(item, idx) in widget.data" :key="item.value" type="button"
                                    @click="toggleCrossFilter(widget.question_id, widget.title, item.value, item.label)"
                                    :class="Number(crossFilter.questionId) === Number(widget.question_id) && crossFilter.value === item.value
                                        ? 'bg-indigo-50/90 border-indigo-500 ring-1 ring-indigo-500'
                                        : 'border-transparent hover:bg-gray-50'"
                                    class="w-full text-left p-2 rounded-lg border transition space-y-1 cursor-pointer">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-medium text-gray-700 truncate pr-2" :title="item.label">
                                            <span v-if="idx === 0"
                                                class="inline-block mr-1 text-[10px] font-bold px-1.5 py-0.2 bg-indigo-100 text-indigo-700 rounded">Top</span>
                                            {{ item.label }}
                                        </span>
                                        <div class="flex items-center gap-1.5 font-bold shrink-0">
                                            <span class="text-gray-900">{{ item.percentage }}%</span>
                                            <span class="text-gray-400 font-normal">({{ item.count }})</span>
                                        </div>
                                    </div>
                                    <div class="w-full bg-gray-100 h-2 rounded-full overflow-hidden">
                                        <div class="bg-indigo-600 h-full rounded-full transition-all duration-500"
                                            :style="{ width: `${item.percentage}%` }"></div>
                                    </div>
                                </button>
                            </div>
                        </template>

                        <div v-else-if="widget.type === 'text_feed'" class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            <div v-for="(text, idx) in widget.data" :key="idx"
                                class="p-2.5 rounded-lg bg-gray-50 text-xs text-gray-700 border border-gray-100 italic">
                                "{{ text }}"
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- MODAL DE PERSONALIZACIÓN DEL INFORME GERENCIAL (PDF) -->
        <div v-if="showExecutiveModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full overflow-hidden border border-slate-200">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Configurar Informe Gerencial (PDF)</h3>
                        <p class="text-xs text-slate-500">Personaliza el formato visual y selecciona las variables a
                            incluir</p>
                    </div>
                    <button type="button" @click="showExecutiveModal = false"
                        class="text-slate-400 hover:text-slate-600 text-xl font-bold leading-none cursor-pointer">
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
                    <!-- 1. Tipo de Gráfico -->
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-2">
                            1. Tipo de Gráfico Estadístico
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                :class="pdfChartStyle === 'bars' ? 'border-indigo-600 bg-indigo-50/70 text-indigo-950 ring-1 ring-indigo-600' : 'border-slate-200 hover:bg-slate-50 text-slate-700'"
                                class="border rounded-xl p-3.5 cursor-pointer flex items-center gap-3 transition">
                                <input type="radio" v-model="pdfChartStyle" value="bars"
                                    class="text-indigo-600 focus:ring-indigo-500" />
                                <div>
                                    <div class="font-bold text-xs sm:text-sm">📊 Gráfico de Barras</div>
                                    <div class="text-[11px] text-slate-500">Barras horizontales comparativas</div>
                                </div>
                            </label>

                            <label
                                :class="pdfChartStyle === 'pie' ? 'border-indigo-600 bg-indigo-50/70 text-indigo-950 ring-1 ring-indigo-600' : 'border-slate-200 hover:bg-slate-50 text-slate-700'"
                                class="border rounded-xl p-3.5 cursor-pointer flex items-center gap-3 transition">
                                <input type="radio" v-model="pdfChartStyle" value="pie"
                                    class="text-indigo-600 focus:ring-indigo-500" />
                                <div>
                                    <div class="font-bold text-xs sm:text-sm">🥧 Gráfico de Torta</div>
                                    <div class="text-[11px] text-slate-500">Distribución porcentual circular</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- 2. Filtro de Calidad -->
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" v-model="pdfOnlyValid"
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                            <span class="text-xs sm:text-sm font-semibold text-slate-700">
                                Incluir únicamente registros validados (excluir alertas de velocidad)
                            </span>
                        </label>
                    </div>

                    <!-- 3. Selección de Preguntas -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                                2. Preguntas incluidas ({{ selectedPdfQuestionIds.length }} de {{
                                    availablePdfQuestions.length
                                }})
                            </label>
                            <button type="button" @click="toggleAllPdfQuestions"
                                class="text-xs font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                {{ allPdfQuestionsSelected ? 'Deseleccionar todas' : 'Seleccionar todas' }}
                            </button>
                        </div>

                        <div v-if="availablePdfQuestions.length === 0"
                            class="p-4 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                            Cargando listado de preguntas de la encuesta...
                        </div>

                        <div v-else
                            class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-60 overflow-y-auto">
                            <label v-for="q in availablePdfQuestions" :key="q.id"
                                class="flex items-start gap-3 p-3 hover:bg-slate-50 cursor-pointer transition">
                                <input type="checkbox" :value="q.id" v-model="selectedPdfQuestionIds"
                                    class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <span class="text-xs sm:text-sm text-slate-700 leading-snug">
                                    <strong class="text-slate-900">P{{ q.number }}.</strong> {{ q.title }}
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
                    <button type="button" @click="showExecutiveModal = false"
                        class="px-4 py-2 text-xs font-bold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" @click="downloadExecutivePdf" :disabled="selectedPdfQuestionIds.length === 0"
                        class="px-4 py-2 text-xs font-bold text-white bg-slate-900 rounded-lg hover:bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5 cursor-pointer">
                        <span>📑</span>
                        <span>Generar PDF Gerencial</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
.leaflet-popup-content-wrapper {
    border-radius: 8px;
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
}
</style>