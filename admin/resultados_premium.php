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
$estadisticas_avanzadas = [];
$datos_graficos = [];

if (isset($_GET['ver']) && $_GET['ver']) {
    $evaluacion_id = $_GET['ver'];
    
    // Verificar que la evaluación pertenece a la empresa
    $verificar_query = "SELECT e.id FROM evaluaciones e WHERE e.id = ? AND e.empresa_id = ?";
    $verificar_stmt = $db->prepare($verificar_query);
    $verificar_stmt->execute([$evaluacion_id, $empresa_defecto['id']]);
    
    if (!$verificar_stmt->fetch()) {
        header('Location: resultados_premium.php');
        exit;
    }
    
    // Obtener datos completos de la evaluación
    $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento, emp.num_ficha,
                     COUNT(DISTINCT ea.id) as total_evaluadores,
                     COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as evaluadores_completados
              FROM evaluaciones e 
              JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
              LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
              WHERE e.id = ?
              GROUP BY e.id";
    $stmt = $db->prepare($query);
    $stmt->execute([$evaluacion_id]);
    $evaluacion_seleccionada = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($evaluacion_seleccionada) {
        // Obtener resultados detallados por competencia y tipo de evaluador
        $query = "SELECT 
                    c.id as competencia_id,
                    c.nombre as competencia_nombre,
                    c.descripcion as competencia_descripcion,
                    c.orden,
                    COALESCE(te.id, 0) as tipo_evaluador_id,
                    COALESCE(te.nombre, '') as tipo_evaluador,
                    COALESCE(re.promedio_competencia, 0) as promedio_competencia,
                    COALESCE(re.total_respuestas, 0) as total_respuestas,
                    COALESCE(ea_count.evaluadores_tipo, 0) as evaluadores_tipo
                  FROM competencias c
                  LEFT JOIN resultados_evaluacion re ON c.id = re.competencia_id AND re.evaluacion_id = ?
                  LEFT JOIN tipos_evaluador te ON re.tipo_evaluador_id = te.id
                  LEFT JOIN (
                      SELECT 
                          ea.evaluacion_id,
                          ea.tipo_evaluador_id,
                          COUNT(DISTINCT ea.id) as evaluadores_tipo
                      FROM evaluadores_asignados ea 
                      WHERE ea.evaluacion_id = ? AND ea.completada = 1
                      GROUP BY ea.evaluacion_id, ea.tipo_evaluador_id
                  ) ea_count ON re.evaluacion_id = ea_count.evaluacion_id AND re.tipo_evaluador_id = ea_count.tipo_evaluador_id
                  WHERE c.empresa_id = ? AND c.activo = 1 AND c.nombre != 'Comentarios Abiertos'
                  ORDER BY c.orden, COALESCE(te.id, 999)";
        $stmt = $db->prepare($query);
        $stmt->execute([$evaluacion_id, $evaluacion_id, $empresa_defecto['id']]);
        $resultados_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organizar resultados por competencia
        foreach ($resultados_raw as $resultado) {
            $comp = $resultado['competencia_nombre'];
            if (!isset($resultados[$comp])) {
                $resultados[$comp] = [
                    'id' => $resultado['competencia_id'],
                    'descripcion' => $resultado['competencia_descripcion'],
                    'tipos' => [],
                    'promedio_general' => 0,
                    'orden' => $resultado['orden'],
                    'total_evaluadores' => 0
                ];
            }
            
            // Solo agregar si hay datos válidos del tipo de evaluador
            if ($resultado['tipo_evaluador'] && $resultado['promedio_competencia'] > 0) {
                $resultados[$comp]['tipos'][$resultado['tipo_evaluador']] = [
                    'promedio' => $resultado['promedio_competencia'],
                    'total_respuestas' => $resultado['total_respuestas'],
                    'evaluadores_tipo' => $resultado['evaluadores_tipo']
                ];
                $resultados[$comp]['total_evaluadores'] += $resultado['evaluadores_tipo'];
            }
        }
        
        // Calcular estadísticas avanzadas
        foreach ($resultados as $comp => &$data) {
            $sum = 0;
            $count = 0;
            $valores = [];
            
            foreach ($data['tipos'] as $tipo => $valores_tipo) {
                if ($tipo !== 'Autoevaluación') {
                    $sum += $valores_tipo['promedio'];
                    $count++;
                    $valores[] = $valores_tipo['promedio'];
                }
            }
            
            if ($count > 0) {
                $data['promedio_general'] = round($sum / $count, 2);
                $data['desviacion_estandar'] = count($valores) > 1 ? round(sqrt(array_sum(array_map(function($x) use ($data) { 
                    return pow($x - $data['promedio_general'], 2); 
                }, $valores)) / (count($valores) - 1)), 2) : 0;
                $data['maximo'] = max($valores);
                $data['minimo'] = min($valores);
                $data['rango'] = $data['maximo'] - $data['minimo'];
            }
        }
        
        // Obtener respuestas individuales para análisis detallado
        $query = "SELECT 
                    p.pregunta,
                    p.numero_pregunta,
                    c.nombre as competencia,
                    c.orden as competencia_orden,
                    te.nombre as tipo_evaluador,
                    r.calificacion,
                    ea.nombre_evaluador
                  FROM respuestas r
                  JOIN preguntas p ON r.pregunta_id = p.id
                  JOIN competencias c ON p.competencia_id = c.id
                  JOIN evaluadores_asignados ea ON r.evaluador_asignado_id = ea.id
                  JOIN tipos_evaluador te ON ea.tipo_evaluador_id = te.id
                  WHERE r.evaluacion_id = ? AND c.nombre != 'Comentarios Abiertos'
                  ORDER BY c.orden, p.numero_pregunta, te.id";
        $stmt = $db->prepare($query);
        $stmt->execute([$evaluacion_id]);
        $respuestas_detalladas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Procesar datos para gráficos
        $datos_graficos = [
            'radar_competencias' => [],
            'barras_tipos' => [],
            'distribucion_respuestas' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            'preguntas_criticas' => []
        ];
        
        // Datos para gráfico radar
        foreach ($resultados as $comp => $data) {
            if ($data['promedio_general'] > 0) {
                $datos_graficos['radar_competencias'][] = [
                    'competencia' => $comp,
                    'valor' => $data['promedio_general']
                ];
            }
        }
        
        // Distribución de respuestas
        foreach ($respuestas_detalladas as $respuesta) {
            $datos_graficos['distribucion_respuestas'][$respuesta['calificacion']]++;
        }
        
        // Identificar preguntas críticas (promedio < 3.0)
        $preguntas_por_promedio = [];
        foreach ($respuestas_detalladas as $respuesta) {
            $key = $respuesta['numero_pregunta'] . '|' . $respuesta['pregunta'];
            if (!isset($preguntas_por_promedio[$key])) {
                $preguntas_por_promedio[$key] = [];
            }
            $preguntas_por_promedio[$key][] = $respuesta['calificacion'];
        }
        
        foreach ($preguntas_por_promedio as $pregunta_key => $calificaciones) {
            $promedio = array_sum($calificaciones) / count($calificaciones);
            if ($promedio < 3.0) {
                [$numero, $texto] = explode('|', $pregunta_key, 2);
                $datos_graficos['preguntas_criticas'][] = [
                    'numero' => $numero,
                    'pregunta' => $texto,
                    'promedio' => round($promedio, 2)
                ];
            }
        }
        
        // Obtener comentarios cualitativos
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
        
        // Estadísticas generales
        $total_respuestas = count($respuestas_detalladas);
        $promedio_global = $total_respuestas > 0 ? array_sum(array_column($respuestas_detalladas, 'calificacion')) / $total_respuestas : 0;
        
        $estadisticas_avanzadas = [
            'total_respuestas' => $total_respuestas,
            'promedio_global' => round($promedio_global, 2),
            'total_evaluadores' => $evaluacion_seleccionada['evaluadores_completados'],
            'porcentaje_completado' => $evaluacion_seleccionada['total_evaluadores'] > 0 ? 
                round(($evaluacion_seleccionada['evaluadores_completados'] / $evaluacion_seleccionada['total_evaluadores']) * 100, 1) : 0,
            'competencias_evaluadas' => count($resultados),
            'dimension_mas_fuerte' => '',
            'dimension_mas_debil' => '',
            'nivel_consenso' => 0
        ];
        
        // Identificar dimensión más fuerte y más débil
        if (!empty($resultados)) {
            $promedios_comp = [];
            foreach ($resultados as $comp => $data) {
                if ($data['promedio_general'] > 0) {
                    $promedios_comp[$comp] = $data['promedio_general'];
                }
            }
            
            if (!empty($promedios_comp)) {
                $estadisticas_avanzadas['dimension_mas_fuerte'] = array_search(max($promedios_comp), $promedios_comp);
                $estadisticas_avanzadas['dimension_mas_debil'] = array_search(min($promedios_comp), $promedios_comp);
            }
        }
    }
}

// Obtener evaluaciones disponibles
$query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto,
                 COUNT(DISTINCT ea.id) as total_evaluadores,
                 COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as completados
          FROM evaluaciones e 
          JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
          LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
          WHERE e.empresa_id = ?
          GROUP BY e.id
          ORDER BY e.fecha_creacion DESC";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$evaluaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Resultados Premium - Evaluación 360° Liderazgo';
$base_url = '/web/360/';
include '../includes/header_auth.php';
?>

<!-- Custom Styles for Premium Results -->
<style>
    .stat-card { 
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
        transition: all 0.3s ease; 
    }
    .stat-card:hover { 
        transform: translateY(-5px); 
        box-shadow: 0 20px 40px rgba(102, 126, 234, 0.3); 
    }
    .competencia-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border-left: 5px solid #3b82f6;
        transition: all 0.3s ease;
    }
    .competencia-card:hover {
        transform: translateX(5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }
    .progress-circle {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: conic-gradient(#3b82f6 0deg, #3b82f6 var(--progress), #e5e7eb var(--progress), #e5e7eb 360deg);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }
    .progress-circle::before {
        content: '';
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: white;
        position: absolute;
    }
    .chart-container {
        background: linear-gradient(145deg, #f8fafc 0%, #ffffff 100%);
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    }
    .dimension-badge {
        background: linear-gradient(45deg, #ff6b6b, #feca57);
        color: white;
        font-weight: bold;
        padding: 8px 16px;
        border-radius: 25px;
        text-shadow: 0 1px 2px rgba(0,0,0,0.3);
    }
    .rating-scale {
        background: linear-gradient(90deg, #ff4757, #ffa502, #ffda79, #7bed9f, #2ed573);
        height: 8px;
        border-radius: 4px;
    }
    .comment-card {
        background: linear-gradient(145deg, #667eea, #764ba2);
        color: white;
        border-radius: 15px;
        padding: 25px;
        margin: 15px 0;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }
    .insight-box {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        border-radius: 15px;
        padding: 20px;
        margin: 10px 0;
    }
    .metric-highlight {
        font-size: 2.5rem;
        font-weight: 900;
        color: #3b82f6;
        text-shadow: 0 2px 4px rgba(59, 130, 246, 0.3);
    }
</style>

<!-- Page Content -->
<div class="min-h-screen bg-gradient-to-br from-indigo-50 via-purple-50 to-cyan-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Spectacular Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-gradient-to-r from-purple-600 via-blue-600 to-cyan-600 rounded-2xl shadow-2xl p-8 text-white">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="w-16 h-16 bg-white bg-opacity-20 rounded-xl flex items-center justify-center mr-6 backdrop-blur-sm">
                            <i class="fas fa-chart-line text-3xl"></i>
                        </div>
                        <div>
                            <h1 class="text-4xl font-black mb-2">Resultados Premium 360°</h1>
                            <p class="text-xl text-purple-100">Dashboard Ejecutivo de Liderazgo</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-3xl font-bold mb-1"><?= count($evaluaciones) ?></div>
                        <div class="text-purple-200">Evaluaciones Totales</div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$evaluacion_seleccionada): ?>
            <!-- Selección de Evaluación Mejorada -->
            <div class="bg-white rounded-2xl shadow-2xl p-8">
                <div class="text-center mb-8">
                    <h2 class="text-3xl font-bold text-gray-800 mb-4">
                        <i class="fas fa-rocket text-purple-600 mr-3"></i>
                        Selecciona una Evaluación
                    </h2>
                    <p class="text-gray-600 text-lg">Descubre insights profundos y visualizaciones espectaculares</p>
                </div>
                
                <?php if (empty($evaluaciones)): ?>
                    <div class="text-center py-16">
                        <div class="w-32 h-32 bg-gradient-to-br from-purple-400 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-chart-pie text-white text-5xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-700 mb-4">¡Empecemos con tu primera evaluación!</h3>
                        <p class="text-gray-500 mb-8 max-w-md mx-auto">Crea una evaluación 360° para desbloquear análisis avanzados y visualizaciones impresionantes</p>
                        <a href="crear_evaluacion.php" class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-purple-600 to-blue-600 text-white font-bold rounded-xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300">
                            <i class="fas fa-plus mr-3"></i>
                            Crear Nueva Evaluación
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($evaluaciones as $eval): ?>
                            <div class="bg-gradient-to-br from-white to-gray-50 rounded-xl p-6 border border-gray-200 hover:shadow-2xl transition-all duration-300 hover:scale-105">
                                <div class="flex items-center mb-4">
                                    <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-blue-600 rounded-xl flex items-center justify-center mr-4 shadow-lg">
                                        <span class="text-white text-xl font-bold">
                                            <?= strtoupper(substr($eval['empleado_nombre'], 0, 1)) ?>
                                        </span>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($eval['empleado_nombre']) ?></h3>
                                        <p class="text-gray-600"><?= htmlspecialchars($eval['puesto']) ?></p>
                                    </div>
                                </div>
                                
                                <div class="space-y-3 mb-6">
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-600">Progreso:</span>
                                        <div class="flex items-center">
                                            <?php $progreso = $eval['total_evaluadores'] > 0 ? ($eval['completados'] / $eval['total_evaluadores']) * 100 : 0; ?>
                                            <div class="w-20 bg-gray-200 rounded-full h-2 mr-2">
                                                <div class="bg-gradient-to-r from-green-400 to-blue-500 h-2 rounded-full" style="width: <?= $progreso ?>%"></div>
                                            </div>
                                            <span class="text-sm font-medium text-gray-700"><?= round($progreso) ?>%</span>
                                        </div>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500">Estado:</span>
                                        <span class="px-3 py-1 rounded-full text-xs font-bold <?= 
                                            $eval['estado'] == 'activa' ? 'bg-green-100 text-green-800' : 
                                            ($eval['estado'] == 'finalizada' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') 
                                        ?>">
                                            <?= ucfirst($eval['estado']) ?>
                                        </span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500">Evaluadores:</span>
                                        <span class="font-medium"><?= $eval['completados'] ?>/<?= $eval['total_evaluadores'] ?></span>
                                    </div>
                                </div>
                                
                                <a href="?ver=<?= $eval['id'] ?>" class="w-full bg-gradient-to-r from-purple-600 to-blue-600 text-white py-3 rounded-xl font-bold hover:shadow-xl transition-all duration-300 text-center block">
                                    <i class="fas fa-analytics mr-2"></i>
                                    Analizar Resultados
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- DASHBOARD PRINCIPAL ESPECTACULAR -->
            
            <!-- Hero Section del Evaluado -->
            <div class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 rounded-2xl shadow-2xl p-8 mb-8 text-white">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="w-24 h-24 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center mr-6 backdrop-blur-sm">
                            <span class="text-4xl font-black text-white">
                                <?= strtoupper(substr($evaluacion_seleccionada['empleado_nombre'], 0, 1)) ?>
                            </span>
                        </div>
                        <div>
                            <h2 class="text-4xl font-black mb-2"><?= htmlspecialchars($evaluacion_seleccionada['empleado_nombre']) ?></h2>
                            <p class="text-xl text-purple-100 mb-1"><?= htmlspecialchars($evaluacion_seleccionada['puesto']) ?></p>
                            <p class="text-purple-200"><?= htmlspecialchars($evaluacion_seleccionada['departamento']) ?> • Ficha: <?= $evaluacion_seleccionada['num_ficha'] ?></p>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-5xl font-black mb-2"><?= $estadisticas_avanzadas['promedio_global'] ?></div>
                        <div class="text-purple-100 text-lg">Score Global</div>
                        <div class="text-purple-200 text-sm"><?= $estadisticas_avanzadas['porcentaje_completado'] ?>% Completado</div>
                    </div>
                </div>
            </div>

            <!-- Métricas Clave -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="stat-card rounded-2xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-highlight text-white"><?= $estadisticas_avanzadas['total_evaluadores'] ?></div>
                            <div class="text-purple-100 font-medium">Evaluadores</div>
                        </div>
                        <i class="fas fa-users text-4xl text-white opacity-80"></i>
                    </div>
                </div>
                <div class="stat-card rounded-2xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-highlight text-white"><?= $estadisticas_avanzadas['total_respuestas'] ?></div>
                            <div class="text-purple-100 font-medium">Respuestas</div>
                        </div>
                        <i class="fas fa-clipboard-check text-4xl text-white opacity-80"></i>
                    </div>
                </div>
                <div class="stat-card rounded-2xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-highlight text-white"><?= $estadisticas_avanzadas['competencias_evaluadas'] ?></div>
                            <div class="text-purple-100 font-medium">Dimensiones</div>
                        </div>
                        <i class="fas fa-star text-4xl text-white opacity-80"></i>
                    </div>
                </div>
                <div class="stat-card rounded-2xl p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="metric-highlight text-white"><?= count($comentarios) ?></div>
                            <div class="text-purple-100 font-medium">Comentarios</div>
                        </div>
                        <i class="fas fa-comments text-4xl text-white opacity-80"></i>
                    </div>
                </div>
            </div>

            <!-- Insights Ejecutivos -->
            <?php if ($estadisticas_avanzadas['dimension_mas_fuerte'] && $estadisticas_avanzadas['dimension_mas_debil']): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="insight-box">
                    <div class="flex items-center mb-3">
                        <i class="fas fa-trophy text-yellow-300 text-2xl mr-3"></i>
                        <h3 class="text-xl font-bold">Fortaleza Principal</h3>
                    </div>
                    <p class="text-lg font-medium"><?= $estadisticas_avanzadas['dimension_mas_fuerte'] ?></p>
                    <p class="text-purple-100 text-sm mt-2">Dimensión con el puntaje más alto</p>
                </div>
                <div class="insight-box">
                    <div class="flex items-center mb-3">
                        <i class="fas fa-target text-red-300 text-2xl mr-3"></i>
                        <h3 class="text-xl font-bold">Oportunidad de Mejora</h3>
                    </div>
                    <p class="text-lg font-medium"><?= $estadisticas_avanzadas['dimension_mas_debil'] ?></p>
                    <p class="text-purple-100 text-sm mt-2">Área que requiere mayor atención</p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Visualización Radar de Competencias -->
            <div class="chart-container mb-8">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-radar text-purple-600 mr-3"></i>
                    Perfil de Liderazgo 360°
                </h3>
                <div class="relative">
                    <canvas id="radarChart" width="400" height="400"></canvas>
                </div>
            </div>

            <!-- Análisis Detallado por Dimensión -->
            <div class="space-y-6 mb-8">
                <h3 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-microscope text-purple-600 mr-3"></i>
                    Análisis Detallado por Dimensión
                </h3>
                
                <?php 
                // Ordenar por promedio descendente para mostrar fortalezas primero
                uasort($resultados, function($a, $b) {
                    return $b['promedio_general'] <=> $a['promedio_general'];
                });
                
                foreach ($resultados as $competencia => $data): 
                    $promedio = $data['promedio_general'];
                    $nivel = '';
                    $color_bg = '';
                    $color_text = '';
                    $icono = '';
                    
                    if ($promedio >= 4.5) {
                        $nivel = 'Excepcional';
                        $color_bg = 'bg-green-500';
                        $color_text = 'text-green-800';
                        $icono = 'fas fa-star';
                    } elseif ($promedio >= 4.0) {
                        $nivel = 'Muy Bueno';
                        $color_bg = 'bg-blue-500';
                        $color_text = 'text-blue-800';
                        $icono = 'fas fa-thumbs-up';
                    } elseif ($promedio >= 3.5) {
                        $nivel = 'Bueno';
                        $color_bg = 'bg-yellow-500';
                        $color_text = 'text-yellow-800';
                        $icono = 'fas fa-check';
                    } elseif ($promedio >= 3.0) {
                        $nivel = 'Aceptable';
                        $color_bg = 'bg-orange-500';
                        $color_text = 'text-orange-800';
                        $icono = 'fas fa-exclamation';
                    } else {
                        $nivel = 'Crítico';
                        $color_bg = 'bg-red-500';
                        $color_text = 'text-red-800';
                        $icono = 'fas fa-exclamation-triangle';
                    }
                ?>
                    <div class="competencia-card rounded-2xl p-8 shadow-xl">
                        <div class="flex items-start justify-between mb-6">
                            <div class="flex-1">
                                <div class="flex items-center mb-3">
                                    <span class="dimension-badge mr-4"><?= $data['orden'] ?></span>
                                    <h4 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($competencia) ?></h4>
                                </div>
                                <p class="text-gray-600 mb-4"><?= htmlspecialchars($data['descripcion']) ?></p>
                                
                                <!-- Escala Visual -->
                                <div class="mb-4">
                                    <div class="rating-scale relative">
                                        <div class="absolute top-0 left-0 w-2 h-8 bg-white rounded transform -translate-y-2 transition-all duration-500" 
                                             style="left: <?= ($promedio / 5) * 100 ?>%; margin-left: -4px;">
                                        </div>
                                    </div>
                                    <div class="flex justify-between text-xs text-gray-500 mt-1">
                                        <span>Crítico</span>
                                        <span>Aceptable</span>
                                        <span>Bueno</span>
                                        <span>Muy Bueno</span>
                                        <span>Excepcional</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center ml-8">
                                <div class="progress-circle mb-4" style="--progress: <?= ($promedio / 5) * 360 ?>deg;">
                                    <div class="text-center z-10">
                                        <div class="text-3xl font-black text-gray-800"><?= number_format($promedio, 1) ?></div>
                                        <div class="text-sm text-gray-600">de 5.0</div>
                                    </div>
                                </div>
                                <div class="flex items-center justify-center">
                                    <i class="<?= $icono ?> <?= $color_text ?> mr-2"></i>
                                    <span class="font-bold <?= $color_text ?>"><?= $nivel ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Desglose por Tipo de Evaluador -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <?php foreach ($data['tipos'] as $tipo => $valores): ?>
                                <div class="bg-gray-50 rounded-xl p-4 text-center">
                                    <div class="text-2xl font-bold text-gray-800 mb-1"><?= number_format($valores['promedio'], 1) ?></div>
                                    <div class="text-sm font-medium text-gray-600 mb-1"><?= $tipo ?></div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="<?= $color_bg ?> h-2 rounded-full" style="width: <?= ($valores['promedio'] / 5) * 100 ?>%"></div>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1"><?= $valores['total_respuestas'] ?> respuestas</div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (isset($data['desviacion_estandar']) && $data['desviacion_estandar'] > 0): ?>
                        <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                            <div class="text-sm text-blue-800">
                                <strong>Análisis de Consenso:</strong> 
                                Desviación estándar: <?= $data['desviacion_estandar'] ?> 
                                (Rango: <?= number_format($data['minimo'], 1) ?> - <?= number_format($data['maximo'], 1) ?>)
                                <?php if ($data['desviacion_estandar'] < 0.5): ?>
                                    - <span class="text-green-600 font-medium">Alto consenso entre evaluadores</span>
                                <?php elseif ($data['desviacion_estandar'] < 1.0): ?>
                                    - <span class="text-yellow-600 font-medium">Consenso moderado</span>
                                <?php else: ?>
                                    - <span class="text-red-600 font-medium">Opiniones divididas entre evaluadores</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Distribución de Respuestas -->
            <div class="chart-container mb-8">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-chart-bar text-purple-600 mr-3"></i>
                    Distribución de Respuestas
                </h3>
                <canvas id="distributionChart" width="400" height="200"></canvas>
            </div>

            <!-- Preguntas Críticas -->
            <?php if (!empty($datos_graficos['preguntas_criticas'])): ?>
            <div class="bg-red-50 border-l-4 border-red-500 rounded-xl p-6 mb-8">
                <h3 class="text-xl font-bold text-red-800 mb-4 flex items-center">
                    <i class="fas fa-exclamation-triangle mr-3"></i>
                    Áreas de Atención Inmediata
                </h3>
                <div class="space-y-3">
                    <?php foreach ($datos_graficos['preguntas_criticas'] as $pregunta): ?>
                        <div class="bg-white rounded-lg p-4 border border-red-200">
                            <div class="flex items-center justify-between">
                                <div class="flex-1">
                                    <span class="text-sm font-medium text-red-600">Pregunta <?= $pregunta['numero'] ?></span>
                                    <p class="text-gray-800 font-medium"><?= htmlspecialchars($pregunta['pregunta']) ?></p>
                                </div>
                                <div class="text-right ml-4">
                                    <div class="text-2xl font-bold text-red-600"><?= $pregunta['promedio'] ?></div>
                                    <div class="text-xs text-red-500">Promedio</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Comentarios Cualitativos Mejorados -->
            <?php if (!empty($comentarios)): ?>
            <div class="mb-8">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-quote-left text-purple-600 mr-3"></i>
                    Retroalimentación Cualitativa
                </h3>
                
                <div class="space-y-6">
                    <?php foreach ($comentarios as $comentario): ?>
                        <div class="comment-card">
                            <div class="flex items-center mb-6">
                                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-user text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="text-xl font-bold"><?= htmlspecialchars($comentario['nombre_evaluador']) ?></h4>
                                    <p class="text-purple-100"><?= htmlspecialchars($comentario['tipo_evaluador']) ?></p>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <?php if (!empty($comentario['fortalezas'])): ?>
                                    <div class="bg-white bg-opacity-10 rounded-xl p-4 backdrop-blur-sm">
                                        <h5 class="font-bold mb-3 flex items-center">
                                            <i class="fas fa-star text-yellow-300 mr-2"></i>
                                            Fortalezas
                                        </h5>
                                        <p class="text-white text-opacity-90"><?= nl2br(htmlspecialchars($comentario['fortalezas'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($comentario['areas_mejora'])): ?>
                                    <div class="bg-white bg-opacity-10 rounded-xl p-4 backdrop-blur-sm">
                                        <h5 class="font-bold mb-3 flex items-center">
                                            <i class="fas fa-arrow-up text-blue-300 mr-2"></i>
                                            Oportunidades
                                        </h5>
                                        <p class="text-white text-opacity-90"><?= nl2br(htmlspecialchars($comentario['areas_mejora'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($comentario['impacto_trabajo'])): ?>
                                    <div class="bg-white bg-opacity-10 rounded-xl p-4 backdrop-blur-sm">
                                        <h5 class="font-bold mb-3 flex items-center">
                                            <i class="fas fa-chart-line text-green-300 mr-2"></i>
                                            Impacto
                                        </h5>
                                        <p class="text-white text-opacity-90"><?= nl2br(htmlspecialchars($comentario['impacto_trabajo'])) ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($comentario['ejemplo_liderazgo'])): ?>
                                    <div class="bg-white bg-opacity-10 rounded-xl p-4 backdrop-blur-sm">
                                        <h5 class="font-bold mb-3 flex items-center">
                                            <i class="fas fa-lightbulb text-yellow-300 mr-2"></i>
                                            Liderazgo
                                        </h5>
                                        <p class="text-white text-opacity-90"><?= nl2br(htmlspecialchars($comentario['ejemplo_liderazgo'])) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Acciones Sugeridas -->
            <div class="bg-gradient-to-r from-green-500 to-blue-600 rounded-2xl p-8 text-white mb-8">
                <h3 class="text-2xl font-bold mb-6 flex items-center">
                    <i class="fas fa-rocket mr-3"></i>
                    Plan de Desarrollo Sugerido
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white bg-opacity-20 rounded-xl p-6 backdrop-blur-sm">
                        <h4 class="font-bold text-xl mb-3">Mantener Fortalezas</h4>
                        <p>Continuar desarrollando las dimensiones con mayor puntaje</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-xl p-6 backdrop-blur-sm">
                        <h4 class="font-bold text-xl mb-3">Coaching Específico</h4>
                        <p>Enfocar el desarrollo en las áreas identificadas como críticas</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-xl p-6 backdrop-blur-sm">
                        <h4 class="font-bold text-xl mb-3">Seguimiento</h4>
                        <p>Programar nueva evaluación en 6 meses para medir progreso</p>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if ($evaluacion_seleccionada): ?>
// Gráfico Radar
const radarData = {
    labels: [<?php foreach ($datos_graficos['radar_competencias'] as $comp): ?>'<?= addslashes($comp['competencia']) ?>',<?php endforeach; ?>],
    datasets: [{
        label: 'Evaluación 360°',
        data: [<?php foreach ($datos_graficos['radar_competencias'] as $comp): ?><?= $comp['valor'] ?>,<?php endforeach; ?>],
        backgroundColor: 'rgba(139, 69, 19, 0.2)',
        borderColor: 'rgba(139, 69, 19, 1)',
        pointBackgroundColor: 'rgba(139, 69, 19, 1)',
        pointBorderColor: '#fff',
        pointHoverBackgroundColor: '#fff',
        pointHoverBorderColor: 'rgba(139, 69, 19, 1)',
        borderWidth: 3,
        pointRadius: 6
    }]
};

const radarConfig = {
    type: 'radar',
    data: radarData,
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            r: {
                beginAtZero: true,
                max: 5,
                ticks: {
                    stepSize: 1,
                    font: { size: 12 }
                },
                grid: {
                    color: 'rgba(0,0,0,0.1)'
                },
                pointLabels: {
                    font: { size: 12, weight: 'bold' },
                    color: '#374151'
                }
            }
        }
    }
};

new Chart(document.getElementById('radarChart'), radarConfig);

// Gráfico de Distribución
const distributionData = {
    labels: ['1 - Nunca', '2 - Rara vez', '3 - A veces', '4 - Frecuentemente', '5 - Siempre'],
    datasets: [{
        label: 'Número de Respuestas',
        data: [
            <?= $datos_graficos['distribucion_respuestas'][1] ?>,
            <?= $datos_graficos['distribucion_respuestas'][2] ?>,
            <?= $datos_graficos['distribucion_respuestas'][3] ?>,
            <?= $datos_graficos['distribucion_respuestas'][4] ?>,
            <?= $datos_graficos['distribucion_respuestas'][5] ?>
        ],
        backgroundColor: [
            'rgba(255, 71, 87, 0.8)',
            'rgba(255, 165, 2, 0.8)',
            'rgba(255, 218, 121, 0.8)',
            'rgba(59, 130, 246, 0.8)',
            'rgba(34, 197, 94, 0.8)'
        ],
        borderColor: [
            'rgba(255, 71, 87, 1)',
            'rgba(255, 165, 2, 1)',
            'rgba(255, 218, 121, 1)',
            'rgba(59, 130, 246, 1)',
            'rgba(34, 197, 94, 1)'
        ],
        borderWidth: 2
    }]
};

const distributionConfig = {
    type: 'bar',
    data: distributionData,
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
};

new Chart(document.getElementById('distributionChart'), distributionConfig);
<?php endif; ?>
</script>

</main>
</body>
</html>