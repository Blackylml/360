    </main>
    
    <!-- Footer -->
    <footer class="bg-gradient-to-r from-corporate-800 to-corporate-900 text-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Main Footer Content -->
            <div class="py-12">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                    
                    <!-- Company Info -->
                    <div class="md:col-span-2">
                        <div class="flex items-center space-x-3 mb-6">
                            <div class="w-12 h-12 bg-gradient-to-r from-primary-500 to-primary-600 rounded-lg flex items-center justify-center">
                                <i class="fas fa-chart-line text-white text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-2xl font-bold text-white">Evaluación 360°</h3>
                                <p class="text-corporate-300">Sistema Empresarial</p>
                            </div>
                        </div>
                        <p class="text-corporate-300 text-sm leading-relaxed mb-6 max-w-md">
                            Plataforma integral para evaluaciones 360 grados que potencia el desarrollo profesional 
                            y el crecimiento organizacional a través de feedback estructurado y análisis ejecutivo.
                        </p>
                        
                        <!-- Social Links -->
                        <div class="flex space-x-4">
                            <a href="#" class="w-10 h-10 bg-corporate-700 hover:bg-primary-600 rounded-lg flex items-center justify-center transition-colors duration-200">
                                <i class="fab fa-linkedin-in text-white"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-corporate-700 hover:bg-primary-600 rounded-lg flex items-center justify-center transition-colors duration-200">
                                <i class="fab fa-twitter text-white"></i>
                            </a>
                            <a href="#" class="w-10 h-10 bg-corporate-700 hover:bg-primary-600 rounded-lg flex items-center justify-center transition-colors duration-200">
                                <i class="fas fa-envelope text-white"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Quick Links -->
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-6">Acceso Rápido</h4>
                        <ul class="space-y-3">
                            <?php if (isset($auth) && $auth->isLoggedIn()): ?>
                                <li>
                                    <a href="<?= $base_url ?>evaluaciones.php" class="text-corporate-300 hover:text-white transition-colors duration-200 flex items-center">
                                        <i class="fas fa-clipboard-check text-xs mr-2 w-4"></i>
                                        Mis Evaluaciones
                                    </a>
                                </li>
                                <?php if ($auth->isAdmin() || $auth->isSuperAdmin()): ?>
                                    <li>
                                        <a href="<?= $base_url ?>admin/dashboard.php" class="text-corporate-300 hover:text-white transition-colors duration-200 flex items-center">
                                            <i class="fas fa-tachometer-alt text-xs mr-2 w-4"></i>
                                            Dashboard Admin
                                        </a>
                                    </li>
                                    <li>
                                        <a href="<?= $base_url ?>admin/reportes.php" class="text-corporate-300 hover:text-white transition-colors duration-200 flex items-center">
                                            <i class="fas fa-chart-line text-xs mr-2 w-4"></i>
                                            Centro de Reportes
                                        </a>
                                    </li>
                                    <li>
                                        <a href="<?= $base_url ?>admin/crear_evaluacion.php" class="text-corporate-300 hover:text-white transition-colors duration-200 flex items-center">
                                            <i class="fas fa-plus text-xs mr-2 w-4"></i>
                                            Nueva Evaluación
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php else: ?>
                                <li>
                                    <a href="<?= $base_url ?>auth/login.php" class="text-corporate-300 hover:text-white transition-colors duration-200 flex items-center">
                                        <i class="fas fa-sign-in-alt text-xs mr-2 w-4"></i>
                                        Iniciar Sesión
                                    </a>
                                </li>
                                <li>
                                    <a href="<?= $base_url ?>auth/register.php" class="text-corporate-300 hover:text-white transition-colors duration-200 flex items-center">
                                        <i class="fas fa-user-plus text-xs mr-2 w-4"></i>
                                        Registrarse
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li>
                                <a href="<?= $base_url ?>index.php" class="text-corporate-300 hover:text-white transition-colors duration-200 flex items-center">
                                    <i class="fas fa-home text-xs mr-2 w-4"></i>
                                    Inicio
                                </a>
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Features -->
                    <div>
                        <h4 class="text-lg font-semibold text-white mb-6">Características</h4>
                        <ul class="space-y-3">
                            <li class="flex items-start">
                                <i class="fas fa-check text-primary-400 text-xs mr-2 mt-1 w-4"></i>
                                <span class="text-corporate-300 text-sm">Evaluaciones 360° completas</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check text-primary-400 text-xs mr-2 mt-1 w-4"></i>
                                <span class="text-corporate-300 text-sm">Reportes ejecutivos premium</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check text-primary-400 text-xs mr-2 mt-1 w-4"></i>
                                <span class="text-corporate-300 text-sm">Análisis avanzado con gráficas</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check text-primary-400 text-xs mr-2 mt-1 w-4"></i>
                                <span class="text-corporate-300 text-sm">Exportación a PDF profesional</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check text-primary-400 text-xs mr-2 mt-1 w-4"></i>
                                <span class="text-corporate-300 text-sm">Panel administrativo completo</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check text-primary-400 text-xs mr-2 mt-1 w-4"></i>
                                <span class="text-corporate-300 text-sm">Gestión multi-empresa</span>
                            </li>
                        </ul>
                    </div>
                    
                </div>
            </div>
            
            <!-- Bottom Footer -->
            <div class="border-t border-corporate-700 py-6">
                <div class="flex flex-col md:flex-row justify-between items-center">
                    <div class="text-corporate-300 text-sm mb-4 md:mb-0">
                        <p>&copy; <?= date('Y') ?> Sistema de Evaluación 360°. Todos los derechos reservados.</p>
                    </div>
                    
                    <div class="flex items-center space-x-6 text-sm">
                        <div class="flex items-center text-corporate-300">
                            <i class="fas fa-shield-alt mr-2 text-primary-400"></i>
                            <span>Datos Seguros</span>
                        </div>
                        <div class="flex items-center text-corporate-300">
                            <i class="fas fa-lock mr-2 text-primary-400"></i>
                            <span>Confidencial</span>
                        </div>
                        <div class="flex items-center text-corporate-300">
                            <i class="fas fa-chart-line mr-2 text-primary-400"></i>
                            <span>Versión 2.0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Floating Action Button for Mobile -->
        <div class="fixed bottom-6 right-6 md:hidden z-40">
            <?php if (isset($auth) && $auth->isLoggedIn() && ($auth->isAdmin() || $auth->isSuperAdmin())): ?>
                <a href="<?= $base_url ?>admin/crear_evaluacion.php" 
                   class="w-14 h-14 bg-gradient-to-r from-primary-500 to-primary-600 rounded-full shadow-2xl flex items-center justify-center text-white hover:shadow-primary-500/25 hover:scale-110 transition-all duration-200">
                    <i class="fas fa-plus text-xl"></i>
                </a>
            <?php endif; ?>
        </div>
    </footer>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center">
        <div class="bg-white rounded-2xl p-8 flex flex-col items-center">
            <div class="animate-spin rounded-full h-16 w-16 border-4 border-primary-200 border-t-primary-600 mb-4"></div>
            <p class="text-gray-700 font-medium">Procesando...</p>
        </div>
    </div>

    <!-- Back to Top Button -->
    <button id="backToTop" 
            class="fixed bottom-6 left-6 w-12 h-12 bg-corporate-700 hover:bg-primary-600 text-white rounded-full shadow-lg opacity-0 invisible transition-all duration-300 z-30 flex items-center justify-center">
        <i class="fas fa-chevron-up"></i>
    </button>

    <!-- Global JavaScript -->
    <script>
        // Back to Top functionality
        window.addEventListener('scroll', function() {
            const backToTop = document.getElementById('backToTop');
            if (window.pageYOffset > 300) {
                backToTop.classList.remove('opacity-0', 'invisible');
                backToTop.classList.add('opacity-100', 'visible');
            } else {
                backToTop.classList.add('opacity-0', 'invisible');
                backToTop.classList.remove('opacity-100', 'visible');
            }
        });

        document.getElementById('backToTop').addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Loading overlay functions
        function showLoading() {
            const overlay = document.getElementById('loadingOverlay');
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
        }

        function hideLoading() {
            const overlay = document.getElementById('loadingOverlay');
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
        }

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-auto-hide');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(function() {
                        alert.remove();
                    }, 300);
                }, 5000);
            });
        });

        // Enhanced form validation
        function validateForm(formId) {
            const form = document.getElementById(formId);
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;

            inputs.forEach(function(input) {
                if (!input.value.trim()) {
                    input.classList.add('border-red-500');
                    input.classList.remove('border-gray-300');
                    isValid = false;
                } else {
                    input.classList.remove('border-red-500');
                    input.classList.add('border-gray-300');
                }
            });

            return isValid;
        }

        // Smooth animations for cards
        function observeElements() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-fade-in');
                    }
                });
            });

            document.querySelectorAll('.card-hover, .stats-card').forEach((el) => {
                observer.observe(el);
            });
        }

        // Initialize on DOM ready
        document.addEventListener('DOMContentLoaded', function() {
            observeElements();
            
            // Add hover effects to buttons
            document.querySelectorAll('.btn-corporate').forEach(function(btn) {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });

        // Notification system
        function showNotification(message, type = 'info', duration = 3000) {
            const notification = document.createElement('div');
            const colors = {
                success: 'bg-green-600',
                error: 'bg-red-600',
                warning: 'bg-yellow-600',
                info: 'bg-blue-600'
            };
            
            const icons = {
                success: 'fa-check-circle',
                error: 'fa-exclamation-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle'
            };

            notification.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-2xl text-white transform translate-x-full transition-transform duration-300 ${colors[type]}`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${icons[type]} mr-3"></i>
                    <span>${message}</span>
                </div>
            `;

            document.body.appendChild(notification);

            // Slide in
            setTimeout(() => {
                notification.classList.remove('translate-x-full');
            }, 100);

            // Slide out and remove
            setTimeout(() => {
                notification.classList.add('translate-x-full');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, duration);
        }

        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('Error capturado:', e.error);
        });

        // Performance monitoring
        window.addEventListener('load', function() {
            const loadTime = performance.timing.domContentLoadedEventEnd - performance.timing.navigationStart;
            if (loadTime > 3000) {
                console.warn('Página cargó lentamente:', loadTime + 'ms');
            }
        });
    </script>

    <!-- Chart.js Configuration -->
    <script>
        // Global Chart.js defaults
        if (typeof Chart !== 'undefined') {
            Chart.defaults.font.family = "'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
            Chart.defaults.font.size = 12;
            Chart.defaults.color = '#6B7280';
            Chart.defaults.plugins.legend.position = 'bottom';
            Chart.defaults.plugins.legend.labels.usePointStyle = true;
            Chart.defaults.plugins.legend.labels.boxWidth = 6;
            Chart.defaults.plugins.legend.labels.padding = 15;
            Chart.defaults.elements.arc.borderWidth = 0;
            Chart.defaults.elements.line.borderWidth = 3;
            Chart.defaults.elements.point.radius = 4;
            Chart.defaults.elements.point.hoverRadius = 6;
            Chart.defaults.scales.linear.grid.color = '#F3F4F6';
            Chart.defaults.scales.linear.ticks.color = '#9CA3AF';
        }
    </script>

</body>
</html>