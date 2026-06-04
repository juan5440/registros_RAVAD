<?php
require_once '../../config/db.php';
require_once '../../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDBConnection();
    
    $area = $_POST['area'] ?? '';
    $codigo = $_POST['codigo'] ?: null;
    $descripcion = $_POST['descripcion'] ?? '';
    $categoria = $_POST['categoria'] ?: null;
    $cantidad = (int)($_POST['cantidad'] ?? 1);
    $estado = $_POST['estado'] ?: null;
    $material = $_POST['material'] ?: null;
    $ubicacion = $_POST['ubicacion'] ?: null;
    $costo = !empty($_POST['costo']) ? (float)$_POST['costo'] : null;
    $fecha_ingreso = !empty($_POST['fecha_ingreso']) ? $_POST['fecha_ingreso'] : null;
    $observaciones = $_POST['observaciones'] ?: null;
    
    $area_actual = $_POST['area_actual'] ?? 'Cocina'; // Para redirigir correctamente

    if ($descripcion && $area) {
        $stmt = $db->prepare("INSERT INTO inventario (area, codigo, descripcion, categoria, cantidad, estado, material, ubicacion, costo, fecha_ingreso, observaciones) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$area, $codigo, $descripcion, $categoria, $cantidad, $estado, $material, $ubicacion, $costo, $fecha_ingreso, $observaciones]);
    }
    
    header("Location: index.php?area=" . urlencode($area_actual));
    exit;
}
