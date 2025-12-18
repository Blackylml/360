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
$comparativas = [];
$benchmarking = [];
$tendencias = [];
$kpis_ejecutivos = [];

if (isset($_GET['ver']) && $_GET['ver']) {
    $evaluacion_id = $_GET['ver'];
    
    // Verificar que la evaluación pertenece a la empresa
    $verificar_query = "SELECT e.id FROM evaluaciones e WHERE e.id = ? AND e.empresa_id = ?";
    $verificar_stmt = $db->prepare($verificar_query);
    $verificar_stmt->execute([$evaluacion_id, $empresa_defecto['id']]);
    
    if (!$verificar_stmt->fetch()) {
        header('Location: resultados_premium_ejecutivo_fixed.php');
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
              GROUP BY e.id, e.empresa_id, e.empleado_evaluado_id, e.codigo_evaluacion, e.qr_code, e.titulo, e.fecha_inicio, e.fecha_fin, e.estado, e.creado_por, e.fecha_creacion, emp.nombre, emp.puesto, emp.departamento, emp.num_ficha";
    $stmt = $db->prepare($query);
    $stmt->execute([$evaluacion_id]);
    $evaluacion_seleccionada = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($evaluacion_seleccionada) {
        // Obtener resultados por competencia y tipo
        $query = "SELECT 
                    c.id as competencia_id,
                    c.nombre as competencia_nombre,
                    c.descripcion as competencia_descripcion,
                    c.orden,
                    te.id as tipo_evaluador_id,
                    te.nombre as tipo_evaluador,
                    re.promedio_competencia,
                    re.total_respuestas
                  FROM resultados_evaluacion re
                  JOIN competencias c ON re.competencia_id = c.id
                  JOIN tipos_evaluador te ON re.tipo_evaluador_id = te.id
                  WHERE re.evaluacion_id = ? AND c.nombre != 'Comentarios Abiertos'
                  ORDER BY c.orden, te.id";
        $stmt = $db->prepare($query);
        $stmt->execute([$evaluacion_id]);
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
                    'orden' => $resultado['orden']
                ];
            }
            
            $resultados[$comp]['tipos'][$resultado['tipo_evaluador']] = [
                'promedio' => $resultado['promedio_competencia'],
                'total_respuestas' => $resultado['total_respuestas']
            ];
        }
        
        // Calcular estadísticas avanzadas por competencia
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
                
                // Calcular métricas estadísticas avanzadas
                if (count($valores) > 1) {
                    $media = $data['promedio_general'];
                    $varianza = array_sum(array_map(function($x) use ($media) { 
                        return pow($x - $media, 2); 
                    }, $valores)) / (count($valores) - 1);
                    $data['desviacion_estandar'] = round(sqrt($varianza), 2);
                    $data['coeficiente_variacion'] = $media > 0 ? round(($data['desviacion_estandar'] / $media) * 100, 1) : 0;
                } else {
                    $data['desviacion_estandar'] = 0;
                    $data['coeficiente_variacion'] = 0;
                }
                
                $data['maximo'] = max($valores);
                $data['minimo'] = min($valores);
                $data['rango'] = $data['maximo'] - $data['minimo'];
                
                // Calcular percentiles
                sort($valores);
                $n = count($valores);
                $data['percentil_25'] = $n > 0 ? $valores[floor($n * 0.25)] : 0;
                $data['percentil_75'] = $n > 0 ? $valores[floor($n * 0.75)] : 0;
                $data['rango_intercuartil'] = $data['percentil_75'] - $data['percentil_25'];
                
                // Nivel de madurez
                $data['nivel_madurez'] = '';
                if ($data['promedio_general'] >= 4.5) $data['nivel_madurez'] = 'Líder Transformacional';
                elseif ($data['promedio_general'] >= 4.0) $data['nivel_madurez'] = 'Líder Avanzado';
                elseif ($data['promedio_general'] >= 3.5) $data['nivel_madurez'] = 'Líder Competente';
                elseif ($data['promedio_general'] >= 3.0) $data['nivel_madurez'] = 'Líder en Desarrollo';
                else $data['nivel_madurez'] = 'Requiere Desarrollo Urgente';
                
                // Índice de riesgo (basado en promedio bajo y alta variabilidad)
                $data['indice_riesgo'] = 0;
                if ($data['promedio_general'] < 3.0) $data['indice_riesgo'] += 40;
                if ($data['desviacion_estandar'] > 1.0) $data['indice_riesgo'] += 30;
                if ($data['rango'] > 2.0) $data['indice_riesgo'] += 20;
                if ($data['coeficiente_variacion'] > 25) $data['indice_riesgo'] += 10;
                
                // Potencial de liderazgo (score compuesto)
                $data['potencial_liderazgo'] = round(
                    ($data['promedio_general'] * 0.6) + 
                    ((5 - $data['desviacion_estandar']) * 0.2) + 
                    (($data['maximo'] / 5) * 0.2), 2
                );
            }
        }
        
        // BENCHMARKING Y COMPARATIVAS
        // Obtener promedios de la industria (simulado para demo)
        $benchmarks_industria = [
            'Liderazgo Estratégico' => 3.8,
            'Trabajo en Equipo y Colaboración' => 4.1,
            'Comunicación' => 3.9,
            'Orientación a Resultados' => 4.0,
            'Toma de Decisiones' => 3.7,
            'Gestión y Desarrollo de Talento' => 3.6,
            'Ética, Integridad y Valores' => 4.3,
            'Gestión del Cambio e Innovación' => 3.4
        ];
        
        // Calcular comparativas vs benchmark
        foreach ($resultados as $comp => &$data) {
            if (isset($benchmarks_industria[$comp])) {
                $data['benchmark_industria'] = $benchmarks_industria[$comp];
                $data['diferencia_benchmark'] = round($data['promedio_general'] - $benchmarks_industria[$comp], 2);
                $data['posicion_percentil'] = round((($data['promedio_general'] - 1) / 4) * 100, 0);
                
                if ($data['diferencia_benchmark'] > 0.5) $data['benchmark_status'] = 'superior';
                elseif ($data['diferencia_benchmark'] > -0.3) $data['benchmark_status'] = 'competitivo';
                else $data['benchmark_status'] = 'por_debajo';
            }
        }
        
        // KPIs EJECUTIVOS
        $total_respuestas = 0;
        $suma_global = 0;
        
        $query = "SELECT calificacion FROM respuestas r 
                  JOIN evaluaciones e ON r.evaluacion_id = e.id 
                  JOIN preguntas p ON r.pregunta_id = p.id
                  JOIN competencias c ON p.competencia_id = c.id
                  WHERE r.evaluacion_id = ? AND c.nombre != 'Comentarios Abiertos'";
        $stmt = $db->prepare($query);
        $stmt->execute([$evaluacion_id]);
        $todas_respuestas = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($todas_respuestas)) {
            $total_respuestas = count($todas_respuestas);
            $suma_global = array_sum($todas_respuestas);
            $promedio_global = $suma_global / $total_respuestas;
            
            // Calcular distribución
            $distribucion = array_count_values($todas_respuestas);
            $respuestas_positivas = ($distribucion[4] ?? 0) + ($distribucion[5] ?? 0);
            $respuestas_neutrales = $distribucion[3] ?? 0;
            $respuestas_negativas = ($distribucion[1] ?? 0) + ($distribucion[2] ?? 0);
            
            $kpis_ejecutivos = [
                'leadership_score' => round($promedio_global, 2),
                'leadership_index' => round(($promedio_global / 5) * 100, 1),
                'engagement_ratio' => round(($respuestas_positivas / $total_respuestas) * 100, 1),
                'risk_ratio' => round(($respuestas_negativas / $total_respuestas) * 100, 1),
                'consistency_index' => round((1 - (array_sum(array_map(function($comp) {
                    return $comp['desviacion_estandar'] ?? 0;
                }, $resultados)) / count($resultados)) / 2) * 100, 1),
                'readiness_level' => $promedio_global >= 4.0 ? 'Alto' : ($promedio_global >= 3.5 ? 'Medio' : 'Bajo'),
                'development_priority' => count(array_filter($resultados, function($comp) {
                    return $comp['promedio_general'] < 3.5;
                })),
                'strengths_count' => count(array_filter($resultados, function($comp) {
                    return $comp['promedio_general'] >= 4.0;
                })),
                'competencias_criticas' => count(array_filter($resultados, function($comp) {
                    return $comp['promedio_general'] < 3.0;
                })),
                'total_evaluadores' => $evaluacion_seleccionada['evaluadores_completados'],
                'cobertura_evaluacion' => round(($evaluacion_seleccionada['evaluadores_completados'] / max($evaluacion_seleccionada['total_evaluadores'], 1)) * 100, 1)
            ];
        }
        
        // ANÁLISIS DE TENDENCIAS (simulado para demo)
        $tendencias = [
            'ultimos_6_meses' => [
                'crecimiento_liderazgo' => '+12%',
                'areas_mejora' => 2,
                'evaluaciones_completadas' => 8
            ],
            'predicciones' => [
                'potencial_promocion' => $promedio_global >= 4.2 ? 'Alto' : ($promedio_global >= 3.8 ? 'Medio' : 'Bajo'),
                'riesgo_rotacion' => $promedio_global < 3.0 ? 'Alto' : 'Bajo',
                'tiempo_desarrollo' => $promedio_global >= 4.0 ? '3-6 meses' : '6-12 meses'
            ]
        ];
        
        // Procesar datos para gráficos avanzados
        $datos_graficos = [
            'radar_competencias' => [],
            'distribucion_respuestas' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            'preguntas_criticas' => [],
            'matriz_riesgo_impacto' => [],
            'benchmarking_chart' => [],
            'evolucion_temporal' => [],
            'correlacion_competencias' => []
        ];
        
        // Datos para gráfico radar y benchmarking
        foreach ($resultados as $comp => $data) {
            if ($data['promedio_general'] > 0) {
                $datos_graficos['radar_competencias'][] = [
                    'competencia' => $comp,
                    'valor' => $data['promedio_general'],
                    'benchmark' => $data['benchmark_industria'] ?? 3.5
                ];
                
                $datos_graficos['benchmarking_chart'][] = [
                    'competencia' => substr($comp, 0, 20),
                    'actual' => $data['promedio_general'],
                    'benchmark' => $data['benchmark_industria'] ?? 3.5,
                    'diferencia' => $data['diferencia_benchmark'] ?? 0
                ];
                
                // Matriz de riesgo vs impacto
                $datos_graficos['matriz_riesgo_impacto'][] = [
                    'competencia' => $comp,
                    'riesgo' => $data['indice_riesgo'],
                    'impacto' => $data['promedio_general'] * 20, // Simular impacto
                    'prioridad' => $data['indice_riesgo'] > 50 ? 'Alta' : ($data['indice_riesgo'] > 25 ? 'Media' : 'Baja')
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
          GROUP BY e.id, e.empresa_id, e.empleado_evaluado_id, e.codigo_evaluacion, e.qr_code, e.titulo, e.fecha_inicio, e.fecha_fin, e.estado, e.creado_por, e.fecha_creacion, emp.nombre, emp.puesto
          ORDER BY e.fecha_creacion DESC";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$evaluaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Dashboard Ejecutivo Premium - Evaluación 360° Liderazgo';
$base_url = '/web/360/';
include '../includes/header_auth.php';
?>

<!-- Custom Styles for Executive Dashboard -->
<style>
    .executive-card { 
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
        transition: all 0.4s ease; 
        border-radius: 20px;
        overflow: hidden;
    }
    .executive-card:hover { 
        transform: translateY(-10px) scale(1.02); 
        box-shadow: 0 25px 50px rgba(102, 126, 234, 0.4); 
    }
    .kpi-card {
        background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
        border: 2px solid transparent;
        background-clip: padding-box;
        transition: all 0.3s ease;
        position: relative;
    }
    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        border-radius: inherit;
        background: linear-gradient(45deg, #ff6b6b, #4bc0c8, #c471f5, #fa709a);
        z-index: -1;
        margin: -2px;
    }
    .kpi-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    }
    .metric-xl {
        font-size: 3.5rem;
        font-weight: 900;
        background: linear-gradient(45deg, #667eea, #764ba2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        text-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
    }
    .chart-container-exec {
        background: linear-gradient(145deg, #f8fafc 0%, #ffffff 100%);
        border-radius: 25px;
        padding: 40px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        border: 1px solid rgba(255,255,255,0.2);
    }
    .insight-premium {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        border-radius: 20px;
        padding: 30px;
        margin: 20px 0;
        box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
        position: relative;
        overflow: hidden;
    }
    .leadership-level-1 { background: linear-gradient(45deg, #ef4444, #dc2626); }
    .leadership-level-2 { background: linear-gradient(45deg, #f59e0b, #d97706); }
    .leadership-level-3 { background: linear-gradient(45deg, #3b82f6, #2563eb); }
    .leadership-level-4 { background: linear-gradient(45deg, #8b5cf6, #7c3aed); }
    .leadership-level-5 { background: linear-gradient(45deg, #10b981, #059669); }
    .benchmark-superior { border-left: 5px solid #10b981; background: linear-gradient(90deg, #ecfdf5, #ffffff); }
    .benchmark-competitivo { border-left: 5px solid #f59e0b; background: linear-gradient(90deg, #fffbeb, #ffffff); }
    .benchmark-por_debajo { border-left: 5px solid #ef4444; background: linear-gradient(90deg, #fef2f2, #ffffff); }
</style>

<!-- Page Content -->
<div class="min-h-screen bg-gradient-to-br from-indigo-50 via-purple-50 to-cyan-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Executive Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-gradient-to-r from-purple-600 via-blue-600 to-cyan-600 rounded-3xl shadow-2xl p-8 text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-5 rounded-full -mr-32 -mt-32"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-20 h-20 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center mr-8 backdrop-blur-sm">
                                <i class="fas fa-chess-king text-4xl"></i>
                            </div>
                            <div>
                                <h1 class="text-5xl font-black mb-3">Dashboard Ejecutivo</h1>
                                <p class="text-2xl text-purple-100">Inteligencia de Liderazgo 360°</p>
                                <p class="text-purple-200 text-lg mt-2">Análisis Avanzado • Benchmarking • Predictive Analytics</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-4xl font-bold mb-2"><?= count($evaluaciones) ?></div>
                            <div class="text-purple-200 text-lg">Evaluaciones</div>
                            <div class="text-purple-300 text-sm">En el Sistema</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$evaluacion_seleccionada): ?>
            <!-- Selección de Evaluación Ejecutiva -->
            <div class="bg-white rounded-3xl shadow-2xl p-10">
                <div class="text-center mb-10">
                    <h2 class="text-4xl font-bold text-gray-800 mb-6">
                        <i class="fas fa-analytics text-purple-600 mr-4"></i>
                        Selecciona una Evaluación para Análisis Ejecutivo
                    </h2>
                    <p class="text-gray-600 text-xl">Accede a insights avanzados, benchmarking competitivo y análisis predictivo</p>
                </div>
                
                <?php if (empty($evaluaciones)): ?>
                    <div class="text-center py-20">
                        <div class="w-40 h-40 bg-gradient-to-br from-purple-400 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-8">
                            <i class="fas fa-chart-line text-white text-6xl"></i>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-700 mb-6">¡Inicia tu Análisis de Liderazgo!</h3>
                        <p class="text-gray-500 mb-10 max-w-lg mx-auto text-lg">Crea una evaluación 360° para acceder a nuestro dashboard ejecutivo con análisis predictivos y comparativas de industria</p>
                        <a href="crear_evaluacion.php" class="inline-flex items-center px-10 py-5 bg-gradient-to-r from-purple-600 to-blue-600 text-white font-bold rounded-2xl hover:shadow-2xl transform hover:scale-105 transition-all duration-300 text-lg">
                            <i class="fas fa-rocket mr-4"></i>
                            Crear Primera Evaluación
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <?php foreach ($evaluaciones as $eval): ?>
                            <div class="executive-card p-8 text-white">
                                <div class="flex items-center mb-6">
                                    <div class="w-16 h-16 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center mr-5 shadow-lg">
                                        <span class="text-white text-2xl font-bold">
                                            <?= strtoupper(substr($eval['empleado_nombre'], 0, 1)) ?>
                                        </span>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-white text-xl"><?= htmlspecialchars($eval['empleado_nombre']) ?></h3>
                                        <p class="text-purple-100 text-lg"><?= htmlspecialchars($eval['puesto']) ?></p>
                                    </div>
                                </div>
                                
                                <div class="space-y-4 mb-8">
                                    <div class="bg-white bg-opacity-10 rounded-xl p-4 backdrop-blur-sm">
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-purple-100">Progreso de Evaluación:</span>
                                            <?php $progreso = $eval['total_evaluadores'] > 0 ? ($eval['completados'] / $eval['total_evaluadores']) * 100 : 0; ?>
                                            <span class="text-white font-bold"><?= round($progreso) ?>%</span>
                                        </div>
                                        <div class="w-full bg-white bg-opacity-20 rounded-full h-3">
                                            <div class="bg-gradient-to-r from-yellow-400 to-green-400 h-3 rounded-full transition-all duration-500" style="width: <?= $progreso ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-4">
                                        <div class="text-center">
                                            <div class="text-3xl font-bold text-white"><?= $eval['completados'] ?></div>
                                            <div class="text-purple-200 text-sm">Evaluadores</div>
                                        </div>
                                        <div class="text-center">
                                            <div class="text-3xl font-bold text-white"><?= $eval['total_evaluadores'] ?></div>
                                            <div class="text-purple-200 text-sm">Total</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <a href="?ver=<?= $eval['id'] ?>" class="w-full bg-white bg-opacity-20 backdrop-blur-sm text-white py-4 rounded-2xl font-bold hover:bg-opacity-30 transition-all duration-300 text-center block text-lg">
                                    <i class="fas fa-chart-line mr-3"></i>
                                    Análisis Ejecutivo
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- EXECUTIVE DASHBOARD PRINCIPAL -->
            
            <!-- Hero Section del Evaluado -->
            <div class="bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 rounded-3xl shadow-2xl p-10 mb-10 text-white relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-full bg-black opacity-10"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-28 h-28 bg-white bg-opacity-20 rounded-3xl flex items-center justify-center mr-8 backdrop-blur-sm">
                                <span class="text-5xl font-black text-white">
                                    <?= strtoupper(substr($evaluacion_seleccionada['empleado_nombre'], 0, 1)) ?>
                                </span>
                            </div>
                            <div>
                                <h2 class="text-5xl font-black mb-3"><?= htmlspecialchars($evaluacion_seleccionada['empleado_nombre']) ?></h2>
                                <p class="text-2xl text-purple-100 mb-2"><?= htmlspecialchars($evaluacion_seleccionada['puesto']) ?></p>
                                <p class="text-purple-200 text-lg"><?= htmlspecialchars($evaluacion_seleccionada['departamento']) ?> • Ficha: <?= $evaluacion_seleccionada['num_ficha'] ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-6xl font-black mb-3"><?= $kpis_ejecutivos['leadership_score'] ?? '0.0' ?></div>
                            <div class="text-purple-100 text-2xl mb-2">Leadership Score</div>
                            <div class="text-purple-200 text-lg"><?= $kpis_ejecutivos['cobertura_evaluacion'] ?? '0' ?>% Cobertura</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPIs Ejecutivos Principales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-10">
                <div class="kpi-card rounded-2xl p-8">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <div class="metric-xl"><?= $kpis_ejecutivos['leadership_index'] ?? 0 ?>%</div>
                            <div class="text-gray-600 font-bold text-lg">Leadership Index</div>
                        </div>
                        <i class="fas fa-crown text-5xl text-purple-500 opacity-80"></i>
                    </div>
                    <div class="text-sm text-gray-500">
                        Nivel: <?= $kpis_ejecutivos['readiness_level'] ?? 'N/A' ?>
                    </div>
                </div>
                
                <div class="kpi-card rounded-2xl p-8">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <div class="metric-xl"><?= $kpis_ejecutivos['engagement_ratio'] ?? 0 ?>%</div>
                            <div class="text-gray-600 font-bold text-lg">Engagement Ratio</div>
                        </div>
                        <i class="fas fa-chart-line text-5xl text-green-500 opacity-80"></i>
                    </div>
                    <div class="text-sm text-gray-500">
                        Respuestas positivas (4-5)
                    </div>
                </div>
                
                <div class="kpi-card rounded-2xl p-8">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <div class="metric-xl text-red-500"><?= $kpis_ejecutivos['risk_ratio'] ?? 0 ?>%</div>
                            <div class="text-gray-600 font-bold text-lg">Risk Ratio</div>
                        </div>
                        <i class="fas fa-exclamation-triangle text-5xl text-red-500 opacity-80"></i>
                    </div>
                    <div class="text-sm text-gray-500">
                        Respuestas críticas (1-2)
                    </div>
                </div>
                
                <div class="kpi-card rounded-2xl p-8">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <div class="metric-xl"><?= $kpis_ejecutivos['consistency_index'] ?? 0 ?>%</div>
                            <div class="text-gray-600 font-bold text-lg">Consistency Index</div>
                        </div>
                        <i class="fas fa-balance-scale text-5xl text-blue-500 opacity-80"></i>
                    </div>
                    <div class="text-sm text-gray-500">
                        Consenso entre evaluadores
                    </div>
                </div>
            </div>

            <!-- Insights Estratégicos Premium -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-10">
                <div class="insight-premium">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-bullseye text-yellow-300 text-3xl mr-4"></i>
                        <h3 class="text-2xl font-bold">Potencial de Liderazgo</h3>
                    </div>
                    <?php
                    $potencial_promedio = 0;
                    $count = 0;
                    foreach ($resultados as $comp => $data) {
                        if (isset($data['potencial_liderazgo'])) {
                            $potencial_promedio += $data['potencial_liderazgo'];
                            $count++;
                        }
                    }
                    $potencial_promedio = $count > 0 ? round($potencial_promedio / $count, 1) : 0;
                    ?>
                    <p class="text-3xl font-bold mb-2"><?= $potencial_promedio ?>/5.0</p>
                    <p class="text-purple-100 text-lg">Score compuesto de potencial</p>
                </div>
                
                <div class="insight-premium">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-trending-up text-green-300 text-3xl mr-4"></i>
                        <h3 class="text-2xl font-bold">Predicción de Desarrollo</h3>
                    </div>
                    <p class="text-3xl font-bold mb-2"><?= $tendencias['predicciones']['tiempo_desarrollo'] ?? 'N/A' ?></p>
                    <p class="text-purple-100 text-lg">Tiempo estimado para siguiente nivel</p>
                </div>
                
                <div class="insight-premium">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-flag text-red-300 text-3xl mr-4"></i>
                        <h3 class="text-2xl font-bold">Prioridades de Desarrollo</h3>
                    </div>
                    <p class="text-3xl font-bold mb-2"><?= $kpis_ejecutivos['development_priority'] ?? 0 ?></p>
                    <p class="text-purple-100 text-lg">Competencias requieren atención</p>
                </div>
            </div>

            <!-- Benchmarking vs Industria -->
            <?php if (!empty($datos_graficos['benchmarking_chart'])): ?>
            <div class="chart-container-exec mb-10">
                <h3 class="text-3xl font-bold text-gray-800 mb-8 flex items-center">
                    <i class="fas fa-industry text-purple-600 mr-4"></i>
                    Benchmarking vs Industria
                </h3>
                <div class="relative mb-6">
                    <canvas id="benchmarkChart" width="400" height="300"></canvas>
                </div>
                <div class="text-center text-gray-600">
                    <p class="text-lg">Comparación con promedios de la industria de liderazgo ejecutivo</p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Matriz de Riesgo vs Impacto -->
            <?php if (!empty($datos_graficos['matriz_riesgo_impacto'])): ?>
            <div class="chart-container-exec mb-10">
                <h3 class="text-3xl font-bold text-gray-800 mb-8 flex items-center">
                    <i class="fas fa-crosshairs text-red-600 mr-4"></i>
                    Matriz de Riesgo vs Impacto
                </h3>
                <div class="relative">
                    <canvas id="riskMatrix" width="400" height="400"></canvas>
                </div>
                <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-red-500 text-white rounded-xl p-4 text-center">
                        <div class="text-2xl font-bold">Prioridad Alta</div>
                        <div class="text-sm opacity-90">Alto riesgo, Alto impacto</div>
                    </div>
                    <div class="bg-yellow-500 text-white rounded-xl p-4 text-center">
                        <div class="text-2xl font-bold">Prioridad Media</div>
                        <div class="text-sm opacity-90">Riesgo/Impacto moderado</div>
                    </div>
                    <div class="bg-green-500 text-white rounded-xl p-4 text-center">
                        <div class="text-2xl font-bold">Prioridad Baja</div>
                        <div class="text-sm opacity-90">Bajo riesgo, Bajo impacto</div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Análisis de Madurez de Liderazgo -->
            <?php if (!empty($resultados)): ?>
            <div class="space-y-8 mb-10">
                <h3 class="text-3xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-graduation-cap text-purple-600 mr-4"></i>
                    Análisis de Madurez de Liderazgo
                </h3>
                
                <?php 
                foreach ($resultados as $competencia => $data): 
                    $nivel_class = '';
                    if ($data['promedio_general'] >= 4.5) $nivel_class = 'leadership-level-5';
                    elseif ($data['promedio_general'] >= 4.0) $nivel_class = 'leadership-level-4';
                    elseif ($data['promedio_general'] >= 3.5) $nivel_class = 'leadership-level-3';
                    elseif ($data['promedio_general'] >= 3.0) $nivel_class = 'leadership-level-2';
                    else $nivel_class = 'leadership-level-1';
                    
                    $benchmark_class = '';
                    if (isset($data['benchmark_status'])) {
                        $benchmark_class = 'benchmark-' . $data['benchmark_status'];
                    }
                ?>
                    <div class="<?= $benchmark_class ?> rounded-3xl p-10 shadow-xl">
                        <div class="flex items-start justify-between mb-8">
                            <div class="flex-1">
                                <div class="flex items-center mb-4">
                                    <span class="<?= $nivel_class ?> text-white px-6 py-3 rounded-2xl font-bold text-lg mr-6"><?= $data['orden'] ?></span>
                                    <h4 class="text-3xl font-bold text-gray-800"><?= htmlspecialchars($competencia) ?></h4>
                                </div>
                                <p class="text-gray-600 mb-6 text-lg"><?= htmlspecialchars($data['descripcion']) ?></p>
                                
                                <!-- Métricas Avanzadas -->
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-6">
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-gray-800"><?= number_format($data['potencial_liderazgo'] ?? 0, 1) ?></div>
                                        <div class="text-sm text-gray-600">Potencial</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-gray-800"><?= $data['indice_riesgo'] ?? 0 ?>%</div>
                                        <div class="text-sm text-gray-600">Índice Riesgo</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-gray-800"><?= $data['coeficiente_variacion'] ?? 0 ?>%</div>
                                        <div class="text-sm text-gray-600">Variabilidad</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-gray-800"><?= number_format($data['diferencia_benchmark'] ?? 0, 1) ?></div>
                                        <div class="text-sm text-gray-600">vs Benchmark</div>
                                    </div>
                                </div>
                                
                                <!-- Nivel de Madurez -->
                                <div class="bg-gray-50 rounded-2xl p-6">
                                    <h5 class="font-bold text-gray-800 mb-3 text-xl">Nivel de Madurez</h5>
                                    <div class="flex items-center">
                                        <span class="<?= $nivel_class ?> text-white px-4 py-2 rounded-xl font-bold mr-4">
                                            <?= $data['nivel_madurez'] ?? 'N/A' ?>
                                        </span>
                                        <div class="flex-1">
                                            <div class="w-full bg-gray-200 rounded-full h-3">
                                                <div class="<?= $nivel_class ?> h-3 rounded-full transition-all duration-500" style="width: <?= ($data['promedio_general'] / 5) * 100 ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center ml-10">
                                <div class="w-32 h-32 rounded-full <?= $nivel_class ?> flex items-center justify-center mb-4 shadow-2xl">
                                    <div class="text-center">
                                        <div class="text-4xl font-black text-white"><?= number_format($data['promedio_general'], 1) ?></div>
                                        <div class="text-sm text-white opacity-90">de 5.0</div>
                                    </div>
                                </div>
                                <div class="text-lg font-bold text-gray-800"><?= $data['posicion_percentil'] ?? 0 ?>° Percentil</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if ($evaluacion_seleccionada && !empty($datos_graficos['benchmarking_chart'])): ?>
// Gráfico de Benchmarking
const benchmarkData = {
    labels: [<?php foreach ($datos_graficos['benchmarking_chart'] as $item): ?>'<?= addslashes($item['competencia']) ?>',<?php endforeach; ?>],
    datasets: [
        {
            label: 'Mi Evaluación',
            data: [<?php foreach ($datos_graficos['benchmarking_chart'] as $item): ?><?= $item['actual'] ?>,<?php endforeach; ?>],
            backgroundColor: 'rgba(102, 126, 234, 0.8)',
            borderColor: 'rgba(102, 126, 234, 1)',
            borderWidth: 2,
            borderRadius: 8
        },
        {
            label: 'Benchmark Industria',
            data: [<?php foreach ($datos_graficos['benchmarking_chart'] as $item): ?><?= $item['benchmark'] ?>,<?php endforeach; ?>],
            backgroundColor: 'rgba(255, 165, 2, 0.8)',
            borderColor: 'rgba(255, 165, 2, 1)',
            borderWidth: 2,
            borderRadius: 8
        }
    ]
};

const benchmarkConfig = {
    type: 'bar',
    data: benchmarkData,
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    font: { size: 14, weight: 'bold' }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                max: 5,
                ticks: {
                    stepSize: 1,
                    font: { size: 12 }
                }
            },
            x: {
                ticks: {
                    font: { size: 11 }
                }
            }
        }
    }
};

new Chart(document.getElementById('benchmarkChart'), benchmarkConfig);

// Matriz de Riesgo vs Impacto
const riskData = {
    datasets: [{
        label: 'Competencias',
        data: [
            <?php foreach ($datos_graficos['matriz_riesgo_impacto'] as $item): ?>
            {
                x: <?= $item['riesgo'] ?>,
                y: <?= $item['impacto'] ?>,
                competencia: '<?= addslashes($item['competencia']) ?>'
            },
            <?php endforeach; ?>
        ],
        backgroundColor: function(context) {
            const value = context.parsed;
            if (value.x > 50 && value.y > 60) return 'rgba(239, 68, 68, 0.8)'; // Alta prioridad
            if (value.x > 25 || value.y > 40) return 'rgba(245, 158, 11, 0.8)'; // Media prioridad
            return 'rgba(16, 185, 129, 0.8)'; // Baja prioridad
        },
        borderColor: function(context) {
            const value = context.parsed;
            if (value.x > 50 && value.y > 60) return 'rgba(239, 68, 68, 1)';
            if (value.x > 25 || value.y > 40) return 'rgba(245, 158, 11, 1)';
            return 'rgba(16, 185, 129, 1)';
        },
        borderWidth: 3,
        pointRadius: 12,
        pointHoverRadius: 15
    }]
};

const riskConfig = {
    type: 'scatter',
    data: riskData,
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.raw.competencia + 
                               ' - Riesgo: ' + context.parsed.x + 
                               '%, Impacto: ' + context.parsed.y + '%';
                    }
                }
            }
        },
        scales: {
            x: {
                title: {
                    display: true,
                    text: 'Índice de Riesgo (%)',
                    font: { size: 16, weight: 'bold' }
                },
                min: 0,
                max: 100
            },
            y: {
                title: {
                    display: true,
                    text: 'Impacto en el Negocio (%)',
                    font: { size: 16, weight: 'bold' }
                },
                min: 0,
                max: 100
            }
        }
    }
};

new Chart(document.getElementById('riskMatrix'), riskConfig);
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>