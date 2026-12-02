<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    survey: Object,
    sheets: Object,
    surveyors: Array,
    filters: Object,
});

const period = ref(props.filters.period || 'month');
const selectedDate = ref(props.filters.date || new Date().toISOString().slice(0, 10));
const selectedSurveyor = ref(props.filters.surveyor_id || '');

const applyFilters = () => {
    router.get(
        route('admin.surveys.audit.payroll', props.survey.id),
        {
            period: period.value,
            date: selectedDate.value,
            surveyor_id: selectedSurveyor.value,
        },
        { preserveState: true, replace: true }
    );
};

watch([period, selectedDate, selectedSurveyor], () => {
    applyFilters();
});
</script>

<template>

    <Head :title="`Control de Gestión y Nómina - ${survey.title}`" />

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
                            Liquidación de Planillas y Nómina: {{ survey.title }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-gray-400 mt-1">
                            Auditoría de firmas físicas vs encuestas sincronizadas, cálculo de jornadas y emisión de
                            actas.
                        </p>
                    </div>
                </div>

                <!-- Grupo Unificado de Navegación y Exportación -->
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80">
                        <Link :href="route('admin.surveys.analytics', survey.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-slate-700 hover:bg-white hover:text-sky-600 hover:shadow-sm transition">
                            <span>📊</span>
                            <span>Resultados</span>
                        </Link>

                        <div class="h-4 w-px bg-slate-300/80 mx-0.5"></div>

                        <Link :href="route('admin.surveys.audit.dashboard', survey.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-slate-700 hover:bg-white hover:text-emerald-600 hover:shadow-sm transition">
                            <span>🛡️</span>
                            <span>Auditoría</span>
                        </Link>
                    </div>

                    <a :href="route('admin.surveys.export.payroll', survey.id)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm transition">
                        <span>📥</span>
                        <span>Exportar Nómina Excel</span>
                    </a>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Filtros: Período, Fecha y Encuestador -->
            <div
                class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-wrap items-center gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Período</label>
                    <div class="flex rounded-lg bg-gray-100 dark:bg-gray-700 p-0.5">
                        <button
                            v-for="p in [{ key: 'day', label: 'Día' }, { key: 'week', label: 'Semana' }, { key: 'month', label: 'Mes' }]"
                            :key="p.key" type="button" @click="period = p.key" :class="[
                                'px-3 py-1.5 text-xs font-bold rounded-md transition',
                                period === p.key ? 'bg-indigo-600 text-white shadow' : 'text-gray-600 dark:text-gray-300 hover:text-black'
                            ]">
                            {{ p.label }}
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Fecha de Referencia</label>
                    <input type="date" v-model="selectedDate"
                        class="text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Encuestador</label>
                    <select v-model="selectedSurveyor"
                        class="text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 min-w-[200px]">
                        <option value="">Todos los encuestadores</option>
                        <option v-for="s in surveyors" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- Listado de Planillas Físicas/Digitales -->
            <div
                class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr
                                class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 text-gray-500 dark:text-gray-400 uppercase font-semibold">
                                <th class="p-3.5">Código Planilla</th>
                                <th class="p-3.5">Encuestador</th>
                                <th class="p-3.5">Estado</th>
                                <th class="p-3.5">Apertura / Cierre</th>
                                <th class="p-3.5 text-center">Físico</th>
                                <th class="p-3.5 text-center">Digital</th>
                                <th class="p-3.5 text-center">Consistencia</th>
                                <th class="p-3.5 text-center">Alertas</th>
                                <th class="p-3.5 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr v-for="sheet in sheets.data" :key="sheet.id"
                                class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                <td class="p-3.5 font-bold text-gray-900 dark:text-gray-100">
                                    {{ sheet.code }}
                                </td>
                                <td class="p-3.5 text-gray-700 dark:text-gray-300">
                                    {{ sheet.surveyor?.name ?? 'Sin asignar' }}
                                </td>
                                <td class="p-3.5">
                                    <span :class="[
                                        'px-2 py-0.5 rounded text-[10px] font-extrabold uppercase',
                                        sheet.status === 'closed' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' :
                                            sheet.status === 'opened' ? 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' : 'bg-gray-100 text-gray-800'
                                    ]">
                                        {{ sheet.status }}
                                    </span>
                                </td>
                                <td class="p-3.5 text-gray-500 dark:text-gray-400">
                                    <div>Ini: {{ sheet.opened_at ?? 'No abierta' }}</div>
                                    <div>Fin: {{ sheet.closed_at ?? 'En campo' }}</div>
                                </td>
                                <td class="p-3.5 text-center font-bold text-gray-900 dark:text-gray-100">
                                    {{ sheet.reported_surveys_count }}
                                </td>
                                <td class="p-3.5 text-center font-bold text-gray-900 dark:text-gray-100">
                                    {{ sheet.responses_count }}
                                </td>
                                <td class="p-3.5 text-center">
                                    <span
                                        v-if="sheet.status === 'closed' && sheet.reported_surveys_count === sheet.responses_count"
                                        class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        Conforme
                                    </span>
                                    <span v-else-if="sheet.status === 'closed'"
                                        class="px-2 py-0.5 text-[10px] font-bold rounded bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300">
                                        Diferencia ({{ Math.abs(sheet.reported_surveys_count - sheet.responses_count)
                                        }})
                                    </span>
                                    <span v-else class="text-gray-400">-</span>
                                </td>
                                <td class="p-3.5 text-center">
                                    <span v-if="sheet.flagged_count > 0"
                                        class="px-2 py-0.5 text-[10px] font-bold rounded bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300">
                                        {{ sheet.flagged_count }}
                                    </span>
                                    <span v-else class="text-gray-400">0</span>
                                </td>
                                <td class="p-3.5 text-right">
                                    <a :href="route('admin.sheets.pdf', sheet.id)" target="_blank"
                                        class="inline-block px-2.5 py-1 text-xs font-semibold rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 transition">
                                        Acta PDF
                                    </a>
                                </td>
                            </tr>
                            <tr v-if="!sheets.data || sheets.data.length === 0">
                                <td colspan="9" class="p-6 text-center text-gray-400">
                                    No se encontraron registros de planillas para los filtros seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>