-- Migración: agregar campo metodo_pago a la tabla movimientos
-- Ejecutar una sola vez sobre la base de datos existente registros_ravad.

SET @col_metodo = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimientos' AND COLUMN_NAME = 'metodo_pago'
);
SET @sql_metodo = IF(
    @col_metodo = 0,
    'ALTER TABLE movimientos ADD COLUMN metodo_pago ENUM("Efectivo","Transferencia","Cheque","Tarjeta","Otros") DEFAULT "Efectivo"',
    'SELECT "El campo metodo_pago ya existe"'
);
PREPARE stmt_metodo FROM @sql_metodo;
EXECUTE stmt_metodo;
DEALLOCATE PREPARE stmt_metodo;
