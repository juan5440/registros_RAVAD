-- Migración: anulación lógica de movimientos (no borrado físico)
-- Ejecutar una sola vez sobre la base de datos existente registros_ravad.

SET @col_anulado = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimientos' AND COLUMN_NAME = 'anulado'
);
SET @sql_anulado = IF(
    @col_anulado = 0,
    'ALTER TABLE movimientos ADD COLUMN anulado BOOLEAN DEFAULT FALSE',
    'SELECT ''La columna anulado ya existe'''
);
PREPARE stmt_anulado FROM @sql_anulado;
EXECUTE stmt_anulado;
DEALLOCATE PREPARE stmt_anulado;

SET @col_motivo = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'movimientos' AND COLUMN_NAME = 'motivo_anulacion'
);
SET @sql_motivo = IF(
    @col_motivo = 0,
    'ALTER TABLE movimientos ADD COLUMN motivo_anulacion VARCHAR(255) DEFAULT NULL',
    'SELECT ''La columna motivo_anulacion ya existe'''
);
PREPARE stmt_motivo FROM @sql_motivo;
EXECUTE stmt_motivo;
DEALLOCATE PREPARE stmt_motivo;
