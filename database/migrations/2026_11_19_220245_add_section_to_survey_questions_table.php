<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('survey_questions', function (Blueprint $table) {
            $table->string('section')->nullable()->after('survey_id');
        });

        // Asegura que 'number' exista en la columna type tanto en MySQL como en otros motores
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE survey_questions MODIFY COLUMN type ENUM('text','textarea','number','single_choice','multiple_choice','rating','boolean') NOT NULL"
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE survey_questions MODIFY COLUMN type ENUM('text','textarea','single_choice','multiple_choice','rating','boolean') NOT NULL"
            );
        }

        Schema::table('survey_questions', function (Blueprint $table) {
            $table->dropColumn('section');
        });
    }
};
