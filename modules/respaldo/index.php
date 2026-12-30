<?php
require_once '../../includes/auth_check.php';
include '../../includes/header.php';
?>

<script>
    document.getElementById('module-title').innerText = 'Respaldo del Sistema';
</script>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header border-bottom py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-shield-halved me-2 text-primary"></i> Respaldo completo de RAVAD Ledger</h6>
            </div>
            <div class="card-body p-4">
                <p class="text-muted">
                    El sistema guarda toda la información en este equipo. Haz un respaldo con frecuencia (por ejemplo, al cerrar cada mes)
                    y guárdalo en una memoria USB o en la nube para proteger los registros de la iglesia <strong>Ríos de Agua Viva</strong>.
                </p>
                <ul class="mb-4">
                    <li><strong>respaldo_base_datos.sql</strong>: todas las tablas, movimientos (incluidos los anulados), personas, aportaciones Pro-Luz y usuarios.</li>
                    <li><strong>facturas/</strong>: todas las fotos de facturas adjuntas.</li>
                    <li><strong>LEEME.txt</strong>: instrucciones sencillas para restaurar.</li>
                </ul>
                <a href="descargar.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-download me-2"></i> Descargar respaldo completo (.zip)
                </a>
            </div>
        </div>

        <div class="alert alert-warning">
            <i class="fas fa-triangle-exclamation me-2"></i>
            <strong>Recomendación:</strong> después de descargar el ZIP, guárdalo en otro dispositivo o en Drive/Dropbox.
            Si cambias de computadora, restaura el archivo y vuelve a copiar la carpeta del sistema en <code>htdocs</code>/<code>www</code>.
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
