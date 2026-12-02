<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Planillas Consolidadas - {{ $survey->title }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 12mm 15mm 12mm 15mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1a202c;
            background: #ffffff;
            margin: 0;
            padding: 0;
            font-size: 10pt;
            line-height: 1.25;
        }

        /* Cada planilla finaliza obligando un salto de página */
        .sheet-page {
            page-break-after: always;
            height: 100%;
        }

        .sheet-page:last-child {
            page-break-after: avoid;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border-bottom: 2px solid #1a365d;
            padding-bottom: 6px;
        }

        .header-title {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #1a365d;
            margin: 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cbd5e0;
            margin-bottom: 12px;
            font-size: 8.5pt;
        }

        .meta-table td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
        }

        .meta-label {
            background-color: #f7fafc;
            font-weight: bold;
            color: #4a5568;
            width: 18%;
        }

        .meta-val {
            color: #1a202c;
            width: 32%;
        }

        .question-box {
            margin-bottom: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
            padding: 6px 10px;
            background-color: #fcfcfc;
        }

        .question-header {
            font-weight: bold;
            font-size: 9.5pt;
            margin-bottom: 4px;
            color: #2d3748;
        }

        .option-item {
            display: inline-block;
            margin-right: 15px;
            margin-bottom: 3px;
            font-size: 8.5pt;
        }

        .check-box {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1.5px solid #4a5568;
            margin-right: 4px;
            vertical-align: middle;
        }

        .line-input {
            border-bottom: 1px dotted #718096;
            height: 18px;
            width: 100%;
            margin-top: 4px;
        }

        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .signatures-table td {
            width: 50%;
            text-align: center;
            padding-top: 25px;
        }

        .sig-line {
            border-top: 1px solid #4a5568;
            width: 75%;
            margin: 0 auto;
            font-size: 8.5pt;
            font-weight: bold;
            color: #4a5568;
            padding-top: 3px;
        }
    </style>
</head>
<body>

    @foreach($sheets as $sheet)
        <div class="sheet-page">
            <!-- Encabezado y Folio -->
            <table class="header-table">
                <tr>
                    <td style="width: 70%;">
                        <div class="header-title">{{ $survey->title }}</div>
                        <span style="font-size: 8pt; color: #718096;">Planilla Oficial de Despliegue Territorial</span>
                    </td>
                    <td style="width: 30%; text-align: right; vertical-align: bottom;">
                        <span style="font-size: 13pt; font-family: monospace; font-weight: bold; color: #c53030;">
                            FOLIO: #{{ $sheet->code ?? str_pad($sheet->id, 6, '0', STR_PAD_LEFT) }}
                        </span>
                    </td>
                </tr>
            </table>

            <!-- Identificación Logística del Personal -->
            <table class="meta-table">
                <tr>
                    <td class="meta-label">Cuadrilla / Tropa:</td>
                    <td class="meta-val"><strong>{{ $sheet->troop->name ?? 'Asignación Central' }}</strong></td>
                    <td class="meta-label">Coordinador:</td>
                    <td class="meta-val">{{ $sheet->coordinator->name ?? 'General' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Encuestador Titular:</td>
                    <td class="meta-val">{{ $sheet->surveyor->name ?? 'Sin asignar' }}</td>
                    <td class="meta-label">Cédula:</td>
                    <td class="meta-val">{{ $sheet->surveyor->document_id ?? 'N/D' }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Ubicación Asignada:</td>
                    <td class="meta-val">
                        {{ $sheet->troop->city ?? $sheet->surveyor->city ?? 'Municipio' }} - 
                        {{ $sheet->troop->department ?? $sheet->surveyor->department ?? 'Depto' }}
                    </td>
                    <td class="meta-label">Fecha / Hora:</td>
                    <td class="meta-val">____ / ____ / 2026 &nbsp;&nbsp; __:__</td>
                </tr>
            </table>

            <!-- Bucle de Preguntas -->
            @foreach($survey->questions as $idx => $q)
                <div class="question-box">
                    <div class="question-header">
                        {{ $idx + 1 }}. {{ $q->title }}
                    </div>

                    @if(in_array($q->type, ['single_choice', 'multiple_choice']))
                        <div>
                            @foreach($q->options as $opt)
                                <div class="option-item">
                                    <span class="check-box"></span>
                                    <span>{{ is_array($opt) ? ($opt['label'] ?? '') : (is_object($opt) ? ($opt->label ?? $opt->option_text ?? '') : $opt) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="line-input"></div>
                        <div class="line-input"></div>
                    @endif
                </div>
            @endforeach

            <!-- Firmas de Auditoría -->
            <table class="signatures-table">
                <tr>
                    <td>
                        <div class="sig-line">Firma Encuestador / Cédula</div>
                    </td>
                    <td>
                        <div class="sig-line">Firma del Informante / Contacto</div>
                    </td>
                </tr>
            </table>
        </div>
    @endforeach

</body>
</html>