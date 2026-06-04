<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$db = getDBConnection();
$reunion_id = (int)$_GET['id'];

// Fetch meeting details
$stmt_r = $db->prepare("SELECT * FROM reuniones WHERE id = ?");
$stmt_r->execute([$reunion_id]);
$reunion = $stmt_r->fetch();

if (!$reunion) {
    header("Location: index.php");
    exit;
}

// Fetch all active leaders and their current attendance status for this meeting
$stmt = $db->prepare("
    SELECT l.id, l.nombre, ar.estado, ar.observaciones
    FROM lideres l
    LEFT JOIN asistencia_reuniones ar ON l.id = ar.lider_id AND ar.reunion_id = ?
    WHERE l.activo = 1
    ORDER BY l.nombre ASC
");
$stmt->execute([$reunion_id]);
$lideres_asistencia = $stmt->fetchAll();

include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Pasar Asistencia - <?= htmlspecialchars($reunion['titulo']) ?>';
</script>

<div class="row mb-4">
    <div class="col-md-6">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Volver a Reuniones
        </a>
    </div>
    <div class="col-md-6 text-end">
        <div class="d-flex justify-content-end align-items-center gap-2">
            <div class="badge bg-light text-secondary border px-3 py-2 rounded-pill">
                <i class="far fa-calendar-alt me-1"></i> Fecha: <?= date('d/m/Y', strtotime($reunion['fecha'])) ?>
            </div>
            <button onclick="exportToExcel()" class="btn btn-sm btn-success">
                <i class="fas fa-file-excel"></i>
            </button>
            <button onclick="exportToPDF()" class="btn btn-sm btn-danger">
                <i class="fas fa-file-pdf"></i>
            </button>
        </div>
    </div>
</div>

<!-- Libraries for Export -->
<script src="../../public/vendor/js/xlsx.full.min.js"></script>
<script src="../../public/vendor/js/jspdf.umd.min.js"></script>
<script src="../../public/vendor/js/jspdf.plugin.autotable.min.js"></script>

<div class="card border-0 shadow-sm overflow-hidden">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="fas fa-list-check me-2 text-primary"></i> Lista de Líderes</h5>
        <span class="text-muted small">Haz clic en los botones para marcar el estado.</span>
    </div>
    <div class="card-body p-0">
        <form id="asistenciaForm" action="save_asistencia.php" method="POST">
            <input type="hidden" name="reunion_id" value="<?= $reunion_id ?>">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="mensionTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Líder</th>
                            <th class="text-center" style="width: 350px;">Estado de Asistencia</th>
                            <th class="pe-4">Observaciones (Opcional)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lideres_asistencia)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-5">
                                    <div class="text-muted mb-2"><i class="fas fa-users-slash fa-2x"></i></div>
                                    <h6 class="text-muted">No hay líderes activos registrados.</h6>
                                    <a href="lideres.php" class="btn btn-sm btn-outline-primary mt-2">Registrar Líderes</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($lideres_asistencia as $l): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold"><?= htmlspecialchars($l['nombre']) ?></div>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group w-100 px-3" role="group">
                                        <input type="radio" class="btn-check" name="status[<?= $l['id'] ?>]" id="asistio_<?= $l['id'] ?>" value="1" <?= $l['estado'] == 1 ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-success btn-sm py-2" for="asistio_<?= $l['id'] ?>">
                                            <i class="fas fa-check-circle me-1"></i> Asistió
                                        </label>

                                        <input type="radio" class="btn-check" name="status[<?= $l['id'] ?>]" id="falta_<?= $l['id'] ?>" value="0" <?= ($l['estado'] === '0' || is_null($l['estado'])) ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-danger btn-sm py-2" for="falta_<?= $l['id'] ?>">
                                            <i class="fas fa-times-circle me-1"></i> Falta
                                        </label>

                                        <input type="radio" class="btn-check" name="status[<?= $l['id'] ?>]" id="justificado_<?= $l['id'] ?>" value="2" <?= $l['estado'] == 2 ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-warning btn-sm py-2" for="justificado_<?= $l['id'] ?>">
                                            <i class="fas fa-info-circle me-1"></i> Justificado
                                        </label>
                                    </div>
                                </td>
                                <td class="pe-4">
                                    <input type="text" name="obs[<?= $l['id'] ?>]" class="form-control form-control-sm border-0 bg-light" placeholder="Escribir nota..." value="<?= htmlspecialchars($l['observaciones'] ?: '') ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($lideres_asistencia)): ?>
                <div class="card-footer bg-white text-center py-4 border-top">
                    <button type="submit" class="btn btn-primary btn-lg px-5 rounded-pill shadow-sm">
                        <i class="fas fa-save me-2"></i> Guardar Control de Asistencia
                    </button>
                    <div class="mt-2 text-muted small">Los cambios se actualizarán inmediatamente en el historial.</div>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
function exportToExcel() {
    // We'll create a temporary table for cleaner export
    const originalTable = document.getElementById('mensionTable');
    const tempTable = document.createElement('table');
    
    // Copy Header
    const thead = document.createElement('thead');
    thead.innerHTML = '<tr><th>Líder</th><th>Estado</th><th>Observaciones</th></tr>';
    tempTable.appendChild(thead);
    
    // Copy Body with text values instead of inputs
    const tbody = document.createElement('tbody');
    const rows = originalTable.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const name = row.querySelector('.fw-bold').innerText;
        const statusCheck = row.querySelector('input[type="radio"]:checked');
        let statusText = 'Falta';
        if (statusCheck) {
            if (statusCheck.value == '1') statusText = 'Asistió';
            if (statusCheck.value == '2') statusText = 'Justificado';
        }
        const obs = row.querySelector('input[type="text"]').value;
        tbody.innerHTML += `<tr><td>${name}</td><td>${statusText}</td><td>${obs}</td></tr>`;
    });
    tempTable.appendChild(tbody);

    const wb = XLSX.utils.table_to_book(tempTable, { sheet: "Asistencia" });
    XLSX.writeFile(wb, "Asistencia_<?= str_replace(' ', '_', $reunion['titulo']) ?>_<?= date('d_m_Y', strtotime($reunion['fecha'])) ?>.xlsx");
}

function exportToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');
    
    doc.setFontSize(16);
    doc.text("Reporte de Asistencia de Líderes", 14, 15);
    doc.setFontSize(11);
    doc.text("Reunión: <?= htmlspecialchars($reunion['titulo']) ?>", 14, 22);
    doc.text("Fecha: <?= date('d/m/Y', strtotime($reunion['fecha'])) ?>", 14, 28);
    
    // Extract data manually for better formatting in PDF
    const tableData = [];
    const rows = document.querySelectorAll('#mensionTable tbody tr');
    rows.forEach(row => {
        const name = row.querySelector('.fw-bold').innerText;
        const statusCheck = row.querySelector('input[type="radio"]:checked');
        let statusText = 'Falta';
        if (statusCheck) {
            if (statusCheck.value == '1') statusText = 'Asistió';
            if (statusCheck.value == '2') statusText = 'Justificado';
        }
        const obs = row.querySelector('input[type="text"]').value;
        tableData.push([name, statusText, obs]);
    });

    doc.autoTable({
        head: [['Líder', 'Estado', 'Observaciones']],
        body: tableData,
        startY: 35,
        theme: 'grid',
        headStyles: { fillColor: [13, 110, 253] }
    });
    
    doc.save("Asistencia_<?= str_replace(' ', '_', $reunion['titulo']) ?>.pdf");
}
</script>

<style>
.btn-check:checked + .btn-outline-success { background-color: #198754; color: white; border-color: #198754; }
.btn-check:checked + .btn-outline-danger { background-color: #dc3545; color: white; border-color: #dc3545; }
.btn-check:checked + .btn-outline-warning { background-color: #ffc107; color: #000; border-color: #ffc107; }

/* Custom light bg for inputs when focused */
.form-control:focus {
    background-color: #fff !important;
}
</style>

<?php include '../../includes/footer.php'; ?>
