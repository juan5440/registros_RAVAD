<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Mostrar aviso si el último registro guardado fue un egreso sin foto
if (isset($_GET['haber_egreso']) && $_GET['haber_egreso'] == 1 && !isset($_SESSION['haber_egreso_aviso'])) {
    $_SESSION['haber_egreso_aviso'] = true;
    $mostrar_aviso = true;
} else {
    $mostrar_aviso = false;
}

$db = getDBConnection();

// Filters
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$tiene_anulacion = soportaAnulacion($db);
$show_anulados = $tiene_anulacion && isset($_GET['anulados']) && (int)$_GET['anulados'] === 1;
$filtro_vigentes = ($tiene_anulacion && !$show_anulados) ? " AND anulado = 0" : "";

// Fetch records for the selected month/year
$stmt = $db->prepare("SELECT * FROM movimientos WHERE MONTH(fecha) = ? AND YEAR(fecha) = ? $filtro_vigentes ORDER BY fecha ASC, id ASC");
$stmt->execute([$month, $year]);
$movimientos = $stmt->fetchAll();

// Calculate totals for the selected period (solo movimientos vigentes)
$cond_totales = $tiene_anulacion ? " AND anulado = 0" : "";
$stmt_totals = $db->prepare("SELECT SUM(debe) as total_debe, SUM(haber) as total_haber FROM movimientos WHERE MONTH(fecha) = ? AND YEAR(fecha) = ? $cond_totales");
$stmt_totals->execute([$month, $year]);
$totals = $stmt_totals->fetch();

// Contar anulados del período para el botón de visibilidad
$anulados_count = 0;
if ($tiene_anulacion) {
    $stmt_an = $db->prepare("SELECT COUNT(*) FROM movimientos WHERE MONTH(fecha) = ? AND YEAR(fecha) = ? AND anulado = 1");
    $stmt_an->execute([$month, $year]);
    $anulados_count = (int)$stmt_an->fetchColumn();
}

// Mostrar aviso si el último registro guardado fue un egreso sin foto
if (isset($mostrar_aviso) && $mostrar_aviso) {
    echo '<div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Al registrar un egreso, el sistema sugiere adjuntar una foto de factura para el respaldo del registro.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>';
}

include 'includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Registro General - <?= getMonthName($month) ?> <?= $year ?>';
</script>

<div class="row mb-4">
    <div class="col-md-8">
        <form class="row g-3" method="GET">
            <div class="col-auto">
                <select name="month" class="form-select">
                    <?php for($m=1; $m<=12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $month ? 'selected' : '' ?>><?= getMonthName($m) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <select name="year" class="form-select">
                    <?php for($y=date('Y'); $y>=date('Y')-5; $y--): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-secondary">Filtrar</button>
            </div>
            <?php if ($tiene_anulacion && $anulados_count > 0): ?>
            <div class="col-auto">
                <a href="?month=<?= $month ?>&year=<?= $year ?>&anulados=<?= $show_anulados ? 0 : 1 ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-undo-alt me-1"></i> <?= $show_anulados ? 'Ocultar' : 'Ver' ?> anulados (<?= $anulados_count ?>)
                </a>
            </div>
            <?php endif; ?>
        </form>
    </div>
    <div class="col-md-4 text-end">
        <div class="btn-group">
            <div class="card bg-primary text-white p-2 px-3 me-2">
                <small>Total Ingresos</small>
                <strong><?= formatCurrency($totals['total_debe'] ?? 0) ?></strong>
            </div>
            <div class="card bg-danger text-white p-2 px-3">
                <small>Total Egresos</small>
                <strong><?= formatCurrency($totals['total_haber'] ?? 0) ?></strong>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 datatable" style="width:100%">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Fecha</th>
                        <th>Factura</th>
                        <th>Detalle / Descripción</th>
                        <th class="text-end">Ingreso (Debe)</th>
                        <th class="text-end">Egreso (Haber)</th>
                        <th class="text-end">Saldo</th>
                        <th class="text-center pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($movimientos)): ?>
                        <?php foreach ($movimientos as $row): ?>
                            <?php $es_anulado = $tiene_anulacion && !empty($row['anulado']); ?>
                            <tr class="<?= $es_anulado ? 'table-secondary text-muted' : '' ?>">
                                <td class="ps-4"><?= date('d/m/Y', strtotime($row['fecha'])) ?></td>
                                <td><span class="badge bg-secondary-subtle text-secondary px-2"><?= htmlspecialchars($row['factura'] ?: '-') ?></span></td>
                                <td>
                                    <span class="<?= $es_anulado ? 'text-decoration-line-through' : '' ?>"><?= htmlspecialchars($row['detalle']) ?></span>
                                    <?php if ($es_anulado): ?>
                                        <span class="badge bg-danger ms-1">ANULADO</span>
                                        <?php if (!empty($row['motivo_anulacion'])): ?>
                                            <br><small class="text-danger">Motivo: <?= htmlspecialchars($row['motivo_anulacion']) ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <br><small class="text-muted">Origen: <?= ucfirst($row['origen']) ?> | Método: <?= $row['metodo_pago'] ?? 'Efectivo' ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-success fw-medium"><?= formatCurrency($row['debe']) ?></td>
                                <td class="text-end text-danger fw-medium"><?= formatCurrency($row['haber']) ?></td>
                                <td class="text-end fw-bold"><?= formatCurrency($row['saldo']) ?></td>
                                <td class="text-center pe-4">
                                    <div class="btn-group">
                                        <?php if (!empty($row['factura'])): ?>
                                            <?php if ($row['foto_factura']): ?>
                                                <button class="btn btn-sm btn-info me-1" data-bs-toggle="modal" data-bs-target="#viewFactura<?= $row['id'] ?>" title="Ver Foto Factura">
                                                    <i class="fas fa-image"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-warning me-1" data-bs-toggle="modal" data-bs-target="#uploadFactura<?= $row['id'] ?>" title="Subir Foto Factura">
                                                    <i class="fas fa-camera"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if (!$es_anulado): ?>
                                            <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editRecordModal<?= $row['id'] ?>" title="Editar Registro">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($tiene_anulacion): ?>
                                            <button class="btn btn-sm btn-outline-danger" title="Anular Registro"
                                                    onclick="anularMovimiento(<?= $row['id'] ?>, <?= $month ?>, <?= $year ?>)">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                            <?php else: ?>
                                            <button class="btn btn-sm btn-outline-danger" title="Anular Registro (requiere migración)"
                                                    onclick="swalConfirm('Aplicar migración', 'Aplique database_migration_anulacion.sql para habilitar la anulación segura.', 'warning')">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-outline-success" title="Reactivar Registro"
                                                    onclick="swalConfirm('¿Reactivar registro?', 'El movimiento volverá a contar en los totales y saldos.', 'question', () => { window.location.href = 'modules/general/reactivar.php?id=<?= $row['id'] ?>&month=<?= $month ?>&year=<?= $year ?>'; })">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- All Modals (Outside table to avoid DataTables conflicts) -->
<?php foreach ($movimientos as $row): ?>
    <!-- Modal para Subir Factura -->
    <?php if (!empty($row['factura']) && !$row['foto_factura']): ?>
    <div class="modal fade" id="uploadFactura<?= $row['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="modules/general/upload_factura.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Subir Foto de Factura: <?= htmlspecialchars($row['factura']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Seleccionar Imagen (JPG, PNG, WebP)</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" required>
                        </div>
                        <p class="text-muted small">Carga una foto clara de la factura física para respaldo digital.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-warning w-100">Subir Imagen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal para Ver Factura -->
    <?php if ($row['foto_factura']): ?>
    <div class="modal fade" id="viewFactura<?= $row['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Factura: <?= htmlspecialchars($row['factura']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img src="public/uploads/facturas/<?= $row['foto_factura'] ?>" class="img-fluid rounded-bottom" alt="Factura">
                </div>
                <div class="modal-footer">
                    <a href="public/uploads/facturas/<?= $row['foto_factura'] ?>" target="_blank" class="btn btn-info"><i class="fas fa-external-link-alt me-2"></i>Ver pantalla completa</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal para Editar Registro -->
    <div class="modal fade" id="editRecordModal<?= $row['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content text-start">
                <form action="modules/general/update.php" method="POST">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <input type="hidden" name="month_redirect" value="<?= $month ?>">
                    <input type="hidden" name="year_redirect" value="<?= $year ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Registro</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha</label>
                                <input type="date" name="fecha" class="form-control" value="<?= $row['fecha'] ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Factura #</label>
                                <input type="text" name="factura" class="form-control" value="<?= htmlspecialchars($row['factura']) ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Detalle / Concepto</label>
                            <input type="text" name="detalle" class="form-control" list="conceptosFrecuentes" value="<?= htmlspecialchars($row['detalle']) ?>" required>
                        <datalist id="conceptosFrecuentes">
                            <option value="Diezmo domingo">
                            <option value="Ofrenda general">
                            <option value="Donación">
                            <option value="Pro-Luz">
                            <option value="Servicios">
                            <option value="Construcción/Mantenimiento">
                            <option value="Ayuda">
                            <option value="Centralización">
                        </datalist>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ingreso (Debe)</label>
                                <input type="number" step="0.01" name="debe" class="form-control" value="<?= $row['debe'] ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Egreso (Haber)</label>
                                <input type="number" step="0.01" name="haber" class="form-control" value="<?= $row['haber'] ?>">
                            </div>
                        </div>
                        <div class="alert alert-info py-2" style="font-size: 0.85rem;">
                            <i class="fas fa-info-circle me-1"></i> El saldo se recalcula automáticamente.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal para Nuevo Registro -->
<div class="modal fade" id="addRecordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="modules/general/save.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Registro General</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fecha</label>
                            <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Factura #</label>
                            <input type="text" name="factura" class="form-control" placeholder="Ej: F-123">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Detalle / Concepto</label>
                        <input type="text" name="detalle" class="form-control" list="conceptosFrecuentes" placeholder="Escribir concepto..." required>
                        <datalist id="conceptosFrecuentes">
                            <option value="Diezmo domingo">
                            <option value="Ofrenda general">
                            <option value="Donación">
                            <option value="Pro-Luz">
                            <option value="Servicios">
                            <option value="Construcción/Mantenimiento">
                            <option value="Ayuda">
                            <option value="Centralización">
                        </datalist>
                        <small class="concepto-sugerencia text-muted">Seleccione una opción o escriba libremente.</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ingreso (Debe)</label>
                            <input type="number" step="0.01" name="debe" class="form-control" value="0.00">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Egreso (Haber)</label>
                            <input type="number" step="0.01" name="haber" class="form-control" value="0.00">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Registro</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="public/js/corrector_texto.js"></script>
<script>
function anularMovimiento(id, month, year) {
    Swal.fire({
        title: '¿Anular registro?',
        html: 'El movimiento <b>no se borrará</b>: quedará marcado como ANULADO en el historial y dejará de afectar los saldos.',
        input: 'text',
        inputLabel: 'Motivo de la anulación (opcional)',
        inputPlaceholder: 'Ej: Registro duplicado, error de monto...',
        showCancelButton: true,
        confirmButtonText: 'Sí, anular',
        cancelButtonText: 'Cancelar',
        icon: 'warning'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'modules/general/delete.php?id=' + id +
                '&month=' + month + '&year=' + year +
                '&motivo=' + encodeURIComponent(result.value || 'Anulado por el secretario');
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
