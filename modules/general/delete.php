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

        // 1. Obtener la fecha y la foto de factura antes de eliminar
        $stmt = $db->prepare("SELECT fecha, foto_factura FROM movimientos WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $fecha_eliminada = $row['fecha'];
            $foto_factura = $row['foto_factura'];

            if (!empty($foto_factura)) {
                $file_path = "../../public/uploads/facturas/" . $foto_factura;
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }

            // 2. Eliminar el movimiento
            $stmt_del = $db->prepare("DELETE FROM movimientos WHERE id = ?");
            $stmt_del->execute([$id]);

            // 3. Recalcular saldos contables a partir del elemento eliminado
            recalculateSaldos($db, $fecha_eliminada);
        }

        $db->commit();
        header("Location: ../../index.php?success=Registro y archivo eliminados correctamente&month=$month&year=$year");
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        header("Location: ../../index.php?error=" . urlencode($e->getMessage()) . "&month=$month&year=$year");
    }
} else {
    header("Location: ../../index.php?month=$month&year=$year");
}
?>
