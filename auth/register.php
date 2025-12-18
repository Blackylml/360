<?php
require_once '../config/database.php';
require_once '../classes/Auth.php';

// Inicialización
$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

$error = '';
$success = '';

// Obtener empresa por defecto y empleados disponibles
$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    $error = 'No hay empresas configuradas en el sistema. No es posible registrarse.';
} else {
    $empresa_nombre = $empresa_defecto['nombre'];
    $empleados_disponibles = $auth->obtenerEmpleadosSinUsuario();
}

// Redirección si ya está logueado
if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    $redirect = $user['rol'] === 'admin' ? '../admin/dashboard.php' : '../dashboard.php';
    header("Location: $redirect");
    exit;
}

// Lógica de registro
if ($_POST && !$error) {
    if (isset($_POST['register'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $nombre_completo = trim($_POST['nombre_completo']);
        $empleado_id = !empty($_POST['empleado_id']) ? $_POST['empleado_id'] : null;

        // Validaciones
        if (empty($email) || empty($password) || empty($nombre_completo)) {
            $error = 'Por favor completa todos los campos obligatorios';
        } elseif ($password !== $confirm_password) {
            $error = 'Las contraseñas no coinciden';
        } elseif (strlen($password) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El formato del email no es válido';
        } else {
            $result = $auth->registro($email, $password, $nombre_completo, $empleado_id);
            
            if ($result['success']) {
                $success = $result['message'] . ' Ahora puedes iniciar sesión.';
            } else {
                $error = $result['message'];
            }
        }
    }
}

$page_title = 'Registro - ' . htmlspecialchars($empresa_nombre ?? 'Evaluación 360°');
include '../includes/header_auth.php';
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-lg w-full space-y-8">
        <!-- Header -->
        <div class="text-center animate-slide-up">
            <div class="mx-auto h-24 w-24 bg-gradient-to-r from-green-500 to-green-600 rounded-full flex items-center justify-center mb-6 shadow-xl">
                <i class="fas fa-user-plus text-white text-3xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-corporate-800 mb-2">Únete a <?= htmlspecialchars($empresa_nombre) ?></h2>
            <p class="text-corporate-600">Crea tu cuenta para acceder al sistema de evaluaciones.</p>
        </div>

        <!-- Register Form -->
        <div class="bg-white rounded-xl shadow-2xl p-8 card-hover animate-fade-in">
            <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-slide-up">
                    <div class="flex">
                        <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                        <p class="text-red-700 text-sm"><?= htmlspecialchars($error) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg animate-slide-up">
                    <div class="flex">
                        <i class="fas fa-check-circle text-green-500 mt-0.5 mr-3"></i>
                        <p class="text-green-700 text-sm"><?= htmlspecialchars($success) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <!-- Employee Selection -->
                <?php if (!empty($empleados_disponibles)): ?>
                <div>
                    <label for="empleado_id" class="block text-sm font-medium text-corporate-700 mb-1">
                        <i class="fas fa-user-tie mr-2 text-corporate-500"></i>
                        Empleado asociado (opcional)
                    </label>
                    <select id="empleado_id" name="empleado_id" onchange="fillEmployeeData()"
                            class="input-focus w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                        <option value="">Seleccionar empleado existente...</option>
                        <?php foreach ($empleados_disponibles as $empleado): ?>
                            <option value="<?= $empleado['id'] ?>" 
                                    data-nombre="<?= htmlspecialchars($empleado['nombre']) ?>"
                                    <?= (($_POST['empleado_id'] ?? '') == $empleado['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($empleado['nombre']) ?> - <?= htmlspecialchars($empleado['puesto']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-1 text-xs text-corporate-500">Si no te encuentras en la lista, deja este campo vacío para registrarte como administrador.</p>
                </div>
                <?php endif; ?>
                
                <fieldset>
                    <!-- Personal Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                        <div>
                            <label for="nombre_completo" class="block text-sm font-medium text-corporate-700 mb-1">
                                <i class="fas fa-user mr-2 text-corporate-500"></i> Nombre completo *
                            </label>
                            <input type="text" id="nombre_completo" name="nombre_completo" required
                                   class="input-focus w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200 disabled:bg-gray-100"
                                   placeholder="Tu nombre completo"
                                   value="<?= htmlspecialchars($_POST['nombre_completo'] ?? '') ?>">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-corporate-700 mb-1">
                                <i class="fas fa-envelope mr-2 text-corporate-500"></i> Email corporativo *
                            </label>
                            <input type="email" id="email" name="email" required
                                   class="input-focus w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200 disabled:bg-gray-100"
                                   placeholder="tu.email@empresa.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- Password Fields -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                        <div>
                            <label for="password" class="block text-sm font-medium text-corporate-700 mb-1">
                                <i class="fas fa-lock mr-2 text-corporate-500"></i> Contraseña *
                            </label>
                            <div class="relative">
                                <input type="password" id="password" name="password" required
                                       class="input-focus w-full px-4 py-3 pr-12 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200 disabled:bg-gray-100"
                                       placeholder="••••••••" onkeyup="checkPasswordStrength()">
                                <button type="button" onclick="togglePassword('password')" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i id="password-icon" class="fas fa-eye text-corporate-400 hover:text-corporate-600 transition-colors"></i>
                                </button>
                            </div>
                            <div id="password-strength" class="mt-1 text-xs"></div>
                        </div>

                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-corporate-700 mb-1">
                                <i class="fas fa-lock mr-2 text-corporate-500"></i> Confirmar contraseña *
                            </label>
                            <div class="relative">
                                <input type="password" id="confirm_password" name="confirm_password" required
                                       class="input-focus w-full px-4 py-3 pr-12 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200 disabled:bg-gray-100"
                                       placeholder="••••••••" onkeyup="checkPasswordMatch()">
                                <button type="button" onclick="togglePassword('confirm_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                    <i id="confirm-password-icon" class="fas fa-eye text-corporate-400 hover:text-corporate-600 transition-colors"></i>
                                </button>
                            </div>
                            <div id="password-match" class="mt-1 text-xs"></div>
                        </div>
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="flex items-start mt-6">
                        <input id="terms" name="terms" type="checkbox" required
                               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-corporate-300 rounded mt-1 transition-colors">
                        <label for="terms" class="ml-3 block text-sm text-corporate-700">
                            Acepto los <a href="#" class="text-primary-600 hover:text-primary-500 font-medium transition-colors">términos y condiciones</a>
                        </label>
                    </div>

                    <button type="submit" name="register" 
                            class="btn-corporate w-full text-white py-3 px-4 rounded-lg font-medium text-sm shadow-lg relative overflow-hidden mt-6 disabled:opacity-50 disabled:cursor-not-allowed">
                        <span class="relative z-10">
                            <i class="fas fa-user-plus mr-2"></i> Crear Cuenta
                        </span>
                    </button>
                </fieldset>
            </form>

            <!-- Divider -->
            <div class="mt-8 pt-6 border-t border-corporate-200">
                <p class="text-center text-sm text-corporate-600">
                    ¿Ya tienes una cuenta?
                    <a href="login.php" class="font-medium text-primary-600 hover:text-primary-500 transition-colors ml-1">
                        Inicia sesión aquí
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    // JS se simplifica, ya no hay carga dinámica
    function fillEmployeeData() {
        const select = document.getElementById('empleado_id');
        const selectedOption = select.options[select.selectedIndex];
        const nombreField = document.getElementById('nombre_completo');
        
        if (selectedOption && selectedOption.value && selectedOption.dataset.nombre) {
            nombreField.value = selectedOption.dataset.nombre;
            nombreField.readOnly = true; // El nombre del empleado no debe ser editable
        } else {
            nombreField.value = '';
            nombreField.readOnly = false;
        }
    }

    function togglePassword(fieldId) {
        // ... (sin cambios)
        const passwordField = document.getElementById(fieldId);
        const passwordIcon = document.getElementById(fieldId + '-icon');
        if (passwordField.type === 'password') {
            passwordField.type = 'text';
            passwordIcon.classList.remove('fa-eye');
            passwordIcon.classList.add('fa-eye-slash');
        } else {
            passwordField.type = 'password';
            passwordIcon.classList.remove('fa-eye-slash');
            passwordIcon.classList.add('fa-eye');
        }
    }

    function checkPasswordStrength() {
        // ... (sin cambios)
        const password = document.getElementById('password').value;
        const strengthDiv = document.getElementById('password-strength');
        let strength = 0;
        if (password.length >= 6) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/\d/)) strength++;
        if (password.match(/[^a-zA-Z\d]/)) strength++;
        let feedback = '';
        switch (strength) {
            case 0:
            case 1: feedback = '<span class="text-red-500">Débil</span>'; break;
            case 2: feedback = '<span class="text-yellow-500">Regular</span>'; break;
            case 3: feedback = '<span class="text-blue-500">Buena</span>'; break;
            case 4: feedback = '<span class="text-green-500">Excelente</span>'; break;
        }
        strengthDiv.innerHTML = password ? 'Seguridad: ' + feedback : '';
    }

    function checkPasswordMatch() {
        // ... (sin cambios)
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const matchDiv = document.getElementById('password-match');
        if (confirmPassword) {
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<span class="text-green-500"><i class="fas fa-check mr-1"></i>Las contraseñas coinciden</span>';
            } else {
                matchDiv.innerHTML = '<span class="text-red-500"><i class="fas fa-times mr-1"></i>Las contraseñas no coinciden</span>';
            }
        } else {
            matchDiv.innerHTML = '';
        }
    }
</script>

</body>
</html>
