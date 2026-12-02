<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SurveyAdminController;
use App\Http\Controllers\Api\SurveyAnalyticsController;
use App\Http\Controllers\Api\SurveyApiController;
use App\Http\Controllers\Api\SurveySheetActivationController;
use App\Http\Controllers\Api\SurveySheetController;
use App\Http\Controllers\Api\SurveySyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // 1. Rutas Públicas (Autenticación móvil)
    Route::post('/login', [AuthController::class, 'login']);

    // 2. Rutas Protegidas (Token Bearer vía Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        // Catálogo de Encuestas para el Encuestador
        Route::get('/surveys', [SurveyApiController::class, 'index']);
        Route::get('/surveys/{survey}', [SurveyApiController::class, 'show']);
        Route::post('/surveys/{survey}/responses', [SurveyApiController::class, 'storeResponse']);

        // Ciclo de Vida de la Planilla en Terreno (Llave de Auditoría)
        Route::prefix('sheets')->group(function () {
            Route::post('/verify', [SurveySheetController::class, 'verify']);
            Route::post('/open', [SurveySheetActivationController::class, 'open']);
            Route::post('/close', [SurveySheetController::class, 'closeByCode']);
            Route::post('/{sheet}/open', [SurveySheetController::class, 'open']);
            Route::post('/{sheet}/close', [SurveySheetController::class, 'close']);
        });
        // Sincronización en Lote (Offline-first Flutter)
        Route::post('/surveys/sync', [SurveySyncController::class, 'sync']);

        // Administración Rápida de Preguntas
        Route::prefix('admin')->group(function () {
            Route::post('/surveys/{survey}/questions', [SurveyAdminController::class, 'storeQuestion']);
            Route::put('/questions/{question}', [SurveyAdminController::class, 'updateQuestion']);
            Route::delete('/questions/{question}', [SurveyAdminController::class, 'destroyQuestion']);
            Route::post('/surveys/{survey}/questions/reorder', [SurveyAdminController::class, 'reorderQuestions']);
        });

        Route::middleware('auth:web,sanctum')->prefix('analytics')->group(function () {
            Route::get('/surveys/{survey}/dashboard', [SurveyAnalyticsController::class, 'dashboardSummary'])
                ->name('api.analytics.dashboard');
            Route::get('/surveys/{survey}/heatmap-points', [SurveyAnalyticsController::class, 'heatmapPoints'])
                ->name('api.analytics.heatmap');
        });
    });
});
