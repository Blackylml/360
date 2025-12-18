<?php

class Empleado {
    private $conn;
    private $table = 'empleados';

    public $id;
    public $empresa_id;
    public $nombre;
    public $num_ficha;
    public $puesto;
    public $departamento;
    public $email;
    public $fecha_registro;
    public $activo;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table . " 
                  SET empresa_id=:empresa_id, nombre=:nombre, num_ficha=:num_ficha, 
                      puesto=:puesto, departamento=:departamento, email=:email";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':empresa_id', $this->empresa_id);
        $stmt->bindParam(':nombre', $this->nombre);
        $stmt->bindParam(':num_ficha', $this->num_ficha);
        $stmt->bindParam(':puesto', $this->puesto);
        $stmt->bindParam(':departamento', $this->departamento);
        $stmt->bindParam(':email', $this->email);
        
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function leerPorEmpresa() {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE empresa_id = ? AND activo = 1 
                  ORDER BY nombre ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->empresa_id);
        $stmt->execute();
        return $stmt;
    }

    public function obtenerPorId() {
        $query = "SELECT * FROM " . $this->table . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if($row) {
            $this->empresa_id = $row['empresa_id'];
            $this->nombre = $row['nombre'];
            $this->num_ficha = $row['num_ficha'];
            $this->puesto = $row['puesto'];
            $this->departamento = $row['departamento'];
            $this->email = $row['email'];
            return true;
        }
        return false;
    }

    public function obtenerPorFicha($empresa_id, $num_ficha) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE empresa_id = ? AND num_ficha = ? AND activo = 1 
                  LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$empresa_id, $num_ficha]);
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if($row) {
            $this->id = $row['id'];
            $this->empresa_id = $row['empresa_id'];
            $this->nombre = $row['nombre'];
            $this->num_ficha = $row['num_ficha'];
            $this->puesto = $row['puesto'];
            $this->departamento = $row['departamento'];
            $this->email = $row['email'];
            return true;
        }
        return false;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table . " 
                  SET nombre=:nombre, puesto=:puesto, departamento=:departamento, 
                      email=:email 
                  WHERE id=:id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':nombre', $this->nombre);
        $stmt->bindParam(':puesto', $this->puesto);
        $stmt->bindParam(':departamento', $this->departamento);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':id', $this->id);
        
        return $stmt->execute();
    }

    public function eliminar() {
        $query = "UPDATE " . $this->table . " SET activo = 0 WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        return $stmt->execute();
    }
}
?>