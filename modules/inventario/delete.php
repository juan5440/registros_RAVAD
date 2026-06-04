<?php
require_once '../../config/db.php';
require_once '../../includes/auth_check.php';

if (isset($_GET['id'])) {
    $db = getDBConnection();
    $id = (int)$_GET['id'];
    $area_actual = $_GET['area'] ?? 'Cocina';

    $stmt = $db->prepare("DELETE FROM inventario WHERE id = ?");
    $stmt->execute([$id]);
    
    header("Location: index.php?area=" . urlencode($area_actual));
    exit;
}
