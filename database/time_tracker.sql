-- YONE Time Tracker - Database Setup
-- Base de datos: time_tracker
-- Usuario: root / Contraseña: (vacía)

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS time_tracker
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE time_tracker;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('empleado', 'admin') NOT NULL DEFAULT 'empleado',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de proyectos
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    expected_hours INT NOT NULL DEFAULT 40,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de registros de tiempo
CREATE TABLE IF NOT EXISTS time_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    project_id INT NULL,
    entry_time DATETIME NOT NULL,
    exit_time DATETIME NULL,
    hours DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_entry_time (entry_time),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar usuario administrador por defecto
-- Contraseña: admin123 (hasheada con password_hash de PHP)
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$jrCE4F8zXBR5JeL.5QY1y.cJ4qKu8FkIoBVncyeCMNT4OdA4LzXVe', 'admin')
ON DUPLICATE KEY UPDATE username = username;

-- Insertar algunos proyectos de ejemplo
INSERT INTO projects (name, expected_hours) VALUES 
('Desarrollo Web', 40),
('Diseño UI/UX', 20),
('Mantenimiento', 10)
ON DUPLICATE KEY UPDATE name = name;