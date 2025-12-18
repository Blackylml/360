<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'classes/Evaluacion.php';

$database = new Database();
$db = $database->connect();
$evaluacion = new Evaluacion($db);

$codigo = $_GET['codigo'] ?? '';
$mensaje = '';
$error = '';

// Obtener datos de la evaluación
$datos_evaluacion = null;
if ($codigo) {
    $datos_evaluacion = $evaluacion->obtenerPorCodigo($codigo);
    if (!$datos_evaluacion) {
        $error = "Código de evaluación no válido o expirado";
    }
}

// Determinar el paso actual
$step = $_GET['step'] ?? 1;

// Procesar formularios
if ($_POST) {
    if (isset($_POST['buscar_codigo'])) {
        $codigo = $_POST['codigo'];
        header("Location: responder.php?codigo=$codigo");
        exit;
    }
    
    if (isset($_POST['enviar_datos_evaluador']) && $datos_evaluacion) {
        // Validar campos requeridos
        $nombre = trim($_POST['nombre']);
        $num_ficha = trim($_POST['num_ficha']);
        $puesto = trim($_POST['puesto']);
        $departamento = trim($_POST['departamento'] ?? '');
        $tipo_evaluador = $_POST['tipo_evaluador'];
        
        if (empty($nombre) || empty($num_ficha) || empty($puesto) || empty($tipo_evaluador)) {
            $error = "Por favor completa todos los campos obligatorios";
        } else {
            // Verificar si ya evaluó (misma ficha, misma evaluación, mismo tipo)
            $query = "SELECT id FROM evaluadores_asignados 
                      WHERE evaluacion_id = ? AND num_ficha_evaluador = ? AND tipo_evaluador_id = ? AND completada = 1";
            $stmt = $db->prepare($query);
            $stmt->execute([$datos_evaluacion['id'], $num_ficha, $tipo_evaluador]);
            
            if ($stmt->fetch()) {
                $error = "Ya has completado esta evaluación con este tipo de relación";
            } else {
                // Crear datos del evaluador
                $datos_evaluador = [
                    'evaluador_id' => null,
                    'nombre' => $nombre,
                    'departamento' => $departamento,
                    'puesto' => $puesto,
                    'num_ficha' => $num_ficha
                ];
                
                // Crear evaluador asignado
                $evaluacion->id = $datos_evaluacion['id'];
                $evaluador_asignado_id = $evaluacion->asignarEvaluador($tipo_evaluador, $datos_evaluador);
                
                if ($evaluador_asignado_id) {
                    $_SESSION['evaluador_asignado_id'] = $evaluador_asignado_id;
                    $_SESSION['datos_evaluador'] = $datos_evaluador;
                    $_SESSION['datos_evaluacion'] = $datos_evaluacion;
                    header("Location: responder.php?codigo=$codigo&step=3");
                    exit;
                } else {
                    $error = "Error al registrar el evaluador";
                }
            }
        }
    }
    
    if (isset($_POST['guardar_respuestas'])) {
        $respuestas = $_POST['respuestas'];
        $comentarios = $_POST['comentarios'] ?? [];
        $evaluador_asignado_id = $_SESSION['evaluador_asignado_id'] ?? null;
        
        $datos_eval_para_guardar = $_SESSION['datos_evaluacion'] ?? $datos_evaluacion;
        $evaluacion->id = $datos_eval_para_guardar['id'];
        $evaluacion->empresa_id = $datos_eval_para_guardar['empresa_id'];
        
        if (!$evaluador_asignado_id) {
            $error = "Error: No se encontró información del evaluador. Reinicia el proceso.";
        } else {
            // Guardar respuestas numéricas
            $respuestas_guardadas = $evaluacion->guardarRespuestas($evaluador_asignado_id, $respuestas);
            
            // Guardar comentarios si existen
            $comentarios_guardados = true;
            if (!empty(array_filter($comentarios))) {
                $comentarios_guardados = $evaluacion->guardarComentarios($evaluador_asignado_id, $comentarios);
            }
            
            if ($respuestas_guardadas && $comentarios_guardados) {
                // Remove completed evaluation from session if it was added by code
                if (isset($_SESSION['evaluaciones_pendientes_codigo'])) {
                    $_SESSION['evaluaciones_pendientes_codigo'] = array_filter(
                        $_SESSION['evaluaciones_pendientes_codigo'], 
                        function($e) use ($datos_eval_para_guardar) {
                            return $e['id'] != $datos_eval_para_guardar['id'];
                        }
                    );
                }
                header("Location: responder.php?codigo=$codigo&step=4");
                exit;
            } else {
                $error = "Error al guardar las respuestas o comentarios";
            }
        }
    }
}

// Si hay código válido y no hay step específico, ir directamente al paso 2
if ($codigo && $datos_evaluacion && !isset($_GET['step'])) {
    $step = 2;
}
?>

<?php
$page_title = 'Responder Evaluación 360°';
$base_url = '/web/360/';
include 'includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Messages -->
        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                    <p class="text-red-700"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($mensaje): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i>
                    <p class="text-green-700"><?= htmlspecialchars($mensaje) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <!-- Paso 1: Ingresar código -->
            <div class="max-w-md mx-auto">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden animate-fade-in">
                    <div class="bg-gradient-to-r from-primary-500 to-primary-600 p-6 text-white">
                        <h2 class="text-2xl font-bold mb-2">
                            <i class="fas fa-key mr-3"></i>
                            Código de Evaluación
                        </h2>
                        <p class="text-blue-100">Ingresa el código que recibiste para acceder a la evaluación</p>
                    </div>
                    <div class="p-6">
                        <form method="post" class="space-y-6">
                            <div>
                                <label class="block text-sm font-medium text-corporate-700 mb-2">
                                    Código de Evaluación
                                </label>
                                <input type="text" 
                                       name="codigo" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 text-center font-mono text-lg"
                                       required 
                                       placeholder="EVL-XXXX-XXXX-XXXX" 
                                       value="<?= htmlspecialchars($codigo) ?>"
                                       style="text-transform: uppercase;">
                            </div>
                            <button type="submit" 
                                    name="buscar_codigo" 
                                    class="w-full btn-corporate text-white py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                                <i class="fas fa-search mr-2"></i>
                                Buscar Evaluación
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        <?php elseif ($step == 2 && $datos_evaluacion): ?>
            <!-- Paso 2: Datos del evaluador -->
            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden animate-fade-in">
                    <div class="bg-gradient-to-r from-green-500 to-emerald-500 p-6 text-white">
                        <h2 class="text-2xl font-bold mb-2">
                            <i class="fas fa-user-edit mr-3"></i>
                            Información del Evaluador
                        </h2>
                        <p class="text-green-100">Por favor proporciona tus datos para realizar la evaluación</p>
                    </div>
                    
                    <div class="p-6">
                        <!-- Employee Info -->
                        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-user text-blue-500 text-xl mr-3"></i>
                                <div>
                                    <p class="font-semibold text-corporate-800">Evaluando a: <?= htmlspecialchars($datos_evaluacion['empleado_nombre']) ?></p>
                                    <p class="text-sm text-corporate-600">
                                        <?= htmlspecialchars($datos_evaluacion['puesto']) ?> • <?= htmlspecialchars($datos_evaluacion['departamento']) ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <form method="post" class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-corporate-700 mb-2">
                                        <i class="fas fa-handshake text-corporate-500 mr-2"></i>
                                        Tu relación con el evaluado *
                                    </label>
                                    <select name="tipo_evaluador" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500" 
                                            required>
                                        <option value="">Seleccionar relación...</option>
                                        <option value="1">Jefe/Supervisor</option>
                                        <option value="2">Subordinado</option>
                                        <option value="3">Compañero/Colega</option>
                                        <option value="4">Autoevaluación</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-corporate-700 mb-2">
                                        <i class="fas fa-user text-corporate-500 mr-2"></i>
                                        Nombre Completo *
                                    </label>
                                    <input type="text" 
                                           name="nombre" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                           required 
                                           placeholder="Tu nombre completo">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-corporate-700 mb-2">
                                        <i class="fas fa-id-card text-corporate-500 mr-2"></i>
                                        Número de Ficha *
                                    </label>
                                    <input type="text" 
                                           name="num_ficha" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                           required 
                                           placeholder="Tu número de ficha o identificación">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-corporate-700 mb-2">
                                        <i class="fas fa-briefcase text-corporate-500 mr-2"></i>
                                        Puesto *
                                    </label>
                                    <input type="text" 
                                           name="puesto" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                           required 
                                           placeholder="Tu puesto de trabajo">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-corporate-700 mb-2">
                                        <i class="fas fa-building text-corporate-500 mr-2"></i>
                                        Departamento
                                    </label>
                                    <input type="text" 
                                           name="departamento" 
                                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                           placeholder="Tu departamento (opcional)">
                                </div>
                            </div>

                            <div class="flex justify-end pt-6 border-t border-gray-200">
                                <button type="submit" 
                                        name="enviar_datos_evaluador" 
                                        class="btn-corporate text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                                    <i class="fas fa-arrow-right mr-2"></i>
                                    Continuar con la Evaluación
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php elseif ($step == 3 && isset($_SESSION['datos_evaluacion'])): ?>
            <!-- Paso 3: Cuestionario -->
            <?php
            $datos_eval_actual = $_SESSION['datos_evaluacion'];
            $evaluacion->empresa_id = $datos_eval_actual['empresa_id'];
            $preguntas = $evaluacion->obtenerPreguntas();
            $preguntas_por_competencia = [];
            foreach ($preguntas as $pregunta) {
                $preguntas_por_competencia[$pregunta['competencia_nombre']][] = $pregunta;
            }
            ?>
            
            <div class="max-w-6xl mx-auto">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden animate-fade-in">
                    <div class="bg-gradient-to-r from-orange-500 to-red-500 p-6 text-white">
                        <h2 class="text-2xl font-bold mb-2">
                            <i class="fas fa-clipboard-list mr-3"></i>
                            Cuestionario de Evaluación 360°
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-orange-100">
                            <p><strong>Evaluador:</strong> <?= htmlspecialchars($_SESSION['datos_evaluador']['nombre'] ?? 'No definido') ?></p>
                            <p><strong>Evaluando a:</strong> <?= htmlspecialchars($datos_eval_actual['empleado_nombre'] ?? 'No definido') ?></p>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <!-- Instrucciones de evaluación -->
                        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-lg">
                            <div class="flex items-start">
                                <i class="fas fa-info-circle text-blue-500 text-lg mr-3 mt-0.5"></i>
                                <div>
                                    <h4 class="font-semibold text-blue-800 mb-2">Instrucciones de Evaluación</h4>
                                    <p class="text-blue-700 text-sm mb-2">
                                        <strong>Califica cada afirmación del 1 al 5, donde:</strong>
                                    </p>
                                    <div class="grid grid-cols-1 md:grid-cols-5 gap-2 text-xs text-blue-600">
                                        <div class="flex items-center"><span class="w-6 h-6 bg-red-100 text-red-600 rounded-full flex items-center justify-center font-bold mr-2">1</span> Nunca</div>
                                        <div class="flex items-center"><span class="w-6 h-6 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center font-bold mr-2">2</span> Rara vez</div>
                                        <div class="flex items-center"><span class="w-6 h-6 bg-yellow-100 text-yellow-600 rounded-full flex items-center justify-center font-bold mr-2">3</span> A veces</div>
                                        <div class="flex items-center"><span class="w-6 h-6 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center font-bold mr-2">4</span> Frecuentemente</div>
                                        <div class="flex items-center"><span class="w-6 h-6 bg-green-100 text-green-600 rounded-full flex items-center justify-center font-bold mr-2">5</span> Siempre</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <form method="post" id="evaluationForm" class="space-y-6">
                            <?php 
                            $competencia_contador = 0;
                            foreach ($preguntas_por_competencia as $competencia => $preguntas_comp): 
                                $competencia_contador++;
                                // Saltar la competencia de comentarios por ahora
                                if ($competencia === 'Comentarios Abiertos') continue;
                            ?>
                                <div class="bg-gray-50 rounded-lg p-6">
                                    <h3 class="text-lg font-semibold text-corporate-800 mb-4 flex items-center">
                                        <div class="w-8 h-8 bg-primary-500 text-white rounded-full flex items-center justify-center text-sm font-bold mr-3">
                                            <?= $competencia_contador ?>
                                        </div>
                                        <?= htmlspecialchars($competencia) ?>
                                    </h3>
                                    
                                    <div class="space-y-4">
                                        <?php foreach ($preguntas_comp as $pregunta): ?>
                                            <div class="bg-white rounded-lg p-4 border border-gray-200">
                                                <div class="mb-4">
                                                    <label class="text-corporate-700 font-medium text-sm block">
                                                        <?= $pregunta['numero_pregunta'] ?>. <?= htmlspecialchars($pregunta['pregunta']) ?>
                                                    </label>
                                                </div>
                                                
                                                <div class="flex items-center justify-between">
                                                    <div class="flex space-x-3">
                                                        <?php 
                                                        $escalas = [
                                                            1 => ['color' => 'red', 'label' => 'Nunca'],
                                                            2 => ['color' => 'orange', 'label' => 'Rara vez'],
                                                            3 => ['color' => 'yellow', 'label' => 'A veces'],
                                                            4 => ['color' => 'blue', 'label' => 'Frecuentemente'],
                                                            5 => ['color' => 'green', 'label' => 'Siempre']
                                                        ];
                                                        foreach($escalas as $valor => $config): 
                                                        ?>
                                                            <label class="cursor-pointer group">
                                                                <input type="radio" 
                                                                       name="respuestas[<?= $pregunta['id'] ?>]" 
                                                                       value="<?= $valor ?>" 
                                                                       class="sr-only peer" 
                                                                       required>
                                                                <div class="w-12 h-12 border-2 border-<?= $config['color'] ?>-200 bg-<?= $config['color'] ?>-50 rounded-full flex flex-col items-center justify-center text-xs font-medium transition-all duration-200 peer-checked:border-<?= $config['color'] ?>-500 peer-checked:bg-<?= $config['color'] ?>-500 peer-checked:text-white hover:border-<?= $config['color'] ?>-400 hover:bg-<?= $config['color'] ?>-100 group-hover:scale-110">
                                                                    <span class="font-bold"><?= $valor ?></span>
                                                                </div>
                                                                <div class="text-center mt-1">
                                                                    <span class="text-xs text-<?= $config['color'] ?>-600 font-medium"><?= $config['label'] ?></span>
                                                                </div>
                                                            </label>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <!-- Sección de Comentarios Abiertos -->
                            <div class="bg-gradient-to-r from-purple-50 to-indigo-50 rounded-lg p-6 border border-purple-200">
                                <h3 class="text-lg font-semibold text-corporate-800 mb-4 flex items-center">
                                    <div class="w-8 h-8 bg-purple-500 text-white rounded-full flex items-center justify-center text-sm font-bold mr-3">
                                        <i class="fas fa-comments"></i>
                                    </div>
                                    Comentarios Abiertos
                                </h3>
                                <p class="text-sm text-corporate-600 mb-6">Por favor, comparte tu perspectiva sobre los siguientes aspectos:</p>
                                
                                <div class="space-y-6">
                                    <div>
                                        <label class="block text-sm font-medium text-corporate-700 mb-2">
                                            <i class="fas fa-users text-blue-500 mr-2"></i>
                                            Como podríamos mejorar el ambiente laboral
                                        </label>
                                        <textarea name="comentarios[mejora_ambiente_laboral]" 
                                                  rows="3" 
                                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 resize-none"
                                                  placeholder="Comparte ideas sobre cómo podríamos mejorar el ambiente de trabajo..."></textarea>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-corporate-700 mb-2">
                                            <i class="fas fa-comments text-indigo-500 mr-2"></i>
                                            Sostiene buena comunicación con el equipo de trabajo
                                        </label>
                                        <textarea name="comentarios[comunicacion_equipo]" 
                                                  rows="3" 
                                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 resize-none"
                                                  placeholder="Evalúa cómo mantiene la comunicación con el equipo de trabajo..."></textarea>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-corporate-700 mb-2">
                                            <i class="fas fa-handshake text-teal-500 mr-2"></i>
                                            Tienes la confianza de pedirle ayuda si lo requieres
                                        </label>
                                        <textarea name="comentarios[confianza_ayuda]" 
                                                  rows="3" 
                                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 resize-none"
                                                  placeholder="Describe si sientes la confianza de acercarte a pedir ayuda cuando lo necesitas..."></textarea>
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-corporate-700 mb-2">
                                            <i class="fas fa-edit text-purple-500 mr-2"></i>
                                            Sugerencias
                                        </label>
                                        <textarea name="comentarios[sugerencias]" 
                                                  rows="3" 
                                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 resize-none"
                                                  placeholder="Comparte cualquier sugerencia adicional que consideres importante..."></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Section -->
                            <div class="bg-gradient-to-r from-primary-50 to-blue-50 rounded-lg p-6 text-center border border-primary-200">
                                <div class="mb-4">
                                    <i class="fas fa-check-circle text-primary-500 text-3xl mb-2"></i>
                                    <h4 class="font-semibold text-corporate-800 mb-2">¿Listo para enviar tu evaluación?</h4>
                                    <p class="text-corporate-600 text-sm mb-4">
                                        Por favor revisa todas tus respuestas y comentarios antes de enviar. <br>
                                        <strong>Una vez enviada, no podrás modificar la evaluación.</strong>
                                    </p>
                                </div>
                                <div class="flex justify-center space-x-4">
                                    <button type="button" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" 
                                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                                        <i class="fas fa-arrow-up mr-2"></i>
                                        Revisar Respuestas
                                    </button>
                                    <button type="submit" name="guardar_respuestas"
                                            class="btn-corporate text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                                        <i class="fas fa-paper-plane mr-2"></i>
                                        Enviar Evaluación Completa
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php elseif ($step == 4): ?>
            <!-- Paso 4: Confirmación -->
            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden animate-fade-in">
                    <div class="bg-gradient-to-r from-green-500 to-emerald-500 p-6 text-white text-center">
                        <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-check-circle text-4xl"></i>
                        </div>
                        <h2 class="text-2xl font-bold mb-2">¡Evaluación Completada!</h2>
                        <p class="text-green-100">Tu evaluación ha sido guardada exitosamente</p>
                    </div>
                    
                    <div class="p-8 text-center">
                        <div class="mb-6">
                            <i class="fas fa-thumbs-up text-green-500 text-5xl mb-4"></i>
                            <p class="text-lg text-corporate-700 mb-2">¡Gracias por tu participación!</p>
                            <p class="text-corporate-600">
                                Tu contribución es valiosa para el proceso de evaluación 360° y el desarrollo profesional.
                            </p>
                        </div>
                        
                        <div class="space-y-4">
                            <a href="index.php" 
                               class="btn-corporate text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200 inline-flex items-center">
                                <i class="fas fa-home mr-2"></i>
                                Volver al Inicio
                            </a>
                            <p class="text-sm text-corporate-500">
                                Los resultados estarán disponibles una vez que se complete el proceso de evaluación.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <?php 
            // Limpiar sesión pero no destruir completamente para mantener otras funcionalidades
            unset($_SESSION['evaluador_asignado_id']);
            unset($_SESSION['datos_evaluador']);
            unset($_SESSION['datos_evaluacion']);
            ?>

        <?php else: ?>
            <div class="max-w-md mx-auto">
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg text-center">
                    <div class="flex items-center justify-center mb-4">
                        <i class="fas fa-exclamation-triangle text-yellow-400 text-3xl"></i>
                    </div>
                    <p class="text-yellow-800 font-medium mb-2">Acceso no válido</p>
                    <p class="text-yellow-700 text-sm mb-4">El código de evaluación no es válido o ha expirado.</p>
                    <a href="responder.php" 
                       class="inline-flex items-center px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition-colors">
                        <i class="fas fa-redo mr-2"></i>
                        Reintentar
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
    
<script>
    // Form validation for evaluation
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

    // Auto-format code input
    document.querySelector('input[name="codigo"]')?.addEventListener('input', function(e) {
        let value = e.target.value.toUpperCase().replace(/[^A-Z0-9\-]/g, '');
        e.target.value = value;
    });
</script>

</body>
</html>