<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Liquidación - Planilla {{ $sheet->code }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 12px; color: #333; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #2563eb; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { font-size: 18px; margin: 0; color: #1e293b; text-transform: uppercase; }
        .header p { margin: 4px 0 0; color: #64748b; font-size: 11px; }
        .section-title { font-size: 13px; font-weight: bold; background-color: #f1f5f9; padding: 6px 10px; margin-top: 15px; margin-bottom: 10px; border-left: 4px solid #2563eb; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f8fafc; font-weight: 600; color: #475569; width: 30%; }
        .badge { display: inline-block; padding: 3px 7px; font-size: 10px; font-weight: bold; border-radius: 4px; text-transform: uppercase; }
        .badge-success { background-color: #dcfce7; color: #15803d; }
        .badge-danger { background-color: #fee2e2; color: #b91c1c; }
        .badge-warning { background-color: #fef3c7; color: #b45309; }
        .signatures { margin-top: 40px; width: 100%; }
        .sign-box { border-top: 1px solid #333; width: 40%; text-align: center; padding-top: 5px; font-size: 11px; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Acta de Liquidación y Auditoría de Planilla</h1>
        <p>Código Único: <strong>{{ $sheet->code }}</strong> | Emitido: {{ $generated_at }}</p>
    </div>

    <div class="section-title">1. Información General y Asignación</div>
    <table>
        <tr>
            <th>Campaña / Encuesta</th>
            <td>{{ $sheet->survey->title ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Coordinador Responsable</th>
            <td>{{ $sheet->coordinator->name ?? 'N/A' }} ({{ $sheet->coordinator->email ?? '' }})</td>
        </tr>
        <tr>
            <th>Encuestador Titular</th>
            <td>{{ $sheet->surveyor->name ?? 'N/A' }} ({{ $sheet->surveyor->email ?? '' }})</td>
        </tr>
        <tr>
            <th>Estado de Liquidación</th>
            <td><span class="badge {{ $sheet->status === 'approved' ? 'badge-success' : 'badge-warning' }}">{{ $sheet->status }}</span></td>
        </tr>
    </table>

    <div class="section-title">2. Métricas de Campo y Verificación de Conteo</div>
    <table>
        <tr>
            <th>Hora de Inicio / Apertura</th>
            <td>{{ $sheet->opened_at ? $sheet->opened_at->format('Y-m-d H:i:s') : 'Sin registro' }}</td>
        </tr>
        <tr>
            <th>Hora de Cierre</th>
            <td>{{ $sheet->closed_at ? $sheet->closed_at->format('Y-m-d H:i:s') : 'En curso' }}</td>
        </tr>
        <tr>
            <th>Encuestas Anotadas en Físico</th>
            <td><strong>{{ $sheet->reported_surveys_count }}</strong></td>
        </tr>
        <tr>
            <th>Encuestas Válidas en Plataforma</th>
            <td><strong>{{ $sheet->responses->count() }}</strong></td>
        </tr>
        <tr>
            <th>Consistencia de Conteo</th>
            <td>
                @if($sheet->reported_surveys_count === $sheet->responses->count())
                    <span class="badge badge-success">Conforme (Coinciden)</span>
                @else
                    <span class="badge badge-danger">Inconsistencia (Diferencia: {{ abs($sheet->reported_surveys_count - $sheet->responses->count()) }})</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Alertas de Antifraude en Lote</th>
            <td>
                @php $flagged = $sheet->responses->where('is_flagged', true)->count(); @endphp
                @if($flagged > 0)
                    <span class="badge badge-danger">{{ $flagged }} encuestas bajo sospecha</span>
                @else
                    <span class="badge badge-success">Sin alertas</span>
                @endif
            </td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td style="border: none; text-align: center;">
                <div class="sign-box" style="margin: 0 auto;">
                    Firma Coordinador<br>
                    <strong>{{ $sheet->coordinator->name ?? '' }}</strong>
                </div>
            </td>
            <td style="border: none; text-align: center;">
                <div class="sign-box" style="margin: 0 auto;">
                    Firma Encuestador<br>
                    <strong>{{ $sheet->surveyor->name ?? '' }}</strong>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>