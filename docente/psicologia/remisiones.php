<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Remisiones a Psicología";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    // Obtener las remisiones de los estudiantes asignados al docente
    $stmt = $db->prepare("
        SELECT 
            r.id, r.fecha_remision, r.motivo_remision, r.descripcion_situacion, r.urgencia, r.estado,
            e.primer_nombre, e.primer_apellido, e.identificacion,
            g.nombre as grado_nombre, gr.nombre as grupo_nombre,
            d.primer_nombre as docente_remitente_nombre, d.primer_apellido as docente_remitente_apellido,
            u.nombre as psicologo_asignado_nombre
        FROM psicologia_remisiones r
        JOIN estudiantes e ON r.estudiante_id = e.id
        JOIN carga c ON e.grado_id = c.grado_id AND e.grupo_id = c.grupo_id
        JOIN grados g ON e.grado_id = g.id
        JOIN grupos gr ON e.grupo_id = gr.id
        LEFT JOIN docentes d ON r.docente_remitente_id = d.id
        LEFT JOIN usuarios u ON r.psicologo_asignado_id = u.id
        WHERE c.usuario_id = ? AND e.estado = 'Matriculado'
        ORDER BY r.fecha_remision DESC
    ");
    $stmt->execute([$docente_id]);
    $remisiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $remisiones = [];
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
            <h3><i class="fas fa-comments me-2"></i>Remisiones a Psicología</h3>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <?php if (empty($remisiones)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No hay remisiones a psicología registradas para tus estudiantes asignados.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Estudiante</th>
                                    <th>Identificación</th>
                                    <th>Grado / Grupo</th>
                                    <th>Motivo</th>
                                    <th>Urgencia</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($remisiones as $rem): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($rem['fecha_remision'])); ?></td>
                                    <td><?php echo htmlspecialchars($rem['primer_apellido'] . ', ' . $rem['primer_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($rem['identificacion']); ?></td>
                                    <td><?php echo htmlspecialchars($rem['grado_nombre'] . ' ' . $rem['grupo_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($rem['motivo_remision']); ?></td>
                                    <td>
                                        <?php
                                        $urgencia_class = ['Baja' => 'success', 'Media' => 'warning', 'Alta' => 'danger'];
                                        $urgencia = $rem['urgencia'] ?? 'Media';
                                        ?>
                                        <span class="badge bg-<?php echo $urgencia_class[$urgencia]; ?>"><?php echo htmlspecialchars($urgencia); ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $estado_class = ['Pendiente' => 'secondary', 'En Proceso' => 'primary', 'Atendida' => 'success', 'Cerrada' => 'dark'];
                                        $estado = $rem['estado'] ?? 'Pendiente';
                                        ?>
                                        <span class="badge bg-<?php echo $estado_class[$estado]; ?>"><?php echo htmlspecialchars($estado); ?></span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" onclick="verDetalles(<?php echo htmlspecialchars(json_encode($rem)); ?>)" title="Ver Detalles">
                                            <i class="fas fa-eye"></i>
                                        </button>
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

    <!-- Modal para ver detalles -->
    <div class="modal fade" id="detallesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles de la Remisión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detallesContenido">
                    <!-- Los detalles se cargarán aquí con JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verDetalles(remision) {
            const contenido = `
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Fecha de Remisión:</strong> ${new Date(remision.fecha_remision).toLocaleDateString('es-CO')}</p>
                        <p><strong>Estudiante:</strong> ${remision.primer_apellido} ${remision.primer_nombre}</p>
                        <p><strong>Identificación:</strong> ${remision.identificacion}</p>
                        <p><strong>Grado / Grupo:</strong> ${remision.grado_nombre} ${remision.grupo_nombre}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Motivo:</strong> ${remision.motivo_remision}</p>
                        <p><strong>Urgencia:</strong> ${remision.urgencia}</p>
                        <p><strong>Estado:</strong> ${remision.estado}</p>
                        <p><strong>Docente Remitente:</strong> ${remision.docente_remitente_apellido} ${remision.docente_remitente_nombre || 'N/A'}</p>
                        <p><strong>Psicólogo Asignado:</strong> ${remision.psicologo_asignado_nombre || 'N/A'}</p>
                    </div>
                </div>
                <hr>
                <h6>Descripción de la Situación</h6>
                <p>${remision.descripcion_situacion || 'No se proporcionó una descripción.'}</p>
                ${remision.observaciones_docente ? `<hr><h6>Observaciones del Docente</h6><p>${remision.observaciones_docente}</p>` : ''}
                ${remision.acciones_realizadas ? `<hr><h6>Acciones Realizadas</h6><p>${remision.acciones_realizadas}</p>` : ''}
            `;
            document.getElementById('detallesContenido').innerHTML = contenido;
            new bootstrap.Modal(document.getElementById('detallesModal')).show();
        }
    </script>
</body>
</html>