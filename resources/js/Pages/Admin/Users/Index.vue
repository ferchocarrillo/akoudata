<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    users: Object,
    roles: Array,
    surveys: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', role: '', survey_id: '', per_page: 15 }),
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id);

const showCreateModal = ref(false);
const editingUser = ref(null);

// Filtros y paginación
const search = ref(props.filters.search || '');
const selectedRole = ref(props.filters.role || '');
const selectedSurvey = ref(props.filters.survey_id || '');
const perPage = ref(Number(props.filters.per_page) || 15);

// Selección múltiple para eliminación masiva
const selectedIds = ref([]);

const isProtectedUser = (user) => {
    if (user.id === currentUserId.value) return true;
    return (user.roles || []).some(r => r.name === 'Super Administrador');
};

const selectableUsersOnPage = computed(() => {
    return (props.users?.data || []).filter(u => !isProtectedUser(u));
});

const allPageSelected = computed(() => {
    if (selectableUsersOnPage.value.length === 0) return false;
    return selectableUsersOnPage.value.every(u => selectedIds.value.includes(u.id));
});

const toggleSelectAllPage = () => {
    if (allPageSelected.value) {
        const pageIds = selectableUsersOnPage.value.map(u => u.id);
        selectedIds.value = selectedIds.value.filter(id => !pageIds.includes(id));
    } else {
        const newIds = selectableUsersOnPage.value
            .map(u => u.id)
            .filter(id => !selectedIds.value.includes(id));
        selectedIds.value = [...selectedIds.value, ...newIds];
    }
};

const bulkDelete = () => {
    if (selectedIds.value.length === 0) return;

    if (confirm(`¿Estás seguro de eliminar los ${selectedIds.value.length} usuarios seleccionados? Esta acción no se puede deshacer.`)) {
        router.delete(route('admin.users.bulk-destroy'), {
            data: { ids: selectedIds.value },
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
            },
        });
    }
};

let searchTimeout = null;
const applyFilters = () => {
    selectedIds.value = [];
    router.get(
        route('admin.users.index'),
        {
            search: search.value || undefined,
            role: selectedRole.value || undefined,
            survey_id: selectedSurvey.value || undefined,
            per_page: perPage.value !== 15 ? perPage.value : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
});

watch([selectedRole, selectedSurvey, perPage], () => {
    applyFilters();
});

const clearFilters = () => {
    search.value = '';
    selectedRole.value = '';
    selectedSurvey.value = '';
    perPage.value = 15;
    applyFilters();
};

const getRowIndex = (idx) => {
    const from = props.users?.from ?? 1;
    return from + idx;
};

// Formulario para crear o editar usuario
const form = useForm({
    name: '',
    email: '',
    password: '',
    role: '',
});

const openCreateModal = () => {
    editingUser.value = null;
    form.reset();
    showCreateModal.value = true;
};

const openEditModal = (user) => {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.roles[0]?.name || '';
    showCreateModal.value = true;
};

const submit = () => {
    if (editingUser.value) {
        form.put(route('admin.users.update', editingUser.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                showCreateModal.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('admin.users.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showCreateModal.value = false;
                form.reset();
            },
        });
    }
};

const deleteUser = (id) => {
    if (confirm('¿Estás seguro de eliminar este usuario?')) {
        router.delete(route('admin.users.destroy', id), {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = selectedIds.value.filter(item => item !== id);
            },
        });
    }
};
</script>

<template>

    <Head title="Gestión de Usuarios" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-slate-900 leading-tight">
                        👥 Gestión de Usuarios del Sistema
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Administración de cuentas, coordinadores y tropas de encuestadores.
                    </p>
                </div>

                <button @click="openCreateModal"
                    class="inline-flex items-center justify-center gap-1.5 bg-slate-900 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-slate-800 shadow-sm transition shrink-0">
                    <span>+</span>
                    <span>Nuevo Usuario</span>
                </button>
            </div>
        </template>

        <div class="py-6 space-y-4 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Barra de Búsqueda, Filtro por Campaña, Rol y Tamaño de Página -->
            <div
                class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                    <!-- Buscador -->
                    <div class="relative">
                        <input v-model="search" type="text" placeholder="Buscar por nombre o correo..."
                            class="w-full pl-9 pr-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" />
                        <span class="absolute left-3 top-2.5 text-slate-400 text-xs">🔍</span>
                    </div>

                    <!-- Filtro por Campaña -->
                    <select v-model="selectedSurvey"
                        class="text-xs border border-slate-300 rounded-lg py-2 px-3 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">Todas las campañas</option>
                        <option v-for="survey in surveys" :key="survey.id" :value="survey.id">
                            📋 {{ survey.title }}
                        </option>
                    </select>

                    <!-- Filtro por Rol -->
                    <select v-model="selectedRole"
                        class="text-xs border border-slate-300 rounded-lg py-2 px-3 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">Todos los roles</option>
                        <option v-for="role in roles" :key="role.id" :value="role.name">
                            {{ role.name }}
                        </option>
                    </select>
                </div>

                <div class="flex items-center justify-between lg:justify-end gap-2">
                    <button v-if="search || selectedRole || selectedSurvey" type="button" @click="clearFilters"
                        class="px-3 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                        Limpiar filtros
                    </button>

                    <div class="flex items-center gap-1.5">
                        <label class="text-xs text-slate-500 font-medium">Mostrar:</label>
                        <select v-model="perPage"
                            class="text-xs border border-slate-300 rounded-lg py-1.5 px-2.5 font-semibold text-slate-700 focus:ring-indigo-500 focus:border-indigo-500">
                            <option :value="15">15</option>
                            <option :value="30">30</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Barra de Acción Masiva (aparece al marcar al menos 1 usuario) -->
            <div v-if="selectedIds.length > 0"
                class="bg-rose-50 border border-rose-200 px-4 py-3 rounded-xl flex flex-wrap items-center justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-2 text-xs font-bold text-rose-900">
                    <span class="px-2 py-0.5 rounded-md bg-rose-600 text-white">{{ selectedIds.length }}</span>
                    <span>usuario(s) seleccionado(s)</span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="selectedIds = []"
                        class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition">
                        Deseleccionar
                    </button>

                    <button type="button" @click="bulkDelete"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-xs transition">
                        <span>🗑️</span>
                        <span>Eliminar Seleccionados</span>
                    </button>
                </div>
            </div>

            <!-- Tabla de Usuarios -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead>
                            <tr
                                class="bg-slate-50 text-left text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="px-4 py-3.5 w-10 text-center">
                                    <input type="checkbox" :checked="allPageSelected"
                                        :disabled="selectableUsersOnPage.length === 0" @change="toggleSelectAllPage"
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-40"
                                        title="Seleccionar todos en esta página" />
                                </th>
                                <th class="px-3 py-3.5 w-12 text-center">#</th>
                                <th class="px-6 py-3.5">Nombre</th>
                                <th class="px-6 py-3.5">Correo Electrónico</th>
                                <th class="px-6 py-3.5">Rol Asignado</th>
                                <th class="px-6 py-3.5 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="(user, idx) in users.data" :key="user.id"
                                :class="selectedIds.includes(user.id) ? 'bg-rose-50/40' : 'hover:bg-slate-50/80'"
                                class="transition">
                                <td class="px-4 py-3.5 text-center">
                                    <input type="checkbox" :value="user.id" v-model="selectedIds"
                                        :disabled="isProtectedUser(user)"
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:opacity-30 disabled:cursor-not-allowed"
                                        :title="isProtectedUser(user) ? 'Usuario protegido' : 'Seleccionar usuario'" />
                                </td>
                                <td class="px-3 py-3.5 text-center font-mono text-xs font-semibold text-slate-400">
                                    {{ getRowIndex(idx) }}
                                </td>
                                <td class="px-6 py-3.5 font-semibold text-slate-900">
                                    {{ user.name }}
                                    <span v-if="user.id === currentUserId"
                                        class="ml-1.5 text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-200 text-slate-700">
                                        Tú
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500 text-xs">{{ user.email }}</td>
                                <td class="px-6 py-3.5">
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                        {{user.roles.map(r => r.name).join(', ') || 'Sin Rol'}}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right space-x-3 whitespace-nowrap">
                                    <button @click="openEditModal(user)"
                                        class="text-indigo-600 hover:text-indigo-800 hover:underline text-xs font-bold">
                                        Editar
                                    </button>
                                    <button v-if="!isProtectedUser(user)" @click="deleteUser(user.id)"
                                        class="text-red-600 hover:text-red-800 hover:underline text-xs font-bold">
                                        Eliminar
                                    </button>
                                </td>
                            </tr>

                            <tr v-if="!users.data || users.data.length === 0">
                                <td colspan="6" class="px-6 py-10 text-center text-xs text-slate-400">
                                    No se encontraron usuarios con los criterios seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pie de Paginación -->
                <div v-if="users.total > 0"
                    class="px-6 py-4 bg-slate-50/70 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <p class="text-xs text-slate-500">
                        Mostrando <strong class="text-slate-800">{{ users.from }}</strong> a
                        <strong class="text-slate-800">{{ users.to }}</strong> de
                        <strong class="text-slate-800">{{ users.total }}</strong> usuarios
                    </p>

                    <nav v-if="users.last_page > 1" class="inline-flex flex-wrap items-center gap-1">
                        <template v-for="(link, k) in users.links" :key="k">
                            <span v-if="!link.url" v-html="link.label"
                                class="px-3 py-1.5 text-xs rounded-lg text-slate-400 bg-white border border-slate-200 select-none" />
                            <Link v-else :href="link.url" v-html="link.label" preserve-scroll preserve-state :class="link.active
                                ? 'bg-slate-900 text-white border-slate-900 font-bold shadow-xs'
                                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'"
                                class="px-3 py-1.5 text-xs rounded-lg border transition" />
                        </template>
                    </nav>
                </div>
            </div>

            <!-- Modal para Crear / Editar Usuario -->
            <div v-if="showCreateModal"
                class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center z-50 p-4">
                <div class="bg-white p-6 rounded-2xl max-w-md w-full space-y-4 shadow-xl border border-slate-200">
                    <h3 class="font-bold text-lg text-slate-900">{{ editingUser ? 'Editar Usuario' : 'Crear Nuevo Usuario' }}
                    </h3>

                    <form @submit.prevent="submit" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nombre Completo</label>
                            <input type="text" v-model="form.name"
                                class="block w-full border-slate-300 rounded-lg shadow-sm text-sm" required />
                            <div v-if="form.errors.name" class="text-red-600 text-xs mt-1">{{ form.errors.name }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Correo
                                Electrónico</label>
                            <input type="email" v-model="form.email"
                                class="block w-full border-slate-300 rounded-lg shadow-sm text-sm" required />
                            <div v-if="form.errors.email" class="text-red-600 text-xs mt-1">{{ form.errors.email }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">
                                Contraseña {{ editingUser ? '(En blanco para mantener la actual)' : '' }}
                            </label>
                            <input type="password" v-model="form.password"
                                class="block w-full border-slate-300 rounded-lg shadow-sm text-sm"
                                :required="!editingUser" />
                            <div v-if="form.errors.password" class="text-red-600 text-xs mt-1">{{ form.errors.password
                                }}</div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Rol del Sistema</label>
                            <select v-model="form.role"
                                class="block w-full border-slate-300 rounded-lg shadow-sm text-sm" required>
                                <option value="" disabled>Selecciona un rol</option>
                                <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
                            </select>
                            <div v-if="form.errors.role" class="text-red-600 text-xs mt-1">{{ form.errors.role }}</div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="showCreateModal = false"
                                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold transition">
                                Cancelar
                            </button>
                            <button type="submit" :disabled="form.processing"
                                class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition disabled:opacity-50">
                                Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>