-- Migración: agregar tabla de precios de referencia para inventario
-- Ejecutar una sola vez sobre la base de datos existente registros_ravad.

SET @tabla_existe = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inventario_precios_referencia'
);
SET @sql = IF(
    @tabla_existe = 0,
    '
-- Tabla de precios de referencia por tipo de equipo y estado
CREATE TABLE IF NOT EXISTS inventario_precios_referencia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_equipo VARCHAR(100) NOT NULL,
    estado VARCHAR(50) NOT NULL,
    precio_estimado DECIMAL(12,2) NOT NULL,
    descripcion_corta TEXT,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Precios estimados para el área de El Salvador (enero 2026)
-- Equipos de Sonido
INSERT INTO inventario_precios_referencia (tipo_equipo, estado, precio_estimado, descripcion_corta) VALUES
("Micrófono", "Bueno", 150.00, "Micrófono dinámico para sermones"),
("Micrófono", "Regular", 80.00, "Micrófono con algún daño estético"),
("Micrófono", "Malo", 30.00, "Micrófono en malas condiciones"),
("Consola de mezclas", "Bueno", 800.00, "Consola digital 16 canales"),
("Consola de mezclas", "Regular", 450.00, "Consola con some fallas de faders"),
("Consola de mezclas", "Malo", 200.00, "Consola con fallas mayores"),
("Altavoz (speaker)", "Bueno", 300.00, "Altavoz pasivo 12\""),
("Altavoz (speaker)", "Regular", 180.00, "Altavoz con rasgado en el cono"),
("Altavoz (speaker)", "Malo", 70.00, "Altavoz en malas condiciones"),
("Auriculares", "Bueno", 50.00, "Auriculares de estudio"),
("Auriculares", "Regular", 25.00, "Auriculares con cable dañado"),
("Auriculares", "Malo", 10.00, "Auriculares inservibles"),
("Cable XLR", "Bueno", 15.00, "Cable XLR de 5 metros"),
("Cable XLR", "Regular", 8.00, "Cable XLR con alguna rotura"),
("Cable XLR", "Malo", 3.00, "Cable inutilizable"),

-- Equipos de Inmueble Iglesia
("Proyector", "Bueno", 600.00, "Proyector de alta resolución"),
("Proyector", "Regular", 350.00, "Proyector con vida de lámpara media"),
("Proyector", "Malo", 150.00, "Proyector con lámpara quemada"),

-- Equipos de Cocina
("Horno eléctrico", "Bueno", 250.00, "Horno eléctrico doméstico"),
("Horno eléctrico", "Regular", 150.00, "Horno con alguna función dañada"),
("Horno eléctrico", "Malo", 70.00, "Horno en malas condiciones"),
("Licuadora", "Bueno", 80.00, "Licuadora en buen estado"),
("Licuadora", "Regular", 45.00, "Licuadora con vaso agrietado"),
("Licuadora", "Malo", 20.00, "Licuadora sin funciones"),

-- Equipos de Mantelería
("Juego de manteles", "Bueno", 60.00, "Juego completo de 6 piezas"),
("Juego de manteles", "Regular", 35.00, "Manteles con manchas o desgaste"),
("Juego de manteles", "Malo", 15.00, "Manteles muy deteriorados"),

("Candelabro", "Bueno", 120.00, "Candelabro de iglesia en buen estado"),
("Candelabro", "Regular", 70.00, "Candelabro con algunas piezas faltantes"),
("Candelabro", "Malo", 30.00, "Candelabro en malas condiciones");

-- Crear vista para consulta rápida de precios
CREATE VIEW vista_inventario_precios AS
SELECT
    i.id,
    i.tipo,
    i.estado,
    ip.precio_estimado,
    ip.descripcion_corta
FROM inventario i
LEFT JOIN inventario_precios_referencia ip ON i.tipo = ip.tipo_equipo AND i.estado = ip.estado;
'
,
    'La tabla inventario_precios_referencia ya existe'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;