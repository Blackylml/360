<?php
require_once '../config/database.php';
require_once '../classes/Empleado.php';
require_once '../classes/Empresa.php';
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
$empresa_id = $empresa_defecto['id'];

$empleado = new Empleado($db);
$empresa = new Empresa($db);
$mensaje = '';
$error = '';

// Set default company data
$empresa->id = $empresa_id;
$empresa->nombre = $empresa_defecto['nombre'];
$empresa->obtenerPorId();

// Procesar formularios
if ($_POST) {
    if (isset($_POST['crear_empleado'])) {
        $empleado->empresa_id = $empresa_id;
        $empleado->nombre = $_POST['nombre'];
        $empleado->num_ficha = $_POST['num_ficha'];
        $empleado->puesto = $_POST['puesto'];
        $empleado->departamento = $_POST['departamento'];
        $empleado->email = $_POST['email'];
        
        if ($empleado->crear()) {
            $mensaje = "Empleado creado exitosamente";
        } else {
            $error = "Error al crear el empleado. Posible número de ficha duplicado.";
        }
    }
    
    if (isset($_POST['editar_empleado'])) {
        $empleado->id = $_POST['empleado_id'];
        $empleado->nombre = $_POST['nombre'];
        $empleado->puesto = $_POST['puesto'];
        $empleado->departamento = $_POST['departamento'];
        $empleado->email = $_POST['email'];
        
        if ($empleado->actualizar()) {
            $mensaje = "Empleado actualizado exitosamente";
        } else {
            $error = "Error al actualizar el empleado";
        }
    }
    
    if (isset($_POST['eliminar_empleado'])) {
        $empleado->id = $_POST['empleado_id'];
        if ($empleado->eliminar()) {
            $mensaje = "Empleado desactivado exitosamente";
        } else {
            $error = "Error al desactivar el empleado";
        }
    }
}

// Obtener empleados
$empleado->empresa_id = $empresa_id;
$empleados = $empleado->leerPorEmpresa();

$page_title = 'Gestión de Empleados - ' . $empresa->nombre;
$base_url = '/web/360/';
include '../includes/header_auth.php';
?>

        <!-- Page Content -->
        <div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-gradient-to-r from-primary-500 to-primary-600 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-users text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-corporate-800 mb-1">Empleados - <?= htmlspecialchars($empresa->nombre) ?></h1>
                            <div class="flex items-center space-x-2">
                                <span class="text-corporate-600">Modo:</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $empresa->usa_base_datos ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                    <i class="fas fa-<?= $empresa->usa_base_datos ? 'database' : 'edit' ?> mr-1"></i>
                                    <?= $empresa->usa_base_datos ? 'Base de Datos' : 'Manual' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <button onclick="abrirModalEmpleado()" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                        <i class="fas fa-plus mr-2"></i>
                        Nuevo Empleado
                    </button>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($mensaje): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i>
                    <p class="text-green-700"><?= htmlspecialchars($mensaje) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                    <p class="text-red-700"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Employees List -->
        <div class="bg-white rounded-xl shadow-lg animate-slide-up">
            <div class="p-6 border-b border-corporate-200">
                <h2 class="text-xl font-semibold text-corporate-800">
                    <i class="fas fa-list mr-2"></i>
                    Lista de Empleados
                </h2>
            </div>
            <div class="p-6">
                <?php if ($empleados->rowCount() == 0): ?>
                    <div class="text-center py-12">
                        <div class="w-24 h-24 bg-corporate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-users text-corporate-400 text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-corporate-800 mb-2">No hay empleados registrados</h3>
                        <p class="text-corporate-600 mb-6">Comienza agregando tu primer empleado</p>
                        <button onclick="abrirModalEmpleado()" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-plus mr-2"></i>
                            Agregar Primer Empleado
                        </button>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-corporate-200">
                            <thead class="bg-corporate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Empleado</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Puesto</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Contacto</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Fecha</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-corporate-200">
                                <?php while ($row = $empleados->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr class="hover:bg-corporate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-corporate-900">
                                            #<?= $row['id'] ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-primary-600 rounded-full flex items-center justify-center mr-3">
                                                    <span class="text-white text-sm font-medium">
                                                        <?= strtoupper(substr($row['nombre'], 0, 1)) ?>
                                                    </span>
                                                </div>
                                                <div>
                                                    <div class="text-sm font-medium text-corporate-900"><?= htmlspecialchars($row['nombre']) ?></div>
                                                    <div class="text-sm text-corporate-500">Ficha: <?= htmlspecialchars($row['num_ficha']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-corporate-900"><?= htmlspecialchars($row['puesto']) ?></div>
                                            <div class="text-sm text-corporate-500"><?= htmlspecialchars($row['departamento'] ?? 'Sin departamento') ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-corporate-500">
                                            <?= htmlspecialchars($row['email'] ?? 'Sin email') ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-corporate-500">
                                            <?= date('d/m/Y', strtotime($row['fecha_registro'])) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <button onclick="editarEmpleado(<?= htmlspecialchars(json_encode($row)) ?>)" class="inline-flex items-center px-3 py-2 border border-corporate-300 text-sm leading-4 font-medium rounded-md text-corporate-700 bg-white hover:bg-corporate-50 transition-colors">
                                                    <i class="fas fa-edit mr-1"></i>
                                                    Editar
                                                </button>
                                                <a href="crear_evaluacion.php?empleado_id=<?= $row['id'] ?>" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 transition-colors">
                                                    <i class="fas fa-clipboard-list mr-1"></i>
                                                    Evaluar
                                                </a>
                                                <button onclick="eliminarEmpleado(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nombre']) ?>')" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-red-600 hover:bg-red-700 transition-colors">
                                                    <i class="fas fa-trash mr-1"></i>
                                                    Eliminar
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

<!-- Modal Empleado -->
<div id="modalEmpleado" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-screen overflow-y-auto">
        <form method="post">
            <div class="p-6 border-b border-corporate-200 relative">
                <h3 class="text-xl font-semibold text-corporate-800" id="tituloModal">
                    <i class="fas fa-user mr-2"></i>
                    Nuevo Empleado
                </h3>
                <button type="button" onclick="cerrarModalEmpleado()" class="absolute top-4 right-4 text-corporate-400 hover:text-corporate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6">
                <input type="hidden" name="empleado_id" id="empleado_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Número de Ficha *</label>
                        <input type="text" name="num_ficha" id="num_ficha" required class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                        <p class="text-xs text-corporate-500 mt-1">Debe ser único en la empresa</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Nombre Completo *</label>
                        <input type="text" name="nombre" id="nombre" required class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Puesto *</label>
                        <input type="text" name="puesto" id="puesto" required class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Departamento</label>
                        <input type="text" name="departamento" id="departamento" class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    </div>
                </div>

                <div class="mt-6">
                    <label class="block text-sm font-medium text-corporate-700 mb-2">Email</label>
                    <input type="email" name="email" id="email" class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                </div>
            </div>
            <div class="px-6 py-4 bg-corporate-50 rounded-b-xl flex justify-end space-x-3">
                <button type="button" onclick="cerrarModalEmpleado()" class="px-4 py-2 text-corporate-700 bg-white border border-corporate-300 rounded-lg hover:bg-corporate-50 transition-colors">
                    Cancelar
                </button>
                <button type="submit" name="crear_empleado" id="btnSubmit" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                    <i class="fas fa-save mr-2"></i>
                    Crear Empleado
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Confirmación Eliminar -->
<div id="modalEliminar" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
        <form method="post">
            <div class="p-6 border-b border-red-200 bg-red-50 rounded-t-xl">
                <h3 class="text-xl font-semibold text-red-800">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    Confirmar Eliminación
                </h3>
                <button type="button" onclick="cerrarModalEliminar()" class="absolute top-4 right-4 text-red-400 hover:text-red-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6">
                <input type="hidden" name="empleado_id" id="eliminar_empleado_id">
                <p class="text-corporate-800 mb-4">¿Estás seguro de que deseas desactivar al empleado <strong id="eliminar_nombre"></strong>?</p>
                <div class="p-4 bg-yellow-50 border-l-4 border-yellow-400 rounded">
                    <div class="flex">
                        <i class="fas fa-info-circle text-yellow-400 mt-0.5 mr-3"></i>
                        <p class="text-yellow-700 text-sm">El empleado será desactivado pero no eliminado de la base de datos.</p>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 bg-corporate-50 rounded-b-xl flex justify-end space-x-3">
                <button type="button" onclick="cerrarModalEliminar()" class="px-4 py-2 text-corporate-700 bg-white border border-corporate-300 rounded-lg hover:bg-corporate-50 transition-colors">
                    Cancelar
                </button>
                <button type="submit" name="eliminar_empleado" class="px-6 py-3 bg-red-600 text-white rounded-lg font-medium hover:bg-red-700 hover:shadow-lg transition-all duration-200">
                    <i class="fas fa-trash mr-2"></i>
                    Desactivar Empleado
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalEmpleado() {
        document.getElementById('modalEmpleado').classList.remove('hidden');
        document.getElementById('modalEmpleado').classList.add('flex');
    }
    
    function cerrarModalEmpleado() {
        document.getElementById('modalEmpleado').classList.add('hidden');
        document.getElementById('modalEmpleado').classList.remove('flex');
        resetearModalEmpleado();
    }
    
    function cerrarModalEliminar() {
        document.getElementById('modalEliminar').classList.add('hidden');
        document.getElementById('modalEliminar').classList.remove('flex');
    }
    
    function editarEmpleado(empleado) {
        document.getElementById('empleado_id').value = empleado.id;
        document.getElementById('num_ficha').value = empleado.num_ficha;
        document.getElementById('num_ficha').readOnly = true; // No permitir cambiar ficha
        document.getElementById('nombre').value = empleado.nombre;
        document.getElementById('puesto').value = empleado.puesto;
        document.getElementById('departamento').value = empleado.departamento || '';
        document.getElementById('email').value = empleado.email || '';
        
        document.getElementById('tituloModal').innerHTML = '<i class="fas fa-edit mr-2"></i> Editar Empleado';
        document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save mr-2"></i> Actualizar Empleado';
        document.getElementById('btnSubmit').name = 'editar_empleado';
        
        abrirModalEmpleado();
    }

    function eliminarEmpleado(id, nombre) {
        document.getElementById('eliminar_empleado_id').value = id;
        document.getElementById('eliminar_nombre').textContent = nombre;
        document.getElementById('modalEliminar').classList.remove('hidden');
        document.getElementById('modalEliminar').classList.add('flex');
    }

    function resetearModalEmpleado() {
        document.getElementById('empleado_id').value = '';
        document.getElementById('num_ficha').readOnly = false;
        document.getElementById('tituloModal').innerHTML = '<i class="fas fa-user mr-2"></i> Nuevo Empleado';
        document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save mr-2"></i> Crear Empleado';
        document.getElementById('btnSubmit').name = 'crear_empleado';
        document.querySelector('form').reset();
    }
    
    // Cerrar modales al hacer clic fuera
    document.getElementById('modalEmpleado').addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModalEmpleado();
        }
    });
    
    document.getElementById('modalEliminar').addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModalEliminar();
        }
    });
</script>

</body>
</html>