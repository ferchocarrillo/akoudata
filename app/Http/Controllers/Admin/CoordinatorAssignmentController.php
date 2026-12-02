<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\SurveySheet;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CoordinatorAssignmentController extends Controller
{
    /**
     * El Superadmin asigna coordinadores a una encuesta maestra.
     */
    public function assignCoordinators(Request $request, Survey $survey): RedirectResponse
    {
        abort_unless($request->user()->hasRole('Super Administrador'), 403, 'Solo el Super Administrador puede asignar responsables a la campaña.');

        $request->validate([
            'coordinator_ids' => ['nullable', 'array'],
            'coordinator_ids.*' => ['exists:users,id'],
        ]);

        $survey->coordinators()->sync($request->input('coordinator_ids', []));

        return back()->with('success', 'Gerentes y coordinadores asignados exitosamente a la campaña.');
    }

    /**
     * El Coordinador genera un lote de planillas para sus encuestadores de campo.
     */
    public function generateSheets(Request $request, Survey $survey): RedirectResponse
    {
        $request->validate([
            'surveyor_id' => ['required', 'exists:users,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $coordinator = $request->user();

        // Validar que el usuario sea coordinador de esta encuesta o superadmin
        if (!$coordinator->hasRole('Super Administrador') && !$survey->coordinators()->where('users.id', $coordinator->id)->exists()) {
            abort(403, 'No tienes permisos para emitir planillas en esta encuesta.');
        }

        $sheetsCreated = 0;

        for ($i = 0; $i < $request->quantity; $i++) {
            // Genera un código tipo: SURV-MAD-8F4A12
            $prefix = strtoupper(substr($survey->slug ?? 'SURV', 0, 4));
            $randomToken = strtoupper(Str::random(6));
            $code = "{$prefix}-{$randomToken}";

            SurveySheet::create([
                'survey_id' => $survey->id,
                'coordinator_id' => $coordinator->id,
                'surveyor_id' => $request->surveyor_id,
                'code' => $code,
                'status' => 'assigned',
            ]);

            $sheetsCreated++;
        }

        return back()->with('success', "Se generaron {$sheetsCreated} planillas con código único correctamente.");
    }
}
