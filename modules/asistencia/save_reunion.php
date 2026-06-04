<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['titulo']) && isset($_POST['fecha'])) {
    $db = getDBConnection();
    $titulo = trim($_POST['titulo']);
    $fecha = $_POST['fecha'];
    $descripcion = trim($_POST['descripcion'] ?? '');
    
    try {
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            // Update
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE reuniones SET titulo = ?, fecha = ?, descripcion = ? WHERE id = ?");
            $stmt->execute([$titulo, $fecha, $descripcion, $id]);
        } else {
            // New
            $stmt = $db->prepare("INSERT INTO reuniones (titulo, fecha, descripcion) VALUES (?, ?, ?)");
            $stmt->execute([$titulo, $fecha, $descripcion]);
        }
    } catch (PDOException $e) {
        // Log or handle error
    }
}

header("Location: index.php");
exit;
