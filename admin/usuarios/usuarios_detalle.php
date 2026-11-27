<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

// Verificar rol
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Acceso denegado']);
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Obtener ID del usuario desde la URL
 $id = $_GET['id'] ?? 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de usuario no válido']);
    exit();
}

try {
    // Preparar y ejecutar la consulta para obtener los datos del usuario
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        // Devolver los datos del usuario en formato JSON
        header('Content-Type: application/json');
        echo json_encode($usuario);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Usuario no encontrado']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>