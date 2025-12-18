<?php

// --- INICIO DE LA CORRECCIÓN ---

// 1. Definir la URL base para que todos los enlaces funcionen.
// Ajusta esto si tu proyecto está en otra carpeta.
$base_url = '/web/360/';

// 2. Usar rutas absolutas para encontrar siempre los archivos de configuración y clases.
// Esto soluciona el error "Failed to open stream".
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/classes/Auth.php';

// 3. Crear una instancia de Auth para que el menú de navegación funcione.
$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// --- FIN DE LA CORRECCIÓN ---
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Evaluación 360° - Sistema Empresarial' ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50: '#eff6ff', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a' },
                        corporate: { 50: '#f8fafc', 100: '#f1f5f9', 200: '#e2e8f0', 300: '#cbd5e1', 400: '#94a3b8', 500: '#64748b', 600: '#475569', 700: '#334155', 800: '#1e293b', 900: '#0f172a' }
                    },
                    animation: { 'fade-in': 'fadeIn 0.5s ease-in-out', 'slide-up': 'slideUp 0.3s ease-out', 'pulse-soft': 'pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite' },
                    keyframes: {
                        fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
                        slideUp: { '0%': { transform: 'translateY(10px)', opacity: '0' }, '100%': { transform: 'translateY(0)', opacity: '1' } }
                    }
                }
            }
        }
    </script>
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom Styles -->
    <style>
        .glass-effect { background: rgba(255, 255, 255, 0.25); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.18); }
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .corporate-gradient { background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #06b6d4 100%); }
        .card-hover { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
        .btn-corporate { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); transition: all 0.3s ease; position: relative; overflow: hidden; }
        .btn-corporate:hover { background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); transform: translateY(-1px); box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4); }
        .btn-corporate::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); transition: left 0.5s; }
        .btn-corporate:hover::before { left: 100%; }
        .nav-link { position: relative; overflow: hidden; }
        .nav-link::after { content: ''; position: absolute; bottom: 0; left: 0; width: 0; height: 2px; background: #3b82f6; transition: width 0.3s ease; }
        .nav-link:hover::after { width: 100%; }
        .input-focus { transition: all 0.3s ease; }
        .input-focus:focus { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); border-color: #3b82f6; }
        .notification-dot { animation: pulse 2s infinite; }
        @keyframes shimmer { 0% { background-position: -200% 0; } 100% { background-position: 200% 0; } }
        .shimmer { background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%); background-size: 200% 100%; animation: shimmer 1.5s infinite; }
    </style>
    
    <meta name="description" content="Sistema integral de evaluación 360 grados - Potencia el desarrollo de tu equipo">
    <meta name="keywords" content="evaluación 360, feedback, desarrollo profesional, recursos humanos">
    <meta name="author" content="Sistema Evaluación 360°">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzIiIGhlaWdodD0iMzIiIHZpZXdCb3g9IjAgMCAzMiAzMiIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMTYiIGN5PSIxNiIgcj0iMTYiIGZpbGw9IiMzYjgyZjYiLz4KPHN2ZyB4PSI4IiB5PSI4IiB3aWR0aD0iMTYiIGhlaWdodD0iMTYiIGZpbGw9IndoaXRlIj4KPHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPgo8cGF0aCBkPSJNMTIgMkM2LjQ4IDIgMiA2LjQ4IDIgMTJzNC40OCAxMCAxMCAxMCAxMC00LjQ4IDEwLTEwUzE3LjUyIDIgMTIgMnptLTIgMTVsLTUtNSAxLjQxLTEuNDFMMTAgMTQuMTdsNy41OS03LjU5TDE5IDhsLTkgOXoiLz4KPC9zdmc+Cjwvc3ZnPgo8L3N2Zz4K">
</head>
<body class="bg-gradient-to-br from-corporate-50 to-corporate-100 min-h-screen">
    
    <!-- Navigation -->
    <nav class="bg-white shadow-lg border-b border-corporate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="<?= $base_url ?>index.php" class="flex items-center space-x-3 group">
                        <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-primary-600 rounded-lg flex items-center justify-center transform group-hover:scale-105 transition-transform duration-200">
                            <i class="fas fa-chart-line text-white text-lg"></i>
                        </div>
                        <div>
                            <h1 class="text-xl font-bold text-corporate-800 group-hover:text-primary-600 transition-colors">
                                Evaluación 360°
                            </h1>
                            <p class="text-xs text-corporate-500">Sistema Empresarial</p>
                        </div>
                    </a>
                </div>
                
                <!-- Navigation Links -->
                <div class="hidden md:flex items-center space-x-8">
                    <?php if ($auth->isLoggedIn()): ?>
                        <?php $currentUser = $auth->getCurrentUser(); ?>
                        
                        <!-- Admin Links -->
                        <?php if ($auth->isAdmin() || $auth->isSuperAdmin()): ?>
                            <div class="relative group">
                                <button class="nav-link flex items-center space-x-1 text-corporate-600 hover:text-primary-600 px-3 py-2 text-sm font-medium transition-colors">
                                    <i class="fas fa-cog text-sm"></i>
                                    <span><?= $auth->isSuperAdmin() ? 'Super Admin' : 'Administración' ?></span>
                                    <i class="fas fa-chevron-down text-xs ml-1 transform group-hover:rotate-180 transition-transform"></i>
                                </button>
                                
                                <div class="absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-xl border border-corporate-200 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform translate-y-2 group-hover:translate-y-0">
                                    <div class="py-2">
                                        <?php if ($auth->isSuperAdmin()): ?>
                                            <a href="<?= $base_url ?>admin/super-dashboard.php" class="flex items-center px-4 py-2 text-sm text-corporate-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                                <i class="fas fa-crown w-4 mr-3"></i>
                                                Super Dashboard
                                            </a>
                                            <div class="border-t border-corporate-200 my-1"></div>
                                        <?php endif; ?>
                                        
                                        <a href="<?= $base_url ?>admin/dashboard.php" class="flex items-center px-4 py-2 text-sm text-corporate-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                            <i class="fas fa-tachometer-alt w-4 mr-3"></i>
                                            Dashboard Admin
                                        </a>
                                        
                                   
                                        
                                        <a href="<?= $base_url ?>admin/empleados.php" class="flex items-center px-4 py-2 text-sm text-corporate-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                            <i class="fas fa-users w-4 mr-3"></i>
                                            Empleados<?= $auth->isSuperAdmin() ? '' : ' de mi Empresa' ?>
                                        </a>
                                        <div class="border-t border-corporate-200 my-1"></div>
                                        <a href="<?= $base_url ?>admin/evaluaciones.php" class="flex items-center px-4 py-2 text-sm text-corporate-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                            <i class="fas fa-clipboard-list w-4 mr-3"></i>
                                            Gestión de Evaluaciones
                                        </a>
                                        <a href="<?= $base_url ?>admin/crear_evaluacion.php" class="flex items-center px-4 py-2 text-sm text-corporate-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                            <i class="fas fa-plus w-4 mr-3"></i>
                                            Nueva Evaluación
                                        </a>
                                        <a href="<?= $base_url ?>admin/resultados.php" class="flex items-center px-4 py-2 text-sm text-corporate-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                            <i class="fas fa-chart-bar w-4 mr-3"></i>
                                            Ver Resultados
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- User Links -->
                        <a href="<?= $base_url ?>evaluaciones.php" class="nav-link text-corporate-600 hover:text-primary-600 px-3 py-2 text-sm font-medium transition-colors">
                            <i class="fas fa-clipboard-check mr-2"></i>
                            Mis Evaluaciones
                        </a>
                        
                        <!-- User Menu -->
                        <div class="relative group">
                            <button class="flex items-center space-x-3 text-corporate-700 hover:text-primary-600 transition-colors">
                                <div class="w-8 h-8 bg-gradient-to-r from-primary-500 to-primary-600 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-medium">
                                        <?= strtoupper(substr($currentUser['nombre'], 0, 1)) ?>
                                    </span>
                                </div>
                                <div class="hidden lg:block text-left">
                                    <p class="text-sm font-medium"><?= $currentUser['nombre'] ?></p>
                                    <p class="text-xs text-corporate-500">
                                        <?= $currentUser['rol'] === 'superadmin' ? 'Super Admin' : ucfirst($currentUser['rol']) ?>
                                    </p>
                                </div>
                                <i class="fas fa-chevron-down text-xs transform group-hover:rotate-180 transition-transform"></i>
                            </button>
                            
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl border border-corporate-200 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform translate-y-2 group-hover:translate-y-0">
                                <div class="py-2">
                                    <a href="<?= $base_url ?>profile.php" class="flex items-center px-4 py-2 text-sm text-corporate-700 hover:bg-primary-50 hover:text-primary-700 transition-colors">
                                        <i class="fas fa-user w-4 mr-3"></i>
                                        Mi Perfil
                                    </a>
                                    <div class="border-t border-corporate-200 my-1"></div>
                                    <a href="<?= $base_url ?>auth/logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                        <i class="fas fa-sign-out-alt w-4 mr-3"></i>
                                        Cerrar Sesión
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                    <?php else: ?>
                        <!-- Guest Links -->
                        <a href="<?= $base_url ?>auth/login.php" class="nav-link text-corporate-600 hover:text-primary-600 px-3 py-2 text-sm font-medium transition-colors">
                            Iniciar Sesión
                        </a>
                        <a href="<?= $base_url ?>auth/register.php" class="bg-gradient-to-r from-primary-500 to-primary-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:from-primary-600 hover:to-primary-700 transform hover:scale-105 transition-all duration-200 shadow-lg hover:shadow-xl">
                            Registrarse
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Mobile menu button -->
                <div class="md:hidden">
                    <button type="button" class="text-corporate-600 hover:text-primary-600 focus:outline-none focus:text-primary-600 transition-colors" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Mobile menu -->
        <div id="mobile-menu" class="md:hidden hidden bg-white border-t border-corporate-200">
            <div class="px-2 pt-2 pb-3 space-y-1">
                <?php if (isset($auth) && $auth->isLoggedIn()): ?>
                    <a href="<?= $base_url ?>evaluaciones.php" class="block px-3 py-2 text-base font-medium text-corporate-700 hover:text-primary-600 hover:bg-primary-50 rounded-md transition-colors">
                        <i class="fas fa-clipboard-check mr-2"></i>
                        Mis Evaluaciones
                    </a>
                    <?php if ($auth->isAdmin()): ?>
                        <a href="<?= $base_url ?>admin/empresas.php" class="block px-3 py-2 text-base font-medium text-corporate-700 hover:text-primary-600 hover:bg-primary-50 rounded-md transition-colors">
                            <i class="fas fa-building mr-2"></i>
                            Empresas
                        </a>
                        <a href="<?= $base_url ?>admin/evaluaciones.php" class="block px-3 py-2 text-base font-medium text-corporate-700 hover:text-primary-600 hover:bg-primary-50 rounded-md transition-colors">
                            <i class="fas fa-clipboard-list mr-2"></i>
                            Evaluaciones
                        </a>
                    <?php endif; ?>
                    <a href="<?= $base_url ?>auth/logout.php" class="block px-3 py-2 text-base font-medium text-red-600 hover:bg-red-50 rounded-md transition-colors">
                        <i class="fas fa-sign-out-alt mr-2"></i>
                        Cerrar Sesión
                    </a>
                <?php else: ?>
                    <a href="<?= $base_url ?>auth/login.php" class="block px-3 py-2 text-base font-medium text-corporate-700 hover:text-primary-600 hover:bg-primary-50 rounded-md transition-colors">
                        Iniciar Sesión
                    </a>
                    <a href="<?= $base_url ?>auth/register.php" class="block px-3 py-2 text-base font-medium text-primary-600 hover:bg-primary-50 rounded-md transition-colors">
                        Registrarse
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <!-- Main Content Container -->
    <main class="flex-1">
    
    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('mobile-menu');
            const button = event.target.closest('button');
            
            if (!button && !menu.contains(event.target)) {
                menu.classList.add('hidden');
            }
        });
    </script>
