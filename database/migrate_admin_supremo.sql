-- Script de migración para agregar tipo admin_supremo
-- Ejecutar este script si ya tiene una base de datos existente

USE autoeval_tecuct;

-- Modificar el ENUM para incluir admin_supremo
ALTER TABLE usuarios MODIFY COLUMN tipo ENUM('estudiante', 'docente', 'admin', 'admin_supremo') NOT NULL;

