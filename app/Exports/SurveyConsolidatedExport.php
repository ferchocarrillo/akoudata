<?php

namespace App\Exports;

use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SurveyConsolidatedExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    protected Survey $survey;
    protected $questions;

    public function __construct(Survey $survey)
    {
        $this->survey = $survey;
        $this->questions = $survey->questions()->orderBy('order')->get();
    }

    public function query(): Builder
    {
        return SurveyResponse::query()
            ->with(['surveyor', 'sheet', 'answers'])
            ->where('survey_id', $this->survey->id);
    }

    public function headings(): array
    {
        $headers = [
            'ID Registro',
            'Código Planilla',
            'Encuestador',
            'Email Encuestador',
            'Fecha Inicio',
            'Fecha Fin',
            'Duración (Segundos)',
            'Latitud',
            'Longitud',
            'Precisión GPS (m)',
            'Marcada como Fraude',
            'Motivo de Alerta',
        ];

        foreach ($this->questions as $question) {
            $headers[] = $question->title ?? "Pregunta {$question->id}";
        }

        return $headers;
    }

    /**
     * @param SurveyResponse $response
     */
    public function map($response): array
    {
        $answersKeyed = $response->answers->keyBy('survey_question_id');

        $row = [
            $response->id,
            $response->sheet?->code ?? 'N/A',
            $response->surveyor?->name ?? 'N/A',
            $response->surveyor?->email ?? 'N/A',
            $response->started_at?->format('Y-m-d H:i:s'),
            $response->completed_at?->format('Y-m-d H:i:s'),
            $response->duration_seconds ?? 0,
            $response->latitude,
            $response->longitude,
            $response->accuracy,
            $response->is_flagged ? 'SI' : 'NO',
            $response->flag_reason ?? '',
        ];

        foreach ($this->questions as $question) {
            $ans = $answersKeyed->get($question->id);
            $row[] = $ans ? ($ans->value ?? '') : '';
        }

        return $row;
    }
}
