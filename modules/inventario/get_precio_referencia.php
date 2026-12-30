<?php
require_once '../../config/db.php';

$tipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
$estado = isset($_GET['estado']) ? trim($_GET['estado']) : '';

header('Content-Type: application/json');

if (empty($tipo) || empty($estado)) {
    echo json_encode(['exito' => false]);
    exit;
}

$db = getDBConnection();
$stmt = $db->prepare("SELECT precio_estimado FROM inventario_precios_referencia WHERE tipo_equipo = ? AND estado = ? LIMIT 1");
$stmt->execute([$tipo, $estado]);
$ref = $stmt->fetchColumn();

if (!empty($ref)) {
    echo json_encode(['exito' => true, 'precio_estimado' => (float)$ref]);
} else {
    echo json_encode(['exito' => false]);
}