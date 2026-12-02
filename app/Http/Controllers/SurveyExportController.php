<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SurveyExportController extends Controller
{
    public function export(Request $request, Survey $survey): StreamedResponse
    {
        $filename = "encuesta_{$survey->id}_" . now()->format('Ymd_His') . ".csv";

        // Obtener preguntas dinámicas para armar cabeceras
        $questions = $survey->questions()->orderBy('order')->get();

        return response()->streamDownload(function () use ($survey, $questions, $request) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para Excel
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Cabeceras base + auditoría + preguntas
            $headers = [
                'ID Registro',
                'Encuestador',
                'Supervisor',
                'Estado Auditoría',
                'Fecha Inicio',
                'Fecha Fin',
                'Latitud',
                'Longitud',
                'Código QR Planilla'
            ];
            foreach ($questions as $q) {
                $headers[] = $q->title;
            }
            fputcsv($handle, $headers, ';'); // Punto y coma estándar para Excel en español

            // Query con filtros activos del dashboard
            $query = $survey->submissions()
                ->with(['user', 'supervisor', 'answers'])
                ->when($request->status, fn($q, $status) => $q->where('audit_status', $status))
                ->when($request->date_from, fn($q, $date) => $q->whereDate('created_at', '>=', $date))
                ->when($request->date_to, fn($q, $date) => $q->whereDate('created_at', '<=', $date));

            $query->chunk(500, function ($submissions) use ($handle, $questions) {
                foreach ($submissions as $sub) {
                    $answersMap = $sub->answers->pluck('value', 'question_id');

                    $row = [
                        $sub->id,
                        $sub->user?->name ?? 'N/A',
                        $sub->supervisor?->name ?? 'N/A',
                        $sub->audit_status,
                        $sub->started_at,
                        $sub->finished_at,
                        $sub->latitude,
                        $sub->longitude,
                        $sub->qr_code,
                    ];

                    foreach ($questions as $q) {
                        $val = $answersMap[$q->id] ?? '';
                        $row[] = is_array($val) ? implode(', ', $val) : $val;
                    }

                    fputcsv($handle, $row, ';');
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
