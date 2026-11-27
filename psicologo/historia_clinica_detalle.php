<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../bootstrap.php';
// Verificar sesión y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role']) !== 'psicologo') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Obtener ID de historia clínica
 $id = $_GET['id'] ?? 0;

if (!$id) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit();
}

// Obtener detalles de la historia clínica
 $query = "SELECT hc.*, e.primer_nombre, e.primer_apellido, e.identificacion 
          FROM psicologia_historia_clinica hc 
          JOIN estudiantes e ON hc.estudiante_id = e.id 
          WHERE hc.id = :id AND hc.psicologo_asignado_id = :psicologo_id";
 $stmt = $db->prepare($query);
 $stmt->bindParam(':id', $id);
 $stmt->bindParam(':psicologo_id', $_SESSION['user_id']);
 $stmt->execute();

 $historia = $stmt->fetch(PDO::FETCH_ASSOC);

if ($historia) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'historia' => $historia]);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Historia clínica no encontrada']);
}
?>