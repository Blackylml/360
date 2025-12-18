<?php
header('Content-Type: application/json');

try {
    require_once '../../config/database.php';
    require_once '../../classes/Empleado.php';

    if (!isset($_GET['empresa_id']) || empty($_GET['empresa_id'])) {
        echo json_encode(['error' => 'ID de empresa no proporcionado']);
        exit;
    }

    $database = new Database();
    $db = $database->connect();
    
    if (!$db) {
        echo json_encode(['error' => 'Error de conexión a la base de datos']);
        exit;
    }

    $empleado = new Empleado($db);
    $empleado->empresa_id = $_GET['empresa_id'];
    $result = $empleado->leerPorEmpresa();

    $empleados = [];
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $empleados[] = [
            'id' => $row['id'],
            'nombre' => $row['nombre'],
            'puesto' => $row['puesto'],
            'num_ficha' => $row['num_ficha']
        ];
    }

    echo json_encode($empleados);

} catch (Exception $e) {
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>