<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Definir la lista de permisos del motor transversal
        $permissions = [
            'ver dashboard',
            'gestionar configuracion',
            'gestionar usuarios',
            'gestionar roles y permisos',
            'gestionar pqr',
            'gestionar documentos legales',
            
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 2. Crear un rol por defecto de Super Administrador y asignarle todo
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Administrador']);
        $superAdminRole->givePermissionTo(Permission::all());

        // 3. Crear un rol básico para usuarios estándar
        $userRole = Role::firstOrCreate(['name' => 'Usuario']);
        $userRole->givePermissionTo([
            'ver dashboard',
            'gestionar pqr', // Para que puedan enviar PQRS
        ]);
    }
}
