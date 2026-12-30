<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit('Acceso denegado'); }
require_once '../../config/db.php';
require_once '../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha'];
    $factura = $_POST['factura'] ?? null;
    $detalle = $_POST['detalle'];
    $debe = (float)$_POST['debe'];
    $haber = (float)$_POST['haber'];
    $metodo_pago = $_POST['metodo_pago'] ?? 'Efectivo';

    $db = getDBConnection();

    try {
        // Start transaction
        $db->beginTransaction();

        // Calculate latest balance (excluyendo anulados)
        $cond_vig = soportaAnulacion($db) ? " WHERE anulado = 0" : "";
        $stmt = $db->query("SELECT saldo FROM movimientos $cond_vig ORDER BY fecha DESC, id DESC LIMIT 1");
        $last_saldo = (float)$stmt->fetchColumn() ?: 0;
        
        $new_saldo = $last_saldo + $debe - $haber;

        // Insert new record
        $stmt_insert = $db->prepare("INSERT INTO movimientos (fecha, factura, detalle, debe, haber, saldo, metodo_pago, origen) VALUES (?, ?, ?, ?, ?, ?, ?, 'general')");
        $stmt_insert->execute([$fecha, $factura, $detalle, $debe, $haber, $new_saldo, $metodo_pago]);

        // Recalculate saldos chronologically starting from the inserted date
        recalculateSaldos($db, $fecha);

        $db->commit();
        
        // Si es un egreso (haber > 0), avisar que no tiene foto adjunta aún
        $mensaje = "Registro guardado exitosamente";
        if ($haber > 0) {
            header("Location: ../../index.php?haber_egreso=1&success=" . urlencode($mensaje));
        } else {
            header("Location: ../../index.php?success=" . urlencode($mensaje));
        }
    } catch (Exception $e) {
        $db->rollBack();
        die("Error: " . $e->getMessage());
    }
}
?>
