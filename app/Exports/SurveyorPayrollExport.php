<?php

namespace App\Exports;

use App\Models\SurveySheet;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SurveyorPayrollExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    protected ?int $surveyId;
    protected ?string $dateFrom;
    protected ?string $dateTo;

    public function __construct(?int $surveyId = null, ?string $dateFrom = null, ?string $dateTo = null)
    {
        $this->surveyId = $surveyId;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
    }

    public function query(): Builder
    {
        $query = SurveySheet::query()
            ->with(['survey', 'coordinator', 'surveyor'])
            ->withCount([
                'responses',
                'responses as flagged_responses_count' => function ($q) {
                    $q->where('is_flagged', true);
                }
            ]);

        if ($this->surveyId) {
            $query->where('survey_id', $this->surveyId);
        }

        if ($this->dateFrom) {
            $query->whereDate('opened_at', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('closed_at', '<=', $this->dateTo);
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'ID Planilla',
            'Código Planilla',
            'Encuesta',
            'Coordinador Responsable',
            'Encuestador',
            'Estado',
            'Apertura (Inicio)',
            'Cierre (Final)',
            'Horas Totales Jornada',
            'Encuestas Reportadas (Físico)',
            'Encuestas Digitales (Sistema)',
            'Diferencia',
            'Consistente',
            'Encuestas Sospechosas / Fraude',
            'Observaciones',
        ];
    }

    /**
     * @param SurveySheet $sheet
     */
    public function map($sheet): array
    {
        $diff = ($sheet->reported_surveys_count ?? 0) - ($sheet->responses_count ?? 0);
        $isConsistent = ($diff === 0 && $sheet->status === 'closed') ? 'SI' : 'NO';

        $totalHours = '';
        if ($sheet->opened_at && $sheet->closed_at) {
            $totalHours = round($sheet->closed_at->diffInMinutes($sheet->opened_at) / 60, 2);
        }

        return [
            $sheet->id,
            $sheet->code,
            $sheet->survey?->title ?? 'N/A',
            $sheet->coordinator?->name ?? 'N/A',
            $sheet->surveyor?->name ?? 'N/A',
            $sheet->status,
            $sheet->opened_at?->format('Y-m-d H:i:s'),
            $sheet->closed_at?->format('Y-m-d H:i:s'),
            $totalHours,
            $sheet->reported_surveys_count,
            $sheet->responses_count,
            $diff,
            $isConsistent,
            $sheet->flagged_responses_count,
            $sheet->notes ?? '',
        ];
    }
}
