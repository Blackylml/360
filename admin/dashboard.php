<?php
require_once '../config/database.php';
require_once '../classes/Auth.php';
$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

// Get default company
$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

// Get admin statistics for single company
$stats = [];

// Always 1 company in single-company mode
$stats['empresas'] = 1;

// Total employees for default company
$query = "SELECT COUNT(*) as total FROM empleados WHERE activo = 1 AND empresa_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$stats['empleados'] = $stmt->fetchColumn();

// Total evaluations for default company
$query = "SELECT COUNT(*) as total FROM evaluaciones WHERE empresa_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$stats['evaluaciones'] = $stmt->fetchColumn();

// Active evaluations for default company
$query = "SELECT COUNT(*) as total FROM evaluaciones WHERE estado = 'activa' AND empresa_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$stats['evaluaciones_activas'] = $stmt->fetchColumn();

// Completed evaluations for default company
$query = "SELECT COUNT(*) as total FROM evaluadores_asignados ea 
          JOIN evaluaciones e ON ea.evaluacion_id = e.id 
          WHERE ea.completada = 1 AND e.empresa_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$stats['evaluaciones_completadas'] = $stmt->fetchColumn();

// Recent evaluations for default company
$query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, empresa.nombre as empresa_nombre
          FROM evaluaciones e 
          JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
          JOIN empresas empresa ON e.empresa_id = empresa.id 
          WHERE e.empresa_id = ?
          ORDER BY e.fecha_creacion DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute([$empresa_defecto['id']]);
$evaluaciones_recientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Users without employee profile
$query = "SELECT COUNT(*) as total FROM usuarios u 
          LEFT JOIN empleados e ON u.id = e.usuario_id 
          WHERE e.id IS NULL AND u.rol = 'empleado'";
$stmt = $db->prepare($query);
$stmt->execute();
$usuarios_sin_empleado = $stmt->fetchColumn();

$page_title = 'Dashboard Admin - Evaluación 360°';
$base_url = '/web/360/';
include '../includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100">
    <!-- Admin Hero Section -->
    <div class="corporate-gradient">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="text-center">
                <div class="animate-fade-in">
                    <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
                        Panel de Administración
                    </h1>
                    <p class="text-xl text-blue-100 mb-6">
                        Gestiona el sistema de evaluaciones 360° de manera integral
                    </p>
                    <div class="inline-flex items-center bg-white bg-opacity-20 rounded-full px-6 py-3 text-white">
                        <i class="fas fa-crown mr-3 text-yellow-300"></i>
                        <span class="font-medium">Administrador: <?= htmlspecialchars($currentUser['nombre']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
            <!-- Companies -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-building text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-corporate-600">Empresas</p>
                        <p class="text-3xl font-bold text-corporate-800"><?= $stats['empresas'] ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="empresas.php" class="text-sm text-blue-600 hover:text-blue-500 font-medium flex items-center">
                        Gestionar
                        <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Employees -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: 0.1s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-users text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-corporate-600">Empleados</p>
                        <p class="text-3xl font-bold text-corporate-800"><?= $stats['empleados'] ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="empleados.php" class="text-sm text-green-600 hover:text-green-500 font-medium flex items-center">
                        Gestionar
                        <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Evaluations -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: 0.2s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-red-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clipboard-list text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-corporate-600">Evaluaciones</p>
                        <p class="text-3xl font-bold text-corporate-800"><?= $stats['evaluaciones'] ?></p>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="flex justify-between text-xs text-corporate-600">
                        <span>Activas: <?= $stats['evaluaciones_activas'] ?></span>
                        <span>Completadas: <?= $stats['evaluaciones_completadas'] ?></span>
                    </div>
                </div>
            </div>

            <!-- Completion Rate -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: 0.3s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-pink-500 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-pie text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-corporate-600">Tasa de Finalización</p>
                        <p class="text-3xl font-bold text-corporate-800">
                            <?php 
                            $total_assigned = $stats['evaluaciones'] * 4; // Aproximación
                            $completion_rate = $total_assigned > 0 ? round(($stats['evaluaciones_completadas'] / $total_assigned) * 100) : 0;
                            echo $completion_rate;
                            ?>%
                        </p>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-gradient-to-r from-purple-500 to-pink-500 h-2 rounded-full transition-all duration-500" 
                             style="width: <?= $completion_rate ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-12">
            <!-- Recent Evaluations -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.4s">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-corporate-800">
                        <i class="fas fa-clock mr-2 text-primary-500"></i>
                        Evaluaciones Recientes
                    </h3>
                    <a href="evaluaciones.php" class="text-sm text-primary-600 hover:text-primary-500 font-medium">
                        Ver todas
                    </a>
                </div>

                <?php if (empty($evaluaciones_recientes)): ?>
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-clipboard-list text-gray-400 text-2xl"></i>
                        </div>
                        <p class="text-corporate-600 mb-2">No hay evaluaciones aún</p>
                        <a href="crear_evaluacion.php" class="text-primary-600 hover:text-primary-500 font-medium text-sm">
                            Crear primera evaluación
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($evaluaciones_recientes as $evaluacion): ?>
                            <div class="flex items-center p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-user text-white text-sm"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="font-medium text-corporate-800"><?= htmlspecialchars($evaluacion['empleado_nombre']) ?></p>
                                    <p class="text-sm text-corporate-600">
                                        <?= htmlspecialchars($evaluacion['puesto']) ?> • 
                                        <?= date('d/m/Y', strtotime($evaluacion['fecha_creacion'])) ?>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                        <?= $evaluacion['estado'] == 'activa' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                                        <?= ucfirst($evaluacion['estado']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Admin Tools -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.5s">
                <h3 class="text-lg font-semibold text-corporate-800 mb-6">
                    <i class="fas fa-tools mr-2 text-primary-500"></i>
                    Herramientas de Administración
                </h3>

                <div class="space-y-4">
                    <!-- System Alerts -->
                    <?php if ($usuarios_sin_empleado > 0): ?>
                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg">
                            <div class="flex">
                                <i class="fas fa-exclamation-triangle text-yellow-400 mt-0.5 mr-3"></i>
                                <div>
                                    <p class="font-medium text-yellow-800">Usuarios sin perfil de empleado</p>
                                    <p class="text-sm text-yellow-700">
                                        <?= $usuarios_sin_empleado ?> usuarios registrados necesitan ser vinculados con empleados
                                    </p>
                                    <a href="empleados.php" class="text-sm text-yellow-800 hover:text-yellow-700 font-medium mt-1 inline-block">
                                        Gestionar vinculaciones →
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Quick Actions Grid -->
                    <div class="grid grid-cols-2 gap-4">
                        <a href="crear_evaluacion.php" class="group p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg hover:from-green-100 hover:to-emerald-100 transition-all duration-200">
                            <div class="text-center">
                                <i class="fas fa-plus text-green-600 text-2xl mb-2 group-hover:scale-110 transition-transform"></i>
                                <p class="text-sm font-medium text-green-800">Nueva Evaluación</p>
                            </div>
                        </a>

                        <a href="resultados.php" class="group p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg hover:from-blue-100 hover:to-indigo-100 transition-all duration-200">
                            <div class="text-center">
                                <i class="fas fa-chart-bar text-blue-600 text-2xl mb-2 group-hover:scale-110 transition-transform"></i>
                                <p class="text-sm font-medium text-blue-800">Ver Resultados</p>
                            </div>
                        </a>

                     

                        <a href="configuracion.php" class="group p-4 bg-gradient-to-r from-orange-50 to-red-50 rounded-lg hover:from-orange-100 hover:to-red-100 transition-all duration-200">
                            <div class="text-center">
                                <i class="fas fa-cog text-orange-600 text-2xl mb-2 group-hover:scale-110 transition-transform"></i>
                                <p class="text-sm font-medium text-orange-800">Configuración</p>
                            </div>
                        </a>
                    </div>

                    <!-- System Status -->
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-green-500 rounded-full mr-3 animate-pulse"></div>
                            <div>
                                <p class="font-medium text-green-800">Sistema Operativo</p>
                                <p class="text-sm text-green-700">Todos los servicios funcionando correctamente</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions Cards -->
       
            <a href="empleados.php" class="group bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up block" style="animation-delay: 0.7s">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-200">
                    <i class="fas fa-users text-white text-xl"></i>
                </div>
                <h3 class="font-semibold text-corporate-800 mb-2">Empleados</h3>
                <p class="text-sm text-corporate-600">Administrar perfiles de empleados</p>
            </a>

            <a href="evaluaciones.php" class="group bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up block" style="animation-delay: 0.8s">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-200">
                    <i class="fas fa-clipboard-list text-white text-xl"></i>
                </div>
                <h3 class="font-semibold text-corporate-800 mb-2">Evaluaciones</h3>
                <p class="text-sm text-corporate-600">Supervisar proceso de evaluación</p>
            </a>

            <a href="reportes.php" class="group bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up block" style="animation-delay: 0.9s">
                <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-lg flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-200">
                    <i class="fas fa-chart-line text-white text-xl"></i>
                </div>
                <h3 class="font-semibold text-corporate-800 mb-2">Reportes</h3>
                <p class="text-sm text-corporate-600">Análisis y estadísticas avanzadas</p>
            </a>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-white border-t border-corporate-200 mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="text-center">
            <p class="text-corporate-600 text-sm">
                © 2024 Sistema de Evaluación 360° - Panel de Administración
            </p>
        </div>
    </div>
</footer>

</body>
</html>