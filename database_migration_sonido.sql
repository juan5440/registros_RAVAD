-- ====================================================================
-- Script de Migración e Integración de Inventario - Sección Sonido
-- Templo Cristiano Ríos de Agua Viva El Mojón
-- Fecha: 2026-11-07
-- ====================================================================

USE registros_ravad;

-- 1. Asegurar nuevas columnas en la tabla inventario
ALTER TABLE `inventario`
  ADD COLUMN IF NOT EXISTS `n_item` INT DEFAULT NULL AFTER `codigo`,
  ADD COLUMN IF NOT EXISTS `tipo` VARCHAR(100) DEFAULT NULL AFTER `n_item`,
  ADD COLUMN IF NOT EXISTS `marca` VARCHAR(100) DEFAULT NULL AFTER `tipo`,
  ADD COLUMN IF NOT EXISTS `modelo` VARCHAR(100) DEFAULT NULL AFTER `marca`,
  ADD COLUMN IF NOT EXISTS `numero_serie` VARCHAR(100) DEFAULT NULL AFTER `modelo`,
  ADD COLUMN IF NOT EXISTS `valor` VARCHAR(100) DEFAULT NULL AFTER `costo`,
  ADD COLUMN IF NOT EXISTS `fecha_compra` VARCHAR(50) DEFAULT NULL AFTER `fecha_ingreso`,
  MODIFY COLUMN `cantidad` VARCHAR(50) NOT NULL DEFAULT '1';

-- 2. Limpiar registros previos de Sonido si existen para evitar duplicados
DELETE FROM `inventario` WHERE `area` = 'Sonido';

-- 3. Inserción de los bienes y equipos del Staff de Sonido
INSERT INTO `inventario` (
  `area`, `codigo`, `n_item`, `tipo`, `marca`, `modelo`, `numero_serie`, 
  `descripcion`, `categoria`, `cantidad`, `estado`, `material`, `ubicacion`, 
  `costo`, `valor`, `fecha_ingreso`, `fecha_compra`, `observaciones`
) VALUES
('Sonido', 'INS-Guitarra-001', 1, 'Guitarra', 'Fender', 'STRATOCASTER', 'MN6231725', 'Guitarra Fender STRATOCASTER', 'INS', '1', 'Regular', NULL, 'Templo', NULL, 'Donacion', '2026-04-22', 'N/a', 'Tiene mala la entrada del plug de 1/4.'),
('Sonido', 'INS-Bateria-002', 2, 'Bateria', 'PDP', 'centter stage', NULL, 'Bateria PDP centter stage', 'INS', '1', 'Bueno', NULL, 'Templo', 780.00, '780', '2026-04-22', 'N/a', NULL),
('Sonido', 'INS-Bajo Electrico-003', 3, 'Bajo Electrico', 'Fender', 'Dina-bass', '2875344', 'Bajo Electrico Fender Dina-bass', 'INS', '1', 'Regular', NULL, 'Templo', NULL, 'Donacion', '2026-04-22', 'N/a', 'El mastil esta pando'),
('Sonido', 'INS-Gui Acustica-004', 4, 'Gui Acustica', 'Fender', NULL, NULL, 'Gui Acustica Fender', 'INS', '1', 'Regular', NULL, 'Templo', 500.00, '500', '2026-04-22', 'N/a', 'El sistema de amplificacion esta dañado'),
('Sonido', 'INS-Bajo Acustico-005', 5, 'Bajo Acustico', 'hernan melgar', 'Acustico', NULL, 'Bajo Acustico hernan melgar Acustico', 'INS', '1', 'Regular', NULL, 'Templo', 40.00, '40', '2026-04-22', 'N/a', NULL),
('Sonido', 'INS-Biguela-006', 6, 'Biguela', 'max piche', 'Acustico', NULL, 'Biguela max piche Acustico', 'INS', '1', 'Regular', NULL, 'Templo', 25.00, '25', '2026-04-22', 'N/a', 'Falta la cuerda tercera'),
('Sonido', 'INS-Teclado Electrico-007', 7, 'Teclado Electrico', 'Yamaha', 'bsr e373', 'YBDJ03217', 'Teclado Electrico Yamaha bsr e373', 'INS', '1', 'Bueno', NULL, 'Templo', 325.00, '325', '2026-04-22', 'N/a', NULL),
('Sonido', 'INS-Guiro-008', 8, 'Guiro', NULL, NULL, NULL, 'Guiro', 'INS', '1', 'Bueno', NULL, 'Templo', NULL, 'Donacion', '2026-04-22', 'N/a', NULL),
('Sonido', 'AUD-mixer ampl  -009', 9, 'mixer ampl', 'Soundtrack', NULL, NULL, 'mixer ampl Soundtrack', 'AUD', '1', 'Bueno', NULL, 'Templo', 560.00, '560', '2026-04-22', 'N/a', NULL),
('Sonido', 'AUD-cons diguital -010', 10, 'cons diguital', 'Souncraff', 'UI16', 'SM503114021595', 'cons diguital Souncraff UI16', 'AUD', '1', 'Bueno', NULL, 'Templo', 602.65, '602.65', '2026-04-22', 'N/a', NULL),
('Sonido', 'AUD-power-011', 11, 'power', 'Soundtrack', 'stp2000n', NULL, 'power Soundtrack stp2000n', 'AUD', '1', 'Bueno', NULL, 'Templo', 600.00, '600', '2026-04-22', 'N/a', NULL),
('Sonido', 'AUD-com bajo-012', 12, 'com bajo', 'Fender', 'RUMBLE25', 'ICTD22703900', 'com bajo Fender RUMBLE25', 'AUD', '1', 'Bueno', NULL, 'Templo', 215.00, '215', '2026-04-22', 'N/a', NULL),
('Sonido', 'AUD-bocina ampli.-013', 13, 'bocina ampli.', 'Durabrand', '2231', NULL, 'bocina ampli. Durabrand 2231', 'AUD', '1', 'Malo', NULL, 'Templo', NULL, 'Donacion', '2026-04-22', 'N/a', 'Se arruino la fuente no da sonido'),
('Sonido', 'ACC-Caja Directa-014', 14, 'Caja Directa', 'xcalibur', 'XDB-01', NULL, 'Caja Directa xcalibur XDB-01', 'ACC', '1', 'Regular', NULL, 'Templo', 25.00, '25', '2026-04-22', 'N/a', 'Tiene un falso pero no afecta'),
('Sonido', 'ACC-micro -inalam-013', 13, 'micro -inalam', 'sounDTRACK', 'STTW27', '700', 'micro -inalam sounDTRACK STTW27', 'ACC', '2', 'Regular', NULL, 'Templo', 85.00, '85', '2026-04-22', 'N/a', '1 Microfono tiene un problema en el boton pero esta funcional'),
('Sonido', 'ACC-microfono-014', 14, 'microfono', 'shure', NULL, NULL, 'microfono shure', 'ACC', '1', 'Bueno', NULL, 'Templo', 85.00, '85', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-microfono-015', 15, 'microfono', 'shure', 'PGA58', '2CF19335753', 'microfono shure PGA58', 'ACC', '1', 'Bueno', NULL, 'Templo', 79.95, '79.95', '2026-04-22', 'N/a', NULL),
('Sonido', 'AUD-torre 15 pulg-016', 16, 'torre 15 pulg', 'Peavey', 'PV2015', '221029810', 'torre 15 pulg Peavey PV2015', 'AUD', '2', 'Bueno', NULL, 'Templo', 711.00, '711', '2026-04-22', 'N/a', NULL),
('Sonido', 'AUD-bocinas Pasivas-017', 17, 'bocinas Pasivas', 'JBL', 'JRX100', 'P0367258493', 'bocinas Pasivas JBL JRX100', 'AUD', '2', 'Regular', NULL, 'Templo', 600.00, '600', '2026-04-22', 'N/a', 'El twuiter esta malo y se quemo una'),
('Sonido', 'AUD-bocinas Pasivas-018', 18, 'bocinas Pasivas', 'Echisas', NULL, NULL, 'bocinas Pasivas Echisas', 'AUD', '2', 'Malo', NULL, 'Templo', 180.00, '180', '2026-04-22', 'N/a', 'E twuiter esta malo y se quemo una'),
('Sonido', 'AUD-bocinas Pasivas-019', 19, 'bocinas Pasivas', 'Echisas 2', NULL, NULL, 'bocinas Pasivas Echisas 2', 'AUD', '2', 'Malo', NULL, 'Aula EBD', NULL, '', '2026-04-22', 'N/a', 'Estan quemadas las menbranas y los cajones ya no funcionan'),
('Sonido', 'ACC-pedestal Teclado-020', 20, 'pedestal Teclado', 'on stage stand', NULL, NULL, 'pedestal Teclado on stage stand', 'ACC', '1', 'Bueno', NULL, 'Templo', NULL, 'Donacion', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Rack de Metalcon-021', 21, 'Rack de Metalcon', 'metal', NULL, NULL, 'Rack de Metalcon metal', 'ACC', '1', 'Bueno', NULL, 'Templo', NULL, 'Donacion', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Rack P Guitarra-022', 22, 'Rack P Guitarra', 'SKY', NULL, NULL, 'Rack P Guitarra SKY', 'ACC', '1', 'Bueno', NULL, 'Templo', 40.00, '40', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Pedestal Micro-023', 23, 'Pedestal Micro', 'ACCONTA STANDS', NULL, NULL, 'Pedestal Micro ACCONTA STANDS', 'ACC', '1', 'Bueno', NULL, 'Templo', 20.00, '20', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Regulador de volt-024', 24, 'Regulador de volt', 'centra', 'centra rplus1200', NULL, 'Regulador de volt centra centra rplus1200', 'ACC', '1', 'Bueno', NULL, 'Templo', 25.00, '25', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Microfono inalam-025', 25, 'Microfono inalam', 'TEMU', 'LMXJVS', NULL, 'Microfono inalam TEMU LMXJVS', 'ACC', '2', 'Bueno', NULL, 'Templo', 30.00, '30', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Cable xlr microf-026', 26, 'Cable xlr microf', 'prolock', NULL, NULL, 'Cable xlr microf prolock', 'ACC', '3', 'Bueno', NULL, 'Templo', 24.00, '24', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Cable xlr bocina 1/4-027', 27, 'Cable xlr bocina 1/4', 'voyz', NULL, NULL, 'Cable xlr bocina 1/4 voyz', 'ACC', '2', 'Bueno', NULL, 'Templo', 31.20, '31.2', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Cable dulepx a canon-028', 28, 'Cable dulepx a canon', 'rojo nenro', NULL, NULL, 'Cable dulepx a canon rojo nenro', 'ACC', '2', 'Regular', NULL, 'Templo', 5.00, '5', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-cable de 1/4 a 1/4-029', 29, 'cable de 1/4 a 1/4', 'negros plateada', NULL, NULL, 'cable de 1/4 a 1/4 negros plateada', 'ACC', '2', 'Regular', NULL, 'Templo', 20.00, '20', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-cable de 1/4 a 1/4-030', 30, 'cable de 1/4 a 1/4', 'negros plateada', NULL, NULL, 'cable de 1/4 a 1/4 negros plateada', 'ACC', '2', 'Malo', NULL, 'Templo', 0.00, '0', '2026-04-22', 'N/a', 'No sirven'),
('Sonido', 'ACC-micro economico-031', 31, 'micro economico', 'negro', NULL, NULL, 'micro economico negro', 'ACC', '2', 'Bueno', NULL, 'Templo', 20.00, '20', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-cable canon ampli-032', 32, 'cable canon ampli', 'negro', NULL, NULL, 'cable canon ampli negro', 'ACC', '4', 'Bueno', NULL, 'Templo', 35.00, '35', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Cuerdas metalicas-033', 33, 'Cuerdas metalicas', 'alice', NULL, NULL, 'Cuerdas metalicas alice', 'ACC', '8', 'Bueno', NULL, 'Templo', 9.00, '9', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-cuerdas varidas-034', 34, 'cuerdas varidas', NULL, NULL, NULL, 'cuerdas varidas', 'ACC', '8', 'Bueno', NULL, 'Templo', NULL, '', '2026-04-22', 'N/a', 'Numeros 5,6,6,9,32,24,16,42'),
('Sonido', 'ACC-proyector-035', 35, 'proyector', 'epson', NULL, NULL, 'proyector epson', 'ACC', '1', 'Regular', NULL, 'Templo', 125.00, '125', '2026-04-22', 'N/a', 'CON CBLE ALIMENTACION Y CABLE VGA'),
('Sonido', 'INS-PANDERO-036', 36, 'PANDERO', 'Negro', NULL, NULL, 'PANDERO Negro', 'INS', '2', 'Bueno', NULL, 'Templo', 25.00, '25', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Cable duplex-037', 37, 'Cable duplex', 'rocket', NULL, NULL, 'Cable duplex rocket', 'ACC', '10m', 'Bueno', NULL, 'Templo', 15.00, '15', '2026-04-22', 'N/a', NULL),
('Sonido', 'INS-cincerro metal -038', 38, 'cincerro metal', 'negro', NULL, NULL, 'cincerro metal negro', 'INS', '1', 'Bueno', NULL, 'Templo', NULL, 'Donacion', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-banco -039', 39, 'banco', 'peavey', NULL, NULL, 'banco peavey', 'ACC', '1', 'Bueno', NULL, 'Templo', 10.00, '10', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC- bluetooth-040', 40, 'bluetooth', 'TEMU', NULL, NULL, 'bluetooth TEMU', 'ACC', '1', 'Bueno', NULL, 'Templo', 4.00, '4', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-aux de 3,5 a 1/4-041', 41, 'aux de 3,5 a 1/4', 'TEMU', NULL, NULL, 'aux de 3,5 a 1/4 TEMU', 'ACC', '1', 'Bueno', NULL, 'Templo', 4.00, '4', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Espiga de 1/4 a 1/4-042', 42, 'Espiga de 1/4 a 1/4', NULL, NULL, NULL, 'Espiga de 1/4 a 1/4', 'ACC', '1', 'Bueno', NULL, 'Templo', 5.00, '5', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-aux de 1/4 a 3.5-043', 43, 'aux de 1/4 a 3.5', NULL, NULL, NULL, 'aux de 1/4 a 3.5', 'ACC', '1', 'Bueno', NULL, 'Templo', 1.75, '1.75', '2026-04-22', 'N/a', NULL),
('Sonido', 'ACC-Cargador reciko-044', 44, 'Cargador reciko', NULL, NULL, NULL, 'Cargador reciko', 'ACC', '1', 'Regular', NULL, 'Templo', 10.00, '10', '2026-04-22', 'N/a', 'Con dos pares de baterias recargables y su cubo'),
('Sonido', 'ACC-pedastal JBL-045', 45, 'pedastal JBL', NULL, NULL, NULL, 'pedastal JBL', 'ACC', '2', 'Regular', NULL, 'Aula EBD', 135.00, '135', '2026-04-22', 'N/a', 'Un pedestal esta malo de un seguro'),
('Sonido', 'INS-requinto alice-046', 46, 'requinto alice', NULL, NULL, NULL, 'requinto alice', 'INS', '1', 'Regular', NULL, 'Aula EBD', 100.00, '100', '2026-04-22', 'N/a', 'le falta la tuerca de seguro');
