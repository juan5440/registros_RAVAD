<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$db = getDBConnection();

$areas = ['Cocina', 'Sonido', 'Inmueble Iglesia', 'Mantelería y Santa Cena'];
$area_seleccionada = isset($_GET['area']) && in_array($_GET['area'], $areas) ? $_GET['area'] : 'Cocina';

// Fetch inventory for the selected area
if ($area_seleccionada === 'Sonido') {
    $stmt = $db->prepare("SELECT * FROM inventario WHERE area = ? ORDER BY COALESCE(n_item, 999999) ASC, id ASC");
} else {
    $stmt = $db->prepare("SELECT * FROM inventario WHERE area = ? ORDER BY id DESC");
}
$stmt->execute([$area_seleccionada]);
$inventario = $stmt->fetchAll();

// Statistics calculation
$total_items = count($inventario);
$buenos = 0;
$regulares = 0;
$malos = 0;
$valor_total = 0.0;
$donaciones_count = 0;

foreach ($inventario as $item) {
    if ($item['estado'] === 'Bueno') $buenos++;
    elseif ($item['estado'] === 'Regular') $regulares++;
    elseif ($item['estado'] === 'Malo') $malos++;

    if (!empty($item['costo']) && is_numeric($item['costo'])) {
        $valor_total += (float)$item['costo'];
    }
    if (strcasecmp($item['valor'] ?? '', 'Donacion') === 0) {
        $donaciones_count++;
    }
}

include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Gestión de Inventario - <?= htmlspecialchars($area_seleccionada) ?>';
</script>

<div class="row mb-4 align-items-center">
    <div class="col-lg-8 mb-3 mb-lg-0">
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
    <div class="col-lg-4 text-lg-end">
        <div class="btn-group me-2">
            <button onclick="exportExcel()" class="btn btn-outline-success" title="Exportar a Excel">
                <i class="fas fa-file-excel me-1"></i> Excel
            </button>
            <button onclick="exportPDF()" class="btn btn-outline-danger" title="Exportar a PDF">
                <i class="fas fa-file-pdf me-1"></i> PDF
            </button>
        </div>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addInventarioModal">
            <i class="fas fa-plus me-2"></i> Agregar Ítem
        </button>
    </div>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-xl">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-primary-subtle text-primary rounded-4 p-3 me-3">
                    <i class="fas fa-boxes-stacked fa-lg"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Total Bienes</span>
                    <h4 class="mb-0 fw-bold"><?= $total_items ?></h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-success-subtle text-success rounded-4 p-3 me-3">
                    <i class="fas fa-circle-check fa-lg"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Buen Estado</span>
                    <h4 class="mb-0 fw-bold text-success"><?= $buenos ?></h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-warning-subtle text-warning rounded-4 p-3 me-3">
                    <i class="fas fa-triangle-exclamation fa-lg"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Estado Regular</span>
                    <h4 class="mb-0 fw-bold text-warning"><?= $regulares ?></h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3 col-xl">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-danger-subtle text-danger rounded-4 p-3 me-3">
                    <i class="fas fa-circle-xmark fa-lg"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Mal Estado / Dañado</span>
                    <h4 class="mb-0 fw-bold text-danger"><?= $malos ?></h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 col-xl">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-info-subtle text-info rounded-4 p-3 me-3">
                    <i class="fas fa-dollar-sign fa-lg"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Valor Total Est.</span>
                    <h4 class="mb-0 fw-bold text-dark">$<?= number_format($valor_total, 2) ?></h4>
                    <?php if ($donaciones_count > 0): ?>
                        <small class="text-muted">(+<?= $donaciones_count ?> Donaciones)</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Table for Complete Export -->
<div class="d-none">
    <table id="exportTable">
        <thead>
            <tr>
                <th>Código</th>
                <th>Nº</th>
                <th>Categoría</th>
                <th>Tipo</th>
                <th>Marca</th>
                <th>Modelo</th>
                <th>Nº Serie</th>
                <th>Descripción</th>
                <th>Cantidad</th>
                <th>Estado</th>
                <th>Material</th>
                <th>Ubicación</th>
                <th>Valor / Costo</th>
                <th>Fecha Ingreso / Compra</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventario as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['codigo'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['n_item'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['categoria'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['tipo'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['marca'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['modelo'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['numero_serie'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['descripcion'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['cantidad'] ?? '1') ?></td>
                    <td><?= htmlspecialchars($item['estado'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['material'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['ubicacion'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['valor'] ?: ($item['costo'] ? '$' . number_format($item['costo'], 2) : '')) ?></td>
                    <td><?= $item['fecha_ingreso'] ? date('d/m/Y', strtotime($item['fecha_ingreso'])) : ($item['fecha_compra'] ?? '') ?></td>
                    <td><?= htmlspecialchars($item['observaciones'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 datatable" style="width:100%">
                <?php if ($area_seleccionada === 'Sonido'): ?>
                    <!-- Sonido Specialized Headers -->
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-4">Código</th>
                            <th class="text-center">Cat.</th>
                            <th>Tipo / Equipo</th>
                            <th>Marca / Modelo</th>
                            <th>Nº Serie</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-center">Estado</th>
                            <th>Ubicación</th>
                            <th class="text-end">Valor</th>
                            <th class="text-center pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($inventario)): ?>
                            <?php foreach ($inventario as $item): ?>
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-secondary-subtle text-secondary px-2 fw-semibold">
                                            <?= htmlspecialchars($item['codigo'] ?: '-') ?>
                                        </span>
                                        <?php if (!empty($item['n_item'])): ?>
                                            <span class="badge bg-light text-muted ms-1">#<?= $item['n_item'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $catBadge = 'bg-secondary-subtle text-secondary';
                                        if ($item['categoria'] === 'INS') $catBadge = 'bg-primary-subtle text-primary border border-primary';
                                        elseif ($item['categoria'] === 'AUD') $catBadge = 'bg-danger-subtle text-danger border border-danger';
                                        elseif ($item['categoria'] === 'ACC') $catBadge = 'bg-info-subtle text-info border border-info';
                                        ?>
                                        <span class="badge <?= $catBadge ?> px-2 py-1"><?= htmlspecialchars($item['categoria'] ?: '-') ?></span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($item['tipo'] ?: $item['descripcion']) ?></span>
                                        <?php if (!empty($item['observaciones'])): ?>
                                            <i class="fas fa-circle-info text-muted ms-1" title="<?= htmlspecialchars($item['observaciones']) ?>"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $mm = array_filter([$item['marca'], $item['modelo']]);
                                            echo !empty($mm) ? htmlspecialchars(implode(' / ', $mm)) : '<span class="text-muted">-</span>';
                                        ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($item['numero_serie'])): ?>
                                            <code class="text-primary-emphasis bg-light px-2 py-1 rounded"><?= htmlspecialchars($item['numero_serie']) ?></code>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold text-primary"><?= htmlspecialchars($item['cantidad']) ?></td>
                                    <td class="text-center">
                                        <?php
                                        $estadoClass = 'bg-light text-dark';
                                        if ($item['estado'] === 'Bueno') $estadoClass = 'bg-success text-white';
                                        if ($item['estado'] === 'Regular') $estadoClass = 'bg-warning text-dark';
                                        if ($item['estado'] === 'Malo') $estadoClass = 'bg-danger text-white';
                                        ?>
                                        <span class="badge <?= $estadoClass ?> px-2 py-1"><?= htmlspecialchars($item['estado'] ?: '-') ?></span>
                                    </td>
                                    <td><i class="fas fa-location-dot text-muted me-1"></i><?= htmlspecialchars($item['ubicacion'] ?: '-') ?></td>
                                    <td class="text-end fw-semibold">
                                        <?php if (strcasecmp($item['valor'] ?? '', 'Donacion') === 0): ?>
                                            <span class="badge bg-info-subtle text-info border border-info">Donación</span>
                                        <?php elseif (!empty($item['costo'])): ?>
                                            <span class="text-success">$<?= number_format($item['costo'], 2) ?></span>
                                        <?php elseif (!empty($item['valor'])): ?>
                                            <span class="text-dark"><?= htmlspecialchars($item['valor']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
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
                <?php else: ?>
                    <!-- General Area Headers -->
                    <thead class="table-light border-bottom">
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
                                    <td class="ps-4">
                                        <span class="badge bg-secondary-subtle text-secondary px-2"><?= htmlspecialchars($item['codigo'] ?: '-') ?></span>
                                    </td>
                                    <td class="fw-medium"><?= htmlspecialchars($item['descripcion']) ?></td>
                                    <td><?= htmlspecialchars($item['categoria'] ?: '-') ?></td>
                                    <td class="text-center fw-bold text-primary"><?= htmlspecialchars($item['cantidad']) ?></td>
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
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<!-- Modals for each item -->
<?php foreach ($inventario as $item): ?>
    <!-- Modal View Details -->
    <div class="modal fade" id="viewInventarioModal<?= $item['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-info-circle text-primary me-2"></i>Detalles del Bien
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <ul class="list-group list-group-flush rounded-3">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Código:</span>
                            <span class="fw-semibold text-dark"><?= htmlspecialchars($item['codigo'] ?: 'N/A') ?></span>
                        </li>
                        <?php if (!empty($item['n_item'])): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Nº de Registro:</span>
                                <span class="fw-semibold text-primary">#<?= $item['n_item'] ?></span>
                            </li>
                        <?php endif; ?>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Descripción:</span>
                            <span class="fw-semibold text-dark text-end"><?= htmlspecialchars($item['descripcion']) ?></span>
                        </li>
                        <?php if (!empty($item['tipo'])): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Tipo:</span>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($item['tipo']) ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($item['marca'])): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Marca:</span>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($item['marca']) ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($item['modelo'])): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Modelo:</span>
                                <span class="fw-semibold text-dark"><?= htmlspecialchars($item['modelo']) ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($item['numero_serie'])): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Nº Serie:</span>
                                <code class="text-primary-emphasis"><?= htmlspecialchars($item['numero_serie']) ?></code>
                            </li>
                        <?php endif; ?>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Categoría:</span>
                            <span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($item['categoria'] ?: 'N/A') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Cantidad:</span>
                            <span class="fw-bold text-primary"><?= htmlspecialchars($item['cantidad']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Estado:</span>
                            <?php
                            $estadoBadge = 'bg-light text-dark';
                            if ($item['estado'] === 'Bueno') $estadoBadge = 'bg-success text-white';
                            if ($item['estado'] === 'Regular') $estadoBadge = 'bg-warning text-dark';
                            if ($item['estado'] === 'Malo') $estadoBadge = 'bg-danger text-white';
                            ?>
                            <span class="badge <?= $estadoBadge ?>"><?= htmlspecialchars($item['estado'] ?: 'N/A') ?></span>
                        </li>
                        <?php if (!empty($item['material'])): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Material:</span>
                                <span><?= htmlspecialchars($item['material']) ?></span>
                            </li>
                        <?php endif; ?>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Ubicación:</span>
                            <span><?= htmlspecialchars($item['ubicacion'] ?: 'N/A') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Valor / Costo:</span>
                            <?php if (strcasecmp($item['valor'] ?? '', 'Donacion') === 0): ?>
                                <span class="badge bg-info-subtle text-info border border-info">Donación</span>
                            <?php elseif (!empty($item['costo'])): ?>
                                <span class="text-success fw-bold">$<?= number_format($item['costo'], 2) ?></span>
                            <?php elseif (!empty($item['valor'])): ?>
                                <span class="fw-semibold"><?= htmlspecialchars($item['valor']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </li>
                        <?php if (!empty($item['fecha_compra']) && $item['fecha_compra'] !== 'N/a'): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Fecha Compra:</span>
                                <span><?= htmlspecialchars($item['fecha_compra']) ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($item['fecha_ingreso'])): ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted">Fecha Ingreso / Inventario:</span>
                                <span><?= date('d/m/Y', strtotime($item['fecha_ingreso'])) ?></span>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <?php if (!empty($item['observaciones'])): ?>
                        <div class="alert alert-light border mt-3 mb-0 p-3 rounded-3">
                            <strong class="d-block mb-1 text-secondary"><i class="fas fa-comment-alt me-1"></i> Observaciones:</strong>
                            <p class="mb-0 text-muted small"><?= nl2br(htmlspecialchars($item['observaciones'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Item -->
    <div class="modal fade" id="editInventarioModal<?= $item['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form action="update.php" method="POST">
                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                    <input type="hidden" name="area_actual" value="<?= htmlspecialchars($area_seleccionada) ?>">
                    
                    <div class="modal-header border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold">
                            <i class="fas fa-pen-to-square text-primary me-2"></i>Editar Ítem de Inventario
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Código</label>
                                <input type="text" name="codigo" class="form-control" value="<?= htmlspecialchars($item['codigo'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Nº Registro</label>
                                <input type="number" name="n_item" class="form-control" value="<?= htmlspecialchars($item['n_item'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Categoría</label>
                                <input type="text" name="categoria" class="form-control" placeholder="Ej: INS, AUD, ACC..." value="<?= htmlspecialchars($item['categoria'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Área *</label>
                                <select name="area" class="form-select" required>
                                    <?php foreach ($areas as $area_opt): ?>
                                        <option value="<?= htmlspecialchars($area_opt) ?>" <?= $item['area'] === $area_opt ? 'selected' : '' ?>><?= htmlspecialchars($area_opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Tipo / Equipo</label>
                                <input type="text" name="tipo" class="form-control" placeholder="Ej: Guitarra, Micrófono" value="<?= htmlspecialchars($item['tipo'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Marca</label>
                                <input type="text" name="marca" class="form-control" placeholder="Ej: Fender, Yamaha" value="<?= htmlspecialchars($item['marca'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Modelo</label>
                                <input type="text" name="modelo" class="form-control" placeholder="Ej: STRATOCASTER" value="<?= htmlspecialchars($item['modelo'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Nº de Serie</label>
                                <input type="text" name="numero_serie" class="form-control" placeholder="Ej: MN6231725" value="<?= htmlspecialchars($item['numero_serie'] ?? '') ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small text-muted">Descripción del Bien *</label>
                                <input type="text" name="descripcion" class="form-control" required value="<?= htmlspecialchars($item['descripcion'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Cantidad *</label>
                                <input type="text" name="cantidad" class="form-control" required value="<?= htmlspecialchars($item['cantidad'] ?? '1') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Estado</label>
                                <select name="estado" class="form-select">
                                    <option value="">Seleccionar...</option>
                                    <option value="Bueno" <?= $item['estado'] === 'Bueno' ? 'selected' : '' ?>>Bueno</option>
                                    <option value="Regular" <?= $item['estado'] === 'Regular' ? 'selected' : '' ?>>Regular</option>
                                    <option value="Malo" <?= $item['estado'] === 'Malo' ? 'selected' : '' ?>>Malo</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Ubicación</label>
                                <input type="text" name="ubicacion" class="form-control" value="<?= htmlspecialchars($item['ubicacion'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Material</label>
                                <input type="text" name="material" class="form-control" value="<?= htmlspecialchars($item['material'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Valor (o Donación)</label>
                                <input type="text" name="valor" class="form-control" placeholder="Ej: 780 o Donacion" value="<?= htmlspecialchars($item['valor'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Costo Numérico $</label>
                                <input type="number" step="0.01" name="costo" class="form-control" placeholder="0.00" value="<?= $item['costo'] ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Fecha Compra</label>
                                <input type="text" name="fecha_compra" class="form-control" placeholder="Ej: N/a o 2026-04-22" value="<?= htmlspecialchars($item['fecha_compra'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted">Fecha Ingreso</label>
                                <input type="date" name="fecha_ingreso" class="form-control" value="<?= $item['fecha_ingreso'] ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-muted">Observaciones</label>
                            <textarea name="observaciones" class="form-control" rows="2"><?= htmlspecialchars($item['observaciones'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary rounded-3">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal New Item -->
<div class="modal fade" id="addInventarioModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="save.php" method="POST">
                <input type="hidden" name="area_actual" value="<?= htmlspecialchars($area_seleccionada) ?>">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-plus-circle text-primary me-2"></i>Agregar Ítem - <?= htmlspecialchars($area_seleccionada) ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Código</label>
                            <input type="text" name="codigo" class="form-control" placeholder="<?= $area_seleccionada === 'Sonido' ? 'AUD-001 / INS-001' : 'COC-001' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Nº Registro</label>
                            <input type="number" name="n_item" class="form-control" placeholder="1">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Categoría</label>
                            <input type="text" name="categoria" class="form-control" placeholder="<?= $area_seleccionada === 'Sonido' ? 'INS, AUD, ACC' : 'Mobiliario' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Área *</label>
                            <select name="area" class="form-select" required>
                                <?php foreach ($areas as $area_opt): ?>
                                    <option value="<?= htmlspecialchars($area_opt) ?>" <?= $area_seleccionada === $area_opt ? 'selected' : '' ?>><?= htmlspecialchars($area_opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small text-muted">Tipo / Equipo</label>
                            <input type="text" name="tipo" class="form-control" placeholder="Ej: Guitarra, Consola digital">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">Marca</label>
                            <input type="text" name="marca" class="form-control" placeholder="Ej: Fender, Yamaha, Shure">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">Modelo</label>
                            <input type="text" name="modelo" class="form-control" placeholder="Ej: STRATOCASTER, UI16">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small text-muted">Nº de Serie</label>
                            <input type="text" name="numero_serie" class="form-control" placeholder="Ej: MN6231725">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small text-muted">Descripción del Bien *</label>
                            <input type="text" name="descripcion" class="form-control" placeholder="Ej: Guitarra Fender STRATOCASTER">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Cantidad *</label>
                            <input type="text" name="cantidad" class="form-control" value="1" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Estado</label>
                            <select name="estado" class="form-select">
                                <option value="Bueno" selected>Bueno</option>
                                <option value="Regular">Regular</option>
                                <option value="Malo">Malo</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Ubicación</label>
                            <input type="text" name="ubicacion" class="form-control" value="<?= $area_seleccionada === 'Sonido' ? 'Templo' : htmlspecialchars($area_seleccionada) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Material</label>
                            <input type="text" name="material" class="form-control" placeholder="Ej: Metal, Madera">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Valor (o Donación)</label>
                            <input type="text" name="valor" class="form-control" placeholder="Ej: 780 o Donacion">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Costo Numérico $</label>
                            <input type="number" step="0.01" name="costo" class="form-control" placeholder="0.00">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Fecha Compra</label>
                            <input type="text" name="fecha_compra" class="form-control" placeholder="N/a">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted">Fecha Ingreso</label>
                            <input type="date" name="fecha_ingreso" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-12">
                            <label class="form-label small text-muted">Precio de Referencia (Est.)</label>
                            <input type="hidden" name="precio_referencia" id="edit_precio_referencia" value="">
                            <input type="text" class="form-control form-control-sm" readonly>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-muted">Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="2" placeholder="Detalles, estado funcional, accesorios..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-3">Guardar Ítem</button>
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

<!-- Libraries for Export -->
<script src="../../public/vendor/js/xlsx.full.min.js"></script>
<script src="../../public/vendor/js/jspdf.umd.min.js"></script>
<script src="../../public/vendor/js/jspdf.plugin.autotable.min.js"></script>

<script>
function exportExcel() {
    const table = document.getElementById('exportTable');
    const area = "<?= htmlspecialchars($area_seleccionada) ?>";
    const wb = XLSX.utils.table_to_book(table, { sheet: "Inventario " + area });
    XLSX.writeFile(wb, "Inventario_" + area.replace(/ /g, '_') + ".xlsx");
}

function exportPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('l', 'mm', 'a4');
    const area = "<?= htmlspecialchars($area_seleccionada) ?>";
    
    doc.setFontSize(16);
    doc.text("Inventario - Área: " + area, 14, 15);
    doc.setFontSize(10);
    doc.text("Generado el: " + new Date().toLocaleDateString(), 14, 22);
    
    doc.autoTable({
        html: '#exportTable',
        startY: 28,
        theme: 'grid',
        headStyles: { fillColor: [13, 110, 253] },
        styles: { fontSize: 7, cellPadding: 2 },
        columnStyles: {
            7: { cellWidth: 35 }, // Descripción
            14: { cellWidth: 40 } // Observaciones
        }
    });
    
    doc.save("Inventario_" + area.replace(/ /g, '_') + ".pdf");
}

// Función para obtener precio de referencia
function actualizarPrecioReferencia() {
    const tipo = document.getElementById('tipo').value;
    const estado = document.getElementById('estado').value;
    const precioInput = document.getElementById('precio_referencia');
    
    if (!tipo || !estado) {
        precioInput.value = '';
        return;
    }
    
    // Consulta AJAX al servidor
    fetch('get_precio_referencia.php?tipo=' + encodeURIComponent(tipo) + '&estado=' + encodeURIComponent(estado))
        .then(response => response.json())
        .then(data => {
            if (data.exito) {
                precioInput.value = data.precio_estimado.toFixed(2);
            } else {
                precioInput.value = '';
            }
        })
        .catch(error => {
            console.error('Error al obtener precio de referencia:', error);
            precioInput.value = '';
        });
}
</script>

<?php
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
