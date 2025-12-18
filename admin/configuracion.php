<?php
require_once '../config/database.php';
require_once '../classes/Auth.php';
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

$page_title = 'Configuración - ' . $empresa_defecto['nombre'];
$base_url = '/web/360/';
include '../includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center">
                    <div class="w-16 h-16 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full flex items-center justify-center mr-6">
                        <i class="fas fa-cog text-white text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-corporate-800 mb-2">Configuración</h1>
                        <p class="text-corporate-600">
                            Personaliza tu experiencia en <?= htmlspecialchars($currentEmpresa['nombre']) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Configuration Sections -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            
            <!-- Notifications -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-bell text-blue-600"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-corporate-800">Notificaciones</h2>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between py-3 border-b border-corporate-100">
                        <div>
                            <h3 class="font-medium text-corporate-800">Evaluaciones Nuevas</h3>
                            <p class="text-sm text-corporate-600">Recibir notificación cuando se me asignen evaluaciones</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" checked>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div class="flex items-center justify-between py-3 border-b border-corporate-100">
                        <div>
                            <h3 class="font-medium text-corporate-800">Resultados Disponibles</h3>
                            <p class="text-sm text-corporate-600">Notificar cuando mis resultados estén listos</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" checked>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div class="flex items-center justify-between py-3">
                        <div>
                            <h3 class="font-medium text-corporate-800">Recordatorios</h3>
                            <p class="text-sm text-corporate-600">Recordatorios de evaluaciones pendientes</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Display Preferences -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.1s">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-palette text-green-600"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-corporate-800">Preferencias de Visualización</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Tema</label>
                        <select class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="light">Claro</option>
                            <option value="dark">Oscuro</option>
                            <option value="auto">Automático</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Idioma</label>
                        <select class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="es">Español</option>
                            <option value="en">English</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-corporate-700 mb-2">Elementos por página</label>
                        <select class="w-full px-4 py-3 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="10">10</option>
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Privacy Settings -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.2s">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-shield-alt text-purple-600"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-corporate-800">Privacidad y Seguridad</h2>
                </div>

                <div class="space-y-4">
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="font-medium text-corporate-800">Sesiones Activas</h3>
                            <span class="text-sm text-green-600">1 activa</span>
                        </div>
                        <p class="text-sm text-corporate-600 mb-3">Gestiona dónde está iniciada tu sesión</p>
                        <button class="text-sm bg-red-50 text-red-700 px-3 py-1 rounded hover:bg-red-100 transition-colors">
                            Cerrar otras sesiones
                        </button>
                    </div>

                    <div class="flex items-center justify-between py-3 border-b border-corporate-100">
                        <div>
                            <h3 class="font-medium text-corporate-800">Perfil Público</h3>
                            <p class="text-sm text-corporate-600">Permitir que otros vean mi información básica</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" class="sr-only peer" checked>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Data Export -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.3s">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-download text-orange-600"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-corporate-800">Exportar Datos</h2>
                </div>

                <div class="space-y-4">
                    <p class="text-corporate-600 text-sm">
                        Descarga una copia de tu información y resultados de evaluaciones.
                    </p>

                    <div class="space-y-3">
                        <button class="w-full flex items-center justify-between p-4 border border-corporate-200 rounded-lg hover:bg-corporate-50 transition-colors">
                            <div class="flex items-center">
                                <i class="fas fa-file-pdf text-red-500 mr-3"></i>
                                <div class="text-left">
                                    <h3 class="font-medium text-corporate-800">Mis Evaluaciones (PDF)</h3>
                                    <p class="text-sm text-corporate-600">Resultados de evaluaciones 360°</p>
                                </div>
                            </div>
                            <i class="fas fa-download text-corporate-400"></i>
                        </button>

                        <button class="w-full flex items-center justify-between p-4 border border-corporate-200 rounded-lg hover:bg-corporate-50 transition-colors">
                            <div class="flex items-center">
                                <i class="fas fa-file-csv text-green-500 mr-3"></i>
                                <div class="text-left">
                                    <h3 class="font-medium text-corporate-800">Datos Personales (CSV)</h3>
                                    <p class="text-sm text-corporate-600">Información de perfil y actividad</p>
                                </div>
                            </div>
                            <i class="fas fa-download text-corporate-400"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Help Section -->
        <div class="mt-8 bg-blue-50 rounded-xl p-6 animate-slide-up" style="animation-delay: 0.4s">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-question-circle text-blue-500 text-2xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-blue-900 mb-2">
                        ¿Necesitas ayuda con la configuración?
                    </h3>
                    <div class="text-blue-800 text-sm space-y-2">
                        <p>• <strong>Notificaciones:</strong> Controla qué alertas quieres recibir por email</p>
                        <p>• <strong>Privacidad:</strong> Gestiona quién puede ver tu información</p>
                        <p>• <strong>Exportar:</strong> Descarga tus datos para uso personal o backup</p>
                    </div>
                    <div class="mt-4">
                        <a href="ayuda.php" class="text-blue-600 hover:text-blue-500 font-medium text-sm">
                            Ver más ayuda →
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Save Button -->
        <div class="mt-8 text-center animate-slide-up" style="animation-delay: 0.5s">
            <button class="btn-corporate text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-200">
                <i class="fas fa-save mr-2"></i>
                Guardar Configuración
            </button>
        </div>
    </div>
</div>

<script>
    // Toggle switches functionality
    document.addEventListener('DOMContentLoaded', function() {
        const toggles = document.querySelectorAll('input[type="checkbox"]');
        
        toggles.forEach(toggle => {
            toggle.addEventListener('change', function() {
                // Here you would typically save the setting via AJAX
                console.log('Setting changed:', this.checked);
            });
        });
    });
</script>

</body>
</html>