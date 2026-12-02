<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha Técnica - {{ $survey->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .subtitle { font-size: 9.5px; color: #64748b; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 10px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; width: 34%; font-weight: bold; color: #0f172a; }
        .footer { margin-top: 22px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Ficha Técnica de Estudio Estadístico</div>
        <div class="subtitle">Campaña: {{ $survey->slug }} · Emitido el {{ $generated_at }}</div>
    </div>

    <table>
        <tr>
            <th>Nombre del Estudio / Encuesta</th>
            <td><strong>{{ $survey->title }}</strong></td>
        </tr>
        <tr>
            <th>Objetivo / Descripción</th>
            <td>{{ $survey->description ?: 'Recolección de información primaria en terreno mediante instrumento estructurado.' }}</td>
        </tr>
        <tr>
            <th>Firma Realizadora / Operador</th>
            <td>Orso Bruno — Plataforma de Investigación y Auditoría de Campo</td>
        </tr>
        <tr>
            <th>Tamaño de la Muestra</th>
            <td>
                <strong>Muestra Planeada (Meta):</strong> {{ number_format($survey->target_responses) }} encuestas<br>
                <strong>Muestra Recolectada Total:</strong> {{ number_format($total_captured) }} encuestas<br>
                <strong>Muestra Efectiva Válida (Sin alertas):</strong> {{ number_format($valid_responses) }} encuestas
            </td>
        </tr>
        <tr>
            <th>Estructura del Instrumento</th>
            <td>Cuestionario estructurado de {{ $survey->questions_count }} preguntas aplicadas en campo.</td>
        </tr>
        <tr>
            <th>Cobertura Geográfica</th>
            <td>{{ $territories }}</td>
        </tr>
        <tr>
            <th>Período de Trabajo de Campo</th>
            <td>
                <strong>Primera toma registrada:</strong> {{ $first_capture }}<br>
                <strong>Última toma registrada:</strong> {{ $last_capture }}
            </td>
        </tr>
        <tr>
            <th>Técnica de Recolección</th>
            <td>
                Entrevista presencial asistida por dispositivo móvil (CAPI offline-first) con captura georreferenciada
                {{ $survey->requires_gps ? '(GPS obligatorio activo)' : '(GPS opcional)' }}.
            </td>
        </tr>
        <tr>
            <th>Control de Calidad y Auditoría</th>
            <td>
                • <strong>Duración promedio por encuesta:</strong> {{ $avg_duration_sec }} segundos (Mínimo exigido: {{ $survey->min_duration_seconds }}s).<br>
                • <strong>Trazabilidad física:</strong> {{ number_format($audited_sheets) }} de {{ number_format($total_sheets) }} planillas físicas con código QR verificadas mediante registro fotográfico de apertura y cierre.<br>
                • <strong>Registros marcados para revisión:</strong> {{ number_format($flagged_responses) }} tomas.
            </td>
        </tr>
    </table>

    <div class="footer">
        Documento generado automáticamente a partir de los registros auditados en base de datos. Cada encuesta cuenta con sello de tiempo, identificación del encuestador y respaldo de planilla física.
    </div>
</body>
</html>