<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();

            // Creador original (Superadmin o Admin)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'published', 'closed'])->default('draft');

            // Ventana de vigencia
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            // Metas operativas para Coordinadores y Nómina
            $table->unsignedInteger('target_responses')->default(0); // Meta global de encuestas requeridas
            $table->unsignedInteger('surveys_per_sheet')->default(20); // Capacidad estándar de firmas por planilla

            // Parámetros antifraude para auditoría de campo
            $table->unsignedInteger('min_duration_seconds')->default(120); // Tiempo mínimo creíble de llenado
            $table->unsignedInteger('min_interval_seconds')->default(60);  // Tiempo mínimo creíble entre encuestas
            $table->boolean('requires_gps')->default(true); // Exigir coordenadas satelitales obligatorias

            $table->timestamps();

            // Índice para consultas de listados activos
            $table->index(['status', 'starts_at', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surveys');
    }
};
