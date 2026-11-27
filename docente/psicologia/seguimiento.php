<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "PIAR - Seguimiento";
 $user_name = $_SESSION['user_name'] ?? 'Docente';
 $piar_id = $_GET['piar_id'] ?? null;

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    if (!$piar_id) {
        header('Location: listar.php');
        exit();
    }

    // Verificar que el PIAR pertenezca a un estudiante del docente
    $stmt = $db->prepare("
        SELECT p.id, p.codigo_piar, e.primer_nombre, e.primer_apellido, g.nombre as grado_nombre, gr.nombre as grupo_nombre
        FROM piar_principal p
        JOIN estudiantes e ON p.estudiante_id = e.id
        JOIN carga c ON e.grado_id = c.grado_id AND e.grupo_id = c.grupo_id
        JOIN grados g ON e.grado_id = g.id
        JOIN grupos gr ON e.grupo_id = gr.id
        WHERE p.id = ? AND c.usuario_id = ?
    ");
    $stmt->execute([$piar_id, $docente_id]);
    $piar_info = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$piar_info) {
        $_SESSION['error_message'] = "No tienes permiso para ver este PIAR o no existe.";
        header('Location: listar.php');
        exit();
    }

    // Obtener el historial de seguimiento
    $stmt = $db->prepare("
        SELECT ps.*, u.nombre as responsable_nombre
        FROM piar_seguimiento ps
        LEFT JOIN usuarios u ON ps.responsable_id = u.id
        WHERE ps.piar_id = ?
        ORDER BY ps.fecha_seguimiento DESC
    ");
    $stmt->execute([$piar_id]);
    $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $seguimientos = [];
}

// Procesar formulario de nuevo seguimiento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $db->prepare("
            INSERT INTO piar_seguimiento (piar_id, responsable_id, fecha_seguimiento, avances_logrados, dificultades_presentadas, estrategias_ajustadas, evidencias, recomendaciones, proxima_revision) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $piar_id,
            $docente_id,
            $_POST['fecha_seguimiento'],
            $_POST['avances_logrados'],
            $_POST['dificultades_presentadas'],
            $_POST['estrategias_ajustadas'],
            $_POST['evidencias'],
            $_POST['recomendaciones'],
            $_POST['proxima_revision']
        ]);
        
        $_SESSION['success_message'] = "Seguimiento agregado correctamente.";
        header("Location: seguimiento.php?piar_id=$piar_id");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
    }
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
            <h3><i class="fas fa-chart-line me-2"></i>Seguimiento del PIAR</h3>
            <a href="listar.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Volver a la Lista
            </a>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($piar_info): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">PIAR: <?php echo htmlspecialchars($piar_info['codigo_piar']); ?> - <?php echo htmlspecialchars($piar_info['primer_apellido'] . ', ' . $piar_info['primer_nombre']); ?> (<?php echo htmlspecialchars($piar_info['grado_nombre'] . ' ' . $piar_info['grupo_nombre']); ?>)</h5>
                </div>
            </div>

            <!-- Formulario para nuevo seguimiento -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Agregar Nuevo Seguimiento</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_seguimiento" class="form-label">Fecha del Seguimiento</label>
                                <input type="date" class="form-control" id="fecha_seguimiento" name="fecha_seguimiento" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="avances_logrados" class="form-label">Avances Logrados</label>
                                <textarea class="form-control" id="avances_logrados" name="avances_logrados" rows="3" required></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="dificultades_presentadas" class="form-label">Dificultades Presentadas</label>
                                <textarea class="form-control" id="dificultades_presentadas" name="dificultades_presentadas" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estrategias_ajustadas" class="form-label">Estrategias Ajustadas</label>
                                <textarea class="form-control" id="estrategias_ajustadas" name="estrategias_ajustadas" rows="3"></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="recomendaciones" class="form-label">Recomendaciones</label>
                                <textarea class="form-control" id="recomendaciones" name="recomendaciones" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="evidencias" class="form-label">Evidencias</label>
                                <textarea class="form-control" id="evidencias" name="evidencias" rows="2" placeholder="Describir evidencias o adjuntar archivos..."></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="proxima_revision" class="form-label">Próxima Revisión</label>
                                <input type="date" class="form-control" id="proxima_revision" name="proxima_revision">
                            </div>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Agregar Seguimiento
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Historial de seguimientos -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Historial de Seguimientos</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($seguimientos)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            Aún no hay registros de seguimiento para este PIAR.
                        </div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($seguimientos as $seg): ?>
                            <div class="timeline-item">
                                <div class="timeline-marker bg-primary"></div>
                                <div class="timeline-content">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h6 class="mb-1"><?php echo date('d/m/Y', strtotime($seg['fecha_seguimiento'])); ?></h6>
                                        <small class="text-muted">Por: <?php echo htmlspecialchars($seg['responsable_nombre'] ?? 'Sistema'); ?></small>
                                    </div>
                                    <?php if ($seg['avances_logrados']): ?>
                                        <p><strong>Avances:</strong> <?php echo nl2br(htmlspecialchars($seg['avances_logrados'])); ?></p>
                                    <?php endif; ?>
                                    <?php if ($seg['dificultades_presentadas']): ?>
                                        <p><strong>Dificultades:</strong> <?php echo nl2br(htmlspecialchars($seg['dificultades_presentadas'])); ?></p>
                                    <?php endif; ?>
                                    <?php if ($seg['estrategias_ajustadas']): ?>
                                        <p><strong>Estrategias:</strong> <?php echo nl2br(htmlspecialchars($seg['estrategias_ajustadas'])); ?></p>
                                    <?php endif; ?>
                                    <?php if ($seg['recomendaciones']): ?>
                                        <p><strong>Recomendaciones:</strong> <?php echo nl2br(htmlspecialchars($seg['recomendaciones'])); ?></p>
                                    <?php endif; ?>
                                    <?php if ($seg['proxima_revision']): ?>
                                        <p><strong>Próxima revisión:</strong> <?php echo date('d/m/Y', strtotime($seg['proxima_revision'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 7px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 20px;
        }
        .timeline-marker {
            position: absolute;
            left: -23px;
            top: 5px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 2px solid #fff;
        }
        .timeline-content {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>