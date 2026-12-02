<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Swal from 'sweetalert2';
import QrcodeVue from 'qrcode.vue';

const props = defineProps({
    survey: Object,
    coordinators: {
        type: Array,
        default: () => [],
    },
    surveyors: {
        type: Array,
        default: () => [],
    },
    troops: {
        type: Array,
        default: () => [],
    },
});

// Pestaña principal ('questions' | 'settings' | 'teams' | 'sheets')
const activeTab = ref('teams');
const setTab = (tabName) => {
    activeTab.value = tabName;
};

// Sub-pestaña dentro de Tropas & Personal ('troops' | 'surveyors' | 'coordinators')
const subTabTeams = ref('troops');

// Menú desplegable de Exportaciones
const showExportMenu = ref(false);
const exportDropdownRef = ref(null);

const handleClickOutside = (e) => {
    if (exportDropdownRef.value && !exportDropdownRef.value.contains(e.target)) {
        showExportMenu.value = false;
    }
};

onMounted(() => document.addEventListener('click', handleClickOutside));
onUnmounted(() => document.removeEventListener('click', handleClickOutside));

// Normalizar lista de tropas
const campaignTroops = computed(() => {
    if (props.troops && props.troops.length > 0) {
        return props.troops;
    }
    return props.survey?.troops || [];
});

// --- FILTROS Y PAGINACIÓN DE TROPAS ---
const searchTroop = ref('');
const filterCoordinatorId = ref('');
const troopPage = ref(1);
const troopsPerPage = ref(10);

const filteredTroops = computed(() => {
    return campaignTroops.value.filter(t => {
        const query = searchTroop.value.toLowerCase().trim();
        const matchesQuery = !query ||
            (t.name && t.name.toLowerCase().includes(query)) ||
            (t.department && t.department.toLowerCase().includes(query)) ||
            (t.city && t.city.toLowerCase().includes(query)) ||
            (t.description && t.description.toLowerCase().includes(query));

        const matchesCoord = !filterCoordinatorId.value ||
            t.coordinator_id === Number(filterCoordinatorId.value) ||
            t.coordinator?.id === Number(filterCoordinatorId.value);

        return matchesQuery && matchesCoord;
    });
});

const totalTroopPages = computed(() => {
    return Math.ceil(filteredTroops.value.length / troopsPerPage.value) || 1;
});

const paginatedTroops = computed(() => {
    const start = (troopPage.value - 1) * troopsPerPage.value;
    return filteredTroops.value.slice(start, start + troopsPerPage.value);
});

// --- FILTROS Y PAGINACIÓN EN CLIENTE PARA ENCUESTADORES ---
const searchSurveyor = ref('');
const surveyorPage = ref(1);
const surveyorsPerPage = ref(15);

const filteredSurveyors = computed(() => {
    const q = searchSurveyor.value.toLowerCase().trim();
    if (!q) return props.surveyors;

    return props.surveyors.filter(s =>
        (s.name && s.name.toLowerCase().includes(q)) ||
        (s.email && s.email.toLowerCase().includes(q)) ||
        (s.document_id && String(s.document_id).includes(q)) ||
        (s.city && s.city.toLowerCase().includes(q))
    );
});

const totalSurveyorPages = computed(() => {
    return Math.ceil(filteredSurveyors.value.length / surveyorsPerPage.value) || 1;
});

const paginatedSurveyors = computed(() => {
    const start = (surveyorPage.value - 1) * surveyorsPerPage.value;
    return filteredSurveyors.value.slice(start, start + surveyorsPerPage.value);
});

// --- 1. EDICIÓN GENERAL DE LA ENCUESTA ---
const formSurveyEdit = useForm({
    title: props.survey?.title || '',
    description: props.survey?.description || '',
    target_responses: props.survey?.target_responses || 100,
    surveys_per_sheet: props.survey?.surveys_per_sheet || 10,
    min_duration_seconds: props.survey?.min_duration_seconds || 60,
    min_interval_seconds: props.survey?.min_interval_seconds || 30,
    requires_gps: props.survey?.requires_gps ?? true,
    status: props.survey?.status || 'published',
});

const submitSurveyUpdate = () => {
    formSurveyEdit.put(route('admin.surveys.update', props.survey.id), {
        preserveScroll: true,
    });
};

// --- 2. DISEÑADOR DE PREGUNTAS ---
const existingSections = computed(() => {
    const sections = (props.survey?.questions || [])
        .map(q => q.section)
        .filter(Boolean);
    return [...new Set(sections)];
});

const isOtherOptionLabel = (label) => {
    return ['otra', 'otro'].includes(String(label || '').trim().toLowerCase());
};

const showQuestionModal = ref(false);
const formQuestion = useForm({
    section: '',
    title: '',
    type: 'single_choice',
    is_required: true,
    order: (props.survey?.questions?.length || 0) + 1,
    options: ['', ''],
});

const openNewQuestionModal = () => {
    const questions = props.survey?.questions || [];
    const lastSection = questions.length > 0 ? (questions[questions.length - 1].section || '') : '';
    formQuestion.section = lastSection;
    formQuestion.order = questions.length + 1;
    showQuestionModal.value = true;
};

const addOption = () => formQuestion.options.push('');
const addOtherOption = () => {
    const hasOther = formQuestion.options.some(o => isOtherOptionLabel(o));
    if (!hasOther) {
        formQuestion.options.push('Otra');
    }
};
const removeOption = (index) => {
    if (formQuestion.options.length > 2) formQuestion.options.splice(index, 1);
};

const submitQuestion = () => {
    formQuestion.post(route('admin.surveys.questions.store', props.survey.id), {
        preserveScroll: true,
        onSuccess: () => {
            formQuestion.reset('title');
            formQuestion.options = ['', ''];
            showQuestionModal.value = false;
        },
    });
};

const showEditQuestionModal = ref(false);
const editingQuestionId = ref(null);
const formEditQuestion = useForm({
    section: '',
    title: '',
    type: 'single_choice',
    is_required: true,
    order: 0,
    options: [],
});

const openEditQuestionModal = (q) => {
    editingQuestionId.value = q.id;
    formEditQuestion.section = q.section || '';
    formEditQuestion.title = q.title;
    formEditQuestion.type = q.type;
    formEditQuestion.is_required = Boolean(q.is_required);
    formEditQuestion.order = q.order ?? 0;
    if (q.options && q.options.length > 0) {
        formEditQuestion.options = q.options.map(opt => typeof opt === 'object' ? (opt.label || opt.value || '') : opt);
    } else {
        formEditQuestion.options = ['', ''];
    }
    showEditQuestionModal.value = true;
};

const addEditOption = () => formEditQuestion.options.push('');
const addEditOtherOption = () => {
    const hasOther = formEditQuestion.options.some(o => isOtherOptionLabel(o));
    if (!hasOther) {
        formEditQuestion.options.push('Otra');
    }
};
const removeEditOption = (index) => {
    if (formEditQuestion.options.length > 1) formEditQuestion.options.splice(index, 1);
};

const submitEditQuestion = () => {
    formEditQuestion.put(route('admin.questions.update', editingQuestionId.value), {
        preserveScroll: true,
        onSuccess: () => {
            showEditQuestionModal.value = false;
            editingQuestionId.value = null;
        },
    });
};

const deleteQuestion = (questionId) => {
    if (confirm('¿Eliminar esta pregunta del cuestionario?')) {
        router.delete(route('admin.questions.destroy', questionId), {
            preserveScroll: true,
        });
    }
};

// --- 3. ALTA DE PERSONAL ---
const showUserModal = ref(false);
const formUser = useForm({
    name: '',
    email: '',
    document_id: '',
    phone: '',
    department: '',
    city: '',
    expires_at: '',
    password: '',
    role: 'Encuestador',
});

const submitUser = () => {
    formUser.post(route('admin.troops.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            formUser.reset();
            showUserModal.value = false;
        },
    });
};

// --- 4. EDICIÓN DE PERSONAL ---
const showEditUserModal = ref(false);
const editingUserId = ref(null);
const formEditUser = useForm({
    name: '',
    email: '',
    document_id: '',
    phone: '',
    department: '',
    city: '',
    expires_at: '',
    password: '',
    role: 'Encuestador',
});

const openEditUserModal = (u, defaultRole) => {
    editingUserId.value = u.id;
    formEditUser.name = u.name;
    formEditUser.email = u.email;
    formEditUser.document_id = u.document_id || '';
    formEditUser.phone = u.phone || '';
    formEditUser.department = u.department || '';
    formEditUser.city = u.city || '';
    formEditUser.expires_at = u.expires_at ? String(u.expires_at).substring(0, 10) : '';
    formEditUser.password = '';
    formEditUser.role = defaultRole;
    showEditUserModal.value = true;
};

const submitEditUser = () => {
    formEditUser.put(route('admin.troops.users.update', editingUserId.value), {
        preserveScroll: true,
        onSuccess: () => {
            showEditUserModal.value = false;
            editingUserId.value = null;
        },
    });
};

// --- 5. TROPAS (CREACIÓN / EDICIÓN CON BUSCADOR DE INTEGRANTES) ---
const modalSurveyorSearch = ref('');
const filteredModalSurveyors = computed(() => {
    const q = modalSurveyorSearch.value.toLowerCase().trim();
    if (!q) return props.surveyors;
    return props.surveyors.filter(s =>
        (s.name && s.name.toLowerCase().includes(q)) ||
        (s.document_id && String(s.document_id).includes(q))
    );
});

const showTroopModal = ref(false);
const formTroop = useForm({
    survey_id: props.survey?.id,
    name: '',
    description: '',
    department: '',
    city: '',
    coordinator_id: '',
    surveyor_ids: [],
});

const submitTroop = () => {
    formTroop.survey_id = props.survey?.id;
    formTroop.post(route('admin.troops.store'), {
        preserveScroll: true,
        onSuccess: () => {
            formTroop.reset();
            showTroopModal.value = false;
        },
    });
};

const showEditTroopModal = ref(false);
const editingTroopId = ref(null);
const formEditTroop = useForm({
    name: '',
    description: '',
    department: '',
    city: '',
    coordinator_id: '',
    surveyor_ids: [],
    is_active: true,
});

const openEditTroopModal = (troop) => {
    editingTroopId.value = troop.id;
    formEditTroop.name = troop.name;
    formEditTroop.description = troop.description || '';
    formEditTroop.department = troop.department || '';
    formEditTroop.city = troop.city || '';
    formEditTroop.coordinator_id = troop.coordinator_id || (troop.coordinator?.id ?? '');
    formEditTroop.surveyor_ids = troop.surveyors ? troop.surveyors.map(s => s.id) : [];
    formEditTroop.is_active = Boolean(troop.is_active);
    showEditTroopModal.value = true;
};

const submitEditTroop = () => {
    formEditTroop.put(route('admin.troops.update', editingTroopId.value), {
        preserveScroll: true,
        onSuccess: () => {
            showEditTroopModal.value = false;
            editingTroopId.value = null;
        },
    });
};

const deleteTroop = (troopId) => {
    if (confirm('¿Eliminar esta tropa de la campaña?')) {
        router.delete(route('admin.troops.destroy', troopId), {
            preserveScroll: true,
        });
    }
};

// --- 6. ASIGNAR COORDINADORES ---
const formCoordinators = useForm({
    coordinator_ids: props.survey?.coordinators?.map(c => c.id) || [],
});

const submitCoordinators = () => {
    formCoordinators.post(route('admin.surveys.coordinators.assign', props.survey.id), {
        preserveScroll: true,
    });
};

// --- 7. EMISIÓN, DESCARGA PDF DIRECTA Y CONTINGENCIA DIGITAL ---
const formSheets = useForm({
    troop_ids: [],
    quantity_per_surveyor: 5,
});

const isAllTroopsSelected = computed(() => {
    return campaignTroops.value.length > 0 &&
        formSheets.troop_ids.length === campaignTroops.value.length;
});

const toggleSelectAllTroops = () => {
    if (isAllTroopsSelected.value) {
        formSheets.troop_ids = [];
    } else {
        formSheets.troop_ids = campaignTroops.value.map(t => t.id);
    }
};

const totalSurveyorsInSelectedTroops = computed(() => {
    const selected = campaignTroops.value.filter(t => formSheets.troop_ids.includes(t.id));
    const surveyorIds = new Set();
    selected.forEach(t => {
        (t.surveyors || []).forEach(s => surveyorIds.add(s.id));
    });
    return surveyorIds.size;
});

const totalSheetsToGenerate = computed(() => {
    return totalSurveyorsInSelectedTroops.value * (Number(formSheets.quantity_per_surveyor) || 0);
});

const handleGenerateAndPrint = () => {
    if (formSheets.troop_ids.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: 'Debes seleccionar al menos una cuadrilla o tropa para continuar.',
            confirmButtonColor: '#4f46e5',
        });
        return;
    }

    Swal.fire({
        title: '¿Emitir e Imprimir Planillas?',
        html: `
            <div style="text-align: left; font-size: 13px; line-height: 1.6;">
                <p>• <b>Cuadrillas seleccionadas:</b> ${formSheets.troop_ids.length}</p>
                <p>• <b>Encuestadores beneficiados:</b> ${totalSurveyorsInSelectedTroops.value}</p>
                <p>• <b>Total de hojas a emitir:</b> <span style="color:#4f46e5; font-weight:bold;">${totalSheetsToGenerate.value} planillas</span></p>
                <p style="margin-top: 8px; color: #64748b;">El sistema creará los folios oficiales y abrirá inmediatamente el documento listo para mandar a la impresora.</p>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Sí, generar e imprimir',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Generando folios...',
                text: 'Compilando el lote de planillas para impresión',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/admin/surveys/${props.survey.id}/sheets/generate-and-print`;
            form.target = '_blank';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (csrfToken) {
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = csrfToken;
                form.appendChild(csrfInput);
            }

            const qtyInput = document.createElement('input');
            qtyInput.type = 'hidden';
            qtyInput.name = 'quantity_per_surveyor';
            qtyInput.value = formSheets.quantity_per_surveyor;
            form.appendChild(qtyInput);

            formSheets.troop_ids.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'troop_ids[]';
                input.value = id;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);

            setTimeout(() => {
                router.reload({ only: ['survey'] });
                Swal.close();
            }, 1200);
        }
    });
};

// Descarga directa PDF por Tropa seleccionada (sin imprimir ni crear folios nuevos)
const downloadTroopBatchPdf = () => {
    const params = {};
    if (formSheets.troop_ids.length > 0) {
        params.troop_ids = formSheets.troop_ids.join(',');
    }
    window.location.href = route('admin.surveys.sheets.download.pdf', {
        survey: props.survey.id,
        ...params,
    });
};

// Descarga directa PDF individual de una planilla (por persona, sin imprimir)
const downloadIndividualSheetPdf = (sheetId) => {
    window.location.href = route('admin.surveys.sheets.download.pdf', {
        survey: props.survey.id,
        sheet_id: sheetId,
    });
};

// Contingencia Digital: Código + QR sin impresión
const formDigitalCode = useForm({
    surveyor_id: '',
    troop_id: '',
});
const qrModalSheet = ref(null);

const submitDigitalCode = () => {
    if (!formDigitalCode.surveyor_id) {
        Swal.fire({
            icon: 'warning',
            title: 'Encuestador requerido',
            text: 'Selecciona el encuestador al que deseas generar o recuperar su código.',
            confirmButtonColor: '#4f46e5',
        });
        return;
    }

    formDigitalCode.post(route('admin.surveys.sheets.digital.code', props.survey.id), {
        preserveScroll: true,
        onSuccess: () => {
            const latest = (props.survey?.sheets || []).find(
                s => s.surveyor_id === Number(formDigitalCode.surveyor_id) && ['assigned', 'open'].includes(s.status)
            );
            if (latest) {
                qrModalSheet.value = latest;
            }
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Código y QR listos sin anular planillas previas',
                showConfirmButton: false,
                timer: 2500,
            });
        },
    });
};

const copySheetCode = async (code) => {
    if (!code) return;
    await navigator.clipboard.writeText(String(code));
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: `Código ${code} copiado`,
        showConfirmButton: false,
        timer: 2000,
    });
};

// --- 8. IMPORTACIÓN MASIVA CSV / EXCEL ---
const showImportModal = ref(false);
const formImport = useForm({
    file: null,
});

const submitImport = () => {
    formImport.post(route('admin.surveys.personnel.import', props.survey.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            formImport.reset();
            showImportModal.value = false;
        },
        onError: (errors) => {
            console.error('Error al importar:', errors);
        }
    });
};

// --- 9. EXPORTACIÓN CSV/EXCEL Y FICHA TÉCNICA ---
const triggerExport = (format) => {
    showExportMenu.value = false;
    window.location.href = route('admin.surveys.export.consolidated', {
        survey: props.survey.id,
        format,
    });
};

const exportTechnicalSheetPdf = () => {
    showExportMenu.value = false;
    window.location.href = route('admin.surveys.export.technical-sheet', props.survey.id);
};

// --- 10. AUDITORÍA VISUAL DE PLANILLAS Y PAGINACIÓN ---
const filterSheetStatus = ref('');
const searchSheetTerm = ref('');
const sheetPage = ref(1);
const sheetsPerPage = ref(15);

const filteredSheets = computed(() => {
    let sheets = props.survey?.sheets || [];
    if (filterSheetStatus.value) {
        sheets = sheets.filter(sh => sh.status === filterSheetStatus.value);
    }
    const q = searchSheetTerm.value.toLowerCase().trim();
    if (q) {
        sheets = sheets.filter(sh =>
            String(sh.code || '').toLowerCase().includes(q) ||
            String(sh.surveyor?.name || '').toLowerCase().includes(q) ||
            String(sh.surveyor?.document_id || '').includes(q)
        );
    }
    return sheets;
});

const totalSheetPages = computed(() => {
    return Math.ceil(filteredSheets.value.length / sheetsPerPage.value) || 1;
});

const paginatedSheets = computed(() => {
    const start = (sheetPage.value - 1) * sheetsPerPage.value;
    return filteredSheets.value.slice(start, start + sheetsPerPage.value);
});

const auditingSheet = ref(null);
const auditScale = ref(1);
const auditRotationLeft = ref(0);
const auditRotationRight = ref(0);
const auditTranslate = ref({ x: 0, y: 0 });
const isDraggingAudit = ref(false);
const dragStartAudit = ref({ x: 0, y: 0 });

const formSheetReview = useForm({
    status: 'approved',
    rejection_reason: '',
});

const resolveSheetPhotoUrl = (path) => {
    if (!path) return null;
    if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) {
        return path;
    }
    return `/storage/${path}`;
};

const openSheetAuditModal = (sheet) => {
    auditingSheet.value = sheet;
    auditScale.value = 1;
    auditRotationLeft.value = 0;
    auditRotationRight.value = 0;
    auditTranslate.value = { x: 0, y: 0 };
    formSheetReview.rejection_reason = sheet.rejection_reason || '';
};

const closeSheetAuditModal = () => {
    auditingSheet.value = null;
};

const zoomAuditIn = () => auditScale.value = Math.min(auditScale.value + 0.35, 4);
const zoomAuditOut = () => auditScale.value = Math.max(auditScale.value - 0.35, 0.5);
const resetAuditView = () => {
    auditScale.value = 1;
    auditTranslate.value = { x: 0, y: 0 };
    auditRotationLeft.value = 0;
    auditRotationRight.value = 0;
};

const startAuditDrag = (e) => {
    isDraggingAudit.value = true;
    dragStartAudit.value = { x: e.clientX - auditTranslate.value.x, y: e.clientY - auditTranslate.value.y };
};

const onAuditDrag = (e) => {
    if (!isDraggingAudit.value) return;
    auditTranslate.value = {
        x: e.clientX - dragStartAudit.value.x,
        y: e.clientY - dragStartAudit.value.y,
    };
};

const stopAuditDrag = () => {
    isDraggingAudit.value = false;
};

const submitSheetReview = (decision) => {
    if (decision === 'rejected' && !formSheetReview.rejection_reason.trim()) {
        Swal.fire({
            icon: 'warning',
            title: 'Motivo requerido',
            text: 'Selecciona o escribe el motivo por el cual rechazas esta planilla.',
            confirmButtonColor: '#e11d48',
        });
        return;
    }

    formSheetReview.status = decision;
    formSheetReview.post(route('admin.surveys.audit.sheets.review', {
        survey: props.survey.id,
        sheet: auditingSheet.value.id,
    }), {
        preserveScroll: true,
        onSuccess: () => {
            closeSheetAuditModal();
            Swal.fire({
                icon: 'success',
                title: decision === 'approved' ? 'Planilla Aprobada' : 'Planilla Rechazada',
                timer: 1400,
                showConfirmButton: false,
            });
        },
    });
};
</script>

<template>

    <Head :title="`Gestión - ${survey?.title || 'Encuesta'}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                            {{ survey?.title }}
                        </h1>
                        <span class="px-2 py-0.5 text-[10px] font-extrabold uppercase rounded-md tracking-wide"
                            :class="survey?.status === 'published' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-200 text-slate-700'">
                            {{ survey?.status === 'published' ? 'Activa / En Campo' : 'Borrador / Pausada' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        Slug: <span class="font-mono font-semibold text-slate-700">{{ survey?.slug }}</span> ·
                        Meta: <span class="font-bold text-slate-800">{{ survey?.target_responses ?? 0 }} tomas</span> ·
                        Capacidad: <span class="font-bold text-slate-800">{{ survey?.surveys_per_sheet ?? 10 }} por
                            planilla</span>
                    </p>
                </div>

                <!-- Panel Unificado de Módulos y Exportación -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <div
                        class="inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80 shadow-inner">
                        <Link :href="route('admin.surveys.analytics', survey?.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-slate-700 hover:bg-white hover:text-indigo-600 hover:shadow-sm transition">
                            <span>📊</span>
                            <span>Resultados & Mapa</span>
                        </Link>

                        <div class="h-4 w-px bg-slate-300/80 mx-0.5"></div>

                        <Link :href="route('admin.surveys.audit.dashboard', survey?.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-slate-700 hover:bg-white hover:text-emerald-600 hover:shadow-sm transition">
                            <span>🛡️</span>
                            <span>Auditoría</span>
                        </Link>

                        <div class="h-4 w-px bg-slate-300/80 mx-0.5"></div>

                        <Link :href="route('admin.surveys.audit.payroll', survey?.id)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg text-slate-700 hover:bg-white hover:text-indigo-600 hover:shadow-sm transition">
                            <span>💰</span>
                            <span>Nómina</span>
                        </Link>
                    </div>

                    <div ref="exportDropdownRef" class="relative">
                        <button type="button" @click="showExportMenu = !showExportMenu"
                            class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-xl bg-slate-900 text-white hover:bg-slate-800 shadow-sm transition cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Exportar & Informes</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform"
                                :class="{ 'rotate-180': showExportMenu }" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div v-if="showExportMenu"
                            class="absolute right-0 mt-2 w-60 bg-white rounded-xl shadow-lg border border-slate-200 py-1.5 z-40">
                            <div class="px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                Base de Datos de Respuestas
                            </div>

                            <button type="button" @click="triggerExport('xlsx')"
                                class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center justify-between cursor-pointer transition">
                                <span class="font-semibold flex items-center gap-2">
                                    <span class="text-emerald-600 font-bold">📗</span> Consolidado Excel
                                </span>
                                <span
                                    class="text-[10px] font-mono bg-slate-100 text-slate-500 px-1.5 py-0.5 rounded">.xlsx</span>
                            </button>

                            <button type="button" @click="triggerExport('csv')"
                                class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center justify-between cursor-pointer transition">
                                <span class="font-semibold flex items-center gap-2">
                                    <span class="text-teal-600 font-bold">📄</span> Datos Planos CSV
                                </span>
                                <span
                                    class="text-[10px] font-mono bg-slate-100 text-slate-500 px-1.5 py-0.5 rounded">.csv</span>
                            </button>

                            <div class="my-1 border-t border-slate-100"></div>

                            <div class="px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                                Documentación Metodológica
                            </div>

                            <button type="button" @click="exportTechnicalSheetPdf"
                                class="w-full text-left px-3.5 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center justify-between cursor-pointer transition">
                                <span class="font-semibold flex items-center gap-2">
                                    <span class="text-indigo-600 font-bold">📑</span> Ficha Técnica Oficial
                                </span>
                                <span
                                    class="text-[10px] font-mono bg-indigo-50 text-indigo-600 px-1.5 py-0.5 rounded">.pdf</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-6">

            <!-- Pestañas Principales -->
            <div class="bg-white p-2 rounded-xl shadow-sm border border-slate-200 flex flex-wrap gap-2">
                <button type="button" @click="setTab('questions')" :class="[
                    'px-4 py-2 text-xs font-bold rounded-lg transition-colors cursor-pointer',
                    activeTab === 'questions' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                ]">
                    📋 1. Cuestionario ({{ survey?.questions?.length || 0 }})
                </button>

                <button type="button" @click="setTab('settings')" :class="[
                    'px-4 py-2 text-xs font-bold rounded-lg transition-colors cursor-pointer',
                    activeTab === 'settings' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                ]">
                    ⚙️ 2. Parámetros de la Encuesta
                </button>

                <button type="button" @click="setTab('teams')" :class="[
                    'px-4 py-2 text-xs font-bold rounded-lg transition-colors cursor-pointer',
                    activeTab === 'teams' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                ]">
                    🚩 3. Tropas & Personal ({{ campaignTroops.length }} Cuadrillas)
                </button>

                <button type="button" @click="setTab('sheets')" :class="[
                    'px-4 py-2 text-xs font-bold rounded-lg transition-colors cursor-pointer',
                    activeTab === 'sheets' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                ]">
                    📄 4. Planillas, QR & Auditoría ({{ survey?.sheets?.length || 0 }})
                </button>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 1: CUESTIONARIO Y PREGUNTAS                      -->
            <!-- ======================================================== -->
            <div v-show="activeTab === 'questions'" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">Estructura de Preguntas
                        </h2>
                        <p class="text-xs text-slate-500">Variables sincronizadas con la aplicación móvil en campo.</p>
                    </div>
                    <button type="button" @click="openNewQuestionModal"
                        class="px-3.5 py-2 text-xs font-bold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm transition cursor-pointer">
                        + Agregar Pregunta
                    </button>
                </div>

                <div class="space-y-3">
                    <template v-for="(q, idx) in (survey?.questions || [])" :key="q.id">
                        <div v-if="q.section && (idx === 0 || survey.questions[idx - 1].section !== q.section)"
                            class="pt-3 pb-1 px-1 flex items-center gap-2">
                            <span
                                class="text-xs font-extrabold uppercase tracking-wider text-indigo-700 bg-indigo-50 border border-indigo-200 px-3 py-1 rounded-md">
                                📑 {{ q.section }}
                            </span>
                            <div class="h-px flex-1 bg-slate-200"></div>
                        </div>

                        <div
                            class="p-4 bg-slate-50 rounded-lg border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-slate-900">#{{ idx + 1 }}. {{ q.title }}</span>
                                    <span
                                        class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase bg-indigo-100 text-indigo-700">
                                        {{ q.type }}
                                    </span>
                                    <span class="text-[11px] font-semibold"
                                        :class="q.is_required ? 'text-amber-600' : 'text-slate-400'">
                                        ({{ q.is_required ? 'Obligatoria' : 'Opcional' }})
                                    </span>
                                </div>
                                <p v-if="q.help_text" class="text-xs text-slate-500">{{ q.help_text }}</p>
                                <div v-if="q.options && q.options.length > 0" class="flex flex-wrap gap-1.5 pt-1">
                                    <span v-for="opt in q.options" :key="opt.id || opt"
                                        class="px-2 py-0.5 bg-white border border-slate-200 rounded text-[11px] text-slate-600 font-medium inline-flex items-center gap-1">
                                        <span>• {{ opt.label || opt }}</span>
                                        <span v-if="isOtherOptionLabel(opt.label || opt)"
                                            class="text-[9px] font-bold uppercase px-1 rounded bg-amber-100 text-amber-800">
                                            + texto
                                        </span>
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" @click="openEditQuestionModal(q)"
                                    class="px-2.5 py-1 text-xs font-bold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded hover:bg-indigo-100 transition cursor-pointer">
                                    ✏️ Editar
                                </button>
                                <button type="button" @click="deleteQuestion(q.id)"
                                    class="px-2.5 py-1 text-xs font-bold text-red-600 bg-red-50 border border-red-200 rounded hover:bg-red-100 transition cursor-pointer">
                                    🗑️ Eliminar
                                </button>
                            </div>
                        </div>
                    </template>

                    <div v-if="!survey?.questions || survey.questions.length === 0"
                        class="p-8 text-center text-xs text-slate-400 border border-dashed rounded-lg">
                        No hay preguntas creadas. Pulsa "+ Agregar Pregunta" para crear la primera.
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 2: PARÁMETROS DE LA ENCUESTA                     -->
            <!-- ======================================================== -->
            <div v-show="activeTab === 'settings'" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide mb-1">
                    Parámetros Operativos y Reglas Antifraude
                </h2>
                <p class="text-xs text-slate-500 mb-6">Límites técnicos y condiciones de auditoría en terreno.</p>

                <form @submit.prevent="submitSurveyUpdate" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="col-span-full">
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Título de la
                            Campaña</label>
                        <input v-model="formSurveyEdit.title" type="text" required
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div class="col-span-full">
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Descripción /
                            Objetivo</label>
                        <textarea v-model="formSurveyEdit.description" rows="2"
                            class="w-full text-xs rounded-lg border-slate-300"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Meta de Respuestas
                            (Tomas)</label>
                        <input v-model="formSurveyEdit.target_responses" type="number" min="1" required
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Capacidad por Planilla
                            Física</label>
                        <input v-model="formSurveyEdit.surveys_per_sheet" type="number" min="1" max="50" required
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Duración Mínima
                            (Segundos)</label>
                        <input v-model="formSurveyEdit.min_duration_seconds" type="number" min="0" required
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Intervalo Mínimo entre
                            Tomas
                            (Segundos)</label>
                        <input v-model="formSurveyEdit.min_interval_seconds" type="number" min="0" required
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Estado de Campaña</label>
                        <select v-model="formSurveyEdit.status" class="w-full text-xs rounded-lg border-slate-300">
                            <option value="published">Publicada / En Campo</option>
                            <option value="draft">Borrador / Pausada</option>
                            <option value="archived">Archivada</option>
                        </select>
                    </div>

                    <div class="flex items-center pt-5">
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700">
                            <input type="checkbox" v-model="formSurveyEdit.requires_gps"
                                class="rounded border-slate-300 text-indigo-600" />
                            Exigir Geolocalización GPS Obligatoria
                        </label>
                    </div>

                    <div class="col-span-full pt-2">
                        <button type="submit" :disabled="formSurveyEdit.processing"
                            class="px-5 py-2.5 text-xs font-bold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">
                            Guardar Cambios de la Encuesta
                        </button>
                    </div>
                </form>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 3: TROPAS & PERSONAL                             -->
            <!-- ======================================================== -->
            <div v-show="activeTab === 'teams'" class="space-y-4">
                <div
                    class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Despliegue Territorial</h3>
                        <p class="text-xs text-slate-500">Gestión de cuadrillas, coordinadores y encuestadores a nivel
                            nacional.
                        </p>
                    </div>
                    <div class="inline-flex flex-wrap items-center gap-2">
                        <button type="button" @click="showImportModal = true"
                            class="px-3 py-2 text-xs font-bold rounded-lg bg-slate-100 text-slate-700 border border-slate-300 hover:bg-slate-200 transition cursor-pointer flex items-center gap-1.5">
                            📤 Cargar Personal (Masivo)
                        </button>
                        <button type="button" @click="showUserModal = true"
                            class="px-3 py-2 text-xs font-bold rounded-lg bg-slate-800 text-white hover:bg-slate-700 transition cursor-pointer">
                            + Alta Individual
                        </button>
                        <button type="button" @click="showTroopModal = true"
                            class="px-3 py-2 text-xs font-bold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer">
                            + Nueva Tropa
                        </button>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-2 rounded-xl">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="subTabTeams = 'troops'" :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer',
                            subTabTeams === 'troops' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'
                        ]">
                            🚩 Cuadrillas / Tropas ({{ filteredTroops.length }})
                        </button>
                        <button type="button" @click="subTabTeams = 'surveyors'" :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer',
                            subTabTeams === 'surveyors' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'
                        ]">
                            👥 Directorio Encuestadores ({{ surveyors.length }})
                        </button>
                        <button type="button" @click="subTabTeams = 'coordinators'" :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer',
                            subTabTeams === 'coordinators' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'
                        ]">
                            ⭐ Coordinadores Asignados ({{ survey?.coordinators?.length || 0 }})
                        </button>
                    </div>

                    <div v-if="subTabTeams === 'troops'" class="flex flex-wrap items-center gap-2">
                        <select v-model="filterCoordinatorId" @change="troopPage = 1"
                            class="text-xs rounded-lg border-slate-300 py-1.5">
                            <option value="">Todos los Coordinadores</option>
                            <option v-for="c in coordinators" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <input v-model="searchTroop" @input="troopPage = 1" type="text"
                            placeholder="Buscar tropa, depto o municipio..."
                            class="text-xs rounded-lg border-slate-300 py-1.5 w-64" />
                    </div>

                    <div v-if="subTabTeams === 'surveyors'" class="flex items-center gap-2">
                        <input v-model="searchSurveyor" type="text"
                            placeholder="Buscar por nombre, cédula o municipio..."
                            class="text-xs rounded-lg border-slate-300 py-1.5 w-64" @input="surveyorPage = 1" />
                    </div>
                </div>

                <!-- SUB-VISTA 1: TABLA ESCALABLE DE TROPAS -->
                <div v-show="subTabTeams === 'troops'"
                    class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase font-bold tracking-wider text-[11px]">
                                <tr>
                                    <th class="py-3 px-4">Tropa / Cuadrilla</th>
                                    <th class="py-3 px-4">Territorio</th>
                                    <th class="py-3 px-4">Coordinador Líder</th>
                                    <th class="py-3 px-4">Personal Asignado</th>
                                    <th class="py-3 px-4">Estado</th>
                                    <th class="py-3 px-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="t in paginatedTroops" :key="t.id" class="hover:bg-slate-50 transition">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900 text-sm">🚩 {{ t.name }}</div>
                                        <p class="text-[11px] text-slate-500">{{ t.description || 'Sin notas' }}</p>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span v-if="t.department || t.city" class="text-slate-700 font-semibold">
                                            {{ t.city || 'Municipio N/D' }} - {{ t.department || 'Depto N/D' }}
                                        </span>
                                        <span v-else class="text-slate-400 italic">No especificado</span>
                                    </td>
                                    <td class="py-3 px-4 font-semibold text-slate-800">
                                        {{ t.coordinator?.name || 'Sin asignar' }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px]"
                                            :class="t.surveyors?.length ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-amber-50 text-amber-700 border border-amber-100'">
                                            {{ t.surveyors?.length || 0 }} encuestadores
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                            :class="t.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'">
                                            {{ t.is_active ? 'Activa' : 'Inactiva' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right space-x-2">
                                        <button type="button" @click="openEditTroopModal(t)"
                                            class="text-indigo-600 font-bold hover:underline cursor-pointer">
                                            Modificar
                                        </button>
                                        <button type="button" @click="deleteTroop(t.id)"
                                            class="text-red-500 font-bold hover:underline cursor-pointer">
                                            Eliminar
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="filteredTroops.length === 0">
                                    <td colspan="6" class="p-8 text-center text-slate-400">
                                        No se encontraron tropas con los filtros seleccionados.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación de Tropas -->
                    <div v-if="filteredTroops.length > troopsPerPage"
                        class="p-3 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                        <span>
                            Mostrando <strong>{{ (troopPage - 1) * troopsPerPage + 1 }}</strong> -
                            <strong>{{ Math.min(troopPage * troopsPerPage, filteredTroops.length) }}</strong>
                            de <strong>{{ filteredTroops.length }}</strong> tropas
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" :disabled="troopPage === 1" @click="troopPage = 1"
                                class="px-2 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                «
                            </button>
                            <button type="button" :disabled="troopPage === 1" @click="troopPage--"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                Anterior
                            </button>
                            <span class="px-2 font-bold text-slate-800">
                                Página {{ troopPage }} de {{ totalTroopPages }}
                            </span>
                            <button type="button" :disabled="troopPage === totalTroopPages" @click="troopPage++"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                Siguiente
                            </button>
                            <button type="button" :disabled="troopPage === totalTroopPages"
                                @click="troopPage = totalTroopPages"
                                class="px-2 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                »
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SUB-VISTA 2: DIRECTORIO DE ENCUESTADORES -->
                <div v-show="subTabTeams === 'surveyors'"
                    class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase font-bold tracking-wider text-[11px]">
                                <tr>
                                    <th class="py-3 px-4">Encuestador</th>
                                    <th class="py-3 px-4">Documento / Contacto</th>
                                    <th class="py-3 px-4">Ubicación</th>
                                    <th class="py-3 px-4">Vigencia</th>
                                    <th class="py-3 px-4 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="s in paginatedSurveyors" :key="s.id" class="hover:bg-slate-50">
                                    <td class="py-3 px-4 font-bold text-slate-900 flex items-center gap-2">
                                        <div
                                            class="h-6 w-6 rounded-full bg-slate-200 flex items-center justify-center text-[10px] text-slate-700">
                                            {{ s.name ? s.name.charAt(0) : '?' }}
                                        </div>
                                        <div>
                                            <div>{{ s.name }}</div>
                                            <div class="text-[11px] text-slate-400 font-mono font-normal">{{ s.email }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-slate-700">
                                        <div>CC: <span class="font-mono font-bold">{{ s.document_id || 'N/D' }}</span>
                                        </div>
                                        <div class="text-slate-500 text-[11px]">Tel: {{ s.phone || 'N/D' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-slate-700">
                                        {{ s.city || 'N/D' }} - {{ s.department || 'N/D' }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span v-if="s.expires_at" class="text-slate-700 font-mono">
                                            {{ String(s.expires_at).substring(0, 10) }}
                                        </span>
                                        <span v-else class="text-slate-400 italic">Indefinida</span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <button type="button" @click="openEditUserModal(s, 'Encuestador')"
                                            class="px-2.5 py-1 text-xs font-bold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded hover:bg-indigo-100 transition cursor-pointer">
                                            ✏️ Editar
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="filteredSurveyors.length === 0">
                                    <td colspan="5" class="p-8 text-center text-slate-400">
                                        No se encontraron encuestadores registrados o que coincidan con la búsqueda.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="filteredSurveyors.length > surveyorsPerPage"
                        class="p-3 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                        <span>
                            Mostrando <strong>{{ (surveyorPage - 1) * surveyorsPerPage + 1 }}</strong> -
                            <strong>{{ Math.min(surveyorPage * surveyorsPerPage, filteredSurveyors.length) }}</strong>
                            de <strong>{{ filteredSurveyors.length }}</strong> encuestadores
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" :disabled="surveyorPage === 1" @click="surveyorPage = 1"
                                class="px-2 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                «
                            </button>
                            <button type="button" :disabled="surveyorPage === 1" @click="surveyorPage--"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                Anterior
                            </button>
                            <span class="px-2 font-bold text-slate-800">
                                Página {{ surveyorPage }} de {{ totalSurveyorPages }}
                            </span>
                            <button type="button" :disabled="surveyorPage === totalSurveyorPages"
                                @click="surveyorPage++"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                Siguiente
                            </button>
                            <button type="button" :disabled="surveyorPage === totalSurveyorPages"
                                @click="surveyorPage = totalSurveyorPages"
                                class="px-2 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                »
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SUB-VISTA 3: ASIGNACIÓN DE COORDINADORES -->
                <div v-show="subTabTeams === 'coordinators'"
                    class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm max-w-2xl">
                    <h4 class="text-xs font-bold uppercase text-slate-800 mb-1">Coordinadores de la Campaña</h4>
                    <p class="text-xs text-slate-500 mb-4">Selecciona los coordinadores que tienen jurisdicción y mando
                        sobre esta encuesta.</p>

                    <form @submit.prevent="submitCoordinators" class="space-y-4">
                        <div class="space-y-2 max-h-80 overflow-y-auto border border-slate-200 rounded-lg p-3">
                            <div v-for="c in coordinators" :key="c.id"
                                class="flex items-center justify-between p-2 rounded hover:bg-slate-50">
                                <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer flex-1">
                                    <input type="checkbox" :value="c.id" v-model="formCoordinators.coordinator_ids"
                                        class="rounded border-slate-300 text-indigo-600" />
                                    <div>
                                        <span class="font-bold">{{ c.name }}</span>
                                        <span class="text-slate-400 font-mono text-[11px] block">{{ c.email }}</span>
                                    </div>
                                </label>
                                <button type="button" @click="openEditUserModal(c, 'Coordinador')"
                                    class="text-[11px] text-indigo-600 font-bold hover:underline cursor-pointer">
                                    Editar Datos
                                </button>
                            </div>
                        </div>
                        <button type="submit" :disabled="formCoordinators.processing"
                            class="py-2 px-4 text-xs font-bold bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 cursor-pointer">
                            Guardar Asignación de Coordinadores
                        </button>
                    </form>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- PESTAÑA 4: EMISIÓN, DESCARGA PDF, QR Y AUDITORÍA         -->
            <!-- ======================================================== -->
            <div v-show="activeTab === 'sheets'" class="space-y-6">

                <!-- BLOQUE A: CONTINGENCIA DIGITAL (CÓDIGO COPIABLE + QR SIN IMPRESIÓN) -->
                <div class="bg-white p-6 rounded-xl border border-indigo-200/80 shadow-sm">
                    <div class="pb-3 border-b border-slate-100">
                        <span
                            class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase bg-indigo-50 text-indigo-700 border border-indigo-200">
                            Contingencia Logística Sin Papel
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide mt-1">
                            Generar / Recuperar Código Digital y QR (Sin Imprimir ni Anular Actas)
                        </h3>
                        <p class="text-xs text-slate-500">
                            Si el encuestador ya tiene una planilla activa, recupera su mismo código sin invalidar la
                            impresa.
                            Si no tiene, genera una nueva lista para copiar o escanear en pantalla.
                        </p>
                    </div>

                    <div class="mt-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                        <div class="md:col-span-5">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Encuestador</label>
                            <select v-model="formDigitalCode.surveyor_id"
                                class="w-full text-xs rounded-lg border-slate-300">
                                <option value="">Selecciona encuestador...</option>
                                <option v-for="s in surveyors" :key="s.id" :value="s.id">
                                    {{ s.name }} ({{ s.document_id || s.email }})
                                </option>
                            </select>
                        </div>

                        <div class="md:col-span-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tropa (Opcional)</label>
                            <select v-model="formDigitalCode.troop_id"
                                class="w-full text-xs rounded-lg border-slate-300">
                                <option value="">Detectar automáticamente</option>
                                <option v-for="t in campaignTroops" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </option>
                            </select>
                        </div>

                        <div class="md:col-span-3">
                            <button type="button" @click="submitDigitalCode" :disabled="formDigitalCode.processing"
                                class="w-full px-4 py-2 text-xs font-bold rounded-lg bg-slate-900 text-white hover:bg-slate-800 transition cursor-pointer shadow-sm">
                                {{ formDigitalCode.processing ? 'Procesando...' : '📱 Obtener Código / QR' }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- BLOQUE B: EMISIÓN Y DESCARGA PDF POR TROPA -->
                <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                    <div class="pb-4 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">
                            Emisión y Descarga de Planillas por Cuadrilla / Tropa
                        </h3>
                        <p class="text-xs text-slate-500">
                            Puedes emitir folios nuevos o descargar directamente en PDF las planillas ya emitidas de las
                            tropas
                            seleccionadas sin necesidad de abrir impresión.
                        </p>
                    </div>

                    <div class="mt-4 space-y-4">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 p-3 rounded-lg border border-slate-200">
                            <label class="flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                <input type="checkbox" :checked="isAllTroopsSelected" @change="toggleSelectAllTroops"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <span>Seleccionar Todas las Tropas ({{ campaignTroops.length }})</span>
                            </label>

                            <div class="flex flex-wrap items-center gap-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold text-slate-600">Hojas por encuestador:</span>
                                    <input type="number" v-model="formSheets.quantity_per_surveyor" min="1" max="50"
                                        required
                                        class="w-20 text-xs py-1 rounded-lg border-slate-300 font-bold text-center" />
                                </div>

                                <!-- DESCARGA PDF DIRECTA POR TROPA (SIN IMPRIMIR NI CREAR FOLIOS NUEVOS) -->
                                <button type="button" @click="downloadTroopBatchPdf"
                                    class="px-4 py-2 text-xs font-bold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition cursor-pointer flex items-center gap-1.5 shadow-sm">
                                    📥 Descargar PDF {{ formSheets.troop_ids.length > 0 ?
                                        `(${formSheets.troop_ids.length}
                                    Tropas)` : 'Consolidado' }}
                                </button>

                                <!-- GENERAR E IMPRIMIR LOTE -->
                                <button type="button" @click="handleGenerateAndPrint"
                                    :disabled="formSheets.troop_ids.length === 0"
                                    class="px-4 py-2 text-xs font-bold bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-40 transition cursor-pointer flex items-center gap-1.5 shadow-sm">
                                    🖨️ Emitir e Imprimir ({{ totalSheetsToGenerate }})
                                </button>
                            </div>
                        </div>

                        <div v-if="formSheets.troop_ids.length > 0" class="text-[11px] text-slate-500 flex gap-4 px-1">
                            <span>Cuadrillas seleccionadas: <strong class="text-slate-800">{{
                                formSheets.troop_ids.length
                            }}</strong></span>
                            <span>Encuestadores beneficiados: <strong class="text-slate-800">{{
                                totalSurveyorsInSelectedTroops
                            }}</strong></span>
                            <span>Total de planillas nuevas estimadas: <strong class="text-indigo-600">{{
                                totalSheetsToGenerate
                            }}</strong></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 max-h-72 overflow-y-auto p-1">
                            <div v-for="troop in campaignTroops" :key="troop.id"
                                class="p-3 rounded-lg border text-xs transition cursor-pointer flex items-start justify-between gap-2"
                                :class="formSheets.troop_ids.includes(troop.id) ? 'bg-indigo-50/70 border-indigo-300' : 'bg-white border-slate-200 hover:border-slate-300'"
                                @click="formSheets.troop_ids.includes(troop.id) ? formSheets.troop_ids = formSheets.troop_ids.filter(id => id !== troop.id) : formSheets.troop_ids.push(troop.id)">

                                <div class="flex items-start gap-2.5">
                                    <input type="checkbox" :value="troop.id" v-model="formSheets.troop_ids" @click.stop
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 mt-0.5" />
                                    <div>
                                        <div class="font-bold text-slate-900">🚩 {{ troop.name }}</div>
                                        <div class="text-[11px] text-slate-500">
                                            {{ troop.city || 'Municipio N/D' }} - {{ troop.department || 'Depto' }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 mt-1">
                                            Coord: {{ troop.coordinator?.name || 'Sin Asignar' }}
                                        </div>
                                    </div>
                                </div>

                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] whitespace-nowrap"
                                    :class="troop.surveyors?.length ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-700'">
                                    {{ troop.surveyors?.length || 0 }} pers.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BLOQUE C: HISTÓRICO, COPIADO, QR, PDF INDIVIDUAL Y AUDITORÍA VISUAL (PAGINADO) -->
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <h4 class="text-xs font-bold uppercase text-slate-700">
                            Historial, Códigos Digitales y Auditoría Visual ({{ filteredSheets.length }})
                        </h4>

                        <div class="flex flex-wrap items-center gap-2">
                            <input v-model="searchSheetTerm" @input="sheetPage = 1" type="text"
                                placeholder="Buscar código, nombre o CC..."
                                class="text-xs rounded-lg border-slate-300 py-1 w-56" />

                            <select v-model="filterSheetStatus" @change="sheetPage = 1"
                                class="text-xs rounded-lg border-slate-300 py-1">
                                <option value="">Todos los estados</option>
                                <option value="assigned">Asignadas</option>
                                <option value="issued">Emitidas</option>
                                <option value="open">Abiertas en campo</option>
                                <option value="closed">Cerradas (Pendiente Auditoría)</option>
                                <option value="approved">Aprobadas</option>
                                <option value="rejected">Rechazadas</option>
                            </select>

                            <select v-model.number="sheetsPerPage" @change="sheetPage = 1"
                                class="text-xs rounded-lg border-slate-300 py-1">
                                <option :value="15">15 por pág.</option>
                                <option :value="30">30 por pág.</option>
                                <option :value="50">50 por pág.</option>
                                <option :value="100">100 por pág.</option>
                            </select>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr
                                    class="border-b border-slate-200 text-slate-500 uppercase font-bold text-[11px] bg-slate-50">
                                    <th class="py-2.5 px-3">Folio / Código</th>
                                    <th class="py-2.5 px-3">Encuestador Titular</th>
                                    <th class="py-2.5 px-3">Evidencia Fotográfica</th>
                                    <th class="py-2.5 px-3">Estado</th>
                                    <th class="py-2.5 px-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="sh in paginatedSheets" :key="sh.id" class="hover:bg-slate-50">
                                    <td class="py-2 px-3 font-mono font-bold text-slate-900">
                                        {{ sh.code || String(sh.id).padStart(6, '0') }}
                                    </td>
                                    <td class="py-2 px-3 text-slate-800 font-semibold">
                                        <div>{{ sh.surveyor?.name || 'Sin asignar' }}</div>
                                        <div class="text-[10px] font-mono text-slate-400">CC: {{
                                            sh.surveyor?.document_id ||
                                            'N/D' }}</div>
                                    </td>
                                    <td class="py-2 px-3">
                                        <div class="flex items-center gap-1.5 text-[10px] font-bold">
                                            <span
                                                :class="sh.initial_photo_path || sh.open_photo_path ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-50 text-slate-400 border-slate-200'"
                                                class="px-1.5 py-0.5 rounded border">
                                                {{ sh.initial_photo_path || sh.open_photo_path ? '✓ Inicial' : 'Sin Inicial' }}
                                            </span>
                                            <span
                                                :class="sh.final_photo_path || sh.signed_photo_path || sh.close_photo_path ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-slate-50 text-slate-400 border-slate-200'"
                                                class="px-1.5 py-0.5 rounded border">
                                                {{ sh.final_photo_path || sh.signed_photo_path || sh.close_photo_path ?
                                                    '✓ Firmada' : 'Sin Cierre' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2 px-3">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase" :class="{
                                            'bg-emerald-100 text-emerald-800': ['completed', 'approved'].includes(sh.status),
                                            'bg-rose-100 text-rose-800': sh.status === 'rejected',
                                            'bg-amber-100 text-amber-800': ['open', 'closed'].includes(sh.status),
                                            'bg-slate-100 text-slate-700': !sh.status || ['issued', 'assigned'].includes(sh.status),
}">
                                            {{ sh.status || 'Asignada' }}
                                        </span>
                                    </td>
                                    <td class="py-2 px-3 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <button type="button" @click="copySheetCode(sh.code)"
                                                title="Copiar código para WhatsApp"
                                                class="px-2 py-1 text-[11px] font-bold rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 cursor-pointer">
                                                📋 Copiar
                                            </button>

                                            <button type="button" @click="qrModalSheet = sh"
                                                title="Mostrar QR en pantalla"
                                                class="px-2 py-1 text-[11px] font-bold rounded bg-violet-100 text-violet-700 hover:bg-violet-200 cursor-pointer">
                                                📱 QR
                                            </button>

                                            <button type="button" @click="downloadIndividualSheetPdf(sh.id)"
                                                title="Descargar planilla individual en PDF sin imprimir"
                                                class="px-2 py-1 text-[11px] font-bold rounded bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer">
                                                📥 PDF
                                            </button>

                                            <button type="button" @click="openSheetAuditModal(sh)"
                                                class="px-2 py-1 text-[11px] font-bold rounded bg-slate-900 text-white hover:bg-slate-700 transition cursor-pointer">
                                                🔍 Auditar
                                            </button>

                                            <a :href="`/admin/surveys/${survey.id}/sheets/print?sheet_id=${sh.id}`"
                                                target="_blank"
                                                class="text-[11px] text-indigo-600 font-bold hover:underline ml-1">
                                                Imprimir
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="filteredSheets.length === 0">
                                    <td colspan="5" class="py-8 text-center text-slate-400">
                                        No hay planillas para mostrar con el filtro actual.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación de Planillas -->
                    <div v-if="filteredSheets.length > sheetsPerPage"
                        class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                        <span>
                            Mostrando <strong>{{ (sheetPage - 1) * sheetsPerPage + 1 }}</strong> -
                            <strong>{{ Math.min(sheetPage * sheetsPerPage, filteredSheets.length) }}</strong>
                            de <strong>{{ filteredSheets.length }}</strong> planillas
                        </span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" :disabled="sheetPage === 1" @click="sheetPage = 1"
                                class="px-2 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                «
                            </button>
                            <button type="button" :disabled="sheetPage === 1" @click="sheetPage--"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                Anterior
                            </button>
                            <span class="px-2 font-bold text-slate-800">
                                Página {{ sheetPage }} de {{ totalSheetPages }}
                            </span>
                            <button type="button" :disabled="sheetPage === totalSheetPages" @click="sheetPage++"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                Siguiente
                            </button>
                            <button type="button" :disabled="sheetPage === totalSheetPages"
                                @click="sheetPage = totalSheetPages"
                                class="px-2 py-1 rounded border border-slate-300 bg-white disabled:opacity-40 cursor-pointer hover:bg-slate-50">
                                »
                            </button>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- ======================================================== -->
        <!-- MODAL: VISOR DE CÓDIGO QR DIGITAL (CONTINGENCIA)         -->
        <!-- ======================================================== -->
        <div v-if="qrModalSheet" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-2xl border border-slate-200">
                <span
                    class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-indigo-50 text-indigo-700">
                    Planilla Digital Activa
                </span>
                <h3 class="mt-2 text-base font-black text-slate-900">
                    {{ qrModalSheet.surveyor?.name || 'Encuestador' }}
                </h3>
                <p class="mt-1 font-mono text-sm font-extrabold text-indigo-600 select-all">
                    {{ qrModalSheet.code }}
                </p>

                <div class="my-5 flex justify-center rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <QrcodeVue :value="String(qrModalSheet.code)" :size="220" level="H" />
                </div>

                <p class="text-[11px] text-slate-500 mb-4">
                    El encuestador puede escanear este QR directamente o pegar el código en la app móvil sin anular
                    planillas
                    físicas.
                </p>

                <div class="flex justify-center gap-2">
                    <button type="button" @click="copySheetCode(qrModalSheet.code)"
                        class="px-4 py-2 text-xs font-bold rounded-xl bg-slate-900 text-white hover:bg-slate-800 cursor-pointer">
                        📋 Copiar Código
                    </button>
                    <button type="button" @click="downloadIndividualSheetPdf(qrModalSheet.id)"
                        class="px-4 py-2 text-xs font-bold rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer">
                        📥 Descargar PDF
                    </button>
                    <button type="button" @click="qrModalSheet = null"
                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: AUDITORÍA VISUAL DE ACTAS (INICIAL VS FIRMADA)    -->
        <!-- ======================================================== -->
        <div v-if="auditingSheet" class="fixed inset-0 z-50 flex flex-col bg-slate-950 text-slate-100">
            <div
                class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 bg-slate-900 border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <span
                        class="px-2.5 py-1 text-xs font-mono font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 rounded">
                        Folio #{{ auditingSheet.code || String(auditingSheet.id).padStart(6, '0') }}
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-white">
                            {{ auditingSheet.surveyor?.name || 'Encuestador sin asignar' }}
                        </h3>
                        <p class="text-[11px] text-slate-400">
                            Tropa: {{ auditingSheet.troop?.name || 'Directa' }} ·
                            Tomas vinculadas: <strong class="text-white">{{ auditingSheet.responses_count ?? 0
                            }}</strong>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 bg-slate-800 px-2 py-1 rounded-lg border border-slate-700">
                    <button type="button" @click="zoomAuditOut"
                        class="px-2 py-1 text-xs hover:bg-slate-700 rounded cursor-pointer">- Zoom</button>
                    <span class="text-xs font-mono px-1">{{ Math.round(auditScale * 100) }}%</span>
                    <button type="button" @click="zoomAuditIn"
                        class="px-2 py-1 text-xs hover:bg-slate-700 rounded cursor-pointer">+ Zoom</button>
                    <button type="button" @click="resetAuditView"
                        class="px-2 py-1 text-xs text-slate-400 hover:text-white rounded cursor-pointer">Reset</button>
                </div>

                <div class="flex items-center gap-2">
                    <select v-model="formSheetReview.rejection_reason"
                        class="text-xs bg-slate-800 border-slate-700 text-slate-200 rounded-lg py-1.5">
                        <option value="">Motivo si rechaza...</option>
                        <option value="qr_mismatch">QR no coincide entre apertura y cierre</option>
                        <option value="missing_signatures">Faltan firmas respecto a las tomas</option>
                        <option value="blurry_photo">Foto ilegible o cortada</option>
                        <option value="tampered_sheet">Tachones o enmendaduras sin salvedad</option>
                    </select>

                    <button type="button" @click="submitSheetReview('rejected')" :disabled="formSheetReview.processing"
                        class="px-3.5 py-1.5 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-lg cursor-pointer transition">
                        ✕ Rechazar
                    </button>

                    <button type="button" @click="submitSheetReview('approved')" :disabled="formSheetReview.processing"
                        class="px-3.5 py-1.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg cursor-pointer transition">
                        ✓ Aprobar Acta
                    </button>

                    <button type="button" @click="closeSheetAuditModal"
                        class="ml-2 px-3 py-1.5 text-xs font-bold bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>

            <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-1 bg-slate-950 overflow-hidden select-none cursor-grab active:cursor-grabbing"
                @mousedown="startAuditDrag" @mousemove="onAuditDrag" @mouseup="stopAuditDrag"
                @mouseleave="stopAuditDrag">

                <div class="relative flex flex-col border-r border-slate-800 overflow-hidden">
                    <div
                        class="absolute top-3 left-3 z-10 flex items-center gap-2 bg-slate-900/90 px-3 py-1.5 rounded-lg border border-slate-700">
                        <span class="text-xs font-bold text-amber-400">1. ACTA INICIAL (Apertura en Blanco)</span>
                        <button type="button" @click.stop="auditRotationLeft = (auditRotationLeft + 90) % 360"
                            class="text-xs text-slate-300 hover:text-white ml-2 cursor-pointer">↻ 90°</button>
                    </div>

                    <div class="flex-1 flex items-center justify-center overflow-hidden p-4">
                        <img v-if="resolveSheetPhotoUrl(auditingSheet.initial_photo_path || auditingSheet.open_photo_path)"
                            :src="resolveSheetPhotoUrl(auditingSheet.initial_photo_path || auditingSheet.open_photo_path)"
                            draggable="false"
                            class="max-h-full max-w-full object-contain transition-transform duration-75"
                            :style="{ transform: `translate(${auditTranslate.x}px, ${auditTranslate.y}px) scale(${auditScale}) rotate(${auditRotationLeft}deg)` }" />
                        <div v-else class="text-center text-slate-500 text-xs">
                            No se ha sincronizado fotografía de apertura para esta planilla.
                        </div>
                    </div>
                </div>

                <div class="relative flex flex-col overflow-hidden">
                    <div
                        class="absolute top-3 left-3 z-10 flex items-center gap-2 bg-slate-900/90 px-3 py-1.5 rounded-lg border border-slate-700">
                        <span class="text-xs font-bold text-emerald-400">2. ACTA FIRMADA (Cierre de Turno)</span>
                        <button type="button" @click.stop="auditRotationRight = (auditRotationRight + 90) % 360"
                            class="text-xs text-slate-300 hover:text-white ml-2 cursor-pointer">↻ 90°</button>
                    </div>

                    <div class="flex-1 flex items-center justify-center overflow-hidden p-4">
                        <img v-if="resolveSheetPhotoUrl(auditingSheet.final_photo_path || auditingSheet.signed_photo_path || auditingSheet.close_photo_path)"
                            :src="resolveSheetPhotoUrl(auditingSheet.final_photo_path || auditingSheet.signed_photo_path || auditingSheet.close_photo_path)"
                            draggable="false"
                            class="max-h-full max-w-full object-contain transition-transform duration-75"
                            :style="{ transform: `translate(${auditTranslate.x}px, ${auditTranslate.y}px) scale(${auditScale}) rotate(${auditRotationRight}deg)` }" />
                        <div v-else class="text-center text-slate-500 text-xs">
                            No se ha sincronizado fotografía firmada de cierre para esta planilla.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: CREAR TROPA (CON BUSCADOR DE INTEGRANTES)          -->
        <!-- ======================================================== -->
        <div v-if="showTroopModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white rounded-xl max-w-xl w-full p-6 shadow-xl border border-slate-200">
                <h3 class="text-sm font-bold text-slate-900 mb-4 uppercase">Crear Tropa para esta Campaña</h3>
                <form @submit.prevent="submitTroop" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nombre Tropa</label>
                            <input v-model="formTroop.name" placeholder="Ej: Tropa Madrid Centro" type="text" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Departamento</label>
                            <input v-model="formTroop.department" placeholder="Ej: Cundinamarca" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Municipio</label>
                            <input v-model="formTroop.city" placeholder="Ej: Madrid" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Coordinador Líder</label>
                            <select v-model="formTroop.coordinator_id" required
                                class="w-full text-xs rounded-lg border-slate-300">
                                <option value="">Selecciona coordinador</option>
                                <option v-for="c in coordinators" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold text-slate-600">
                                Integrantes Encuestadores ({{ formTroop.surveyor_ids.length }} seleccionados)
                            </label>
                            <input v-model="modalSurveyorSearch" type="text" placeholder="Filtrar por nombre o CC..."
                                class="text-[11px] py-1 px-2 rounded border-slate-300 w-44" />
                        </div>
                        <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-lg p-2 space-y-1">
                            <label v-for="s in filteredModalSurveyors" :key="s.id"
                                class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer p-1 rounded hover:bg-slate-50">
                                <input type="checkbox" :value="s.id" v-model="formTroop.surveyor_ids"
                                    class="rounded border-slate-300 text-indigo-600" />
                                <span>{{ s.name }}</span>
                                <span class="text-[10px] text-slate-400 font-mono">({{ s.city || 'Sin ciudad' }})</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showTroopModal = false"
                            class="px-3 py-1.5 text-xs bg-slate-100 text-slate-700 rounded-lg cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="formTroop.processing"
                            class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg cursor-pointer">
                            {{ formTroop.processing ? 'Guardando...' : 'Crear Tropa' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: EDITAR TROPA                                      -->
        <!-- ======================================================== -->
        <div v-if="showEditTroopModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white rounded-xl max-w-xl w-full p-6 shadow-xl border border-slate-200">
                <h3 class="text-sm font-bold text-slate-900 mb-4 uppercase">Modificar Tropa</h3>
                <form @submit.prevent="submitEditTroop" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nombre Tropa</label>
                            <input v-model="formEditTroop.name" type="text" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Departamento</label>
                            <input v-model="formEditTroop.department" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Municipio</label>
                            <input v-model="formEditTroop.city" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Coordinador Líder</label>
                            <select v-model="formEditTroop.coordinator_id" required
                                class="w-full text-xs rounded-lg border-slate-300">
                                <option value="">Selecciona coordinador</option>
                                <option v-for="c in coordinators" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold text-slate-600">
                                Integrantes Encuestadores ({{ formEditTroop.surveyor_ids.length }} seleccionados)
                            </label>
                            <input v-model="modalSurveyorSearch" type="text" placeholder="Filtrar integrantes..."
                                class="text-[11px] py-1 px-2 rounded border-slate-300 w-44" />
                        </div>
                        <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-lg p-2 space-y-1">
                            <label v-for="s in filteredModalSurveyors" :key="s.id"
                                class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer p-1 rounded hover:bg-slate-50">
                                <input type="checkbox" :value="s.id" v-model="formEditTroop.surveyor_ids"
                                    class="rounded border-slate-300 text-indigo-600" />
                                <span>{{ s.name }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center pt-2">
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                            <input type="checkbox" v-model="formEditTroop.is_active"
                                class="rounded border-slate-300 text-indigo-600" />
                            Tropa Activa en Operación
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showEditTroopModal = false"
                            class="px-3 py-1.5 text-xs bg-slate-100 text-slate-700 rounded-lg cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="formEditTroop.processing"
                            class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg cursor-pointer">
                            Actualizar Tropa
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: ALTA DE PERSONAL                                  -->
        <!-- ======================================================== -->
        <div v-if="showUserModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
                <h3 class="text-sm font-bold text-slate-900 mb-4 uppercase">Alta de Personal de Campo</h3>
                <form @submit.prevent="submitUser" class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nombre Completo</label>
                            <input v-model="formUser.name" type="text" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Correo Electrónico</label>
                            <input v-model="formUser.email" type="email" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Cédula / Documento</label>
                            <input v-model="formUser.document_id" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Departamento</label>
                            <input v-model="formUser.department" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Municipio</label>
                            <input v-model="formUser.city" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Vigencia Operativa</label>
                            <input v-model="formUser.expires_at" type="date"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Rol Operativo</label>
                            <select v-model="formUser.role" class="w-full text-xs rounded-lg border-slate-300">
                                <option value="Coordinador">Coordinador</option>
                                <option value="Encuestador">Encuestador</option>
                            </select>
                        </div>
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Contraseña</label>
                            <input v-model="formUser.password" type="password" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showUserModal = false"
                            class="px-3 py-1.5 text-xs bg-slate-100 text-slate-700 rounded-lg cursor-pointer">Cancelar</button>
                        <button type="submit" :disabled="formUser.processing"
                            class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg cursor-pointer">Guardar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: EDITAR PERSONAL                                   -->
        <!-- ======================================================== -->
        <div v-if="showEditUserModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
                <h3 class="text-sm font-bold text-slate-900 mb-4 uppercase">Editar Personal</h3>
                <form @submit.prevent="submitEditUser" class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nombre Completo</label>
                            <input v-model="formEditUser.name" type="text" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Correo Electrónico</label>
                            <input v-model="formEditUser.email" type="email" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Cédula</label>
                            <input v-model="formEditUser.document_id" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Departamento</label>
                            <input v-model="formEditUser.department" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Municipio</label>
                            <input v-model="formEditUser.city" type="text"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Vigencia</label>
                            <input v-model="formEditUser.expires_at" type="date"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Rol Operativo</label>
                            <select v-model="formEditUser.role" class="w-full text-xs rounded-lg border-slate-300">
                                <option value="Coordinador">Coordinador</option>
                                <option value="Encuestador">Encuestador</option>
                            </select>
                        </div>
                        <div class="col-span-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nueva Contraseña
                                (Opcional)</label>
                            <input v-model="formEditUser.password" type="password"
                                placeholder="Dejar en blanco para no modificar"
                                class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showEditUserModal = false"
                            class="px-3 py-1.5 text-xs bg-slate-100 text-slate-700 rounded-lg cursor-pointer">Cancelar</button>
                        <button type="submit" :disabled="formEditUser.processing"
                            class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg cursor-pointer">
                            Actualizar Personal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: IMPORTACIÓN MASIVA DE PERSONAL                    -->
        <!-- ======================================================== -->
        <div v-if="showImportModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 uppercase">Importación Masiva de Personal</h3>
                        <p class="text-xs text-slate-500">Carga encuestadores y cuadrillas mediante archivo Excel o CSV.
                        </p>
                    </div>
                    <a :href="route('admin.troops.template.download')"
                        class="text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-2.5 py-1.5 rounded-lg border border-indigo-100 transition">
                        Descargar Plantilla (.xlsx)
                    </a>
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-800 mb-4 space-y-1">
                    <p class="font-bold">⚠️ Reglas de seguridad y formato:</p>
                    <p>• Solo se permite cargar roles <strong>Coordinador</strong> o <strong>Encuestador</strong>.</p>
                    <p>• Si se incluye el nombre de la tropa, el sistema la vinculará o creará automáticamente.</p>
                    <p>• La vigencia debe ir en formato <code>AAAA-MM-DD</code> o dejarse vacía si es indefinida.</p>
                </div>

                <form @submit.prevent="submitImport" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Archivo Excel (.xlsx, .xls)
                            o
                            CSV</label>
                        <input type="file" accept=".xlsx,.xls,.csv" required
                            @change="formImport.file = $event.target.files[0]"
                            class="w-full text-xs file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-lg p-1" />
                        <span v-if="formImport.errors.file" class="text-xs text-red-600 font-semibold block mt-1">
                            {{ formImport.errors.file }}
                        </span>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showImportModal = false"
                            class="px-3.5 py-1.5 text-xs bg-slate-100 text-slate-700 rounded-lg cursor-pointer hover:bg-slate-200 transition">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="formImport.processing"
                            class="px-4 py-1.5 text-xs font-bold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 cursor-pointer transition">
                            {{ formImport.processing ? 'Procesando datos...' : 'Comenzar Importación' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: AGREGAR PREGUNTA                                  -->
        <!-- ======================================================== -->
        <div v-if="showQuestionModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div
                class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl border border-slate-200 max-h-[90vh] overflow-y-auto">
                <h3 class="text-sm font-bold text-slate-900 mb-4 uppercase">Nueva Pregunta</h3>
                <form @submit.prevent="submitQuestion" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">
                            Sección / Subtítulo <span class="text-slate-400 font-normal">(Opcional)</span>
                        </label>
                        <input v-model="formQuestion.section" list="survey-sections-list" type="text"
                            placeholder="Ej: 1. Identificación de la visita"
                            class="w-full text-xs rounded-lg border-slate-300" />
                        <datalist id="survey-sections-list">
                            <option v-for="sec in existingSections" :key="sec" :value="sec" />
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Enunciado</label>
                        <input v-model="formQuestion.title" type="text" required
                            placeholder="Ej: ¿Tiene acceso a agua potable continua?"
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Tipo de Respuesta</label>
                            <select v-model="formQuestion.type" class="w-full text-xs rounded-lg border-slate-300">
                                <option value="single_choice">Selección Única</option>
                                <option value="multiple_choice">Selección Múltiple</option>
                                <option value="text">Texto Corto</option>
                                <option value="textarea">Texto Libre</option>
                                <option value="number">Numérica</option>
                            </select>
                        </div>
                        <div class="flex items-center pt-4">
                            <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" v-model="formQuestion.is_required"
                                    class="rounded border-slate-300 text-indigo-600" />
                                Obligatoria
                            </label>
                        </div>
                    </div>

                    <div v-if="['single_choice', 'multiple_choice'].includes(formQuestion.type)"
                        class="space-y-2 pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 uppercase">Opciones de Respuesta</label>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="addOtherOption"
                                    class="text-xs text-amber-700 font-bold hover:underline cursor-pointer">
                                    + Opción "Otra"
                                </button>
                                <button type="button" @click="addOption"
                                    class="text-xs text-indigo-600 font-bold hover:underline cursor-pointer">
                                    + Agregar Opción
                                </button>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400">
                            Si agregas la opción <strong>"Otra"</strong>, la app móvil habilitará un campo de texto para
                            especificar cuál.
                        </p>
                        <div v-for="(opt, idx) in formQuestion.options" :key="idx" class="flex items-center gap-2">
                            <input v-model="formQuestion.options[idx]" type="text" required
                                placeholder="Texto de la opción" class="w-full text-xs rounded-lg border-slate-300" />
                            <button type="button" @click="removeOption(idx)"
                                class="text-red-500 font-bold text-sm px-1 cursor-pointer">✕</button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showQuestionModal = false"
                            class="px-3 py-1.5 text-xs bg-slate-100 text-slate-700 rounded-lg cursor-pointer">Cancelar</button>
                        <button type="submit" :disabled="formQuestion.processing"
                            class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg cursor-pointer">
                            Guardar Pregunta
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- MODAL: EDITAR PREGUNTA                                   -->
        <!-- ======================================================== -->
        <div v-if="showEditQuestionModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div
                class="bg-white rounded-xl max-w-lg w-full p-6 shadow-xl border border-slate-200 max-h-[90vh] overflow-y-auto">
                <h3 class="text-sm font-bold text-slate-900 mb-4 uppercase">Editar Pregunta</h3>
                <form @submit.prevent="submitEditQuestion" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">
                            Sección / Subtítulo <span class="text-slate-400 font-normal">(Opcional)</span>
                        </label>
                        <input v-model="formEditQuestion.section" list="survey-sections-list" type="text"
                            placeholder="Ej: 1. Identificación de la visita"
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Enunciado</label>
                        <input v-model="formEditQuestion.title" type="text" required
                            class="w-full text-xs rounded-lg border-slate-300" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Tipo de Respuesta</label>
                            <select v-model="formEditQuestion.type" class="w-full text-xs rounded-lg border-slate-300">
                                <option value="single_choice">Selección Única</option>
                                <option value="multiple_choice">Selección Múltiple</option>
                                <option value="text">Texto Corto</option>
                                <option value="textarea">Texto Libre</option>
                                <option value="number">Numérica</option>
                            </select>
                        </div>
                        <div class="flex items-center pt-4">
                            <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" v-model="formEditQuestion.is_required"
                                    class="rounded border-slate-300 text-indigo-600" />
                                Obligatoria
                            </label>
                        </div>
                    </div>

                    <div v-if="['single_choice', 'multiple_choice'].includes(formEditQuestion.type)"
                        class="space-y-2 pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-slate-700 uppercase">Opciones</label>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="addEditOtherOption"
                                    class="text-xs text-amber-700 font-bold hover:underline cursor-pointer">
                                    + Opción "Otra"
                                </button>
                                <button type="button" @click="addEditOption"
                                    class="text-xs text-indigo-600 font-bold hover:underline cursor-pointer">
                                    + Agregar Opción
                                </button>
                            </div>
                        </div>
                        <div v-for="(opt, idx) in formEditQuestion.options" :key="idx" class="flex items-center gap-2">
                            <input v-model="formEditQuestion.options[idx]" type="text" required
                                class="w-full text-xs rounded-lg border-slate-300" />
                            <button type="button" @click="removeEditOption(idx)"
                                class="text-red-500 font-bold text-sm px-1 cursor-pointer">✕</button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showEditQuestionModal = false"
                            class="px-3 py-1.5 text-xs bg-slate-100 text-slate-700 rounded-lg cursor-pointer">Cancelar</button>
                        <button type="submit" :disabled="formEditQuestion.processing"
                            class="px-3 py-1.5 text-xs font-bold bg-indigo-600 text-white rounded-lg cursor-pointer">
                            Actualizar Pregunta
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </AuthenticatedLayout>
</template>