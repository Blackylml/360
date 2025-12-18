<?php
header('Content-Type: application/json');

try {
    require_once '../../config/database.php';
    require_once '../../classes/Empleado.php';

    if (!isset($_GET['empresa_id']) || !isset($_GET['num_ficha'])) {
        echo json_encode(['error' => 'Parámetros incompletos']);
        exit;
    }

    $empresa_id = $_GET['empresa_id'];
    $num_ficha = $_GET['num_ficha'];

    if (empty($empresa_id) || empty($num_ficha)) {
        echo json_encode(['existe' => false, 'empleado' => null]);
        exit;
    }

    $database = new Database();
    $db = $database->connect();
    
    if (!$db) {
        echo json_encode(['error' => 'Error de conexión a la base de datos']);
        exit;
    }

    $empleado = new Empleado($db);
    
    if ($empleado->obtenerPorFicha($empresa_id, $num_ficha)) {
        echo json_encode([
            'existe' => true,
            'empleado' => [
                'id' => $empleado->id,
                'nombre' => $empleado->nombre,
                'puesto' => $empleado->puesto,
                'departamento' => $empleado->departamento,
                'email' => $empleado->email
            ]
        ]);
    } else {
        echo json_encode(['existe' => false, 'empleado' => null]);
    }

} catch (Exception $e) {
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>