<?php
class TenantManager {
    private $conn;
    private $current_empresa_id;
    private $current_empresa;
    
    public function __construct($db) {
        $this->conn = $db;
        $this->detectCurrentTenant();
    }
    
    private function detectCurrentTenant() {
        // Método 1: Por subdominio (empresa1.localhost)
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $subdomain = explode('.', $host)[0];
        
        if ($subdomain !== '127.0.0.1' && $subdomain !== '127' && !filter_var($subdomain, FILTER_VALIDATE_IP)) {
            $this->setTenantBySlug($subdomain);
            return;
        }
        
        // Método 2: Por parámetro en URL (/web/360/empresa1/)
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (preg_match('/\/web\/360\/([^\/]+)\//', $uri, $matches)) {
            $this->setTenantBySlug($matches[1]);
            return;
        }
        
        // Método 3: Por sesión (empresa seleccionada previamente)
        if (isset($_SESSION['empresa_id'])) {
            $this->setTenantById($_SESSION['empresa_id']);
            return;
        }
        
        // Método 4: Por parámetro GET (para testing)
        if (isset($_GET['empresa'])) {
            $this->setTenantBySlug($_GET['empresa']);
            return;
        }
        
        // Por defecto, usar la primera empresa activa
        $this->setDefaultTenant();
    }
    
    private function setTenantBySlug($slug) {
        $query = "SELECT * FROM empresas WHERE slug = ? AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$slug]);
        $empresa = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($empresa) {
            $this->current_empresa_id = $empresa['id'];
            $this->current_empresa = $empresa;
            $_SESSION['empresa_id'] = $empresa['id'];
        } else {
            $this->setDefaultTenant();
        }
    }
    
    private function setTenantById($empresa_id) {
        $query = "SELECT * FROM empresas WHERE id = ? AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$empresa_id]);
        $empresa = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($empresa) {
            $this->current_empresa_id = $empresa['id'];
            $this->current_empresa = $empresa;
            $_SESSION['empresa_id'] = $empresa['id'];
        } else {
            $this->setDefaultTenant();
        }
    }
    
    private function setDefaultTenant() {
        $query = "SELECT * FROM empresas WHERE activo = 1 ORDER BY id ASC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $empresa = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($empresa) {
            $this->current_empresa_id = $empresa['id'];
            $this->current_empresa = $empresa;
            $_SESSION['empresa_id'] = $empresa['id'];
        }
    }
    
    public function getCurrentEmpresaId() {
        return $this->current_empresa_id;
    }
    
    public function getCurrentEmpresa() {
        return $this->current_empresa;
    }
    
    public function getEmpresaUrl($empresa_slug = null) {
        $base_url = '/web/360/';
        if ($empresa_slug) {
            return $base_url . $empresa_slug . '/';
        }
        return $base_url . ($this->current_empresa['slug'] ?? '') . '/';
    }
    
    public function requireTenant() {
        if (!$this->current_empresa_id) {
            // Redirigir a selector de empresa si no hay ninguna
            header('Location: /web/360/selector-empresa.php');
            exit;
        }
    }
    
    public function switchTenant($empresa_slug) {
        $this->setTenantBySlug($empresa_slug);
        return $this->current_empresa_id !== null;
    }
    
    public function getAllEmpresas() {
        $query = "SELECT id, nombre, slug, descripcion FROM empresas WHERE activo = 1 ORDER BY nombre";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Método para filtrar queries por empresa actual
    public function addTenantFilter($query, $table_alias = null) {
        $empresa_field = $table_alias ? $table_alias . '.empresa_id' : 'empresa_id';
        
        if (stripos($query, 'WHERE') !== false) {
            return $query . " AND $empresa_field = " . $this->current_empresa_id;
        } else {
            return $query . " WHERE $empresa_field = " . $this->current_empresa_id;
        }
    }
}