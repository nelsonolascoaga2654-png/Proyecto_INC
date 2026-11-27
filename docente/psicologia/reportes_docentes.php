<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Reportes de Psicología";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    // Obtener los reportes dirigidos al docente sobre sus estudiantes
    $stmt = $db->prepare("
        SELECT 
            r.id, r.tipo_informe, r.fecha_informe, r.resumen_ejecutivo, r.estado,
            e.primer_nombre, e.primer_apellido, e.identificacion,
            g.nombre as grado_nombre, gr.nombre as grupo_nombre,
            u.nombre as psicologo_nombre
        FROM psicologia_informes_estudiante r
        JOIN estudiantes e ON r.estudiante_id = e.id
        JOIN carga c ON e.grado_id = c.grado_id AND e.grupo_id = c.grupo_id
        JOIN grados g ON e.grado_id = g.id
        JOIN grupos gr ON e.grupo_id = gr.id
        LEFT JOIN usuarios u ON r.psicologo_id = u.id
        WHERE r.compartido_con LIKE '%\"docente_id\":{$docente_id}%' AND e.estado = 'Matriculado'
        ORDER BY r.fecha_informe DESC
    ");
    $stmt->execute();
    $reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $reportes = [];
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
            <h3><i class="fas fa-file-alt me-2"></i>Reportes de Psicología para Docentes</h3>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <?php if (empty($reportes)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No tienes reportes de psicología compartidos contigo en este momento.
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
                                    <th>Tipo de Informe</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportes as $rep): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($rep['fecha_informe'])); ?></td>
                                    <td><?php echo htmlspecialchars($rep['primer_apellido'] . ', ' . $rep['primer_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($rep['identificacion']); ?></td>
                                    <td><?php echo htmlspecialchars($rep['grado_nombre'] . ' ' . $rep['grupo_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($rep['tipo_informe']); ?></td>
                                    <td>
                                        <?php
                                        $estado_class = ['Borrador' => 'secondary', 'Finalizado' => 'success', 'Compartido' => 'primary'];
                                        $estado = $rep['estado'] ?? 'Borrador';
                                        ?>
                                        <span class="badge bg-<?php echo $estado_class[$estado]; ?>"><?php echo htmlspecialchars($estado); ?></span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" onclick="verReporte(<?php echo htmlspecialchars(json_encode($rep)); ?>)" title="Ver Reporte">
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

    <!-- Modal para ver el reporte -->
    <div class="modal fade" id="reporteModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Contenido del Reporte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="reporteContenido">
                    <!-- El contenido del reporte se cargará aquí con JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verReporte(reporte) {
            const contenido = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Fecha del Informe:</strong> ${new Date(reporte.fecha_informe).toLocaleDateString('es-CO')}</p>
                        <p><strong>Estudiante:</strong> ${reporte.primer_apellido} ${reporte.primer_nombre}</p>
                        <p><strong>Identificación:</strong> ${reporte.identificacion}</p>
                        <p><strong>Grado / Grupo:</strong> ${reporte.grado_nombre} ${reporte.grupo_nombre}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Tipo de Informe:</strong> ${reporte.tipo_informe}</p>
                        <p><strong>Estado:</strong> ${reporte.estado}</p>
                        <p><strong>Psicólogo:</strong> ${reporte.psicologo_nombre || 'N/A'}</p>
                    </div>
                </div>
                <hr>
                <h6>Resumen Ejecutivo</h6>
                <div class="border p-3 bg-light">
                    <p>${reporte.resumen_ejecutivo || 'No se proporcionó un resumen.'}</p>
                </div>
                <h6>Antecedentes Relevantes</h6>
                <div class="border p-3 bg-light">
                    <p>${reporte.antecedentes_relevantes || 'No se proporcionaron antecedentes.'}</p>
                </div>
                <h6>Evaluaciones Realizadas</h6>
                <div class="border p-3 bg-light">
                    <p>${reporte.evaluaciones_realizadas || 'No se detallaron evaluaciones.'}</p>
                </div>
                <h6>Diagnósticos</h6>
                <div class="border p-3 bg-light">
                    <p>${reporte.diagnosticos || 'No se proporcionaron diagnósticos.'}</p>
                </div>
                <h6>Plan de Intervención</h6>
                <div class="border p-3 bg-light">
                    <p>${reporte.plan_intervencion || 'No se detalló un plan de intervención.'}</p>
                </div>
                <h6>Recomendaciones</h6>
                <div class="border p-3 bg-light">
                    <p>${reporte.recomendaciones || 'No se proporcionaron recomendaciones.'}</p>
                </div>
            `;
            document.getElementById('reporteContenido').innerHTML = contenido;
            new bootstrap.Modal(document.getElementById('reporteModal')).show();
        }
    </script>
</body>
</html>