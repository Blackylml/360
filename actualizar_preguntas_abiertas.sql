-- Script para actualizar las preguntas abiertas del sistema de evaluación 360°
-- Solo mantener 4 preguntas abiertas

-- Primero respaldamos la estructura actual
CREATE TABLE IF NOT EXISTS comentarios_evaluacion_backup AS 
SELECT * FROM comentarios_evaluacion;

-- Eliminamos las columnas actuales y creamos las nuevas
ALTER TABLE comentarios_evaluacion 
  DROP COLUMN `fortalezas`,
  DROP COLUMN `areas_mejora`,
  DROP COLUMN `impacto_trabajo`,
  DROP COLUMN `ejemplo_liderazgo`;

-- Agregamos las 4 nuevas preguntas
ALTER TABLE comentarios_evaluacion 
  ADD COLUMN `mejora_ambiente_laboral` TEXT COMMENT 'Como podríamos mejorar el ambiente laboral' AFTER `evaluador_asignado_id`,
  ADD COLUMN `comunicacion_equipo` TEXT COMMENT 'Sostiene buena comunicación con el equipo de trabajo' AFTER `mejora_ambiente_laboral`,
  ADD COLUMN `confianza_ayuda` TEXT COMMENT 'Tienes la confianza de pedirle ayuda si lo requieres' AFTER `comunicacion_equipo`,
  ADD COLUMN `sugerencias` TEXT COMMENT 'Sugerencias' AFTER `confianza_ayuda`;

-- Nuevas preguntas finales:
-- 1. mejora_ambiente_laboral: "Como podríamos mejorar el ambiente laboral"
-- 2. comunicacion_equipo: "Sostiene buena comunicación con el equipo de trabajo"
-- 3. confianza_ayuda: "Tienes la confianza de pedirle ayuda si lo requieres"
-- 4. sugerencias: "Sugerencias"

SELECT 'Script ejecutado correctamente. Solo 4 preguntas abiertas configuradas.' as resultado;