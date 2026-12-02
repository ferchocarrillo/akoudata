<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Configuraciones transversales y permisos base
        $this->call([
            SettingSeeder::class,
            PermissionSeeder::class,
        ]);

        // 2. Asegurar la existencia de los tres roles clave
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Administrador']);
        $coordinatorRole = Role::firstOrCreate(['name' => 'Coordinador']);
        $surveyorRole = Role::firstOrCreate(['name' => 'Encuestador']);

        // 3. Usuario Super Administrador (el original del sistema)
        $superAdmin = User::firstOrCreate([
            'email' => 'admin@admin.com',
        ], [
            'name' => 'Test User (Superadmin)',
            'password' => Hash::make('password'),
        ]);

        if (!$superAdmin->hasRole($superAdminRole->name)) {
            $superAdmin->assignRole($superAdminRole);
        }

        // 4. Usuario Coordinador de prueba
        $coordinator = User::firstOrCreate([
            'email' => 'coordinador@encuestas.test',
        ], [
            'name' => 'Coordinador Zona Centro',
            'password' => Hash::make('password'),
        ]);

        if (!$coordinator->hasRole($coordinatorRole->name)) {
            $coordinator->assignRole($coordinatorRole);
        }

        // 5. Usuario Encuestador de prueba (para autenticarse desde Flutter)
        $surveyor = User::firstOrCreate([
            'email' => 'encuestador@encuestas.test',
        ], [
            'name' => 'Encuestador Campo 1',
            'password' => Hash::make('password'),
        ]);

        if (!$surveyor->hasRole($surveyorRole->name)) {
            $surveyor->assignRole($surveyorRole);
        }

        // 6. Cargar la encuesta de diagnóstico de Madrid al final
        $this->call([
            MadridDiagnosisSurveySeeder::class,
        ]);
    }
}
