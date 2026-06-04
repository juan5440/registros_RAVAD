<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';

if (isset($_GET['id']) && isset($_GET['status'])) {
    $db = getDBConnection();
    $id = (int)$_GET['id'];
    $status = (int)$_GET['status'];
    
    $stmt = $db->prepare("UPDATE lideres SET activo = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
}

header("Location: lideres.php");
exit;
