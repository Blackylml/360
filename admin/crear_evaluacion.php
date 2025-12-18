<?php
// Se mantiene toda la lógica de PHP original para el procesamiento de datos y la seguridad.
require_once '../config/database.php';
require_once '../classes/Evaluacion.php';
require_once '../classes/Empleado.php';
require_once '../classes/Empresa.php';
require_once '../classes/Auth.php';
$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

// Get default company first
$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

$evaluacion = new Evaluacion($db);
$empleado = new Empleado($db);
$empresa = new Empresa($db);

$empleado_id = $_GET['empleado_id'] ?? null;
$mensaje = '';
$error = '';
$evaluacion_creada = null;

// Si viene empleado_id, cargar sus datos
$empleado_seleccionado = null;
if ($empleado_id) {
    $empleado->id = $empleado_id;
    if ($empleado->obtenerPorId()) {
        $empleado_seleccionado = $empleado;
    }
}

// Procesar formulario
if ($_POST) {
    if (isset($_POST['crear_evaluacion'])) {
        // Always use default company
        $empresa_id = $empresa_defecto['id'];
        $evaluacion->empresa_id = $empresa_id;
    
            if (!empty($_POST['empleado_evaluado_id'])) {
                $evaluacion->empleado_evaluado_id = $_POST['empleado_evaluado_id'];
            } else {
                if (empty($_POST['nombre_manual']) || empty($_POST['num_ficha_manual']) || empty($_POST['puesto_manual'])) {
                    $error = "Todos los campos marcados con * son obligatorios en modo manual";
                } else {
                    $empleado_temp = new Empleado($db);
                    
                    if ($empleado_temp->obtenerPorFicha($empresa_id, $_POST['num_ficha_manual'])) {
                        $evaluacion->empleado_evaluado_id = $empleado_temp->id;
                    } else {
                        $empleado_temp->empresa_id = $empresa_id;
                        $empleado_temp->nombre = $_POST['nombre_manual'];
                        $empleado_temp->num_ficha = $_POST['num_ficha_manual'];
                        $empleado_temp->puesto = $_POST['puesto_manual'];
                        $empleado_temp->departamento = $_POST['departamento_manual'] ?? '';
                        $empleado_temp->email = $_POST['email_manual'] ?? '';
                        
                        if ($empleado_temp->crear()) {
                            $evaluacion->empleado_evaluado_id = $empleado_temp->id;
                        } else {
                            $error = "Error al crear el empleado. Verifica que los datos sean correctos.";
                        }
                    }
                }
            }
            
            if (!$error) {
                $evaluacion->titulo = $_POST['titulo'];
                $evaluacion->fecha_inicio = $_POST['fecha_inicio'];
                $evaluacion->fecha_fin = $_POST['fecha_fin'];
                $evaluacion->creado_por = $currentUser['id'];
                
                if ($evaluacion->crear()) {
                    $evaluacion_creada = $evaluacion;
                    $mensaje = "Evaluación creada exitosamente.";
                } else {
                    $error = "Error al crear la evaluación";
                }
            }
    }
}


$page_title = 'Crear Evaluación 360°';
include '../includes/header_auth.php'; 
?>
<head>
    <!-- Tus metas, links y scripts existentes -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        'corporate': { 50:'#f0f4ff', 100:'#e5edff', 200:'#cddbfe', 300:'#b4c6fc', 400:'#94a9fa', 500:'#7a8cf7', 600:'#6574f2', 700:'#5560ec', 800:'#4850c5', 900:'#3a439e' },
                    }
                }
            }
        }
    </script>
    <!-- ** NUEVO BLOQUE DE ESTILOS ** -->
    <style type="text/tailwindcss">
        .form-label {
            @apply block text-sm font-medium leading-6 text-gray-900;
        }
        .input-focus {
            @apply block w-full rounded-lg border-0 px-3.5 py-2 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-corporate-600 sm:text-sm sm:leading-6 transition-all duration-200;
        }
        .btn-corporate {
            @apply inline-flex items-center justify-center rounded-lg bg-corporate-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-corporate-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-corporate-600 transition-all duration-200;
        }
        .btn-secondary {
            @apply text-sm font-semibold leading-6 text-gray-900 hover:text-gray-700 transition-all duration-200;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s ease-out forwards; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-slide-up { animation: slideUp 0.6s ease-out forwards; }
    </style>
</head>
<body class="bg-gray-50 font-sans">
    <div class="min-h-screen flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl w-full space-y-8">

            <?php if ($mensaje && $evaluacion_creada): ?>
                <!-- Bloque de Éxito -->
                <div class="bg-white rounded-xl shadow-2xl p-8 text-center animate-slide-up">
                    <span class="h-16 w-16 mx-auto rounded-full bg-green-100 flex items-center justify-center mb-5">
                        <i class="fas fa-check text-4xl text-green-600"></i>
                    </span>
                    <h2 class="text-2xl font-bold tracking-tight text-gray-900">Evaluación Creada</h2>
                    <p class="mt-2 text-base text-gray-600"><?= htmlspecialchars($mensaje) ?></p>

                    <div class="mt-8 border-t border-gray-200 pt-8 text-left">
                         <dl class="divide-y divide-gray-100">
                            <div class="px-4 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                <dt class="text-sm font-medium leading-6 text-gray-900">Código</dt>
                                <dd class="mt-1 text-sm leading-6 text-gray-700 sm:col-span-2 sm:mt-0"><code class="font-bold text-corporate-700 bg-corporate-100 px-2 py-1 rounded-md"><?= htmlspecialchars($evaluacion_creada->codigo_evaluacion) ?></code></dd>
                            </div>
                            <div class="px-4 py-3 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                <dt class="text-sm font-medium leading-6 text-gray-900">URL de Acceso</dt>
                                <dd class="mt-1 text-sm leading-6 text-gray-700 sm:col-span-2 sm:mt-0">
                                    <div class="flex rounded-md shadow-sm">
                                        <input type="text" id="urlEvaluacion" value="http://localhost/web/360/responder.php?codigo=<?= $evaluacion_creada->codigo_evaluacion ?>" class="input-focus flex-1 rounded-none rounded-l-md" readonly>
                                        <button type="button" onclick="copiarURL()" class="relative -ml-px inline-flex items-center gap-x-1.5 rounded-r-md px-3 py-2 text-sm font-semibold text-gray-900 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                                            <i id="copy-icon" class="fas fa-copy text-gray-500"></i>
                                        </button>
                                    </div>
                                </dd>
                            </div>
                         </dl>
                    </div>

                    <?php if ($evaluacion_creada->qr_code): ?>
                        <div class="mt-6 border-t border-gray-200 pt-6">
                            <h4 class="text-sm font-medium text-gray-900">Escanear QR</h4>
                            <img src="../assets/qr/<?= $evaluacion_creada->qr_code ?>" alt="Código QR para la evaluación" class="mx-auto mt-2 rounded-lg shadow-md border-4 border-white" style="width: 160px; height: 160px;">
                            <a href="../assets/qr/<?= $evaluacion_creada->qr_code ?>" download="QR_Evaluacion_<?= $evaluacion_creada->codigo_evaluacion ?>.png" class="mt-4 inline-block text-sm font-semibold text-corporate-600 hover:text-corporate-500">
                                Descargar QR <i class="fas fa-download ml-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="mt-8 flex items-center justify-center gap-x-6">
                        <a href="crear_evaluacion.php" class="btn-corporate"><i class="fas fa-plus mr-2"></i>Crear Otra Evaluación</a>
                        <a href="resultados.php?ver=<?= $evaluacion_creada->id ?>" class="btn-secondary">Ver Resultados <span aria-hidden="true">→</span></a>
                    </div>
                </div>

            <?php else: ?>
                <!-- Bloque del Formulario -->
                <div class="text-center">
                    <div class="mx-auto h-24 w-24 bg-gradient-to-r from-corporate-500 to-corporate-600 rounded-full flex items-center justify-center mb-6 shadow-xl">
                        <i class="fas fa-file-signature text-white text-3xl"></i>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-900">Crear Evaluación 360°</h2>
                    <p class="text-gray-600 mt-2">Inicia un nuevo ciclo de feedback para un empleado.</p>
                </div>

                <div class="bg-white rounded-xl shadow-2xl p-8 sm:p-12 animate-slide-up">
                    <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                        <div class="flex">
                            <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                            <p class="text-red-700 text-sm"><?= htmlspecialchars($error) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <form method="post" class="space-y-8">
                        <!-- Section: Datos del Evaluado -->
                        <div>
                            <h3 class="text-lg font-semibold leading-7 text-gray-800 flex items-center border-b border-gray-200 pb-4">
                                <i class="fas fa-user-check text-corporate-500 mr-3 text-xl"></i>
                                Datos del Evaluado
                            </h3>
                            <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                                <div class="sm:col-span-1">
                                    <label for="empresa_id_display" class="form-label">Empresa</label>
                                    <input type="hidden" name="empresa_id" id="empresa_id" value="<?= $empresa_defecto['id'] ?>">
                                    <input type="text" id="empresa_id_display" class="input-focus disabled:bg-gray-100 disabled:cursor-not-allowed" value="<?= htmlspecialchars($empresa_defecto['nombre']) ?>" readonly disabled>
                                </div>

                                <div class="sm:col-span-1">
                                    <label for="empleado_evaluado_id" class="form-label">Empleado *</label>
                                    <select name="empleado_evaluado_id" id="empleado_evaluado_id" class="input-focus">
                                        <option value="">Seleccionar empleado...</option>
                                        <?php if ($empleado_seleccionado): ?>
                                        <option value="<?= $empleado_seleccionado->id ?>" selected>
                                            <?= htmlspecialchars($empleado_seleccionado->nombre) ?>
                                        </option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                
                                <div class="sm:col-span-2">
                                    <div class="relative flex items-start pt-4">
                                        <div class="flex h-6 items-center">
                                            <input id="modo_manual" name="modo_manual" type="checkbox" onchange="toggleModoManual()" class="h-4 w-4 rounded border-gray-300 text-corporate-600 focus:ring-corporate-600">
                                        </div>
                                        <div class="ml-3 text-sm leading-6">
                                            <label for="modo_manual" class="font-medium text-gray-700">Ingresar datos manualmente</label>
                                            <p class="text-gray-500 text-xs">Para empleados que no están en la base de datos.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Section: Campos Manuales -->
                        <div id="campos_manuales" class="hidden pt-8 border-t border-gray-200">
                             <h3 class="text-lg font-semibold leading-7 text-gray-800 flex items-center mb-1 border-b border-gray-200 pb-4">
                                <i class="fas fa-edit text-corporate-500 mr-3 text-xl"></i>
                                Datos Manuales del Empleado
                            </h3>
                            <p class="mt-4 text-sm leading-6 text-gray-600">Si el N° de Ficha ya existe en la empresa, se usarán los datos guardados.</p>
                            <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                                <div class="sm:col-span-1">
                                    <label for="nombre_manual" class="form-label">Nombre Completo *</label>
                                    <input type="text" name="nombre_manual" id="nombre_manual" class="input-focus read-only:bg-gray-100">
                                </div>
                                <div class="sm:col-span-1">
                                    <label for="num_ficha_manual" class="form-label">Número de Ficha *</label>
                                    <input type="text" name="num_ficha_manual" id="num_ficha_manual" class="input-focus" onblur="verificarFicha()">
                                    <div id="ficha_status" class="mt-2 text-xs px-1 h-4"></div>
                                </div>
                                <div class="sm:col-span-1">
                                    <label for="puesto_manual" class="form-label">Puesto *</label>
                                    <input type="text" name="puesto_manual" id="puesto_manual" class="input-focus read-only:bg-gray-100">
                                </div>
                                <div class="sm:col-span-1">
                                    <label for="departamento_manual" class="form-label">Departamento</label>
                                    <input type="text" name="departamento_manual" id="departamento_manual" class="input-focus read-only:bg-gray-100">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="email_manual" class="form-label">Email</label>
                                    <input type="email" name="email_manual" id="email_manual" class="input-focus read-only:bg-gray-100">
                                </div>
                            </div>
                        </div>

                        <!-- Section: Detalles del Proceso -->
                        <div class="pt-8 border-t border-gray-200">
                             <h3 class="text-lg font-semibold leading-7 text-gray-800 flex items-center mb-1 border-b border-gray-200 pb-4">
                                <i class="fas fa-calendar-alt text-corporate-500 mr-3 text-xl"></i>
                                Detalles del Proceso
                            </h3>
                            <p class="mt-4 text-sm leading-6 text-gray-600">Define el nombre y las fechas del ciclo de evaluación.</p>
                            <div class="mt-6 grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="titulo" class="form-label">Título de la Evaluación *</label>
                                    <input type="text" name="titulo" id="titulo" class="input-focus" value="Evaluación 360° - <?= date('F Y') ?>" required>
                                </div>
                                <div class="sm:col-span-1">
                                    <label for="fecha_inicio" class="form-label">Fecha de Inicio *</label>
                                    <input type="date" name="fecha_inicio" id="fecha_inicio" class="input-focus" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="sm:col-span-1">
                                    <label for="fecha_fin" class="form-label">Fecha de Fin *</label>
                                    <input type="date" name="fecha_fin" id="fecha_fin" class="input-focus" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                                </div>
                            </div>
                        </div>
                
                        <div class="mt-10 flex items-center justify-end gap-x-6 border-t border-gray-900/10 pt-6">
                            <button type="button" onclick="window.history.back()" class="btn-secondary">Cancelar</button>
                            <button type="submit" name="crear_evaluacion" class="btn-corporate">
                                <i class="fas fa-check fa-fw mr-2"></i>Crear Evaluación
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // La lógica de JavaScript no cambia
        function copiarURL() {
            const urlInput = document.getElementById('urlEvaluacion');
            const icon = document.getElementById('copy-icon');
            navigator.clipboard.writeText(urlInput.value).then(() => {
                const originalIconClass = icon.className;
                icon.className = 'fas fa-check text-green-500';
                setTimeout(() => { icon.className = originalIconClass; }, 2000);
            });
        }
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!$auth->isSuperAdmin()): ?>
                cargarEmpleados();
            <?php endif; ?>

            if (document.getElementById('empleado_evaluado_id').value) {
                document.getElementById('modo_manual').checked = false;
                toggleModoManual();
            }
        });
        
        function cargarEmpleados() {
            const empresaId = document.getElementById('empresa_id').value;
            const empleadoSelect = document.getElementById('empleado_evaluado_id');
            if (!empresaId) {
                empleadoSelect.innerHTML = '<option value="">Seleccionar empresa primero</option>';
                return;
            }
            empleadoSelect.innerHTML = '<option value="">Cargando...</option>';
            fetch(`ajax/obtener_empleados.php?empresa_id=${empresaId}`)
                .then(response => response.json())
                .then(data => {
                    empleadoSelect.innerHTML = '<option value="">Seleccionar empleado...</option>';
                    if (Array.isArray(data) && data.length > 0) {
                        data.forEach(empleado => {
                            empleadoSelect.innerHTML += `<option value="${empleado.id}">${empleado.nombre} - ${empleado.puesto}</option>`;
                        });
                    } else {
                        empleadoSelect.innerHTML += '<option value="">No hay empleados registrados</option>';
                    }
                }).catch(error => {
                    console.error('Error al cargar empleados:', error);
                    empleadoSelect.innerHTML = '<option value="">Error al cargar</option>';
                });
        }

        function toggleModoManual() {
            const isManual = document.getElementById('modo_manual').checked;
            document.getElementById('campos_manuales').classList.toggle('hidden', !isManual);
            document.getElementById('empleado_evaluado_id').disabled = isManual;
            document.getElementById('empleado_evaluado_id').required = !isManual;
            if(isManual) document.getElementById('empleado_evaluado_id').value = "";
                
            ['nombre_manual', 'num_ficha_manual', 'puesto_manual'].forEach(id => {
                document.getElementById(id).required = isManual;
            });

            if (!isManual) {
                ['nombre_manual', 'num_ficha_manual', 'puesto_manual', 'departamento_manual', 'email_manual'].forEach(id => {
                    document.getElementById(id).value = '';
                });
                document.getElementById('ficha_status').innerHTML = '';
            }
        }

        function verificarFicha() {
            const empresaId = document.getElementById('empresa_id').value;
            const numFicha = document.getElementById('num_ficha_manual').value;
            const statusDiv = document.getElementById('ficha_status');
            
            if (!empresaId || !numFicha) {
                statusDiv.innerHTML = '';
                return;
            }
            
            statusDiv.innerHTML = '<span class="text-blue-600"><i class="fas fa-spinner fa-spin mr-1"></i> Verificando...</span>';
            fetch(`ajax/verificar_ficha.php?empresa_id=${empresaId}&num_ficha=${encodeURIComponent(numFicha)}`)
                .then(response => response.json())
                .then(data => {
                    const fields = ['nombre_manual', 'puesto_manual', 'departamento_manual', 'email_manual'];
                    if (data.existe) {
                        statusDiv.innerHTML = `<span class="text-amber-600"><i class="fas fa-info-circle mr-1"></i> Ficha encontrada. Se usarán estos datos.</span>`;
                        document.getElementById('nombre_manual').value = data.empleado.nombre;
                        document.getElementById('puesto_manual').value = data.empleado.puesto;
                        document.getElementById('departamento_manual').value = data.empleado.departamento || '';
                        document.getElementById('email_manual').value = data.empleado.email || '';
                        fields.forEach(id => document.getElementById(id).readOnly = true);
                    } else {
                        statusDiv.innerHTML = '<span class="text-green-600"><i class="fas fa-check mr-1"></i> Ficha disponible.</span>';
                        fields.forEach(id => {
                            document.getElementById(id).readOnly = false;
                        });
                    }
                });
        }
    </script>
</body>
</html>
