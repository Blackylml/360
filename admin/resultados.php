<?php
$page_title = 'Resultados de Evaluaciones - Evaluación 360°';
require_once '../includes/header_auth.php';
require_once '../classes/Evaluacion.php';

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

// Get default company
$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

// Obtener evaluaciones de la empresa por defecto
$query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento,
                 COUNT(DISTINCT ea.id) as total_evaluadores,
                 COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as completadas,
                 AVG(CASE WHEN re.promedio_competencia IS NOT NULL THEN re.promedio_competencia END) as promedio_general
          FROM evaluaciones e 
          JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
          LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
          LEFT JOIN resultados_evaluacion re ON e.id = re.evaluacion_id
          WHERE e.empresa_id = ?
          GROUP BY e.id, e.empresa_id, e.empleado_evaluado_id, e.codigo_evaluacion, e.qr_code, e.titulo, e.fecha_inicio, e.fecha_fin, e.estado, e.creado_por, e.fecha_creacion, emp.nombre, emp.puesto, emp.departamento
          ORDER BY e.fecha_creacion DESC";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$evaluaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$evaluacion_seleccionada = null;
$resultados = [];
$resultados_graficas = [];

if (isset($_GET['ver']) && $_GET['ver']) {
    $evaluacion_id = $_GET['ver'];
    
    // Verificar que la evaluación pertenece a la empresa por defecto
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
        // Usar el nuevo método con comparación
        $evaluacion = new Evaluacion($db);
        $evaluacion->id = $evaluacion_id;
        $evaluacion->empresa_id = $evaluacion_seleccionada['empresa_id'];
        $resultados_completos = $evaluacion->obtenerResultadosConComparacion();
        
        // Debug: verificar si hay resultados
        // Verificar si hay evaluadores asignados y respuestas
        $debug_query = "SELECT 
                            COUNT(ea.id) as total_evaluadores,
                            COUNT(CASE WHEN ea.completada = 1 THEN 1 END) as completadas,
                            COUNT(r.id) as total_respuestas
                        FROM evaluadores_asignados ea
                        LEFT JOIN respuestas r ON ea.id = r.evaluador_asignado_id
                        WHERE ea.evaluacion_id = ?";
        $debug_stmt = $db->prepare($debug_query);
        $debug_stmt->execute([$evaluacion_id]);
        $debug_info = $debug_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Organizar datos para gráficas y cálculos
        $resultados_graficas = [];
        $promedios_generales = [];
        $datos_autoevaluacion = [];
        $gaps_percepcion = [];
        
        foreach ($resultados_completos as $resultado) {
            $competencia = $resultado['competencia'];
            
            // Datos por competencia para gráficas
            $resultados_graficas[$competencia] = [];
            
            // Agregar promedio general (sin autoevaluación)
            if (!is_null($resultado['promedio_general'])) {
                $resultados_graficas[$competencia]['Promedio General'] = round($resultado['promedio_general'], 2);
            }
            
            // Agregar autoevaluación separada
            if (!is_null($resultado['promedio_autoevaluacion'])) {
                $datos_autoevaluacion[$competencia] = round($resultado['promedio_autoevaluacion'], 2);
                $resultados_graficas[$competencia]['Autoevaluación'] = round($resultado['promedio_autoevaluacion'], 2);
            }
            
            // Gap de percepción
            if (!is_null($resultado['diferencia_gap'])) {
                $gaps_percepcion[$competencia] = round($resultado['diferencia_gap'], 2);
            }
            
            // Detalles por tipo de evaluador
            foreach ($resultado['por_tipo'] as $tipo => $datos) {
                $resultados_graficas[$competencia][$tipo] = round($datos['promedio'], 2);
                
                // Calcular promedios generales por tipo (excluyendo autoevaluación del cálculo general)
                if ($tipo !== 'autoevaluacion') {
                    if (!isset($promedios_generales[$tipo])) {
                        $promedios_generales[$tipo] = [];
                    }
                    $promedios_generales[$tipo][] = $datos['promedio'];
                }
            }
        }
        
        // Calcular promedios finales por tipo
        foreach ($promedios_generales as $tipo => $valores) {
            if (!empty($valores)) {
                $promedios_generales[$tipo] = round(array_sum($valores) / count($valores), 2);
            }
        }
        
        // Agregar promedio general de todas las categorías (sin autoevaluación)
        $todos_promedios = [];
        foreach ($resultados_completos as $resultado) {
            if (!is_null($resultado['promedio_general'])) {
                $todos_promedios[] = $resultado['promedio_general'];
            }
        }
        if (!empty($todos_promedios)) {
            $promedios_generales['Promedio General'] = round(array_sum($todos_promedios) / count($todos_promedios), 2);
        }
        
        // Promedio autoevaluación separado
        if (!empty($datos_autoevaluacion)) {
            $promedio_auto = round(array_sum($datos_autoevaluacion) / count($datos_autoevaluacion), 2);
            $promedios_generales['Autoevaluación'] = $promedio_auto;
        }
    }
}
?>

<div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100">
    
    <?php if (!$evaluacion_seleccionada): ?>
        <!-- Hero Section for Selection -->
        <div class="bg-gradient-to-r from-blue-900 via-blue-800 to-indigo-900 text-white relative overflow-hidden">
            <div class="absolute inset-0 bg-black opacity-20"></div>
            <div class="absolute inset-0" style="background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4xIj48Y2lyY2xlIGN4PSIzMCIgY3k9IjMwIiByPSI0Ii8+PC9nPjwvZz48L3N2Zz4='); opacity: 0.1;"></div>
            
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
                <div class="text-center">
                    <div class="inline-flex items-center justify-center p-3 bg-blue-500 bg-opacity-20 rounded-full mb-6">
                        <i class="fas fa-chart-bar text-4xl text-blue-200"></i>
                    </div>
                    <h1 class="text-4xl md:text-5xl font-bold mb-4">
                        Resultados de <span class="text-blue-300">Evaluaciones</span>
                    </h1>
                    <p class="text-xl text-blue-100 max-w-3xl mx-auto leading-relaxed">
                        Visualiza y analiza los resultados de las evaluaciones 360° completadas.
                    </p>
                </div>
            </div>
        </div>

        <!-- Lista de evaluaciones -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10 pb-12">
            <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-list mr-3"></i>
                        Selecciona una evaluación para ver los resultados
                    </h2>
                </div>
                
                <div class="p-6">
                    <?php if (empty($evaluaciones)): ?>
                        <div class="text-center py-16">
                            <div class="w-32 h-32 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-chart-bar text-blue-600 text-4xl"></i>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-800 mb-4">No hay evaluaciones disponibles</h3>
                            <p class="text-gray-600 mb-8">Crea una evaluación para ver resultados</p>
                            <a href="crear_evaluacion.php" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-200">
                                <i class="fas fa-plus mr-3"></i>
                                Crear Nueva Evaluación
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($evaluaciones as $eval): ?>
                                <div class="border border-gray-200 rounded-xl p-6 hover:shadow-lg transition-all duration-200 hover:border-blue-300">
                                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                                        <div class="flex-1">
                                            <div class="flex items-center mb-3">
                                                <h3 class="text-xl font-semibold text-gray-800 mr-4">
                                                    <?= htmlspecialchars($eval['empleado_nombre']) ?>
                                                </h3>
                                                <span class="px-3 py-1 text-sm font-medium rounded-full <?= 
                                                    $eval['estado'] == 'activa' ? 'bg-green-100 text-green-800' : 
                                                    ($eval['estado'] == 'finalizada' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') 
                                                ?>">
                                                    <?= $eval['estado'] == 'finalizada' ? 'Completada' : ucfirst($eval['estado']) ?>
                                                </span>
                                            </div>
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600 mb-4">
                                                <div class="flex items-center">
                                                    <i class="fas fa-briefcase mr-2 text-gray-400"></i>
                                                    <?= htmlspecialchars($eval['puesto']) ?>
                                                </div>
                                                <div class="flex items-center">
                                                    <i class="fas fa-building mr-2 text-gray-400"></i>
                                                    <?= htmlspecialchars($eval['departamento']) ?>
                                                </div>
                                                <div class="flex items-center">
                                                    <i class="fas fa-code mr-2 text-gray-400"></i>
                                                    <code class="bg-gray-100 px-2 py-1 rounded text-xs"><?= $eval['codigo_evaluacion'] ?></code>
                                                </div>
                                            </div>
                                            
                                            <!-- Progress and Score -->
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <?php if ($eval['total_evaluadores'] > 0): ?>
                                                    <?php $porcentaje = ($eval['completadas'] / $eval['total_evaluadores']) * 100; ?>
                                                    <div>
                                                        <div class="flex justify-between items-center mb-1">
                                                            <span class="text-sm text-gray-600">Progreso</span>
                                                            <span class="text-sm font-semibold text-gray-800">
                                                                <?= $eval['completadas'] ?>/<?= $eval['total_evaluadores'] ?> (<?= round($porcentaje) ?>%)
                                                            </span>
                                                        </div>
                                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                                            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 h-2 rounded-full" 
                                                                 style="width: <?= $porcentaje ?>%"></div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($eval['promedio_general']): ?>
                                                    <div>
                                                        <div class="flex justify-between items-center mb-1">
                                                            <span class="text-sm text-gray-600">Score General</span>
                                                            <span class="text-sm font-semibold text-gray-800">
                                                                <?= number_format($eval['promedio_general'], 1) ?>/5.0
                                                            </span>
                                                        </div>
                                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                                            <div class="bg-gradient-to-r from-green-500 to-emerald-600 h-2 rounded-full" 
                                                                 style="width: <?= ($eval['promedio_general']/5)*100 ?>%"></div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="text-xs text-gray-500 mt-3">
                                                <i class="fas fa-calendar mr-1"></i> 
                                                Creada: <?= date('d/m/Y', strtotime($eval['fecha_creacion'])) ?>
                                            </div>
                                        </div>
                                        
                                        <div class="flex flex-col space-y-2 lg:w-48">
                                            <a href="?ver=<?= $eval['id'] ?>" 
                                               class="flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                                                <i class="fas fa-eye mr-2"></i>
                                                Ver Resultados
                                            </a>
                                            
                                            <?php if ($eval['completadas'] > 0): ?>
                                                <a href="resultados_premium_ejecutivo.php?id=<?= $eval['id'] ?>" 
                                                   class="flex items-center justify-center px-4 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white text-sm font-medium rounded-lg transition-all duration-200">
                                                    <i class="fas fa-crown mr-2"></i>
                                                    Premium
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Hero Section for Results -->
        <div class="bg-gradient-to-r from-indigo-900 via-purple-800 to-blue-900 text-white relative overflow-hidden">
            <div class="absolute inset-0 bg-black opacity-30"></div>
            <div class="absolute inset-0" style="background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4xIj48Y2lyY2xlIGN4PSIzMCIgY3k9IjMwIiByPSI0Ii8+PC9nPjwvZz48L3N2Zz4='); opacity: 0.1;"></div>
            
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
                <div class="flex justify-between items-center">
                    <div>
                        <div class="flex items-center mb-4">
                            <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mr-4">
                                <i class="fas fa-user text-2xl text-white"></i>
                            </div>
                            <div>
                                <h1 class="text-3xl md:text-4xl font-bold">
                                    <?= htmlspecialchars($evaluacion_seleccionada['empleado_nombre']) ?>
                                </h1>
                                <p class="text-blue-200 text-lg">
                                    <?= htmlspecialchars($evaluacion_seleccionada['puesto']) ?> • <?= htmlspecialchars($evaluacion_seleccionada['departamento']) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="hidden lg:block">
                        <a href="resultados.php" class="inline-flex items-center px-6 py-3 bg-white bg-opacity-20 hover:bg-opacity-30 text-white font-semibold rounded-xl backdrop-blur-sm transition-all duration-200">
                            <i class="fas fa-arrow-left mr-3"></i>
                            Volver a Lista
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Results Content -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 relative z-10 pb-12">
            
            <!-- Mobile Back Button -->
            <div class="lg:hidden mb-6">
                <a href="resultados.php" class="inline-flex items-center px-4 py-2 bg-white rounded-lg shadow-md text-gray-700 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Volver
                </a>
            </div>

            <?php 
            // Check if there are actual results with data
            $tiene_respuestas = false;
            if (!empty($resultados_completos)) {
                foreach ($resultados_completos as $resultado) {
                    if (!empty($resultado['por_tipo']) || 
                        !is_null($resultado['promedio_general']) || 
                        !is_null($resultado['promedio_autoevaluacion'])) {
                        $tiene_respuestas = true;
                        break;
                    }
                }
            }
            ?>
            
            <?php if (!$tiene_respuestas): ?>
                <div class="bg-white rounded-2xl shadow-xl p-8 text-center">
                    <div class="w-24 h-24 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-exclamation-triangle text-yellow-600 text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-4">Evaluación en Progreso</h3>
                    <p class="text-gray-600 mb-6">Esta evaluación aún no tiene respuestas completadas.</p>
                    <a href="evaluaciones.php" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors">
                        <i class="fas fa-cog mr-3"></i>
                        Gestionar Evaluación
                    </a>
                </div>
                
            <?php else: ?>
                
                <!-- Quick Stats -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                    <?php foreach ($promedios_generales as $tipo => $promedio): ?>
                        <div class="bg-white rounded-xl shadow-lg p-4 text-center">
                            <div class="text-2xl font-bold <?= $promedio >= 4 ? 'text-green-600' : ($promedio >= 3 ? 'text-yellow-600' : 'text-red-600') ?> mb-1">
                                <?= $promedio ?>
                            </div>
                            <div class="text-sm text-gray-600"><?= ucfirst($tipo) ?></div>
                            <div class="w-full bg-gray-200 rounded-full h-1 mt-2">
                                <div class="<?= $promedio >= 4 ? 'bg-green-500' : ($promedio >= 3 ? 'bg-yellow-500' : 'bg-red-500') ?> h-1 rounded-full" 
                                     style="width: <?= ($promedio/5)*100 ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Main Charts Row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    
                    <!-- Promedio General Chart -->
                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                            <h3 class="text-lg font-bold text-white flex items-center">
                                <i class="fas fa-chart-pie mr-3"></i>
                                Promedio General por Evaluador
                            </h3>
                        </div>
                        <div class="p-6">
                            <canvas id="promedioGeneralChart" height="300"></canvas>
                        </div>
                    </div>

                    <!-- Quick Summary -->
                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                        <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4">
                            <h3 class="text-lg font-bold text-white flex items-center">
                                <i class="fas fa-trophy mr-3"></i>
                                Resumen Ejecutivo
                            </h3>
                        </div>
                        <div class="p-6 space-y-4">
                            <?php foreach ($promedios_generales as $tipo => $promedio): ?>
                                <div class="flex justify-between items-center p-3 rounded-lg <?= $promedio >= 4 ? 'bg-green-50' : ($promedio >= 3 ? 'bg-yellow-50' : 'bg-red-50') ?>">
                                    <span class="font-medium text-gray-800"><?= ucfirst($tipo) ?>:</span>
                                    <div class="flex items-center">
                                        <span class="text-lg font-bold <?= $promedio >= 4 ? 'text-green-600' : ($promedio >= 3 ? 'text-yellow-600' : 'text-red-600') ?> mr-2">
                                            <?= $promedio ?>
                                        </span>
                                        <span class="text-sm text-gray-500">/5.0</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Gap Analysis -->
                <?php if (!empty($gaps_percepcion)): ?>
                    <div class="bg-white rounded-2xl shadow-xl overflow-hidden mb-8">
                        <div class="bg-gradient-to-r from-purple-600 to-pink-600 px-6 py-4">
                            <h3 class="text-lg font-bold text-white flex items-center">
                                <i class="fas fa-balance-scale mr-3"></i>
                                Análisis de Percepción vs Autoevaluación
                            </h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                <div class="lg:col-span-2">
                                    <canvas id="gapAnalisisChart" height="200"></canvas>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800 mb-4 flex items-center">
                                        <i class="fas fa-list mr-2"></i>
                                        Resumen de Brechas
                                    </h4>
                                    <div class="space-y-2 max-h-80 overflow-y-auto">
                                        <?php foreach ($gaps_percepcion as $competencia => $gap): ?>
                                            <div class="flex justify-between items-center p-2 rounded-lg bg-gray-50">
                                                <span class="text-sm text-gray-700 truncate pr-2" title="<?= htmlspecialchars($competencia) ?>">
                                                    <?= substr($competencia, 0, 20) ?>...
                                                </span>
                                                <span class="px-2 py-1 text-xs font-medium rounded-full <?= $gap >= 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                                    <?= $gap >= 0 ? '+' : '' ?><?= $gap ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                                        <div class="text-xs text-blue-800">
                                            <div class="flex items-center mb-1">
                                                <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                                                <span><strong>Verde (+):</strong> Otros te evalúan mejor</span>
                                            </div>
                                            <div class="flex items-center">
                                                <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                                                <span><strong>Rojo (-):</strong> Te autoevalúas mejor</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Competencies Chart -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden mb-8">
                    <div class="bg-gradient-to-r from-indigo-600 to-blue-600 px-6 py-4">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <i class="fas fa-chart-bar mr-3"></i>
                            Resultados por Competencia
                        </h3>
                    </div>
                    <div class="p-6">
                        <canvas id="competenciasChart" height="400"></canvas>
                    </div>
                </div>

                <!-- Detailed Table -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden mb-8">
                    <div class="bg-gradient-to-r from-orange-600 to-red-600 px-6 py-4">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <i class="fas fa-table mr-3"></i>
                            Tabla Comparativa Detallada
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="bg-gray-50">
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Competencia</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Jefe</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Compañeros</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Subordinados</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Promedio Otros</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Autoevaluación</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Gap</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($resultados_graficas as $competencia => $tipos): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($competencia) ?></td>
                                            <td class="px-4 py-4 text-center">
                                                <?php 
                                                $valor_jefe = $tipos['Jefe/Supervisor'] ?? $tipos['jefe'] ?? $tipos['supervisor'] ?? null;
                                                if ($valor_jefe !== null): ?>
                                                    <span class="px-2 py-1 text-sm font-medium <?= $valor_jefe >= 4 ? 'text-green-800 bg-green-100' : ($valor_jefe >= 3 ? 'text-yellow-800 bg-yellow-100' : 'text-red-800 bg-red-100') ?> rounded-full">
                                                        <?= $valor_jefe ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-4 text-center">
                                                <?php 
                                                $valor_companero = $tipos['Compañero/Colega'] ?? $tipos['compañero'] ?? $tipos['colega'] ?? null;
                                                if ($valor_companero !== null): ?>
                                                    <span class="px-2 py-1 text-sm font-medium <?= $valor_companero >= 4 ? 'text-green-800 bg-green-100' : ($valor_companero >= 3 ? 'text-yellow-800 bg-yellow-100' : 'text-red-800 bg-red-100') ?> rounded-full">
                                                        <?= $valor_companero ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-4 text-center">
                                                <?php 
                                                $valor_subordinado = $tipos['Subordinado'] ?? $tipos['subordinado'] ?? $tipos['empleado'] ?? null;
                                                if ($valor_subordinado !== null): ?>
                                                    <span class="px-2 py-1 text-sm font-medium <?= $valor_subordinado >= 4 ? 'text-green-800 bg-green-100' : ($valor_subordinado >= 3 ? 'text-yellow-800 bg-yellow-100' : 'text-red-800 bg-red-100') ?> rounded-full">
                                                        <?= $valor_subordinado ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-4 text-center">
                                                <?php if (isset($tipos['Promedio General'])): ?>
                                                    <span class="px-2 py-1 text-sm font-bold text-blue-800 bg-blue-100 rounded-full">
                                                        <?= $tipos['Promedio General'] ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-4 text-center">
                                                <?php if (isset($tipos['Autoevaluación'])): ?>
                                                    <span class="px-2 py-1 text-sm font-bold text-indigo-800 bg-indigo-100 rounded-full">
                                                        <?= $tipos['Autoevaluación'] ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-4 text-center">
                                                <?php if (isset($gaps_percepcion[$competencia])): ?>
                                                    <span class="px-2 py-1 text-sm font-bold rounded-full <?= $gaps_percepcion[$competencia] >= 0 ? 'text-green-800 bg-green-100' : 'text-red-800 bg-red-100' ?>">
                                                        <?= $gaps_percepcion[$competencia] >= 0 ? '+' : '' ?><?= $gaps_percepcion[$competencia] ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Analysis and Development Plan -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-gray-700 to-gray-800 px-6 py-4">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <i class="fas fa-lightbulb mr-3"></i>
                            Análisis y Plan de Desarrollo
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            
                            <!-- Strengths -->
                            <div>
                                <h4 class="text-lg font-bold text-green-600 mb-4 flex items-center">
                                    <i class="fas fa-thumbs-up mr-2"></i>
                                    Fortalezas Identificadas
                                </h4>
                                <?php
                                $fortalezas = [];
                                foreach ($resultados_graficas as $competencia => $tipos) {
                                    if (isset($tipos['Promedio General']) && $tipos['Promedio General'] >= 4.0) {
                                        $fortalezas[] = ['nombre' => $competencia, 'valor' => $tipos['Promedio General']];
                                    }
                                }
                                usort($fortalezas, function($a, $b) { return $b['valor'] <=> $a['valor']; });
                                ?>
                                <div class="space-y-3">
                                    <?php if (empty($fortalezas)): ?>
                                        <div class="p-4 bg-gray-50 rounded-lg">
                                            <p class="text-gray-600">No se identificaron fortalezas destacadas (≥4.0)</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($fortalezas as $fortaleza): ?>
                                            <div class="flex items-center p-3 bg-green-50 rounded-lg">
                                                <i class="fas fa-check-circle text-green-600 mr-3"></i>
                                                <span class="flex-1 text-gray-800"><?= htmlspecialchars($fortaleza['nombre']) ?></span>
                                                <span class="px-2 py-1 text-sm font-bold text-green-800 bg-green-200 rounded-full">
                                                    <?= $fortaleza['valor'] ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Areas for Improvement -->
                            <div>
                                <h4 class="text-lg font-bold text-orange-600 mb-4 flex items-center">
                                    <i class="fas fa-exclamation-triangle mr-2"></i>
                                    Áreas de Mejora
                                </h4>
                                <?php
                                $areas_mejora = [];
                                foreach ($resultados_graficas as $competencia => $tipos) {
                                    if (isset($tipos['Promedio General']) && $tipos['Promedio General'] < 3.5) {
                                        $areas_mejora[] = ['nombre' => $competencia, 'valor' => $tipos['Promedio General']];
                                    }
                                }
                                usort($areas_mejora, function($a, $b) { return $a['valor'] <=> $b['valor']; });
                                ?>
                                <div class="space-y-3">
                                    <?php if (empty($areas_mejora)): ?>
                                        <div class="p-4 bg-gray-50 rounded-lg">
                                            <p class="text-gray-600">No se identificaron áreas críticas de mejora (<3.5)</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($areas_mejora as $area): ?>
                                            <div class="flex items-center p-3 bg-orange-50 rounded-lg">
                                                <i class="fas fa-arrow-up text-orange-600 mr-3"></i>
                                                <span class="flex-1 text-gray-800"><?= htmlspecialchars($area['nombre']) ?></span>
                                                <span class="px-2 py-1 text-sm font-bold text-orange-800 bg-orange-200 rounded-full">
                                                    <?= $area['valor'] ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts JavaScript -->
                <script>
                // Gráfica de Promedio General
                const promedioCtx = document.getElementById('promedioGeneralChart').getContext('2d');
                new Chart(promedioCtx, {
                    type: 'doughnut',
                    data: {
                        labels: <?= json_encode(array_keys($promedios_generales)) ?>,
                        datasets: [{
                            data: <?= json_encode(array_values($promedios_generales)) ?>,
                            backgroundColor: [
                                '#3B82F6', // Blue
                                '#10B981', // Emerald
                                '#F59E0B', // Amber
                                '#EF4444', // Red
                                '#8B5CF6', // Violet
                                '#06B6D4'  // Cyan
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            }
                        }
                    }
                });

                // Gráfica de Competencias
                const competenciasCtx = document.getElementById('competenciasChart').getContext('2d');
                const competencias = <?= json_encode(array_keys($resultados_graficas)) ?>;
                const datasets = [];
                const colores = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4'];
                const resultadosData = <?= json_encode($resultados_graficas) ?>;
                
                const tiposDisponibles = new Set();
                Object.values(resultadosData).forEach(competenciaData => {
                    Object.keys(competenciaData).forEach(tipo => {
                        if (tipo !== 'Promedio General') {
                            tiposDisponibles.add(tipo);
                        }
                    });
                });
                
                const tipoLabels = {
                    'jefe': 'Jefe',
                    'compañero': 'Compañeros', 
                    'subordinado': 'Subordinados',
                    'Autoevaluación': 'Autoevaluación'
                };
                
                let colorIndex = 0;
                tiposDisponibles.forEach(tipo => {
                    const data = competencias.map(comp => {
                        return resultadosData[comp][tipo] || 0;
                    });
                    
                    datasets.push({
                        label: tipoLabels[tipo] || tipo,
                        data: data,
                        backgroundColor: colores[colorIndex % colores.length],
                        borderColor: colores[colorIndex % colores.length],
                        borderWidth: 1,
                        borderRadius: 4
                    });
                    colorIndex++;
                });

                new Chart(competenciasCtx, {
                    type: 'bar',
                    data: {
                        labels: competencias,
                        datasets: datasets
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 5,
                                ticks: {
                                    stepSize: 1
                                },
                                grid: {
                                    color: '#F3F4F6'
                                }
                            },
                            x: {
                                ticks: {
                                    maxRotation: 45
                                },
                                grid: {
                                    display: false
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top'
                            }
                        }
                    }
                });

                // Gráfica de Análisis de Percepción
                <?php if (!empty($gaps_percepcion)): ?>
                const gapCtx = document.getElementById('gapAnalisisChart').getContext('2d');
                
                const competenciasGap = <?= json_encode(array_keys($gaps_percepcion)) ?>;
                const autoevaluacionData = competenciasGap.map(comp => {
                    return <?= json_encode($datos_autoevaluacion) ?>[comp] || 0;
                });
                const promedioGeneralData = competenciasGap.map(comp => {
                    const resultados = <?= json_encode($resultados_graficas) ?>;
                    return resultados[comp]['Promedio General'] || 0;
                });

                new Chart(gapCtx, {
                    type: 'bar',
                    data: {
                        labels: competenciasGap,
                        datasets: [
                            {
                                label: 'Tu Autoevaluación',
                                data: autoevaluacionData,
                                backgroundColor: '#8B5CF6',
                                borderColor: '#8B5CF6',
                                borderWidth: 1,
                                borderRadius: 4
                            },
                            {
                                label: 'Promedio de Otros',
                                data: promedioGeneralData,
                                backgroundColor: '#3B82F6',
                                borderColor: '#3B82F6',
                                borderWidth: 1,
                                borderRadius: 4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 5,
                                ticks: {
                                    stepSize: 1
                                },
                                grid: {
                                    color: '#F3F4F6'
                                }
                            },
                            x: {
                                ticks: {
                                    maxRotation: 45
                                },
                                grid: {
                                    display: false
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top'
                            },
                            tooltip: {
                                callbacks: {
                                    afterLabel: function(context) {
                                        const competencia = context.label;
                                        const gap = <?= json_encode($gaps_percepcion) ?>[competencia];
                                        if (gap !== null) {
                                            return 'Diferencia: ' + (gap >= 0 ? '+' : '') + gap.toFixed(2);
                                        }
                                        return '';
                                    }
                                }
                            }
                        }
                    }
                });
                <?php endif; ?>
                </script>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>