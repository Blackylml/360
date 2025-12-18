<?php
$page_title = 'Gestión de Evaluaciones - Evaluación 360°';
require_once '../includes/header_auth.php';

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

$mensaje = '';
$error = '';

// Procesar acciones
if ($_POST) {
    if (isset($_POST['cambiar_estado'])) {
        $evaluacion_id = $_POST['evaluacion_id'];
        $nuevo_estado = $_POST['nuevo_estado'];
        
        // Verificar que la evaluación pertenece a la empresa del admin
        $check_query = "SELECT id FROM evaluaciones WHERE id = ?" . 
                      ($auth->isSuperAdmin() ? '' : ' AND empresa_id = ?');
        $check_stmt = $db->prepare($check_query);
        $check_params = [$evaluacion_id];
        if (!$auth->isSuperAdmin()) {
            $check_params[] = $empresa_defecto['id'];
        }
        $check_stmt->execute($check_params);
        
        if ($check_stmt->fetch()) {
            $query = "UPDATE evaluaciones SET estado = ? WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$nuevo_estado, $evaluacion_id])) {
                $mensaje = "Estado de evaluación actualizado correctamente";
            } else {
                $error = "Error al actualizar el estado";
            }
        } else {
            $error = "No tienes permisos para modificar esta evaluación";
        }
    }
    
    if (isset($_POST['eliminar_evaluacion'])) {
        $evaluacion_id = $_POST['evaluacion_id'];
        
        // Verificar que la evaluación pertenece a la empresa del admin
        $check_query = "SELECT id FROM evaluaciones WHERE id = ?" . 
                      ($auth->isSuperAdmin() ? '' : ' AND empresa_id = ?');
        $check_stmt = $db->prepare($check_query);
        $check_params = [$evaluacion_id];
        if (!$auth->isSuperAdmin()) {
            $check_params[] = $empresa_defecto['id'];
        }
        $check_stmt->execute($check_params);
        
        if ($check_stmt->fetch()) {
            $query = "UPDATE evaluaciones SET estado = 'pausada' WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$evaluacion_id])) {
                $mensaje = "Evaluación pausada correctamente";
            } else {
                $error = "Error al pausar la evaluación";
            }
        } else {
            $error = "No tienes permisos para pausar esta evaluación";
        }
    }
}

// Obtener evaluaciones filtradas por empresa
if ($auth->isSuperAdmin()) {
    $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento,
                     empresa.nombre as empresa_nombre,
                     COUNT(DISTINCT ea.id) as total_evaluadores,
                     COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as completadas,
                     AVG(CASE WHEN re.promedio_competencia IS NOT NULL THEN re.promedio_competencia END) as promedio_general
              FROM evaluaciones e 
              JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
              JOIN empresas empresa ON e.empresa_id = empresa.id
              LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
              LEFT JOIN resultados_evaluacion re ON e.id = re.evaluacion_id
              GROUP BY e.id, e.empresa_id, e.empleado_evaluado_id, e.codigo_evaluacion, e.qr_code, e.titulo, e.fecha_inicio, e.fecha_fin, e.estado, e.creado_por, e.fecha_creacion, emp.nombre, emp.puesto, emp.departamento, empresa.nombre
              ORDER BY e.fecha_creacion DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
} else {
    $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento,
                     empresa.nombre as empresa_nombre,
                     COUNT(DISTINCT ea.id) as total_evaluadores,
                     COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as completadas,
                     AVG(CASE WHEN re.promedio_competencia IS NOT NULL THEN re.promedio_competencia END) as promedio_general
              FROM evaluaciones e 
              JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
              JOIN empresas empresa ON e.empresa_id = empresa.id
              LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
              LEFT JOIN resultados_evaluacion re ON e.id = re.evaluacion_id
              WHERE e.empresa_id = ?
              GROUP BY e.id, e.empresa_id, e.empleado_evaluado_id, e.codigo_evaluacion, e.qr_code, e.titulo, e.fecha_inicio, e.fecha_fin, e.estado, e.creado_por, e.fecha_creacion, emp.nombre, emp.puesto, emp.departamento, empresa.nombre
              ORDER BY e.fecha_creacion DESC";
    $stmt = $db->prepare($query);
    $stmt->execute([$empresa_defecto['id']]);
}
$evaluaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100">
    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-blue-900 via-blue-800 to-indigo-900 text-white relative overflow-hidden">
        <div class="absolute inset-0 bg-black opacity-20"></div>
        <div class="absolute inset-0" style="background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmYiIGZpbGwtb3BhY2l0eT0iMC4xIj48Y2lyY2xlIGN4PSIzMCIgY3k9IjMwIiByPSI0Ii8+PC9nPjwvZz48L3N2Zz4='); opacity: 0.1;"></div>
        
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="flex justify-between items-center">
                <div>
                    <div class="inline-flex items-center justify-center p-3 bg-blue-500 bg-opacity-20 rounded-full mb-6">
                        <i class="fas fa-clipboard-list text-4xl text-blue-200"></i>
                    </div>
                    <h1 class="text-4xl md:text-5xl font-bold mb-4">
                        Gestión de <span class="text-blue-300">Evaluaciones</span>
                    </h1>
                    <p class="text-xl text-blue-100 max-w-3xl leading-relaxed">
                        Administra todas las evaluaciones 360° de tu organización desde un panel centralizado.
                    </p>
                </div>
                <div class="hidden lg:block">
                    <a href="crear_evaluacion.php" class="inline-flex items-center px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-200">
                        <i class="fas fa-plus mr-3"></i>
                        Nueva Evaluación
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">

        <?php if ($mensaje): ?>
            <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-600"></i>
                <span><?= $mensaje ?></span>
                <button onclick="this.parentElement.style.display='none'" class="ml-auto text-green-600 hover:text-green-800">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-red-600"></i>
                <span><?= $error ?></span>
                <button onclick="this.parentElement.style.display='none'" class="ml-auto text-red-600 hover:text-red-800">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Stats Dashboard -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
            <?php
            $stats = [
                'activa' => 0,
                'completada' => 0,
                'pausada' => 0,
                'total' => count($evaluaciones)
            ];
            foreach ($evaluaciones as $eval) {
                $estado = $eval['estado'] === 'finalizada' ? 'completada' : $eval['estado'];
                $stats[$estado]++;
            }
            ?>
            
            <div class="bg-white rounded-2xl shadow-xl p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-play-circle text-green-600 text-2xl"></i>
                </div>
                <div class="text-3xl font-bold text-gray-800 mb-2"><?= $stats['activa'] ?></div>
                <div class="text-gray-600">Activas</div>
            </div>
            
            <div class="bg-white rounded-2xl shadow-xl p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-circle text-blue-600 text-2xl"></i>
                </div>
                <div class="text-3xl font-bold text-gray-800 mb-2"><?= $stats['completada'] ?></div>
                <div class="text-gray-600">Completadas</div>
            </div>
            
            <div class="bg-white rounded-2xl shadow-xl p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-pause-circle text-yellow-600 text-2xl"></i>
                </div>
                <div class="text-3xl font-bold text-gray-800 mb-2"><?= $stats['pausada'] ?></div>
                <div class="text-gray-600">Pausadas</div>
            </div>
            
            <div class="bg-white rounded-2xl shadow-xl p-6 text-center transform hover:scale-105 transition-all duration-200">
                <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-list text-purple-600 text-2xl"></i>
                </div>
                <div class="text-3xl font-bold text-gray-800 mb-2"><?= $stats['total'] ?></div>
                <div class="text-gray-600">Total</div>
            </div>
        </div>

        <!-- Lista de evaluaciones -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden mb-12">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-bold text-white flex items-center">
                        <i class="fas fa-list mr-3"></i>
                        Todas las Evaluaciones
                    </h2>
                    <div class="lg:hidden">
                        <a href="crear_evaluacion.php" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg transition-colors">
                            <i class="fas fa-plus mr-2"></i>
                            Nueva
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <?php if (empty($evaluaciones)): ?>
                    <div class="text-center py-16">
                        <div class="w-32 h-32 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-clipboard-list text-blue-600 text-4xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-4">No hay evaluaciones creadas</h3>
                        <p class="text-gray-600 mb-8">Comienza creando tu primera evaluación 360°</p>
                        <a href="crear_evaluacion.php" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-200">
                            <i class="fas fa-plus mr-3"></i>
                            Crear Primera Evaluación
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-6">
                        <?php foreach ($evaluaciones as $eval): ?>
                            <div class="border border-gray-200 rounded-xl p-6 hover:shadow-lg transition-all duration-200 hover:border-blue-300">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                                    <!-- Main Info -->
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
                                        
                                        <!-- Progress Bar -->
                                        <?php if ($eval['total_evaluadores'] > 0): ?>
                                            <?php $porcentaje = ($eval['completadas'] / $eval['total_evaluadores']) * 100; ?>
                                            <div class="mb-3">
                                                <div class="flex justify-between items-center mb-1">
                                                    <span class="text-sm text-gray-600">Progreso de Evaluación</span>
                                                    <span class="text-sm font-semibold text-gray-800">
                                                        <?= $eval['completadas'] ?>/<?= $eval['total_evaluadores'] ?> (<?= round($porcentaje) ?>%)
                                                    </span>
                                                </div>
                                                <div class="w-full bg-gray-200 rounded-full h-3">
                                                    <div class="bg-gradient-to-r from-blue-500 to-indigo-600 h-3 rounded-full transition-all duration-300" 
                                                         style="width: <?= $porcentaje ?>%"></div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Score if available -->
                                        <?php if ($eval['promedio_general']): ?>
                                            <div class="flex items-center mb-3">
                                                <span class="text-sm text-gray-600 mr-3">Score General:</span>
                                                <div class="flex items-center">
                                                    <div class="w-24 bg-gray-200 rounded-full h-2 mr-2">
                                                        <div class="bg-gradient-to-r from-green-500 to-emerald-600 h-2 rounded-full" 
                                                             style="width: <?= ($eval['promedio_general']/5)*100 ?>%"></div>
                                                    </div>
                                                    <span class="text-sm font-semibold text-gray-800">
                                                        <?= number_format($eval['promedio_general'], 1) ?>/5.0
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="text-xs text-gray-500">
                                            <span class="mr-4"><i class="fas fa-calendar mr-1"></i> Inicio: <?= date('d/m/Y', strtotime($eval['fecha_inicio'])) ?></span>
                                            <span><i class="fas fa-calendar-alt mr-1"></i> Fin: <?= date('d/m/Y', strtotime($eval['fecha_fin'])) ?></span>
                                        </div>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <div class="flex flex-wrap gap-2 lg:flex-col lg:w-48">
                                        <?php if ($eval['completadas'] > 0): ?>
                                            <a href="resultados_premium_ejecutivo.php?id=<?= $eval['id'] ?>" 
                                               class="flex items-center justify-center px-4 py-2 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white text-sm font-medium rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                                <i class="fas fa-crown mr-2"></i>
                                                Premium
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="resultados.php?ver=<?= $eval['id'] ?>" 
                                           class="flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                                            <i class="fas fa-chart-bar mr-2"></i>
                                            Resultados
                                        </a>
                                        
                                        <button onclick="compartirEvaluacion('<?= $eval['codigo_evaluacion'] ?>')" 
                                                class="flex items-center justify-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors">
                                            <i class="fas fa-share mr-2"></i>
                                            Compartir
                                        </button>
                                        
                                        <!-- Estado dropdown -->
                                        <div class="relative group">
                                            <button class="flex items-center justify-center w-full px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium rounded-lg transition-colors">
                                                <i class="fas fa-cog mr-2"></i>
                                                Estado
                                                <i class="fas fa-chevron-down ml-2 text-xs"></i>
                                            </button>
                                            
                                            <div class="absolute top-full left-0 right-0 mt-2 bg-white rounded-lg shadow-xl border border-gray-200 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-10">
                                                <div class="py-2">
                                                    <?php if ($eval['estado'] != 'activa'): ?>
                                                        <button onclick="cambiarEstado(<?= $eval['id'] ?>, 'activa')" 
                                                                class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-green-50 hover:text-green-700 transition-colors">
                                                            <i class="fas fa-play mr-3 w-4"></i>
                                                            Activar
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($eval['estado'] != 'finalizada'): ?>
                                                        <button onclick="cambiarEstado(<?= $eval['id'] ?>, 'finalizada')" 
                                                                class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 transition-colors">
                                                            <i class="fas fa-check mr-3 w-4"></i>
                                                            Finalizar
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($eval['estado'] != 'pausada'): ?>
                                                        <button onclick="cambiarEstado(<?= $eval['id'] ?>, 'pausada')" 
                                                                class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-yellow-50 hover:text-yellow-700 transition-colors">
                                                            <i class="fas fa-pause mr-3 w-4"></i>
                                                            Pausar
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal para compartir -->
<div id="modalCompartir" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full transform transition-all duration-300">
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white p-6 rounded-t-2xl">
            <div class="flex justify-between items-center">
                <h3 class="text-xl font-bold flex items-center">
                    <i class="fas fa-share mr-3"></i>
                    Compartir Evaluación
                </h3>
                <button onclick="cerrarModal()" class="text-white hover:text-gray-200 transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>
        
        <div class="p-6 space-y-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Código de Evaluación:</label>
                <div class="flex rounded-lg border border-gray-300">
                    <input type="text" id="codigoCompartir" class="flex-1 px-4 py-3 rounded-l-lg border-0 bg-gray-50" readonly>
                    <button onclick="copiarCodigo()" class="px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-r-lg transition-colors">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">URL Directa:</label>
                <div class="flex rounded-lg border border-gray-300">
                    <input type="text" id="urlCompartir" class="flex-1 px-4 py-3 rounded-l-lg border-0 bg-gray-50" readonly>
                    <button onclick="copiarURL()" class="px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-r-lg transition-colors">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                    <div class="text-sm text-blue-800">
                        Comparte este código o URL con los evaluadores para que puedan responder la evaluación.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Formularios ocultos para acciones -->
<form id="formCambiarEstado" method="post" style="display: none;">
    <input type="hidden" name="evaluacion_id" id="estadoEvaluacionId">
    <input type="hidden" name="nuevo_estado" id="nuevoEstado">
    <input type="hidden" name="cambiar_estado" value="1">
</form>

<script>
    function compartirEvaluacion(codigo) {
        document.getElementById('codigoCompartir').value = codigo;
        document.getElementById('urlCompartir').value = 
            window.location.origin + '/web/360/responder.php?codigo=' + codigo;
        
        document.getElementById('modalCompartir').classList.remove('hidden');
    }
    
    function cerrarModal() {
        document.getElementById('modalCompartir').classList.add('hidden');
    }
    
    // Close modal when clicking outside
    document.getElementById('modalCompartir').addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModal();
        }
    });

    function cambiarEstado(evaluacionId, nuevoEstado) {
        if (confirm('¿Estás seguro de cambiar el estado de esta evaluación?')) {
            document.getElementById('estadoEvaluacionId').value = evaluacionId;
            document.getElementById('nuevoEstado').value = nuevoEstado;
            document.getElementById('formCambiarEstado').submit();
        }
    }

    async function copiarCodigo() {
        const input = document.getElementById('codigoCompartir');
        try {
            await navigator.clipboard.writeText(input.value);
            mostrarNotificacion('Código copiado al portapapeles', 'success');
        } catch (err) {
            input.select();
            document.execCommand('copy');
            mostrarNotificacion('Código copiado al portapapeles', 'success');
        }
    }

    async function copiarURL() {
        const input = document.getElementById('urlCompartir');
        try {
            await navigator.clipboard.writeText(input.value);
            mostrarNotificacion('URL copiada al portapapeles', 'success');
        } catch (err) {
            input.select();
            document.execCommand('copy');
            mostrarNotificacion('URL copiada al portapapeles', 'success');
        }
    }
    
    function mostrarNotificacion(mensaje, tipo) {
        const notif = document.createElement('div');
        notif.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg transform translate-x-full transition-transform duration-300 ${
            tipo === 'success' ? 'bg-green-600 text-white' : 'bg-red-600 text-white'
        }`;
        notif.innerHTML = `<i class="fas fa-check-circle mr-2"></i>${mensaje}`;
        document.body.appendChild(notif);
        
        setTimeout(() => {
            notif.classList.remove('translate-x-full');
        }, 100);
        
        setTimeout(() => {
            notif.classList.add('translate-x-full');
            setTimeout(() => {
                document.body.removeChild(notif);
            }, 300);
        }, 3000);
    }
</script>

<?php require_once '../includes/footer.php'; ?>