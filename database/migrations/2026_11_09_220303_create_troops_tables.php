<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla de Tropas subordinada a la Encuesta y con ubicación geográfica
        Schema::create('troops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->string('name'); // ej: "Tropa Kennedy Central"
            $table->text('description')->nullable();
            $table->string('department')->nullable(); // ej: Cundinamarca
            $table->string('city')->nullable();       // ej: Madrid
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Tabla pivote: Encuestadores asignados a cada tropa de la campaña
        Schema::create('troop_surveyor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('troop_id')->constrained('troops')->cascadeOnDelete();
            $table->foreignId('surveyor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['troop_id', 'surveyor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('troop_surveyor');
        Schema::dropIfExists('troops');
    }
};
