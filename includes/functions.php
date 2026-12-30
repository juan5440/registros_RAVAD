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
 * Detecta si la tabla movimientos ya tiene la columna anulado (migración aplicada).
 */
function soportaAnulacion($db) {
    static $soporta = null;
    if ($soporta === null) {
        $stmt = $db->query("SHOW COLUMNS FROM movimientos LIKE 'anulado'");
        $soporta = $stmt->fetchColumn() !== false;
    }
    return $soporta;
}

/**
 * Recalcula los saldos de la tabla de movimientos contables en orden cronológico.
 * Permite optimizar el rendimiento especificando una fecha de inicio ($startDate).
 * Los movimientos anulados no afectan el saldo.
 */
function recalculateSaldos($db, $startDate = null) {
    $cond = soportaAnulacion($db) ? " AND anulado = 0" : "";
    $initial_saldo = 0.00;
    if ($startDate !== null) {
        // Obtener el saldo del último registro vigente previo a la fecha de inicio
        $stmt_prev = $db->prepare("SELECT saldo FROM movimientos WHERE fecha < ? $cond ORDER BY fecha DESC, id DESC LIMIT 1");
        $stmt_prev->execute([$startDate]);
        $res = $stmt_prev->fetchColumn();
        if ($res !== false) {
            $initial_saldo = (float)$res;
        }
        
        // Obtener todos los movimientos vigentes a partir de la fecha de inicio
        $stmt = $db->prepare("SELECT id, debe, haber, saldo FROM movimientos WHERE fecha >= ? $cond ORDER BY fecha ASC, id ASC");
        $stmt->execute([$startDate]);
    } else {
        // Recalcular todo desde el principio si no se provee fecha de inicio
        $stmt = $db->query("SELECT id, debe, haber, saldo FROM movimientos WHERE 1=1 $cond ORDER BY fecha ASC, id ASC");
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
