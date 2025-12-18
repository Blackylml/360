<?php
require_once '../config/database.php';
require_once '../classes/Evaluacion.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

$evaluacion_seleccionada = null;
$resultados = [];
$comentarios = [];

if (isset($_GET['ver']) && $_GET['ver']) {
    $evaluacion_id = $_GET['ver'];
    
    // Verificar que la evaluación pertenece a la empresa
    $verificar_query = "SELECT e.id FROM evaluaciones e WHERE e.id = ? AND e.empresa_id = ?";
    $verificar_stmt = $db->prepare($verificar_query);
    $verificar_stmt->execute([$evaluacion_id, $empresa_defecto['id']]);
    
    if (!$verificar_stmt->fetch()) {
        header('Location: resultados.php');
        exit;
    }
    
    // Obtener datos de la evaluación
    $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento
              FROM evaluaciones e 
              JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
              WHERE e.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$evaluacion_id]);
    $evaluacion_seleccionada = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($evaluacion_seleccionada) {
        // Obtener resultados por competencia y tipo de evaluador
        $query = "SELECT 
                    c.nombre as competencia_nombre,
                    c.descripcion as competencia_descripcion,
                    te.nombre as tipo_evaluador,
                    re.promedio_competencia,
                    re.total_respuestas,
                    c.orden
                  FROM resultados_evaluacion re
                  JOIN competencias c ON re.competencia_id = c.id
                  JOIN tipos_evaluador te ON re.tipo_evaluador_id = te.id
                  WHERE re.evaluacion_id = ?
                  ORDER BY c.orden, te.id";
        $stmt = $db->prepare($query);
        $stmt->execute([$evaluacion_id]);
        $resultados_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organizar resultados por competencia
        foreach ($resultados_raw as $resultado) {
            $comp = $resultado['competencia_nombre'];
            if (!isset($resultados[$comp])) {
                $resultados[$comp] = [
                    'descripcion' => $resultado['competencia_descripcion'],
                    'tipos' => [],
                    'promedio_general' => 0,
                    'orden' => $resultado['orden']
                ];
            }
            $resultados[$comp]['tipos'][$resultado['tipo_evaluador']] = [
                'promedio' => $resultado['promedio_competencia'],
                'total_respuestas' => $resultado['total_respuestas']
            ];
        }
        
        // Calcular promedios generales por competencia
        foreach ($resultados as $comp => &$data) {
            $sum = 0;
            $count = 0;
            foreach ($data['tipos'] as $tipo => $valores) {
                if ($tipo !== 'Autoevaluación') { // Excluir autoevaluación del promedio general
                    $sum += $valores['promedio'];
                    $count++;
                }
            }
            $data['promedio_general'] = $count > 0 ? round($sum / $count, 2) : 0;
        }
        
        // Obtener comentarios
        $query = "SELECT 
                    ce.*,
                    ea.nombre_evaluador,
                    te.nombre as tipo_evaluador
                  FROM comentarios_evaluacion ce
                  JOIN evaluadores_asignados ea ON ce.evaluador_asignado_id = ea.id
                  JOIN tipos_evaluador te ON ea.tipo_evaluador_id = te.id
                  WHERE ce.evaluacion_id = ?
                  ORDER BY te.id";
        $stmt = $db->prepare($query);
        $stmt->execute([$evaluacion_id]);
        $comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Obtener evaluaciones disponibles
$query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto 
          FROM evaluaciones e 
          JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
          WHERE e.empresa_id = ?
          ORDER BY e.fecha_creacion DESC";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$evaluaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Resultados Evaluación 360° - Perfil de Liderazgo';
$base_url = '/web/360/';
include '../includes/header_auth.php';
?>

        <!-- Page Content -->
        <div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <!-- Header -->
                <div class="mb-8 animate-fade-in">
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-gradient-to-r from-primary-500 to-primary-600 rounded-lg flex items-center justify-center mr-4">
                                    <i class="fas fa-chart-bar text-white text-xl"></i>
                                </div>
                                <div>
                                    <h1 class="text-3xl font-bold text-corporate-800 mb-1">Resultados Evaluación 360°</h1>
                                    <p class="text-corporate-600">Perfil de Liderazgo - Análisis Integral</p>
                                </div>
                            </div>
                            <a href="evaluaciones.php" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                                <i class="fas fa-arrow-left mr-2"></i>
                                Volver a Evaluaciones
                            </a>
                        </div>
                    </div>
                </div>

                <?php if (!$evaluacion_seleccionada): ?>
                    <!-- Selección de Evaluación -->
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <h2 class="text-xl font-semibold text-corporate-800 mb-6">
                            <i class="fas fa-list mr-2"></i>
                            Seleccionar Evaluación para Ver Resultados
                        </h2>
                        
                        <?php if (empty($evaluaciones)): ?>
                            <div class="text-center py-12">
                                <i class="fas fa-clipboard-list text-corporate-300 text-6xl mb-4"></i>
                                <h3 class="text-lg font-medium text-corporate-700 mb-2">No hay evaluaciones disponibles</h3>
                                <p class="text-corporate-500 mb-6">Crea una evaluación para ver los resultados</p>
                                <a href="crear_evaluacion.php" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                                    <i class="fas fa-plus mr-2"></i>
                                    Crear Nueva Evaluación
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <?php foreach ($evaluaciones as $eval): ?>
                                    <div class="border border-corporate-200 rounded-lg p-6 hover:shadow-lg transition-shadow">
                                        <div class="flex items-center mb-4">
                                            <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-primary-600 rounded-full flex items-center justify-center mr-3">
                                                <span class="text-white text-sm font-medium">
                                                    <?= strtoupper(substr($eval['empleado_nombre'], 0, 1)) ?>
                                                </span>
                                            </div>
                                            <div>
                                                <h3 class="font-semibold text-corporate-800"><?= htmlspecialchars($eval['empleado_nombre']) ?></h3>
                                                <p class="text-sm text-corporate-500"><?= htmlspecialchars($eval['puesto']) ?></p>
                                            </div>
                                        </div>
                                        
                                        <div class="space-y-2 mb-4">
                                            <div class="flex justify-between text-sm">
                                                <span class="text-corporate-600">Código:</span>
                                                <code class="text-primary-600"><?= $eval['codigo_evaluacion'] ?></code>
                                            </div>
                                            <div class="flex justify-between text-sm">
                                                <span class="text-corporate-600">Estado:</span>
                                                <span class="px-2 py-1 rounded-full text-xs font-medium <?= 
                                                    $eval['estado'] == 'activa' ? 'bg-green-100 text-green-800' : 
                                                    ($eval['estado'] == 'finalizada' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') 
                                                ?>">
                                                    <?= ucfirst($eval['estado']) ?>
                                                </span>
                                            </div>
                                            <div class="flex justify-between text-sm">
                                                <span class="text-corporate-600">Período:</span>
                                                <span class="text-corporate-700"><?= date('d/m/Y', strtotime($eval['fecha_inicio'])) ?> - <?= date('d/m/Y', strtotime($eval['fecha_fin'])) ?></span>
                                            </div>
                                        </div>
                                        
                                        <a href="?ver=<?= $eval['id'] ?>" class="w-full btn-corporate text-white py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200 text-center block">
                                            <i class="fas fa-chart-line mr-2"></i>
                                            Ver Resultados
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php else: ?>
                    <!-- Resultados de la Evaluación -->
                    <div class="space-y-8">
                        
                        <!-- Información del Evaluado -->
                        <div class="bg-white rounded-xl shadow-lg p-6">
                            <div class="flex items-center justify-between mb-6">
                                <div class="flex items-center">
                                    <div class="w-16 h-16 bg-gradient-to-r from-primary-500 to-primary-600 rounded-full flex items-center justify-center mr-4">
                                        <span class="text-white text-2xl font-bold">
                                            <?= strtoupper(substr($evaluacion_seleccionada['empleado_nombre'], 0, 1)) ?>
                                        </span>
                                    </div>
                                    <div>
                                        <h2 class="text-2xl font-bold text-corporate-800"><?= htmlspecialchars($evaluacion_seleccionada['empleado_nombre']) ?></h2>
                                        <p class="text-corporate-600"><?= htmlspecialchars($evaluacion_seleccionada['puesto']) ?> • <?= htmlspecialchars($evaluacion_seleccionada['departamento']) ?></p>
                                        <p class="text-sm text-corporate-500">Código: <?= $evaluacion_seleccionada['codigo_evaluacion'] ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="px-3 py-1 rounded-full text-sm font-medium <?= 
                                        $evaluacion_seleccionada['estado'] == 'activa' ? 'bg-green-100 text-green-800' : 
                                        ($evaluacion_seleccionada['estado'] == 'finalizada' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') 
                                    ?>">
                                        <?= ucfirst($evaluacion_seleccionada['estado']) ?>
                                    </span>
                                    <p class="text-sm text-corporate-500 mt-2">
                                        <?= date('d/m/Y', strtotime($evaluacion_seleccionada['fecha_inicio'])) ?> - 
                                        <?= date('d/m/Y', strtotime($evaluacion_seleccionada['fecha_fin'])) ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Resumen Ejecutivo por Dimensiones -->
                        <?php if (!empty($resultados)): ?>
                            <div class="bg-white rounded-xl shadow-lg p-6">
                                <h3 class="text-xl font-semibold text-corporate-800 mb-6">
                                    <i class="fas fa-chart-pie mr-2"></i>
                                    Resumen Ejecutivo - Dimensiones de Liderazgo
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                    <?php 
                                    // Ordenar resultados por orden de competencia
                                    uasort($resultados, function($a, $b) {
                                        return $a['orden'] <=> $b['orden'];
                                    });
                                    
                                    foreach ($resultados as $competencia => $data): 
                                        if ($competencia === 'Comentarios Abiertos') continue; // Saltar comentarios
                                        
                                        $promedio = $data['promedio_general'];
                                        $color_class = '';
                                        $color_bg = '';
                                        if ($promedio >= 4.5) {
                                            $color_class = 'text-green-800';
                                            $color_bg = 'bg-green-100';
                                        } elseif ($promedio >= 3.5) {
                                            $color_class = 'text-blue-800';
                                            $color_bg = 'bg-blue-100';
                                        } elseif ($promedio >= 2.5) {
                                            $color_class = 'text-yellow-800';
                                            $color_bg = 'bg-yellow-100';
                                        } else {
                                            $color_class = 'text-red-800';
                                            $color_bg = 'bg-red-100';
                                        }
                                    ?>
                                        <div class="border border-corporate-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                            <div class="flex items-center justify-between mb-3">
                                                <h4 class="font-semibold text-sm text-corporate-800"><?= htmlspecialchars($competencia) ?></h4>
                                                <span class="px-2 py-1 rounded-full text-xs font-bold <?= $color_class ?> <?= $color_bg ?>">
                                                    <?= number_format($promedio, 1) ?>
                                                </span>
                                            </div>
                                            <div class="w-full bg-gray-200 rounded-full h-2 mb-2">
                                                <div class="bg-gradient-to-r from-primary-400 to-primary-600 h-2 rounded-full" style="width: <?= ($promedio / 5) * 100 ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Análisis Detallado por Dimensión -->
                            <div class="bg-white rounded-xl shadow-lg p-6">
                                <h3 class="text-xl font-semibold text-corporate-800 mb-6">
                                    <i class="fas fa-analytics mr-2"></i>
                                    Análisis Detallado por Dimensión
                                </h3>
                                
                                <div class="space-y-8">
                                    <?php foreach ($resultados as $competencia => $data): 
                                        if ($competencia === 'Comentarios Abiertos') continue;
                                    ?>
                                        <div class="border border-corporate-200 rounded-lg p-6">
                                            <div class="flex items-center justify-between mb-4">
                                                <div>
                                                    <h4 class="text-lg font-semibold text-corporate-800"><?= htmlspecialchars($competencia) ?></h4>
                                                    <p class="text-sm text-corporate-600"><?= htmlspecialchars($data['descripcion']) ?></p>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-2xl font-bold text-primary-600"><?= number_format($data['promedio_general'], 1) ?></div>
                                                    <div class="text-xs text-corporate-500">Promedio General</div>
                                                </div>
                                            </div>
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                                <?php foreach ($data['tipos'] as $tipo => $valores): ?>
                                                    <div class="bg-corporate-50 rounded-lg p-4">
                                                        <div class="text-center">
                                                            <div class="text-lg font-bold text-corporate-800 mb-1">
                                                                <?= number_format($valores['promedio'], 1) ?>
                                                            </div>
                                                            <div class="text-xs font-medium text-corporate-600 mb-2"><?= $tipo ?></div>
                                                            <div class="w-full bg-corporate-200 rounded-full h-1">
                                                                <div class="bg-primary-500 h-1 rounded-full" style="width: <?= ($valores['promedio'] / 5) * 100 ?>%"></div>
                                                            </div>
                                                            <div class="text-xs text-corporate-500 mt-1">
                                                                <?= $valores['total_respuestas'] ?> respuestas
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Comentarios Cualitativos -->
                        <?php if (!empty($comentarios)): ?>
                            <div class="bg-white rounded-xl shadow-lg p-6">
                                <h3 class="text-xl font-semibold text-corporate-800 mb-6">
                                    <i class="fas fa-comments mr-2"></i>
                                    Comentarios Cualitativos
                                </h3>
                                
                                <div class="space-y-6">
                                    <?php foreach ($comentarios as $comentario): ?>
                                        <div class="border-l-4 border-primary-500 bg-primary-50 p-6 rounded-r-lg">
                                            <div class="flex items-center mb-4">
                                                <div class="w-8 h-8 bg-primary-500 text-white rounded-full flex items-center justify-center mr-3">
                                                    <i class="fas fa-user text-xs"></i>
                                                </div>
                                                <div>
                                                    <h4 class="font-semibold text-corporate-800"><?= htmlspecialchars($comentario['nombre_evaluador']) ?></h4>
                                                    <p class="text-sm text-corporate-600"><?= htmlspecialchars($comentario['tipo_evaluador']) ?></p>
                                                </div>
                                            </div>
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                                <?php if (!empty($comentario['fortalezas'])): ?>
                                                    <div>
                                                        <h5 class="font-medium text-green-800 mb-2">
                                                            <i class="fas fa-star mr-2"></i>
                                                            Principales Fortalezas
                                                        </h5>
                                                        <p class="text-sm text-corporate-700 bg-white p-3 rounded border"><?= nl2br(htmlspecialchars($comentario['fortalezas'])) ?></p>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($comentario['areas_mejora'])): ?>
                                                    <div>
                                                        <h5 class="font-medium text-blue-800 mb-2">
                                                            <i class="fas fa-arrow-up mr-2"></i>
                                                            Áreas de Mejora
                                                        </h5>
                                                        <p class="text-sm text-corporate-700 bg-white p-3 rounded border"><?= nl2br(htmlspecialchars($comentario['areas_mejora'])) ?></p>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($comentario['impacto_trabajo'])): ?>
                                                    <div>
                                                        <h5 class="font-medium text-orange-800 mb-2">
                                                            <i class="fas fa-chart-line mr-2"></i>
                                                            Impacto en el Trabajo
                                                        </h5>
                                                        <p class="text-sm text-corporate-700 bg-white p-3 rounded border"><?= nl2br(htmlspecialchars($comentario['impacto_trabajo'])) ?></p>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($comentario['ejemplo_liderazgo'])): ?>
                                                    <div>
                                                        <h5 class="font-medium text-purple-800 mb-2">
                                                            <i class="fas fa-lightbulb mr-2"></i>
                                                            Ejemplo de Liderazgo
                                                        </h5>
                                                        <p class="text-sm text-corporate-700 bg-white p-3 rounded border"><?= nl2br(htmlspecialchars($comentario['ejemplo_liderazgo'])) ?></p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

            </div>
        </div>

    </main>

</body>
</html>