CREATE DATABASE IF NOT EXISTS tarea_php CHARACTER SET utf8mb4;
USE tarea_php;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    nombre_completo VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    tipo ENUM('admin','socio','normal') NOT NULL DEFAULT 'normal'
);

INSERT INTO usuarios (login, nombre_completo, password, tipo)
VALUES ('admin', 'Administrador', 'Introduce_Contraseña_Aquí', 'admin');