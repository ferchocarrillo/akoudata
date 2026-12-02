<?php

use App\Http\Controllers\Admin\CoordinatorAssignmentController;
use App\Http\Controllers\Admin\LegalDocumentController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SurveyAuditController;
use App\Http\Controllers\Admin\SurveySheetPdfBatchController;
use App\Http\Controllers\Admin\SurveySheetPrintController;
use App\Http\Controllers\Admin\SurveyWebController;
use App\Http\Controllers\Admin\TroopController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PqrController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| 1. RUTAS PÚBLICAS
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin'       => Route::has('login'),
        'canRegister'    => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion'     => PHP_VERSION,
    ]);
});

Route::get('/terminos-y-condiciones', function () {
    $document = \App\Models\LegalDocument::where('is_active', true)->latest()->first();
    return Inertia::render('Legal/View', [
        'document' => $document,
    ]);
})->name('legal.public');

/*
|--------------------------------------------------------------------------
| 2. RUTAS DE USUARIO AUTENTICADO
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
    $user = $request->user();

    $hasGlobalCampaignAccess = $user->hasRole('Super Administrador');

    $globalStats = null;
    $campaigns = [];

    if ($hasGlobalCampaignAccess) {
        $totalResponses = \App\Models\SurveyResponse::count();
        $flaggedResponses = \App\Models\SurveyResponse::where('is_flagged', true)->count();

        $globalStats = [
            'total_surveys'      => \App\Models\Survey::count(),
            'active_surveys'     => \App\Models\Survey::where('status', 'published')->count(),
            'total_responses'    => $totalResponses,
            'valid_rate'         => $totalResponses > 0
                ? round((($totalResponses - $flaggedResponses) / $totalResponses) * 100, 1)
                : 100,
            'total_troops'       => \App\Models\Troop::count(),
            'total_surveyors'    => \App\Models\User::role('Encuestador')->count(),
            'audited_sheets'     => \App\Models\SurveySheet::whereIn('status', ['approved', 'closed', 'completed'])->count(),
            'pending_pqrs'       => \App\Models\Pqr::where('status', 'pending')->count(),
        ];

        $campaigns = \App\Models\Survey::withCount('responses')
            ->latest()
            ->take(12)
            ->get();
    } else {
        $campaigns = \App\Models\Survey::withCount('responses')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('coordinators', fn($sq) => $sq->where('users.id', $user->id))
                    ->orWhereHas('troops', fn($sq) => $sq->where('coordinator_id', $user->id));
            })
            ->latest()
            ->take(6)
            ->get();
    }

    return Inertia::render('Dashboard', [
        'globalStats' => $globalStats,
        'campaigns'   => $campaigns,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // PQRS
    Route::get('/pqr', [PqrController::class, 'index'])->name('pqr.index');
    Route::post('/pqr', [PqrController::class, 'store'])->name('pqr.store');
    Route::patch('/pqr/{pqr}', [PqrController::class, 'update'])->name('pqr.update');
});

/*
|--------------------------------------------------------------------------
| 3. MÓDULO DE ADMINISTRACIÓN (prefix: admin, name: admin.)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {

    // Configuración general
    Route::middleware([\Spatie\Permission\Middleware\PermissionMiddleware::using('gestionar configuracion del motor')])->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // Gestión global de Usuarios, Roles y Permisos
    Route::middleware([\Spatie\Permission\Middleware\PermissionMiddleware::using('gestionar roles y permisos')])->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::delete('/users/bulk-destroy', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/roles', [RolePermissionController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RolePermissionController::class, 'storeRole'])->name('roles.store');
        Route::post('/roles/{role}/permissions', [RolePermissionController::class, 'updateRolePermissions'])->name('roles.permissions.update');
        Route::post('/users/{user}/role', [RolePermissionController::class, 'assignRoleToUser'])->name('users.role.assign');
    });

    // Gestión de Tropas, Personal de Campo y Cargas Masivas
    Route::get('/troops', [TroopController::class, 'index'])->name('troops.index');
    Route::post('/troops', [TroopController::class, 'storeTroop'])->name('troops.store');
    Route::put('/troops/{troop}', [TroopController::class, 'updateTroop'])->name('troops.update');
    Route::delete('/troops/{troop}', [TroopController::class, 'destroyTroop'])->name('troops.destroy');

    // Alta y modificación de personal (Coordinadores / Encuestadores)
    Route::post('/troops/users', [TroopController::class, 'storeUser'])->name('troops.users.store');
    Route::put('/troops/users/{user}', [TroopController::class, 'updateUser'])->name('troops.users.update');

    // Descarga de plantilla oficial CSV
    Route::get('/troops/template/download', [TroopController::class, 'downloadTemplate'])->name('troops.template.download');

    // Documentos legales
    Route::middleware([\Spatie\Permission\Middleware\PermissionMiddleware::using('gestionar documentos legales')])->group(function () {
        Route::get('/legal', [LegalDocumentController::class, 'index'])->name('legal.index');
        Route::post('/legal', [LegalDocumentController::class, 'store'])->name('legal.store');
        Route::delete('/legal/{legalDocument}', [LegalDocumentController::class, 'destroy'])->name('legal.destroy');
    });

    // Gestión Web de Encuestas y Preguntas
    Route::resource('surveys', SurveyWebController::class);
    Route::post('surveys/{survey}/questions', [SurveyWebController::class, 'storeQuestion'])->name('surveys.questions.store');
    Route::put('questions/{question}', [SurveyWebController::class, 'updateQuestion'])->name('questions.update');
    Route::delete('questions/{question}', [SurveyWebController::class, 'destroyQuestion'])->name('questions.destroy');

    // Operación de Campaña, Asignaciones, Auditoría y Planillas
    Route::prefix('surveys/{survey}')->name('surveys.')->group(function () {
        // Asignación de Coordinadores a la Encuesta
        Route::post('/coordinators', [CoordinatorAssignmentController::class, 'assignCoordinators'])
            ->name('coordinators.assign');

        // Importación masiva de personal asignado a esta campaña
        Route::post('/personnel/import', [TroopController::class, 'importPersonnel'])
            ->name('personnel.import');

        // Emisión masiva de planillas clásica (sin imprimir)
        Route::post('/sheets/generate', [CoordinatorAssignmentController::class, 'generateSheets'])
            ->name('sheets.generate');

        // Contingencia Digital: Generar o recuperar código/QR individual sin imprimir ni anular planillas existentes
        Route::post('/sheets/digital-code', [SurveySheetPrintController::class, 'generateOrRetrieveDigital'])
            ->name('sheets.digital.code');

        // Emisión e Impresión directa unificada en un solo paso
        Route::post('/sheets/generate-and-print', [SurveySheetPrintController::class, 'generateAndPrint'])
            ->name('sheets.generate.print');

        // Vista de impresión y reimpresión de planillas
        Route::get('/sheets/print', [SurveySheetPrintController::class, 'print'])
            ->name('sheets.print');

        // Descarga de PDF consolidado (encuesta completa o filtrado por ?troop_id=X)
        Route::get('/sheets/download-pdf', [SurveySheetPdfBatchController::class, 'downloadBatchPdf'])
            ->name('sheets.download.pdf');

        // Auditoría, Mapa, Analítica y Nómina
        Route::get('/analytics', [SurveyWebController::class, 'analytics'])
            ->name('analytics');

        Route::get('/audit/dashboard', [SurveyAuditController::class, 'dashboard'])
            ->name('audit.dashboard');

        Route::get('/audit/heatmap-data', [SurveyAuditController::class, 'heatmapData'])
            ->name('audit.heatmap.data');

        Route::get('/audit/payroll', [SurveyAuditController::class, 'payrollControl'])
            ->name('audit.payroll');

        // Auditoría visual de planillas (Acta inicial vs. Acta firmada)
        Route::get('/audit/sheets', [SurveyAuditController::class, 'auditSheets'])
            ->name('audit.sheets');

        Route::post('/audit/sheets/{sheet}/review', [SurveyAuditController::class, 'reviewSheet'])
            ->name('audit.sheets.review');

        // Exportaciones (CSV/Excel Consolidado, Nómina y Ficha Técnica)
        Route::get('/export/consolidated', [SurveyAuditController::class, 'exportConsolidated'])
            ->name('export.consolidated');

        Route::get('/export/payroll', [SurveyAuditController::class, 'exportPayroll'])
            ->name('export.payroll');

        Route::get('/export/technical-sheet', [SurveyAuditController::class, 'exportTechnicalSheet'])
            ->name('export.technical-sheet');

        // Reportes Ejecutivos e Integridad (Exclusivo Super Administrador y Gerente de Campaña)
        Route::middleware([\Spatie\Permission\Middleware\RoleMiddleware::using('Super Administrador|GERENTE DE CAMPAÑA|Gerente de Campaña')])->group(function () {
            Route::get('/export/raw-data', [SurveyAuditController::class, 'exportRawExcel'])
                ->name('export.raw');

            Route::get('/export/executive-pdf', [SurveyAuditController::class, 'exportExecutivePdf'])
                ->name('export.executive.pdf');
        });
    });

    // Descarga de PDF individual de planilla (por persona)
    Route::get('/sheets/{sheet}/pdf', [SurveyAuditController::class, 'downloadSheetPdf'])
        ->name('sheets.pdf');
});

// Rutas públicas legales para AkouData (sin middleware auth)
Route::prefix('documentos-legales')->group(function () {
    Route::get('/politica-privacidad', function () {
        $path = public_path('legal/politica-privacidad.pdf');
        abort_unless(file_exists($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Politica-Tratamiento-Datos-AkouData.pdf"',
        ]);
    })->name('legal.privacy');

    Route::get('/terminos-condiciones', function () {
        $path = public_path('legal/terminos-condiciones.pdf');
        abort_unless(file_exists($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Terminos-y-Condiciones-AkouData.pdf"',
        ]);
    })->name('legal.terms');
});

/*
|--------------------------------------------------------------------------
| 4. RUTAS DE AUTENTICACIÓN WEB (Breeze)
|--------------------------------------------------------------------------
*/
require __DIR__ . '/auth.php';
