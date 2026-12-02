<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Planilla de Recolección de Firmas - {{ $survey->title }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 8mm 10mm 8mm 10mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
            font-size: 8pt;
            line-height: 1.15;
        }

        .sheet-container {
            background: #ffffff;
            width: 100%;
            max-width: 820px;
            margin: 15px auto;
            padding: 16px 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            page-break-after: always;
            border: 1px solid #cbd5e1;
        }

        .sheet-container:last-child {
            page-break-after: avoid;
        }

        .print-btn-bar {
            background: #0f172a;
            color: #ffffff;
            padding: 10px 18px;
            text-align: center;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            font-size: 12px;
        }

        .print-btn-bar button {
            background: #4f46e5;
            color: #ffffff;
            border: none;
            padding: 6px 18px;
            font-weight: bold;
            font-size: 11px;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 10px;
        }

        /* Encabezado Superior Compacto con QR */
        .top-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #0f172a;
            margin-bottom: 6px;
        }

        .top-table td {
            padding: 4px 6px;
            vertical-align: middle;
            border: 1px solid #cbd5e1;
        }

        .qr-box {
            width: 90px;
            text-align: center;
            background: #ffffff;
            padding: 4px !important;
            border-right: 1.5px solid #0f172a !important;
        }

        .header-title-box {
            background: #f8fafc;
        }

        .survey-title {
            font-size: 10.5pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            margin: 0 0 2px 0;
        }

        .sub-bar {
            font-size: 7pt;
            color: #475569;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .meta-grid-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }

        .meta-grid-table td {
            padding: 2px 4px;
            border: none;
        }

        .meta-label {
            font-weight: bold;
            color: #334155;
            width: 18%;
        }

        .meta-val {
            color: #0f172a;
            font-weight: 600;
            width: 32%;
        }

        .folio-tag {
            font-family: monospace;
            font-size: 10pt;
            font-weight: bold;
            color: #b91c1c;
        }

        /* Leyenda legal compacta */
        .habeas-data {
            font-size: 6.5pt;
            color: #475569;
            text-align: justify;
            margin-bottom: 5px;
            line-height: 1.15;
            border-left: 2px solid #0f172a;
            padding-left: 5px;
        }

        /* Tabla Tabular de Renglones (20 - 25 filas) */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #0f172a;
        }

        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 4px 2px;
            border: 1px solid #1e293b;
            text-align: center;
        }

        .data-table td {
            border: 1px solid #94a3b8;
            padding: 0 3px;
            height: 25px; /* Altura calibrada para 20-25 filas en página carta */
            vertical-align: middle;
            font-size: 7pt;
        }

        .col-num {
            width: 4%;
            text-align: center;
            font-weight: bold;
            background-color: #f8fafc;
            color: #334155;
        }

        .col-name {
            width: 32%;
        }

        .col-doc {
            width: 16%;
            text-align: center;
        }

        .col-phone {
            width: 16%;
            text-align: center;
        }

        .col-auth {
            width: 7%;
            text-align: center;
            font-size: 6.5pt;
            color: #64748b;
        }

        .col-sign {
            width: 25%;
        }

        /* Pie de firma del encuestador */
        .bottom-table {
            width: 100%;
            margin-top: 6px;
            border-collapse: collapse;
            font-size: 7pt;
        }

        .bottom-table td {
            vertical-align: bottom;
            padding: 2px;
        }

        .enc-sign-line {
            border-top: 1px solid #0f172a;
            width: 80%;
            margin-top: 18px;
            padding-top: 2px;
            font-weight: bold;
            text-align: center;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .print-btn-bar {
                display: none;
            }
            .sheet-container {
                box-shadow: none;
                margin: 0;
                padding: 0;
                max-width: 100%;
                border: none;
            }
        }
    </style>
</head>
<body>

    <div class="print-btn-bar">
        <span>Se han preparado <strong>{{ count($sheets) }}</strong> planillas de recolección física.</span>
        <button onclick="window.print()">🖨️ Mandar a Imprimir (Ctrl + P)</button>
    </div>

    @forelse($sheets as $sheet)
        @php
            $troop = $sheet->surveyor?->troops?->first();
            $folioCode = $sheet->code ?? str_pad($sheet->id, 6, '0', STR_PAD_LEFT);
            // Capacidad de renglones configurada en la encuesta (20 a 25)
            $rowsCount = max(20, min(25, (int)($survey->surveys_per_sheet ?? 20)));
        @endphp
        <div class="sheet-container">
            
            <!-- ENCABEZADO SUPERIOR CON QR Y METADATOS -->
            <table class="top-table">
                <tr>
                    <!-- Código QR escaneable desde la app móvil Flutter -->
                    <td class="qr-box">
                        {!! SimpleSoftwareIO\QrCode\Facades\QrCode::size(80)->generate($folioCode) !!}
                        <div style="font-size: 6pt; font-weight: bold; margin-top: 2px;">ESCANEAR QR</div>
                    </td>

                    <!-- Título y Datos del Despliegue -->
                    <td class="header-title-box">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 3px;">
                            <div>
                                <h1 class="survey-title">{{ $survey->title }}</h1>
                                <div class="sub-bar">PLANILLA OFICIAL DE RECOLECCIÓN Y RESPALDO DE FIRMAS</div>
                            </div>
                            <div style="text-align: right;">
                                <span class="folio-tag">FOLIO: #{{ $folioCode }}</span>
                            </div>
                        </div>

                        <table class="meta-grid-table">
                            <tr>
                                <td class="meta-label">Cuadrilla / Tropa:</td>
                                <td class="meta-val">{{ $troop->name ?? 'Asignación Central' }}</td>
                                <td class="meta-label">Coordinador:</td>
                                <td class="meta-val">{{ $sheet->coordinator->name ?? 'General' }}</td>
                            </tr>
                            <tr>
                                <td class="meta-label">Encuestador Titular:</td>
                                <td class="meta-val">{{ $sheet->surveyor->name ?? 'Sin asignar' }}</td>
                                <td class="meta-label">Cédula Encuestador:</td>
                                <td class="meta-val">{{ $sheet->surveyor->document_id ?? 'N/D' }}</td>
                            </tr>
                            <tr>
                                <td class="meta-label">Municipio / Territorio:</td>
                                <td class="meta-val">
                                    {{ $troop->city ?? $sheet->surveyor->city ?? 'Municipio' }} - 
                                    {{ $troop->department ?? $sheet->surveyor->department ?? 'Depto' }}
                                </td>
                                <td class="meta-label">Fecha de Levantamiento:</td>
                                <td class="meta-val">____ / ____ / 2026</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <!-- TEXTO LEGAL HABEAS DATA COMPACTO -->
            <div class="habeas-data">
                <strong>AUTORIZACIÓN TRATAMIENTO DE DATOS (Ley 1581 de 2012):</strong> Quien suscribe este formato declara de manera voluntaria, previa e informada que autoriza el tratamiento de sus datos personales suministrados para fines estadísticos, validación territorial y auditoría del presente estudio.
            </div>

            <!-- TABLA TABULAR DE REGISTROS (20 A 25 RENGLONES) -->
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-num">#</th>
                        <th class="col-name">Nombres y Apellidos Completos</th>
                        <th class="col-doc">Nº Documento (C.C.)</th>
                        <th class="col-phone">Teléfono / WhatsApp</th>
                        <th class="col-auth">¿Autoriza?</th>
                        <th class="col-sign">Firma del Informante</th>
                    </tr>
                </thead>
                <tbody>
                    @for($i = 1; $i <= $rowsCount; $i++)
                        <tr>
                            <td class="col-num">{{ $i }}</td>
                            <td class="col-name"></td>
                            <td class="col-doc"></td>
                            <td class="col-phone"></td>
                            <td class="col-auth">SÍ [ &nbsp; ] NO [ &nbsp; ]</td>
                            <td class="col-sign"></td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <!-- PIE DE PLANILLA: RESPONSABLE Y AUDITORÍA -->
            <table class="bottom-table">
                <tr>
                    <td style="width: 55%;">
                        <div style="font-size: 6.5pt; color: #64748b; line-height: 1.2;">
                            • Cada fila debe corresponder a una toma registrada en el aplicativo móvil.<br>
                            • Al completar la planilla, tome la fotografía desde la app para cerrar el folio <strong>#{{ $folioCode }}</strong>.
                        </div>
                    </td>
                    <td style="width: 45%; text-align: center;">
                        <div class="enc-sign-line">
                            Firma del Encuestador Responsable (C.C. {{ $sheet->surveyor->document_id ?? '________________' }})
                        </div>
                    </td>
                </tr>
            </table>

        </div>
    @empty
        <div style="text-align: center; padding: 60px; font-family: sans-serif;">
            <p style="color: #64748b;">No hay folios disponibles para imprimir.</p>
        </div>
    @endforelse

</body>
</html>