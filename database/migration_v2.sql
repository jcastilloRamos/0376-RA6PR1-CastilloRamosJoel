-- ================================================
-- MIGRACIÓN v2 - NUEVOS CAMPOS PARA EMPLEADOS
-- ================================================

-- Agregar nuevos campos a la tabla users
ALTER TABLE users ADD COLUMN first_name VARCHAR(100) NULL AFTER username;
ALTER TABLE users ADD COLUMN last_name VARCHAR(100) NULL AFTER first_name;
ALTER TABLE users ADD COLUMN department VARCHAR(100) NULL AFTER role;
ALTER TABLE users ADD COLUMN position VARCHAR(100) NULL AFTER department;
ALTER TABLE users ADD COLUMN phone VARCHAR(20) NULL AFTER position;
ALTER TABLE users ADD COLUMN emergency_contact VARCHAR(100) NULL AFTER phone;
ALTER TABLE users ADD COLUMN address TEXT NULL AFTER emergency_contact;
ALTER TABLE users ADD COLUMN bio TEXT NULL AFTER address;
ALTER TABLE users ADD COLUMN avatar_color VARCHAR(7) DEFAULT '#ff1744' AFTER bio;
ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive', 'on_leave') DEFAULT 'active' AFTER avatar_color;
ALTER TABLE users ADD COLUMN last_login DATETIME NULL AFTER status;

-- Crear tabla de incidentes
CREATE TABLE IF NOT EXISTS incidents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('late_arrival', 'missing_punch', 'schedule_correction', 'other') NOT NULL,
    description TEXT NOT NULL,
    affected_date DATE NOT NULL,
    status ENUM('pending', 'review', 'resolved', 'rejected') DEFAULT 'pending',
    admin_note TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Crear tabla de descansos
CREATE TABLE IF NOT EXISTS breaks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    time_record_id INT NOT NULL,
    type ENUM('lunch', 'coffee', 'personal', 'other') NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NULL,
    duration DECIMAL(5,2) NULL COMMENT 'Duración en horas',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (time_record_id) REFERENCES time_records(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Índices para optimización
CREATE INDEX idx_incidents_user_id ON incidents(user_id);
CREATE INDEX idx_incidents_status ON incidents(status);
CREATE INDEX idx_breaks_time_record_id ON breaks(time_record_id);