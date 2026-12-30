-- Database Schema for registros_RAVAD

CREATE DATABASE IF NOT EXISTS registros_ravad;
USE registros_ravad;

-- General Registry Table
CREATE TABLE IF NOT EXISTS movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    factura VARCHAR(50) DEFAULT NULL,
    detalle VARCHAR(255) NOT NULL,
    debe DECIMAL(10,2) DEFAULT 0.00,
    haber DECIMAL(10,2) DEFAULT 0.00,
    saldo DECIMAL(10,2) DEFAULT 0.00,
    origen VARCHAR(50) DEFAULT 'general',
    metodo_pago ENUM('Efectivo', 'Transferencia', 'Cheque', 'Tarjeta', 'Otros') DEFAULT 'Efectivo',
    foto_factura VARCHAR(255) DEFAULT NULL,
    anulado BOOLEAN DEFAULT FALSE,
    motivo_anulacion VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Personas Table
CREATE TABLE IF NOT EXISTS personas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Pro-Luz Contributions Table
CREATE TABLE IF NOT EXISTS pro_luz (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    persona_id INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    mes_correspondiente TINYINT NOT NULL,
    anio_correspondiente INT NOT NULL,
    procesado BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (persona_id) REFERENCES personas(id)
);

-- Users Table
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    ultimo_acceso DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default User (Username: admin / Password: admin)
-- The password is 'admin' hashed with PASSWORD_DEFAULT
INSERT INTO usuarios (username, password, nombre_completo) 
SELECT 'admin', '$2y$10$mC7pW0pY/B6v/F.z982OJuL.Zp0I5M6o0l.pS.1rR.Gj3i8.v.52', 'Administrador'
WHERE NOT EXISTS (SELECT 1 FROM usuarios WHERE username = 'admin');

-- New Tables for Attendance Module
-- Leaders Table
CREATE TABLE IF NOT EXISTS lideres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Meetings Table
CREATE TABLE IF NOT EXISTS reuniones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Attendance Table
CREATE TABLE IF NOT EXISTS asistencia_reuniones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reunion_id INT NOT NULL,
    lider_id INT NOT NULL,
    estado TINYINT NOT NULL DEFAULT 0, -- 0: Falta, 1: Asistió, 2: Justificado
    observaciones VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reunion_id) REFERENCES reuniones(id) ON DELETE CASCADE,
    FOREIGN KEY (lider_id) REFERENCES lideres(id) ON DELETE CASCADE
);

-- Inventario Table
CREATE TABLE IF NOT EXISTS inventario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    area VARCHAR(100) NOT NULL,
    codigo VARCHAR(50) DEFAULT NULL,
    n_item INT DEFAULT NULL,
    tipo VARCHAR(100) DEFAULT NULL,
    marca VARCHAR(100) DEFAULT NULL,
    modelo VARCHAR(100) DEFAULT NULL,
    numero_serie VARCHAR(100) DEFAULT NULL,
    descripcion VARCHAR(255) NOT NULL,
    categoria VARCHAR(100) DEFAULT NULL,
    cantidad VARCHAR(50) NOT NULL DEFAULT '1',
    estado VARCHAR(50) DEFAULT NULL,
    material VARCHAR(100) DEFAULT NULL,
    ubicacion VARCHAR(100) DEFAULT NULL,
    costo DECIMAL(10,2) DEFAULT NULL,
    valor VARCHAR(100) DEFAULT NULL,
    fecha_ingreso DATE DEFAULT NULL,
    fecha_compra VARCHAR(50) DEFAULT NULL,
    observaciones TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de precios de referencia por tipo de equipo y estado (para el área de El Salvador)
CREATE TABLE IF NOT EXISTS inventario_precios_referencia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_equipo VARCHAR(100) NOT NULL,
    estado VARCHAR(50) NOT NULL,
    precio_estimado DECIMAL(12,2) NOT NULL,
    descripcion_corta TEXT,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
