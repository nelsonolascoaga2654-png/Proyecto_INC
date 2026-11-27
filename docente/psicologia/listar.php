<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Lista de PIAR";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    // Obtener los PIARs de los estudiantes asignados al docente
    $stmt = $db->prepare("
        SELECT 
            p.id, p.codigo_piar, p.fecha_elaboracion, p.estado,
            e.primer_nombre, e.primer_apellido, e.identificacion,
            g.nombre as grado_nombre, gr.nombre as grupo_nombre,
            u.nombre as docente_responsable_nombre
        FROM piar_principal p
        JOIN estudiantes e ON p.estudiante_id = e.id
        JOIN carga c ON e.grado_id = c.grado_id AND e.grupo_id = c.grupo_id
        JOIN grados g ON e.grado_id = g.id
        JOIN grupos gr ON e.grupo_id = gr.id
        LEFT JOIN usuarios u ON p.docente_responsable_id = u.id
        WHERE c.usuario_id = ? AND e.estado = 'Matriculado'
        ORDER BY p.fecha_elaboracion DESC
    ");
    $stmt->execute([$docente_id]);
    $piares = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $piares = [];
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
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fas fa-list me-2"></i>Lista de PIAR</h3>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <?php if (empty($piares)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No hay PIARs registrados para tus estudiantes asignados.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Código</th>
                                    <th>Estudiante</th>
                                    <th>Identificación</th>
                                    <th>Grado / Grupo</th>
                                    <th>Fecha Elaboración</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($piares as $piar): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($piar['codigo_piar']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($piar['primer_apellido'] . ', ' . $piar['primer_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($piar['identificacion']); ?></td>
                                    <td><?php echo htmlspecialchars($piar['grado_nombre'] . ' ' . $piar['grupo_nombre']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($piar['fecha_elaboracion'])); ?></td>
                                    <td>
                                        <?php
                                        $estado_class = [
                                            'En Proceso' => 'primary',
                                            'Activo' => 'success',
                                            'Finalizado' => 'secondary',
                                            'Suspendido' => 'danger'
                                        ];
                                        $estado = $piar['estado'] ?? 'En Proceso';
                                        ?>
                                        <span class="badge bg-<?php echo $estado_class[$estado]; ?>"><?php echo htmlspecialchars($estado); ?></span>
                                    </td>
                                    <td>
                                        <a href="anexo2.php?piar_id=<?php echo $piar['id']; ?>" class="btn btn-sm btn-outline-info" title="Ver Anexo 2">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
                                        <a href="anexo3.php?piar_id=<?php echo $piar['id']; ?>" class="btn btn-sm btn-outline-warning" title="Ver Anexo 3">
                                            <i class="fas fa-file-contract"></i>
                                        </a>
                                        <a href="seguimiento.php?piar_id=<?php echo $piar['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Ver Seguimiento">
                                            <i class="fas fa-chart-line"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>