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

$page_title = 'Ayuda - ' . $empresa_defecto['nombre'];
$base_url = '/web/360/';
include 'includes/header_auth.php';
?>

<div class="min-h-screen bg-gradient-to-br from-corporate-50 to-corporate-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Header -->
        <div class="mb-8 animate-fade-in">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center">
                    <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full flex items-center justify-center mr-6">
                        <i class="fas fa-question-circle text-white text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-corporate-800 mb-2">Centro de Ayuda</h1>
                        <p class="text-corporate-600">
                            Encuentra respuestas y guías para usar el sistema de evaluación 360°
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Search -->
        <div class="mb-8 animate-slide-up">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="max-w-2xl mx-auto">
                    <h2 class="text-xl font-semibold text-corporate-800 mb-4 text-center">¿En qué podemos ayudarte?</h2>
                    <div class="relative">
                        <input type="text" placeholder="Buscar en la ayuda..." 
                               class="w-full px-4 py-3 pl-12 border border-corporate-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                        <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-corporate-400"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQ Categories -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
            
            <!-- Getting Started -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-play text-green-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-corporate-800 mb-3">Primeros Pasos</h3>
                <p class="text-corporate-600 text-sm mb-4">Aprende lo básico sobre el sistema de evaluación 360°</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        ¿Qué es una evaluación 360°?
                    </a></li>
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Cómo registrar mi cuenta
                    </a></li>
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Configurar mi perfil
                    </a></li>
                </ul>
            </div>

            <!-- Evaluations -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: 0.1s">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-clipboard-list text-blue-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-corporate-800 mb-3">Evaluaciones</h3>
                <p class="text-corporate-600 text-sm mb-4">Todo sobre completar y gestionar evaluaciones</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Cómo responder una evaluación
                    </a></li>
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Ver mis evaluaciones pendientes
                    </a></li>
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Tipos de evaluadores
                    </a></li>
                </ul>
            </div>

            <!-- Results -->
            <div class="bg-white rounded-xl shadow-lg p-6 card-hover animate-slide-up" style="animation-delay: 0.2s">
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mb-4">
                    <i class="fas fa-chart-bar text-purple-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-corporate-800 mb-3">Resultados</h3>
                <p class="text-corporate-600 text-sm mb-4">Comprende e interpreta tus resultados</p>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Interpretar las gráficas
                    </a></li>
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Análisis de brecha de percepción
                    </a></li>
                    <li><a href="#" class="text-primary-600 hover:text-primary-500 flex items-center">
                        <i class="fas fa-chevron-right mr-2 text-xs"></i>
                        Plan de desarrollo personal
                    </a></li>
                </ul>
            </div>
        </div>

        <!-- Frequently Asked Questions -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8 animate-slide-up" style="animation-delay: 0.3s">
            <h2 class="text-2xl font-bold text-corporate-800 mb-6">
                <i class="fas fa-comments mr-3 text-primary-500"></i>
                Preguntas Frecuentes
            </h2>

            <div class="space-y-4">
                <!-- FAQ Item -->
                <div class="border border-corporate-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-corporate-50 transition-colors" onclick="toggleFAQ(1)">
                        <h3 class="font-medium text-corporate-800">¿Cuánto tiempo tengo para completar una evaluación?</h3>
                        <i class="fas fa-chevron-down text-corporate-400 transform transition-transform" id="icon-1"></i>
                    </button>
                    <div class="px-6 pb-4 hidden" id="answer-1">
                        <p class="text-corporate-600 text-sm">
                            El tiempo para completar una evaluación depende de la configuración establecida por tu empresa. 
                            Generalmente tienes entre 7-14 días desde que recibiste la notificación. Puedes ver la fecha límite 
                            en tu dashboard de evaluaciones pendientes.
                        </p>
                    </div>
                </div>

                <!-- FAQ Item -->
                <div class="border border-corporate-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-corporate-50 transition-colors" onclick="toggleFAQ(2)">
                        <h3 class="font-medium text-corporate-800">¿Pueden otros ver mis respuestas individuales?</h3>
                        <i class="fas fa-chevron-down text-corporate-400 transform transition-transform" id="icon-2"></i>
                    </button>
                    <div class="px-6 pb-4 hidden" id="answer-2">
                        <p class="text-corporate-600 text-sm">
                            No, tus respuestas individuales son completamente confidenciales. Solo se muestran promedios 
                            y análisis agregados. Nadie puede ver qué calificación específica diste a cada pregunta. 
                            Los resultados se presentan de manera que protegen la privacidad de todos los evaluadores.
                        </p>
                    </div>
                </div>

                <!-- FAQ Item -->
                <div class="border border-corporate-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-corporate-50 transition-colors" onclick="toggleFAQ(3)">
                        <h3 class="font-medium text-corporate-800">¿Qué significa el "análisis de brecha de percepción"?</h3>
                        <i class="fas fa-chevron-down text-corporate-400 transform transition-transform" id="icon-3"></i>
                    </button>
                    <div class="px-6 pb-4 hidden" id="answer-3">
                        <p class="text-corporate-600 text-sm">
                            El análisis de brecha muestra la diferencia entre cómo te ves a ti mismo (autoevaluación) 
                            versus cómo te ven otros (jefes, compañeros, subordinados). Una brecha positiva significa 
                            que otros te califican mejor de lo que tú mismo te calificas. Una brecha negativa indica 
                            que tu autopercepción es más alta que la percepción externa.
                        </p>
                    </div>
                </div>

                <!-- FAQ Item -->  
                <div class="border border-corporate-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-corporate-50 transition-colors" onclick="toggleFAQ(4)">
                        <h3 class="font-medium text-corporate-800">¿Puedo cambiar mis respuestas después de enviar?</h3>
                        <i class="fas fa-chevron-down text-corporate-400 transform transition-transform" id="icon-4"></i>
                    </button>
                    <div class="px-6 pb-4 hidden" id="answer-4">
                        <p class="text-corporate-600 text-sm">
                            No, una vez que envías una evaluación, las respuestas quedan registradas y no se pueden modificar. 
                            Esto garantiza la integridad del proceso. Te recomendamos revisar cuidadosamente tus respuestas 
                            antes de hacer clic en "Enviar Evaluación".
                        </p>
                    </div>
                </div>

                <!-- FAQ Item -->
                <div class="border border-corporate-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-corporate-50 transition-colors" onclick="toggleFAQ(5)">
                        <h3 class="font-medium text-corporate-800">¿Cómo se usan mis resultados de evaluación?</h3>
                        <i class="fas fa-chevron-down text-corporate-400 transform transition-transform" id="icon-5"></i>
                    </button>
                    <div class="px-6 pb-4 hidden" id="answer-5">
                        <p class="text-corporate-600 text-sm">
                            Los resultados se utilizan principalmente para tu desarrollo profesional. Te ayudan a identificar 
                            fortalezas y áreas de mejora. Tu supervisor puede usarlos para conversaciones de desarrollo y 
                            planificación de carrera. Los resultados NO se usan para decisiones disciplinarias, sino como 
                            herramienta de crecimiento y feedback constructivo.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Support -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Contact Card -->
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl shadow-lg p-6 text-white animate-slide-up" style="animation-delay: 0.4s">
                <div class="flex items-center mb-4">
                    <i class="fas fa-headset text-2xl mr-4"></i>
                    <h3 class="text-xl font-semibold">¿Necesitas más ayuda?</h3>
                </div>
                <p class="mb-6 text-blue-100">
                    Si no encontraste la respuesta que buscas, nuestro equipo de soporte está aquí para ayudarte.
                </p>
                <div class="space-y-3">
                    <a href="mailto:soporte@evaluacion360.com" class="flex items-center text-blue-100 hover:text-white transition-colors">
                        <i class="fas fa-envelope mr-3"></i>
                        soporte@evaluacion360.com
                    </a>
                    <a href="tel:+1234567890" class="flex items-center text-blue-100 hover:text-white transition-colors">
                        <i class="fas fa-phone mr-3"></i>
                        +1 (234) 567-8900
                    </a>
                </div>
            </div>

            <!-- Resources Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 animate-slide-up" style="animation-delay: 0.5s">
                <div class="flex items-center mb-4">
                    <i class="fas fa-book text-2xl mr-4 text-green-500"></i>
                    <h3 class="text-xl font-semibold text-corporate-800">Recursos Adicionales</h3>
                </div>
                <div class="space-y-3">
                    <a href="#" class="block p-3 border border-corporate-200 rounded-lg hover:bg-corporate-50 transition-colors">
                        <div class="flex items-center">
                            <i class="fas fa-file-pdf text-red-500 mr-3"></i>
                            <div>
                                <h4 class="font-medium text-corporate-800">Guía del Usuario (PDF)</h4>
                                <p class="text-sm text-corporate-600">Manual completo del sistema</p>
                            </div>
                        </div>
                    </a>
                    
                    <a href="#" class="block p-3 border border-corporate-200 rounded-lg hover:bg-corporate-50 transition-colors">
                        <div class="flex items-center">
                            <i class="fas fa-play-circle text-blue-500 mr-3"></i>
                            <div>
                                <h4 class="font-medium text-corporate-800">Videos Tutoriales</h4>
                                <p class="text-sm text-corporate-600">Aprende con ejemplos visuales</p>
                            </div>
                        </div>
                    </a>
                    
                    <a href="#" class="block p-3 border border-corporate-200 rounded-lg hover:bg-corporate-50 transition-colors">
                        <div class="flex items-center">
                            <i class="fas fa-comments text-purple-500 mr-3"></i>
                            <div>
                                <h4 class="font-medium text-corporate-800">Foro de la Comunidad</h4>
                                <p class="text-sm text-corporate-600">Conecta con otros usuarios</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleFAQ(id) {
        const answer = document.getElementById(`answer-${id}`);
        const icon = document.getElementById(`icon-${id}`);
        
        if (answer.classList.contains('hidden')) {
            answer.classList.remove('hidden');
            icon.classList.add('rotate-180');
        } else {
            answer.classList.add('hidden');
            icon.classList.remove('rotate-180');
        }
    }

    // Search functionality
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.querySelector('input[type="text"]');
        
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const searchTerm = this.value.toLowerCase();
                // Here you would implement actual search functionality
                console.log('Searching for:', searchTerm);
            }
        });
    });
</script>

</body>
</html>