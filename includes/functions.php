<?php
// Global helper functions

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

function getMonthName($monthNum) {
    $months = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
    return $months[$monthNum] ?? 'Desconocido';
}

/**
 * Recalcula los saldos de la tabla de movimientos contables en orden cronológico.
 * Permite optimizar el rendimiento especificando una fecha de inicio ($startDate).
 */
function recalculateSaldos($db, $startDate = null) {
    $initial_saldo = 0.00;
    if ($startDate !== null) {
        // Obtener el saldo del último registro previo a la fecha de inicio
        $stmt_prev = $db->prepare("SELECT saldo FROM movimientos WHERE fecha < ? ORDER BY fecha DESC, id DESC LIMIT 1");
        $stmt_prev->execute([$startDate]);
        $res = $stmt_prev->fetchColumn();
        if ($res !== false) {
            $initial_saldo = (float)$res;
        }
        
        // Obtener todos los movimientos a partir de la fecha de inicio
        $stmt = $db->prepare("SELECT id, debe, haber, saldo FROM movimientos WHERE fecha >= ? ORDER BY fecha ASC, id ASC");
        $stmt->execute([$startDate]);
    } else {
        // Recalcular todo desde el principio si no se provee fecha de inicio
        $stmt = $db->query("SELECT id, debe, haber, saldo FROM movimientos ORDER BY fecha ASC, id ASC");
    }
    
    $movimientos = $stmt->fetchAll();
    
    $running_balance = $initial_saldo;
    $stmt_update = $db->prepare("UPDATE movimientos SET saldo = ? WHERE id = ?");
    
    foreach ($movimientos as $row) {
        $debe = (float)$row['debe'];
        $haber = (float)$row['haber'];
        $running_balance = $running_balance + $debe - $haber;
        
        // Solo actualiza la base de datos si el saldo actual difiere del recalculado
        if (abs((float)$row['saldo'] - $running_balance) > 0.001) {
            $stmt_update->execute([$running_balance, $row['id']]);
        }
    }
}
?>
