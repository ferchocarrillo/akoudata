<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CloseSheetRequest;
use App\Http\Requests\Api\OpenSheetRequest;
use App\Http\Requests\Api\VerifySheetRequest;
use App\Models\SurveySheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SurveySheetController extends Controller
{
    /**
     * Paso 1: El encuestador digita o escanea el código de la planilla física.
     * Retorna la encuesta, preguntas, conteo actual de renglones y si ya tiene foto inicial.
     */
    public function verify(VerifySheetRequest $request): JsonResponse
    {
        $user = $request->user();

        $sheet = SurveySheet::with([
            'survey.questions' => fn($q) => $q->orderBy('order', 'asc'),
            'survey.questions.options' => fn($q) => $q->orderBy('order', 'asc'),
        ])
            ->withCount('responses')
            ->where('code', trim($request->code))
            ->first();

        if (!$sheet) {
            return response()->json([
                'message' => 'El código de planilla no existe en el sistema.',
            ], 404);
        }

        if ($sheet->surveyor_id !== $user->id) {
            return response()->json([
                'message' => 'Esta planilla no está asignada a tu usuario.',
            ], 403);
        }

        if ($sheet->status === 'closed' || $sheet->status === 'approved') {
            return response()->json([
                'message' => 'Esta planilla ya ha sido cerrada y no admite más registros.',
            ], 422);
        }

        $hasBlankPhoto = !empty($sheet->blank_photo_path);
        $isOpened = ($sheet->status === 'opened') || $hasBlankPhoto;
        $completedRows = (int) $sheet->responses_count;

        return response()->json([
            'message' => 'Planilla verificada correctamente.',
            'sheet' => [
                'id'              => $sheet->id,
                'code'            => $sheet->code,
                'status'          => $sheet->status,
                'is_opened'       => $isOpened,
                'has_blank_photo' => $hasBlankPhoto,
                'completed_rows'  => $completedRows,
                'next_row'        => $completedRows + 1,
                'survey'          => $sheet->survey,
            ],
        ]);
    }

    /**
     * Paso 2: Apertura de jornada. Requiere foto de la planilla en blanco.
     * Si ya fue abierta o ya tiene foto inicial, no permite volver a abrirla.
     */
    public function open(OpenSheetRequest $request, SurveySheet $sheet): JsonResponse
    {
        $user = $request->user();

        if ($sheet->surveyor_id !== $user->id) {
            return response()->json(['message' => 'No autorizado para abrir esta planilla.'], 403);
        }

        if ($sheet->status !== 'assigned' || !empty($sheet->blank_photo_path)) {
            return response()->json([
                'message' => 'La planilla ya se encuentra abierta o ya tiene foto inicial registrada.',
            ], 422);
        }

        // Almacenar evidencia fotográfica
        $photoPath = $request->file('photo')->store('sheets/blank', 'public');

        $sheet->update([
            'status'           => 'opened',
            'blank_photo_path' => $photoPath,
            'opened_at'        => now(),
            'opened_latitude'  => $request->latitude,
            'opened_longitude' => $request->longitude,
        ]);

        $completedRows = $sheet->responses()->count();

        return response()->json([
            'message' => 'Jornada iniciada. Planilla abierta correctamente.',
            'sheet'   => array_merge($sheet->fresh()->toArray(), [
                'is_opened'       => true,
                'has_blank_photo' => true,
                'completed_rows'  => $completedRows,
                'next_row'        => $completedRows + 1,
            ]),
        ]);
    }

    /**
     * Paso 3: Cierre de jornada. Requiere foto de las firmas y conteo manual.
     */
    public function close(CloseSheetRequest $request, SurveySheet $sheet): JsonResponse
    {
        $user = $request->user();

        if ($sheet->surveyor_id !== $user->id) {
            return response()->json(['message' => 'No autorizado para cerrar esta planilla.'], 403);
        }

        if ($sheet->status !== 'opened') {
            return response()->json(['message' => 'La planilla debe estar en estado abierta para proceder al cierre.'], 422);
        }

        // Subir foto con firmas
        $photoPath = $request->file('photo')->store('sheets/signed', 'public');

        // Contar las encuestas digitales sincronizadas hasta el momento
        $digitalCount = $sheet->responses()->count();

        $sheet->update([
            'status'                 => 'closed',
            'signed_photo_path'      => $photoPath,
            'closed_at'              => now(),
            'closed_latitude'        => $request->latitude,
            'closed_longitude'       => $request->longitude,
            'reported_surveys_count' => $request->reported_surveys_count,
            'digital_surveys_count'  => $digitalCount,
            'notes'                  => $request->notes,
        ]);

        $diff = abs($sheet->reported_surveys_count - $digitalCount);

        return response()->json([
            'message'        => 'Planilla cerrada exitosamente.',
            'digital_count'  => $digitalCount,
            'reported_count' => $sheet->reported_surveys_count,
            'is_consistent'  => ($diff === 0),
            'difference'     => $diff,
            'sheet'          => $sheet->fresh(),
        ]);
    }

    /**
     * Cierre de jornada buscando la planilla por su código QR (sheet_code).
     */
    public function closeByCode(CloseSheetRequest $request): JsonResponse
    {
        $sheet = SurveySheet::where('code', trim($request->sheet_code))->first();

        if (!$sheet) {
            return response()->json(['message' => 'No se encontró la planilla con ese código.'], 404);
        }

        return $this->close($request, $sheet);
    }
}
