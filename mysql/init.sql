-- Archivo: mysql/init.sql
-- Garantizar la codificación UTF-8 desde la carga inicial de datos
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

CREATE DATABASE IF NOT EXISTS tienda_db CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE tienda_db;

CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;

INSERT INTO productos (nombre, precio, stock) VALUES
('Portátil Lenovo ThinkPad', 899.99, 15),
('Monitor Dell 27" 4K', 349.50, 20),
('Teclado Mecánico RGB', 79.90, 45),
('Ratón Inalámbrico Ergonómico', 35.00, 60),
('Disco Duro SSD NVMe 1TB', 95.00, 30),
('Auriculares Cancelación Ruido', 149.00, 25),
('Impresora Multifunción Láser', 210.00, 10);
