<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$db = getDBConnection();

// Fetch meetings
$stmt = $db->query("
    SELECT r.*, 
    (SELECT COUNT(*) FROM asistencia_reuniones WHERE reunion_id = r.id AND estado = 1) as asistencias,
    (SELECT COUNT(*) FROM asistencia_reuniones WHERE reunion_id = r.id AND estado = 0) as faltas,
    (SELECT COUNT(*) FROM asistencia_reuniones WHERE reunion_id = r.id AND estado = 2) as justificados
    FROM reuniones r 
    ORDER BY r.fecha DESC, r.id DESC
");
$reuniones = $stmt->fetchAll();

include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Control de Asistencia - Reuniones de Líderes';
</script>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h4 class="mb-0 fw-bold text-secondary">Historial de Reuniones</h4>
    </div>
    <div class="col-md-6 text-end">
        <div class="btn-group me-2">
            <button onclick="exportGeneralExcel()" class="btn btn-outline-success">
                <i class="fas fa-file-excel"></i>
            </button>
            <button onclick="exportGeneralPDF()" class="btn btn-outline-danger">
                <i class="fas fa-file-pdf"></i>
            </button>
        </div>
        <a href="lideres.php" class="btn btn-outline-primary me-2">
            <i class="fas fa-users-cog me-2"></i> Gestionar Líderes
        </a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReunionModal">
            <i class="fas fa-calendar-plus me-2"></i> Nueva Reunión
        </button>
    </div>
</div>

<!-- Libraries for Export -->
<script src="../../public/vendor/js/xlsx.full.min.js"></script>
<script src="../../public/vendor/js/jspdf.umd.min.js"></script>
<script src="../../public/vendor/js/jspdf.plugin.autotable.min.js"></script>

<!-- Hidden Table for General Export -->
<div class="d-none">
    <table id="generalMeetingsTable">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Reunión</th>
                <th>Asistieron</th>
                <th>Faltaron</th>
                <th>Justificados</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reuniones as $r): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                    <td><?= htmlspecialchars($r['titulo']) ?></td>
                    <td><?= $r['asistencias'] ?></td>
                    <td><?= $r['faltas'] ?></td>
                    <td><?= $r['justificados'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="row">
    <?php if (empty($reuniones)): ?>
        <div class="col-12 text-center py-5">
            <div class="card border-0 shadow-sm py-4">
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No se han registrado reuniones aún.</h5>
                <p class="text-muted small">Haz clic en "Nueva Reunión" para comenzar.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($reuniones as $r): ?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100 border-0 shadow-sm hover-shadow transition">
                <div class="card-header bg-white border-0 pt-3 pb-0 d-flex justify-content-between align-items-start">
                    <span class="badge bg-light text-primary border border-primary px-3 py-2 rounded-pill">
                        <i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y', strtotime($r['fecha'])) ?>
                    </span>
                    <div class="dropdown">
                        <button class="btn btn-link text-muted p-0" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editReunionModal<?= $r['id'] ?>"><i class="fas fa-edit me-2 text-primary"></i> Editar</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="#" onclick="swalConfirm('¿Eliminar reunión?', 'Esta acción borrará la reunión y todos sus registros de asistencia de forma permanente.', 'warning', () => { window.location.href = 'delete_reunion.php?id=<?= $r['id'] ?>'; })"><i class="fas fa-trash-alt me-2"></i> Eliminar</a></li>
                        </ul>
                    </div>
                </div>
                <div class="card-body">
                    <h5 class="card-title fw-bold mb-1"><?= htmlspecialchars($r['titulo']) ?></h5>
                    <p class="card-text text-muted small mb-3"><?= htmlspecialchars($r['descripcion'] ?: 'Sin descripción adicional.') ?></p>
                    
                    <div class="d-flex justify-content-between align-items-center mt-auto">
                        <div class="stats d-flex gap-3">
                            <div class="text-center">
                                <span class="d-block fw-bold text-success"><?= $r['asistencias'] ?></span>
                                <small class="text-muted" style="font-size: 0.65rem;">ASISTIÓ</small>
                            </div>
                            <div class="text-center">
                                <span class="d-block fw-bold text-danger"><?= $r['faltas'] ?></span>
                                <small class="text-muted" style="font-size: 0.65rem;">FALTÓ</small>
                            </div>
                            <div class="text-center">
                                <span class="d-block fw-bold text-warning"><?= $r['justificados'] ?></span>
                                <small class="text-muted" style="font-size: 0.65rem;">JUSTIF.</small>
                            </div>
                        </div>
                        <a href="tomar_asistencia.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                            <i class="fas fa-clipboard-check me-1"></i> Pasar Asistencia
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Editar Reunión -->
        <div class="modal fade" id="editReunionModal<?= $r['id'] ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content border-0">
                    <form action="save_reunion.php" method="POST">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <div class="modal-header border-0 shadow-sm">
                            <h5 class="modal-title fw-bold">Editar Detalles de Reunión</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Título de la Reunión</label>
                                <input type="text" name="titulo" class="form-control" value="<?= htmlspecialchars($r['titulo']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Fecha</label>
                                <input type="date" name="fecha" class="form-control" value="<?= $r['fecha'] ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Descripción (Opcional)</label>
                                <textarea name="descripcion" class="form-control" rows="3"><?= htmlspecialchars($r['descripcion']) ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal Nueva Reunión -->
<div class="modal fade" id="addReunionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0">
            <form action="save_reunion.php" method="POST">
                <div class="modal-header border-0 shadow-sm">
                    <h5 class="modal-title fw-bold">Programar Nueva Reunión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Título de la Reunión</label>
                        <input type="text" name="titulo" class="form-control" placeholder="Ej: Reunión Mensual de Liderazgo" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fecha</label>
                        <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción (Opcional)</label>
                        <textarea name="descripcion" class="form-control" rows="3" placeholder="Detalles de los puntos a tratar..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary">Crear Reunión</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function exportGeneralExcel() {
    const table = document.getElementById('generalMeetingsTable');
    const wb = XLSX.utils.table_to_book(table, { sheet: "Resumen_Reuniones" });
    XLSX.writeFile(wb, "Resumen_General_Asistencias.xlsx");
}

function exportGeneralPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');
    
    doc.setFontSize(16);
    doc.text("Resumen General de Asistencia a Reuniones", 14, 15);
    doc.setFontSize(10);
    doc.text("Generado el: " + new Date().toLocaleDateString(), 14, 22);
    
    doc.autoTable({
        html: '#generalMeetingsTable',
        startY: 30,
        theme: 'grid',
        headStyles: { fillColor: [13, 110, 253] }
    });
    
    doc.save("Resumen_General_Asistencias.pdf");
}
</script>

<style>
.hover-shadow:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
}
.transition {
    transition: all 0.3s ease;
}
</style>

<?php include '../../includes/footer.php'; ?>
