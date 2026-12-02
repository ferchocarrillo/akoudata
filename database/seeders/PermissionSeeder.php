<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar la memoria caché de Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Módulos Base del Boilerplate (Administración y Módulos Activos)
        $corePermissions = [
            'ver dashboard',

            // Administración
            'gestionar configuracion del motor', // Configuración de estilos, marca, logo, parámetros
            'gestionar roles y permisos',
            'gestionar usuarios',

            // Módulos Activos
            'gestionar soporte y pqrs',
            'crear soporte y pqrs',             // Para usuarios estándar
            'gestionar documentos legales',
        ];

        // 2. Módulo Especializado: Gestión de Encuestas y Operación de Campo
        $surveyPermissions = [
            // Administración Maestra (Superadmin)
            'gestionar encuestas',
            'crear encuestas',
            'editar encuestas',
            'eliminar encuestas',
            'asignar coordinadores a encuestas',

            // Nivel Coordinador
            'ver encuestas asignadas',
            'generar planillas de firmas',
            'asignar planillas a encuestadores',
            'imprimir planillas fisicas',

            // Operación Móvil de Campo (Encuestador Flutter)
            'acceder app movil',
            'abrir planilla con foto',
            'capturar encuestas',
            'cerrar planilla con firmas',

            // Auditoría, Control de Gestión y Nómina
            'ver control de gestion',
            'ver mapa de calor',
            'auditar consistencia de firmas',
            'descargar consolidado excel',
            'descargar nomina pdf',
        ];

        $allPermissions = array_merge($corePermissions, $surveyPermissions);

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 3. ROL: Super Administrador (Acceso absoluto a la plataforma)
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Administrador']);
        $superAdminRole->syncPermissions(Permission::all());

        // 4. ROL: Coordinador (Gestión de sus encuestas, equipo en terreno, mapa y nómina)
        $coordinatorRole = Role::firstOrCreate(['name' => 'Coordinador']);
        $coordinatorRole->syncPermissions([
            'ver dashboard',
            'ver encuestas asignadas',
            'generar planillas de firmas',
            'asignar planillas a encuestadores',
            'imprimir planillas fisicas',
            'ver control de gestion',
            'ver mapa de calor',
            'auditar consistencia de firmas',
            'descargar consolidado excel',
            'descargar nomina pdf',
        ]);

        // 5. ROL: Encuestador (Exclusivo para la aplicación móvil)
        $surveyorRole = Role::firstOrCreate(['name' => 'Encuestador']);
        $surveyorRole->syncPermissions([
            'acceder app movil',
            'abrir planilla con foto',
            'capturar encuestas',
            'cerrar planilla con firmas',
        ]);

        // 6. ROL: Usuario estándar / Cliente
        $userRole = Role::firstOrCreate(['name' => 'Usuario']);
        $userRole->syncPermissions([
            'ver dashboard',
            'crear soporte y pqrs',
        ]);
    }
}
