<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SurveyConsolidatedExport;
use App\Exports\SurveyorPayrollExport;
use App\Exports\SurveyRawDataExport;
use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\SurveySheet;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Maatwebsite\Excel\Facades\Excel;

class SurveyAuditController extends Controller
{
    /**
     * Valida si el usuario es Super Administrador con acceso global irrestricto.
     */
    protected function isSuperAdmin(User $user): bool
    {
        return $user->hasRole('Super Administrador');
    }

    /**
     * Valida si el usuario tiene rol de Gerente de Campaña.
     */
    protected function isCampaignManager(User $user): bool
    {
        return $user->hasAnyRole([
            'GERENTE DE CAMPAÑA',
            'Gerente de Campaña',
        ]);
    }

    /**
     * Valida si el usuario tiene permiso de gestión sobre la campaña específica
     * (Super Administrador o Gerente de Campaña dueño/asignado a esta encuesta).
     */
    protected function canManageSurveyCampaign(User $user, Survey $survey): bool
    {
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if ($this->isCampaignManager($user)) {
            return (int) $survey->user_id === (int) $user->id
                || $survey->coordinators()->where('users.id', $user->id)->exists();
        }

        return false;
    }

    /**
     * Dashboard general de métricas operativas y estado de planillas.
     */
    public function dashboard(Request $request, Survey $survey): InertiaResponse
    {
        $this->authorizeAccess($request->user(), $survey);

        $responsesQuery = SurveyResponse::where('survey_id', $survey->id);
        $sheetsQuery = SurveySheet::where('survey_id', $survey->id);

        if (!$this->canManageSurveyCampaign($request->user(), $survey) && $request->user()->hasRole('Coordinador')) {
            $sheetsQuery->where('coordinator_id', $request->user()->id);
            $responsesQuery->whereIn('survey_sheet_id', $sheetsQuery->pluck('id'));
        }

        $totalResponses = (clone $responsesQuery)->count();
        $totalFlagged = (clone $responsesQuery)->where('is_flagged', true)->count();
        $avgDurationSeconds = (clone $responsesQuery)->avg('duration_seconds') ?? 0;

        $totalSheets = (clone $sheetsQuery)->count();
        $closedSheets = (clone $sheetsQuery)->where('status', 'closed')->count();
        $inconsistentSheets = (clone $sheetsQuery)
            ->where('status', 'closed')
            ->whereColumn('reported_surveys_count', '!=', 'digital_surveys_count')
            ->count();

        return Inertia::render('Admin/Surveys/Dashboard', [
            'survey' => $survey,
            'metrics' => [
                'total_responses' => $totalResponses,
                'target_responses' => $survey->target_responses,
                'progress_percentage' => $survey->target_responses > 0
                    ? round(($totalResponses / $survey->target_responses) * 100, 1)
                    : 100,
                'avg_duration_minutes' => round($avgDurationSeconds / 60, 2),
                'flagged_responses' => $totalFlagged,
                'total_sheets' => $totalSheets,
                'closed_sheets' => $closedSheets,
                'inconsistent_sheets' => $inconsistentSheets,
            ],
        ]);
    }

    /**
     * Entrega de coordenadas geoespaciales para el Mapa de Calor Interactivo.
     */
    public function heatmapData(Request $request, Survey $survey): JsonResponse
    {
        $this->authorizeAccess($request->user(), $survey);

        $query = SurveyResponse::with('surveyor:id,name')
            ->where('survey_id', $survey->id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude');

        if (!$this->canManageSurveyCampaign($request->user(), $survey) && $request->user()->hasRole('Coordinador')) {
            $query->whereIn('survey_sheet_id', function ($q) use ($request, $survey) {
                $q->select('id')->from('survey_sheets')
                    ->where('survey_id', $survey->id)
                    ->where('coordinator_id', $request->user()->id);
            });
        }

        if ($request->filled('surveyor_id')) {
            $query->where('surveyor_id', $request->surveyor_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('completed_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('completed_at', '<=', $request->date_to);
        }

        $points = $query->get(['id', 'surveyor_id', 'latitude', 'longitude', 'duration_seconds', 'is_flagged', 'completed_at'])
            ->map(function ($resp) {
                return [
                    'id' => $resp->id,
                    'lat' => (float) $resp->latitude,
                    'lng' => (float) $resp->longitude,
                    'surveyor' => $resp->surveyor?->name,
                    'is_flagged' => $resp->is_flagged,
                    'duration' => $resp->duration_seconds,
                    'time' => $resp->completed_at?->format('H:i:s'),
                ];
            });

        return response()->json($points);
    }

    /**
     * Módulo de Control de Gestión y Nómina (filtro por mes, semana, día).
     */
    public function payrollControl(Request $request, Survey $survey): InertiaResponse
    {
        $this->authorizeAccess($request->user(), $survey);

        $period = $request->input('period', 'month');
        $query = SurveySheet::with(['surveyor:id,name,email', 'coordinator:id,name'])
            ->where('survey_id', $survey->id);

        if (!$this->canManageSurveyCampaign($request->user(), $survey) && $request->user()->hasRole('Coordinador')) {
            $query->where('coordinator_id', $request->user()->id);
        }

        if ($request->filled('surveyor_id')) {
            $query->where('surveyor_id', $request->surveyor_id);
        }

        if ($request->filled('date')) {
            $selectedDate = Carbon::parse($request->date);
            if ($period === 'day') {
                $query->whereDate('opened_at', $selectedDate->toDateString());
            } elseif ($period === 'week') {
                $query->whereBetween('opened_at', [
                    $selectedDate->copy()->startOfWeek(),
                    $selectedDate->copy()->endOfWeek(),
                ]);
            } elseif ($period === 'month') {
                $query->whereMonth('opened_at', $selectedDate->month)
                    ->whereYear('opened_at', $selectedDate->year);
            }
        }

        $sheets = $query->withCount([
            'responses',
            'responses as flagged_count' => function ($q) {
                $q->where('is_flagged', true);
            }
        ])->latest('opened_at')->paginate(20)->withQueryString();

        $surveyors = User::whereIn('id', function ($q) use ($survey) {
            $q->select('surveyor_id')->from('survey_sheets')->where('survey_id', $survey->id);
        })->get(['id', 'name']);

        return Inertia::render('Admin/Surveys/PayrollControl', [
            'survey' => $survey,
            'sheets' => $sheets,
            'surveyors' => $surveyors,
            'filters' => $request->only(['period', 'date', 'surveyor_id']),
        ]);
    }

    /**
     * Exportación en Excel (.xlsx) o CSV (.csv) del Consolidado de Respuestas.
     */
    public function exportConsolidated(Request $request, Survey $survey)
    {
        $this->authorizeAccess($request->user(), $survey);

        $format = strtolower($request->input('format', 'xlsx'));
        $timestamp = now()->format('Ymd_His');

        if ($format === 'csv') {
            $fileName = "consolidado_{$survey->slug}_{$timestamp}.csv";
            return Excel::download(
                new SurveyConsolidatedExport($survey),
                $fileName,
                \Maatwebsite\Excel\Excel::CSV,
                ['Content-Type' => 'text/csv; charset=UTF-8']
            );
        }

        $fileName = "consolidado_{$survey->slug}_{$timestamp}.xlsx";
        return Excel::download(new SurveyConsolidatedExport($survey), $fileName);
    }

    /**
     * Exportación de Sábana Plana de Integridad (1 fila por encuesta + 1 columna por pregunta).
     * Exclusivo Super Administrador y Gerente de Campaña asignado a esta encuesta.
     */
    public function exportRawExcel(Request $request, Survey $survey)
    {
        $this->authorizeExecutiveReportAccess($request->user(), $survey);

        $onlyValid = $request->boolean('only_valid', false);
        $suffix = $onlyValid ? '_validas' : '_completa';
        $fileName = "sabana_plana_{$survey->slug}{$suffix}_" . now()->format('Ymd_His') . ".xlsx";

        return Excel::download(new SurveyRawDataExport($survey, $onlyValid), $fileName);
    }

    /**
     * Exportación de Reporte Gerencial Dinámico en PDF con selección de preguntas y tipo de gráfico (barras o torta).
     * Exclusivo Super Administrador y Gerente de Campaña asignado a esta encuesta.
     */
    public function exportExecutivePdf(Request $request, Survey $survey)
    {
        $this->authorizeExecutiveReportAccess($request->user(), $survey);

        $onlyValid = $request->boolean('only_valid', false);
        $chartStyle = in_array($request->input('chart_style'), ['bars', 'pie'])
            ? $request->input('chart_style')
            : 'bars';

        $selectedQuestionIds = collect($request->input('question_ids', []))
            ->map(fn($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $responsesQuery = SurveyResponse::with(['answers.option', 'surveyor:id,name'])
            ->where('survey_id', $survey->id);

        if ($onlyValid) {
            $responsesQuery->where('is_flagged', false);
        }

        $responses = $responsesQuery->get();
        $totalSample = $responses->count();
        $validCount = $responses->where('is_flagged', false)->count();
        $flaggedCount = $responses->where('is_flagged', true)->count();
        $avgDuration = round($responses->avg('duration_seconds') ?? 0);

        // Mapeo de numeración original de preguntas para conservar el índice real del cuestionario
        $allQuestionOrders = $survey->questions()
            ->orderBy('order')
            ->pluck('id')
            ->values()
            ->flip()
            ->map(fn($idx) => $idx + 1);

        $questionsQuery = $survey->questions()
            ->with('options')
            ->orderBy('order');

        if (!empty($selectedQuestionIds)) {
            $questionsQuery->whereIn('id', $selectedQuestionIds);
        }

        $questions = $questionsQuery->get();

        // Agrupamos todas las respuestas por survey_question_id para tabulación rápida en memoria
        $answersByQuestion = $responses->pluck('answers')->flatten()->groupBy('survey_question_id');

        $analyzedQuestions = [];

        foreach ($questions as $question) {
            $qAnswers = $answersByQuestion->get($question->id, collect());
            $originalNumber = $allQuestionOrders->get($question->id, 1);

            $analyzedQuestions[] = $this->buildQuestionExecutiveAnalysis(
                $question,
                $qAnswers,
                $originalNumber,
                $totalSample,
                $chartStyle
            );
        }

        // Top encuestadores por volumen de captura
        $surveyorBreakdown = $responses->groupBy('surveyor_id')
            ->map(function ($items) use ($totalSample) {
                $name = $items->first()->surveyor?->name ?? 'Sin asignar';
                $count = $items->count();
                return [
                    'name' => $name,
                    'count' => $count,
                    'percentage' => $totalSample > 0 ? round(($count / $totalSample) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('count')
            ->values();

        $pdf = Pdf::loadView('pdf.executive-survey-report', [
            'survey'            => $survey,
            'total_sample'      => $totalSample,
            'valid_count'       => $validCount,
            'flagged_count'     => $flaggedCount,
            'avg_duration'      => $avgDuration,
            'only_valid'        => $onlyValid,
            'chart_style'       => $chartStyle,
            'questions_report'  => $analyzedQuestions,
            'surveyor_ranking'  => $surveyorBreakdown,
            'generated_by'      => $request->user()->name,
            'generated_at'      => now()->format('d/m/Y H:i:s'),
        ])->setPaper('letter', 'portrait');

        return $pdf->download("reporte_gerencial_{$survey->slug}_" . now()->format('Ymd_His') . ".pdf");
    }

    /**
     * Construye el análisis estadístico, la narrativa dinámica y los datos de barras o torta para cada pregunta.
     */
    protected function buildQuestionExecutiveAnalysis($question, $qAnswers, int $index, int $totalSample, string $chartStyle = 'bars'): array
    {
        $type = $question->type;
        $validMentions = $qAnswers->count();
        $respondentsCount = $qAnswers->pluck('survey_response_id')->unique()->count();
        $coveragePct = $totalSample > 0 ? round(($respondentsCount / $totalSample) * 100, 1) : 0;

        $palette = ['#1e3a8a', '#0284c7', '#0d9488', '#d97706', '#7c3aed', '#e11d48', '#4f46e5', '#059669', '#ea580c', '#64748b'];

        // 1. Preguntas de selección única, múltiple o booleana
        if (in_array($type, ['single_choice', 'multiple_choice', 'boolean', 'select', 'radio', 'checkbox'])) {
            $counts = [];

            // Inicializar opciones predefinidas en 0 para que también se vean las opciones sin votos
            if ($question->options && $question->options->count() > 0) {
                foreach ($question->options as $opt) {
                    $label = $opt->label ?? $opt->text ?? $opt->title ?? (string) $opt->id;
                    $counts[$label] = 0;
                }
            }

            foreach ($qAnswers as $ans) {
                $label = $ans->option
                    ? ($ans->option->label ?? $ans->option->text ?? $ans->option->title ?? $ans->value)
                    : (string) $ans->value;

                if ($label === '' || $label === null) {
                    $label = 'Sin especificar';
                }

                $counts[$label] = ($counts[$label] ?? 0) + 1;
            }

            arsort($counts);

            $bars = [];
            $baseDenominator = $type === 'multiple_choice' ? max($respondentsCount, 1) : max($validMentions, 1);
            $colorIdx = 0;

            foreach ($counts as $label => $count) {
                $pct = $validMentions > 0 ? round(($count / $baseDenominator) * 100, 1) : 0;
                $bars[] = [
                    'label' => $label,
                    'count' => $count,
                    'percentage' => min($pct, 100),
                    'color' => $palette[$colorIdx % count($palette)],
                ];
                $colorIdx++;
            }

            // Redacción narrativa dinámica
            if ($validMentions === 0) {
                $narrative = "De acuerdo con lo reportado en la pregunta {$index} («{$question->title}»), aún no se registran respuestas válidas dentro de la muestra analizada de {$totalSample} encuestas.";
            } else {
                $top1 = $bars[0];
                $narrative = "De acuerdo con lo reportado en la pregunta {$index} («{$question->title}»), sobre una participación efectiva de {$respondentsCount} encuestados ({$coveragePct}% de la muestra total de {$totalSample} registros), la tendencia principal se inclina hacia «{$top1['label']}» con el {$top1['percentage']}% ({$top1['count']} menciones)";

                if (isset($bars[1]) && $bars[1]['count'] > 0) {
                    $top2 = $bars[1];
                    $accumulated = round($top1['percentage'] + $top2['percentage'], 1);
                    $narrative .= ", seguida por «{$top2['label']}» con el {$top2['percentage']}% ({$top2['count']} menciones). Ambas opciones concentran el {$accumulated}% de la preferencia observada.";
                } else {
                    $narrative .= ", consolidándose como la tendencia dominante de este indicador.";
                }
            }

            $pieSvg = ($chartStyle === 'pie' && $validMentions > 0)
                ? $this->generatePieChartSvgBase64($bars)
                : null;

            return [
                'number'        => $index,
                'title'         => $question->title,
                'type'          => $type,
                'respondents'   => $respondentsCount,
                'mentions'      => $validMentions,
                'coverage_pct'  => $coveragePct,
                'narrative'     => $narrative,
                'chart_type'    => $chartStyle,
                'bars'          => $bars,
                'pie_chart_src' => $pieSvg,
                'text_samples'  => [],
            ];
        }

        // 2. Preguntas numéricas o de calificación (rating / number)
        if (in_array($type, ['rating', 'number'])) {
            $numericValues = $qAnswers->pluck('value')
                ->filter(fn($v) => is_numeric($v))
                ->map(fn($v) => (float) $v)
                ->values();

            $avg = $numericValues->count() > 0 ? round($numericValues->avg(), 2) : 0;
            $min = $numericValues->count() > 0 ? $numericValues->min() : 0;
            $max = $numericValues->count() > 0 ? $numericValues->max() : 0;

            $distribution = $numericValues->countBy(fn($v) => (string) $v)->sortKeys();
            $bars = [];
            $colorIdx = 0;

            foreach ($distribution as $score => $count) {
                $pct = $numericValues->count() > 0 ? round(($count / $numericValues->count()) * 100, 1) : 0;
                $bars[] = [
                    'label' => "Valor / Puntaje: {$score}",
                    'count' => $count,
                    'percentage' => $pct,
                    'color' => $palette[$colorIdx % count($palette)],
                ];
                $colorIdx++;
            }

            $narrative = $numericValues->count() > 0
                ? "De acuerdo con lo reportado en la pregunta {$index} («{$question->title}»), evaluada por {$respondentsCount} encuestados ({$coveragePct}% de la muestra), el indicador registra un promedio general de {$avg}, con un valor mínimo observado de {$min} y un máximo de {$max}."
                : "De acuerdo con lo reportado en la pregunta {$index} («{$question->title}»), no se registran valores numéricos suficientes para calcular tendencia.";

            $pieSvg = ($chartStyle === 'pie' && $numericValues->count() > 0)
                ? $this->generatePieChartSvgBase64($bars)
                : null;

            return [
                'number'        => $index,
                'title'         => $question->title,
                'type'          => $type,
                'respondents'   => $respondentsCount,
                'mentions'      => $validMentions,
                'coverage_pct'  => $coveragePct,
                'narrative'     => $narrative,
                'chart_type'    => $chartStyle,
                'bars'          => $bars,
                'pie_chart_src' => $pieSvg,
                'text_samples'  => [],
            ];
        }

        // 3. Preguntas abiertas (text / textarea)
        $nonEmptyTexts = $qAnswers->pluck('value')
            ->map(fn($v) => trim((string) $v))
            ->filter(fn($v) => $v !== '');

        $topVerbatim = $nonEmptyTexts->countBy()
            ->sortDesc()
            ->take(8)
            ->map(fn($count, $text) => ['text' => $text, 'count' => $count])
            ->values()
            ->all();

        $narrative = "De acuerdo con lo reportado en la pregunta abierta {$index} («{$question->title}»), se recopilaron {$nonEmptyTexts->count()} observaciones cualitativas efectivas ({$coveragePct}% de participación sobre {$totalSample} encuestas). A continuación se destacan las menciones más recurrentes registradas en campo.";

        return [
            'number'        => $index,
            'title'         => $question->title,
            'type'          => $type,
            'respondents'   => $respondentsCount,
            'mentions'      => $nonEmptyTexts->count(),
            'coverage_pct'  => $coveragePct,
            'narrative'     => $narrative,
            'chart_type'    => 'text_list',
            'bars'          => [],
            'pie_chart_src' => null,
            'text_samples'  => $topVerbatim,
        ];
    }

    /**
     * Genera un gráfico de torta (SVG en Base64) compatible de forma nativa con DomPDF.
     */
    protected function generatePieChartSvgBase64(array $items): string
    {
        $total = array_sum(array_column($items, 'count'));
        if ($total <= 0) {
            return '';
        }

        $size = 180;
        $cx = 90;
        $cy = 90;
        $radius = 80;
        $startAngle = -90.0;
        $paths = '';

        $nonZeroItems = array_values(array_filter($items, fn($item) => $item['count'] > 0));

        if (count($nonZeroItems) === 1) {
            $color = $nonZeroItems[0]['color'];
            $paths = "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"{$radius}\" fill=\"{$color}\" />";
        } else {
            foreach ($nonZeroItems as $item) {
                $sliceAngle = ($item['count'] / $total) * 360.0;
                $endAngle = $startAngle + $sliceAngle;

                $startRad = deg2rad($startAngle);
                $endRad = deg2rad($endAngle);

                $x1 = round($cx + $radius * cos($startRad), 2);
                $y1 = round($cy + $radius * sin($startRad), 2);
                $x2 = round($cx + $radius * cos($endRad), 2);
                $y2 = round($cy + $radius * sin($endRad), 2);

                $largeArcFlag = $sliceAngle > 180 ? 1 : 0;
                $color = $item['color'];

                $paths .= "<path d=\"M {$cx} {$cy} L {$x1} {$y1} A {$radius} {$radius} 0 {$largeArcFlag} 1 {$x2} {$y2} Z\" fill=\"{$color}\" stroke=\"#ffffff\" stroke-width=\"1.5\" />";

                $startAngle = $endAngle;
            }
        }

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$size}\" height=\"{$size}\" viewBox=\"0 0 {$size} {$size}\">{$paths}</svg>";

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Exportación en Excel del Resumen de Nómina y Planillas.
     */
    public function exportPayroll(Request $request, Survey $survey)
    {
        $this->authorizeAccess($request->user(), $survey);

        $fileName = 'nomina_' . $survey->slug . '_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new SurveyorPayrollExport($survey->id, $request->date_from, $request->date_to),
            $fileName
        );
    }

    /**
     * Descarga de Acta Individual de Liquidación de Planilla en PDF.
     */
    public function downloadSheetPdf(SurveySheet $sheet)
    {
        $sheet->load(['survey', 'coordinator', 'surveyor', 'responses']);

        $pdf = Pdf::loadView('pdf.sheet-settlement', [
            'sheet' => $sheet,
            'generated_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return $pdf->download("acta_liquidacion_planilla_{$sheet->code}.pdf");
    }

    /**
     * Veredicto de Auditoría Visual de Planilla (Acta Inicial vs. Acta Firmada).
     */
    public function reviewSheet(Request $request, Survey $survey, SurveySheet $sheet)
    {
        $this->authorizeAccess($request->user(), $survey);
        abort_unless($sheet->survey_id === $survey->id, 404);

        $validated = $request->validate([
            'status'           => 'required|in:approved,rejected',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        $sheet->update([
            'status'           => $validated['status'],
            'rejection_reason' => $validated['status'] === 'rejected' ? $validated['rejection_reason'] : null,
            'audited_by'       => $request->user()->id,
            'audited_at'       => now(),
        ]);

        return back()->with('success', $validated['status'] === 'approved'
            ? "Planilla #{$sheet->code} aprobada."
            : "Planilla #{$sheet->code} rechazada.");
    }

    /**
     * Descarga de Ficha Técnica Metodológica de la Encuesta en PDF.
     */
    public function exportTechnicalSheet(Request $request, Survey $survey)
    {
        $this->authorizeAccess($request->user(), $survey);

        $responsesQuery = SurveyResponse::where('survey_id', $survey->id);
        $sheetsQuery = SurveySheet::where('survey_id', $survey->id);

        $totalCaptured = (clone $responsesQuery)->count();
        $validResponses = (clone $responsesQuery)->where('is_flagged', false)->count();
        $flaggedResponses = (clone $responsesQuery)->where('is_flagged', true)->count();
        $avgDurationSec = round((clone $responsesQuery)->avg('duration_seconds') ?? 0);

        $firstCapture = (clone $responsesQuery)->min('completed_at');
        $lastCapture = (clone $responsesQuery)->max('completed_at');

        $totalSheets = (clone $sheetsQuery)->count();
        $auditedSheets = (clone $sheetsQuery)->whereIn('status', ['approved', 'closed', 'completed'])->count();

        $territories = $survey->troops()
            ->select('department', 'city')
            ->distinct()
            ->get()
            ->map(fn($t) => trim(($t->city ? "{$t->city}" : '') . ($t->department ? " ({$t->department})" : '')))
            ->filter()
            ->unique()
            ->implode(', ');

        $pdf = Pdf::loadView('pdf.technical-sheet', [
            'survey'           => $survey->loadCount('questions'),
            'total_captured'   => $totalCaptured,
            'valid_responses'  => $validResponses,
            'flagged_responses' => $flaggedResponses,
            'avg_duration_sec' => $avgDurationSec,
            'first_capture'    => $firstCapture ? Carbon::parse($firstCapture)->format('d/m/Y H:i') : 'Sin registros',
            'last_capture'     => $lastCapture ? Carbon::parse($lastCapture)->format('d/m/Y H:i') : 'Sin registros',
            'total_sheets'     => $totalSheets,
            'audited_sheets'   => $auditedSheets,
            'territories'      => $territories ?: 'Cobertura Nacional / Multizona',
            'generated_at'     => now()->format('d/m/Y H:i:s'),
        ])->setPaper('letter', 'portrait');

        return $pdf->download("ficha_tecnica_{$survey->slug}_" . now()->format('Ymd') . ".pdf");
    }

    /**
     * Valida acceso exclusivo a reportes ejecutivos (Sábana Plana y PDF Gerencial):
     * - Super Administrador: acceso global a todas las campañas.
     * - Gerente de Campaña: únicamente si es dueño o está asignado a esta encuesta.
     */
    protected function authorizeExecutiveReportAccess(User $user, Survey $survey): void
    {
        if ($this->isSuperAdmin($user)) {
            return;
        }

        abort_unless($this->isCampaignManager($user), 403, 'Acceso exclusivo para Super Administración y Gerencia de Campaña.');
        abort_unless($this->canManageSurveyCampaign($user, $survey), 403, 'No tienes permisos sobre esta campaña específica.');
    }

    /**
     * Valida acceso de Super Admin, Gerente de Campaña asignado o Coordinador asignado.
     */
    protected function authorizeAccess(User $user, Survey $survey): void
    {
        if ($this->canManageSurveyCampaign($user, $survey)) {
            return;
        }

        if ($user->hasRole('Coordinador')) {
            $hasAccess = $survey->coordinators()->where('users.id', $user->id)->exists();
            abort_unless($hasAccess, 403, 'No tienes asignada esta encuesta.');
            return;
        }

        abort(403, 'Acceso no autorizado.');
    }
}
