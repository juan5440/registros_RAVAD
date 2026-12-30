<?php
/**
 * Generador de reportes estándar RAVAD (Excel / PDF)
 * Encabezado fijo con los dos logos y título donde solo cambia el mes.
 * Firmas inferiores: solo cargos + línea para nombre y firma.
 */

require_once __DIR__ . '/functions.php';

/**
 * Obtiene los datos del reporte según el tipo solicitado.
 * Todas las filas tienen 6 columnas: fecha, factura, detalle, ingreso, egreso, saldo.
 */
function obtenerDatosReporteEstandar($db, $tipo, $month, $year) {
    $month = max(0, min(12, (int)$month));
    $year = (int)$year;
    $mes = $month > 0 ? mb_strtoupper(getMonthName($month), 'UTF-8') : 'TODO EL AÑO';
    $sufijo = $month > 0 ? $mes : 'ANUAL';

    $filas = [];
    $total_ingresos = 0.0;
    $total_egresos = 0.0;
    $saldo = 0.0;
    $archivo = 'Reporte_Estandar_' . $sufijo . '_' . $year;

    if ($tipo === 'pro_luz_mensual') {
        $sql = "
            SELECT pl.fecha, p.nombre AS persona, pl.monto, pl.procesado
            FROM pro_luz pl
            INNER JOIN personas p ON p.id = pl.persona_id
            WHERE pl.anio_correspondiente = ? " . ($month > 0 ? "AND pl.mes_correspondiente = ?" : "") . "
            ORDER BY pl.fecha ASC, p.nombre ASC, pl.id ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($month > 0 ? [$year, $month] : [$year]);
        $archivo = 'Reporte_ProLuz_' . $sufijo . '_' . $year;
        foreach ($stmt->fetchAll() as $r) {
            $saldo += (float)$r['monto'];
            $total_ingresos += (float)$r['monto'];
            $filas[] = [
                date('d/m/Y', strtotime($r['fecha'])),
                '-',
                'Aportación Pro-Luz: ' . $r['persona'],
                (float)$r['monto'],
                null,
                $saldo
            ];
        }
    } elseif ($tipo === 'aportaciones_por_mes') {
        $sql = "
            SELECT pl.created_at, p.nombre AS persona, pl.monto
            FROM pro_luz pl
            INNER JOIN personas p ON p.id = pl.persona_id
            WHERE pl.created_at IS NOT NULL AND YEAR(pl.created_at) = ? "
            . ($month > 0 ? "AND MONTH(pl.created_at) = ?" : "") . "
            ORDER BY pl.created_at ASC, pl.id ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($month > 0 ? [$year, $month] : [$year]);
        $archivo = 'Reporte_Aportaciones_Creacion_' . $sufijo . '_' . $year;
        foreach ($stmt->fetchAll() as $r) {
            $saldo += (float)$r['monto'];
            $total_ingresos += (float)$r['monto'];
            $filas[] = [
                date('d/m/Y H:i', strtotime($r['created_at'])),
                '-',
                'Aportación Pro-Luz: ' . $r['persona'],
                (float)$r['monto'],
                null,
                $saldo
            ];
        }
    } else {
        // Movimientos generales (por defecto): coincide con Reporte_Movimientos_<Mes>_<Año>
        $cond_vig = soportaAnulacion($db) ? " AND anulado = 0" : "";
        $sql = "
            SELECT fecha, factura, detalle, debe, haber, saldo
            FROM movimientos
            WHERE YEAR(fecha) = ? " . ($month > 0 ? "AND MONTH(fecha) = ?" : "") . " $cond_vig
            ORDER BY fecha ASC, id ASC
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($month > 0 ? [$year, $month] : [$year]);
        $tipo = 'movimientos';
        $archivo = 'Reporte_Movimientos_' . $sufijo . '_' . $year;
        foreach ($stmt->fetchAll() as $r) {
            $total_ingresos += (float)$r['debe'];
            $total_egresos += (float)$r['haber'];
            $saldo = (float)$r['saldo'];
            $filas[] = [
                date('d/m/Y', strtotime($r['fecha'])),
                $r['factura'] ?: '-',
                $r['detalle'],
                (float)$r['debe'] > 0 ? (float)$r['debe'] : null,
                (float)$r['haber'] > 0 ? (float)$r['haber'] : null,
                $saldo
            ];
        }
    }

    return [
        'tipo' => $tipo,
        'mes' => $mes,
        'anio' => $year,
        'archivo' => $archivo,
        'filas' => $filas,
        'totales' => [
            'ingresos' => $total_ingresos,
            'egresos' => $total_egresos,
            'saldo' => $total_ingresos - $total_egresos
        ]
    ];
}

function xe($text) {
    return htmlspecialchars((string)$text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function celdaTexto($ref, $texto, $style) {
    return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . xe($texto) . '</t></is></c>';
}

function celdaNumero($ref, $valor, $style) {
    if ($valor === null) {
        return celdaTexto($ref, '-', $style);
    }
    return '<c r="' . $ref . '" s="' . $style . '"><v>' . number_format((float)$valor, 2, '.', '') . '</v></c>';
}

/**
 * Construye el XML de la hoja manteniendo los estilos, logos y configuración
 * de impresión de la plantilla estándar.
 */
function construirSheetEstandar($datos) {
    $mes = $datos['mes'];
    $anio = $datos['anio'];
    $filas = $datos['filas'];
    $totales = $datos['totales'];

    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
    $xml .= '<dimension ref="B2:G' . (8 + count($filas) + 4) . '"/>';
    $xml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><selection activeCell="D3" sqref="D3"/></sheetView></sheetViews>';
    $xml .= '<sheetFormatPr baseColWidth="10" defaultRowHeight="15.6"/>';
    $xml .= '<cols>'
        . '<col min="1" max="1" width="2.1" customWidth="1"/>'
        . '<col min="2" max="2" width="13" customWidth="1"/>'
        . '<col min="3" max="3" width="11" customWidth="1"/>'
        . '<col min="4" max="4" width="38" customWidth="1"/>'
        . '<col min="5" max="5" width="12" customWidth="1"/>'
        . '<col min="6" max="6" width="12" customWidth="1"/>'
        . '<col min="7" max="7" width="14" customWidth="1"/>'
        . '</cols>';

    $xml .= '<sheetData>';

    // Fila 2: título estándar, solo cambia el mes (en negrita) y el año.
    $titulo = '<c r="D2" s="6" t="inlineStr"><is>'
        . '<r><t>LIBRO DE REGISTRO DE ENTRADAS Y SALIDAS</t></r>'
        . '<r><rPr><b/><sz val="12"/><color theme="1"/><rFont val="Calibri"/><family val="2"/><scheme val="minor"/></rPr><t xml:space="preserve"> ' . xe($mes) . '</t></r>'
        . '<r><t xml:space="preserve"> RAVAD</t></r>'
        . '</is></c>';
    $xml .= '<row r="2" ht="31.2" customHeight="1">' . $titulo . '<c r="E2" s="10"><v>' . (int)$anio . '</v></c></row>';

    // Fila 3: reservada para los logos (no lleva texto variable)
    $xml .= '<row r="3" ht="46.8" customHeight="1"/>';

    // Fila 4: encabezados de tabla
    $headers = ['Fecha', 'Factura', 'Detalle / Concepto', 'Ingreso', 'Egreso', 'Saldo'];
    $cols = ['B', 'C', 'D', 'E', 'F', 'G'];
    $row4 = '';
    foreach ($headers as $i => $h) {
        $row4 .= celdaTexto($cols[$i] . '4', $h, 1);
    }
    $xml .= '<row r="4">' . $row4 . '</row>';

    // Filas de datos
    $r = 5;
    foreach ($filas as $f) {
        $c = '';
        $c .= celdaTexto('B' . $r, $f[0], 5);
        $c .= celdaTexto('C' . $r, $f[1], 3);
        $c .= celdaTexto('D' . $r, $f[2], 3);
        $c .= celdaNumero('E' . $r, $f[3], 4);
        $c .= celdaNumero('F' . $r, $f[4], 4);
        $c .= celdaNumero('G' . $r, $f[5], 4);
        $xml .= '<row r="' . $r . '" ht="30" customHeight="1">' . $c . '</row>';
        $r++;
    }

    // Fila de totales
    $totales_row = $r;
    $c = celdaTexto('B' . $totales_row, 'Totales del Período', 8);
    $c .= celdaNumero('E' . $totales_row, $totales['ingresos'], 7);
    $c .= celdaNumero('F' . $totales_row, $totales['egresos'], 7);
    $c .= celdaNumero('G' . $totales_row, $totales['saldo'], 7);
    $xml .= '<row r="' . $totales_row . '">' . $c . '</row>';

    // Bloque de firmas: solo cargos + línea de nombre y firma
    $cargos = ['SECRETARIO', 'PASTOR', 'DIÁCONO', 'TESORERO'];
    $merge = '<mergeCell ref="B' . $totales_row . ':D' . $totales_row . '"/>';
    $firma_row = $totales_row + 2;
    foreach ($cargos as $i => $cargo) {
        $fr = $firma_row + $i;
        $c = celdaTexto('B' . $fr, $cargo, 9);
        $c .= celdaTexto('D' . $fr, 'Nombre: ___________________________', 9);
        $c .= celdaTexto('F' . $fr, 'Firma: ________________________', 9);
        $xml .= '<row r="' . $fr . '" ht="24" customHeight="1">' . $c . '</row>';
        $merge .= '<mergeCell ref="B' . $fr . ':C' . $fr . '"/>';
        $merge .= '<mergeCell ref="D' . $fr . ':E' . $fr . '"/>';
        $merge .= '<mergeCell ref="F' . $fr . ':G' . $fr . '"/>';
    }

    $xml .= '</sheetData>';
    $xml .= '<mergeCells count="' . (1 + 3 * count($cargos)) . '">' . $merge . '</mergeCells>';
    $xml .= '<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>';
    $xml .= '<pageSetup orientation="portrait" horizontalDpi="300" verticalDpi="300" r:id="rId1"/>';
    $xml .= '<drawing r:id="rId2"/>';
    $xml .= '</worksheet>';

    return $xml;
}

/**
 * Imprime una tabla oculta con el formato estándar de 6 columnas para el PDF.
 * Así Excel y PDF muestran exactamente los mismos datos.
 */
function imprimirTablaEstandarOculta($datos) {
    $headers = ['Fecha', 'Factura', 'Detalle / Concepto', 'Ingreso', 'Egreso', 'Saldo'];
    echo '<table id="tablaEstandar" style="display:none;" aria-hidden="true"><thead><tr>';
    foreach ($headers as $h) {
        echo '<th>' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($datos['filas'] as $f) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($f[0], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($f[1], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($f[2], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . ($f[3] !== null ? '$' . number_format($f[3], 2) : '-') . '</td>';
        echo '<td>' . ($f[4] !== null ? '$' . number_format($f[4], 2) : '-') . '</td>';
        echo '<td>$' . number_format($f[5], 2) . '</td>';
        echo '</tr>';
    }
    echo '</tbody><tfoot><tr><td colspan="3">Totales del Período</td>';
    echo '<td>$' . number_format($datos['totales']['ingresos'], 2) . '</td>';
    echo '<td>$' . number_format($datos['totales']['egresos'], 2) . '</td>';
    echo '<td>$' . number_format($datos['totales']['saldo'], 2) . '</td>';
    echo '</tr></tfoot></table>';
}

/**
 * Genera y envía al navegador el archivo Excel estándar (con logos y firmas).
 */
function generarExcelEstandar($db, $tipo, $month, $year) {
    $datos = obtenerDatosReporteEstandar($db, $tipo, $month, $year);
    $sheet = construirSheetEstandar($datos);

    $template = __DIR__ . '/../public/templates/Reporte_Estandar_RAVAD.xlsx';
    if (!file_exists($template)) {
        throw new Exception('No se encontró la plantilla estándar de Excel.');
    }

    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ravad_' . bin2hex(random_bytes(8)) . '.xlsx';
    copy($template, $tmp);

    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        throw new Exception('No se pudo abrir la plantilla de Excel.');
    }
    $zip->deleteName('xl/worksheets/sheet1.xml');
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();

    $filename = $datos['archivo'] . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($tmp);
    @unlink($tmp);
    exit;
}
