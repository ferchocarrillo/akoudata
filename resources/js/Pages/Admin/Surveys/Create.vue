<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const form = useForm({
    title: '',
    description: '',
    target_responses: 500,
    surveys_per_sheet: 20,
    min_duration_seconds: 60,
    min_interval_seconds: 30,
    requires_gps: true,
    is_active: true,
})

const submit = () => {
    form.post(route('admin.surveys.store'))
}
</script>

<template>
    <AuthenticatedLayout title="Crear Campaña / Encuesta">
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                        Nueva Campaña / Encuesta
                    </h2>
                    <p class="text-xs text-gray-500 mt-1">
                        Fábrica de Encuestas: configure los parámetros base y la activación de analítica en campo.
                    </p>
                </div>
                <Link :href="route('admin.surveys.index')"
                    class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                    ← Volver al listado
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <form @submit.prevent="submit"
                    class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="p-6 space-y-6">

                        <!-- 1. Identificación del Estudio -->
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 mb-3">
                                1. Identificación del Estudio
                            </h3>
                            <div class="space-y-4">
                                <div>
                                    <label for="title" class="block text-sm font-semibold text-gray-700 mb-1">
                                        Título de la Encuesta o Campaña *
                                    </label>
                                    <input id="title" v-model="form.title" type="text" required
                                        placeholder="Ej: Diagnóstico Territorial de Necesidades - Madrid"
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm shadow-sm" />
                                    <p v-if="form.errors.title" class="text-red-500 text-xs mt-1">{{ form.errors.title
                                        }}</p>
                                </div>

                                <div>
                                    <label for="description" class="block text-sm font-semibold text-gray-700 mb-1">
                                        Descripción / Propósito del Levantamiento
                                    </label>
                                    <textarea id="description" v-model="form.description" rows="3"
                                        placeholder="Mapeo detallado de problemáticas prioritarias, seguridad, servicios e infraestructura..."
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm shadow-sm"></textarea>
                                    <p v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{
                                        form.errors.description }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-100"></div>

                        <!-- 2. Parámetros Operativos de Campo y Planilla -->
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 mb-3">
                                2. Parámetros Operativos y Cuotas
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="target_responses"
                                        class="block text-xs font-semibold text-gray-600 mb-1">
                                        Meta Total de Encuestas
                                    </label>
                                    <input id="target_responses" v-model.number="form.target_responses" type="number"
                                        min="1"
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm shadow-sm" />
                                    <p class="text-[11px] text-gray-400 mt-1">Universo proyectado de respuestas.</p>
                                </div>

                                <div>
                                    <label for="surveys_per_sheet"
                                        class="block text-xs font-semibold text-gray-600 mb-1">
                                        Renglones por Planilla Física / QR
                                    </label>
                                    <input id="surveys_per_sheet" v-model.number="form.surveys_per_sheet" type="number"
                                        min="1" max="100"
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm shadow-sm" />
                                    <p class="text-[11px] text-gray-400 mt-1">Capacidad de encuestas por cada hoja
                                        impresa.</p>
                                </div>

                                <div>
                                    <label for="min_duration_seconds"
                                        class="block text-xs font-semibold text-gray-600 mb-1">
                                        Duración Mínima por Renglón (segundos)
                                    </label>
                                    <input id="min_duration_seconds" v-model.number="form.min_duration_seconds"
                                        type="number" min="0"
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm shadow-sm" />
                                    <p class="text-[11px] text-gray-400 mt-1">Para detección de anomalías por llenado
                                        acelerado.
                                    </p>
                                </div>

                                <div>
                                    <label for="min_interval_seconds"
                                        class="block text-xs font-semibold text-gray-600 mb-1">
                                        Intervalo Mínimo entre Encuestas (segundos)
                                    </label>
                                    <input id="min_interval_seconds" v-model.number="form.min_interval_seconds"
                                        type="number" min="0"
                                        class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm shadow-sm" />
                                    <p class="text-[11px] text-gray-400 mt-1">Tiempo de descanso o abordaje entre
                                        encuestados.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-100"></div>

                        <!-- 3. Módulo de Geolocalización y Mapa de Calor (Desacoplado) -->
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 mb-3">
                                3. Telemetría y Mapa de Calor Territorial
                            </h3>
                            <div class="p-4 rounded-xl border transition"
                                :class="form.requires_gps ? 'bg-indigo-50/40 border-indigo-200' : 'bg-gray-50 border-gray-200'">
                                <label class="flex items-start cursor-pointer">
                                    <input type="checkbox" v-model="form.requires_gps"
                                        class="mt-1 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" />
                                    <div class="ml-3">
                                        <span class="text-sm font-bold text-gray-800">
                                            Habilitar Auditoría GPS y Mapa de Calor
                                        </span>
                                        <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                                            Active esta opción para estudios presenciales en terreno. La aplicación
                                            móvil
                                            exigirá coordenadas GPS por cada renglón diligenciado y se activará la
                                            consola
                                            interactiva de calor en el panel de resultados.
                                        </p>
                                        <p v-if="!form.requires_gps" class="text-xs text-amber-600 font-medium mt-1">
                                            Modo sin GPS seleccionado: Útil para encuestas telefónicas, web o de clima
                                            interno.
                                            El mapa de calor no se mostrará en el dashboard.
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="border-t border-gray-100"></div>

                        <!-- 4. Estado Inicial -->
                        <div>
                            <label class="flex items-center cursor-pointer">
                                <input type="checkbox" v-model="form.is_active"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer" />
                                <span class="ml-2 text-sm font-medium text-gray-700">
                                    Publicar campaña inmediatamente (disponible en la app móvil para encuestadores
                                    asignados)
                                </span>
                            </label>
                        </div>

                    </div>

                    <!-- Pie y Acciones -->
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
                        <span class="text-xs text-gray-500">
                            * Las preguntas, opciones y tropas se configuran en el siguiente paso.
                        </span>
                        <div class="flex items-center space-x-3">
                            <Link :href="route('admin.surveys.index')"
                                class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-white transition">
                                Cancelar
                            </Link>
                            <button type="submit" :disabled="form.processing"
                                class="inline-flex items-center px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                                <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                                    fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4">
                                    </circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                {{ form.processing ? 'Creando campaña...' : 'Continuar al Centro de Mando →' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>