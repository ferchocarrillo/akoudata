<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\Troop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SurveySheetPrintController extends Controller
{
    /**
     * Emite los registros en la BD y retorna directamente la vista de impresión unificada en un solo paso.
     */
    public function generateAndPrint(Request $request, Survey $survey)
    {
        $validated = $request->validate([
            'troop_ids'             => 'required|array|min:1',
            'troop_ids.*'           => 'exists:troops,id',
            'quantity_per_surveyor' => 'required|integer|min:1|max:50',
        ]);

        $troops = Troop::with(['surveyors', 'coordinator'])
            ->whereIn('id', $validated['troop_ids'])
            ->where('survey_id', $survey->id)
            ->get();

        $quantity = (int) $validated['quantity_per_surveyor'];
        $createdSheetIds = [];

        DB::transaction(function () use ($survey, $troops, $quantity, &$createdSheetIds) {
            foreach ($troops as $troop) {
                foreach ($troop->surveyors as $surveyor) {
                    for ($i = 0; $i < $quantity; $i++) {
                        $code = 'SURV-' . $survey->id . '-T' . $troop->id . '-' . strtoupper(Str::random(5));

                        $sheet = $survey->sheets()->create([
                            'surveyor_id'    => $surveyor->id,
                            'coordinator_id' => $troop->coordinator_id,
                            'code'           => $code,
                            'status'         => 'assigned',
                        ]);

                        $createdSheetIds[] = $sheet->id;
                    }
                }
            }
        });

        $survey->load([
            'questions' => fn($q) => $q->orderBy('order', 'asc'),
            'questions.options',
        ]);

        $sheets = $survey->sheets()
            ->whereIn('id', $createdSheetIds)
            ->with([
                'surveyor' => function ($q) {
                    $q->select('id', 'name', 'email', 'document_id', 'phone', 'department', 'city')
                        ->with('troops:id,name,department,city');
                },
                'coordinator:id,name,email',
            ])
            ->orderBy('coordinator_id', 'asc')
            ->orderBy('surveyor_id', 'asc')
            ->get();

        return view('admin.surveys.print_sheets', [
            'survey' => $survey,
            'sheets' => $sheets,
        ]);
    }

    /**
     * Contingencia Digital: Recupera una planilla activa existente del encuestador sin anular ni duplicar
     * las ya impresas, o genera una sola si no tiene ninguna asignada/abierta.
     */
    public function generateOrRetrieveDigital(Request $request, Survey $survey)
    {
        $validated = $request->validate([
            'surveyor_id' => 'required|exists:users,id',
            'troop_id'    => 'nullable|exists:troops,id',
        ]);

        // 1. Buscar si el encuestador YA tiene una planilla activa (assigned u open) en esta encuesta
        $existingSheet = $survey->sheets()
            ->where('surveyor_id', $validated['surveyor_id'])
            ->whereIn('status', ['assigned', 'open'])
            ->latest('id')
            ->first();

        if ($existingSheet) {
            return back()->with('success', "Código activo recuperado sin anular planillas previas: {$existingSheet->code}");
        }

        // 2. Si no tiene ninguna activa, crear una sola sin abrir ventana de impresión
        $troop = null;
        if (!empty($validated['troop_id'])) {
            $troop = Troop::where('id', $validated['troop_id'])
                ->where('survey_id', $survey->id)
                ->first();
        }

        if (!$troop) {
            $troop = Troop::where('survey_id', $survey->id)
                ->whereHas('surveyors', fn($q) => $q->where('users.id', $validated['surveyor_id']))
                ->first();
        }

        $troopSegment = $troop ? 'T' . $troop->id : 'DIG';
        $code = 'SURV-' . $survey->id . '-' . $troopSegment . '-' . strtoupper(Str::random(5));

        $sheet = $survey->sheets()->create([
            'surveyor_id'    => $validated['surveyor_id'],
            'coordinator_id' => $troop?->coordinator_id ?? $request->user()->id,
            'code'           => $code,
            'status'         => 'assigned',
        ]);

        return back()->with('success', "Código digital generado listo para compartir: {$sheet->code}");
    }

    /**
     * Vista de reimpresión para folios ya existentes.
     */
    public function print(Request $request, Survey $survey)
    {
        $survey->load([
            'questions' => fn($q) => $q->orderBy('order', 'asc'),
            'questions.options',
        ]);

        $query = $survey->sheets()
            ->with([
                'surveyor' => function ($q) {
                    $q->select('id', 'name', 'email', 'document_id', 'phone', 'department', 'city')
                        ->with('troops:id,name,department,city');
                },
                'coordinator:id,name,email',
            ]);

        if ($request->filled('sheet_id')) {
            $query->where('id', $request->sheet_id);
        }

        $sheets = $query->orderBy('coordinator_id', 'asc')
            ->orderBy('surveyor_id', 'asc')
            ->get();

        return view('admin.surveys.print_sheets', [
            'survey' => $survey,
            'sheets' => $sheets,
        ]);
    }
}
