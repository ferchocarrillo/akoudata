<?php

namespace App\Services;

use App\Models\Survey;
use App\Models\Troop;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Spatie\Permission\PermissionRegistrar;

class PersonnelImportService
{
    public function importFromFile(UploadedFile $file, Survey $survey): array
    {
        // 1. Evitar que SQLite intente crear archivos temporales en disco
        try {
            DB::statement('PRAGMA temp_store = MEMORY;');
            DB::statement('PRAGMA busy_timeout = 30000;');
        } catch (\Throwable $e) {
            // Ignorar si el driver no lo soporta directamente
        }

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        } catch (\Exception $e) {
            throw ValidationException::withMessages(['file' => 'No se pudo leer el archivo: ' . $e->getMessage()]);
        }

        if (empty($sheetData) || count($sheetData) < 2) {
            throw ValidationException::withMessages(['file' => 'El archivo no contiene filas de datos.']);
        }

        $rawHeaders = array_shift($sheetData);
        $headers = [];
        foreach ($rawHeaders as $col => $headerName) {
            if ($headerName) {
                $headers[$col] = strtolower(trim((string) $headerName));
            }
        }

        $results = [
            'created' => 0,
            'updated' => 0,
            'errors'  => [],
        ];

        // Limpiar caché de Spatie antes de comenzar
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rowNumber = 1;

        foreach ($sheetData as $row) {
            $rowNumber++;

            $data = [];
            foreach ($headers as $col => $key) {
                $data[$key] = isset($row[$col]) ? trim((string) $row[$col]) : '';
            }

            $email     = strtolower($data['email'] ?? '');
            $name      = $data['nombre'] ?? '';
            $rawRole   = ucfirst(strtolower($data['rol'] ?? 'Encuestador'));
            $password  = !empty($data['password']) ? $data['password'] : 'Campo' . date('Y') . '*';
            $troopName = !empty($data['tropa']) ? trim((string) $data['tropa']) : null;
            $dept      = !empty($data['departamento']) ? $data['departamento'] : null;
            $city      = !empty($data['municipio']) ? $data['municipio'] : null;

            $rawVigencia = $data['vigencia_aaaa_mm_dd'] ?? $data['vigencia'] ?? null;
            $expiresAt   = null;

            if (!empty($rawVigencia)) {
                $rawVigencia = trim((string) $rawVigencia);
                if (strtolower($rawVigencia) !== 'null' && $rawVigencia !== '') {
                    if (is_numeric($rawVigencia)) {
                        try {
                            $expiresAt = ExcelDate::excelToDateTimeObject((float) $rawVigencia)->format('Y-m-d');
                        } catch (\Exception $e) {
                            $expiresAt = null;
                        }
                    } else {
                        $timestamp = strtotime(str_replace('/', '-', $rawVigencia));
                        $expiresAt = $timestamp ? date('Y-m-d', $timestamp) : null;
                    }
                }
            }

            if (empty($email) && empty($name)) {
                continue;
            }

            if (!in_array($rawRole, ['Coordinador', 'Encuestador'], true)) {
                $results['errors'][] = "Fila {$rowNumber} ({$email}): Rol '{$rawRole}' no permitido.";
                continue;
            }

            if (empty($email) || empty($name)) {
                $results['errors'][] = "Fila {$rowNumber}: Nombre y correo obligatorios.";
                continue;
            }

            // Transacción por fila individual para liberar recursos inmediatamente en cada ciclo
            DB::transaction(function () use (
                $email,
                $name,
                $data,
                $dept,
                $city,
                $expiresAt,
                $password,
                $rawRole,
                $troopName,
                $survey,
                &$results
            ) {
                $user = User::where('email', $email)->first();

                if ($user) {
                    $user->update([
                        'name'        => $name,
                        'document_id' => !empty($data['documento']) ? $data['documento'] : $user->document_id,
                        'phone'       => !empty($data['telefono']) ? $data['telefono'] : $user->phone,
                        'department'  => $dept ?? $user->department,
                        'city'        => $city ?? $user->city,
                        'expires_at'  => $expiresAt ?? $user->expires_at,
                    ]);
                    $results['updated']++;
                } else {
                    $user = User::create([
                        'name'              => $name,
                        'email'             => $email,
                        'password'          => Hash::make($password),
                        'document_id'       => !empty($data['documento']) ? $data['documento'] : null,
                        'phone'             => !empty($data['telefono']) ? $data['telefono'] : null,
                        'department'        => $dept,
                        'city'              => $city,
                        'expires_at'        => $expiresAt,
                        'is_active'         => true,
                        'email_verified_at' => now(),
                    ]);
                    $results['created']++;
                }

                $user->syncRoles([$rawRole]);

                if ($rawRole === 'Coordinador') {
                    $survey->coordinators()->syncWithoutDetaching([$user->id]);

                    if (!empty($troopName)) {
                        Troop::updateOrCreate(
                            ['survey_id' => $survey->id, 'name' => $troopName],
                            [
                                'coordinator_id' => $user->id,
                                'department'     => $dept,
                                'city'           => $city,
                                'is_active'      => true,
                            ]
                        );
                    }
                } elseif ($rawRole === 'Encuestador') {
                    // Garantiza que todo encuestador quede vinculado a la campaña,
                    // incluso si la celda "tropa" viene vacía en la plantilla.
                    $resolvedTroopName    = !empty($troopName) ? $troopName : 'Tropa General';
                    $defaultCoordinatorId = $survey->coordinators()->value('users.id');

                    $troop = Troop::firstOrCreate(
                        ['survey_id' => $survey->id, 'name' => $resolvedTroopName],
                        [
                            'coordinator_id' => $defaultCoordinatorId,
                            'department'     => $dept,
                            'city'           => $city,
                            'is_active'      => true,
                        ]
                    );

                    $troop->surveyors()->syncWithoutDetaching([$user->id]);
                }
            });
        }

        // Limpiar caché final de Spatie
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $results;
    }
}
