<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $fecha = $_POST['fecha'];
    $factura = $_POST['factura'];
    $detalle = $_POST['detalle'];
    $debe = (float)$_POST['debe'];
    $haber = (float)$_POST['haber'];
    $metodo_pago = $_POST['metodo_pago'] ?? 'Efectivo';
    
    $month = (int)$_POST['month_redirect'];
    $year = (int)$_POST['year_redirect'];

    $db = getDBConnection();

    try {
        $db->beginTransaction();

        // 1. Obtener la fecha anterior antes de la actualización
        $stmt_old = $db->prepare("SELECT fecha FROM movimientos WHERE id = ?");
        $stmt_old->execute([$id]);
        $old_fecha = $stmt_old->fetchColumn();

        if ($old_fecha === false) {
            throw new Exception("Registro no encontrado");
        }

        // 2. Actualizar el registro
        $stmt = $db->prepare("UPDATE movimientos SET fecha = ?, factura = ?, detalle = ?, debe = ?, haber = ?, metodo_pago = ? WHERE id = ?");
        $stmt->execute([$fecha, $factura, $detalle, $debe, $haber, $metodo_pago, $id]);

        // 3. Determinar la fecha mínima para iniciar el recálculo
        $start_date = ($old_fecha < $fecha) ? $old_fecha : $fecha;

        // 4. Recalcular saldos en cascada
        recalculateSaldos($db, $start_date);

        $db->commit();
        header("Location: ../../index.php?success=Registro actualizado correctamente&month=$month&year=$year");
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        header("Location: ../../index.php?error=" . urlencode($e->getMessage()) . "&month=$month&year=$year");
    }
}
?>
