<?php

class Empresa {
    private $conn;
    private $table = 'empresas';

    public $id;
    public $nombre;
    public $email;
    public $telefono;
    public $direccion;
    public $logo;
    public $usa_base_datos;
    public $fecha_registro;
    public $activo;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table . " 
                  SET nombre=:nombre, email=:email, telefono=:telefono, 
                      direccion=:direccion, usa_base_datos=:usa_base_datos";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':nombre', $this->nombre);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':telefono', $this->telefono);
        $stmt->bindParam(':direccion', $this->direccion);
        $stmt->bindParam(':usa_base_datos', $this->usa_base_datos, PDO::PARAM_BOOL);
        
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            $this->crearCompetenciasDefault();
            return true;
        }
        return false;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table . " 
                  SET nombre=:nombre, email=:email, telefono=:telefono, 
                      direccion=:direccion, usa_base_datos=:usa_base_datos
                  WHERE id=:id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':nombre', $this->nombre);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':telefono', $this->telefono);
        $stmt->bindParam(':direccion', $this->direccion);
        $stmt->bindParam(':usa_base_datos', $this->usa_base_datos, PDO::PARAM_BOOL);
        $stmt->bindParam(':id', $this->id);
        
        return $stmt->execute();
    }

    public function leer() {
        $query = "SELECT * FROM " . $this->table . " WHERE activo = 1 ORDER BY fecha_registro DESC";
        $stmt = $this->conn->prepare($query);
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
            $this->nombre = $row['nombre'];
            $this->email = $row['email'];
            $this->telefono = $row['telefono'];
            $this->direccion = $row['direccion'];
            $this->usa_base_datos = $row['usa_base_datos'];
            return true;
        }
        return false;
    }

    public function crearCompetenciasDefault() {
        $competencias = [
            'Liderazgo', 'Comunicación', 'Trabajo en equipo', 'Resolución de problemas',
            'Mejora continua', 'Organización y administración del tiempo', 
            'Enfoque en el cliente', 'Pensamiento estratégico', 'Enfoque a resultados'
        ];
        
        $query = "INSERT INTO competencias (empresa_id, nombre, orden) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        
        foreach($competencias as $index => $competencia) {
            $stmt->execute([$this->id, $competencia, $index + 1]);
        }
        
        $this->crearPreguntasDefault();
    }

    private function crearPreguntasDefault() {
        $preguntas = [
            // Liderazgo (1-3)
            [1, '¿Motiva e inspira a otros a dar lo mejor de sí mismos?', 1],
            [1, '¿Toma decisiones con firmeza y responsabilidad?', 2],
            [1, '¿Actúa como un ejemplo a seguir dentro del equipo?', 3],
            
            // Comunicación (4-8)
            [2, 'Comparte información de manera clara y oportuna', 4],
            [2, 'Escucha activamente y es receptivo a las opiniones de los demás', 5],
            [2, '¿Se comunica de forma asertiva y respetuosa?', 6],
            [2, 'Expresa sus ideas con claridad y beneficia a la otra persona', 7],
            [2, 'Fomenta el diálogo de manera abierta y honesta', 8],
            
            // Trabajo en equipo (9-12)
            [3, 'Se desempeña como un miembro valioso del equipo', 9],
            [3, 'Colabora activamente para lograr los objetivos del equipo', 10],
            [3, '¿Comparte conocimientos, habilidades y experiencias?', 11],
            [3, 'Fomenta un ambiente positivo y de colaboración dentro del equipo', 12],
            
            // Resolución de problemas (13-18)
            [4, 'Es proactivo en la identificación y solución de problemas', 13],
            [4, 'Analiza las situaciones desde diferentes perspectivas antes de decidir', 14],
            [4, 'Se enfoca en soluciones más que en buscar el problema', 15],
            [4, '¿Es capaz de manejar situaciones difíciles con temple y calma?', 16],
            [4, 'Comprende las implicaciones antes de llevar a cabo una acción', 17],
            [4, 'Fomenta la calma en situaciones de conflicto', 18],
            
            // Mejora continua (19-23)
            [5, 'Se adapta a trabajar con nuevas o distintas personas', 19],
            [5, '¿Busca activamente oportunidades de autodesarrollo?', 20],
            [5, 'Acepta la retroalimentación y la utiliza para mejorar su desempeño', 21],
            [5, 'Fomenta la innovación y la creatividad', 22],
            [5, 'Muestra interés por mantenerse actualizado en conocimientos (SKILLS)', 23],
            
            // Organización y administración del tiempo (24-26)
            [6, 'Es capaz de establecer prioridades de manera efectiva', 24],
            [6, 'Cumple con los plazos establecidos y gestiona su tiempo de manera efectiva', 25],
            [6, 'Utiliza eficientemente los recursos disponibles para llevar a cabo sus actividades', 26],
            
            // Enfoque en el cliente (27-31)
            [7, 'Entiende y se mantiene informado para resolver las necesidades de nuestros clientes', 27],
            [7, 'Provee la información que solicita el cliente de manera eficiente', 28],
            [7, 'Ofrece un buen servicio de principio a fin al contacto del cliente', 29],
            [7, 'Ofrece rápida respuesta al cliente y busca soluciones a sus necesidades', 30],
            [7, 'Es percibido por el cliente como una persona confiable que representa a la empresa', 31],
            
            // Pensamiento estratégico (32-35)
            [8, 'Comprende las implicaciones de sus decisiones en el negocio a corto y largo plazo', 32],
            [8, '¿Identifica oportunidades de mejora para el negocio?', 33],
            [8, 'Tiene una visión completa y busca actividades que le lleven a su objetivo final', 34],
            [8, 'Basa sus decisiones y acciones en la misión, la visión y los valores de la organización', 35],
            
            // Enfoque a resultados (36-38)
            [9, 'Promueve y se adhiere a los valores éticos', 36],
            [9, 'Mantiene altos niveles de estándares de desempeño', 37],
            [9, 'Demuestra interés por el logro de metas individuales y organizacionales con entusiasmo', 38]
        ];
        
        $query = "SELECT id FROM competencias WHERE empresa_id = ? ORDER BY orden";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id]);
        $competencias_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $query = "INSERT INTO preguntas (empresa_id, competencia_id, pregunta, numero_pregunta) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        
        foreach($preguntas as $pregunta) {
            $competencia_id = $competencias_ids[$pregunta[0] - 1];
            $stmt->execute([$this->id, $competencia_id, $pregunta[1], $pregunta[2]]);
        }
    }
}
?>