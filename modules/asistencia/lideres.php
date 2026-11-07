<?php
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$db = getDBConnection();

// Fetch all leaders
$stmt = $db->query("SELECT * FROM lideres ORDER BY nombre ASC");
$lideres = $stmt->fetchAll();

// Fetch available people (those who are active and NOT already recorded as leaders)
$stmt_p = $db->query("
    SELECT nombre 
    FROM personas 
    WHERE activo = 1 
    AND nombre NOT IN (SELECT nombre FROM lideres) 
    ORDER BY nombre ASC
");
$personas_disponibles = $stmt_p->fetchAll();

include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Administración de Líderes';
</script>

<div class="row mb-4">
    <div class="col-md-6">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Volver a Asistencia
        </a>
    </div>
    <div class="col-md-6 text-end">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLiderModal">
            <i class="fas fa-user-plus me-2"></i> Nuevo Líder
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">ID</th>
                        <th>Nombre Completo</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Fecha Registro</th>
                        <th class="text-center pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lideres)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted italic">No hay líderes registrados.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($lideres as $loop => $l): ?>
                        <tr>
                            <td class="ps-4 text-muted"><?= $loop + 1 ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($l['nombre']) ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $l['activo'] ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $l['activo'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td class="text-center small text-muted">
                                <?= date('d/m/Y', strtotime($l['created_at'])) ?>
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal<?= $l['id'] ?>" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm <?= $l['activo'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                            title="<?= $l['activo'] ? 'Desactivar' : 'Activar' ?>"
                                            onclick="swalConfirm('¿Cambiar estado?', '¿Deseas <?= $l['activo'] ? 'desactivar' : 'activar' ?> a <?= htmlspecialchars($l['nombre']) ?>?', 'question', () => { window.location.href = 'toggle_lider.php?id=<?= $l['id'] ?>&status=<?= $l['activo'] ? 0 : 1 ?>'; })">
                                        <i class="fas <?= $l['activo'] ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Modal Editar -->
                        <div class="modal fade" id="editModal<?= $l['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content border-0">
                                    <form action="save_lider.php" method="POST">
                                        <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                        <div class="modal-header border-0 shadow-sm">
                                            <h5 class="modal-title fw-bold">Editar Líder</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Nombre Completo</label>
                                                <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($l['nombre']) ?>" required>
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
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Agregar -->
<div class="modal fade" id="addLiderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0">
            <form action="save_lider.php" method="POST">
                <div class="modal-header border-0 shadow-sm">
                    <h5 class="modal-title fw-bold">Registrar Nuevo Líder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre del Líder (Sugerencia o Nuevo)</label>
                        <input type="text" name="nombre" class="form-control" list="personas_disponibles_list" placeholder="Escribe el nombre o selecciona uno..." required autofocus autocomplete="off">
                        
                        <datalist id="personas_disponibles_list">
                            <?php foreach ($personas_disponibles as $person): ?>
                                <option value="<?= htmlspecialchars($person['nombre']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        
                        <div class="form-text mt-2 small">
                            <i class="fas fa-info-circle me-1"></i> Puedes elegir uno de la lista de Pro-Luz o escribir un nombre nuevo manualmente.
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary">Registrar Líder</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
