<?php
/**
 * MINI SCRIPT - RESPUESTAS AUTOMÁTICAS PARA EVALUACIÓN 360°
 * Este script llena automáticamente una evaluación con datos aleatorios para pruebas
 */

require_once 'config/database.php';
require_once 'classes/Evaluacion.php';

$database = new Database();
$db = $database->connect();
$evaluacion = new Evaluacion($db);

// CONFIGURACIÓN - CAMBIAR ESTOS VALORES
$CODIGO_EVALUACION = 'EVAL-674357E0'; // Cambiar por el código real
$DATOS_EVALUADOR = [
    'nombre' => 'Evaluador Test ' . rand(1, 999),
    'num_ficha' => 'TEST-' . rand(1000, 9999),
    'puesto' => 'Tester Automático',
    'departamento' => 'Departamento Test',
    'tipo_evaluador' => rand(1, 4) // 1=Jefe, 2=Subordinado, 3=Colega, 4=Auto
];

echo "<h2>🤖 MINI SCRIPT - EVALUACIÓN AUTOMÁTICA</h2>";
echo "<div style='font-family: Arial; background: #f0f8ff; padding: 20px; border-radius: 10px;'>";

// Verificar evaluación
$datos_evaluacion = $evaluacion->obtenerPorCodigo($CODIGO_EVALUACION);
if (!$datos_evaluacion) {
    echo "<p style='color: red;'>❌ ERROR: Código de evaluación no válido: <strong>$CODIGO_EVALUACION</strong></p>";
    echo "<p>Por favor actualiza la variable \$CODIGO_EVALUACION con el código correcto.</p>";
    exit;
}

echo "<p style='color: green;'>✅ Evaluación encontrada: <strong>{$datos_evaluacion['empleado_nombre']}</strong></p>";

// Verificar si ya evaluó
$query = "SELECT id FROM evaluadores_asignados 
          WHERE evaluacion_id = ? AND num_ficha_evaluador = ? AND tipo_evaluador_id = ? AND completada = 1";
$stmt = $db->prepare($query);
$stmt->execute([$datos_evaluacion['id'], $DATOS_EVALUADOR['num_ficha'], $DATOS_EVALUADOR['tipo_evaluador']]);

if ($stmt->fetch()) {
    echo "<p style='color: orange;'>⚠️ ADVERTENCIA: Este evaluador ya completó esta evaluación.</p>";
    echo "<p>Cambia el num_ficha o tipo_evaluador para crear una nueva respuesta.</p>";
    exit;
}

// Crear evaluador asignado
$evaluacion->id = $datos_evaluacion['id'];
$evaluador_asignado_id = $evaluacion->asignarEvaluador($DATOS_EVALUADOR['tipo_evaluador'], $DATOS_EVALUADOR);

if (!$evaluador_asignado_id) {
    echo "<p style='color: red;'>❌ ERROR: No se pudo crear el evaluador asignado</p>";
    exit;
}

echo "<p style='color: blue;'>👤 Evaluador creado: <strong>{$DATOS_EVALUADOR['nombre']}</strong> (ID: $evaluador_asignado_id)</p>";

// Obtener preguntas
$evaluacion->empresa_id = $datos_evaluacion['empresa_id'];
$preguntas = $evaluacion->obtenerPreguntas();

if (empty($preguntas)) {
    echo "<p style='color: red;'>❌ ERROR: No se encontraron preguntas</p>";
    exit;
}

echo "<p style='color: blue;'>📋 Preguntas encontradas: <strong>" . count($preguntas) . "</strong></p>";

// Generar respuestas aleatorias
$respuestas_aleatorias = [];
$contador_respuestas = 0;

foreach ($preguntas as $pregunta) {
    // Saltar preguntas de comentarios abiertos
    if ($pregunta['competencia_nombre'] === 'Comentarios Abiertos') {
        continue;
    }
    
    // Generar respuesta aleatoria con tendencia hacia valores altos (más realista)
    $respuesta = rand(1, 10); // 1-10 para tener más variedad
    if ($respuesta <= 2) $respuesta = 2;      // 20% probabilidad de 2
    elseif ($respuesta <= 4) $respuesta = 3;  // 20% probabilidad de 3  
    elseif ($respuesta <= 7) $respuesta = 4;  // 30% probabilidad de 4
    else $respuesta = 5;                      // 30% probabilidad de 5
    
    $respuestas_aleatorias[$pregunta['id']] = $respuesta;
    $contador_respuestas++;
}

echo "<p style='color: green;'>🎲 Respuestas aleatorias generadas: <strong>$contador_respuestas</strong></p>";

// Generar comentarios con placeholders
$comentarios_placeholder = [
    'fortalezas' => 'PLACEHOLDER - Principales fortalezas observadas en esta evaluación de prueba. Este es un comentario automático generado para testing.',
    'areas_mejora' => 'PLACEHOLDER - Áreas específicas donde se puede mejorar según esta evaluación automática. Comentario de prueba.',
    'impacto_trabajo' => 'PLACEHOLDER - Impacto positivo observado en el trabajo del equipo. Este comentario fue generado automáticamente para pruebas.',
    'ejemplo_liderazgo' => 'PLACEHOLDER - Ejemplo específico de liderazgo demostrado. Comentario automático de testing del sistema.'
];

echo "<p style='color: purple;'>💬 Comentarios placeholder preparados</p>";

// Guardar respuestas
echo "<p style='color: orange;'>⏳ Guardando respuestas...</p>";

$respuestas_guardadas = $evaluacion->guardarRespuestas($evaluador_asignado_id, $respuestas_aleatorias);
$comentarios_guardados = $evaluacion->guardarComentarios($evaluador_asignado_id, $comentarios_placeholder);

if ($respuestas_guardadas && $comentarios_guardados) {
    echo "<p style='color: green; font-size: 18px; font-weight: bold;'>🎉 ¡EVALUACIÓN COMPLETADA CON ÉXITO!</p>";
    
    echo "<div style='background: #e6ffe6; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h3>📊 RESUMEN DE LA EVALUACIÓN:</h3>";
    echo "<ul>";
    echo "<li><strong>Evaluado:</strong> {$datos_evaluacion['empleado_nombre']}</li>";
    echo "<li><strong>Evaluador:</strong> {$DATOS_EVALUADOR['nombre']}</li>";
    echo "<li><strong>Tipo:</strong> " . getTipoEvaluador($DATOS_EVALUADOR['tipo_evaluador']) . "</li>";
    echo "<li><strong>Respuestas guardadas:</strong> $contador_respuestas</li>";
    echo "<li><strong>Comentarios:</strong> 4 secciones completadas</li>";
    echo "<li><strong>Código evaluación:</strong> $CODIGO_EVALUACION</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h3>🔗 ENLACES ÚTILES:</h3>";
    echo "<ul>";
    echo "<li><a href='admin/resultados_360_liderazgo.php?ver={$datos_evaluacion['id']}' target='_blank'>Ver Resultados Completos</a></li>";
    echo "<li><a href='admin/evaluaciones.php' target='_blank'>Gestión de Evaluaciones</a></li>";
    echo "<li><a href='responder.php?codigo=$CODIGO_EVALUACION' target='_blank'>Responder Manualmente</a></li>";
    echo "</ul>";
    echo "</div>";
    
    // Mostrar distribución de respuestas
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h3>📈 DISTRIBUCIÓN DE RESPUESTAS:</h3>";
    $distribucion = array_count_values($respuestas_aleatorias);
    ksort($distribucion);
    foreach ($distribucion as $valor => $cantidad) {
        $porcentaje = round(($cantidad / $contador_respuestas) * 100, 1);
        echo "<p>Valor <strong>$valor</strong>: $cantidad respuestas ($porcentaje%)</p>";
    }
    echo "</div>";
    
} else {
    echo "<p style='color: red; font-size: 18px;'>❌ ERROR al guardar la evaluación</p>";
    echo "<p>Verifica la configuración de la base de datos y las clases.</p>";
}

echo "</div>";

// Función auxiliar
function getTipoEvaluador($tipo) {
    $tipos = [
        1 => 'Jefe/Supervisor',
        2 => 'Subordinado', 
        3 => 'Compañero/Colega',
        4 => 'Autoevaluación'
    ];
    return $tipos[$tipo] ?? 'Desconocido';
}

echo "<hr>";
echo "<p style='text-align: center; color: #666; font-size: 12px;'>🤖 Mini Script de Evaluación Automática - Sistema 360° Liderazgo</p>";
?>