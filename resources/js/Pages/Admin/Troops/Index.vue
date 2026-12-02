<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    troops: Object,
    coordinators: Array,
    surveyors: Array,
});

// Modal y Formulario para dar de alta usuarios rápidos (Coordinadores / Encuestadores)
const showUserModal = ref(false);
const formUser = useForm({
    name: '',
    email: '',
    password: '',
    role: 'Encuestador',
});

const submitUser = () => {
    formUser.post(route('admin.troops.users.store'), {
        onSuccess: () => {
            formUser.reset();
            showUserModal.value = false;
        },
    });
};

// Modal y Formulario para crear Tropas
const showTroopModal = ref(false);
const formTroop = useForm({
    name: '',
    description: '',
    coordinator_id: '',
    surveyor_ids: [],
});

const submitTroop = () => {
    formTroop.post(route('admin.troops.store'), {
        onSuccess: () => {
            formTroop.reset();
            showTroopModal.value = false;
        },
    });
};
</script>

<template>

    <Head title="Tropas y Personal de Campo" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-800 dark:text-gray-100">
                        Tropas y Despliegue de Campo
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Estructura cuadrillas de trabajo, asigna coordinadores y recluta encuestadores.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button @click="showUserModal = true"
                        class="px-3 py-2 text-xs font-semibold rounded-lg bg-slate-700 text-white hover:bg-slate-600 transition">
                        + Crear Personal (Usuario)
                    </button>
                    <button @click="showTroopModal = true"
                        class="px-3 py-2 text-xs font-semibold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition">
                        + Nueva Tropa / Cuadrilla
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Listado de Tropas Activas -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div v-for="troop in troops.data" :key="troop.id"
                    class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between">
                            <h3 class="font-bold text-base text-gray-900 dark:text-gray-100">
                                🚩 {{ troop.name }}
                            </h3>
                            <span
                                class="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 uppercase">
                                {{ troop.is_active ? 'Activa' : 'Inactiva' }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 mb-4">
                            {{ troop.description || 'Sin observaciones de zona.' }}
                        </p>

                        <!-- Líder Coordinador -->
                        <div class="bg-gray-50 dark:bg-gray-700/40 p-2.5 rounded-lg mb-3">
                            <span class="text-[10px] font-bold uppercase text-indigo-600 dark:text-indigo-400 block">
                                Coordinador Líder:
                            </span>
                            <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                {{ troop.coordinator ? troop.coordinator.name : 'Sin coordinador asignado' }}
                            </span>
                        </div>

                        <!-- Encuestadores asignados -->
                        <div>
                            <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">
                                Encuestadores ({{ troop.surveyors_count }}):
                            </span>
                            <div class="flex flex-wrap gap-1 max-h-24 overflow-y-auto">
                                <span v-for="srv in troop.surveyors" :key="srv.id"
                                    class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-[11px] text-gray-700 dark:text-gray-300">
                                    {{ srv.name }}
                                </span>
                                <span v-if="troop.surveyors.length === 0" class="text-xs text-gray-400 italic">
                                    No hay encuestadores vinculados
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="!troops.data || troops.data.length === 0"
                    class="col-span-full p-8 text-center bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-400">
                    No has estructurado ninguna tropa todavía. Pulsa "+ Nueva Tropa" para comenzar.
                </div>
            </div>

            <!-- MODAL 1: Crear Usuario Rápido -->
            <div v-if="showUserModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
                <div
                    class="bg-white dark:bg-gray-800 rounded-xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-700">
                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-4">
                        Crear Nuevo Miembro del Equipo
                    </h3>
                    <form @submit.prevent="submitUser" class="space-y-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Nombre
                                Completo</label>
                            <input v-model="formUser.name" type="text" required
                                class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200" />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Correo
                                Electrónico</label>
                            <input v-model="formUser.email" type="email" required
                                class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200" />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Contraseña
                                de
                                Acceso</label>
                            <input v-model="formUser.password" type="password" required
                                class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Rol a
                                Asignar</label>
                            <select v-model="formUser.role"
                                class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">
                                <option value="Coordinador">Coordinador</option>
                                <option value="Encuestador">Encuestador</option>
                            </select>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="showUserModal = false"
                                class="px-3 py-2 text-xs font-semibold rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                Cancelar
                            </button>
                            <button type="submit" :disabled="formUser.processing"
                                class="px-3 py-2 text-xs font-bold rounded-lg bg-indigo-600 text-white">
                                Guardar Usuario
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL 2: Crear Tropa -->
            <div v-if="showTroopModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
                <div
                    class="bg-white dark:bg-gray-800 rounded-xl max-w-lg w-full p-6 shadow-xl border border-gray-200 dark:border-gray-700">
                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-4">
                        Crear Nueva Tropa / Cuadrilla
                    </h3>
                    <form @submit.prevent="submitTroop" class="space-y-4">
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Nombre
                                de la
                                Tropa</label>
                            <input v-model="formTroop.name" placeholder="Ej: Tropa Localidad Norte" type="text" required
                                class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Zona
                                /
                                Descripción</label>
                            <textarea v-model="formTroop.description" rows="2"
                                class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200"></textarea>
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Coordinador
                                a
                                Cargo</label>
                            <select v-model="formTroop.coordinator_id" required
                                class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200">
                                <option value="">Selecciona el coordinador responsable</option>
                                <option v-for="c in coordinators" :key="c.id" :value="c.id">
                                    {{ c.name }} ({{ c.email }})
                                </option>
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-gray-600 dark:text-gray-300 uppercase mb-1">Encuestadores
                                de la Tropa</label>
                            <div
                                class="max-h-40 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-lg p-2 space-y-1.5">
                                <label v-for="s in surveyors" :key="s.id"
                                    class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                                    <input type="checkbox" :value="s.id" v-model="formTroop.surveyor_ids"
                                        class="rounded border-gray-300 text-indigo-600" />
                                    <span>{{ s.name }} ({{ s.email }})</span>
                                </label>
                                <div v-if="surveyors.length === 0" class="text-xs text-gray-400">
                                    No hay encuestadores creados. Puedes crearlos con el botón "+ Crear Personal".
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="showTroopModal = false"
                                class="px-3 py-2 text-xs font-semibold rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                Cancelar
                            </button>
                            <button type="submit" :disabled="formTroop.processing"
                                class="px-3 py-2 text-xs font-bold rounded-lg bg-indigo-600 text-white">
                                Guardar Tropa
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>