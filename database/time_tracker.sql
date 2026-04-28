-- YONE Time Tracker - Database Setup Completo
-- ALUMNO: Joel Castillo Ramos
-- REPO: https://github.com/jcastilloRamos/0376-RA6PR1-CastilloRamosJoel
-- ENTORNO: Ubuntu LAMP | BD: time_tracker (root/"" localhost)

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS time_tracker
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE time_tracker;

-- ============================================
-- TABLA DE USUARIOS (400 empleados soportados)
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('empleado', 'admin') NOT NULL DEFAULT 'empleado',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA DE PROYECTOS
-- ============================================
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    expected_hours INT NOT NULL DEFAULT 0,
    status ENUM('activo', 'pausado', 'finalizado') NOT NULL DEFAULT 'activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA DE REGISTROS DE TIEMPO (entrada/salida)
-- ============================================
CREATE TABLE IF NOT EXISTS time_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    project_id INT NULL,
    entry_time DATETIME NOT NULL,
    exit_time DATETIME NULL,
    hours DECIMAL(5,2) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_entry_time (entry_time),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- DATOS DEMO - USUARIOS
-- ============================================
-- Contraseña por defecto: password (hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi)
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('empleado1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'empleado'),
('empleado2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'empleado');

-- ============================================
-- DATOS DEMO - PROYECTOS
-- ============================================
INSERT INTO projects (name, expected_hours, status) VALUES 
('Proyecto A', 100, 'activo'),
('Proyecto B', 200, 'activo');

-- ============================================
-- DATOS DEMO - REGISTROS DE TIEMPO (20 registros variados)
-- ============================================
-- Registros que cumplen (< 8h diarias)
INSERT INTO time_records (user_id, project_id, entry_time, exit_time, hours, notes) VALUES
(2, 1, '2024-01-15 08:00:00', '2024-01-15 17:00:00', 9.00, 'Jornada completa'),
(2, 1, '2024-01-16 08:30:00', '2024-01-16 17:30:00', 9.00, 'Jornada completa'),
(2, 2, '2024-01-17 09:00:00', '2024-01-17 18:00:00', 9.00, 'Jornada completa'),
(2, 1, '2024-01-18 08:00:00', '2024-01-18 16:00:00', 8.00, 'Jornada completa'),
(2, 2, '2024-01-19 08:00:00', '2024-01-19 17:00:00', 9.00, 'Jornada completa'),

-- Registros que incumplen (> 8h o entrada tarde)
(3, 1, '2024-01-15 10:00:00', '2024-01-15 19:00:00', 9.00, 'Entrada tarde - 10:00 AM'),
(3, 2, '2024-01-16 09:30:00', '2024-01-16 14:00:00', 4.50, 'Salida temprana - incumple 8h'),
(3, 1, '2024-01-17 11:00:00', '2024-01-17 18:00:00', 7.00, 'Entrada muy tarde - 11:00 AM'),
(3, 2, '2024-01-18 09:15:00', '2024-01-18 15:00:00', 5.75, 'Incumple horas diarias'),
(3, 1, '2024-01-19 10:30:00', '2024-01-19 17:30:00', 7.00, 'Entrada tarde'),

-- Más registros variados
(2, 2, '2024-01-22 08:00:00', '2024-01-22 17:00:00', 9.00, 'Semana 2 - día 1'),
(2, 1, '2024-01-23 08:00:00', '2024-01-23 18:00:00', 10.00, 'Hora extra'),
(2, 2, '2024-01-24 08:30:00', '2024-01-24 17:30:00', 9.00, 'Jornada normal'),
(3, 1, '2024-01-22 09:00:00', '2024-01-22 16:00:00', 7.00, 'Incumple ligeramente'),
(3, 2, '2024-01-23 10:00:00', '2024-01-23 17:00:00', 7.00, 'Entrada tarde'),

-- Registros sin proyecto asignado
(2, NULL, '2024-01-25 08:00:00', '2024-01-25 16:00:00', 8.00, 'Sin proyecto asignado'),
(3, NULL, '2024-01-25 09:30:00', '2024-01-25 15:30:00', 6.00, 'Sin proyecto - incumple'),

-- Registros activos (sin salida)
(2, 1, '2024-01-26 08:00:00', NULL, 0, 'Registro activo - trabajando'),

-- Fin de semana (opcional)
(2, 2, '2024-01-20 09:00:00', '2024-01-20 13:00:00', 4.00, 'Trabajo fin de semana'),
(3, 1, '2024-01-20 10:00:00', '2024-01-20 14:00:00', 4.00, 'Trabajo fin de semana');

-- ============================================
-- VISTAS ÚTILES PARA ADMINISTRACIÓN
-- ============================================

-- Vista: Resumen de horas por usuario
CREATE OR REPLACE VIEW v_user_hours_summary AS
SELECT 
    u.id,
    u.username,
    u.role,
    COALESCE(SUM(tr.hours), 0) as total_hours,
    COUNT(tr.id) as records_count,
    MAX(tr.entry_time) as last_record
FROM users u
LEFT JOIN time_records tr ON u.id = tr.user_id AND tr.exit_time IS NOT NULL
WHERE u.role = 'empleado'
GROUP BY u.id, u.username, u.role;

-- Vista: Alertas de incumplimiento (< 8h diarias o entrada > 9:00 AM)
CREATE OR REPLACE VIEW v_alerts_incumplimiento AS
SELECT 
    u.username,
    DATE(tr.entry_time) as fecha,
    TIME(tr.entry_time) as hora_entrada,
    tr.hours,
    CASE 
        WHEN HOUR(tr.entry_time) > 9 THEN 'Entrada tardía'
        WHEN tr.hours < 8 THEN 'Horas insuficientes'
        ELSE 'OK'
    END as tipo_incumplimiento
FROM users u
JOIN time_records tr ON u.id = tr.user_id
WHERE u.role = 'empleado' 
  AND tr.exit_time IS NOT NULL
  AND (HOUR(tr.entry_time) > 9 OR tr.hours < 8)
ORDER BY tr.entry_time DESC;

-- Vista: Horas por proyecto vs esperadas
CREATE OR REPLACE VIEW v_project_hours AS
SELECT 
    p.id,
    p.name,
    p.expected_hours,
    p.status,
    COALESCE(SUM(tr.hours), 0) as hours_spent,
    (COALESCE(SUM(tr.hours), 0) - p.expected_hours) as deviation,
    COUNT(DISTINCT tr.user_id) as workers_count
FROM projects p
LEFT JOIN time_records tr ON p.id = tr.project_id AND tr.exit_time IS NOT NULL
GROUP BY p.id, p.name, p.expected_hours, p.status;