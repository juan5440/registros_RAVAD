<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reunion_id']) && isset($_POST['status'])) {
    $db = getDBConnection();
    $reunion_id = (int)$_POST['reunion_id'];
    $statuses = $_POST['status']; // Array of leader_id => status
    $obs = $_POST['obs'] ?? []; // Array of leader_id => observations

    try {
        $db->beginTransaction();

        foreach ($statuses as $lider_id => $estado) {
            $lider_id = (int)$lider_id;
            $estado = (int)$estado;
            $observation = trim($obs[$lider_id] ?? '');

            // Check if record exists
            $stmt_check = $db->prepare("SELECT id FROM asistencia_reuniones WHERE reunion_id = ? AND lider_id = ?");
            $stmt_check->execute([$reunion_id, $lider_id]);
            $existing = $stmt_check->fetch();

            if ($existing) {
                // Update
                $stmt_upd = $db->prepare("UPDATE asistencia_reuniones SET estado = ?, observaciones = ? WHERE id = ?");
                $stmt_upd->execute([$estado, $observation, $existing['id']]);
            } else {
                // Insert
                $stmt_ins = $db->prepare("INSERT INTO asistencia_reuniones (reunion_id, lider_id, estado, observaciones) VALUES (?, ?, ?, ?)");
                $stmt_ins->execute([$reunion_id, $lider_id, $estado, $observation]);
            }
        }

        $db->commit();
    } catch (PDOException $e) {
        $db->rollBack();
        // Log error
    }
}

header("Location: index.php");
exit;
