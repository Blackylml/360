<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
require_once 'classes/Evaluacion.php';

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Require login
$auth->requireLogin();
$currentUser = $auth->getCurrentUser();

if (!$currentUser['empleado_data']) {
    $error = 'No tienes un perfil de empleado asociado. Contacta al administrador.';
}

$error = '';
$success = '';

// Process evaluation response
if ($_POST && !$error) {
    if (isset($_POST['responder_evaluacion'])) {
        $evaluacion_id = $_POST['evaluacion_id'];
        $tipo_evaluador_id = $_POST['tipo_evaluador_id'];
        $respuestas = $_POST['respuestas'] ?? [];
        
        if (empty($respuestas)) {
            $error = 'Por favor completa todas las preguntas';
        } else {
            // Get evaluation data
            $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento
                      FROM evaluaciones e 
                      JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
                      WHERE e.id = ? AND e.estado = 'activa'";
            $stmt = $db->prepare($query);
            $stmt->execute([$evaluacion_id]);
            $evaluacion_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($evaluacion_data) {
                // Check if already evaluated
                $query = "SELECT id FROM evaluadores_asignados 
                          WHERE evaluacion_id = ? AND num_ficha_evaluador = ? AND tipo_evaluador_id = ? AND completada = 1";
                $stmt = $db->prepare($query);
                $stmt->execute([$evaluacion_id, $currentUser['empleado_data']['num_ficha'], $tipo_evaluador_id]);
                
                if ($stmt->fetch()) {
                    $error = 'Ya has completado esta evaluación con este tipo de relación';
                } else {
                    // Create evaluator assignment
                    $evaluacion = new Evaluacion($db);
                    $evaluacion->id = $evaluacion_id;
                    
                    $datos_evaluador = [
                        'evaluador_id' => $currentUser['empleado_id'],
                        'nombre' => $currentUser['empleado_data']['nombre'],
                        'departamento' => $currentUser['empleado_data']['departamento'],
                        'puesto' => $currentUser['empleado_data']['puesto'],
                        'num_ficha' => $currentUser['empleado_data']['num_ficha']
                    ];
                    
                    $evaluador_asignado_id = $evaluacion->asignarEvaluador($tipo_evaluador_id, $datos_evaluador);
                    
                    if ($evaluador_asignado_id) {
                        // Save responses
                        $evaluacion->empresa_id = $evaluacion_data['empresa_id'];
                        if ($evaluacion->guardarRespuestas($evaluador_asignado_id, $respuestas)) {
                            // Remove completed evaluation from session
                            if (isset($_SESSION['evaluaciones_pendientes_codigo'])) {
                                $_SESSION['evaluaciones_pendientes_codigo'] = array_filter(
                                    $_SESSION['evaluaciones_pendientes_codigo'], 
                                    function($e) use ($evaluacion_id) {
                                        return $e['id'] != $evaluacion_id;
                                    }
                                );
                            }
                            $success = '¡Evaluación completada exitosamente! Gracias por tu participación.';
                        } else {
                            $error = 'Error al guardar las respuestas. Inténtalo de nuevo.';
                        }
                    } else {
                        $error = 'Error al registrar el evaluador';
                    }
                }
            } else {
                $error = 'Evaluación no encontrada o inactiva';
            }
        }
    }
}

// Initialize session for pending evaluations if not exists
if (!isset($_SESSION['evaluaciones_pendientes_codigo'])) {
    $_SESSION['evaluaciones_pendientes_codigo'] = [];
}

// Handle evaluation code lookup - add to pending list
$evaluacion_agregada = null;
if (isset($_GET['codigo']) && !empty($_GET['codigo'])) {
    $codigo_buscar = strtoupper(trim($_GET['codigo']));
    
    // Search for evaluation by code to validate it exists
    $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento, empresa.nombre as empresa_nombre
              FROM evaluaciones e 
              JOIN empleados emp ON e.empleado_evaluado_id = emp.id
              JOIN empresas empresa ON e.empresa_id = empresa.id
              WHERE e.codigo_evaluacion = ? AND e.estado = 'activa'";
    $stmt = $db->prepare($query);
    $stmt->execute([$codigo_buscar]);
    $evaluacion_encontrada = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($evaluacion_encontrada) {
        // Check if user can evaluate (must have employee profile)
        if (!$currentUser['empleado_data']) {
            $error = 'Necesitas tener un perfil de empleado asociado para realizar evaluaciones. Contacta al administrador.';
        } else {
            // Check if already in session
            $ya_agregada = false;
            foreach ($_SESSION['evaluaciones_pendientes_codigo'] as $eval_sesion) {
                if ($eval_sesion['id'] == $evaluacion_encontrada['id']) {
                    $ya_agregada = true;
                    break;
                }
            }
            
            if (!$ya_agregada) {
                // Add to session for persistence
                $_SESSION['evaluaciones_pendientes_codigo'][] = $evaluacion_encontrada;
                $success = '¡Evaluación encontrada y agregada a tu lista! Puedes completarla haciendo clic en "Evaluar Ahora".';
            } else {
                $success = 'Esta evaluación ya está en tu lista de pendientes.';
            }
        }
    } else {
        $error = 'Código de evaluación no encontrado o la evaluación no está activa. Verifica el código e inténtalo de nuevo.';
    }
}

// Get user's pending evaluations
$evaluaciones_pendientes = [];
if ($currentUser['empleado_data'] && !$error) {
    $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento,
                     ea.tipo_evaluador_id, te.nombre as tipo_evaluador,
                     ea.id as evaluador_asignado_id
              FROM evaluaciones e 
              JOIN empleados emp ON e.empleado_evaluado_id = emp.id
              LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id 
                   AND ea.num_ficha_evaluador = ? AND ea.completada = 0
              JOIN tipos_evaluador te ON ea.tipo_evaluador_id = te.id
              WHERE e.estado = 'activa' AND ea.id IS NOT NULL
              ORDER BY e.fecha_creacion DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$currentUser['empleado_data']['num_ficha']]);
    $evaluaciones_pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Add evaluations from session to the list
if (!empty($_SESSION['evaluaciones_pendientes_codigo'])) {
    foreach ($_SESSION['evaluaciones_pendientes_codigo'] as $eval_codigo) {
        // Check if evaluation is still active
        $query = "SELECT estado FROM evaluaciones WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$eval_codigo['id']]);
        $estado = $stmt->fetchColumn();
        
        if ($estado === 'activa') {
            // Add special properties to identify this as a code-based evaluation
            $eval_codigo['es_codigo'] = true;
            $eval_codigo['tipo_evaluador'] = 'Por definir';
            $eval_codigo['tipo_evaluador_id'] = null;
            $eval_codigo['evaluador_asignado_id'] = null;
            
            // Add to the beginning of the list
            array_unshift($evaluaciones_pendientes, $eval_codigo);
        } else {
            // Remove inactive evaluations from session
            $_SESSION['evaluaciones_pendientes_codigo'] = array_filter(
                $_SESSION['evaluaciones_pendientes_codigo'], 
                function($e) use ($eval_codigo) {
                    return $e['id'] !== $eval_codigo['id'];
                }
            );
        }
    }
}

// Get evaluation questions for modal
$preguntas_evaluacion = [];
if (isset($_GET['evaluar']) && $currentUser['empleado_data']) {
    $evaluacion_id = $_GET['evaluar'];
    $tipo_evaluador_id = $_GET['tipo'] ?? null;
    
    if ($evaluacion_id && $tipo_evaluador_id) {
        // Get evaluation and questions
        $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento
                  FROM evaluaciones e 
                  JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
                  WHERE e.id = ? AND e.estado = 'activa'";
        $stmt = $db->prepare($query);
        $stmt->execute([$evaluacion_id]);
        $evaluacion_actual = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($evaluacion_actual) {
            $evaluacion = new Evaluacion($db);
            $evaluacion->empresa_id = $evaluacion_actual['empresa_id'];
            $preguntas_evaluacion = $evaluacion->obtenerPreguntas();
        }
    }
}

$page_title = 'Mis Evaluaciones - Evaluación 360°';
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
                            <i class="fas fa-clipboard-list mr-3 text-primary-500"></i>
                            Mis Evaluaciones
                        </h1>
                        <p class="text-corporate-600">
                            Completa las evaluaciones 360° que te han sido asignadas
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-corporate-600">Evaluaciones pendientes</p>
                        <p class="text-3xl font-bold text-primary-600"><?= count($evaluaciones_pendientes) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                    <p class="text-red-700"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i>
                    <p class="text-green-700"><?= htmlspecialchars($success) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- QR Scanner and Code Entry Section -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8 animate-fade-in">
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold text-corporate-800 mb-2">
                    <i class="fas fa-qrcode mr-3 text-primary-500"></i>
                    Acceder con Código QR
                </h2>
                <p class="text-corporate-600">
                    Escanea el código QR o ingresa manualmente el código de evaluación
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- QR Scanner -->
                <div class="text-center">
                    <div class="bg-gradient-to-br from-primary-50 to-primary-100 rounded-lg p-6 mb-4">
                        <div id="qr-reader" class="w-full max-w-sm mx-auto">
                            <div class="bg-gray-200 rounded-lg p-8 mb-4">
                                <i class="fas fa-camera text-gray-400 text-4xl mb-4"></i>
                                <p class="text-gray-600 text-sm">Cámara no iniciada</p>
                            </div>
                        </div>
                        <button id="start-scan" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-camera mr-2"></i>
                            Iniciar Escáner
                        </button>
                        <button id="stop-scan" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200 hidden">
                            <i class="fas fa-stop mr-2"></i>
                            Detener Escáner
                        </button>
                    </div>
                    <p class="text-sm text-corporate-600">
                        <i class="fas fa-info-circle mr-1"></i>
                        Permite el acceso a la cámara para escanear códigos QR
                    </p>
                </div>

                <!-- Manual Code Entry -->
                <div>
                    <div class="bg-gradient-to-br from-green-50 to-emerald-100 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-corporate-800 mb-4 text-center">
                            <i class="fas fa-keyboard mr-2 text-green-600"></i>
                            Ingresar Código Manualmente
                        </h3>
                        <form id="manual-code-form" method="GET" class="space-y-4">
                            <div>
                                <label for="codigo_evaluacion" class="block text-sm font-medium text-corporate-700 mb-2">
                                    Código de Evaluación
                                </label>
                                <input 
                                    type="text" 
                                    id="codigo_evaluacion" 
                                    name="codigo" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 text-center font-mono text-lg"
                                    placeholder="EVL-XXXX-XXXX-XXXX"
                                    pattern="[A-Z0-9\-]+"
                                    style="text-transform: uppercase;"
                                    required
                                >
                            </div>
                            <button 
                                type="submit" 
                                class="w-full btn-corporate text-white py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200"
                            >
                                <i class="fas fa-search mr-2"></i>
                                Buscar Evaluación
                            </button>
                        </form>
                    </div>
                    
                    <div class="mt-4 text-center">
                        <p class="text-sm text-corporate-600">
                            <i class="fas fa-lightbulb mr-1 text-yellow-500"></i>
                            El código se encuentra en el email de invitación o en el código QR
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Evaluations List -->
        <?php if (empty($evaluaciones_pendientes) && !$error): ?>
            <div class="bg-white rounded-xl shadow-lg p-8 text-center animate-fade-in">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-check-circle text-green-500 text-3xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-2">
                    ¡Todas las evaluaciones completadas!
                </h3>
                <p class="text-corporate-600 mb-6">
                    No tienes evaluaciones pendientes en este momento. ¡Excelente trabajo!
                </p>
                <a href="dashboard.php" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                    <i class="fas fa-home mr-2"></i>
                    Volver al Dashboard
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach ($evaluaciones_pendientes as $index => $evaluacion): ?>
                    <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: <?= $index * 0.1 ?>s">
                        <!-- Evaluation Header -->
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-user text-white text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-corporate-800 text-lg">
                                        <?= htmlspecialchars($evaluacion['empleado_nombre']) ?>
                                    </h3>
                                    <p class="text-corporate-600 text-sm">
                                        <?= htmlspecialchars($evaluacion['puesto']) ?> • <?= htmlspecialchars($evaluacion['departamento']) ?>
                                    </p>
                                </div>
                            </div>
                            <?php if (isset($evaluacion['es_codigo']) && $evaluacion['es_codigo']): ?>
                                <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-1 rounded-full">
                                    <i class="fas fa-qrcode mr-1"></i>
                                    <?= htmlspecialchars($evaluacion['tipo_evaluador']) ?>
                                </span>
                            <?php else: ?>
                                <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-1 rounded-full">
                                    <?= htmlspecialchars($evaluacion['tipo_evaluador']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Evaluation Details -->
                        <div class="bg-gray-50 rounded-lg p-4 mb-4">
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <p class="text-corporate-500 font-medium">Código:</p>
                                    <p class="text-corporate-800 font-mono"><?= $evaluacion['codigo_evaluacion'] ?></p>
                                </div>
                                <div>
                                    <p class="text-corporate-500 font-medium">Fecha límite:</p>
                                    <p class="text-corporate-800">
                                        <?= $evaluacion['fecha_fin'] ? date('d/m/Y', strtotime($evaluacion['fecha_fin'])) : 'Sin límite' ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Evaluation Description -->
                        <?php if (!empty($evaluacion['titulo'])): ?>
                            <div class="mb-4">
                                <p class="text-corporate-700 text-sm">
                                    <i class="fas fa-info-circle mr-2 text-primary-500"></i>
                                    <?= htmlspecialchars($evaluacion['titulo']) ?>
                                </p>
                            </div>
                        <?php endif; ?>

                        <!-- Action Button -->
                        <div class="flex justify-end">
                            <?php if (isset($evaluacion['es_codigo']) && $evaluacion['es_codigo']): ?>
                                <!-- For code-based evaluations, go to responder.php -->
                                <a href="responder.php?codigo=<?= urlencode($evaluacion['codigo_evaluacion']) ?>" 
                                   class="btn-corporate text-white px-6 py-2 rounded-lg font-medium text-sm hover:shadow-lg transition-all duration-200">
                                    <i class="fas fa-clipboard-check mr-2"></i>
                                    Evaluar Ahora
                                </a>
                            <?php else: ?>
                                <!-- For assigned evaluations, use existing modal -->
                                <a href="?evaluar=<?= $evaluacion['id'] ?>&tipo=<?= $evaluacion['tipo_evaluador_id'] ?>" 
                                   class="btn-corporate text-white px-6 py-2 rounded-lg font-medium text-sm hover:shadow-lg transition-all duration-200">
                                    <i class="fas fa-clipboard-check mr-2"></i>
                                    Evaluar Ahora
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Evaluation Modal -->
<?php if (!empty($preguntas_evaluacion) && isset($evaluacion_actual)): ?>
<div id="evaluationModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-primary-500 to-primary-600 p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold mb-2">Evaluación 360°</h2>
                    <p class="text-blue-100">
                        Evaluando a: <strong><?= htmlspecialchars($evaluacion_actual['empleado_nombre']) ?></strong>
                    </p>
                    <p class="text-blue-100 text-sm">
                        Como: <?php
                        $query = "SELECT nombre FROM tipos_evaluador WHERE id = ?";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$tipo_evaluador_id]);
                        echo htmlspecialchars($stmt->fetchColumn());
                        ?>
                    </p>
                </div>
                <button onclick="closeEvaluationModal()" class="text-white hover:text-gray-200 transition-colors">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
        </div>

        <!-- Modal Body -->
        <div class="p-6 overflow-y-auto max-h-[calc(90vh-140px)]">
            <form method="POST" id="evaluationForm" class="space-y-6">
                <input type="hidden" name="evaluacion_id" value="<?= $evaluacion_id ?>">
                <input type="hidden" name="tipo_evaluador_id" value="<?= $tipo_evaluador_id ?>">
                
                <?php
                $preguntas_por_competencia = [];
                foreach ($preguntas_evaluacion as $pregunta) {
                    $preguntas_por_competencia[$pregunta['competencia_nombre']][] = $pregunta;
                }
                
                foreach ($preguntas_por_competencia as $competencia => $preguntas):
                ?>
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-corporate-800 mb-4 flex items-center">
                            <div class="w-2 h-2 bg-primary-500 rounded-full mr-3"></div>
                            <?= htmlspecialchars($competencia) ?>
                        </h3>
                        
                        <div class="space-y-4">
                            <?php foreach ($preguntas as $pregunta): ?>
                                <div class="bg-white rounded-lg p-4">
                                    <div class="flex items-start justify-between mb-3">
                                        <label class="text-corporate-700 font-medium text-sm flex-1">
                                            <?= $pregunta['numero_pregunta'] ?>. <?= htmlspecialchars($pregunta['pregunta']) ?>
                                        </label>
                                    </div>
                                    
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs text-corporate-500">Deficiente</span>
                                        <div class="flex space-x-2">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <label class="cursor-pointer">
                                                    <input type="radio" 
                                                           name="respuestas[<?= $pregunta['id'] ?>]" 
                                                           value="<?= $i ?>" 
                                                           class="sr-only peer" 
                                                           required>
                                                    <div class="w-10 h-10 border-2 border-gray-300 rounded-full flex items-center justify-center text-sm font-medium transition-all duration-200 peer-checked:border-primary-500 peer-checked:bg-primary-500 peer-checked:text-white hover:border-primary-400 hover:bg-primary-50">
                                                        <?= $i ?>
                                                    </div>
                                                </label>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="text-xs text-corporate-500">Excelente</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Submit Section -->
                <div class="bg-primary-50 rounded-lg p-6 text-center">
                    <h4 class="font-semibold text-corporate-800 mb-2">¿Listo para enviar?</h4>
                    <p class="text-corporate-600 text-sm mb-4">
                        Revisa tus respuestas antes de enviar. Una vez enviada, no podrás modificar la evaluación.
                    </p>
                    <div class="flex justify-center space-x-4">
                        <button type="button" onclick="closeEvaluationModal()" 
                                class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancelar
                        </button>
                        <button type="submit" name="responder_evaluacion"
                                class="btn-corporate text-white px-8 py-2 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-paper-plane mr-2"></i>
                            Enviar Evaluación
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    function closeEvaluationModal() {
        window.location.href = 'evaluaciones.php';
    }

    // Form validation
    document.getElementById('evaluationForm')?.addEventListener('submit', function(e) {
        const radioGroups = {};
        const radios = this.querySelectorAll('input[type="radio"]');
        
        radios.forEach(radio => {
            if (!radioGroups[radio.name]) {
                radioGroups[radio.name] = false;
            }
            if (radio.checked) {
                radioGroups[radio.name] = true;
            }
        });
        
        const unanswered = Object.values(radioGroups).filter(answered => !answered);
        
        if (unanswered.length > 0) {
            e.preventDefault();
            alert('Por favor responde todas las preguntas antes de enviar la evaluación.');
            return false;
        }
        
        if (!confirm('¿Estás seguro de que quieres enviar esta evaluación? No podrás modificarla después.')) {
            e.preventDefault();
            return false;
        }
    });

    // Auto-scroll to modal
    <?php if (!empty($preguntas_evaluacion)): ?>
        document.getElementById('evaluationModal').scrollIntoView({ behavior: 'smooth' });
    <?php endif; ?>
</script>

<!-- QR Scanner Library -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script>
    let html5QrCode = null;
    let isScanning = false;

    // QR Scanner functionality
    document.getElementById('start-scan').addEventListener('click', function() {
        startQRScanner();
    });

    document.getElementById('stop-scan').addEventListener('click', function() {
        stopQRScanner();
    });

    function startQRScanner() {
        const qrReaderElement = document.getElementById('qr-reader');
        
        // Clear the placeholder content
        qrReaderElement.innerHTML = '<div id="qr-reader-container" style="width: 100%;"></div>';
        
        html5QrCode = new Html5Qrcode("qr-reader-container");
        
        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            aspectRatio: 1.0
        };

        html5QrCode.start(
            { facingMode: "environment" }, // Use back camera
            config,
            (decodedText, decodedResult) => {
                // Handle successful scan
                handleQRResult(decodedText);
                stopQRScanner();
            },
            (errorMessage) => {
                // Handle scan error (usually means no QR code detected)
                // We can ignore these as they're normal
            }
        ).catch(err => {
            console.error('Error starting QR scanner:', err);
            // Try with front camera if back camera fails
            html5QrCode.start(
                { facingMode: "user" },
                config,
                (decodedText, decodedResult) => {
                    handleQRResult(decodedText);
                    stopQRScanner();
                },
                (errorMessage) => {
                    // Ignore scan errors
                }
            ).catch(err => {
                console.error('Error starting QR scanner with front camera:', err);
                alert('No se pudo acceder a la cámara. Verifica los permisos e inténtalo de nuevo.');
                resetQRReader();
            });
        });

        // Update button visibility
        document.getElementById('start-scan').classList.add('hidden');
        document.getElementById('stop-scan').classList.remove('hidden');
        isScanning = true;
    }

    function stopQRScanner() {
        if (html5QrCode && isScanning) {
            html5QrCode.stop().then(() => {
                resetQRReader();
            }).catch(err => {
                console.error('Error stopping QR scanner:', err);
                resetQRReader();
            });
        }
    }

    function resetQRReader() {
        // Reset the QR reader placeholder
        document.getElementById('qr-reader').innerHTML = `
            <div class="bg-gray-200 rounded-lg p-8 mb-4">
                <i class="fas fa-camera text-gray-400 text-4xl mb-4"></i>
                <p class="text-gray-600 text-sm">Cámara no iniciada</p>
            </div>
        `;
        
        // Update button visibility
        document.getElementById('start-scan').classList.remove('hidden');
        document.getElementById('stop-scan').classList.add('hidden');
        isScanning = false;
        html5QrCode = null;
    }

    function handleQRResult(qrText) {
        // Extract evaluation code from QR text
        let evaluationCode = '';
        
        // Check if it's a URL containing the code
        if (qrText.includes('codigo=')) {
            const urlParams = new URLSearchParams(qrText.split('?')[1]);
            evaluationCode = urlParams.get('codigo');
        } 
        // Check if it's just the code itself
        else if (qrText.match(/^[A-Z0-9\-]+$/)) {
            evaluationCode = qrText;
        }
        else {
            alert('Código QR no válido. Asegúrate de escanear un código QR de evaluación.');
            return;
        }

        if (evaluationCode) {
            // Fill the manual code input and submit
            document.getElementById('codigo_evaluacion').value = evaluationCode.toUpperCase();
            
            // Show success message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'mb-4 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg';
            alertDiv.innerHTML = `
                <div class="flex">
                    <i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i>
                    <p class="text-green-700">¡Código QR escaneado exitosamente! Redirigiendo...</p>
                </div>
            `;
            
            // Insert the alert before the QR section
            const qrSection = document.querySelector('.bg-white.rounded-xl.shadow-lg.p-6.mb-8');
            qrSection.parentNode.insertBefore(alertDiv, qrSection);
            
            // Auto-submit the form after a short delay
            setTimeout(() => {
                window.location.href = `?codigo=${encodeURIComponent(evaluationCode)}`;
            }, 1500);
        }
    }

    // Manual code form enhancement
    document.getElementById('manual-code-form').addEventListener('submit', function(e) {
        const codeInput = document.getElementById('codigo_evaluacion');
        codeInput.value = codeInput.value.toUpperCase().trim();
        
        if (!codeInput.value) {
            e.preventDefault();
            alert('Por favor ingresa un código de evaluación.');
            return;
        }
    });

    // Auto-format code input
    document.getElementById('codigo_evaluacion').addEventListener('input', function(e) {
        let value = e.target.value.toUpperCase().replace(/[^A-Z0-9\-]/g, '');
        e.target.value = value;
    });
</script>

</body>
</html>