<?php
require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

$error = '';
$success = '';

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    $redirect = $user['rol'] === 'admin' ? '../admin/dashboard.php' : '../dashboard.php';
    header("Location: $redirect");
    exit;
}

if ($_POST) {
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        
        if (empty($email) || empty($password)) {
            $error = 'Por favor completa todos los campos';
        } else {
            $result = $auth->login($email, $password);
            
            if ($result['success']) {
                $user = $result['user'];
                $redirect = $user['rol'] === 'admin' ? '../admin/dashboard.php' : '../dashboard.php';
                header("Location: $redirect");
                exit;
            } else {
                $error = $result['message'];
            }
        }
    }
}

$page_title = 'Iniciar Sesión - Evaluación 360°';
include '../includes/header_auth.php';
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Header -->
        <div class="text-center animate-slide-up">
            <div class="mx-auto h-24 w-24 bg-gradient-to-r from-primary-500 to-primary-600 rounded-full flex items-center justify-center mb-6 shadow-xl">
                <i class="fas fa-chart-line text-white text-3xl"></i>
            </div>
            <h2 class="text-3xl font-bold text-corporate-800 mb-2">¡Bienvenido de vuelta!</h2>
            <p class="text-corporate-600">Accede a tu cuenta para continuar con las evaluaciones</p>
        </div>

        <!-- Login Form -->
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
                <div>
                    <label for="email" class="block text-sm font-medium text-corporate-700 mb-1">
                        <i class="fas fa-envelope mr-2 text-corporate-500"></i>
                        Email corporativo
                    </label>
                    <input type="email" id="email" name="email" required
                           class="input-focus w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200"
                           placeholder="tu.email@empresa.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-corporate-700 mb-1">
                        <i class="fas fa-lock mr-2 text-corporate-500"></i>
                        Contraseña
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                               class="input-focus w-full px-4 py-3 pr-12 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200"
                               placeholder="••••••••">
                        <button type="button" onclick="togglePassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <i id="password-icon" class="fas fa-eye text-corporate-400 hover:text-corporate-600 transition-colors"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember" name="remember" type="checkbox" 
                               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-corporate-300 rounded transition-colors">
                        <label for="remember" class="ml-2 block text-sm text-corporate-700">
                            Recordarme
                        </label>
                    </div>

                    <div class="text-sm">
                        <a href="forgot-password.php" class="text-primary-600 hover:text-primary-500 font-medium transition-colors">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </div>
                </div>

                <button type="submit" name="login" 
                        class="btn-corporate w-full text-white py-3 px-4 rounded-lg font-medium text-sm shadow-lg relative overflow-hidden">
                    <span class="relative z-10">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Iniciar Sesión
                    </span>
                </button>
            </form>

            <!-- Divider -->
            <div class="mt-8 pt-6 border-t border-corporate-200">
                <p class="text-center text-sm text-corporate-600">
                    ¿No tienes una cuenta?
                    <a href="register.php" class="font-medium text-primary-600 hover:text-primary-500 transition-colors ml-1">
                        Regístrate aquí
                    </a>
                </p>
            </div>

          

        <!-- Features -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8 animate-slide-up">
            <div class="text-center p-4 bg-white rounded-lg shadow-lg card-hover">
                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-shield-alt text-white"></i>
                </div>
                <h3 class="text-sm font-medium text-corporate-800 mb-1">Seguro</h3>
                <p class="text-xs text-corporate-600">Datos protegidos con encriptación</p>
            </div>
            
            <div class="text-center p-4 bg-white rounded-lg shadow-lg card-hover">
                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-chart-line text-white"></i>
                </div>
                <h3 class="text-sm font-medium text-corporate-800 mb-1">Análisis</h3>
                <p class="text-xs text-corporate-600">Reportes detallados en tiempo real</p>
            </div>
            
            <div class="text-center p-4 bg-white rounded-lg shadow-lg card-hover">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-users text-white"></i>
                </div>
                <h3 class="text-sm font-medium text-corporate-800 mb-1">Colaborativo</h3>
                <p class="text-xs text-corporate-600">Evaluaciones de múltiples fuentes</p>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword() {
        const passwordField = document.getElementById('password');
        const passwordIcon = document.getElementById('password-icon');
        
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

    // Add some interactive effects
    document.addEventListener('DOMContentLoaded', function() {
        // Animate elements on scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-slide-up');
                }
            });
        });

        document.querySelectorAll('.card-hover').forEach(el => {
            observer.observe(el);
        });

        // Add ripple effect to buttons
        document.querySelectorAll('.btn-corporate').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
    });
</script>

<style>
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.4);
        transform: scale(0);
        animation: ripple 0.6s linear;
        pointer-events: none;
    }

    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
</style>

</body>
</html>