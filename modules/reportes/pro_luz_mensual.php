<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$db = getDBConnection();

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : 0; // 0 = Todos los meses
$persona_id = isset($_GET['persona_id']) ? (int)$_GET['persona_id'] : 0;

if ($month < 0 || $month > 12) {
    $month = 0;
}

// Años disponibles en pro_luz + rango reciente
$stmt_years = $db->query("SELECT DISTINCT anio_correspondiente FROM pro_luz ORDER BY anio_correspondiente DESC");
$db_years = $stmt_years->fetchAll(PDO::FETCH_COLUMN);
$available_years = array_unique(array_merge(
    array_map('intval', $db_years),
    range((int)date('Y'), (int)date('Y') - 5),
    [$year]
));
rsort($available_years);

// Personas para filtro
$stmt_personas = $db->query("SELECT id, nombre, activo FROM personas ORDER BY nombre ASC");
$personas_list = $stmt_personas->fetchAll();

// Construir filtros SQL
$where = ["pl.anio_correspondiente = ?"];
$params = [$year];

if ($month > 0) {
    $where[] = "pl.mes_correspondiente = ?";
    $params[] = $month;
}
if ($persona_id > 0) {
    $where[] = "pl.persona_id = ?";
    $params[] = $persona_id;
}

$where_sql = implode(" AND ", $where);

// Detalle de aportaciones ordenado por mes correspondiente y fecha de aporte
$stmt_det = $db->prepare("
    SELECT
        pl.id,
        pl.fecha,
        pl.monto,
        pl.mes_correspondiente,
        pl.anio_correspondiente,
        pl.procesado,
        p.id AS persona_id,
        p.nombre AS persona_nombre,
        p.activo AS persona_activo
    FROM pro_luz pl
    INNER JOIN personas p ON p.id = pl.persona_id
    WHERE $where_sql
    ORDER BY pl.mes_correspondiente ASC, pl.fecha ASC, p.nombre ASC, pl.id ASC
");
$stmt_det->execute($params);
$aportaciones = $stmt_det->fetchAll();

// Agrupar resumen por mes y fechas distintas de aportación
$months_to_show = $month > 0 ? [$month] : range(1, 12);
$resumen_mensual = [];
foreach ($months_to_show as $m_num) {
    $resumen_mensual[$m_num] = [
        'mes' => $m_num,
        'cantidad' => 0,
        'total' => 0.0,
        'fechas' => [] // fecha Y-m-d => ['count' => int, 'total' => float]
    ];
}

$total_recaudado = 0.0;
$total_aportaciones = count($aportaciones);
$fechas_unicas = [];
$personas_unicas = [];

foreach ($aportaciones as $row) {
    $m_num = (int)$row['mes_correspondiente'];
    $monto = (float)$row['monto'];
    $fecha_key = $row['fecha'];

    $total_recaudado += $monto;
    $fechas_unicas[$fecha_key] = true;
    $personas_unicas[$row['persona_id']] = true;

    if (!isset($resumen_mensual[$m_num])) {
        $resumen_mensual[$m_num] = [
            'mes' => $m_num,
            'cantidad' => 0,
            'total' => 0.0,
            'fechas' => []
        ];
    }

    $resumen_mensual[$m_num]['cantidad']++;
    $resumen_mensual[$m_num]['total'] += $monto;

    if (!isset($resumen_mensual[$m_num]['fechas'][$fecha_key])) {
        $resumen_mensual[$m_num]['fechas'][$fecha_key] = ['count' => 0, 'total' => 0.0];
    }
    $resumen_mensual[$m_num]['fechas'][$fecha_key]['count']++;
    $resumen_mensual[$m_num]['fechas'][$fecha_key]['total'] += $monto;
}

$periodo_label = ($month > 0 ? getMonthName($month) . ' ' : 'Todo el año ') . $year;

include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Reporte Pro-Luz por Mes y Fechas - <?= htmlspecialchars($periodo_label, ENT_QUOTES, 'UTF-8') ?>';
</script>

<!-- Libraries for Export -->
<script src="../../public/vendor/js/xlsx.full.min.js"></script>
<script src="../../public/vendor/js/jspdf.umd.min.js"></script>
<script src="../../public/vendor/js/jspdf.plugin.autotable.min.js"></script>

<div class="row mb-4 align-items-center g-3">
    <div class="col-lg-8">
        <form class="row g-2 align-items-center" method="GET">
            <div class="col-auto">
                <select name="month" class="form-select form-select-sm">
                    <option value="0" <?= $month === 0 ? 'selected' : '' ?>>Todos los meses</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>><?= getMonthName($m) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <select name="year" class="form-select form-select-sm">
                    <?php foreach ($available_years as $y): ?>
                        <option value="<?= $y ?>" <?= (int)$y === $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <select name="persona_id" class="form-select form-select-sm">
                    <option value="0" <?= $persona_id === 0 ? 'selected' : '' ?>>Todas las personas</option>
                    <?php foreach ($personas_list as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= (int)$p['id'] === $persona_id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nombre']) ?><?= !$p['activo'] ? ' (Inactivo)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-secondary">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
            </div>
            <div class="col-auto">
                <a href="aportaciones_anual.php?year=<?= $year ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-table-cells me-1"></i> Matriz Anual
                </a>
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
            <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem;">Total Recaudado</small>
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
            <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem;">Fechas de Aporte</small>
            <h3 class="fw-bold mb-0 text-white"><?= count($fechas_unicas) ?></h3>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card border-0 bg-warning text-white p-3">
            <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem;">Personas Aportantes</small>
            <h3 class="fw-bold mb-0 text-white"><?= count($personas_unicas) ?></h3>
        </div>
    </div>
</div>

<!-- Resumen por Mes y Fechas en que se Aportó -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="fas fa-calendar-alt me-2 text-primary"></i> Resumen por Mes y Fechas en que se Aportó (<?= $year ?>)</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" id="resumenMensualTable">
                <thead class="table-dark">
                    <tr>
                        <th class="ps-3" style="width: 160px;">Mes</th>
                        <th class="text-center" style="width: 130px;">Aportaciones</th>
                        <th>Fechas en que se Aportó</th>
                        <th class="text-end pe-3" style="width: 160px;">Total Recaudado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumen_mensual as $m_num => $info): ?>
                        <?php
                            ksort($info['fechas']);
                            $fechas_texto = [];
                            foreach ($info['fechas'] as $f_ymd => $f_data) {
                                $fechas_texto[] = date('d/m/Y', strtotime($f_ymd)) . ' (' . $f_data['count'] . ' - ' . formatCurrency($f_data['total']) . ')';
                            }
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= getMonthName($m_num) ?> <?= $year ?></td>
                            <td class="text-center">
                                <?php if ($info['cantidad'] > 0): ?>
                                    <span class="badge bg-primary rounded-pill"><?= $info['cantidad'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted">0</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if (!empty($fechas_texto)): ?>
                                    <?= htmlspecialchars(implode(', ', $fechas_texto)) ?>
                                <?php else: ?>
                                    <span class="text-muted fst-italic">Sin aportaciones registradas</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3 fw-bold <?= $info['total'] > 0 ? 'text-success' : 'text-muted' ?>">
                                <?= formatCurrency($info['total']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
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

<!-- Detalle Individual de Aportaciones -->
<div class="card border-0 shadow-sm">
    <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="fas fa-list-ul me-2 text-success"></i> Detalle de Aportaciones por Mes y Fecha de Pago</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" id="detalleProLuzTable">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center" style="width: 60px;">N°</th>
                        <th>Mes Correspondiente</th>
                        <th class="text-center">Fecha de Aportación</th>
                        <th>Persona</th>
                        <th class="text-end">Monto</th>
                        <th class="text-center pe-3">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($aportaciones)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                No hay aportaciones Pro-Luz registradas para los filtros seleccionados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $idx = 1; foreach ($aportaciones as $row): ?>
                            <tr>
                                <td class="text-center text-muted small"><?= $idx++ ?></td>
                                <td class="fw-medium"><?= getMonthName((int)$row['mes_correspondiente']) ?> <?= (int)$row['anio_correspondiente'] ?></td>
                                <td class="text-center fw-bold"><?= date('d/m/Y', strtotime($row['fecha'])) ?></td>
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
                        <td class="text-end bg-primary text-white"><?= formatCurrency($total_recaudado) ?></td>
                        <td class="text-center pe-3"><?= $total_aportaciones ?> aporte(s)</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
function exportToExcel() {
    const wb = XLSX.utils.book_new();
    const resumenTable = document.getElementById('resumenMensualTable');
    const detalleTable = document.getElementById('detalleProLuzTable');

    const wsResumen = XLSX.utils.table_to_sheet(resumenTable);
    const wsDetalle = XLSX.utils.table_to_sheet(detalleTable);

    XLSX.utils.book_append_sheet(wb, wsResumen, "Resumen por Mes");
    XLSX.utils.book_append_sheet(wb, wsDetalle, "Detalle con Fechas");

    XLSX.writeFile(wb, "Reporte_ProLuz_Mes_Fechas_<?= $year ?><?= $month > 0 ? '_' . getMonthName($month) : '' ?>.xlsx");
}

function exportToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');

    doc.setFontSize(15);
    doc.text("Reporte Pro-Luz por Mes y Fechas de Aporte - RAVAD", 14, 15);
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

    doc.save("Reporte_ProLuz_Mes_Fechas_<?= $year ?><?= $month > 0 ? '_' . getMonthName($month) : '' ?>.pdf");
}
</script>

<?php include '../../includes/footer.php'; ?>
