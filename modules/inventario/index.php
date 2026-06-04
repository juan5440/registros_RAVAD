<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$db = getDBConnection();

$areas = ['Cocina', 'Sonido', 'Inmueble Iglesia', 'Mantelería y Santa Cena'];
$area_seleccionada = isset($_GET['area']) && in_array($_GET['area'], $areas) ? $_GET['area'] : 'Cocina';

// Fetch inventory for the selected area
$stmt = $db->prepare("SELECT * FROM inventario WHERE area = ? ORDER BY id DESC");
$stmt->execute([$area_seleccionada]);
$inventario = $stmt->fetchAll();

include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Gestión de Inventario - <?= htmlspecialchars($area_seleccionada) ?>';
</script>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <!-- Area Navigation Tabs -->
        <ul class="nav nav-pills custom-pills">
            <?php foreach ($areas as $area): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $area === $area_seleccionada ? 'active' : '' ?>" href="?area=<?= urlencode($area) ?>">
                        <i class="fas <?= getAreaIcon($area) ?> me-2"></i> <?= htmlspecialchars($area) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="col-md-4 text-end">
        <div class="btn-group me-2">
            <button onclick="exportExcel()" class="btn btn-outline-success" title="Exportar a Excel">
                <i class="fas fa-file-excel"></i>
            </button>
            <button onclick="exportPDF()" class="btn btn-outline-danger" title="Exportar a PDF">
                <i class="fas fa-file-pdf"></i>
            </button>
        </div>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addInventarioModal">
            <i class="fas fa-plus me-2"></i> Agregar Ítem
        </button>
    </div>
</div>

<!-- Libraries for Export -->
<script src="../../public/vendor/js/xlsx.full.min.js"></script>
<script src="../../public/vendor/js/jspdf.umd.min.js"></script>
<script src="../../public/vendor/js/jspdf.plugin.autotable.min.js"></script>

<!-- Hidden Table for Export -->
<div class="d-none">
    <table id="exportTable">
        <thead>
            <tr>
                <th>Código</th>
                <th>Descripción</th>
                <th>Categoría</th>
                <th>Cantidad</th>
                <th>Estado</th>
                <th>Material</th>
                <th>Ubicación</th>
                <th>Costo $</th>
                <th>Fecha Ingreso</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventario as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['codigo']) ?></td>
                    <td><?= htmlspecialchars($item['descripcion']) ?></td>
                    <td><?= htmlspecialchars($item['categoria']) ?></td>
                    <td><?= $item['cantidad'] ?></td>
                    <td><?= htmlspecialchars($item['estado']) ?></td>
                    <td><?= htmlspecialchars($item['material']) ?></td>
                    <td><?= htmlspecialchars($item['ubicacion']) ?></td>
                    <td><?= $item['costo'] ? number_format($item['costo'], 2) : '' ?></td>
                    <td><?= $item['fecha_ingreso'] ? date('d/m/Y', strtotime($item['fecha_ingreso'])) : '' ?></td>
                    <td><?= htmlspecialchars($item['observaciones']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 datatable" style="width:100%">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Código</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Estado</th>
                        <th>Ubicación</th>
                        <th class="text-center pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($inventario)): ?>
                        <?php foreach ($inventario as $item): ?>
                            <tr>
                                <td class="ps-4"><span class="badge bg-secondary-subtle text-secondary px-2"><?= htmlspecialchars($item['codigo'] ?: '-') ?></span></td>
                                <td class="fw-medium"><?= htmlspecialchars($item['descripcion']) ?></td>
                                <td><?= htmlspecialchars($item['categoria'] ?: '-') ?></td>
                                <td class="text-center fw-bold text-primary"><?= $item['cantidad'] ?></td>
                                <td class="text-center">
                                    <?php
                                    $estadoClass = 'bg-light text-dark';
                                    if ($item['estado'] === 'Bueno') $estadoClass = 'bg-success text-white';
                                    if ($item['estado'] === 'Regular') $estadoClass = 'bg-warning text-dark';
                                    if ($item['estado'] === 'Malo') $estadoClass = 'bg-danger text-white';
                                    ?>
                                    <span class="badge <?= $estadoClass ?>"><?= htmlspecialchars($item['estado'] ?: '-') ?></span>
                                </td>
                                <td><?= htmlspecialchars($item['ubicacion'] ?: '-') ?></td>
                                <td class="text-center pe-4">
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-info me-1" data-bs-toggle="modal" data-bs-target="#viewInventarioModal<?= $item['id'] ?>" title="Ver Detalles">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editInventarioModal<?= $item['id'] ?>" title="Editar Ítem">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" title="Eliminar Ítem"
                                                onclick="swalConfirm('¿Eliminar ítem?', 'Esta acción borrará permanentemente este bien del inventario. ¿Deseas continuar?', 'warning', () => { window.location.href = 'delete.php?id=<?= $item['id'] ?>&area=<?= urlencode($area_seleccionada) ?>'; })">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<!-- Modals for each item -->
<?php foreach ($inventario as $item): ?>
    <!-- Modal View Details -->
    <div class="modal fade" id="viewInventarioModal<?= $item['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Bien</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between"><strong>Código:</strong> <span><?= htmlspecialchars($item['codigo'] ?: 'N/A') ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Descripción:</strong> <span><?= htmlspecialchars($item['descripcion']) ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Categoría:</strong> <span><?= htmlspecialchars($item['categoria'] ?: 'N/A') ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Cantidad:</strong> <span><?= $item['cantidad'] ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Estado:</strong> <span><?= htmlspecialchars($item['estado'] ?: 'N/A') ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Material:</strong> <span><?= htmlspecialchars($item['material'] ?: 'N/A') ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Ubicación:</strong> <span><?= htmlspecialchars($item['ubicacion'] ?: 'N/A') ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Costo:</strong> <span><?= $item['costo'] ? '$' . number_format($item['costo'], 2) : 'N/A' ?></span></li>
                        <li class="list-group-item d-flex justify-content-between"><strong>Fecha Ingreso:</strong> <span><?= $item['fecha_ingreso'] ? date('d/m/Y', strtotime($item['fecha_ingreso'])) : 'N/A' ?></span></li>
                        <?php if ($item['observaciones']): ?>
                            <li class="list-group-item"><strong>Observaciones:</strong><br><p class="mb-0 mt-1 text-muted"><?= nl2br(htmlspecialchars($item['observaciones'])) ?></p></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Item -->
    <div class="modal fade" id="editInventarioModal<?= $item['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="update.php" method="POST">
                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                    <input type="hidden" name="area_actual" value="<?= htmlspecialchars($area_seleccionada) ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Ítem de Inventario</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Código</label>
                                <input type="text" name="codigo" class="form-control" value="<?= htmlspecialchars($item['codigo']) ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Descripción del Bien *</label>
                                <input type="text" name="descripcion" class="form-control" required value="<?= htmlspecialchars($item['descripcion']) ?>">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Categoría</label>
                                <input type="text" name="categoria" class="form-control" value="<?= htmlspecialchars($item['categoria']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Cantidad *</label>
                                <input type="number" name="cantidad" class="form-control" min="1" required value="<?= $item['cantidad'] ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Estado</label>
                                <select name="estado" class="form-select">
                                    <option value="">Seleccionar...</option>
                                    <option value="Bueno" <?= $item['estado'] === 'Bueno' ? 'selected' : '' ?>>Bueno</option>
                                    <option value="Regular" <?= $item['estado'] === 'Regular' ? 'selected' : '' ?>>Regular</option>
                                    <option value="Malo" <?= $item['estado'] === 'Malo' ? 'selected' : '' ?>>Malo</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Material</label>
                                <input type="text" name="material" class="form-control" value="<?= htmlspecialchars($item['material']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Ubicación</label>
                                <input type="text" name="ubicacion" class="form-control" value="<?= htmlspecialchars($item['ubicacion']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Área</label>
                                <select name="area" class="form-select" required>
                                    <?php foreach ($areas as $area_opt): ?>
                                        <option value="<?= htmlspecialchars($area_opt) ?>" <?= $item['area'] === $area_opt ? 'selected' : '' ?>><?= htmlspecialchars($area_opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Costo Estimado $</label>
                                <input type="number" step="0.01" name="costo" class="form-control" value="<?= $item['costo'] ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fecha de Ingreso</label>
                                <input type="date" name="fecha_ingreso" class="form-control" value="<?= $item['fecha_ingreso'] ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Observaciones</label>
                            <textarea name="observaciones" class="form-control" rows="2"><?= htmlspecialchars($item['observaciones']) ?></textarea>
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

<!-- Modal New Item -->
<div class="modal fade" id="addInventarioModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="save.php" method="POST">
                <input type="hidden" name="area_actual" value="<?= htmlspecialchars($area_seleccionada) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar Nuevo Ítem - <?= htmlspecialchars($area_seleccionada) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Código</label>
                            <input type="text" name="codigo" class="form-control" placeholder="Ej: COC-001">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Descripción del Bien *</label>
                            <input type="text" name="descripcion" class="form-control" required placeholder="Ej: Gabetero para trastes">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Categoría</label>
                            <input type="text" name="categoria" class="form-control" placeholder="Ej: Mobiliario">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cantidad *</label>
                            <input type="number" name="cantidad" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Estado</label>
                            <select name="estado" class="form-select">
                                <option value="">Seleccionar...</option>
                                <option value="Bueno" selected>Bueno</option>
                                <option value="Regular">Regular</option>
                                <option value="Malo">Malo</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Material</label>
                            <input type="text" name="material" class="form-control" placeholder="Ej: Madera">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ubicación</label>
                            <input type="text" name="ubicacion" class="form-control" value="<?= htmlspecialchars($area_seleccionada) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Área *</label>
                            <select name="area" class="form-select" required>
                                <?php foreach ($areas as $area_opt): ?>
                                    <option value="<?= htmlspecialchars($area_opt) ?>" <?= $area_seleccionada === $area_opt ? 'selected' : '' ?>><?= htmlspecialchars($area_opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Costo Estimado $</label>
                            <input type="number" step="0.01" name="costo" class="form-control" placeholder="0.00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha de Ingreso</label>
                            <input type="date" name="fecha_ingreso" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Ítem</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.custom-pills .nav-link {
    color: var(--text-muted);
    border-radius: 20px;
    padding: 8px 20px;
    margin-right: 10px;
    transition: all 0.3s;
    background-color: transparent;
    border: 1px solid transparent;
}
.custom-pills .nav-link:hover {
    background-color: rgba(13, 110, 253, 0.1);
    color: var(--bs-primary);
}
.custom-pills .nav-link.active {
    background-color: rgba(13, 110, 253, 0.1);
    color: var(--bs-primary);
    border-color: rgba(13, 110, 253, 0.2);
    font-weight: 500;
}
</style>

<script>
function exportExcel() {
    const table = document.getElementById('exportTable');
    const area = "<?= htmlspecialchars($area_seleccionada) ?>";
    const wb = XLSX.utils.table_to_book(table, { sheet: "Inventario " + area });
    XLSX.writeFile(wb, "Inventario_" + area.replace(/ /g, '_') + ".xlsx");
}

function exportPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('l', 'mm', 'a4'); // Apaisado para más columnas
    const area = "<?= htmlspecialchars($area_seleccionada) ?>";
    
    doc.setFontSize(16);
    doc.text("Inventario - Área: " + area, 14, 15);
    doc.setFontSize(10);
    doc.text("Generado el: " + new Date().toLocaleDateString(), 14, 22);
    
    doc.autoTable({
        html: '#exportTable',
        startY: 30,
        theme: 'grid',
        headStyles: { fillColor: [13, 110, 253] },
        styles: { fontSize: 8 },
        columnStyles: {
            1: { cellWidth: 40 }, // Descripción
            9: { cellWidth: 40 }  // Observaciones
        }
    });
    
    doc.save("Inventario_" + area.replace(/ /g, '_') + ".pdf");
}
</script>

<?php
// Function for icons locally defined here for simplicity, could be moved to includes/functions.php
function getAreaIcon($area) {
    switch ($area) {
        case 'Cocina': return 'fa-utensils';
        case 'Sonido': return 'fa-volume-up';
        case 'Inmueble Iglesia': return 'fa-church';
        case 'Mantelería y Santa Cena': return 'fa-wine-glass-alt';
        default: return 'fa-box';
    }
}

include '../../includes/footer.php'; 
?>
