<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Mis Grupos y Cursos";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    // Obtener los grupos y cursos del docente con conteo de estudiantes
    $stmt = $db->prepare("
        SELECT 
            DISTINCT g.id as grado_id, g.nombre as grado_nombre, 
            gr.id as grupo_id, gr.nombre as grupo_nombre,
            COUNT(e.id) as total_estudiantes
        FROM carga c
        JOIN grados g ON c.grado_id = g.id
        JOIN grupos gr ON c.grupo_id = gr.id
        LEFT JOIN estudiantes e ON g.id = e.grado_id AND gr.id = e.grupo_id AND e.estado = 'Matriculado'
        WHERE c.usuario_id = ?
        GROUP BY g.id, gr.id
        ORDER BY g.nombre, gr.nombre
    ");
    $stmt->execute([$docente_id]);
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $grupos = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .group-card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            cursor: pointer;
        }
        .group-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fas fa-users me-2"></i>Mis Grupos y Cursos</h3>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($grupos)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle me-2"></i>
                No tienes grupos o cursos asignados actualmente.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($grupos as $grupo): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card group-card h-100" onclick="verEstudiantesGrupo(<?php echo $grupo['grado_id']; ?>, <?php echo $grupo['grupo_id']; ?>)">
                        <div class="card-body text-center">
                            <i class="fas fa-users fa-3x text-primary mb-3"></i>
                            <h5 class="card-title"><?php echo htmlspecialchars($grupo['grado_nombre'] . ' - ' . $grupo['grupo_nombre']); ?></h5>
                            <p class="card-text">
                                <strong class="text-primary"><?php echo $grupo['total_estudiantes']; ?></strong> estudiantes
                            </p>
                            <span class="badge bg-secondary">Ver lista</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verEstudiantesGrupo(gradoId, grupoId) {
            // Redirige a la lista de estudiantes con filtros pre-aplicados
            const url = `listar.php?grado=${gradoId}&grupo=${grupoId}`;
            window.location.href = url;
        }
    </script>
</body>
</html>