<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    surveys: [Array, Object],
});

// Normalización: soporta tanto array plano get() como objeto paginado .data
const surveyList = computed(() => {
    if (Array.isArray(props.surveys)) {
        return props.surveys;
    }
    return props.surveys?.data || [];
});

// Buscador reactivo en el cliente
const searchQuery = ref('');

const filteredSurveys = computed(() => {
    if (!searchQuery.value.trim()) {
        return surveyList.value;
    }
    const q = searchQuery.value.toLowerCase().trim();
    return surveyList.value.filter(s =>
        (s.title && s.title.toLowerCase().includes(q)) ||
        (s.slug && s.slug.toLowerCase().includes(q))
    );
});
</script>

<template>

    <Head title="Gestión de Encuestas" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                        Gestión de Encuestas y Campañas
                    </h1>
                    <p class="text-xs text-slate-600 mt-1">
                        Control central de cuestionarios, tropas territoriales, emisión de planillas y auditoría.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Link :href="route('admin.surveys.create')"
                        class="px-4 py-2 text-xs font-bold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm transition cursor-pointer">
                        + Nueva Campaña
                    </Link>
                </div>
            </div>
        </template>

        <div class="space-y-5">
            <!-- Barra de búsqueda y métricas rápidas -->
            <div
                class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="w-full sm:w-80">
                    <input v-model="searchQuery" type="text" placeholder="Buscar por título o código slug..."
                        class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                </div>
                <div class="text-xs text-slate-500 font-semibold flex items-center gap-2">
                    <span>Total de campañas:</span>
                    <span class="px-2 py-0.5 bg-slate-100 text-slate-800 rounded font-bold">{{ filteredSurveys.length
                        }}</span>
                </div>
            </div>

            <!-- Tabla de Campañas -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr
                                class="border-b border-slate-200 bg-slate-50 text-slate-600 uppercase font-bold tracking-wider text-[11px]">
                                <th class="p-4">Campaña / Encuesta</th>
                                <th class="p-4">Estado</th>
                                <th class="p-4">Meta Tomas</th>
                                <th class="p-4">Planillas</th>
                                <th class="p-4">Antifraude</th>
                                <th class="p-4 text-right">Acciones Operativas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="survey in filteredSurveys" :key="survey.id" class="hover:bg-slate-50 transition">
                                <td class="p-4">
                                    <div class="font-bold text-slate-900 text-sm">
                                        {{ survey.title }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                        {{ survey.slug }}
                                    </div>
                                </td>

                                <td class="p-4">
                                    <span class="px-2 py-0.5 text-[10px] font-extrabold uppercase rounded"
                                        :class="survey.status === 'published' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'">
                                        {{ survey.status === 'published' ? 'Activa' : 'Borrador' }}
                                    </span>
                                </td>

                                <td class="p-4 font-semibold text-slate-700">
                                    {{ survey.target_responses ? `${survey.target_responses} tomas` : 'Sin meta' }}
                                </td>

                                <td class="p-4 text-slate-600">
                                    <span class="font-semibold text-slate-800">{{ survey.surveys_per_sheet || 10
                                        }}</span> por
                                    hoja
                                    <span v-if="survey.sheets_count !== undefined"
                                        class="text-[11px] text-slate-400 block">
                                        ({{ survey.sheets_count }} emitidas)
                                    </span>
                                </td>

                                <td class="p-4">
                                    <div class="space-y-0.5">
                                        <div class="text-[11px] text-slate-600">
                                            GPS:
                                            <span
                                                :class="survey.requires_gps ? 'text-emerald-600 font-bold' : 'text-slate-400'">
                                                {{ survey.requires_gps ? 'Requerido' : 'Opcional' }}
                                            </span>
                                        </div>
                                        <div class="text-[10px] text-slate-500">
                                            Min: {{ survey.min_duration_seconds ? `${survey.min_duration_seconds}s` :
                                            'Sin límite' }}
                                        </div>
                                    </div>
                                </td>

                                <td class="p-4 text-right space-x-2">
                                    <Link :href="route('admin.surveys.show', survey.id)"
                                        class="px-2.5 py-1.5 text-xs font-bold rounded bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition inline-block cursor-pointer">
                                        ⚙️ Centro de Mando
                                    </Link>
                                    <Link :href="route('admin.surveys.audit.dashboard', survey.id)"
                                        class="px-2.5 py-1.5 text-xs font-bold rounded bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition inline-block cursor-pointer">
                                        Auditoría & Mapa
                                    </Link>
                                    <Link :href="route('admin.surveys.audit.payroll', survey.id)"
                                        class="px-2.5 py-1.5 text-xs font-bold rounded bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition inline-block cursor-pointer">
                                        Nómina
                                    </Link>
                                </td>
                            </tr>

                            <tr v-if="filteredSurveys.length === 0">
                                <td colspan="6" class="p-8 text-center text-slate-400">
                                    No se encontraron encuestas registradas o que coincidan con la búsqueda.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>