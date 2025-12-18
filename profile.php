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

$error = '';
$success = '';

// Handle profile update
if ($_POST && isset($_POST['update_profile'])) {
    $nombre_completo = trim($_POST['nombre_completo']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($nombre_completo) || empty($email)) {
        $error = 'Por favor completa todos los campos obligatorios';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El formato del email no es válido';
    } else {
        // Verificar si el email ya existe (excepto el actual)
        $query = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$email, $currentUser['id']]);
        
        if ($stmt->fetch()) {
            $error = 'Este email ya está en uso por otro usuario';
        } else {
            $db->beginTransaction();
            
            try {
                // Update basic info
                $query = "UPDATE usuarios SET nombre_completo = ?, email = ? WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$nombre_completo, $email, $currentUser['id']]);
                
                // Update password if provided
                if (!empty($new_password)) {
                    if (empty($current_password)) {
                        throw new Exception('Debes proporcionar tu contraseña actual');
                    }
                    
                    // Verify current password
                    $query = "SELECT password FROM usuarios WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$currentUser['id']]);
                    $stored_password = $stmt->fetchColumn();
                    
                    if (!password_verify($current_password, $stored_password)) {
                        throw new Exception('La contraseña actual no es correcta');
                    }
                    
                    if ($new_password !== $confirm_password) {
                        throw new Exception('Las nuevas contraseñas no coinciden');
                    }
                    
                    if (strlen($new_password) < 6) {
                        throw new Exception('La nueva contraseña debe tener al menos 6 caracteres');
                    }
                    
                    // Update password
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $query = "UPDATE usuarios SET password = ? WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$password_hash, $currentUser['id']]);
                }
                
                $db->commit();
                
                // Update session data
                $_SESSION['user_email'] = $email;
                $_SESSION['user_nombre'] = $nombre_completo;
                
                $success = 'Perfil actualizado correctamente';
                
                // Refresh current user data
                $currentUser['email'] = $email;
                $currentUser['nombre'] = $nombre_completo;
                
            } catch (Exception $e) {
                $db->rollback();
                $error = $e->getMessage();
            }
        }
    }
}

$page_title = 'Mi Perfil - ' . $empresa_defecto['nombre'];
$base_url = '/web/360/';
include 'includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center">
                    <div class="w-16 h-16 bg-gradient-to-r from-primary-500 to-primary-600 rounded-full flex items-center justify-center mr-6">
                        <span class="text-white text-2xl font-bold">
                            <?= strtoupper(substr($currentUser['nombre'], 0, 1)) ?>
                        </span>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-corporate-800 mb-2">Mi Perfil</h1>
                        <p class="text-corporate-600">
                            Gestiona tu información personal en <?= htmlspecialchars($empresa_defecto['nombre']) ?>
                        </p>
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Profile Form -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up">
                    <h2 class="text-xl font-semibold text-corporate-800 mb-6">
                        <i class="fas fa-user-edit mr-2"></i>
                        Información Personal
                    </h2>

                    <form method="POST" class="space-y-6">
                        <!-- Basic Info -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="nombre_completo" class="block text-sm font-medium text-corporate-700 mb-2">
                                    <i class="fas fa-user mr-2"></i>
                                    Nombre Completo *
                                </label>
                                <input type="text" id="nombre_completo" name="nombre_completo" required
                                       class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200"
                                       value="<?= htmlspecialchars($currentUser['nombre']) ?>">
                            </div>

                            <div>
                                <label for="email" class="block text-sm font-medium text-corporate-700 mb-2">
                                    <i class="fas fa-envelope mr-2"></i>
                                    Email *
                                </label>
                                <input type="email" id="email" name="email" required
                                       class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200"
                                       value="<?= htmlspecialchars($currentUser['email']) ?>">
                            </div>
                        </div>

                        <!-- Password Change Section -->
                        <div class="border-t border-corporate-200 pt-6">
                            <h3 class="text-lg font-medium text-corporate-800 mb-4">
                                <i class="fas fa-lock mr-2"></i>
                                Cambiar Contraseña
                            </h3>
                            <p class="text-sm text-corporate-600 mb-4">
                                Deja estos campos vacíos si no deseas cambiar tu contraseña
                            </p>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label for="current_password" class="block text-sm font-medium text-corporate-700 mb-2">
                                        Contraseña Actual
                                    </label>
                                    <input type="password" id="current_password" name="current_password"
                                           class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                                </div>

                                <div>
                                    <label for="new_password" class="block text-sm font-medium text-corporate-700 mb-2">
                                        Nueva Contraseña
                                    </label>
                                    <input type="password" id="new_password" name="new_password"
                                           class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                                </div>

                                <div>
                                    <label for="confirm_password" class="block text-sm font-medium text-corporate-700 mb-2">
                                        Confirmar Nueva
                                    </label>
                                    <input type="password" id="confirm_password" name="confirm_password"
                                           class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="flex justify-end pt-6 border-t border-corporate-200">
                            <button type="submit" name="update_profile"
                                    class="btn-corporate text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                                <i class="fas fa-save mr-2"></i>
                                Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Profile Info -->
            <div class="space-y-6">
                <!-- User Info Card -->
                <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.1s">
                    <h3 class="text-lg font-semibold text-corporate-800 mb-4">
                        <i class="fas fa-info-circle mr-2"></i>
                        Información de Cuenta
                    </h3>
                    
                    <div class="space-y-3">
                        <div>
                            <p class="text-sm font-medium text-corporate-600">Rol</p>
                            <p class="text-corporate-800 capitalize">
                                <i class="fas fa-<?= $currentUser['rol'] === 'admin' ? 'crown' : 'user' ?> mr-2 text-primary-500"></i>
                                <?= ucfirst($currentUser['rol']) ?>
                            </p>
                        </div>
                        
                        <div>
                            <p class="text-sm font-medium text-corporate-600">Empresa</p>
                            <p class="text-corporate-800">
                                <i class="fas fa-building mr-2 text-primary-500"></i>
                                <?= htmlspecialchars($empresa_defecto['nombre']) ?>
                            </p>
                        </div>

                        <?php if ($currentUser['empleado_data']): ?>
                            <div>
                                <p class="text-sm font-medium text-corporate-600">Puesto</p>
                                <p class="text-corporate-800">
                                    <i class="fas fa-briefcase mr-2 text-primary-500"></i>
                                    <?= htmlspecialchars($currentUser['empleado_data']['puesto']) ?>
                                </p>
                            </div>
                            
                            <div>
                                <p class="text-sm font-medium text-corporate-600">Departamento</p>
                                <p class="text-corporate-800">
                                    <i class="fas fa-sitemap mr-2 text-primary-500"></i>
                                    <?= htmlspecialchars($currentUser['empleado_data']['departamento']) ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-sm font-medium text-corporate-600">Número de Ficha</p>
                                <p class="text-corporate-800">
                                    <i class="fas fa-id-badge mr-2 text-primary-500"></i>
                                    <?= htmlspecialchars($currentUser['empleado_data']['num_ficha']) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.2s">
                    <h3 class="text-lg font-semibold text-corporate-800 mb-4">
                        <i class="fas fa-rocket mr-2"></i>
                        Acciones Rápidas
                    </h3>
                    
                    <div class="space-y-3">
                        <a href="dashboard.php" class="block w-full text-left px-4 py-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors">
                            <i class="fas fa-home mr-3"></i>
                            Ir al Dashboard
                        </a>
                        
                        <a href="evaluaciones.php" class="block w-full text-left px-4 py-3 bg-green-50 text-green-700 rounded-lg hover:bg-green-100 transition-colors">
                            <i class="fas fa-clipboard-list mr-3"></i>
                            Mis Evaluaciones
                        </a>
                        
                        <a href="mis-resultados.php" class="block w-full text-left px-4 py-3 bg-purple-50 text-purple-700 rounded-lg hover:bg-purple-100 transition-colors">
                            <i class="fas fa-chart-bar mr-3"></i>
                            Ver Mis Resultados
                        </a>
                    </div>
                </div>

                <!-- Security Tips -->
                <div class="bg-yellow-50 rounded-xl p-6 animate-slide-up" style="animation-delay: 0.3s">
                    <h3 class="text-lg font-semibold text-yellow-800 mb-2">
                        <i class="fas fa-shield-alt mr-2"></i>
                        Consejos de Seguridad
                    </h3>
                    <div class="text-yellow-700 text-sm space-y-2">
                        <p>• Usa una contraseña segura con al menos 8 caracteres</p>
                        <p>• Incluye mayúsculas, minúsculas, números y símbolos</p>
                        <p>• No compartas tu contraseña con nadie</p>
                        <p>• Cierra sesión al terminar de usar el sistema</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>