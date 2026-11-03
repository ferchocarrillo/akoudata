<?php

use App\Http\Controllers\Admin\LegalDocumentController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\PqrController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
--------------------------------------------------------------------------
 Web Routes
|--------------------------------------------------------------------------
*/

/* 
==========================================
| 1. RUTAS PÚBLICAS
==========================================
*/

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Ruta pública para utilizacion de documentacion legal de la plataforma, como terminos y condiciones, politicas de privacidad, etc.
Route::get('/terminos-y-condiciones', function () {
    $document = \App\Models\LegalDocument::where('is_active', true)->latest()->first();
    return Inertia::render('Legal/View', [
        'document' => $document,
    ]);
})->name('legal.public');


/*
=========================================
| 2. RUTAS DE USUARIO (Autenticadas)
==========================================
*/
Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Rutas para el módulo de PQRS
    Route::get('/pqr', [PqrController::class, 'index'])->name('pqr.index');
    Route::post('/pqr', [PqrController::class, 'store'])->name('pqr.store');
    Route::patch('/pqr/{pqr}', [PqrController::class, 'update'])->name('pqr.update');


});


Route::middleware([\Spatie\Permission\Middleware\PermissionMiddleware::using('gestionar roles y permisos')])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});




/*
==========================================
| 3. MÓDULO TRANSVERSAL: Panel de Administración
 ==========================================
*/
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    // Configuración general del sistema e interruptores de módulos
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Roles y permisos protegidos por el middleware de Spatie*/
    Route::middleware([\Spatie\Permission\Middleware\PermissionMiddleware::using('gestionar roles y permisos')])->group(function () {
        Route::get('/roles', [RolePermissionController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RolePermissionController::class, 'storeRole'])->name('roles.store');
        Route::post('/roles/{role}/permissions', [RolePermissionController::class, 'updateRolePermissions'])->name('roles.permissions.update');
        Route::post('/users/{user}/role', [RolePermissionController::class, 'assignRoleToUser'])->name('users.role.assign');
    });

    // Documentos legales
    Route::get('/legal', [LegalDocumentController::class, 'index'])->name('legal.index');
    Route::post('/legal', [LegalDocumentController::class, 'store'])->name('legal.store');
    Route::delete('/legal/{legalDocument}', [LegalDocumentController::class, 'destroy'])->name('legal.destroy');

});


/* 
==========================================
 4. RUTAS DE AUTENTICACIÓN (Breeze)
==========================================
*/
require __DIR__.'/auth.php';