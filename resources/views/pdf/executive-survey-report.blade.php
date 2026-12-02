<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Gerencial - {{ $survey->title }}</title>
    <style>
        @page {
            margin: 18mm 15mm 18mm 15mm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10pt;
            color: #1f2937;
            line-height: 1.45;
        }
        .header {
            border-bottom: 3px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header-title {
            font-size: 17pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0 0 4px 0;
        }
        .header-subtitle {
            font-size: 11pt;
            color: #4b5563;
            margin: 0;
        }
        .meta-bar {
            font-size: 8.5pt;
            color: #6b7280;
            margin-top: 6px;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 18px -8px;
        }
        .kpi-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #1e3a8a;
            border-radius: 4px;
            padding: 10px;
            text-align: center;
            width: 25%;
        }
        .kpi-value {
            font-size: 15pt;
            font-weight: bold;
            color: #0f172a;
            display: block;
        }
        .kpi-label {
            font-size: 8pt;
            color: #475569;
            text-transform: uppercase;
            margin-top: 2px;
            display: block;
        }
        .question-block {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 12px 14px;
            margin-bottom: 14px;
            background-color: #ffffff;
            page-break-inside: avoid;
        }
        .question-header {
            font-size: 11pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0 0 6px 0;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 4px;
        }
        .narrative-box {
            background-color: #eff6ff;
            border-left: 3px solid #2563eb;
            padding: 8px 10px;
            font-size: 9.5pt;
            color: #1e293b;
            margin-bottom: 10px;
            text-align: justify;
        }
        .chart-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .chart-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .bar-label {
            width: 34%;
            color: #334155;
            font-weight: 500;
        }
        .bar-track-cell {
            width: 48%;
        }
        .bar-track {
            width: 100%;
            background-color: #e2e8f0;
            height: 12px;
            border-radius: 3px;
            overflow: hidden;
        }
        .bar-fill {
            background-color: #1e3a8a;
            height: 12px;
        }
        .bar-fill-top {
            background-color: #0284c7;
            height: 12px;
        }
        .bar-stat {
            width: 18%;
            text-align: right;
            font-weight: bold;
            color: #0f172a;
        }
        .pie-layout-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .pie-graphic-cell {
            width: 34%;
            text-align: center;
            vertical-align: middle;
            padding: 6px;
        }
        .pie-legend-cell {
            width: 66%;
            vertical-align: middle;
            padding-left: 10px;
        }
        .legend-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .legend-table td {
            padding: 4px 5px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .color-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 2px;
        }
        .verbatim-list {
            margin: 4px 0 0 0;
            padding-left: 16px;
            font-size: 9pt;
            color: #334155;
        }
        .verbatim-list li {
            margin-bottom: 3px;
        }
        .section-title {
            font-size: 12pt;
            font-weight: bold;
            color: #0f172a;
            margin: 18px 0 8px 0;
            border-bottom: 2px solid #cbd5e1;
            padding-bottom: 3px;
        }
        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            font-size: 8pt;
            color: #94a3b8;
            text-align: right;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>

    <div class="footer">
        AkouData • Informe Gerencial de Resultados • Generado por {{ $generated_by }} el {{ $generated_at }}
    </div>

    <div class="header">
        <div class="header-title">INFORME GERENCIAL DE RESULTADOS</div>
        <div class="header-subtitle">Campaña / Encuesta: <strong>{{ $survey->title }}</strong></div>
        <div class="meta-bar">
            Alcance de la muestra: <strong>{{ $only_valid ? 'Únicamente registros validados (sin incidencias)' : 'Totalidad de registros capturados' }}</strong>
            &nbsp;|&nbsp; Preguntas incluidas: <strong>{{ count($questions_report) }}</strong>
            &nbsp;|&nbsp; Fecha de emisión: {{ $generated_at }}
        </div>
    </div>

    <!-- Indicadores Clave -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <span class="kpi-value">{{ number_format($total_sample) }}</span>
                <span class="kpi-label">Muestra Analizada</span>
            </td>
            <td class="kpi-card">
                <span class="kpi-value">{{ number_format($valid_count) }}</span>
                <span class="kpi-label">Registros Válidos</span>
            </td>
            <td class="kpi-card">
                <span class="kpi-value">{{ number_format($flagged_count) }}</span>
                <span class="kpi-label">Con Incidencia</span>
            </td>
            <td class="kpi-card">
                <span class="kpi-value">{{ $avg_duration }}s</span>
                <span class="kpi-label">Tiempo Promedio</span>
            </td>
        </tr>
    </table>

    <div class="section-title">1. Análisis Dinámico de Tendencias por Pregunta</div>

    @foreach($questions_report as $q)
        <div class="question-block">
            <div class="question-header">
                Pregunta {{ $q['number'] }}: {{ $q['title'] }}
            </div>

            <div class="narrative-box">
                {{ $q['narrative'] }}
            </div>

            @if($q['chart_type'] === 'bars' && count($q['bars']) > 0)
                <table class="chart-table">
                    @foreach($q['bars'] as $idx => $bar)
                        <tr>
                            <td class="bar-label">{{ $bar['label'] }}</td>
                            <td class="bar-track-cell">
                                <div class="bar-track">
                                    <div class="{{ $idx === 0 ? 'bar-fill-top' : 'bar-fill' }}" style="width: {{ $bar['percentage'] }}%;"></div>
                                </div>
                            </td>
                            <td class="bar-stat">{{ $bar['percentage'] }}% ({{ $bar['count'] }})</td>
                        </tr>
                    @endforeach
                </table>
            @elseif($q['chart_type'] === 'pie' && count($q['bars']) > 0)
                @if(!empty($q['pie_chart_src']))
                    <table class="pie-layout-table">
                        <tr>
                            <td class="pie-graphic-cell">
                                <img src="{{ $q['pie_chart_src'] }}" width="155" height="155" alt="Gráfico de torta" />
                            </td>
                            <td class="pie-legend-cell">
                                <table class="legend-table">
                                    @foreach($q['bars'] as $item)
                                        <tr>
                                            <td style="width: 16px;">
                                                <span class="color-dot" style="background-color: {{ $item['color'] }};"></span>
                                            </td>
                                            <td style="color: #334155; font-weight: 500;">{{ $item['label'] }}</td>
                                            <td style="text-align: right; font-weight: bold; color: #0f172a; width: 95px;">
                                                {{ $item['percentage'] }}% ({{ $item['count'] }})
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                        </tr>
                    </table>
                @else
                    <p style="font-size: 8.5pt; color: #64748b; margin: 4px 0 0 0;">Sin datos suficientes para graficar.</p>
                @endif
            @elseif($q['chart_type'] === 'text_list' && count($q['text_samples']) > 0)
                <ul class="verbatim-list">
                    @foreach($q['text_samples'] as $sample)
                        <li>«{{ $sample['text'] }}» <strong>({{ $sample['count'] }} {{ $sample['count'] === 1 ? 'mención' : 'menciones' }})</strong></li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endforeach

    @if($surveyor_ranking->count() > 0)
        <div class="question-block">
            <div class="question-header">2. Distribución de Captura por Encuestador</div>
            <table class="chart-table">
                @foreach($surveyor_ranking as $surv)
                    <tr>
                        <td class="bar-label">{{ $surv['name'] }}</td>
                        <td class="bar-track-cell">
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ $surv['percentage'] }}%;"></div>
                            </div>
                        </td>
                        <td class="bar-stat">{{ $surv['percentage'] }}% ({{ $surv['count'] }})</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

</body>
</html>