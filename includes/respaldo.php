<?php
/**
 * Generación de respaldo completo del sistema RAVAD Ledger:
 * volcado SQL de todas las tablas + fotos de facturas, en un solo ZIP.
 */

require_once __DIR__ . '/functions.php';

function generarDumpSQL($db) {
    $tablas = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $sql  = "-- ============================================================\n";
    $sql .= "-- RESPALDO RAVAD LEDGER (Ríos de Agua Viva)\n";
    $sql .= "-- Generado: " . date('d/m/Y H:i:s') . "\n";
    $sql .= "-- Base de datos: registros_ravad\n";
    $sql .= "-- Para restaurar: importar este archivo en phpMyAdmin\n";
    $sql .= "-- ============================================================\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n";

    foreach ($tablas as $tabla) {
        $tabla = str_replace('`', '', $tabla);
        $create = $db->query("SHOW CREATE TABLE `" . $tabla . "`")->fetch(PDO::FETCH_ASSOC);
        if (!$create) continue;

        $sql .= "\n-- Tabla: `$tabla`\n";
        $sql .= "DROP TABLE IF EXISTS `" . $tabla . "`;\n";
        $sql .= $create['Create Table'] . ";\n";

        $filas = $db->query("SELECT * FROM `" . $tabla . "`")->fetchAll(PDO::FETCH_ASSOC);
        if (empty($filas)) continue;

        $columnas = array_keys($filas[0]);
        $lista_cols = implode(', ', array_map(function ($c) { return '`' . str_replace('`', '', $c) . '`'; }, $columnas));
        foreach ($filas as $fila) {
            $valores = array_map(function ($valor) use ($db) {
                return $valor === null ? 'NULL' : $db->quote((string)$valor);
            }, array_values($fila));
            $sql .= "INSERT INTO `" . $tabla . "` ($lista_cols) VALUES (" . implode(', ', $valores) . ");\n";
        }
    }

    $sql .= "\nSET FOREIGN_KEY_CHECKS = 1;\n";
    return $sql;
}

function generarZipRespaldo($db) {
    if (!class_exists('ZipArchive')) {
        throw new Exception('La extensión PHP ZipArchive no está habilitada.');
    }

    $sql = generarDumpSQL($db);
    $fecha = date('Y-m-d_His');
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'respaldo_ravad_' . bin2hex(random_bytes(6)) . '.zip';

    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new Exception('No se pudo crear el archivo de respaldo.');
    }

    $zip->addFromString('respaldo_base_datos.sql', $sql);
    $zip->addFromString('LEEME.txt',
        "RESPALDO RAVAD LEDGER - Ríos de Agua Viva\n"
        . "Fecha: " . date('d/m/Y H:i:s') . "\n\n"
        . "Contenido:\n"
        . "  - respaldo_base_datos.sql : todas las tablas y registros (incluye movimientos anulados).\n"
        . "  - facturas/               : fotos de facturas adjuntas.\n\n"
        . "Cómo restaurar:\n"
        . "  1. Abra http://localhost/phpmyadmin/\n"
        . "  2. Seleccione (o cree) la base de datos registros_ravad.\n"
        . "  3. Pestaña Importar -> elija respaldo_base_datos.sql -> Continuar.\n"
        . "  4. Copie el contenido de facturas/ a public/uploads/facturas/.\n"
    );

    $uploads = __DIR__ . '/../public/uploads/facturas';
    $cantidad_fotos = 0;
    if (is_dir($uploads)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile()) {
                $rel = substr($file->getPathname(), strlen($uploads) + 1);
                $zip->addFile($file->getPathname(), 'facturas/' . str_replace('\\', '/', $rel));
                $cantidad_fotos++;
            }
        }
    }
    $zip->close();

    return ['archivo' => $tmp, 'nombre' => 'Respaldo_RAVAD_' . $fecha . '.zip', 'fotos' => $cantidad_fotos];
}
