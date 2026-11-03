<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Ejecutamos los seeders del motor transversal y permisos
        $this->call([
            SettingSeeder::class,
            PermissionSeeder::class,
        ]);

        // 2. Usuario de prueba por defecto
        $user = User::firstOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'password' => bcrypt('password'),
        ]);

        // 3. Asignar el rol de Super Administrador de forma segura (evita duplicados si se corre varias veces)
        if (!$user->hasRole('Super Administrador')) {
            $user->assignRole('Super Administrador');
        }
    }
}
