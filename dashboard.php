<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Require login
$auth->requireLogin();
$currentUser = $auth->getCurrentUser();

// Get user's evaluations data
$evaluaciones_pendientes = 0;
$evaluaciones_completadas = 0;
$evaluaciones_recibidas = 0;

if ($currentUser['empleado_id']) {
    // Evaluaciones que debe responder
    $query = "SELECT COUNT(*) as total FROM evaluadores_asignados ea 
              JOIN evaluaciones e ON ea.evaluacion_id = e.id 
              WHERE ea.num_ficha_evaluador = ? AND ea.completada = 0 AND e.estado = 'activa'";
    $stmt = $db->prepare($query);
    $stmt->execute([$currentUser['empleado_data']['num_ficha']]);
    $evaluaciones_pendientes = $stmt->fetchColumn();
    
    // Evaluaciones completadas por el usuario
    $query = "SELECT COUNT(*) as total FROM evaluadores_asignados ea 
              JOIN evaluaciones e ON ea.evaluacion_id = e.id 
              WHERE ea.num_ficha_evaluador = ? AND ea.completada = 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$currentUser['empleado_data']['num_ficha']]);
    $evaluaciones_completadas = $stmt->fetchColumn();
    
    // Evaluaciones donde es el evaluado
    $query = "SELECT COUNT(*) as total FROM evaluaciones 
              WHERE empleado_evaluado_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$currentUser['empleado_id']]);
    $evaluaciones_recibidas = $stmt->fetchColumn();
}

$page_title = 'Dashboard - Evaluación 360°';
$base_url = '/web/360/';
include 'includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100">
    <!-- Hero Section -->
    <div class="corporate-gradient">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="text-center">
                <div class="animate-fade-in">
                    <h1 class="text-4xl md:text-6xl font-bold text-white mb-4">
                        ¡Hola, <?= htmlspecialchars($currentUser['nombre']) ?>!
                    </h1>
                    <p class="text-xl text-blue-100 mb-8">
                        Bienvenido a tu panel de evaluaciones 360°
                    </p>
                    <?php if ($currentUser['empleado_data']): ?>
                        <div class="inline-flex items-center bg-white bg-opacity-20 rounded-full px-6 py-3 text-white">
                            <i class="fas fa-briefcase mr-3"></i>
                            <span class="font-medium"><?= htmlspecialchars($currentUser['empleado_data']['puesto']) ?></span>
                            <span class="mx-2">•</span>
                            <span><?= htmlspecialchars($currentUser['empleado_data']['departamento']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <!-- Evaluaciones Pendientes -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-corporate-600">Evaluaciones Pendientes</p>
                        <p class="text-3xl font-bold text-corporate-800"><?= $evaluaciones_pendientes ?></p>
                    </div>
                </div>
                <?php if ($evaluaciones_pendientes > 0): ?>
                    <div class="mt-4">
                        <a href="evaluaciones.php" class="text-sm text-orange-600 hover:text-orange-500 font-medium flex items-center">
                            Completar ahora
                            <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Evaluaciones Completadas -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: 0.1s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-corporate-600">Evaluaciones Completadas</p>
                        <p class="text-3xl font-bold text-corporate-800"><?= $evaluaciones_completadas ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <p class="text-sm text-gray-600">
                        <i class="fas fa-trophy text-green-500 mr-1"></i>
                        ¡Excelente trabajo!
                    </p>
                </div>
            </div>

            <!-- Evaluaciones Recibidas -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: 0.2s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-purple-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-bar text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-corporate-600">Mis Evaluaciones</p>
                        <p class="text-3xl font-bold text-corporate-800"><?= $evaluaciones_recibidas ?></p>
                    </div>
                </div>
                <?php if ($evaluaciones_recibidas > 0): ?>
                    <div class="mt-4">
                        <a href="mis-resultados.php" class="text-sm text-blue-600 hover:text-blue-500 font-medium flex items-center">
                            Ver resultados
                            <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
            <!-- Evaluaciones Pendientes -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.3s">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-corporate-800">
                        <i class="fas fa-tasks mr-2 text-primary-500"></i>
                        Evaluaciones Pendientes
                    </h3>
                    <?php if ($evaluaciones_pendientes > 0): ?>
                        <span class="bg-orange-100 text-orange-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                            <?= $evaluaciones_pendientes ?> pendientes
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($evaluaciones_pendientes > 0): ?>
                    <div class="space-y-4">
                        <?php
                        // Get pending evaluations details
                        $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, te.nombre as tipo_evaluador
                                  FROM evaluadores_asignados ea 
                                  JOIN evaluaciones e ON ea.evaluacion_id = e.id 
                                  JOIN empleados emp ON e.empleado_evaluado_id = emp.id
                                  JOIN tipos_evaluador te ON ea.tipo_evaluador_id = te.id
                                  WHERE ea.num_ficha_evaluador = ? AND ea.completada = 0 AND e.estado = 'activa'
                                  ORDER BY e.fecha_creacion DESC LIMIT 3";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$currentUser['empleado_data']['num_ficha']]);
                        $evaluaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($evaluaciones as $evaluacion):
                        ?>
                            <div class="flex items-center p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-red-500 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-user text-white text-sm"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-corporate-800"><?= htmlspecialchars($evaluacion['empleado_nombre']) ?></p>
                                    <p class="text-sm text-corporate-600">
                                        <?= htmlspecialchars($evaluacion['tipo_evaluador']) ?> • <?= htmlspecialchars($evaluacion['puesto']) ?>
                                    </p>
                                </div>
                                <a href="responder.php?codigo=<?= $evaluacion['codigo_evaluacion'] ?>" 
                                   class="bg-orange-500 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-orange-600 transition-colors">
                                    Evaluar
                                </a>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if ($evaluaciones_pendientes > 3): ?>
                            <div class="text-center pt-4">
                                <a href="evaluaciones.php" class="text-primary-600 hover:text-primary-500 font-medium text-sm">
                                    Ver todas las evaluaciones pendientes
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                        </div>
                        <p class="text-corporate-600 mb-2">¡Todas las evaluaciones completadas!</p>
                        <p class="text-sm text-corporate-500">No tienes evaluaciones pendientes en este momento.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Progress & Insights -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.4s">
                <h3 class="text-lg font-semibold text-corporate-800 mb-6">
                    <i class="fas fa-chart-line mr-2 text-primary-500"></i>
                    Tu Progreso
                </h3>

                <div class="space-y-6">
                    <!-- Participation Rate -->
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-sm font-medium text-corporate-700">Tasa de Participación</span>
                            <span class="text-sm text-corporate-600">
                                <?php 
                                $total_evaluaciones = $evaluaciones_pendientes + $evaluaciones_completadas;
                                $porcentaje = $total_evaluaciones > 0 ? round(($evaluaciones_completadas / $total_evaluaciones) * 100) : 0;
                                echo $porcentaje; 
                                ?>%
                            </span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-gradient-to-r from-green-500 to-emerald-500 h-2 rounded-full transition-all duration-500" 
                                 style="width: <?= $porcentaje ?>%"></div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="text-center p-4 bg-blue-50 rounded-lg">
                            <p class="text-2xl font-bold text-blue-600"><?= $evaluaciones_completadas ?></p>
                            <p class="text-xs text-blue-600">Completadas</p>
                        </div>
                        <div class="text-center p-4 bg-purple-50 rounded-lg">
                            <p class="text-2xl font-bold text-purple-600"><?= $evaluaciones_recibidas ?></p>
                            <p class="text-xs text-purple-600">Recibidas</p>
                        </div>
                    </div>

                    <!-- Achievement Badge -->
                    <?php if ($evaluaciones_completadas >= 5): ?>
                        <div class="bg-gradient-to-r from-yellow-50 to-orange-50 p-4 rounded-lg border-l-4 border-yellow-400">
                            <div class="flex items-center">
                                <i class="fas fa-medal text-yellow-500 text-xl mr-3"></i>
                                <div>
                                    <p class="font-medium text-yellow-800">¡Evaluador Activo!</p>
                                    <p class="text-sm text-yellow-700">Has completado más de 5 evaluaciones</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
            <a href="evaluaciones.php" class="group bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up block" style="animation-delay: 0.5s">
                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-200">
                    <i class="fas fa-clipboard-list text-white text-xl"></i>
                </div>
                <h3 class="font-semibold text-corporate-800 mb-2">Evaluar</h3>
                <p class="text-sm text-corporate-600">Completa evaluaciones pendientes</p>
            </a>

            <a href="mis-resultados.php" class="group bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up block" style="animation-delay: 0.6s">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-200">
                    <i class="fas fa-chart-bar text-white text-xl"></i>
                </div>
                <h3 class="font-semibold text-corporate-800 mb-2">Mis Resultados</h3>
                <p class="text-sm text-corporate-600">Ver mis evaluaciones 360°</p>
            </a>

            <a href="profile.php" class="group bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up block" style="animation-delay: 0.7s">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-200">
                    <i class="fas fa-user text-white text-xl"></i>
                </div>
                <h3 class="font-semibold text-corporate-800 mb-2">Mi Perfil</h3>
                <p class="text-sm text-corporate-600">Actualizar información personal</p>
            </a>

            <a href="ayuda.php" class="group bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up block" style="animation-delay: 0.8s">
                <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-200">
                    <i class="fas fa-question-circle text-white text-xl"></i>
                </div>
                <h3 class="font-semibold text-corporate-800 mb-2">Ayuda</h3>
                <p class="text-sm text-corporate-600">Soporte y documentación</p>
            </a>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-white border-t border-corporate-200 mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="text-center">
            <p class="text-corporate-600 text-sm">
                © 2024 Sistema de Evaluación 360°. Desarrollado para potenciar el crecimiento profesional.
            </p>
        </div>
    </div>
</footer>

</body>
</html>