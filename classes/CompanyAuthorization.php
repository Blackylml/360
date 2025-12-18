<?php

class CompanyAuthorization {
    private $auth;
    private $tenantManager;
    
    public function __construct($auth, $tenantManager) {
        $this->auth = $auth;
        $this->tenantManager = $tenantManager;
    }
    
    /**
     * Verifica si el usuario puede acceder a los datos de una empresa específica
     */
    public function canAccessCompany($empresa_id) {
        $currentUser = $this->auth->getCurrentUser();
        
        if (!$currentUser) {
            return false;
        }
        
        // Super admin puede acceder a cualquier empresa
        if ($this->auth->isSuperAdmin()) {
            return true;
        }
        
        // Admin solo puede acceder a su empresa asignada
        if ($this->auth->isAdmin()) {
            return $currentUser['empresa_id'] == $empresa_id;
        }
        
        // Empleado solo puede acceder a su empresa
        if ($currentUser['empleado_data']) {
            return $currentUser['empleado_data']['empresa_id'] == $empresa_id;
        }
        
        return false;
    }
    
    /**
     * Verifica si el usuario puede gestionar empleados
     */
    public function canManageEmployees($empresa_id = null) {
        if (!$this->auth->isLoggedIn()) {
            return false;
        }
        
        // Super admin puede gestionar empleados de cualquier empresa
        if ($this->auth->isSuperAdmin()) {
            return true;
        }
        
        // Admin puede gestionar empleados solo de su empresa
        if ($this->auth->isAdmin()) {
            $currentUser = $this->auth->getCurrentUser();
            return $empresa_id === null || $currentUser['empresa_id'] == $empresa_id;
        }
        
        return false;
    }
    
    /**
     * Verifica si el usuario puede crear evaluaciones
     */
    public function canCreateEvaluations($empresa_id = null) {
        return $this->canManageEmployees($empresa_id);
    }
    
    /**
     * Verifica si el usuario puede ver todos los resultados
     */
    public function canViewAllResults($empresa_id = null) {
        return $this->canManageEmployees($empresa_id);
    }
    
    /**
     * Filtra una consulta SQL para mostrar solo datos de empresas permitidas
     */
    public function addCompanyFilter($query, $alias = 'e', $param_name = 'empresa_id') {
        $currentUser = $this->auth->getCurrentUser();
        
        // Super admin ve todo
        if ($this->auth->isSuperAdmin()) {
            return ['query' => $query, 'params' => []];
        }
        
        // Admin ve solo su empresa
        if ($this->auth->isAdmin() && $currentUser['empresa_id']) {
            // Verificar si la consulta ya tiene WHERE, si no agregarlo
            if (stripos($query, 'WHERE') === false) {
                $query .= " WHERE {$alias}.{$param_name} = ?";
            } else {
                $query .= " AND {$alias}.{$param_name} = ?";
            }
            return [
                'query' => $query, 
                'params' => [$currentUser['empresa_id']]
            ];
        }
        
        // Empleado ve solo su empresa
        if ($currentUser['empleado_data'] && isset($currentUser['empleado_data']['empresa_id'])) {
            if (stripos($query, 'WHERE') === false) {
                $query .= " WHERE {$alias}.{$param_name} = ?";
            } else {
                $query .= " AND {$alias}.{$param_name} = ?";
            }
            return [
                'query' => $query, 
                'params' => [$currentUser['empleado_data']['empresa_id']]
            ];
        }
        
        // Si no tiene empresa asignada, no ve nada
        if (stripos($query, 'WHERE') === false) {
            $query .= " WHERE 1 = 0";
        } else {
            $query .= " AND 1 = 0";
        }
        return ['query' => $query, 'params' => []];
    }
    
    /**
     * Obtiene las empresas que el usuario puede gestionar
     */
    public function getManageableCompanies($db) {
        $currentUser = $this->auth->getCurrentUser();
        
        // Super admin ve todas las empresas
        if ($this->auth->isSuperAdmin()) {
            $query = "SELECT id, nombre, slug, descripcion FROM empresas WHERE activo = 1 ORDER BY nombre";
            $stmt = $db->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Admin ve solo su empresa
        if ($this->auth->isAdmin() && $currentUser['empresa_id']) {
            $query = "SELECT id, nombre, slug, descripcion FROM empresas WHERE id = ? AND activo = 1";
            $stmt = $db->prepare($query);
            $stmt->execute([$currentUser['empresa_id']]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return [];
    }
    
    /**
     * Middleware para verificar acceso a empresa en requests
     */
    public function requireCompanyAccess($empresa_id) {
        if (!$this->canAccessCompany($empresa_id)) {
            http_response_code(403);
            die(json_encode(['error' => 'No tienes permisos para acceder a esta empresa']));
        }
    }
    
    /**
     * Middleware para verificar permisos de gestión
     */
    public function requireManagementAccess($empresa_id = null) {
        if (!$this->canManageEmployees($empresa_id)) {
            http_response_code(403);
            die(json_encode(['error' => 'No tienes permisos de gestión']));
        }
    }
    
    /**
     * Obtiene el dashboard correcto según el rol del usuario
     */
    public function getDashboardUrl() {
        if ($this->auth->isSuperAdmin()) {
            return '/web/360/admin/super-dashboard.php';
        } elseif ($this->auth->isAdmin()) {
            return '/web/360/admin/dashboard.php';
        } else {
            return '/web/360/dashboard.php';
        }
    }
    
    /**
     * Verifica si el usuario puede crear administradores de empresa
     */
    public function canCreateCompanyAdmins() {
        return $this->auth->isSuperAdmin();
    }
}