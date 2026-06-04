<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nombre'])) {
    $db = getDBConnection();
    $nombre = trim($_POST['nombre']);
    
    try {
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            // Update
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE lideres SET nombre = ? WHERE id = ?");
            $stmt->execute([$nombre, $id]);
        } else {
            // New
            $stmt = $db->prepare("INSERT INTO lideres (nombre) VALUES (?)");
            $stmt->execute([$nombre]);
        }
    } catch (PDOException $e) {
        // Handle error if needed
    }
}

header("Location: lideres.php");
exit;
