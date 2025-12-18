<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth {
    private $conn;
    private $table = 'usuarios';
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Obtiene la empresa por defecto del sistema (primera empresa activa)
     * @return array|false Datos de la empresa o false si no hay empresas
     */
    public function obtenerEmpresaDefecto() {
        $query = 'SELECT id, nombre FROM empresas WHERE activo = 1 ORDER BY id ASC LIMIT 1';
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $empresa = $stmt->fetch(PDO::FETCH_ASSOC);
            return $empresa ?: false;
        } catch (PDOException $e) {
            error_log("Error en obtenerEmpresaDefecto: " . $e->getMessage());
            return false;
        }
    }

    // --- TUS MÉTODOS EXISTENTES (SIN CAMBIOS) ---
    public function registro($email, $password, $nombre_completo, $empleado_id = null) {
        // Verificar que el email no exista
        $query = "SELECT id FROM " . $this->table . " WHERE email = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'El email ya está registrado'];
        }
        
        // Obtener empresa por defecto
        $empresa_defecto = $this->obtenerEmpresaDefecto();
        if (!$empresa_defecto) {
            return ['success' => false, 'message' => 'No hay empresas configuradas en el sistema'];
        }
        
        $empresa_id = $empresa_defecto['id'];
        
        // Obtener datos del empleado si se proporciona
        if ($empleado_id) {
            $query = "SELECT id, usuario_id FROM empleados WHERE id = ? AND empresa_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$empleado_id, $empresa_id]);
            $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$empleado) {
                return ['success' => false, 'message' => 'Empleado no encontrado'];
            }
            
            if ($empleado['usuario_id']) {
                return ['success' => false, 'message' => 'Este empleado ya tiene una cuenta asociada'];
            }
        }
        
        // Crear usuario
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $this->conn->beginTransaction();
        
        try {
            $query = "INSERT INTO " . $this->table . " (email, password, nombre_completo, rol, empresa_id) VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            // El rol es 'admin' si no se asocia un empleado, 'empleado' si sí se asocia.
            $rol = $empleado_id ? 'empleado' : 'admin';
            $stmt->execute([$email, $password_hash, $nombre_completo, $rol, $empresa_id]);
            
            $usuario_id = $this->conn->lastInsertId();
            
            // Vincular con empleado si aplica
            if ($empleado_id) {
                $query = "UPDATE empleados SET usuario_id = ? WHERE id = ?";
                $stmt = $this->conn->prepare($query);
                $stmt->execute([$usuario_id, $empleado_id]);
            }
            
            $this->conn->commit();
            return ['success' => true, 'message' => 'Usuario registrado correctamente'];
            
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Error al registrar usuario: ' . $e->getMessage()];
        }
    }
    
    public function login($email, $password) {
        $query = "SELECT u.*, e.id as empleado_id, e.nombre, e.puesto, e.departamento, e.num_ficha, 
                         emp.nombre as empresa_nombre, emp.id as user_empresa_id
                  FROM " . $this->table . " u 
                  LEFT JOIN empleados e ON u.id = e.usuario_id 
                  LEFT JOIN empresas emp ON (e.empresa_id = emp.id OR u.empresa_id = emp.id)
                  WHERE u.email = ? AND u.activo = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Actualizar último acceso
            $query = "UPDATE " . $this->table . " SET ultimo_acceso = NOW() WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$user['id']]);
            
            // Crear sesión
            $this->crearSesion($user);
            
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'message' => 'Credenciales incorrectas'];
    }
    
    private function crearSesion($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_rol'] = $user['rol'];
        $_SESSION['user_nombre'] = $user['nombre_completo'] ?: $user['nombre'];
        $_SESSION['user_empresa_id'] = $user['empresa_id'] ?: $user['user_empresa_id'];
        $_SESSION['empleado_id'] = $user['empleado_id'];
        $_SESSION['empleado_data'] = [
            'id' => $user['empleado_id'],
            'nombre' => $user['nombre'],
            'puesto' => $user['puesto'],
            'departamento' => $user['departamento'],
            'num_ficha' => $user['num_ficha'],
            'empresa' => $user['empresa_nombre']
        ];
        
        // Registrar sesión en base de datos
        $session_id = session_id();
        $query = "INSERT INTO sesiones (id, usuario_id, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?) 
                  ON DUPLICATE KEY UPDATE 
                  ip_address = VALUES(ip_address), 
                  user_agent = VALUES(user_agent), 
                  last_activity = NOW()";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            $session_id,
            $user['id'],
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    public function logout() {
        $session_id = session_id();
        
        // Eliminar sesión de base de datos
        $query = "DELETE FROM sesiones WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$session_id]);
        
        // Limpiar sesión PHP
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        return isset($_SESSION['user_rol']) && $_SESSION['user_rol'] === 'admin';
    }
    
    public function isSuperAdmin() {
        return isset($_SESSION['user_rol']) && $_SESSION['user_rol'] === 'superadmin';
    }
    
    public function canManageCompany($empresa_id = null) {
        if ($this->isSuperAdmin()) {
            return true; // Super admin puede gestionar cualquier empresa
        }
        
        if ($this->isAdmin()) {
            // Admin solo puede gestionar su propia empresa
            return $empresa_id === null || $_SESSION['user_empresa_id'] == $empresa_id;
        }
        
        return false;
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: /web/360/auth/login.php');
            exit;
        }
    }
    
    public function requireAdmin() {
        $this->requireLogin();
        if (!$this->isAdmin() && !$this->isSuperAdmin()) {
            header('Location: /web/360/dashboard.php');
            exit;
        }
    }
    
    public function requireSuperAdmin() {
        $this->requireLogin();
        if (!$this->isSuperAdmin()) {
            header('Location: /web/360/dashboard.php');
            exit;
        }
    }
    
    public function requireCompanyAccess($empresa_id = null) {
        $this->requireLogin();
        if (!$this->canManageCompany($empresa_id)) {
            header('Location: /web/360/dashboard.php');
            exit;
        }
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'email' => $_SESSION['user_email'],
            'rol' => $_SESSION['user_rol'],
            'nombre' => $_SESSION['user_nombre'],
            'empresa_id' => $_SESSION['user_empresa_id'] ?? null,
            'empleado_id' => $_SESSION['empleado_id'] ?? null,
            'empleado_data' => $_SESSION['empleado_data'] ?? null
        ];
    }
    
    public function obtenerEmpleadosSinUsuario() {
        // Solo obtener empleados de la empresa por defecto
        $empresa_defecto = $this->obtenerEmpresaDefecto();
        if (!$empresa_defecto) {
            return [];
        }
        
        $query = "SELECT e.id, e.nombre, e.puesto, e.departamento, e.num_ficha, emp.nombre as empresa_nombre
                  FROM empleados e 
                  JOIN empresas emp ON e.empresa_id = emp.id
                  WHERE e.usuario_id IS NULL AND e.activo = 1 AND e.empresa_id = ?
                  ORDER BY e.nombre";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$empresa_defecto['id']]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function crearAdmin($email, $password, $nombre_completo) {
        if (!$this->isSuperAdmin()) {
            return ['success' => false, 'message' => 'No tienes permisos para crear administradores'];
        }
        
        return $this->registro($email, $password, $nombre_completo, null);
    }
}
