<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';

if (isset($_GET['id'])) {
    $db = getDBConnection();
    $id = (int)$_GET['id'];
    
    // Asistencia entries will be deleted automatically due to ON DELETE CASCADE
    $stmt = $db->prepare("DELETE FROM reuniones WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: index.php");
exit;
