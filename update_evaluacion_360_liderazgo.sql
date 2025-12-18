-- Actualización del Sistema de Evaluación 360° - Perfil de Liderazgo
-- Este script actualiza las competencias y preguntas para el sistema completo de liderazgo

-- Primero limpiamos las competencias y preguntas existentes
DELETE FROM preguntas WHERE empresa_id = 1;
DELETE FROM competencias WHERE empresa_id = 1;

-- Insertamos las 9 dimensiones de liderazgo
INSERT INTO competencias (id, empresa_id, nombre, descripcion, orden, activo) VALUES
(1, 1, 'Liderazgo Estratégico', 'Capacidad para comunicar visión, inspirar y dirigir con enfoque estratégico', 1, 1),
(2, 1, 'Trabajo en Equipo y Colaboración', 'Habilidad para crear ambientes colaborativos y fomentar el trabajo en equipo', 2, 1),
(3, 1, 'Comunicación', 'Competencia para comunicar efectivamente y promover el diálogo', 3, 1),
(4, 1, 'Orientación a Resultados', 'Enfoque en el logro de objetivos y metas con eficiencia', 4, 1),
(5, 1, 'Toma de Decisiones', 'Capacidad para analizar situaciones y tomar decisiones efectivas', 5, 1),
(6, 1, 'Gestión y Desarrollo de Talento', 'Habilidad para desarrollar y gestionar el talento del equipo', 6, 1),
(7, 1, 'Ética, Integridad y Valores', 'Comportamiento ético y congruente con valores organizacionales', 7, 1),
(8, 1, 'Gestión del Cambio e Innovación', 'Capacidad para liderar el cambio e impulsar la innovación', 8, 1),
(9, 1, 'Comentarios Abiertos', 'Sección para comentarios cualitativos y retroalimentación específica', 9, 1);

-- Insertamos las 58 preguntas específicas del perfil de liderazgo
-- DIMENSIÓN 1: Liderazgo Estratégico (10 preguntas)
INSERT INTO preguntas (empresa_id, competencia_id, pregunta, numero_pregunta, escala_min, escala_max, activo) VALUES
(1, 1, 'Comunica una visión clara y convincente del futuro.', 1, 1, 5, 1),
(1, 1, 'Inspira a otros a seguir con entusiasmo y compromiso.', 2, 1, 5, 1),
(1, 1, 'Promueve una cultura de alto desempeño.', 3, 1, 5, 1),
(1, 1, 'Dirige con enfoque en los resultados y en las personas.', 4, 1, 5, 1),
(1, 1, 'Mantiene la calma en situaciones de presión.', 5, 1, 5, 1),
(1, 1, 'Toma decisiones alineadas con la estrategia organizacional.', 6, 1, 5, 1),
(1, 1, 'Es un referente de liderazgo para otros.', 7, 1, 5, 1),
(1, 1, 'Promueve el cambio y la innovación.', 8, 1, 5, 1),
(1, 1, 'Motiva incluso en momentos difíciles.', 9, 1, 5, 1),
(1, 1, 'Se involucra activamente en los proyectos estratégicos.', 10, 1, 5, 1),

-- DIMENSIÓN 2: Trabajo en Equipo y Colaboración (8 preguntas)
(1, 2, 'Crea un ambiente de respeto y confianza.', 11, 1, 5, 1),
(1, 2, 'Escucha y considera las opiniones del equipo.', 12, 1, 5, 1),
(1, 2, 'Fomenta la participación activa de todos.', 13, 1, 5, 1),
(1, 2, 'Media y resuelve conflictos de forma constructiva.', 14, 1, 5, 1),
(1, 2, 'Reconoce el trabajo colectivo por encima del individual.', 15, 1, 5, 1),
(1, 2, 'Se adapta a diferentes estilos de trabajo.', 16, 1, 5, 1),
(1, 2, 'Estimula la cooperación entre áreas.', 17, 1, 5, 1),
(1, 2, 'Promueve el sentido de pertenencia y unidad.', 18, 1, 5, 1),

-- DIMENSIÓN 3: Comunicación (7 preguntas)
(1, 3, 'Comunica información clave de manera oportuna.', 19, 1, 5, 1),
(1, 3, 'Escucha activamente sin interrumpir.', 20, 1, 5, 1),
(1, 3, 'Es claro y directo al comunicarse.', 21, 1, 5, 1),
(1, 3, 'Sabe ajustar su estilo de comunicación según el público.', 22, 1, 5, 1),
(1, 3, 'Informa al equipo sobre cambios o decisiones importantes.', 23, 1, 5, 1),
(1, 3, 'Explica claramente expectativas y objetivos.', 24, 1, 5, 1),
(1, 3, 'Promueve el diálogo abierto en su equipo.', 25, 1, 5, 1),

-- DIMENSIÓN 4: Orientación a Resultados (8 preguntas)
(1, 4, 'Fija objetivos claros y medibles.', 26, 1, 5, 1),
(1, 4, 'Da seguimiento constante al avance de metas.', 27, 1, 5, 1),
(1, 4, 'Promueve la eficiencia en el uso de recursos.', 28, 1, 5, 1),
(1, 4, 'Detecta desviaciones y actúa con rapidez.', 29, 1, 5, 1),
(1, 4, 'Tiene un enfoque claro en cumplir resultados.', 30, 1, 5, 1),
(1, 4, 'Cumple con fechas y compromisos establecidos.', 31, 1, 5, 1),
(1, 4, 'Motiva al equipo a alcanzar metas desafiantes.', 32, 1, 5, 1),
(1, 4, 'Evalúa el desempeño con base en resultados.', 33, 1, 5, 1),

-- DIMENSIÓN 5: Toma de Decisiones (7 preguntas)
(1, 5, 'Analiza los pros y contras antes de decidir.', 34, 1, 5, 1),
(1, 5, 'Considera el impacto en el equipo y la organización.', 35, 1, 5, 1),
(1, 5, 'Actúa con objetividad, sin favoritismos.', 36, 1, 5, 1),
(1, 5, 'Se responsabiliza por las consecuencias de sus decisiones.', 37, 1, 5, 1),
(1, 5, 'Busca el consejo de otros cuando es necesario.', 38, 1, 5, 1),
(1, 5, 'Toma decisiones basadas en datos y evidencia.', 39, 1, 5, 1),
(1, 5, 'Tiene criterio firme y consistente.', 40, 1, 5, 1),

-- DIMENSIÓN 6: Gestión y Desarrollo de Talento (7 preguntas)
(1, 6, 'Identifica fortalezas y áreas de mejora en su equipo.', 41, 1, 5, 1),
(1, 6, 'Ofrece retroalimentación clara y útil.', 42, 1, 5, 1),
(1, 6, 'Promueve oportunidades de capacitación.', 43, 1, 5, 1),
(1, 6, 'Impulsa el crecimiento profesional del personal.', 44, 1, 5, 1),
(1, 6, 'Apoya planes de carrera dentro del equipo.', 45, 1, 5, 1),
(1, 6, 'Delega tareas como parte del desarrollo del personal.', 46, 1, 5, 1),
(1, 6, 'Reconoce y premia los logros individuales y grupales.', 47, 1, 5, 1),

-- DIMENSIÓN 7: Ética, Integridad y Valores (6 preguntas)
(1, 7, 'Se comporta con honestidad y transparencia.', 48, 1, 5, 1),
(1, 7, 'Respeta las normas y políticas internas.', 49, 1, 5, 1),
(1, 7, 'Trata a todos con equidad y justicia.', 50, 1, 5, 1),
(1, 7, 'Es congruente entre lo que dice y lo que hace.', 51, 1, 5, 1),
(1, 7, 'Genera confianza por su comportamiento ético.', 52, 1, 5, 1),
(1, 7, 'Rechaza conductas inadecuadas o deshonestas.', 53, 1, 5, 1),

-- DIMENSIÓN 8: Gestión del Cambio e Innovación (5 preguntas)
(1, 8, 'Promueve nuevas ideas y formas de trabajar.', 54, 1, 5, 1),
(1, 8, 'Se adapta con facilidad a los cambios.', 55, 1, 5, 1),
(1, 8, 'Motiva al equipo a aceptar y liderar el cambio.', 56, 1, 5, 1),
(1, 8, 'Toma riesgos calculados para innovar.', 57, 1, 5, 1),
(1, 8, 'Transforma problemas en oportunidades de mejora.', 58, 1, 5, 1);

-- Crear tabla para comentarios abiertos si no existe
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

-- Reiniciar AUTO_INCREMENT para competencias y preguntas
ALTER TABLE competencias AUTO_INCREMENT = 10;
ALTER TABLE preguntas AUTO_INCREMENT = 59;

-- Confirmar que se insertaron correctamente
SELECT 'Competencias insertadas:' as info, COUNT(*) as total FROM competencias WHERE empresa_id = 1;
SELECT 'Preguntas insertadas:' as info, COUNT(*) as total FROM preguntas WHERE empresa_id = 1;
SELECT 'Distribución por competencia:' as info;
SELECT c.nombre, COUNT(p.id) as total_preguntas 
FROM competencias c 
LEFT JOIN preguntas p ON c.id = p.competencia_id 
WHERE c.empresa_id = 1 
GROUP BY c.id, c.nombre 
ORDER BY c.orden;