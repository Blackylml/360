<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Require login
$auth->requireLogin();

$currentUser = $auth->getCurrentUser();
$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

if (!$currentUser['empleado_id']) {
    $error = 'No tienes un perfil de empleado asociado.';
}

// Get user's evaluations (where they are the evaluated person)
$mis_evaluaciones = [];
if ($currentUser['empleado_id']) {
    $query = "SELECT e.*, COUNT(ea.id) as total_evaluadores,
                     SUM(CASE WHEN ea.completada = 1 THEN 1 ELSE 0 END) as completadas
              FROM evaluaciones e 
              LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
              WHERE e.empleado_evaluado_id = ? AND e.empresa_id = ?
              GROUP BY e.id
              ORDER BY e.fecha_creacion DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$currentUser['empleado_id'], $empresa_defecto['id']]);
    $mis_evaluaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = 'Mis Resultados - ' . $empresa_defecto['nombre'];
$base_url = '/web/360/';
include 'includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-corporate-800 mb-2">
                            <i class="fas fa-chart-bar mr-3 text-primary-500"></i>
                            Mis Resultados de Evaluación 360°
                        </h1>
                        <p class="text-corporate-600">
                            Visualiza los resultados de tus evaluaciones en <?= htmlspecialchars($currentEmpresa['nombre']) ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-corporate-600">Evaluaciones recibidas</p>
                        <p class="text-3xl font-bold text-primary-600"><?= count($mis_evaluaciones) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                    <p class="text-red-700"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Evaluations List -->
        <?php if (empty($mis_evaluaciones) && !isset($error)): ?>
            <div class="bg-white rounded-xl shadow-lg p-8 text-center animate-fade-in">
                <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-chart-bar text-blue-500 text-3xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-2">
                    Aún no tienes evaluaciones
                </h3>
                <p class="text-corporate-600 mb-6">
                    Cuando recibas evaluaciones 360°, podrás ver los resultados aquí.
                </p>
                <a href="dashboard.php" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                    <i class="fas fa-home mr-2"></i>
                    Volver al Dashboard
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($mis_evaluaciones as $index => $evaluacion): ?>
                    <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: <?= $index * 0.1 ?>s">
                        <!-- Evaluation Header -->
                        <div class="flex items-start justify-between mb-4">
                            <div>
                                <h3 class="font-semibold text-corporate-800 text-lg mb-1">
                                    <?= htmlspecialchars($evaluacion['titulo'] ?: 'Evaluación 360°') ?>
                                </h3>
                                <p class="text-corporate-600 text-sm">
                                    Código: <span class="font-mono"><?= $evaluacion['codigo_evaluacion'] ?></span>
                                </p>
                                <p class="text-corporate-600 text-sm">
                                    Creada: <?= date('d/m/Y', strtotime($evaluacion['fecha_creacion'])) ?>
                                </p>
                            </div>
                            <span class="bg-<?= $evaluacion['estado'] == 'activa' ? 'green' : 'gray' ?>-100 text-<?= $evaluacion['estado'] == 'activa' ? 'green' : 'gray' ?>-800 text-xs font-medium px-2.5 py-1 rounded-full">
                                <?= ucfirst($evaluacion['estado']) ?>
                            </span>
                        </div>

                        <!-- Progress -->
                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-corporate-700">Progreso de Evaluación</span>
                                <span class="text-sm text-corporate-600">
                                    <?= $evaluacion['completadas'] ?> / <?= $evaluacion['total_evaluadores'] ?> completadas
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <?php 
                                $progress = $evaluacion['total_evaluadores'] > 0 ? 
                                    ($evaluacion['completadas'] / $evaluacion['total_evaluadores']) * 100 : 0;
                                ?>
                                <div class="bg-gradient-to-r from-green-500 to-emerald-500 h-2 rounded-full transition-all duration-500" 
                                     style="width: <?= $progress ?>%"></div>
                            </div>
                        </div>

                        <!-- Status and Actions -->
                        <div class="flex justify-between items-center">
                            <div class="text-sm text-corporate-600">
                                <?php if ($evaluacion['completadas'] == 0): ?>
                                    <i class="fas fa-clock text-yellow-500 mr-1"></i>
                                    Esperando evaluaciones
                                <?php elseif ($evaluacion['completadas'] < $evaluacion['total_evaluadores']): ?>
                                    <i class="fas fa-hourglass-half text-orange-500 mr-1"></i>
                                    En progreso
                                <?php else: ?>
                                    <i class="fas fa-check-circle text-green-500 mr-1"></i>
                                    Evaluación completa
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($evaluacion['completadas'] > 0): ?>
                                <a href="admin/resultados.php?ver=<?= $evaluacion['id'] ?>" 
                                   class="bg-primary-500 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-primary-600 transition-colors">
                                    <i class="fas fa-eye mr-1"></i>
                                    Ver Resultados
                                </a>
                            <?php else: ?>
                                <span class="bg-gray-100 text-gray-500 px-4 py-2 rounded-lg text-sm">
                                    Sin resultados aún
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Help Section -->
        <div class="mt-12 bg-blue-50 rounded-xl p-6 animate-slide-up">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-question-circle text-blue-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-blue-900 mb-2">
                        ¿Cómo funciona la evaluación 360°?
                    </h3>
                    <div class="text-blue-800 text-sm space-y-2">
                        <p>• <strong>Múltiples perspectivas:</strong> Recibes feedback de jefes, compañeros, subordinados y tu autoevaluación</p>
                        <p>• <strong>Análisis integral:</strong> Los resultados muestran fortalezas y áreas de mejora desde diferentes puntos de vista</p>
                        <p>• <strong>Desarrollo profesional:</strong> Usa los insights para crear tu plan de crecimiento personal</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>