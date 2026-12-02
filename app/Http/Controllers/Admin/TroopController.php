<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\Troop;
use App\Models\User;
use App\Services\PersonnelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TroopController extends Controller
{
    /**
     * Listado consolidado de tropas y personal filtrado por alcance del usuario.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSuperAdmin = $user->hasRole('Super Administrador');

        $troopsQuery = Troop::with([
            'survey:id,title,slug',
            'coordinator:id,name,email',
            'surveyors:id,name,email',
        ])->withCount('surveyors');

        if ($isSuperAdmin) {
            $troops = $troopsQuery->latest()->get();
            $coordinators = User::role('Coordinador')->get(['id', 'name', 'email']);
            $surveyors = User::role('Encuestador')->get(['id', 'name', 'email']);
        } else {
            // El coordinador solo ve las tropas donde es jefe o de campañas donde está asignado
            $allowedSurveyIds = $this->allowedSurveyIdsFor($user);

            $troops = $troopsQuery
                ->where(function ($q) use ($user, $allowedSurveyIds) {
                    $q->where('coordinator_id', $user->id)
                        ->orWhereIn('survey_id', $allowedSurveyIds);
                })
                ->latest()
                ->get();

            // Solo él mismo aparece como coordinador disponible
            $coordinators = User::where('id', $user->id)->get(['id', 'name', 'email']);

            // Solo encuestadores asignados a sus tropas (nunca de otros clientes)
            $surveyorIds = $troops->flatMap(fn($t) => $t->surveyors->pluck('id'))->unique()->values();
            $surveyors = User::role('Encuestador')
                ->whereIn('id', $surveyorIds)
                ->get(['id', 'name', 'email']);
        }

        return Inertia::render('Admin/Troops/Index', [
            'troops'       => $troops,
            'coordinators' => $coordinators,
            'surveyors'    => $surveyors,
        ]);
    }

    /**
     * Descarga la plantilla oficial en formato Excel (.xlsx).
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="plantilla_personal_campo.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ];

        return response()->stream(function () {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Personal');

            $columnas = [
                'A1' => 'nombre',
                'B1' => 'email',
                'C1' => 'password',
                'D1' => 'documento',
                'E1' => 'telefono',
                'F1' => 'rol',
                'G1' => 'departamento',
                'H1' => 'municipio',
                'I1' => 'tropa',
                'J1' => 'vigencia_aaaa_mm_dd',
            ];

            foreach ($columnas as $celda => $valor) {
                $sheet->setCellValue($celda, $valor);
                $sheet->getStyle($celda)->getFont()->setBold(true);
            }

            $validationRol = $sheet->getCell('F2')->getDataValidation();
            $validationRol->setType(DataValidation::TYPE_LIST);
            $validationRol->setErrorStyle(DataValidation::STYLE_STOP);
            $validationRol->setAllowBlank(false);
            $validationRol->setShowDropDown(true);
            $validationRol->setFormula1('"Coordinador,Encuestador"');

            $validationVigencia = $sheet->getCell('J2')->getDataValidation();
            $validationVigencia->setType(DataValidation::TYPE_CUSTOM);
            $validationVigencia->setAllowBlank(true);
            $validationVigencia->setShowInputMessage(true);
            $validationVigencia->setPromptTitle('Formato de Vigencia');
            $validationVigencia->setPrompt('Ingrese la fecha como AAAA-MM-DD (ej: 2026-12-31). Si la vinculación es indefinida, deje la celda vacía.');

            for ($row = 2; $row <= 1000; $row++) {
                $sheet->getCell("F{$row}")->setDataValidation(clone $validationRol);
                $sheet->getCell("J{$row}")->setDataValidation(clone $validationVigencia);
            }

            foreach (range('A', 'J') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, $headers);
    }

    /**
     * Procesa la importación masiva de personal asignado a la campaña.
     */
    public function importPersonnel(Request $request, Survey $survey, PersonnelImportService $importer): RedirectResponse
    {
        $this->authorizeSurveyScope($request->user(), $survey);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ]);

        $results = $importer->importFromFile($request->file('file'), $survey);

        if ($results['created'] === 0 && $results['updated'] === 0 && !empty($results['errors'])) {
            return back()->withErrors([
                'file' => 'No se importó ningún registro. Primer error: ' . $results['errors'][0],
            ]);
        }

        $msg = "Importación completada. Creados: {$results['created']}, Actualizados: {$results['updated']}.";
        if (!empty($results['errors'])) {
            $msg .= ' Filas omitidas: ' . count($results['errors']) . ' (' . $results['errors'][0] . ')';
        }

        return back()->with('success', $msg);
    }

    /**
     * Alta rápida de personal de campo (Super Admin crea Coordinadores/Encuestadores; Coordinador solo Encuestadores).
     */
    public function storeUser(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuperAdmin = $actor->hasRole('Super Administrador');
        $allowedRoles = $isSuperAdmin ? ['Coordinador', 'Encuestador'] : ['Encuestador'];

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => 'required|string|email|max:255|unique:users,email',
            'password'    => 'required|string|min:6',
            'role'        => ['required', Rule::in($allowedRoles)],
            'document_id' => 'nullable|string|max:50',
            'phone'       => 'nullable|string|max:50',
            'department'  => 'nullable|string|max:100',
            'city'        => 'nullable|string|max:100',
            'expires_at'  => 'nullable|date',
            'troop_id'    => 'nullable|exists:troops,id',
        ]);

        $user = User::create([
            'name'              => $validated['name'],
            'email'             => $validated['email'],
            'password'          => Hash::make($validated['password']),
            'document_id'       => $validated['document_id'] ?? null,
            'phone'             => $validated['phone'] ?? null,
            'department'        => $validated['department'] ?? null,
            'city'              => $validated['city'] ?? null,
            'expires_at'        => $validated['expires_at'] ?? null,
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($validated['role']);

        // Si se envió troop_id o el coordinador tiene una tropa activa, vincularlo de inmediato para no quedar huérfano
        if ($validated['role'] === 'Encuestador') {
            if (!empty($validated['troop_id'])) {
                $troop = Troop::find($validated['troop_id']);
                if ($troop && ($isSuperAdmin || $this->canManageTroop($actor, $troop))) {
                    $troop->surveyors()->syncWithoutDetaching([$user->id]);
                }
            } elseif (!$isSuperAdmin) {
                $defaultTroop = Troop::where('coordinator_id', $actor->id)->latest()->first();
                if ($defaultTroop) {
                    $defaultTroop->surveyors()->syncWithoutDetaching([$user->id]);
                }
            }
        }

        return back()->with('success', "Personal '{$user->name}' dado de alta como {$validated['role']}.");
    }

    /**
     * Actualiza datos y credenciales del personal de campo dentro del alcance permitido.
     */
    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $isSuperAdmin = $actor->hasRole('Super Administrador');
        $allowedRoles = $isSuperAdmin ? ['Coordinador', 'Encuestador'] : ['Encuestador'];

        if (!$isSuperAdmin) {
            abort_unless($user->hasRole('Encuestador'), 403, 'No tienes permisos para editar este usuario.');
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'    => 'nullable|string|min:6',
            'role'        => ['required', Rule::in($allowedRoles)],
            'document_id' => 'nullable|string|max:50',
            'phone'       => 'nullable|string|max:50',
            'department'  => 'nullable|string|max:100',
            'city'        => 'nullable|string|max:100',
            'expires_at'  => 'nullable|date',
        ]);

        $user->name        = $validated['name'];
        $user->email       = $validated['email'];
        $user->document_id = $validated['document_id'] ?? null;
        $user->phone       = $validated['phone'] ?? null;
        $user->department  = $validated['department'] ?? null;
        $user->city        = $validated['city'] ?? null;
        $user->expires_at  = $validated['expires_at'] ?? null;

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();
        $user->syncRoles([$validated['role']]);

        return back()->with('success', "Datos de '{$user->name}' actualizados correctamente.");
    }

    /**
     * Crea una nueva tropa vinculada a la campaña (solo en campañas asignadas al coordinador).
     */
    public function storeTroop(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuperAdmin = $actor->hasRole('Super Administrador');

        $validated = $request->validate([
            'survey_id'      => 'required|exists:surveys,id',
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string|max:1000',
            'department'     => 'nullable|string|max:100',
            'city'           => 'nullable|string|max:100',
            'coordinator_id' => 'required|exists:users,id',
            'surveyor_ids'   => 'nullable|array',
            'surveyor_ids.*' => 'exists:users,id',
            'is_active'      => 'nullable|boolean',
        ]);

        $survey = Survey::findOrFail($validated['survey_id']);
        $this->authorizeSurveyScope($actor, $survey);

        // Si es Coordinador, la tropa queda forzosamente bajo su propia coordinación
        $coordinatorId = $isSuperAdmin ? $validated['coordinator_id'] : $actor->id;

        $troop = Troop::create([
            'survey_id'      => $survey->id,
            'name'           => $validated['name'],
            'description'    => $validated['description'] ?? null,
            'department'     => $validated['department'] ?? null,
            'city'           => $validated['city'] ?? null,
            'coordinator_id' => $coordinatorId,
            'is_active'      => $request->boolean('is_active', true),
        ]);

        if (!empty($validated['surveyor_ids'])) {
            $validSurveyorIds = User::role('Encuestador')
                ->whereIn('id', $validated['surveyor_ids'])
                ->pluck('id')
                ->all();
            $troop->surveyors()->sync($validSurveyorIds);
        }

        return back()->with('success', "Tropa '{$troop->name}' creada con éxito.");
    }

    /**
     * Actualiza información, integrantes o estado de una tropa.
     */
    public function updateTroop(Request $request, Troop $troop): RedirectResponse
    {
        $actor = $request->user();
        $isSuperAdmin = $actor->hasRole('Super Administrador');

        abort_unless($this->canManageTroop($actor, $troop), 403, 'No tienes permisos sobre esta tropa.');

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'description'    => 'nullable|string|max:1000',
            'department'     => 'nullable|string|max:100',
            'city'           => 'nullable|string|max:100',
            'coordinator_id' => 'required|exists:users,id',
            'surveyor_ids'   => 'nullable|array',
            'surveyor_ids.*' => 'exists:users,id',
            'is_active'      => 'nullable|boolean',
        ]);

        $coordinatorId = $isSuperAdmin ? $validated['coordinator_id'] : $troop->coordinator_id;

        $troop->update([
            'name'           => $validated['name'],
            'description'    => $validated['description'] ?? null,
            'department'     => $validated['department'] ?? null,
            'city'           => $validated['city'] ?? null,
            'coordinator_id' => $coordinatorId,
            'is_active'      => $request->boolean('is_active', true),
        ]);

        $validSurveyorIds = User::role('Encuestador')
            ->whereIn('id', $validated['surveyor_ids'] ?? [])
            ->pluck('id')
            ->all();

        $troop->surveyors()->sync($validSurveyorIds);

        return back()->with('success', "Tropa '{$troop->name}' actualizada correctamente.");
    }

    /**
     * Elimina una tropa y limpia sus relaciones.
     */
    public function destroyTroop(Request $request, Troop $troop): RedirectResponse
    {
        abort_unless($this->canManageTroop($request->user(), $troop), 403, 'No tienes permisos sobre esta tropa.');

        $name = $troop->name;
        $troop->surveyors()->detach();
        $troop->delete();

        return back()->with('success', "Tropa '{$name}' eliminada correctamente.");
    }

    private function allowedSurveyIdsFor(User $user)
    {
        return Survey::where('user_id', $user->id)
            ->orWhereHas('coordinators', fn($q) => $q->where('users.id', $user->id))
            ->orWhereHas('troops', fn($q) => $q->where('coordinator_id', $user->id))
            ->pluck('id');
    }

    private function authorizeSurveyScope(User $user, Survey $survey): void
    {
        if ($user->hasRole('Super Administrador')) {
            return;
        }

        $allowed = $this->allowedSurveyIdsFor($user)->contains($survey->id);
        abort_unless($allowed, 403, 'No tienes acceso a esta campaña.');
    }

    private function canManageTroop(User $user, Troop $troop): bool
    {
        if ($user->hasRole('Super Administrador')) {
            return true;
        }

        return (int) $troop->coordinator_id === (int) $user->id
            || $this->allowedSurveyIdsFor($user)->contains($troop->survey_id);
    }
}
