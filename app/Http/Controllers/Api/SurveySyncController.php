<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SyncSurveysBatchRequest;
use App\Models\Survey;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\SurveySheet;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SurveySyncController extends Controller
{
    /**
     * Sincroniza un lote de respuestas capturadas en campo.
     */
    public function sync(SyncSurveysBatchRequest $request): JsonResponse
    {
        $user = $request->user();
        $sheet = SurveySheet::findOrFail($request->sheet_id);

        if ($sheet->surveyor_id !== $user->id) {
            return response()->json(['message' => 'No autorizado para cargar encuestas en esta planilla.'], 403);
        }

        $surveysPayload = $request->surveys;
        $surveyModel = Survey::findOrFail($sheet->survey_id);

        $insertedCount = 0;
        $flaggedCount = 0;

        DB::beginTransaction();
        try {
            // Ordenar por hora de realización para comparar secuencias
            usort($surveysPayload, function ($a, $b) {
                return strtotime($a['started_at']) <=> strtotime($b['started_at']);
            });

            $previousCompletedAt = null;

            foreach ($surveysPayload as $data) {
                $startedAt = Carbon::parse($data['started_at']);
                $completedAt = Carbon::parse($data['completed_at']);
                $duration = $completedAt->diffInSeconds($startedAt);

                $isFlagged = false;
                $flagReasons = [];

                // 1. Regla antifraude: Duración mínima por formulario
                if ($surveyModel->min_duration_seconds > 0 && $duration < $surveyModel->min_duration_seconds) {
                    $isFlagged = true;
                    $flagReasons[] = "Duración anormalmente baja ({$duration}s vs mín {$surveyModel->min_duration_seconds}s)";
                }

                // 2. Regla antifraude: Intervalo mínimo entre encuestas consecutivas
                if ($previousCompletedAt && $surveyModel->min_interval_seconds > 0) {
                    $delta = $startedAt->diffInSeconds($previousCompletedAt);
                    if ($delta < $surveyModel->min_interval_seconds) {
                        $isFlagged = true;
                        $flagReasons[] = "Intervalo sospechoso entre encuestas ({$delta}s)";
                    }
                }

                // 3. Regla antifraude: GPS requerido y precisión deficiente
                if ($surveyModel->requires_gps && (empty($data['latitude']) || empty($data['longitude']))) {
                    $isFlagged = true;
                    $flagReasons[] = "Faltan coordenadas GPS obligatorias";
                }

                $responseRecord = SurveyResponse::create([
                    'survey_id' => $surveyModel->id,
                    'survey_sheet_id' => $sheet->id,
                    'surveyor_id' => $user->id,
                    'started_at' => $startedAt,
                    'completed_at' => $completedAt,
                    'duration_seconds' => $duration,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'accuracy' => $data['accuracy'] ?? null,
                    'is_flagged' => $isFlagged,
                    'flag_reason' => !empty($flagReasons) ? implode(' | ', $flagReasons) : null,
                ]);

                // Guardar respuestas a preguntas individuales
                foreach ($data['answers'] as $ans) {
                    SurveyAnswer::create([
                        'survey_response_id' => $responseRecord->id,
                        'survey_question_id' => $ans['survey_question_id'],
                        'question_option_id' => $ans['question_option_id'] ?? null,
                        'value' => is_array($ans['value']) ? json_encode($ans['value']) : $ans['value'],
                    ]);
                }

                $previousCompletedAt = $completedAt;
                $insertedCount++;
                if ($isFlagged) {
                    $flaggedCount++;
                }
            }

            // Actualizar el conteo de la planilla
            $sheet->update([
                'digital_surveys_count' => $sheet->responses()->count(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Sincronización procesada correctamente.',
                'synchronized_count' => $insertedCount,
                'flagged_count' => $flaggedCount,
                'total_sheet_digital_count' => $sheet->fresh()->digital_surveys_count,
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error al sincronizar el lote de encuestas: ' . $th->getMessage(),
            ], 500);
        }
    }
}
