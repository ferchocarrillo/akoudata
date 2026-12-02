<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use App\Models\SurveySheet;
use App\Models\Troop;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SurveyApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['data' => []]);
        }

        $query = Survey::query()
            ->where('status', 'published')
            ->withCount('questions');

        if (!$user->hasRole('Super Administrador')) {
            $query->where(function ($q) use ($user) {
                $q->whereHas('troops', function ($tq) use ($user) {
                    $tq->where('is_active', true)
                        ->where(function ($sub) use ($user) {
                            $sub->where('coordinator_id', $user->id)
                                ->orWhereHas('surveyors', fn($sq) => $sq->where('users.id', $user->id));
                        });
                })
                    ->orWhereHas('sheets', fn($shq) => $shq->where('surveyor_id', $user->id))
                    ->orWhereHas('coordinators', fn($cq) => $cq->where('users.id', $user->id));
            });
        }

        return response()->json([
            'data' => $query->latest()->get(),
        ]);
    }

    public function show(Request $request, Survey $survey)
    {
        $user = $request->user();
        if (!$user || (!$user->hasRole('Super Administrador') && !$this->userCanAccessSurvey($user, $survey))) {
            abort(403, 'No tienes asignada esta campaña.');
        }

        return response()->json([
            'data' => $survey->load([
                'questions' => function ($query) {
                    $query->orderBy('order', 'asc');
                },
                'questions.options' => function ($query) {
                    $query->orderBy('order', 'asc');
                },
            ]),
        ]);
    }

    public function storeResponse(Request $request, Survey $survey)
    {
        $user = $request->user();
        if (!$user || (!$user->hasRole('Super Administrador') && !$this->userCanAccessSurvey($user, $survey))) {
            abort(403, 'No tienes permisos para enviar respuestas en esta campaña.');
        }

        $validated = $request->validate([
            'sheet_code'              => 'nullable|string',
            'started_at'              => 'nullable|date',
            'completed_at'            => 'nullable|date',
            'latitude'                => 'nullable|numeric',
            'longitude'               => 'nullable|numeric',
            'accuracy'                => 'nullable|numeric',
            'responses'               => 'required|array',
            'responses.*.question_id' => 'required|exists:survey_questions,id',
            'responses.*.answer'      => 'required',
            'responses.*.other_text'  => 'nullable|string|max:500',
        ]);

        $surveyorId = $user->id;
        $sheetCode = !empty($validated['sheet_code']) ? trim($validated['sheet_code']) : 'FOL-DEFAULT';

        // 1. Buscar la planilla por su columna real 'code' dentro de la encuesta
        $sheet = SurveySheet::where('code', $sheetCode)
            ->where('survey_id', $survey->id)
            ->first();

        if (!$sheet) {
            $troopCoordinatorId = Troop::where('survey_id', $survey->id)
                ->whereHas('surveyors', fn($q) => $q->where('users.id', $surveyorId))
                ->value('coordinator_id');

            $coordinatorId = $troopCoordinatorId
                ?? $survey->coordinators()->value('users.id')
                ?? $survey->user_id
                ?? $surveyorId;

            $sheet = SurveySheet::create([
                'survey_id'      => $survey->id,
                'code'           => $sheetCode,
                'surveyor_id'    => $surveyorId,
                'coordinator_id' => $coordinatorId,
                'status'         => 'opened',
                'opened_at'      => now(),
            ]);
        }

        $sheetId = $sheet->id;

        // 2. Tiempos y cálculo de duración real
        $startedAt = !empty($validated['started_at'])
            ? Carbon::parse($validated['started_at'])
            : now()->subSeconds(30);

        $completedAt = !empty($validated['completed_at'])
            ? Carbon::parse($validated['completed_at'])
            : now();

        $durationSeconds = max(1, $startedAt->diffInSeconds($completedAt));

        // 3. Reglas de Auditoría de Campo
        $flags = [];
        $totalQuestions = count($validated['responses']);

        if ($durationSeconds < ($survey->min_duration_seconds ?? 60)) {
            $flags[] = "Tiempo total sospechoso ({$durationSeconds} seg). Mínimo esperado: " . ($survey->min_duration_seconds ?? 60) . " seg";
        }

        if ($totalQuestions > 0 && ($durationSeconds / $totalQuestions) < 5) {
            $avgPerQuestion = round($durationSeconds / $totalQuestions, 1);
            $flags[] = "Promedio irreal por pregunta ({$avgPerQuestion} seg/pregunta)";
        }

        if (is_null($validated['latitude']) || is_null($validated['longitude'])) {
            $flags[] = "Sin coordenadas GPS capturadas";
        } elseif (!empty($validated['accuracy']) && $validated['accuracy'] > 80) {
            $flags[] = "Precisión GPS deficiente ({$validated['accuracy']}m > 80m)";
        }

        $distinctAnswers = collect($validated['responses'])->pluck('answer')->unique();
        if ($totalQuestions >= 4 && $distinctAnswers->count() === 1) {
            $flags[] = "Patrón monótono: todas las respuestas tienen el mismo valor";
        }

        $lastResponse = SurveyResponse::where('survey_sheet_id', $sheetId)
            ->where('surveyor_id', $surveyorId)
            ->latest('completed_at')
            ->first();

        if ($lastResponse && $lastResponse->completed_at) {
            $intervalSeconds = $startedAt->diffInSeconds($lastResponse->completed_at);
            if ($intervalSeconds < 30) {
                $flags[] = "Ráfaga sospechosa: inició esta encuesta a solo {$intervalSeconds} seg de la anterior";
            }
        }

        $isFlagged = count($flags) > 0;
        $flagReason = $isFlagged ? implode(' | ', $flags) : null;

        // 4. Crear cabecera de respuesta
        $surveyResponse = SurveyResponse::create([
            'survey_id'        => $survey->id,
            'survey_sheet_id'  => $sheetId,
            'surveyor_id'      => $surveyorId,
            'started_at'       => $startedAt,
            'completed_at'     => $completedAt,
            'duration_seconds' => $durationSeconds,
            'latitude'         => $validated['latitude'] ?? null,
            'longitude'        => $validated['longitude'] ?? null,
            'accuracy'         => $validated['accuracy'] ?? null,
            'is_flagged'       => $isFlagged,
            'flag_reason'      => $flagReason,
        ]);

        // 5. Crear detalle de respuestas
        foreach ($validated['responses'] as $resp) {
            $val = $resp['answer'];
            $formattedValue = is_array($val) ? json_encode($val) : (string) $val;
            $otherText = trim((string) ($resp['other_text'] ?? ''));

            if ($otherText !== '' && in_array(mb_strtolower(trim($formattedValue)), ['otra', 'otro'], true)) {
                $formattedValue .= ': ' . $otherText;
            }

            SurveyAnswer::create([
                'survey_response_id' => $surveyResponse->id,
                'survey_question_id' => $resp['question_id'],
                'value'              => $formattedValue,
            ]);
        }

        return response()->json([
            'message'     => 'Encuesta enviada exitosamente',
            'response_id' => $surveyResponse->id,
            'is_flagged'  => $isFlagged,
        ], 201);
    }

    private function userCanAccessSurvey(User $user, Survey $survey): bool
    {
        return $survey->troops()
            ->where('is_active', true)
            ->where(function ($q) use ($user) {
                $q->where('coordinator_id', $user->id)
                    ->orWhereHas('surveyors', fn($sq) => $sq->where('users.id', $user->id));
            })
            ->exists()
            || $survey->sheets()->where('surveyor_id', $user->id)->exists()
            || $survey->coordinators()->where('users.id', $user->id)->exists();
    }
}
