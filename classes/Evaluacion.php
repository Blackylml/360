<?php

class Evaluacion {
    private $conn;
    private $table = 'evaluaciones';

    public $id;
    public $empresa_id;
    public $empleado_evaluado_id;
    public $codigo_evaluacion;
    public $qr_code;
    public $titulo;
    public $fecha_inicio;
    public $fecha_fin;
    public $estado;
    public $creado_por;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $this->codigo_evaluacion = $this->generarCodigo();
        
        $query = "INSERT INTO " . $this->table . " 
                  SET empresa_id=:empresa_id, empleado_evaluado_id=:empleado_evaluado_id, 
                      codigo_evaluacion=:codigo_evaluacion, titulo=:titulo,
                      fecha_inicio=:fecha_inicio, fecha_fin=:fecha_fin, creado_por=:creado_por";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':empresa_id', $this->empresa_id);
        $stmt->bindParam(':empleado_evaluado_id', $this->empleado_evaluado_id);
        $stmt->bindParam(':codigo_evaluacion', $this->codigo_evaluacion);
        $stmt->bindParam(':titulo', $this->titulo);
        $stmt->bindParam(':fecha_inicio', $this->fecha_inicio);
        $stmt->bindParam(':fecha_fin', $this->fecha_fin);
        $stmt->bindParam(':creado_por', $this->creado_por);
        
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            $this->generarQR(); // Will only work if QR library is available
            return true;
        }
        return false;
    }

    private function generarCodigo() {
        return 'EVAL-' . strtoupper(substr(md5(uniqid()), 0, 8));
    }

    private function generarQR() {
        // Check if QR code library is available
        if (!class_exists('Endroid\QrCode\QrCode')) {
            // QR library not available, skip QR generation
            return;
        }
        
        try {
            $url = "http://localhost/web/360/responder.php?codigo=" . $this->codigo_evaluacion;
            
            $qrCode = new \Endroid\QrCode\QrCode($url);
            $writer = new \Endroid\QrCode\Writer\PngWriter();
            
            $qr_filename = 'qr_' . $this->codigo_evaluacion . '.png';
            $qr_path = '../assets/qr/' . $qr_filename;
            
            if (!file_exists('../assets/qr/')) {
                mkdir('../assets/qr/', 0777, true);
            }
            
            $result = $writer->write($qrCode);
            file_put_contents($qr_path, $result->getString());
            
            $this->qr_code = $qr_filename;
            
            $query = "UPDATE " . $this->table . " SET qr_code = ? WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$this->qr_code, $this->id]);
        } catch (Exception $e) {
            // QR generation failed, but don't break the evaluation creation
            error_log("QR generation failed: " . $e->getMessage());
        }
    }

    public function obtenerPorCodigo($codigo) {
        $query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento,
                         empresa.nombre as empresa_nombre, empresa.usa_base_datos
                  FROM " . $this->table . " e
                  JOIN empleados emp ON e.empleado_evaluado_id = emp.id
                  JOIN empresas empresa ON e.empresa_id = empresa.id
                  WHERE e.codigo_evaluacion = ? AND e.estado = 'activa'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$codigo]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function asignarEvaluador($tipo_evaluador, $datos_evaluador) {
        $query = "INSERT INTO evaluadores_asignados 
                  (evaluacion_id, evaluador_id, tipo_evaluador_id, email_evaluador, 
                   nombre_evaluador, departamento_evaluador, puesto_evaluador, num_ficha_evaluador)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        if ($stmt->execute([
            $this->id,
            $datos_evaluador['evaluador_id'] ?? null,
            $tipo_evaluador,
            $datos_evaluador['email'] ?? null,
            $datos_evaluador['nombre'] ?? null,
            $datos_evaluador['departamento'] ?? null,
            $datos_evaluador['puesto'] ?? null,
            $datos_evaluador['num_ficha'] ?? null
        ])) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function obtenerPreguntas() {
        $query = "SELECT p.*, c.nombre as competencia_nombre
                  FROM preguntas p
                  JOIN competencias c ON p.competencia_id = c.id
                  WHERE p.empresa_id = ? AND p.activo = 1
                  ORDER BY c.orden, p.numero_pregunta";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->empresa_id]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function guardarRespuestas($evaluador_asignado_id, $respuestas) {
        $this->conn->beginTransaction();
        
        try {
            $query = "INSERT INTO respuestas 
                      (evaluacion_id, pregunta_id, evaluador_asignado_id, calificacion)
                      VALUES (?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE calificacion = VALUES(calificacion)";
            
            $stmt = $this->conn->prepare($query);
            
            foreach($respuestas as $pregunta_id => $calificacion) {
                $stmt->execute([$this->id, $pregunta_id, $evaluador_asignado_id, $calificacion]);
            }
            
            // Marcar evaluación como completada
            $query = "UPDATE evaluadores_asignados 
                      SET completada = 1, fecha_completada = NOW() 
                      WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$evaluador_asignado_id]);
            
            $this->conn->commit();
            $this->calcularResultados();
            return true;
            
        } catch(Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
    
    public function guardarComentarios($evaluador_asignado_id, $comentarios) {
        try {
            $query = "INSERT INTO comentarios_evaluacion 
                      (evaluacion_id, evaluador_asignado_id, mejora_ambiente_laboral, comunicacion_equipo, confianza_ayuda, sugerencias)
                      VALUES (?, ?, ?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE 
                      mejora_ambiente_laboral = VALUES(mejora_ambiente_laboral),
                      comunicacion_equipo = VALUES(comunicacion_equipo),
                      confianza_ayuda = VALUES(confianza_ayuda),
                      sugerencias = VALUES(sugerencias)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $this->id, 
                $evaluador_asignado_id, 
                $comentarios['mejora_ambiente_laboral'] ?? null,
                $comentarios['comunicacion_equipo'] ?? null,
                $comentarios['confianza_ayuda'] ?? null,
                $comentarios['sugerencias'] ?? null
            ]);
            
            return true;
            
        } catch(Exception $e) {
            return false;
        }
    }

    private function calcularResultados() {
        // Limpiar resultados existentes para recalcular
        $query = "DELETE FROM resultados_evaluacion WHERE evaluacion_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id]);
        
        // Calcular promedios por competencia y tipo de evaluador (promediando múltiples evaluadores del mismo tipo)
        $query = "INSERT INTO resultados_evaluacion 
                  (evaluacion_id, competencia_id, tipo_evaluador_id, promedio_competencia, total_respuestas)
                  SELECT 
                      r.evaluacion_id,
                      p.competencia_id,
                      ea.tipo_evaluador_id,
                      AVG(r.calificacion) as promedio,
                      COUNT(DISTINCT ea.id) as total_evaluadores
                  FROM respuestas r
                  JOIN preguntas p ON r.pregunta_id = p.id
                  JOIN evaluadores_asignados ea ON r.evaluador_asignado_id = ea.id
                  WHERE r.evaluacion_id = ? AND ea.completada = 1
                  GROUP BY r.evaluacion_id, p.competencia_id, ea.tipo_evaluador_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id]);
        
        // Calcular promedio general (excluyendo autoevaluación - tipo_evaluador_id = 4)
        $this->calcularPromedioGeneral();
    }
    
    private function calcularPromedioGeneral() {
        // Crear tabla temporal para promedio general si no existe
        $query = "CREATE TABLE IF NOT EXISTS resultados_promedio_general (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    evaluacion_id INT NOT NULL,
                    competencia_id INT NOT NULL,
                    promedio_general DECIMAL(3,2),
                    promedio_autoevaluacion DECIMAL(3,2),
                    diferencia_gap DECIMAL(3,2),
                    fecha_calculo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_promedio (evaluacion_id, competencia_id),
                    FOREIGN KEY (evaluacion_id) REFERENCES evaluaciones(id),
                    FOREIGN KEY (competencia_id) REFERENCES competencias(id)
                )";
        $this->conn->exec($query);
        
        // Limpiar cálculos existentes
        $query = "DELETE FROM resultados_promedio_general WHERE evaluacion_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id]);
        
        // Calcular promedio general por competencia (excluyendo autoevaluación)
        $query = "INSERT INTO resultados_promedio_general 
                  (evaluacion_id, competencia_id, promedio_general, promedio_autoevaluacion, diferencia_gap)
                  SELECT 
                      general.evaluacion_id,
                      general.competencia_id,
                      general.promedio_general,
                      COALESCE(auto.promedio_competencia, 0) as promedio_autoevaluacion,
                      (general.promedio_general - COALESCE(auto.promedio_competencia, 0)) as diferencia_gap
                  FROM (
                      SELECT 
                          evaluacion_id,
                          competencia_id,
                          AVG(promedio_competencia) as promedio_general
                      FROM resultados_evaluacion 
                      WHERE evaluacion_id = ? AND tipo_evaluador_id != 4
                      GROUP BY evaluacion_id, competencia_id
                  ) general
                  LEFT JOIN (
                      SELECT 
                          evaluacion_id,
                          competencia_id,
                          promedio_competencia
                      FROM resultados_evaluacion 
                      WHERE evaluacion_id = ? AND tipo_evaluador_id = 4
                  ) auto ON general.evaluacion_id = auto.evaluacion_id 
                         AND general.competencia_id = auto.competencia_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id, $this->id]);
    }

    public function obtenerResultados() {
        $query = "SELECT 
                      c.nombre as competencia,
                      c.orden,
                      te.nombre as tipo_evaluador,
                      re.promedio_competencia,
                      re.total_respuestas
                  FROM resultados_evaluacion re
                  JOIN competencias c ON re.competencia_id = c.id
                  JOIN tipos_evaluador te ON re.tipo_evaluador_id = te.id
                  WHERE re.evaluacion_id = ?
                  ORDER BY c.orden, te.id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function obtenerResultadosConComparacion() {
        // First, check if there are any completed responses for this evaluation
        $query_check = "SELECT COUNT(*) as tiene_respuestas 
                        FROM respuestas r 
                        JOIN evaluadores_asignados ea ON r.evaluador_asignado_id = ea.id 
                        WHERE r.evaluacion_id = ? AND ea.completada = 1";
        $stmt_check = $this->conn->prepare($query_check);
        $stmt_check->execute([$this->id]);
        $check_result = $stmt_check->fetch(PDO::FETCH_ASSOC);
        
        // If no responses, return empty array with correct structure
        if ($check_result['tiene_respuestas'] == 0) {
            // Still return competencies structure but with null values
            $query_empty = "SELECT 
                              c.nombre as competencia,
                              c.orden,
                              NULL as promedio_general,
                              NULL as promedio_autoevaluacion,
                              NULL as diferencia_gap,
                              NULL as detalles_por_tipo
                          FROM competencias c
                          WHERE c.empresa_id = (SELECT empresa_id FROM evaluaciones WHERE id = ?)
                          ORDER BY c.orden";
            
            $stmt_empty = $this->conn->prepare($query_empty);
            $stmt_empty->execute([$this->id]);
            $resultados_empty = $stmt_empty->fetchAll(PDO::FETCH_ASSOC);
            
            // Process empty results
            foreach ($resultados_empty as &$resultado) {
                $resultado['por_tipo'] = [];
            }
            
            return $resultados_empty;
        }
        
        // Obtener resultados con comparación autoevaluación vs promedio general
        $query = "SELECT 
                      c.nombre as competencia,
                      c.orden,
                      rpg.promedio_general,
                      rpg.promedio_autoevaluacion,
                      rpg.diferencia_gap,
                      -- Resultados por tipo de evaluador
                      GROUP_CONCAT(
                          CONCAT(te.nombre, ':', re.promedio_competencia, ':', re.total_respuestas) 
                          SEPARATOR '|'
                      ) as detalles_por_tipo
                  FROM competencias c
                  LEFT JOIN resultados_promedio_general rpg ON c.id = rpg.competencia_id AND rpg.evaluacion_id = ?
                  LEFT JOIN resultados_evaluacion re ON c.id = re.competencia_id AND re.evaluacion_id = ?
                  LEFT JOIN tipos_evaluador te ON re.tipo_evaluador_id = te.id
                  WHERE c.empresa_id = (SELECT empresa_id FROM evaluaciones WHERE id = ?)
                  GROUP BY c.id, c.nombre, c.orden, rpg.promedio_general, rpg.promedio_autoevaluacion, rpg.diferencia_gap
                  ORDER BY c.orden";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->id, $this->id, $this->id]);
        
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Procesar detalles por tipo de evaluador
        foreach ($resultados as &$resultado) {
            $resultado['por_tipo'] = [];
            if ($resultado['detalles_por_tipo']) {
                $detalles = explode('|', $resultado['detalles_por_tipo']);
                foreach ($detalles as $detalle) {
                    list($tipo, $promedio, $total) = explode(':', $detalle);
                    $resultado['por_tipo'][$tipo] = [
                        'promedio' => (float)$promedio,
                        'total' => (int)$total
                    ];
                }
            }
            unset($resultado['detalles_por_tipo']);
        }
        
        return $resultados;
    }
}
?>