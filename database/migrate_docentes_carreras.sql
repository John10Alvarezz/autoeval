-- Script de migración para agregar tabla de relación docentes-carreras
-- Permite que un docente esté asociado a múltiples carreras

USE autoeval_tecuct;

-- Tabla de relación docentes-carreras (muchos a muchos)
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

-- Migrar datos existentes: si un docente tiene carrera_id, crear relación
INSERT INTO docentes_carreras (docente_id, carrera_id, activo)
SELECT id, carrera_id, activo
FROM usuarios
WHERE tipo = 'docente' AND carrera_id IS NOT NULL
ON DUPLICATE KEY UPDATE activo = VALUES(activo);

