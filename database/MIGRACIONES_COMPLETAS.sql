-- ============================================
-- SCRIPT DE MIGRACIÓN COMPLETO
-- Ejecutar este script si ya tiene una base de datos existente
-- ============================================

USE autoeval_tecuct;

-- ============================================
-- 1. Agregar tipo admin_supremo al ENUM de usuarios
-- ============================================
ALTER TABLE usuarios MODIFY COLUMN tipo ENUM('estudiante', 'docente', 'admin', 'admin_supremo') NOT NULL;

-- ============================================
-- 2. Crear tabla de relación docentes-carreras (muchos a muchos)
-- ============================================
CREATE TABLE IF NOT EXISTS docentes_carreras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    docente_id INT NOT NULL,
    carrera_id INT NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (docente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (carrera_id) REFERENCES carreras(id) ON DELETE CASCADE,
    UNIQUE KEY unique_docente_carrera (docente_id, carrera_id),
    INDEX idx_docente (docente_id),
    INDEX idx_carrera (carrera_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 3. Migrar datos existentes de carrera_id a docentes_carreras
-- ============================================
-- Si ya tiene docentes con carrera_id asignada, migrarlos a la nueva tabla
INSERT INTO docentes_carreras (docente_id, carrera_id, activo)
SELECT id, carrera_id, activo
FROM usuarios
WHERE tipo = 'docente' AND carrera_id IS NOT NULL
ON DUPLICATE KEY UPDATE activo = VALUES(activo);

-- ============================================
-- 4. Crear tabla de notificaciones
-- ============================================
CREATE TABLE IF NOT EXISTS notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
    titulo VARCHAR(255) NOT NULL,
    mensaje TEXT NOT NULL,
    leida BOOLEAN DEFAULT FALSE,
    enlace VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario_leida (usuario_id, leida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- NOTAS IMPORTANTES:
-- ============================================
-- 1. La tabla docentes_carreras permite que un docente tenga múltiples carreras
-- 2. La tabla notificaciones permite enviar notificaciones a los usuarios
-- 3. Los datos existentes de docentes con carrera_id se migran automáticamente
-- 4. Después de ejecutar este script, puede eliminar la columna carrera_id de usuarios
--    si lo desea (aunque se mantiene para compatibilidad con estudiantes)
-- ============================================

