<?php
$page_title = 'Reportes - Evaluación 360°';
require_once '../includes/header_auth.php';

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

// Obtener estadísticas generales
$stats_query = "SELECT 
    COUNT(DISTINCT e.id) as total_evaluaciones,
    COUNT(DISTINCT CASE WHEN e.estado = 'activa' THEN e.id END) as evaluaciones_activas,
    COUNT(DISTINCT CASE WHEN e.estado = 'completada' THEN e.id END) as evaluaciones_completadas,
    COUNT(DISTINCT emp.id) as total_empleados,
    COUNT(DISTINCT ea.id) as total_evaluadores,
    COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as evaluadores_completados
FROM evaluaciones e
LEFT JOIN empleados emp ON e.empleado_evaluado_id = emp.id
LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
WHERE e.empresa_id = ?";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute([$empresa_defecto['id']]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Obtener evaluaciones disponibles para reportes
$evaluaciones_query = "SELECT 
    e.*,
    emp.nombre as empleado_nombre,
    emp.puesto,
    emp.departamento,
    COUNT(DISTINCT ea.id) as total_evaluadores,
    COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as evaluadores_completados,
    AVG(CASE WHEN re.promedio_competencia IS NOT NULL THEN re.promedio_competencia END) as promedio_general
FROM evaluaciones e
JOIN empleados emp ON e.empleado_evaluado_id = emp.id
LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
LEFT JOIN resultados_evaluacion re ON e.id = re.evaluacion_id
WHERE e.empresa_id = ? AND e.estado IN ('activa', 'completada')
GROUP BY e.id, e.empresa_id, e.empleado_evaluado_id, e.codigo_evaluacion, e.qr_code, e.titulo, e.fecha_inicio, e.fecha_fin, e.estado, e.creado_por, e.fecha_creacion, emp.nombre, emp.puesto, emp.departamento
ORDER BY e.fecha_creacion DESC";

$evaluaciones_stmt = $db->prepare($evaluaciones_query);
$evaluaciones_stmt->execute([$empresa_defecto['id']]);
$evaluaciones = $evaluaciones_stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener evaluaciones por departamento
$dept_query = "SELECT 
    emp.departamento,
    COUNT(DISTINCT e.id) as total_evaluaciones,
    AVG(CASE WHEN re.promedio_competencia IS NOT NULL THEN re.promedio_competencia END) as promedio_dept
FROM evaluaciones e
JOIN empleados emp ON e.empleado_evaluado_id = emp.id
LEFT JOIN resultados_evaluacion re ON e.id = re.evaluacion_id
WHERE e.empresa_id = ? AND e.estado IN ('activa', 'completada')
GROUP BY emp.departamento
ORDER BY total_evaluaciones DESC";

$dept_stmt = $db->prepare($dept_query);
$dept_stmt->execute([$empresa_defecto['id']]);
$departamentos = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100">
    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-blue-900 via-blue-800 to-indigo-900 text-white relative overflow-hidden">
        <div class="absolute inset-0 bg-black opacity-20"></div>
        <div class="absolute inset-0" style="background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4xIj48Y2lyY2xlIGN4PSIzMCIgY3k9IjMwIiByPSI0Ii8+PC9nPjwvZz48L3N2Zz4='); opacity: 0.1;"></div>
        
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="text-center">
                <div class="inline-flex items-center justify-center p-3 bg-blue-500 bg-opacity-20 rounded-full mb-6">
                    <i class="fas fa-chart-line text-4xl text-blue-200"></i>
                </div>
                <h1 class="text-4xl md:text-5xl font-bold mb-4">
                    Centro de <span class="text-blue-300">Reportes</span>
                </h1>
                <p class="text-xl text-blue-100 max-w-3xl mx-auto leading-relaxed">
                    Análisis exhaustivo y reportes ejecutivos de las evaluaciones 360°. 
                    Genera insights profesionales para la toma de decisiones estratégicas.
                </p>
            </div>
        </div>
    </div>

    <!-- Stats Dashboard -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">
        <div class="grid grid-cols-2 md:grid-cols-6 gap-4 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-clipboard-list text-blue-600 text-xl"></i>
                </div>
                <div class="text-2xl font-bold text-gray-800"><?= number_format($stats['total_evaluaciones']) ?></div>
                <div class="text-sm text-gray-600">Evaluaciones</div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
                <div class="text-2xl font-bold text-gray-800"><?= number_format($stats['evaluaciones_completadas']) ?></div>
                <div class="text-sm text-gray-600">Completadas</div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-play-circle text-orange-600 text-xl"></i>
                </div>
                <div class="text-2xl font-bold text-gray-800"><?= number_format($stats['evaluaciones_activas']) ?></div>
                <div class="text-sm text-gray-600">Activas</div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-users text-purple-600 text-xl"></i>
                </div>
                <div class="text-2xl font-bold text-gray-800"><?= number_format($stats['total_empleados']) ?></div>
                <div class="text-sm text-gray-600">Empleados</div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-user-check text-indigo-600 text-xl"></i>
                </div>
                <div class="text-2xl font-bold text-gray-800"><?= number_format($stats['evaluadores_completados']) ?></div>
                <div class="text-sm text-gray-600">Evaluadores</div>
            </div>
            
            <div class="bg-white rounded-xl shadow-lg p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-percentage text-red-600 text-xl"></i>
                </div>
                <div class="text-2xl font-bold text-gray-800">
                    <?php 
                    $porcentaje_completado = $stats['total_evaluadores'] > 0 ? 
                        round(($stats['evaluadores_completados'] / $stats['total_evaluadores']) * 100, 1) : 0;
                    echo $porcentaje_completado;
                    ?>%
                </div>
                <div class="text-sm text-gray-600">Completado</div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Panel de Reportes Disponibles -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-file-alt mr-3"></i>
                            Evaluaciones Disponibles para Reportes
                        </h2>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($evaluaciones)): ?>
                            <div class="text-center py-12">
                                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-chart-bar text-gray-400 text-3xl"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-800 mb-2">No hay evaluaciones disponibles</h3>
                                <p class="text-gray-600">Crea una evaluación para generar reportes</p>
                                <a href="crear_evaluacion.php" class="inline-flex items-center mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                    <i class="fas fa-plus mr-2"></i>
                                    Nueva Evaluación
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($evaluaciones as $evaluacion): ?>
                                    <div class="border border-gray-200 rounded-xl p-5 hover:shadow-lg transition-all duration-200 hover:border-blue-300">
                                        <div class="flex items-start justify-between">
                                            <div class="flex-1">
                                                <div class="flex items-center mb-2">
                                                    <h3 class="text-lg font-semibold text-gray-800 mr-3">
                                                        <?= htmlspecialchars($evaluacion['empleado_nombre']) ?>
                                                    </h3>
                                                    <span class="px-3 py-1 text-xs font-medium rounded-full <?= 
                                                        $evaluacion['estado'] === 'completada' ? 'bg-green-100 text-green-800' : 
                                                        ($evaluacion['estado'] === 'activa' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') 
                                                    ?>">
                                                        <?= ucfirst($evaluacion['estado']) ?>
                                                    </span>
                                                </div>
                                                
                                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-gray-600 mb-3">
                                                    <div>
                                                        <i class="fas fa-briefcase mr-1 text-gray-400"></i>
                                                        <?= htmlspecialchars($evaluacion['puesto']) ?>
                                                    </div>
                                                    <div>
                                                        <i class="fas fa-building mr-1 text-gray-400"></i>
                                                        <?= htmlspecialchars($evaluacion['departamento']) ?>
                                                    </div>
                                                    <div>
                                                        <i class="fas fa-users mr-1 text-gray-400"></i>
                                                        <?= $evaluacion['evaluadores_completados'] ?>/<?= $evaluacion['total_evaluadores'] ?> evaluadores
                                                    </div>
                                                    <div>
                                                        <i class="fas fa-calendar mr-1 text-gray-400"></i>
                                                        <?= date('d/m/Y', strtotime($evaluacion['fecha_creacion'])) ?>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($evaluacion['promedio_general']): ?>
                                                    <div class="flex items-center mb-3">
                                                        <span class="text-sm text-gray-600 mr-2">Score General:</span>
                                                        <div class="flex items-center">
                                                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                                                <div class="bg-gradient-to-r from-blue-500 to-indigo-600 h-2 rounded-full" 
                                                                     style="width: <?= ($evaluacion['promedio_general']/5)*100 ?>%"></div>
                                                            </div>
                                                            <span class="text-sm font-semibold text-gray-800">
                                                                <?= number_format($evaluacion['promedio_general'], 1) ?>/5.0
                                                            </span>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="flex flex-col space-y-2 ml-4">
                                                <?php if ($evaluacion['evaluadores_completados'] > 0): ?>
                                                    <!-- Botón Reporte Premium -->
                                                    <a href="resultados_premium_ejecutivo.php?id=<?= $evaluacion['id'] ?>" 
                                                       class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 text-white text-sm font-medium rounded-lg hover:from-purple-700 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                                        <i class="fas fa-crown mr-2"></i>
                                                        Premium
                                                    </a>
                                                    
                                                    <!-- Botón PDF -->
                                                    <a href="generar_reporte_pdf.php?evaluacion_id=<?= $evaluacion['id'] ?>" 
                                                       target="_blank"
                                                       class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-red-600 to-red-700 text-white text-sm font-medium rounded-lg hover:from-red-700 hover:to-red-800 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                                        <i class="fas fa-file-pdf mr-2"></i>
                                                        PDF
                                                    </a>
                                                    
                                                    <!-- Botón Resultados Básicos -->
                                                    <a href="resultados.php?id=<?= $evaluacion['id'] ?>" 
                                                       class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-blue-600 to-blue-700 text-white text-sm font-medium rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                                        <i class="fas fa-chart-bar mr-2"></i>
                                                        Básico
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-sm text-gray-500 italic">Sin datos disponibles</span>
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
            
            <!-- Panel Lateral de Análisis -->
            <div class="space-y-6">
                
                <!-- Análisis por Departamento -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <i class="fas fa-building mr-3"></i>
                            Por Departamento
                        </h3>
                    </div>
                    
                    <div class="p-6">
                        <?php if (empty($departamentos)): ?>
                            <p class="text-gray-500 text-center py-4">No hay datos disponibles</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($departamentos as $dept): ?>
                                    <div class="border-l-4 border-green-500 pl-4 py-2">
                                        <div class="flex justify-between items-center mb-1">
                                            <h4 class="font-semibold text-gray-800 text-sm">
                                                <?= htmlspecialchars($dept['departamento']) ?>
                                            </h4>
                                            <span class="text-xs text-gray-500">
                                                <?= $dept['total_evaluaciones'] ?> eval.
                                            </span>
                                        </div>
                                        <?php if ($dept['promedio_dept']): ?>
                                            <div class="flex items-center">
                                                <div class="w-full bg-gray-200 rounded-full h-2 mr-2">
                                                    <div class="bg-gradient-to-r from-green-500 to-emerald-600 h-2 rounded-full" 
                                                         style="width: <?= ($dept['promedio_dept']/5)*100 ?>%"></div>
                                                </div>
                                                <span class="text-xs font-medium text-gray-700">
                                                    <?= number_format($dept['promedio_dept'], 1) ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Acciones Rápidas -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-orange-600 to-red-600 px-6 py-4">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <i class="fas fa-bolt mr-3"></i>
                            Acciones Rápidas
                        </h3>
                    </div>
                    
                    <div class="p-6 space-y-3">
                        <a href="crear_evaluacion.php" 
                           class="flex items-center p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors group">
                            <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-plus text-white"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-800">Nueva Evaluación</div>
                                <div class="text-xs text-gray-600">Crear evaluación 360°</div>
                            </div>
                        </a>
                        
                        <a href="evaluaciones.php" 
                           class="flex items-center p-3 bg-green-50 rounded-lg hover:bg-green-100 transition-colors group">
                            <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-list text-white"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-800">Gestionar Evaluaciones</div>
                                <div class="text-xs text-gray-600">Ver todas las evaluaciones</div>
                            </div>
                        </a>
                        
                        <a href="empleados.php" 
                           class="flex items-center p-3 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors group">
                            <div class="w-10 h-10 bg-purple-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-users text-white"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-800">Gestionar Empleados</div>
                                <div class="text-xs text-gray-600">Administrar personal</div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Información del Sistema -->
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <i class="fas fa-info-circle mr-3"></i>
                            Información
                        </h3>
                    </div>
                    
                    <div class="p-6">
                        <div class="space-y-4 text-sm text-gray-600">
                            <div class="flex items-start">
                                <i class="fas fa-lightbulb text-yellow-500 mr-2 mt-1"></i>
                                <div>
                                    <div class="font-semibold text-gray-800">Reportes Premium</div>
                                    <div>Análisis avanzado con 6 gráficas ejecutivas y métricas especializadas</div>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-file-pdf text-red-500 mr-2 mt-1"></i>
                                <div>
                                    <div class="font-semibold text-gray-800">Reportes PDF</div>
                                    <div>Entregables profesionales listos para presentación ejecutiva</div>
                                </div>
                            </div>
                            
                            <div class="flex items-start">
                                <i class="fas fa-chart-bar text-blue-500 mr-2 mt-1"></i>
                                <div>
                                    <div class="font-semibold text-gray-800">Reportes Básicos</div>
                                    <div>Visualización estándar de resultados de evaluación</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>