<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

if ($id > 0) {
    $db = getDBConnection();
    try {
        $db->beginTransaction();

        $stmt = $db->prepare("SELECT fecha FROM movimientos WHERE id = ? AND anulado = 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $stmt_upd = $db->prepare("UPDATE movimientos SET anulado = 0, motivo_anulacion = NULL WHERE id = ?");
            $stmt_upd->execute([$id]);
            recalculateSaldos($db, $row['fecha']);
        }

        $db->commit();
        header("Location: ../../index.php?success=" . urlencode('Registro reactivado correctamente') . "&month=$month&year=$year");
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        header("Location: ../../index.php?error=" . urlencode($e->getMessage()) . "&month=$month&year=$year");
    }
} else {
    header("Location: ../../index.php?month=$month&year=$year");
}
