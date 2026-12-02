<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar la caché en memoria de Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permisos del Sistema
        $permissions = [
            // Administración General y Motor
            'gestionar configuracion del motor',
            'gestionar roles y permisos',
            'gestionar usuarios',
            'gestionar documentos legales',

            // Módulo de Encuestas y Preguntas
            'gestionar encuestas',
            'surveys.view',
            'surveys.create',
            'surveys.edit',
            'surveys.delete',
            'surveys.assign-coordinators',

            // Tropas y Despliegue en Campo
            'gestionar tropas',
            'troops.view',
            'troops.create',
            'troops.edit',
            'troops.delete',

            // Coordinación y Planillas Físicas
            'sheets.view',
            'sheets.create',
            'sheets.assign-surveyors',
            'sheets.print',

            // Campo / Operación Móvil (API Flutter)
            'surveys.execute',
            'sheets.open',
            'sheets.close',

            // Auditoría, Mapa de Calor, Nómina y Descargas
            'audit.view-dashboard',
            'audit.view-heatmap',
            'audit.view-payroll',
            'audit.export-excel',
            'audit.export-pdf',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 2. Definición de Roles (Nombres estándar usados en la aplicación)

        // Super Administrador: Acceso absoluto a todo el ecosistema
        $superAdmin = Role::firstOrCreate(['name' => 'Super Administrador']);
        $superAdmin->syncPermissions(Permission::all());

        // Coordinador: Gestiona sus tropas, encuestas asignadas, emite planillas y audita
        $coordinator = Role::firstOrCreate(['name' => 'Coordinador']);
        $coordinator->syncPermissions([
            'gestionar encuestas',
            'gestionar tropas',
            'surveys.view',
            'troops.view',
            'troops.create',
            'troops.edit',
            'sheets.view',
            'sheets.create',
            'sheets.assign-surveyors',
            'sheets.print',
            'audit.view-dashboard',
            'audit.view-heatmap',
            'audit.view-payroll',
            'audit.export-excel',
            'audit.export-pdf',
        ]);

        // Encuestador: Solo interacción con la app móvil (apertura de planilla, diligenciamiento y cierre)
        $surveyor = Role::firstOrCreate(['name' => 'Encuestador']);
        $surveyor->syncPermissions([
            'surveys.execute',
            'sheets.open',
            'sheets.close',
        ]);
    }
}
