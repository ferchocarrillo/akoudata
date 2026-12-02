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
        Schema::create('survey_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('help_text')->nullable();

            // Tipos de campo para renderizar en Flutter y Vue
            $table->enum('type', [
                'text',
                'textarea',
                'single_choice',
                'multiple_choice',
                'rating',
                'boolean'
            ]);

            // Opciones de selección (para single_choice y multiple_choice)
            $table->json('options')->nullable();

            // Imágenes de apoyo o referencia asociadas a la pregunta
            $table->json('images')->nullable();

            $table->boolean('is_required')->default(true);
            $table->integer('order')->default(0);
            $table->json('validation_rules')->nullable(); // Ej: min, max, longitud
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('survey_questions');
    }
};
