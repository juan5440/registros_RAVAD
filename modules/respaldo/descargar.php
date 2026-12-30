<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/respaldo.php';

try {
    $db = getDBConnection();
    $respaldo = generarZipRespaldo($db);

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $respaldo['nombre'] . '"');
    header('Content-Length: ' . filesize($respaldo['archivo']));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($respaldo['archivo']);
    @unlink($respaldo['archivo']);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo 'Error al generar el respaldo: ' . htmlspecialchars($e->getMessage());
}
