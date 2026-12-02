<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Superadmin
        $admin = User::firstOrCreate(
            ['email' => 'admin@encuestas.test'],
            [
                'name' => 'Super Administrador',
                'password' => Hash::make('password'),
            ]
        );
        $admin->syncRoles(['superadmin']);

        // 2. Coordinador
        $coord = User::firstOrCreate(
            ['email' => 'coordinador@encuestas.test'],
            [
                'name' => 'Coordinador Regional',
                'password' => Hash::make('password'),
            ]
        );
        $coord->syncRoles(['coordinador']);

        // 3. Encuestador
        $surveyor = User::firstOrCreate(
            ['email' => 'encuestador@encuestas.test'],
            [
                'name' => 'Encuestador de Campo 1',
                'password' => Hash::make('password'),
            ]
        );
        $surveyor->syncRoles(['encuestador']);
    }
}
