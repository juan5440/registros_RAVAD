<?php
require_once '../../config/db.php';
require_once '../../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDBConnection();
    
    $id = (int)$_POST['id'];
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
    
    $area_actual = $_POST['area_actual'] ?? 'Cocina';

    if ($id && $descripcion && $area) {
        $stmt = $db->prepare("UPDATE inventario SET area=?, codigo=?, descripcion=?, categoria=?, cantidad=?, estado=?, material=?, ubicacion=?, costo=?, fecha_ingreso=?, observaciones=? WHERE id=?");
        $stmt->execute([$area, $codigo, $descripcion, $categoria, $cantidad, $estado, $material, $ubicacion, $costo, $fecha_ingreso, $observaciones, $id]);
    }
    
    header("Location: index.php?area=" . urlencode($area_actual));
    exit;
}
