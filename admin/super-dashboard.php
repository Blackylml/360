<?php
require_once '../config/database.php';
require_once '../classes/Auth.php';
require_once '../classes/CompanyAuthorization.php';

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);
$companyAuth = new CompanyAuthorization($auth, null);

// Require super admin access
$auth->requireSuperAdmin();
$currentUser = $auth->getCurrentUser();

// Handle admin creation
$message = '';
$error = '';

if ($_POST && isset($_POST['create_admin'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $nombre = trim($_POST['nombre']);
    $empresa_id = $_POST['empresa_id'];
    
    if (empty($email) || empty($password) || empty($nombre) || empty($empresa_id)) {
        $error = 'Todos los campos son obligatorios';
    } else {
        $result = $auth->crearAdminEmpresa($email, $password, $nombre, $empresa_id);
        if ($result['success']) {
            $message = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Get system statistics
$stats = [];

// Total companies
$query = "SELECT COUNT(*) as total FROM empresas WHERE activo = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['empresas'] = $stmt->fetchColumn();

// Total employees across all companies
$query = "SELECT COUNT(*) as total FROM empleados WHERE activo = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['empleados'] = $stmt->fetchColumn();

// Total evaluations across all companies
$query = "SELECT COUNT(*) as total FROM evaluaciones";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['evaluaciones'] = $stmt->fetchColumn();

// Total users
$query = "SELECT COUNT(*) as total FROM usuarios WHERE activo = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['usuarios'] = $stmt->fetchColumn();

// Get companies with admin info
$query = "SELECT e.*, 
                 u.id as admin_id, u.email as admin_email, u.nombre_completo as admin_nombre,
                 (SELECT COUNT(*) FROM empleados WHERE empresa_id = e.id AND activo = 1) as total_empleados,
                 (SELECT COUNT(*) FROM evaluaciones WHERE empresa_id = e.id) as total_evaluaciones
          FROM empresas e 
          LEFT JOIN usuarios u ON e.id = u.empresa_id AND u.rol = 'admin'
          WHERE e.activo = 1 
          ORDER BY e.nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$empresas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all companies for admin creation form
$query = "SELECT id, nombre FROM empresas WHERE activo = 1 ORDER BY nombre";
$stmt = $db->prepare($query);
$stmt->execute();
$empresas_select = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Super Admin Dashboard';
$base_url = '/web/360/';
include '../includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="w-16 h-16 bg-gradient-to-r from-purple-500 to-indigo-600 rounded-full flex items-center justify-center mr-6">
                            <i class="fas fa-crown text-white text-2xl"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-corporate-800 mb-2">Super Admin Dashboard</h1>
                            <p class="text-corporate-600">
                                Gestión global del sistema de evaluación 360°
                            </p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-corporate-600">Bienvenido</p>
                        <p class="text-lg font-semibold text-corporate-800"><?= htmlspecialchars($currentUser['nombre']) ?></p>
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

        <?php if ($message): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg animate-slide-up">
                <div class="flex">
                    <i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i>
                    <p class="text-green-700"><?= htmlspecialchars($message) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Global Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Companies -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-building text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-corporate-600">Empresas</p>
                        <p class="text-2xl font-bold text-corporate-800"><?= $stats['empresas'] ?></p>
                    </div>
                </div>
            </div>

            <!-- Total Users -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.1s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-users text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-corporate-600">Usuarios</p>
                        <p class="text-2xl font-bold text-corporate-800"><?= $stats['usuarios'] ?></p>
                    </div>
                </div>
            </div>

            <!-- Total Employees -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.2s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-user-tie text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-corporate-600">Empleados</p>
                        <p class="text-2xl font-bold text-corporate-800"><?= $stats['empleados'] ?></p>
                    </div>
                </div>
            </div>

            <!-- Total Evaluations -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.3s">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-clipboard-list text-orange-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-corporate-600">Evaluaciones</p>
                        <p class="text-2xl font-bold text-corporate-800"><?= $stats['evaluaciones'] ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Companies Management -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.4s">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-semibold text-corporate-800">
                            <i class="fas fa-building mr-2"></i>
                            Gestión de Empresas
                        </h2>
                        <a href="empresas.php" class="btn-corporate text-white px-4 py-2 rounded-lg text-sm font-medium hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-cog mr-2"></i>
                            Gestionar
                        </a>
                    </div>

                    <div class="overflow-hidden">
                        <table class="min-w-full">
                            <thead class="bg-corporate-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Empresa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Admin</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Empleados</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Evaluaciones</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-corporate-500 uppercase tracking-wider">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-corporate-200">
                                <?php foreach ($empresas as $empresa): ?>
                                    <tr class="hover:bg-corporate-50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div>
                                                <div class="text-sm font-medium text-corporate-900"><?= htmlspecialchars($empresa['nombre']) ?></div>
                                                <div class="text-sm text-corporate-500"><?= htmlspecialchars($empresa['slug']) ?></div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($empresa['admin_id']): ?>
                                                <div class="text-sm text-corporate-900"><?= htmlspecialchars($empresa['admin_nombre']) ?></div>
                                                <div class="text-sm text-corporate-500"><?= htmlspecialchars($empresa['admin_email']) ?></div>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                    Sin admin
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-corporate-900"><?= $empresa['total_empleados'] ?></td>
                                        <td class="px-6 py-4 text-sm text-corporate-900"><?= $empresa['total_evaluaciones'] ?></td>
                                        <td class="px-6 py-4">
                                            <a href="/web/360/<?= $empresa['slug'] ?>/" target="_blank" 
                                               class="text-primary-600 hover:text-primary-500 text-sm font-medium">
                                                <i class="fas fa-external-link-alt mr-1"></i>
                                                Ver
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Create Company Admin -->
            <div class="space-y-6">
                <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.5s">
                    <h3 class="text-lg font-semibold text-corporate-800 mb-4">
                        <i class="fas fa-user-plus mr-2"></i>
                        Crear Admin de Empresa
                    </h3>

                    <form method="POST" class="space-y-4">
                        <div>
                            <label for="empresa_id" class="block text-sm font-medium text-corporate-700 mb-2">Empresa</label>
                            <select name="empresa_id" id="empresa_id" required 
                                    class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                <option value="">Seleccionar empresa...</option>
                                <?php foreach ($empresas_select as $emp): ?>
                                    <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="nombre" class="block text-sm font-medium text-corporate-700 mb-2">Nombre Completo</label>
                            <input type="text" name="nombre" id="nombre" required
                                   class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-corporate-700 mb-2">Email</label>
                            <input type="email" name="email" id="email" required
                                   class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-corporate-700 mb-2">Contraseña</label>
                            <input type="password" name="password" id="password" required
                                   class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        </div>

                        <button type="submit" name="create_admin"
                                class="w-full btn-corporate text-white py-3 px-4 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                            <i class="fas fa-plus mr-2"></i>
                            Crear Administrador
                        </button>
                    </form>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.6s">
                    <h3 class="text-lg font-semibold text-corporate-800 mb-4">
                        <i class="fas fa-rocket mr-2"></i>
                        Acciones Rápidas
                    </h3>
                    
                    <div class="space-y-3">
                        <a href="empresas.php" class="block w-full text-left px-4 py-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors">
                            <i class="fas fa-building mr-3"></i>
                            Gestionar Empresas
                        </a>
                        
                   
                        
                        <a href="reportes.php" class="block w-full text-left px-4 py-3 bg-purple-50 text-purple-700 rounded-lg hover:bg-purple-100 transition-colors">
                            <i class="fas fa-chart-bar mr-3"></i>
                            Reportes Globales
                        </a>
                        
                        <a href="../setup_completo.php" class="block w-full text-left px-4 py-3 bg-orange-50 text-orange-700 rounded-lg hover:bg-orange-100 transition-colors">
                            <i class="fas fa-tools mr-3"></i>
                            Configuración Sistema
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>