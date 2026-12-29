<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$db = getDBConnection();

// Años disponibles en pro_luz según created_at
$stmt_years = $db->query("SELECT DISTINCT YEAR(created_at) AS anio FROM pro_luz WHERE created_at IS NOT NULL ORDER BY anio DESC");
$available_years = array_map('intval', $stmt_years->fetchAll(PDO::FETCH_COLUMN));

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if (!in_array($year, $available_years, true)) {
    $year = $available_years ? $available_years[0] : (int)date('Y');
}
$month = isset($_GET['month']) ? (int)$_GET['month'] : 0; // 0 = Todos los meses

// Registros de aportaciones con su created_at (fecha de creación en BD)
$stmt = $db->prepare("
    SELECT
        pl.id,
        pl.monto,
        pl.procesado,
        pl.created_at,
        p.id AS persona_id,
        p.nombre AS persona_nombre,
        p.activo AS persona_activo
    FROM pro_luz pl
    INNER JOIN personas p ON p.id = pl.persona_id
    WHERE pl.created_at IS NOT NULL
    ORDER BY pl.created_at ASC, pl.id ASC
");
$stmt->execute();
$registros = $stmt->fetchAll();

// Filtrar por año/mes de created_at (no por mes_correspondiente)
$registros_filtrados = [];
foreach ($registros as $r) {
    $ts = strtotime($r['created_at']);
    if ($ts === false) continue;
    $r['_anio'] = (int)date('Y', $ts);
    $r['_mes'] = (int)date('n', $ts);
    if ($year > 0 && $r['_anio'] !== $year) continue;
    if ($month > 0 && $r['_mes'] !== $month) continue;
    $registros_filtrados[] = $r;
}

// Agrupar por mes/año de created_at
$resumen = [];
foreach ($registros_filtrados as $r) {
    $key = $r['_anio'] . '-' . $r['_mes'];
    if (!isset($resumen[$key])) {
        $resumen[$key] = [
            'anio' => $r['_anio'],
            'mes' => $r['_mes'],
            'cantidad' => 0,
            'total' => 0.0,
            'fechas' => [] // fecha Ymd => ['count' => int, 'total' => float, 'created_at' => string]
        ];
    }
    $resumen[$key]['cantidad']++;
    $resumen[$key]['total'] += (float)$r['monto'];

    $fecha_key = date('Ymd', strtotime($r['created_at']));
    if (!isset($resumen[$key]['fechas'][$fecha_key])) {
        $resumen[$key]['fechas'][$fecha_key] = ['count' => 0, 'total' => 0.0, 'created_at' => $r['created_at']];
    }
    $resumen[$key]['fechas'][$fecha_key]['count']++;
    $resumen[$key]['fechas'][$fecha_key]['total'] += (float)$r['monto'];
}
ksort($resumen);

// KPIs
$total_recaudado = 0.0;
foreach ($registros_filtrados as $r) {
    $total_recaudado += (float)$r['monto'];
}
$total_aportaciones = count($registros_filtrados);
$fechas_unicas = [];
foreach ($registros_filtrados as $r) {
    $fechas_unicas[date('Ymd', strtotime($r['created_at']))] = true;
}
$periodo_label = ($month > 0 ? getMonthName($month) . ' ' : 'Todo el año ') . $year;

include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Reporte de Aportaciones por Mes de Creación (created_at) - <?= htmlspecialchars($periodo_label, ENT_QUOTES, 'UTF-8') ?>';
</script>

<!-- Libraries for Export -->
<script src="../../public/vendor/js/xlsx.full.min.js"></script>
<script src="../../public/vendor/js/jspdf.umd.min.js"></script>
<script src="../../public/vendor/js/jspdf.plugin.autotable.min.js"></script>

<div class="row mb-4 align-items-center g-3">
    <div class="col-lg-8">
        <form class="row g-2 align-items-center" method="GET">
            <div class="col-auto">
                <select name="year" class="form-select form-select-sm">
                    <?php if (!empty($available_years)): ?>
                        <?php foreach ($available_years as $y): ?>
                            <option value="<?= $y ?>" <?= (int)$y === $year ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-auto">
                <select name="month" class="form-select form-select-sm">
                    <option value="0" <?= $month === 0 ? 'selected' : '' ?>>Todos los meses</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>><?= getMonthName($m) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-secondary">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
            </div>
        </form>
    </div>
    <div class="col-lg-4 text-lg-end">
        <button onclick="exportToExcel()" class="btn btn-sm btn-success me-2">
            <i class="fas fa-file-excel me-1"></i> Excel
        </button>
        <button onclick="exportToPDF()" class="btn btn-sm btn-danger">
            <i class="fas fa-file-pdf me-1"></i> PDF
        </button>
    </div>
</div>

<!-- KPI Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 bg-success text-white p-3">
            <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem;">Total Recaudado (created_at)</small>
            <h3 class="fw-bold mb-0 text-white"><?= formatCurrency($total_recaudado) ?></h3>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 bg-primary text-white p-3">
            <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem;">Aportaciones Registradas</small>
            <h3 class="fw-bold mb-0 text-white"><?= $total_aportaciones ?></h3>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 bg-info text-white p-3">
            <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem;">Meses de Creación</small>
            <h3 class="fw-bold mb-0 text-white"><?= count($resumen) ?></h3>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 bg-warning text-white p-3">
            <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem;">Fechas de Creación</small>
            <h3 class="fw-bold mb-0 text-white"><?= count($fechas_unicas) ?></h3>
        </div>
    </div>
</div>

<!-- Resumen por Mes de Creación (created_at) -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="fas fa-calendar-alt me-2 text-primary"></i> Resumen por Mes de Creación (<?= $year ?>)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" id="resumenMensualTable">
                <thead class="table-dark">
                    <tr>
                        <th class="ps-3" style="width: 170px;">Mes de Creación</th>
                        <th class="text-center" style="width: 130px;">Aportaciones</th>
                        <th>Fechas de Creación</th>
                        <th class="text-end pe-3" style="width: 170px;">Total Recaudado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumen as $info): ?>
                        <?php
                            ksort($info['fechas']);
                            $fechas_texto = [];
                            foreach ($info['fechas'] as $f_ymd => $f_data) {
                                $fechas_texto[] = date('d/m/Y', strtotime($f_ymd)) . ' (' . $f_data['count'] . ' - ' . formatCurrency($f_data['total']) . ')';
                            }
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= getMonthName($info['mes']) ?> <?= $info['anio'] ?></td>
                            <td class="text-center">
                                <span class="badge bg-primary rounded-pill"><?= $info['cantidad'] ?></span>
                            </td>
                            <td class="small">
                                <?php if (!empty($fechas_texto)): ?>
                                    <?= htmlspecialchars(implode(', ', $fechas_texto)) ?>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Sin registros</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3 fw-bold <?= $info['total'] > 0 ? 'text-success' : 'text-muted' ?>">
                                <?= formatCurrency($info['total']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($resumen)): ?>
                        <tr><td colspan="4" class="text-center py-5 text-muted">No hay aportaciones registradas para los filtros seleccionados (según created_at).</td></tr>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-bold border-top border-2">
                    <tr>
                        <td class="ps-3">TOTAL PERÍODO</td>
                        <td class="text-center"><?= $total_aportaciones ?></td>
                        <td class="small text-muted"><?= count($fechas_unicas) ?> fecha(s) distinta(s)</td>
                        <td class="text-end pe-3 bg-primary text-white"><?= formatCurrency($total_recaudado) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Detalle Individual de Aportaciones según created_at -->
<div class="card border-0 shadow-sm">
    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="fas fa-list-ul me-2 text-success"></i> Detalle de Aportaciones por Fecha de Creación</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" id="detalleProLuzTable">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 60px;">N°</th>
                        <th>Fecha de Creación</th>
                        <th>Persona</th>
                        <th class="text-end" style="width: 130px;">Monto</th>
                        <th class="text-center pe-3" style="width: 120px;">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros_filtrados)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                No hay aportaciones registradas para los filtros seleccionados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $idx = 1; foreach ($registros_filtrados as $row): ?>
                            <tr>
                                <td class="text-center text-muted small"><?= $idx++ ?></td>
                                <td class="fw-bold"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <?= htmlspecialchars($row['persona_nombre']) ?>
                                    <?php if (!$row['persona_activo']): ?>
                                        <span class="badge bg-secondary-subtle text-secondary ms-1">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-success fw-bold"><?= formatCurrency($row['monto']) ?></td>
                                <td class="text-center pe-3">
                                    <span class="badge <?= $row['procesado'] ? 'bg-success' : 'bg-primary' ?> rounded-pill">
                                        <?= $row['procesado'] ? 'Sincronizado' : 'Pend. Sinc' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot class="table-light fw-bold border-top border-2">
                    <tr>
                        <td colspan="4" class="ps-3 text-uppercase">Total Recaudado</td>
                        <td class="text-end pe-3 bg-primary text-white"><?= formatCurrency($total_recaudado) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
function exportToExcel() {
    const wb = XLSX.utils.book_new();
    const wsResumen = XLSX.utils.table_to_sheet(document.getElementById('resumenMensualTable'));
    const wsDetalle = XLSX.utils.table_to_sheet(document.getElementById('detalleProLuzTable'));

    XLSX.utils.book_append_sheet(wb, wsResumen, "Resumen por Mes de Creación");
    XLSX.utils.book_append_sheet(wb, wsDetalle, "Detalle por Fecha de Creación");

    XLSX.writeFile(wb, "Reporte_Aportaciones_Por_Mes_Creacion_<?= $year ?><?= $month > 0 ? '_' . getMonthName($month) : '' ?>.xlsx");
}

function exportToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');

    doc.setFontSize(15);
    doc.text("Reporte de Aportaciones por Mes de Creación (created_at) - RAVAD", 14, 15);
    doc.setFontSize(10);
    doc.text("Período: <?= htmlspecialchars($periodo_label, ENT_QUOTES, 'UTF-8') ?> | Total Recaudado: <?= formatCurrency($total_recaudado) ?> (<?= $total_aportaciones ?> aportes)", 14, 22);

    doc.autoTable({
        html: '#resumenMensualTable',
        startY: 28,
        theme: 'grid',
        styles: { fontSize: 8, cellPadding: 2 },
        headStyles: { fillColor: [33, 37, 41] },
        footStyles: { fillColor: [248, 249, 250], textColor: [33, 37, 41], fontStyle: 'bold' }
    });

    const nextY = (doc.lastAutoTable ? doc.lastAutoTable.finalY : 30) + 10;
    doc.setFontSize(11);
    doc.text("Detalle de Aportaciones", 14, nextY);

    doc.autoTable({
        html: '#detalleProLuzTable',
        startY: nextY + 4,
        theme: 'grid',
        styles: { fontSize: 8, cellPadding: 2 },
        headStyles: { fillColor: [33, 37, 41] },
        footStyles: { fillColor: [248, 249, 250], textColor: [33, 37, 41], fontStyle: 'bold' }
    });

    doc.save("Reporte_Aportaciones_Por_Mes_Creacion_<?= $year ?><?= $month > 0 ? '_' . getMonthName($month) : '' ?>.pdf");
}
</script>

<?php include '../../includes/footer.php'; ?>
