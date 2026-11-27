<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Mi Horario Académico";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    // Obtener el horario del docente uniendo varias tablas y filtrando por su ID
    $stmt = $db->prepare("
        SELECT 
            h.dia_semana, 
            h.hora_inicio, 
            h.hora_fin,
            g.nombre as grado_nombre, 
            a.nombre as area_nombre, 
            a.codigo as area_codigo,
            gr.nombre as grupo_nombre, 
            s.nombre as salon_nombre
        FROM horarios h
        JOIN carga c ON h.carga_id = c.id
        JOIN grados g ON c.grado_id = g.id
        JOIN areas a ON c.area_id = a.id
        JOIN grupos gr ON c.grupo_id = gr.id
        LEFT JOIN salon s ON h.salon_id = s.id
        WHERE c.usuario_id = ?
        ORDER BY 
            FIELD(h.dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'),
            h.hora_inicio
    ");
    $stmt->execute([$docente_id]);
    $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Agrupar horarios por día para una mejor visualización
    $horarios_por_dia = [];
    foreach ($horarios as $horario) {
        $horarios_por_dia[$horario['dia_semana']][] = $horario;
    }

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $horarios = [];
    $horarios_por_dia = [];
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
        .schedule-card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            border-left: 5px solid;
        }
        .schedule-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
        }
        .schedule-time {
            font-weight: bold;
            font-size: 0.9rem;
            color: #495057;
        }
        .schedule-subject {
            font-weight: 600;
        }
        .schedule-details {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .day-column {
            min-height: 200px;
        }
        @media print {
            .btn { display: none; }
            .container-fluid { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fas fa-clock me-2"></i>Mi Horario Académico</h3>
            <button class="btn btn-outline-secondary" onclick="window.print()">
                <i class="fas fa-print me-1"></i> Imprimir Horario
            </button>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <?php if (empty($horarios)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No tienes un horario asignado actualmente.
                    </div>
                <?php else: ?>
                    <!-- Vista de Tarjetas por Día -->
                    <div class="row">
                        <?php 
                        $dias_semana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                        foreach ($dias_semana as $dia): 
                        ?>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-4 day-column">
                            <h5 class="text-center mb-3"><?php echo $dia; ?></h5>
                            <?php if (isset($horarios_por_dia[$dia])): ?>
                                <?php foreach ($horarios_por_dia[$dia] as $horario): ?>
                                    <div class="card schedule-card mb-3" style="border-color: <?php echo $horario['area_codigo'] ? '#' . substr(md5($horario['area_codigo']), 0, 6) : '#6c757d'; ?>;">
                                        <div class="card-body p-2">
                                            <div class="schedule-time">
                                                <i class="far fa-clock me-1"></i>
                                                <?php echo date('h:i A', strtotime($horario['hora_inicio'])); ?> - 
                                                <?php echo date('h:i A', strtotime($horario['hora_fin'])); ?>
                                            </div>
                                            <div class="schedule-subject">
                                                <?php echo htmlspecialchars($horario['area_nombre']); ?>
                                            </div>
                                            <div class="schedule-details">
                                                <i class="fas fa-users me-1"></i><?php echo htmlspecialchars($horario['grado_nombre'] . ' ' . $horario['grupo_nombre']); ?><br>
                                                <?php if ($horario['salon_nombre']): ?>
                                                    <i class="fas fa-door-open me-1"></i><?php echo htmlspecialchars($horario['salon_nombre']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-muted text-center p-3">
                                    <small>Sin clases</small>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <hr class="my-4">

                    <!-- Vista de Tabla (Alternativa) -->
                    <h5 class="mb-3">Vista Detallada en Tabla</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Día</th>
                                    <th>Hora Inicio</th>
                                    <th>Hora Fin</th>
                                    <th>Asignatura</th>
                                    <th>Grado / Grupo</th>
                                    <th>Salón</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($horarios as $horario): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($horario['dia_semana']); ?></td>
                                    <td><?php echo date('h:i A', strtotime($horario['hora_inicio'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($horario['hora_fin'])); ?></td>
                                    <td><?php echo htmlspecialchars($horario['area_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($horario['grado_nombre'] . ' ' . $horario['grupo_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($horario['salon_nombre'] ?? 'N/A'); ?></td>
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