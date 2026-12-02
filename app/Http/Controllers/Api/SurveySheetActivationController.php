<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SurveySheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SurveySheetActivationController extends Controller
{
    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sheet_code' => 'required|string',
            'latitude'   => 'nullable|numeric|between:-90,90',
            'longitude'  => 'nullable|numeric|between:-180,180',
            'photo'      => 'nullable|image|max:10240',
        ]);

        $user = $request->user();

        $sheet = SurveySheet::withCount('responses')
            ->where('code', trim($validated['sheet_code']))
            ->first();

        if (!$sheet) {
            return response()->json([
                'success' => false,
                'message' => 'El código de planilla no existe en el sistema.',
            ], 404);
        }

        if ($sheet->surveyor_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Esta planilla no está asignada a tu usuario.',
            ], 403);
        }

        if ($sheet->status === 'closed' || $sheet->status === 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Esta planilla ya ha sido cerrada.',
            ], 422);
        }

        // Guardar foto inicial si viene en la petición y aún no existe en BD
        $photoPath = $sheet->blank_photo_path;
        if ($request->hasFile('photo') && empty($photoPath)) {
            $photoPath = $request->file('photo')->store('sheets/blank', 'public');
        }

        if ($sheet->status === 'assigned' || (!empty($photoPath) && empty($sheet->blank_photo_path))) {
            $sheet->update([
                'status'           => 'opened',
                'blank_photo_path' => $photoPath,
                'opened_at'        => $sheet->opened_at ?? Carbon::now(),
                'opened_latitude'  => $sheet->opened_latitude ?? ($validated['latitude'] ?? null),
                'opened_longitude' => $sheet->opened_longitude ?? ($validated['longitude'] ?? null),
            ]);
        }

        $completedRows = (int) $sheet->responses_count;
        $hasBlankPhoto = !empty($sheet->fresh()->blank_photo_path);

        return response()->json([
            'success' => true,
            'message' => 'Planilla verificada y activa.',
            'data'    => [
                'sheet_id'               => $sheet->id,
                'code'                   => $sheet->code,
                'status'                 => $sheet->fresh()->status,
                'survey_id'              => $sheet->survey_id,
                'opened_at'              => $sheet->opened_at?->toDateTimeString(),
                'is_opened'              => ($sheet->fresh()->status === 'opened' || $hasBlankPhoto),
                'has_blank_photo'        => $hasBlankPhoto,
                'completed_rows'         => $completedRows,
                'next_row'               => $completedRows + 1,
                'reported_surveys_count' => $sheet->reported_surveys_count,
                'digital_surveys_count'  => $completedRows,
            ],
        ], 200);
    }
}
