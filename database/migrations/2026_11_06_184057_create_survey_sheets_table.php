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
        Schema::create('survey_sheets', function (Blueprint $table) {
            $table->id();

            // Jerarquía
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->foreignId('coordinator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('surveyor_id')->constrained('users')->cascadeOnDelete(); // Encuestador asignado

            // Código único / Llave de apertura (QR o código alfanumérico impreso en la planilla)
            $table->string('code')->unique();

            // Estado: 'assigned' (asignada), 'opened' (en campo), 'closed' (finalizada), 'approved' (auditada nómina)
            $table->enum('status', ['assigned', 'opened', 'closed', 'approved', 'rejected'])->default('assigned');

            // Auditoría de Apertura (Planilla en blanco)
            $table->string('blank_photo_path')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->decimal('opened_latitude', 10, 7)->nullable();
            $table->decimal('opened_longitude', 10, 7)->nullable();

            // Auditoría de Cierre (Planilla con firmas)
            $table->string('signed_photo_path')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->decimal('closed_latitude', 10, 7)->nullable();
            $table->decimal('closed_longitude', 10, 7)->nullable();

            // Verificación y Nómina
            $table->unsignedInteger('reported_surveys_count')->default(0); // Número anotado en físico / esperado
            $table->unsignedInteger('digital_surveys_count')->default(0);  // Contador real de la app al cerrar
            $table->text('notes')->nullable();

            $table->timestamps();

            // Índices de consulta rápida
            $table->index(['survey_id', 'surveyor_id']);
            $table->index(['surveyor_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('survey_sheets');
    }
};
