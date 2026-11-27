<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../../bootstrap.php';
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit();
}
 $database = Database::getInstance();
 $db = $database->getConnection();

 $grado_id = isset($_GET['grado_id']) ? $_GET['grado_id'] : 0;

if ($grado_id > 0) {
    try {
        $query = "SELECT * FROM grupos WHERE grado_id = :grado_id ORDER BY nombre";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':grado_id', $grado_id);
        $stmt->execute();
        $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($grupos);
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([]);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>