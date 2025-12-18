-- Instalación Limpia del Sistema de Evaluación 360° - Perfil de Liderazgo
-- ADVERTENCIA: Este script ELIMINARÁ TODOS los datos de evaluaciones existentes
-- Solo ejecutar si quieres empezar completamente desde cero

-- Confirmar antes de ejecutar
SELECT 'ADVERTENCIA: Este script eliminará TODOS los datos existentes' as WARNING;
SELECT 'Evaluaciones que se perderán:' as info, COUNT(*) as total FROM evaluaciones WHERE empresa_id = 1;
SELECT 'Respuestas que se perderán:' as info, COUNT(*) as total FROM respuestas r 
JOIN evaluaciones e ON r.evaluacion_id = e.id WHERE e.empresa_id = 1;

-- DESCOMENTA LAS SIGUIENTES LÍNEAS SOLO SI ESTÁS SEGURO
/*
-- Deshabilitar verificaciones de claves foráneas temporalmente
SET FOREIGN_KEY_CHECKS = 0;

-- Eliminar datos en orden correcto para evitar errores de claves foráneas
DELETE FROM comentarios_evaluacion WHERE evaluacion_id IN (SELECT id FROM evaluaciones WHERE empresa_id = 1);
DELETE FROM respuestas WHERE evaluacion_id IN (SELECT id FROM evaluaciones WHERE empresa_id = 1);
DELETE FROM resultados_evaluacion WHERE evaluacion_id IN (SELECT id FROM evaluaciones WHERE empresa_id = 1);
DELETE FROM resultados_promedio_general WHERE evaluacion_id IN (SELECT id FROM evaluaciones WHERE empresa_id = 1);
DELETE FROM evaluadores_asignados WHERE evaluacion_id IN (SELECT id FROM evaluaciones WHERE empresa_id = 1);
DELETE FROM evaluaciones WHERE empresa_id = 1;
DELETE FROM preguntas WHERE empresa_id = 1;
DELETE FROM competencias WHERE empresa_id = 1;

-- Rehabilitar verificaciones de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;

-- Insertar las 9 dimensiones de liderazgo
INSERT INTO competencias (empresa_id, nombre, descripcion, orden, activo) VALUES
(1, 'Liderazgo Estratégico', 'Capacidad para comunicar visión, inspirar y dirigir con enfoque estratégico', 1, 1),
(1, 'Trabajo en Equipo y Colaboración', 'Habilidad para crear ambientes colaborativos y fomentar el trabajo en equipo', 2, 1),
(1, 'Comunicación', 'Competencia para comunicar efectivamente y promover el diálogo', 3, 1),
(1, 'Orientación a Resultados', 'Enfoque en el logro de objetivos y metas con eficiencia', 4, 1),
(1, 'Toma de Decisiones', 'Capacidad para analizar situaciones y tomar decisiones efectivas', 5, 1),
(1, 'Gestión y Desarrollo de Talento', 'Habilidad para desarrollar y gestionar el talento del equipo', 6, 1),
(1, 'Ética, Integridad y Valores', 'Comportamiento ético y congruente con valores organizacionales', 7, 1),
(1, 'Gestión del Cambio e Innovación', 'Capacidad para liderar el cambio e impulsar la innovación', 8, 1),
(1, 'Comentarios Abiertos', 'Sección para comentarios cualitativos y retroalimentación específica', 9, 1);

-- Obtener IDs de las competencias recién insertadas
SET @liderazgo_estrategico = LAST_INSERT_ID();
SET @trabajo_equipo = @liderazgo_estrategico + 1;
SET @comunicacion = @liderazgo_estrategico + 2;
SET @orientacion_resultados = @liderazgo_estrategico + 3;
SET @toma_decisiones = @liderazgo_estrategico + 4;
SET @gestion_talento = @liderazgo_estrategico + 5;
SET @etica_integridad = @liderazgo_estrategico + 6;
SET @gestion_cambio = @liderazgo_estrategico + 7;
SET @comentarios_abiertos = @liderazgo_estrategico + 8;

-- Insertar las 58 preguntas específicas del perfil de liderazgo
-- DIMENSIÓN 1: Liderazgo Estratégico (10 preguntas)
INSERT INTO preguntas (empresa_id, competencia_id, pregunta, numero_pregunta, escala_min, escala_max, activo) VALUES
(1, @liderazgo_estrategico, 'Comunica una visión clara y convincente del futuro.', 1, 1, 5, 1),
(1, @liderazgo_estrategico, 'Inspira a otros a seguir con entusiasmo y compromiso.', 2, 1, 5, 1),
(1, @liderazgo_estrategico, 'Promueve una cultura de alto desempeño.', 3, 1, 5, 1),
(1, @liderazgo_estrategico, 'Dirige con enfoque en los resultados y en las personas.', 4, 1, 5, 1),
(1, @liderazgo_estrategico, 'Mantiene la calma en situaciones de presión.', 5, 1, 5, 1),
(1, @liderazgo_estrategico, 'Toma decisiones alineadas con la estrategia organizacional.', 6, 1, 5, 1),
(1, @liderazgo_estrategico, 'Es un referente de liderazgo para otros.', 7, 1, 5, 1),
(1, @liderazgo_estrategico, 'Promueve el cambio y la innovación.', 8, 1, 5, 1),
(1, @liderazgo_estrategico, 'Motiva incluso en momentos difíciles.', 9, 1, 5, 1),
(1, @liderazgo_estrategico, 'Se involucra activamente en los proyectos estratégicos.', 10, 1, 5, 1),

-- DIMENSIÓN 2: Trabajo en Equipo y Colaboración (8 preguntas)
(1, @trabajo_equipo, 'Crea un ambiente de respeto y confianza.', 11, 1, 5, 1),
(1, @trabajo_equipo, 'Escucha y considera las opiniones del equipo.', 12, 1, 5, 1),
(1, @trabajo_equipo, 'Fomenta la participación activa de todos.', 13, 1, 5, 1),
(1, @trabajo_equipo, 'Media y resuelve conflictos de forma constructiva.', 14, 1, 5, 1),
(1, @trabajo_equipo, 'Reconoce el trabajo colectivo por encima del individual.', 15, 1, 5, 1),
(1, @trabajo_equipo, 'Se adapta a diferentes estilos de trabajo.', 16, 1, 5, 1),
(1, @trabajo_equipo, 'Estimula la cooperación entre áreas.', 17, 1, 5, 1),
(1, @trabajo_equipo, 'Promueve el sentido de pertenencia y unidad.', 18, 1, 5, 1),

-- DIMENSIÓN 3: Comunicación (7 preguntas)
(1, @comunicacion, 'Comunica información clave de manera oportuna.', 19, 1, 5, 1),
(1, @comunicacion, 'Escucha activamente sin interrumpir.', 20, 1, 5, 1),
(1, @comunicacion, 'Es claro y directo al comunicarse.', 21, 1, 5, 1),
(1, @comunicacion, 'Sabe ajustar su estilo de comunicación según el público.', 22, 1, 5, 1),
(1, @comunicacion, 'Informa al equipo sobre cambios o decisiones importantes.', 23, 1, 5, 1),
(1, @comunicacion, 'Explica claramente expectativas y objetivos.', 24, 1, 5, 1),
(1, @comunicacion, 'Promueve el diálogo abierto en su equipo.', 25, 1, 5, 1),

-- DIMENSIÓN 4: Orientación a Resultados (8 preguntas)
(1, @orientacion_resultados, 'Fija objetivos claros y medibles.', 26, 1, 5, 1),
(1, @orientacion_resultados, 'Da seguimiento constante al avance de metas.', 27, 1, 5, 1),
(1, @orientacion_resultados, 'Promueve la eficiencia en el uso de recursos.', 28, 1, 5, 1),
(1, @orientacion_resultados, 'Detecta desviaciones y actúa con rapidez.', 29, 1, 5, 1),
(1, @orientacion_resultados, 'Tiene un enfoque claro en cumplir resultados.', 30, 1, 5, 1),
(1, @orientacion_resultados, 'Cumple con fechas y compromisos establecidos.', 31, 1, 5, 1),
(1, @orientacion_resultados, 'Motiva al equipo a alcanzar metas desafiantes.', 32, 1, 5, 1),
(1, @orientacion_resultados, 'Evalúa el desempeño con base en resultados.', 33, 1, 5, 1),

-- DIMENSIÓN 5: Toma de Decisiones (7 preguntas)
(1, @toma_decisiones, 'Analiza los pros y contras antes de decidir.', 34, 1, 5, 1),
(1, @toma_decisiones, 'Considera el impacto en el equipo y la organización.', 35, 1, 5, 1),
(1, @toma_decisiones, 'Actúa con objetividad, sin favoritismos.', 36, 1, 5, 1),
(1, @toma_decisiones, 'Se responsabiliza por las consecuencias de sus decisiones.', 37, 1, 5, 1),
(1, @toma_decisiones, 'Busca el consejo de otros cuando es necesario.', 38, 1, 5, 1),
(1, @toma_decisiones, 'Toma decisiones basadas en datos y evidencia.', 39, 1, 5, 1),
(1, @toma_decisiones, 'Tiene criterio firme y consistente.', 40, 1, 5, 1),

-- DIMENSIÓN 6: Gestión y Desarrollo de Talento (7 preguntas)
(1, @gestion_talento, 'Identifica fortalezas y áreas de mejora en su equipo.', 41, 1, 5, 1),
(1, @gestion_talento, 'Ofrece retroalimentación clara y útil.', 42, 1, 5, 1),
(1, @gestion_talento, 'Promueve oportunidades de capacitación.', 43, 1, 5, 1),
(1, @gestion_talento, 'Impulsa el crecimiento profesional del personal.', 44, 1, 5, 1),
(1, @gestion_talento, 'Apoya planes de carrera dentro del equipo.', 45, 1, 5, 1),
(1, @gestion_talento, 'Delega tareas como parte del desarrollo del personal.', 46, 1, 5, 1),
(1, @gestion_talento, 'Reconoce y premia los logros individuales y grupales.', 47, 1, 5, 1),

-- DIMENSIÓN 7: Ética, Integridad y Valores (6 preguntas)
(1, @etica_integridad, 'Se comporta con honestidad y transparencia.', 48, 1, 5, 1),
(1, @etica_integridad, 'Respeta las normas y políticas internas.', 49, 1, 5, 1),
(1, @etica_integridad, 'Trata a todos con equidad y justicia.', 50, 1, 5, 1),
(1, @etica_integridad, 'Es congruente entre lo que dice y lo que hace.', 51, 1, 5, 1),
(1, @etica_integridad, 'Genera confianza por su comportamiento ético.', 52, 1, 5, 1),
(1, @etica_integridad, 'Rechaza conductas inadecuadas o deshonestas.', 53, 1, 5, 1),

-- DIMENSIÓN 8: Gestión del Cambio e Innovación (5 preguntas)
(1, @gestion_cambio, 'Promueve nuevas ideas y formas de trabajar.', 54, 1, 5, 1),
(1, @gestion_cambio, 'Se adapta con facilidad a los cambios.', 55, 1, 5, 1),
(1, @gestion_cambio, 'Motiva al equipo a aceptar y liderar el cambio.', 56, 1, 5, 1),
(1, @gestion_cambio, 'Toma riesgos calculados para innovar.', 57, 1, 5, 1),
(1, @gestion_cambio, 'Transforma problemas en oportunidades de mejora.', 58, 1, 5, 1);

-- Crear tabla para comentarios abiertos
CREATE TABLE IF NOT EXISTS `comentarios_evaluacion` (
  `id` int NOT NULL AUTO_INCREMENT,
  `evaluacion_id` int NOT NULL,
  `evaluador_asignado_id` int NOT NULL,
  `fortalezas` text,
  `areas_mejora` text,
  `impacto_trabajo` text,
  `ejemplo_liderazgo` text,
  `fecha_comentario` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_comentario` (`evaluacion_id`,`evaluador_asignado_id`),
  KEY `evaluador_asignado_id` (`evaluador_asignado_id`),
  CONSTRAINT `comentarios_evaluacion_ibfk_1` FOREIGN KEY (`evaluacion_id`) REFERENCES `evaluaciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comentarios_evaluacion_ibfk_2` FOREIGN KEY (`evaluador_asignado_id`) REFERENCES `evaluadores_asignados` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Confirmar instalación
SELECT 'Competencias instaladas:' as info, COUNT(*) as total FROM competencias WHERE empresa_id = 1;
SELECT 'Preguntas instaladas:' as info, COUNT(*) as total FROM preguntas WHERE empresa_id = 1;
SELECT 'Distribución por competencia:' as info;
SELECT c.nombre, COUNT(p.id) as total_preguntas 
FROM competencias c 
LEFT JOIN preguntas p ON c.id = p.competencia_id 
WHERE c.empresa_id = 1 
GROUP BY c.id, c.nombre 
ORDER BY c.orden;

SELECT 'Instalación del Sistema de Evaluación 360° - Perfil de Liderazgo COMPLETADA' as RESULTADO;
*/