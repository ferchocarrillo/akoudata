<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SurveyAnalyticsController extends Controller
{
    private function getDurationDiffSql(): string
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';

        return $isSqlite
            ? "(strftime('%s', survey_responses.completed_at) - strftime('%s', survey_responses.started_at))"
            : "TIMESTAMPDIFF(SECOND, survey_responses.started_at, survey_responses.completed_at)";
    }

    /**
     * Aplica filtro cruzado por pregunta/respuesta, fecha o encuestador.
     */
    private function applyCrossFilter($query, Request $request): void
    {
        $filterQuestionId = $request->query('filter_question_id');
        $filterValue      = $request->query('filter_value');
        $filterDate       = $request->query('date');        // YYYY-MM-DD opcional
        $filterSurveyorId = $request->query('surveyor_id'); // ID encuestador opcional

        if ($filterQuestionId && $filterValue !== null && $filterValue !== '') {
            $query->whereExists(function ($sub) use ($filterQuestionId, $filterValue) {
                $sub->select(DB::raw(1))
                    ->from('survey_answers as sa_filter')
                    ->whereColumn('sa_filter.survey_response_id', 'survey_responses.id')
                    ->where('sa_filter.survey_question_id', $filterQuestionId)
                    ->where('sa_filter.value', $filterValue);
            });
        }

        if ($filterDate) {
            $query->whereDate(
                DB::raw('COALESCE(survey_responses.completed_at, survey_responses.created_at)'),
                $filterDate
            );
        }

        if ($filterSurveyorId) {
            $query->where('survey_responses.surveyor_id', $filterSurveyorId);
        }
    }

    /**
     * 1. Resumen Estadístico, Línea de Tiempo, Encuestadores y Planillas de la Jornada
     * Endpoint: GET /api/v1/analytics/surveys/{survey}/dashboard
     */
    public function dashboardSummary(Request $request, Survey $survey)
    {
        $diffSql   = $this->getDurationDiffSql();
        $today     = Carbon::today()->toDateString();
        $sheetDate = $request->query('sheet_date', $request->query('date', $today));
        $allSheets = $request->boolean('all_sheets', false);

        $effectiveResponseDate = 'COALESCE(survey_responses.completed_at, survey_responses.created_at)';
        $effectiveSheetDate    = 'COALESCE(survey_sheets.opened_at, survey_sheets.created_at)';

        // Consulta base de respuestas aplicando filtros activos
        $responsesQuery = DB::table('survey_responses')
            ->where('survey_id', $survey->id);

        $this->applyCrossFilter($responsesQuery, $request);

        $totalResponses = (clone $responsesQuery)->count();

        // Conteo de planillas (vigentes de la jornada activa o histórico completo)
        $sheetsBaseQuery = DB::table('survey_sheets')
            ->where('survey_sheets.survey_id', $survey->id);

        if (!$allSheets) {
            $sheetsBaseQuery->where(function ($q) use ($effectiveSheetDate, $sheetDate, $today) {
                $q->whereDate(DB::raw($effectiveSheetDate), $sheetDate);
                // Si se consulta HOY, incluir también planillas abiertas que sigan activas en campo
                if ($sheetDate === $today) {
                    $q->orWhere('survey_sheets.status', '!=', 'closed');
                }
            });
        }

        if ($request->filled('surveyor_id')) {
            $sheetsBaseQuery->where('survey_sheets.surveyor_id', $request->query('surveyor_id'));
        }

        $totalSheets  = (clone $sheetsBaseQuery)->count();
        $closedSheets = (clone $sheetsBaseQuery)->where('survey_sheets.status', 'closed')->count();

        $timingStats = (clone $responsesQuery)
            ->selectRaw("
                AVG({$diffSql}) as avg_seconds,
                SUM(CASE WHEN {$diffSql} < ? THEN 1 ELSE 0 END) as fast_anomalies
            ", [$survey->min_duration_seconds ?? 60])
            ->first();

        // =========================================================================
        // 1. Línea de tiempo diaria por encuestador
        // =========================================================================
        $timelineQuery = DB::table('survey_responses')
            ->leftJoin('users', 'survey_responses.surveyor_id', '=', 'users.id')
            ->where('survey_responses.survey_id', $survey->id);

        if ($request->filled('surveyor_id')) {
            $timelineQuery->where('survey_responses.surveyor_id', $request->query('surveyor_id'));
        }

        $rawTimeline = $timelineQuery
            ->select([
                DB::raw("DATE({$effectiveResponseDate}) as date"),
                DB::raw('COALESCE(users.id, 0) as surveyor_id'),
                DB::raw("COALESCE(users.name, 'Sin asignar') as surveyor_name"),
                DB::raw('COUNT(survey_responses.id) as total'),
            ])
            ->groupBy(
                DB::raw("DATE({$effectiveResponseDate})"),
                DB::raw('COALESCE(users.id, 0)'),
                DB::raw("COALESCE(users.name, 'Sin asignar')")
            )
            ->orderBy('date')
            ->get();

        $timeline = $rawTimeline
            ->groupBy('date')
            ->map(function ($rows, $date) {
                return [
                    'date'        => $date,
                    'total'       => $rows->sum('total'),
                    'by_surveyor' => $rows->map(fn($r) => [
                        'surveyor_id'   => (int) $r->surveyor_id,
                        'surveyor_name' => $r->surveyor_name,
                        'count'         => (int) $r->total,
                    ])->values(),
                ];
            })
            ->values();

        // =========================================================================
        // 2. Avance por encuestador (jornada seleccionada vs total campaña)
        // =========================================================================
        $surveyorsProgress = DB::table('survey_responses')
            ->leftJoin('users', 'survey_responses.surveyor_id', '=', 'users.id')
            ->where('survey_responses.survey_id', $survey->id)
            ->select([
                DB::raw('COALESCE(users.id, 0) as surveyor_id'),
                DB::raw("COALESCE(users.name, 'Sin asignar') as surveyor_name"),
                DB::raw('COUNT(survey_responses.id) as total_responses'),
                DB::raw("SUM(CASE WHEN DATE({$effectiveResponseDate}) = '{$sheetDate}' THEN 1 ELSE 0 END) as selected_date_responses"),
            ])
            ->groupBy(DB::raw('COALESCE(users.id, 0)'), DB::raw("COALESCE(users.name, 'Sin asignar')"))
            ->orderByDesc('selected_date_responses')
            ->orderByDesc('total_responses')
            ->get();

        // =========================================================================
        // 3. Planillas de la jornada (solo fecha activa / abiertas, sin vencidas)
        // =========================================================================
        $dailySheetsQuery = DB::table('survey_sheets')
            ->leftJoin('users', 'survey_sheets.surveyor_id', '=', 'users.id')
            ->leftJoin('survey_responses', 'survey_sheets.id', '=', 'survey_responses.survey_sheet_id')
            ->where('survey_sheets.survey_id', $survey->id);

        if (!$allSheets) {
            $dailySheetsQuery->where(function ($q) use ($effectiveSheetDate, $sheetDate, $today) {
                $q->whereDate(DB::raw($effectiveSheetDate), $sheetDate);
                if ($sheetDate === $today) {
                    $q->orWhere('survey_sheets.status', '!=', 'closed');
                }
            });
        }

        if ($request->filled('surveyor_id')) {
            $dailySheetsQuery->where('survey_sheets.surveyor_id', $request->query('surveyor_id'));
        }

        $dailySheets = $dailySheetsQuery
            ->select([
                'survey_sheets.id',
                'survey_sheets.code',
                'survey_sheets.status',
                DB::raw("DATE({$effectiveSheetDate}) as sheet_date"),
                'users.id as surveyor_id',
                'users.name as surveyor_name',
                DB::raw('COUNT(survey_responses.id) as responses_count'),
            ])
            ->groupBy(
                'survey_sheets.id',
                'survey_sheets.code',
                'survey_sheets.status',
                DB::raw("DATE({$effectiveSheetDate})"),
                'users.id',
                'users.name'
            )
            ->orderByDesc('survey_sheets.id')
            ->get();

        // =========================================================================
        // 4. Widgets dinámicos por pregunta
        // =========================================================================
        $questions = DB::table('survey_questions')
            ->where('survey_id', $survey->id)
            ->orderBy('order')
            ->get();

        $widgets = [];
        foreach ($questions as $question) {
            $answersQuery = DB::table('survey_answers')
                ->join('survey_responses', 'survey_answers.survey_response_id', '=', 'survey_responses.id')
                ->where('survey_responses.survey_id', $survey->id)
                ->where('survey_answers.survey_question_id', $question->id);

            if ((int) $request->query('filter_question_id') !== (int) $question->id) {
                $this->applyCrossFilter($answersQuery, $request);
            } else {
                if ($request->filled('date')) {
                    $answersQuery->whereDate(DB::raw($effectiveResponseDate), $request->query('date'));
                }
                if ($request->filled('surveyor_id')) {
                    $answersQuery->where('survey_responses.surveyor_id', $request->query('surveyor_id'));
                }
            }

            $counts = $answersQuery
                ->select('survey_answers.value', DB::raw('COUNT(*) as total'))
                ->groupBy('survey_answers.value')
                ->pluck('total', 'value')
                ->toArray();

            $options = DB::table('question_options')
                ->where('survey_question_id', $question->id)
                ->orderBy('order')
                ->get();

            if ($options->isNotEmpty()) {
                $series = [];
                $zeroCount = 0;

                $denominator = ((int) $request->query('filter_question_id') === (int) $question->id)
                    ? array_sum($counts)
                    : $totalResponses;

                foreach ($options as $opt) {
                    $val = $opt->value;
                    $count = $counts[$val] ?? 0;

                    if ($count === 0) {
                        $zeroCount++;
                        continue;
                    }

                    $series[] = [
                        'label'      => $opt->label,
                        'value'      => $val,
                        'count'      => $count,
                        'percentage' => $denominator > 0 ? round(($count / $denominator) * 100, 1) : 0,
                    ];
                }

                usort($series, fn($a, $b) => $b['count'] <=> $a['count']);

                $widgets[] = [
                    'question_id'   => $question->id,
                    'title'         => $question->title,
                    'type'          => 'bar_chart',
                    'is_geo_layer'  => (int) $survey->geo_layer_question_id === (int) $question->id,
                    'total_options' => $options->count(),
                    'zero_count'    => $zeroCount,
                    'data'          => $series,
                ];
            } else {
                $recentTextsQuery = DB::table('survey_answers')
                    ->join('survey_responses', 'survey_answers.survey_response_id', '=', 'survey_responses.id')
                    ->where('survey_responses.survey_id', $survey->id)
                    ->where('survey_answers.survey_question_id', $question->id)
                    ->whereNotNull('survey_answers.value')
                    ->where('survey_answers.value', '!=', '');

                $this->applyCrossFilter($recentTextsQuery, $request);

                $recentTexts = $recentTextsQuery
                    ->latest('survey_responses.created_at')
                    ->limit(15)
                    ->pluck('survey_answers.value');

                $widgets[] = [
                    'question_id' => $question->id,
                    'title'       => $question->title,
                    'type'        => 'text_feed',
                    'data'        => $recentTexts,
                ];
            }
        }

        return response()->json([
            'survey' => [
                'id'               => $survey->id,
                'title'            => $survey->title,
                'requires_gps'     => (bool) $survey->requires_gps,
                'target_responses' => $survey->target_responses,
            ],
            'filters' => [
                'today'       => $today,
                'sheet_date'  => $sheetDate,
                'date'        => $request->query('date'),
                'surveyor_id' => $request->query('surveyor_id'),
                'all_sheets'  => $allSheets,
            ],
            'kpis' => [
                'total_responses' => $totalResponses,
                'progress_pct'    => $survey->target_responses > 0 ? round(($totalResponses / $survey->target_responses) * 100, 1) : 0,
                'total_sheets'    => $totalSheets,
                'closed_sheets'   => $closedSheets,
                'avg_seconds'     => round($timingStats->avg_seconds ?? 0),
                'anomalies_count' => (int) ($timingStats->fast_anomalies ?? 0),
            ],
            'timeline'           => $timeline,
            'surveyors_progress' => $surveyorsProgress,
            'daily_sheets'       => $dailySheets,
            'widgets'            => $widgets,
        ]);
    }

    /**
     * 2. Puntos Geográficos con Cruce de Variables
     * Endpoint: GET /api/v1/analytics/surveys/{survey}/heatmap-points
     */
    public function heatmapPoints(Request $request, Survey $survey)
    {
        if (!$survey->requires_gps) {
            return response()->json([
                'enabled' => false,
                'points'  => [],
            ]);
        }

        $diffSql    = $this->getDurationDiffSql();
        $onlyAlerts = $request->boolean('alerts');

        $query = DB::table('survey_responses')
            ->leftJoin('survey_sheets', 'survey_responses.survey_sheet_id', '=', 'survey_sheets.id')
            ->where('survey_responses.survey_id', $survey->id)
            ->whereNotNull('survey_responses.latitude')
            ->whereNotNull('survey_responses.longitude');

        $this->applyCrossFilter($query, $request);

        if ($onlyAlerts) {
            $minDuration = $survey->min_duration_seconds ?? 60;
            $query->whereRaw("{$diffSql} < ?", [$minDuration]);
        }

        $points = $query->select([
            'survey_responses.id',
            'survey_sheets.code as sheet_code',
            'survey_responses.id as row_number',
            'survey_responses.latitude as lat',
            'survey_responses.longitude as lng',
            'survey_responses.accuracy',
            'survey_responses.started_at',
            'survey_responses.completed_at',
            DB::raw("{$diffSql} as duration_seconds"),
        ])
            ->get()
            ->map(function ($point) use ($survey) {
                $minDuration = $survey->min_duration_seconds ?? 60;
                $point->lat = (float) $point->lat;
                $point->lng = (float) $point->lng;
                $point->is_anomaly = $point->duration_seconds < $minDuration;
                $point->weight = $point->is_anomaly ? 1.0 : 0.85;
                return $point;
            });

        $filterableQuestions = DB::table('survey_questions')
            ->where('survey_id', $survey->id)
            ->orderBy('order')
            ->get(['id', 'title'])
            ->map(function ($q) {
                $q->options = DB::table('question_options')
                    ->where('survey_question_id', $q->id)
                    ->orderBy('order')
                    ->get(['label', 'value']);
                return $q;
            })
            ->filter(fn($q) => $q->options->isNotEmpty())
            ->values();

        return response()->json([
            'enabled'              => true,
            'filterable_questions' => $filterableQuestions,
            'total_points'         => $points->count(),
            'points'               => $points,
        ]);
    }
}
