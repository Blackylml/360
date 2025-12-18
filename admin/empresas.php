<?php
require_once '../config/database.php';
require_once '../classes/Empresa.php';
require_once '../classes/Auth.php';
require_once '../classes/CompanyAuthorization.php';

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);
$companyAuth = new CompanyAuthorization($auth, null);

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

$empresa = new Empresa($db);

$mensaje = '';
$error = '';

// Procesar formularios
if ($_POST) {
    if (isset($_POST['crear_empresa'])) {
        // Solo super admin puede crear empresas
        if (!$auth->isSuperAdmin()) {
            $error = "No tienes permisos para crear empresas";
        } else {
            $empresa->nombre = $_POST['nombre'];
            $empresa->email = $_POST['email'];
            $empresa->telefono = $_POST['telefono'];
            $empresa->direccion = $_POST['direccion'];
            $empresa->usa_base_datos = isset($_POST['usa_base_datos']) ? 1 : 0;
            
            if ($empresa->crear()) {
                $mensaje = "Empresa creada exitosamente con ID: " . $empresa->id;
            } else {
                $error = "Error al crear la empresa";
            }
        }
    }
    
    if (isset($_POST['editar_empresa'])) {
        $empresa_id = $_POST['empresa_id'];
        
        // Verificar permisos: super admin puede editar cualquiera, admin solo su empresa
        if (!$companyAuth->canAccessCompany($empresa_id)) {
            $error = "No tienes permisos para editar esta empresa";
        } else {
            $empresa->id = $empresa_id;
            $empresa->nombre = $_POST['nombre'];
            $empresa->email = $_POST['email'];
            $empresa->telefono = $_POST['telefono'];
            $empresa->direccion = $_POST['direccion'];
            $empresa->usa_base_datos = isset($_POST['usa_base_datos']) ? 1 : 0;
            
            if ($empresa->actualizar()) {
                $mensaje = "Empresa actualizada exitosamente";
            } else {
                $error = "Error al actualizar la empresa";
            }
        }
    }
}

// Obtener empresas según permisos
if ($auth->isSuperAdmin()) {
    $empresas = $empresa->leer();
} else {
    // Admin de empresa solo ve su empresa
    $query = "SELECT * FROM empresas WHERE id = ? AND activo = 1";
    $stmt = $db->prepare($query);
    $stmt->execute([$currentUser['empresa_id']]);
    $empresas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = 'Gestión de Empresas - Evaluación 360°';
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
                            <i class="fas fa-building text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-corporate-800 mb-1">Gestión de Empresas</h1>
                            <p class="text-corporate-600">Administra las empresas del sistema</p>
                        </div>
                    </div>
                    <?php if ($auth->isSuperAdmin()): ?>
                    <button onclick="abrirModalEmpresa()" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                        <i class="fas fa-plus mr-2"></i>
                        Nueva Empresa
                    </button>
                    <?php endif; ?>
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

        <!-- Companies List -->
        <div class="bg-white rounded-xl shadow-lg animate-slide-up">
            <div class="p-6 border-b border-corporate-200">
                <h2 class="text-xl font-semibold text-corporate-800">
                    <i class="fas fa-list mr-2"></i>
                    Lista de Empresas
                </h2>
            </div>
            <div class="p-6">
                <?php if (empty($empresas)): ?>
                    <div class="text-center py-12">
                        <div class="w-24 h-24 bg-corporate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-building text-corporate-400 text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-corporate-800 mb-2">No hay empresas registradas</h3>
                        <p class="text-corporate-600 mb-6">Comienza creando tu primera empresa</p>
                        <?php if ($auth->isSuperAdmin()): ?>
                        <button onclick="abrirModalEmpresa()" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-plus mr-2"></i>
                            Crear Primera Empresa
                        </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-corporate-200">
                            <thead class="bg-corporate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">ID</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Empresa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Contacto</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Configuración</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Fecha</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-corporate-200">
                                <?php foreach ($empresas as $row): ?>
                                    <tr class="hover:bg-corporate-50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-corporate-900">
                                            #<?= $row['id'] ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-primary-600 rounded-lg flex items-center justify-center mr-3">
                                                    <i class="fas fa-building text-white"></i>
                                                </div>
                                                <div>
                                                    <div class="text-sm font-medium text-corporate-900"><?= htmlspecialchars($row['nombre']) ?></div>
                                                    <div class="text-sm text-corporate-500"><?= htmlspecialchars($row['direccion'] ?? 'Sin dirección') ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-corporate-900"><?= htmlspecialchars($row['email']) ?></div>
                                            <div class="text-sm text-corporate-500"><?= htmlspecialchars($row['telefono'] ?? 'Sin teléfono') ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $row['usa_base_datos'] ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                                <i class="fas fa-<?= $row['usa_base_datos'] ? 'database' : 'edit' ?> mr-1"></i>
                                                <?= $row['usa_base_datos'] ? 'Base de Datos' : 'Manual' ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-corporate-500">
                                            <?= date('d/m/Y', strtotime($row['fecha_registro'])) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <a href="empleados.php?empresa_id=<?= $row['id'] ?>" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-primary-600 hover:bg-primary-700 transition-colors">
                                                    <i class="fas fa-users mr-1"></i>
                                                    Empleados
                                                </a>
                                                <?php if ($companyAuth->canAccessCompany($row['id'])): ?>
                                                <button onclick="editarEmpresa(<?= htmlspecialchars(json_encode($row)) ?>)" class="inline-flex items-center px-3 py-2 border border-corporate-300 text-sm leading-4 font-medium rounded-md text-corporate-700 bg-white hover:bg-corporate-50 transition-colors">
                                                    <i class="fas fa-edit mr-1"></i>
                                                    Editar
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

<!-- Modal Empresa -->
<div id="modalEmpresa" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-screen overflow-y-auto">
        <form method="post">
            <div class="p-6 border-b border-corporate-200 relative">
                <h3 class="text-xl font-semibold text-corporate-800" id="tituloModal">
                    <i class="fas fa-building mr-2"></i>
                    Nueva Empresa
                </h3>
                <button type="button" onclick="cerrarModal()" class="absolute top-4 right-4 text-corporate-400 hover:text-corporate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6">
                <input type="hidden" name="empresa_id" id="empresa_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Nombre de la Empresa *</label>
                        <input type="text" name="nombre" id="nombre" required class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Email *</label>
                        <input type="email" name="email" id="email" required class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Teléfono</label>
                        <input type="text" name="telefono" id="telefono" class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Configuración de Datos</label>
                        <div class="flex items-center mt-3">
                            <input type="checkbox" name="usa_base_datos" id="usa_base_datos" checked class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-corporate-300 rounded">
                            <label for="usa_base_datos" class="ml-2 text-sm text-corporate-700">
                                Usar base de datos para empleados
                            </label>
                        </div>
                        <p class="text-xs text-corporate-500 mt-1">Si no está marcado, se ingresarán manualmente</p>
                    </div>
                </div>

                <div class="mt-6">
                    <label class="block text-sm font-medium text-corporate-700 mb-2">Dirección</label>
                    <textarea name="direccion" id="direccion" rows="3" class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200"></textarea>
                </div>
            </div>
            <div class="px-6 py-4 bg-corporate-50 rounded-b-xl flex justify-end space-x-3">
                <button type="button" onclick="cerrarModal()" class="px-4 py-2 text-corporate-700 bg-white border border-corporate-300 rounded-lg hover:bg-corporate-50 transition-colors">
                    Cancelar
                </button>
                <button type="submit" name="crear_empresa" id="btnSubmit" class="btn-corporate text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                    <i class="fas fa-save mr-2"></i>
                    Crear Empresa
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalEmpresa() {
        document.getElementById('modalEmpresa').classList.remove('hidden');
        document.getElementById('modalEmpresa').classList.add('flex');
    }
    
    function cerrarModal() {
        document.getElementById('modalEmpresa').classList.add('hidden');
        document.getElementById('modalEmpresa').classList.remove('flex');
        resetearModal();
    }
    
    function editarEmpresa(empresa) {
        document.getElementById('empresa_id').value = empresa.id;
        document.getElementById('nombre').value = empresa.nombre;
        document.getElementById('email').value = empresa.email;
        document.getElementById('telefono').value = empresa.telefono || '';
        document.getElementById('direccion').value = empresa.direccion || '';
        document.getElementById('usa_base_datos').checked = empresa.usa_base_datos == 1;
        
        document.getElementById('tituloModal').innerHTML = '<i class="fas fa-edit mr-2"></i> Editar Empresa';
        document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save mr-2"></i> Actualizar Empresa';
        document.getElementById('btnSubmit').name = 'editar_empresa';
        
        abrirModalEmpresa();
    }

    function resetearModal() {
        document.getElementById('empresa_id').value = '';
        document.getElementById('tituloModal').innerHTML = '<i class="fas fa-building mr-2"></i> Nueva Empresa';
        document.getElementById('btnSubmit').innerHTML = '<i class="fas fa-save mr-2"></i> Crear Empresa';
        document.getElementById('btnSubmit').name = 'crear_empresa';
        document.querySelector('form').reset();
    }
    
    // Cerrar modal al hacer clic fuera
    document.getElementById('modalEmpresa').addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModal();
        }
    });
</script>

</body>
</html>