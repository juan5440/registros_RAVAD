<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';
require_once '../../includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$motivo = trim($_GET['motivo'] ?? 'Anulado desde el Registro General');
if ($motivo === '') { $motivo = 'Anulado desde el Registro General'; }

if ($id > 0) {
    $db = getDBConnection();
    try {
        $db->beginTransaction();

        $stmt = $db->prepare("SELECT fecha FROM movimientos WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            if (!soportaAnulacion($db)) {
                throw new Exception('Aplique primero database_migration_anulacion.sql para habilitar la anulación.');
            }
            // Anulación lógica: NO se elimina el registro ni se borra la factura
            $stmt_upd = $db->prepare("UPDATE movimientos SET anulado = 1, motivo_anulacion = ? WHERE id = ?");
            $stmt_upd->execute([mb_substr($motivo, 0, 255), $id]);

            // Recalcular saldos vigentes a partir de la fecha del movimiento
            recalculateSaldos($db, $row['fecha']);
        }

        $db->commit();
        header("Location: ../../index.php?success=" . urlencode('Registro anulado correctamente (se conservó en el historial)') . "&month=$month&year=$year");
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        header("Location: ../../index.php?error=" . urlencode($e->getMessage()) . "&month=$month&year=$year");
    }
} else {
    header("Location: ../../index.php?month=$month&year=$year");
}
