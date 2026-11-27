<?php
require_once '../config/database.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $departamento_id = $_GET['departamento_id'] ?? '';
    
    if (empty($departamento_id)) {
        echo json_encode([]);
        exit();
    }
    
    $stmt = $db->prepare("SELECT id, nombre FROM ciudad WHERE departamento_id = ? ORDER BY nombre");
    $stmt->execute([$departamento_id]);
    $ciudades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($ciudades);
} catch (Exception $e) {
    error_log("Error obteniendo ciudades: " . $e->getMessage());
    echo json_encode([]);
}
?>