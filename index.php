<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Check if user is logged in and redirect accordingly
if ($auth->isLoggedIn()) {
    $currentUser = $auth->getCurrentUser();
    
    if ($currentUser['rol'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

// Redirect to login page
header('Location: auth/login.php');
exit;

$page_title = 'Evaluación 360° - Sistema Empresarial';
$base_url = '/web/360/';
include 'includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100">
    <!-- Hero Section -->
    <div class="relative overflow-hidden">
        <div class="corporate-gradient">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
                <div class="text-center animate-fade-in">
                    <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-8">
                        <i class="fas fa-chart-line text-white text-3xl"></i>
                    </div>
                    <h1 class="text-5xl md:text-7xl font-bold text-white mb-6">
                        Evaluación 360°
                    </h1>
                    <p class="text-xl md:text-2xl text-blue-100 mb-8 max-w-3xl mx-auto">
                        Potencia el desarrollo de tu equipo con evaluaciones integrales 
                        que brindan una perspectiva completa del desempeño profesional
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                        <a href="auth/login.php" 
                           class="btn-corporate text-white px-8 py-4 rounded-lg font-semibold text-lg hover:shadow-2xl transition-all duration-300 transform hover:scale-105">
                            <i class="fas fa-sign-in-alt mr-3"></i>
                            Iniciar Sesión
                        </a>
                        <a href="auth/register.php" 
                           class="bg-white text-primary-600 px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-50 hover:shadow-xl transition-all duration-300 transform hover:scale-105">
                            <i class="fas fa-user-plus mr-3"></i>
                            Registrarse
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Decorative elements -->
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
            <div class="absolute top-20 left-10 w-32 h-32 bg-white bg-opacity-10 rounded-full animate-pulse-soft"></div>
            <div class="absolute top-40 right-20 w-20 h-20 bg-white bg-opacity-10 rounded-full animate-pulse-soft" style="animation-delay: 1s"></div>
            <div class="absolute bottom-20 left-1/4 w-24 h-24 bg-white bg-opacity-10 rounded-full animate-pulse-soft" style="animation-delay: 2s"></div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center mb-16 animate-slide-up">
            <h2 class="text-4xl font-bold text-corporate-800 mb-4">
                ¿Por qué elegir nuestro sistema?
            </h2>
            <p class="text-xl text-corporate-600 max-w-2xl mx-auto">
                Descubre las ventajas de una evaluación 360° integral y moderna
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Feature 1 -->
            <div class="bg-white rounded-xl shadow-lg p-8 card-hover animate-slide-up text-center" style="animation-delay: 0.1s">
                <div class="w-16 h-16 bg-gradient-to-r from-green-500 to-emerald-500 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-users text-white text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-4">Evaluación Integral</h3>
                <p class="text-corporate-600">
                    Recibe feedback de jefes, compañeros, subordinados y autoevaluación 
                    para una perspectiva completa del desempeño.
                </p>
            </div>

            <!-- Feature 2 -->
            <div class="bg-white rounded-xl shadow-lg p-8 card-hover animate-slide-up text-center" style="animation-delay: 0.2s">
                <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-chart-line text-white text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-4">Análisis Avanzado</h3>
                <p class="text-corporate-600">
                    Gráficas interactivas y análisis de brechas que muestran diferencias 
                    entre autopercepción y percepción externa.
                </p>
            </div>

            <!-- Feature 3 -->
            <div class="bg-white rounded-xl shadow-lg p-8 card-hover animate-slide-up text-center" style="animation-delay: 0.3s">
                <div class="w-16 h-16 bg-gradient-to-r from-orange-500 to-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-mobile-alt text-white text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-4">Acceso Móvil</h3>
                <p class="text-corporate-600">
                    Interfaz responsive que permite completar evaluaciones desde 
                    cualquier dispositivo, en cualquier momento.
                </p>
            </div>

            <!-- Feature 4 -->
            <div class="bg-white rounded-xl shadow-lg p-8 card-hover animate-slide-up text-center" style="animation-delay: 0.4s">
                <div class="w-16 h-16 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-shield-alt text-white text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-4">Seguridad Total</h3>
                <p class="text-corporate-600">
                    Datos protegidos con encriptación y control de acceso basado en roles 
                    para garantizar la confidencialidad.
                </p>
            </div>

            <!-- Feature 5 -->
            <div class="bg-white rounded-xl shadow-lg p-8 card-hover animate-slide-up text-center" style="animation-delay: 0.5s">
                <div class="w-16 h-16 bg-gradient-to-r from-pink-500 to-rose-500 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-clock text-white text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-4">Tiempo Real</h3>
                <p class="text-corporate-600">
                    Monitoreo del progreso de evaluaciones en tiempo real con 
                    notificaciones automáticas y recordatorios.
                </p>
            </div>

            <!-- Feature 6 -->
            <div class="bg-white rounded-xl shadow-lg p-8 card-hover animate-slide-up text-center" style="animation-delay: 0.6s">
                <div class="w-16 h-16 bg-gradient-to-r from-teal-500 to-cyan-500 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-trophy text-white text-2xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-corporate-800 mb-4">Desarrollo Profesional</h3>
                <p class="text-corporate-600">
                    Identifica fortalezas y áreas de mejora con recomendaciones 
                    personalizadas para el crecimiento profesional.
                </p>
            </div>
        </div>
    </div>

    <!-- Process Section -->
    <div class="bg-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16 animate-slide-up">
                <h2 class="text-4xl font-bold text-corporate-800 mb-4">
                    Proceso Simple en 4 Pasos
                </h2>
                <p class="text-xl text-corporate-600">
                    Implementa evaluaciones 360° de manera sencilla y efectiva
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Step 1 -->
                <div class="text-center animate-slide-up" style="animation-delay: 0.1s">
                    <div class="relative mb-6">
                        <div class="w-20 h-20 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full flex items-center justify-center mx-auto">
                            <span class="text-white text-2xl font-bold">1</span>
                        </div>
                        <div class="absolute top-10 left-1/2 transform translate-x-12 w-16 h-0.5 bg-gray-300 hidden lg:block"></div>
                    </div>
                    <h3 class="text-lg font-semibold text-corporate-800 mb-3">Registro</h3>
                    <p class="text-corporate-600 text-sm">
                        Crea tu cuenta y vincula tu perfil de empleado para acceder al sistema
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="text-center animate-slide-up" style="animation-delay: 0.2s">
                    <div class="relative mb-6">
                        <div class="w-20 h-20 bg-gradient-to-r from-green-500 to-green-600 rounded-full flex items-center justify-center mx-auto">
                            <span class="text-white text-2xl font-bold">2</span>
                        </div>
                        <div class="absolute top-10 left-1/2 transform translate-x-12 w-16 h-0.5 bg-gray-300 hidden lg:block"></div>
                    </div>
                    <h3 class="text-lg font-semibold text-corporate-800 mb-3">Asignación</h3>
                    <p class="text-corporate-600 text-sm">
                        Recibe notificaciones de evaluaciones asignadas en tu dashboard personal
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="text-center animate-slide-up" style="animation-delay: 0.3s">
                    <div class="relative mb-6">
                        <div class="w-20 h-20 bg-gradient-to-r from-orange-500 to-orange-600 rounded-full flex items-center justify-center mx-auto">
                            <span class="text-white text-2xl font-bold">3</span>
                        </div>
                        <div class="absolute top-10 left-1/2 transform translate-x-12 w-16 h-0.5 bg-gray-300 hidden lg:block"></div>
                    </div>
                    <h3 class="text-lg font-semibold text-corporate-800 mb-3">Evaluación</h3>
                    <p class="text-corporate-600 text-sm">
                        Completa evaluaciones con interfaz intuitiva y preguntas estructuradas
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="text-center animate-slide-up" style="animation-delay: 0.4s">
                    <div class="relative mb-6">
                        <div class="w-20 h-20 bg-gradient-to-r from-purple-500 to-purple-600 rounded-full flex items-center justify-center mx-auto">
                            <span class="text-white text-2xl font-bold">4</span>
                        </div>
                    </div>
                    <h3 class="text-lg font-semibold text-corporate-800 mb-3">Resultados</h3>
                    <p class="text-corporate-600 text-sm">
                        Visualiza reportes detallados con gráficas y recomendaciones de desarrollo
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="corporate-gradient py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="animate-fade-in">
                <h2 class="text-4xl font-bold text-white mb-6">
                    ¿Listo para transformar tu organización?
                </h2>
                <p class="text-xl text-blue-100 mb-8">
                    Únete a las empresas que ya están potenciando el desarrollo de su talento
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                    <a href="auth/register.php" 
                       class="bg-white text-primary-600 px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-50 hover:shadow-2xl transition-all duration-300 transform hover:scale-105">
                        <i class="fas fa-rocket mr-3"></i>
                        Comenzar Ahora
                    </a>
                    <a href="#demo" 
                       class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-white hover:text-primary-600 transition-all duration-300 transform hover:scale-105">
                        <i class="fas fa-play mr-3"></i>
                        Ver Demo
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="bg-corporate-800 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 text-center">
                <div class="animate-slide-up" style="animation-delay: 0.1s">
                    <div class="text-4xl font-bold text-white mb-2">50+</div>
                    <div class="text-corporate-300">Empresas Activas</div>
                </div>
                <div class="animate-slide-up" style="animation-delay: 0.2s">
                    <div class="text-4xl font-bold text-white mb-2">2,000+</div>
                    <div class="text-corporate-300">Empleados Evaluados</div>
                </div>
                <div class="animate-slide-up" style="animation-delay: 0.3s">
                    <div class="text-4xl font-bold text-white mb-2">15,000+</div>
                    <div class="text-corporate-300">Evaluaciones Completadas</div>
                </div>
                <div class="animate-slide-up" style="animation-delay: 0.4s">
                    <div class="text-4xl font-bold text-white mb-2">98%</div>
                    <div class="text-corporate-300">Satisfacción del Cliente</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-white border-t border-corporate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="col-span-1 md:col-span-2">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-primary-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-chart-line text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-corporate-800">Evaluación 360°</h3>
                        <p class="text-sm text-corporate-600">Sistema Empresarial</p>
                    </div>
                </div>
                <p class="text-corporate-600 mb-4">
                    Potenciando el desarrollo del talento humano a través de evaluaciones 
                    integrales y análisis profesional.
                </p>
                <div class="flex space-x-4">
                    <a href="#" class="text-corporate-400 hover:text-primary-600 transition-colors">
                        <i class="fab fa-linkedin text-xl"></i>
                    </a>
                    <a href="#" class="text-corporate-400 hover:text-primary-600 transition-colors">
                        <i class="fab fa-twitter text-xl"></i>
                    </a>
                    <a href="#" class="text-corporate-400 hover:text-primary-600 transition-colors">
                        <i class="fab fa-facebook text-xl"></i>
                    </a>
                </div>
            </div>
            
            <div>
                <h4 class="font-semibold text-corporate-800 mb-4">Acceso Rápido</h4>
                <ul class="space-y-2">
                    <li><a href="auth/login.php" class="text-corporate-600 hover:text-primary-600 transition-colors">Iniciar Sesión</a></li>
                    <li><a href="auth/register.php" class="text-corporate-600 hover:text-primary-600 transition-colors">Registrarse</a></li>
                    <li><a href="#demo" class="text-corporate-600 hover:text-primary-600 transition-colors">Demo</a></li>
                    <li><a href="#pricing" class="text-corporate-600 hover:text-primary-600 transition-colors">Precios</a></li>
                </ul>
            </div>
            
            <div>
                <h4 class="font-semibold text-corporate-800 mb-4">Soporte</h4>
                <ul class="space-y-2">
                    <li><a href="#" class="text-corporate-600 hover:text-primary-600 transition-colors">Documentación</a></li>
                    <li><a href="#" class="text-corporate-600 hover:text-primary-600 transition-colors">Guías</a></li>
                    <li><a href="#" class="text-corporate-600 hover:text-primary-600 transition-colors">Contacto</a></li>
                    <li><a href="#" class="text-corporate-600 hover:text-primary-600 transition-colors">Estado del Sistema</a></li>
                </ul>
            </div>
        </div>
        
        <div class="border-t border-corporate-200 mt-8 pt-8 text-center">
            <p class="text-corporate-600 text-sm">
                © 2024 Sistema de Evaluación 360°. Todos los derechos reservados.
            </p>
        </div>
    </div>
</footer>

</body>
</html>