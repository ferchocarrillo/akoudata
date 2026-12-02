<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\Troop;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class SurveySheetPdfBatchController extends Controller
{
    /**
     * Descarga directa de PDF (por tropa, por encuestador o por planilla individual) sin abrir ventana de impresión.
     */
    public function downloadBatchPdf(Request $request, Survey $survey)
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

        // Filtro 1: Planilla individual específica (por persona / folio)
        if ($request->filled('sheet_id')) {
            $query->where('id', $request->sheet_id);
        }

        // Filtro 2: Todas las planillas de un encuestador específico
        if ($request->filled('surveyor_id')) {
            $query->where('surveyor_id', $request->surveyor_id);
        }

        // Filtro 3: Por tropa(s) (sin depender de columna troop_id en survey_sheets)
        $troopLabel = '';
        if ($request->filled('troop_ids')) {
            $troopIds = is_array($request->troop_ids)
                ? $request->troop_ids
                : array_filter(explode(',', $request->troop_ids));

            $troops = Troop::with('surveyors:id')
                ->where('survey_id', $survey->id)
                ->whereIn('id', $troopIds)
                ->get();

            $surveyorIds = $troops->flatMap(fn($t) => $t->surveyors->pluck('id'))->unique()->values()->all();

            $query->where(function ($q) use ($troopIds, $surveyorIds) {
                if (!empty($surveyorIds)) {
                    $q->whereIn('surveyor_id', $surveyorIds);
                }
                foreach ($troopIds as $tId) {
                    $q->orWhere('code', 'like', "%-T{$tId}-%");
                }
            });

            if ($troops->count() === 1) {
                $troopLabel = '_' . str($troops->first()->name)->slug();
            }
        }

        $sheets = $query->orderBy('coordinator_id', 'asc')
            ->orderBy('surveyor_id', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($sheets->isEmpty()) {
            return back()->with('error', 'No hay planillas emitidas para la selección realizada.');
        }

        // Usa la vista de lote PDF si existe; de lo contrario usa print_sheets que ya tienes funcionando
        $viewName = view()->exists('admin.surveys.pdf_batch_sheets')
            ? 'admin.surveys.pdf_batch_sheets'
            : 'admin.surveys.print_sheets';

        $pdf = Pdf::loadView($viewName, [
            'survey' => $survey,
            'sheets' => $sheets,
        ])->setPaper('letter', 'portrait');

        $suffix = $request->filled('sheet_id')
            ? '_Folio_' . ($sheets->first()->code ?? $request->sheet_id)
            : $troopLabel;

        $fileName = 'Planillas_' . str($survey->title)->slug() . $suffix . '_' . now()->format('Ymd_His') . '.pdf';

        return $pdf->download($fileName);
    }
}
