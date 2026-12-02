<?php

namespace App\Exports;

use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveyRawDataExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected Survey $survey;
    protected bool $onlyValid;
    protected $questions;

    public function __construct(Survey $survey, bool $onlyValid = false)
    {
        $this->survey = $survey;
        $this->onlyValid = $onlyValid;
        $this->questions = $survey->questions()->orderBy('order')->get();
    }

    /**
     * Obtiene la colección completa de respuestas con sus relaciones de auditoría.
     */
    public function collection(): Collection
    {
        $query = SurveyResponse::with([
            'surveyor:id,name,email,city,department',
            'surveyor.troops',
            'sheet:id,code,coordinator_id',
            'sheet.coordinator:id,name',
            'answers.option',
        ])->where('survey_id', $this->survey->id);

        if ($this->onlyValid) {
            $query->where('is_flagged', false);
        }

        return $query->orderBy('id')->get();
    }

    /**
     * Construye los encabezados fijos de trazabilidad + 1 columna por cada pregunta en orden.
     */
    public function headings(): array
    {
        $fixedHeaders = [
            'ID Registro',
            'Código Planilla / Acta',
            'Fecha y Hora Captura',
            'Encuestador',
            'Coordinador',
            'Tropa / Zona',
            'Ciudad / Departamento',
            'Latitud GPS',
            'Longitud GPS',
            'Duración (seg)',
            'Estado Integridad',
            'Motivo Alerta',
        ];

        $questionHeaders = $this->questions->map(function ($q, $index) {
            $num = $index + 1;
            return "P{$num}. {$q->title}";
        })->toArray();

        return array_merge($fixedHeaders, $questionHeaders);
    }

    /**
     * Mapea cada encuesta aplicada en una fila plana cruzando sus respuestas dinámicas.
     */
    public function map($response): array
    {
        $troop = $response->surveyor?->troops->firstWhere('survey_id', $this->survey->id)
            ?? $response->surveyor?->troops->first();

        $city = $troop?->city ?? $response->surveyor?->city ?? '';
        $department = $troop?->department ?? $response->surveyor?->department ?? '';

        $location = ($city || $department)
            ? trim($city . ($department ? " - {$department}" : ''), ' -')
            : 'N/A';

        $fixedRow = [
            $response->id,
            $response->sheet?->code ?? 'SIN PLANILLA',
            $response->completed_at?->format('Y-m-d H:i:s') ?? $response->created_at?->format('Y-m-d H:i:s'),
            $response->surveyor?->name ?? 'N/A',
            $response->sheet?->coordinator?->name ?? 'N/A',
            $troop?->name ?? 'N/A',
            $location,
            $response->latitude ?? '',
            $response->longitude ?? '',
            $response->duration_seconds ?? 0,
            $response->is_flagged ? 'INCIDENCIA / MARCADA' : 'VÁLIDA',
            $response->flag_reason ?? '',
        ];

        $answersGrouped = $response->answers->groupBy('survey_question_id');

        $dynamicAnswers = $this->questions->map(function ($question) use ($answersGrouped) {
            $qAnswers = $answersGrouped->get($question->id);

            if (!$qAnswers || $qAnswers->isEmpty()) {
                return '';
            }

            return $qAnswers->map(function ($ans) {
                if ($ans->option) {
                    return $ans->option->label ?? $ans->option->text ?? $ans->option->title ?? $ans->value;
                }
                return $ans->value;
            })->filter(fn($v) => $v !== null && $v !== '')->implode(', ');
        })->toArray();

        return array_merge($fixedRow, $dynamicAnswers);
    }

    /**
     * Da formato corporativo a la fila de encabezados.
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E3A8A'],
                ],
            ],
        ];
    }
}
