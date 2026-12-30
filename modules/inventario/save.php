<?php
require_once '../../config/db.php';
require_once '../../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDBConnection();
    
    $area = trim($_POST['area'] ?? '');
    $codigo = !empty($_POST['codigo']) ? trim($_POST['codigo']) : null;
    $n_item = !empty($_POST['n_item']) ? (int)$_POST['n_item'] : null;
    $tipo = !empty($_POST['tipo']) ? trim($_POST['tipo']) : null;
    $marca = !empty($_POST['marca']) ? trim($_POST['marca']) : null;
    $modelo = !empty($_POST['modelo']) ? trim($_POST['modelo']) : null;
    $numero_serie = !empty($_POST['numero_serie']) ? trim($_POST['numero_serie']) : null;
    $descripcion = trim($_POST['descripcion'] ?? '');
    
    // Auto-generar descripción si está vacía pero se proporcionó tipo
    if (empty($descripcion) && !empty($tipo)) {
        $desc_parts = array_filter([$tipo, $marca, $modelo]);
        $descripcion = implode(' ', $desc_parts);
    }
    
    $categoria = !empty($_POST['categoria']) ? trim($_POST['categoria']) : null;
    $cantidad = !empty($_POST['cantidad']) ? trim($_POST['cantidad']) : '1';
    $estado = !empty($_POST['estado']) ? trim($_POST['estado']) : null;
    $material = !empty($_POST['material']) ? trim($_POST['material']) : null;
    $ubicacion = !empty($_POST['ubicacion']) ? trim($_POST['ubicacion']) : null;
    
    // Obtener precio de referencia según tipo y estado
    $precio_referencia = 0;
    if (!empty($tipo) && !empty($estado)) {
        $stmt_ref = $db->prepare("SELECT precio_estimado FROM inventario_precios_referencia WHERE tipo_equipo = ? AND estado = ? LIMIT 1");
        $stmt_ref->execute([$tipo, $estado]);
        $ref = $stmt_ref->fetchColumn();
        if (!empty($ref)) {
            $precio_referencia = (float)$ref;
        }
    }
    
    $valor = !empty($_POST['valor']) ? trim($_POST['valor']) : null;
    $costo = null;
    if (!empty($_POST['costo']) && is_numeric($_POST['costo'])) {
        $costo = (float)$_POST['costo'];
    } elseif (!empty($valor) && is_numeric($valor)) {
        $costo = (float)$valor;
    } elseif (!empty($precio_referencia)) {
        // Usar precio de referencia si el usuario no especificó ninguno
        $costo = $precio_referencia;
    }
    
    $fecha_ingreso = !empty($_POST['fecha_ingreso']) ? $_POST['fecha_ingreso'] : null;
    $fecha_compra = !empty($_POST['fecha_compra']) ? trim($_POST['fecha_compra']) : null;
    $observaciones = !empty($_POST['observaciones']) ? trim($_POST['observaciones']) : null;
    
    $area_actual = $_POST['area_actual'] ?? 'Cocina';

    if ($descripcion && $area) {
        $stmt = $db->prepare("INSERT INTO inventario (
            area, codigo, n_item, tipo, marca, modelo, numero_serie, 
            descripcion, categoria, cantidad, estado, material, ubicacion, 
            costo, valor, fecha_ingreso, fecha_compra, observaciones
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?
        )");
        $stmt->execute([
            $area, $codigo, $n_item, $tipo, $marca, $modelo, $numero_serie,
            $descripcion, $categoria, $cantidad, $estado, $material, $ubicacion,
            $costo, $valor, $fecha_ingreso, $fecha_compra, $observaciones
        ]);
        
        header("Location: index.php?area=" . urlencode($area_actual) . "&success=" . urlencode("Ítem agregado exitosamente al inventario"));
        exit;
    }
    
    header("Location: index.php?area=" . urlencode($area_actual) . "&error=" . urlencode("Faltan datos obligatorios para registrar el ítem"));
    exit;
}
