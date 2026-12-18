-- ============================================================================
-- Sistema de Gestión de Recetas e Ingredientes
-- Asignatura: Aplicaciones Web - Ingeniería de Software (UNIANDES)
-- Motor: MySQL 5.7+ / 8.x (InnoDB, UTF-8)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS gestion_recetas
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gestion_recetas;

DROP TABLE IF EXISTS Receta_Ingredientes;
DROP TABLE IF EXISTS Ingredientes;
DROP TABLE IF EXISTS Recetas;

-- ----------------------------------------------------------------------------
-- Tabla 1: Recetas
-- ----------------------------------------------------------------------------
CREATE TABLE Recetas (
    receta_id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre             VARCHAR(120) NOT NULL,
    descripcion        TEXT NOT NULL,
    tiempo_preparacion INT NOT NULL COMMENT 'Tiempo en minutos',
    dificultad         ENUM('Fácil', 'Media', 'Difícil') NOT NULL DEFAULT 'Media',
    creado_en          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla 2: Ingredientes
-- ----------------------------------------------------------------------------
CREATE TABLE Ingredientes (
    ingrediente_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(100) NOT NULL,
    cantidad       DECIMAL(10,2) NOT NULL DEFAULT 1.00 COMMENT 'Cantidad base de referencia',
    unidad         VARCHAR(30) NOT NULL COMMENT 'Unidad de medida (g, ml, unidad, taza, etc.)',
    calorias       DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Calorías por la cantidad base',
    creado_en      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_ingrediente_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabla 3: Receta_Ingredientes (Relación Muchos a Muchos N:M)
-- ----------------------------------------------------------------------------
CREATE TABLE Receta_Ingredientes (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    receta_id      INT NOT NULL,
    ingrediente_id INT NOT NULL,
    cantidad_usada DECIMAL(10,2) NOT NULL COMMENT 'Cantidad utilizada en esta receta',
    unidad_usada   VARCHAR(30) NOT NULL,
    notas          VARCHAR(150) DEFAULT NULL,
    CONSTRAINT uq_receta_ingrediente UNIQUE (receta_id, ingrediente_id),
    CONSTRAINT fk_ri_receta
        FOREIGN KEY (receta_id) REFERENCES Recetas(receta_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_ri_ingrediente
        FOREIGN KEY (ingrediente_id) REFERENCES Ingredientes(ingrediente_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Datos iniciales de prueba
-- ----------------------------------------------------------------------------
INSERT INTO Recetas (nombre, descripcion, tiempo_preparacion, dificultad) VALUES
('Locro de Papa', 'Sopa tradicional ecuatoriana a base de papas cremosas, queso fresco, leche y aguacate.', 45, 'Fácil'),
('Seco de Pollo', 'Estofado ecuatoriano de pollo cocinado a fuego lento con naranjilla, cebolla, pimiento y especias.', 60, 'Media'),
('Ceviche de Camarón', 'Camarones cocidos marinados en jugo de limón, naranja, tomate, cebolla paiteña y cilantro.', 35, 'Fácil');

INSERT INTO Ingredientes (nombre, cantidad, unidad, calorias) VALUES
('Papa chola', 100.00, 'g', 77.00),
('Queso fresco', 100.00, 'g', 264.00),
('Leche entera', 100.00, 'ml', 61.00),
('Aguacate', 1.00, 'unidad', 240.00),
('Pechuga de pollo', 100.00, 'g', 165.00),
('Cebolla paiteña', 100.00, 'g', 40.00),
('Tomate riñón', 100.00, 'g', 18.00),
('Camarón fresco', 100.00, 'g', 99.00),
('Jugo de limón', 100.00, 'ml', 22.00),
('Cilantro fresco', 10.00, 'g', 2.30);

INSERT INTO Receta_Ingredientes (receta_id, ingrediente_id, cantidad_usada, unidad_usada, notas) VALUES
(1, 1, 500.00, 'g', 'Peladas y cortadas en cubos'),
(1, 2, 150.00, 'g', 'Desmenuzado al final'),
(1, 3, 250.00, 'ml', 'Agregar tibia'),
(1, 4, 1.00, 'unidad', 'En rodajas para servir'),
(1, 6, 80.00, 'g', 'Picada fina para el refrito'),
(2, 5, 600.00, 'g', 'En presas limpias'),
(2, 6, 120.00, 'g', 'En juliana'),
(2, 7, 150.00, 'g', 'Licuado para el guiso'),
(2, 10, 15.00, 'g', 'Picado al final'),
(3, 8, 400.00, 'g', 'Limpiados y cocidos 3 minutos'),
(3, 6, 100.00, 'g', 'Cortada en pluma y curtida'),
(3, 7, 150.00, 'g', 'En cubos pequeños sin semillas'),
(3, 9, 120.00, 'ml', 'Recién exprimido'),
(3, 10, 10.00, 'g', 'Finamente picado');
