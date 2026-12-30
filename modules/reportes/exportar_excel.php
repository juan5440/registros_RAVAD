<?php
require_once '../../includes/auth_check.php';
require_once '../../config/db.php';
require_once '../../includes/reporte_estandar.php';

$db = getDBConnection();

$tipo = isset($_GET['tipo']) ? preg_replace('/[^a-z_]/', '', strtolower($_GET['tipo'])) : 'movimientos';
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

try {
    generarExcelEstandar($db, $tipo, $month, $year);
} catch (Exception $e) {
    http_response_code(500);
    echo 'Error al generar el reporte: ' . htmlspecialchars($e->getMessage());
}
