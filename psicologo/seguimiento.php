<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../bootstrap.php';
// Verificar sesión y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role']) !== 'psicologo') {
    header('Location: ../index.php');
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Obtener parámetros
 $remision_id = isset($_GET['remision_id']) ? $_GET['remision_id'] : null;
 $historia_clinica_id = isset($_GET['historia_clinica_id']) ? $_GET['historia_clinica_id'] : null;

// Construir consulta base
 $query = "SELECT s.*, e.primer_nombre, e.primer_apellido, e.identificacion, 
          r.id as remision_id, hc.id as historia_clinica_id
          FROM psicologia_seguimiento s 
          JOIN estudiantes e ON s.estudiante_id = e.id 
          LEFT JOIN psicologia_remisiones r ON s.remision_id = r.id 
          LEFT JOIN psicologia_historia_clinica hc ON s.estudiante_id = hc.estudiante_id 
          WHERE s.psicologo_id = :psicologo_id";

 $params = array(':psicologo_id' => $_SESSION['user_id']);

// Agregar filtros si se proporcionan
if ($remision_id) {
    $query .= " AND s.remision_id = :remision_id";
    $params[':remision_id'] = $remision_id;
}

if ($historia_clinica_id) {
    $query .= " AND s.estudiante_id IN (SELECT estudiante_id FROM psicologia_historia_clinica WHERE id = :historia_clinica_id)";
    $params[':historia_clinica_id'] = $historia_clinica_id;
}

 $query .= " ORDER BY s.fecha_sesion DESC";

 $stmt = $db->prepare($query);
 $stmt->execute($params);
 $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener estudiantes para el formulario
 $query = "SELECT id, primer_nombre, primer_apellido, identificacion FROM estudiantes ORDER BY primer_apellido, primer_nombre";
 $stmt = $db->query($query);
 $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener remisiones para el formulario
 $query = "SELECT r.id, e.primer_nombre, e.primer_apellido, e.identificacion 
          FROM psicologia_remisiones r 
          JOIN estudiantes e ON r.estudiante_id = e.id 
          WHERE r.psicologo_asignado_id = :psicologo_id 
          ORDER BY r.fecha_remision DESC";
 $stmt = $db->prepare($query);
 $stmt->bindParam(':psicologo_id', $_SESSION['user_id']);
 $stmt->execute();
 $remisiones = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table th { background-color: #f8f9fa; }
        .badge { font-size: 0.8em; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        .timeline::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            width: 2px;
            height: 100%;
            background: #e9ecef;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #007bff;
            transform: translateX(-50%);
        }
        .timeline-content {
            position: relative;
            width: 45%;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .timeline-item:nth-child(odd) .timeline-content {
            margin-left: auto;
        }
        .timeline-date {
            position: absolute;
            top: 0;
            width: 45%;
            text-align: right;
            font-weight: bold;
            color: #6c757d;
        }
        .timeline-item:nth-child(odd) .timeline-date {
            left: 0;
        }
        .timeline-item:nth-child(even) .timeline-date {
            right: 0;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><i class="fas fa-chart-line me-2"></i>Seguimiento</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevoSeguimientoModal">
                <i class="fas fa-plus me-1"></i>Nuevo Seguimiento
            </button>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Filtros</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="seguimiento.php">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="remision_id" class="form-label">Remisión</label>
                            <select class="form-select" id="remision_id" name="remision_id">
                                <option value="">Todas las remisiones</option>
                                <?php foreach ($remisiones as $remision): ?>
                                    <option value="<?php echo $remision['id']; ?>" <?php echo ($remision_id == $remision['id']) ? 'selected' : ''; ?>>
                                        <?php echo $remision['primer_apellido'] . ' ' . $remision['primer_nombre'] . ' - ' . $remision['identificacion']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="historia_clinica_id" class="form-label">Historia Clínica</label>
                            <select class="form-select" id="historia_clinica_id" name="historia_clinica_id">
                                <option value="">Todas las historias clínicas</option>
                                <?php
                                $query = "SELECT hc.id, e.primer_nombre, e.primer_apellido, e.identificacion 
                                          FROM psicologia_historia_clinica hc 
                                          JOIN estudiantes e ON hc.estudiante_id = e.id 
                                          WHERE hc.psicologo_asignado_id = :psicologo_id 
                                          ORDER BY hc.fecha_apertura DESC";
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(':psicologo_id', $_SESSION['user_id']);
                                $stmt->execute();
                                $historias = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($historias as $historia): ?>
                                    <option value="<?php echo $historia['id']; ?>" <?php echo ($historia_clinica_id == $historia['id']) ? 'selected' : ''; ?>>
                                        <?php echo $historia['primer_apellido'] . ' ' . $historia['primer_nombre'] . ' - ' . $historia['identificacion']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Aplicar Filtros</button>
                            <a href="seguimiento.php" class="btn btn-secondary">Limpiar Filtros</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Vista de Línea de Tiempo -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Vista de Línea de Tiempo</h5>
            </div>
            <div class="card-body">
                <div class="timeline" id="timeline">
                    <?php if (count($seguimientos) > 0): ?>
                        <?php foreach ($seguimientos as $seguimiento): ?>
                            <div class="timeline-item">
                                <div class="timeline-date">
                                    <?php echo date('d/m/Y', strtotime($seguimiento['fecha_sesion'])); ?>
                                </div>
                                <div class="timeline-content">
                                    <h6><?php echo $seguimiento['tipo_intervencion']; ?></h6>
                                    <p class="mb-1"><strong>Estudiante:</strong> <?php echo $seguimiento['primer_nombre'] . ' ' . $seguimiento['primer_apellido']; ?></p>
                                    <p class="mb-1"><strong>Avances:</strong> <?php echo substr($seguimiento['avances_logrados'], 0, 100) . '...'; ?></p>
                                    <button class="btn btn-sm btn-outline-primary" onclick="verSeguimiento(<?php echo $seguimiento['id']; ?>)">
                                        Ver Detalles
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center">No hay seguimientos registrados</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Vista de Lista -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Lista de Seguimientos</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Estudiante</th>
                                <th>Identificación</th>
                                <th>Fecha Sesión</th>
                                <th>Tipo Intervención</th>
                                <th>Próxima Revisión</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($seguimientos as $seguimiento): ?>
                            <tr>
                                <td><?php echo $seguimiento['id']; ?></td>
                                <td><?php echo $seguimiento['primer_nombre'] . ' ' . $seguimiento['primer_apellido']; ?></td>
                                <td><?php echo $seguimiento['identificacion']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($seguimiento['fecha_sesion'])); ?></td>
                                <td><?php echo $seguimiento['tipo_intervencion']; ?></td>
                                <td><?php echo $seguimiento['proxima_revision'] ? date('d/m/Y', strtotime($seguimiento['proxima_revision'])) : 'N/A'; ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="verSeguimiento(<?php echo $seguimiento['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="editarSeguimiento(<?php echo $seguimiento['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarSeguimiento(<?php echo $seguimiento['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nuevo Seguimiento -->
    <div class="modal fade" id="nuevoSeguimientoModal" tabindex="-1" aria-labelledby="nuevoSeguimientoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="nuevoSeguimientoModalLabel">Nuevo Seguimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="nuevoSeguimientoForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                        <option value="<?php echo $estudiante['id']; ?>">
                                            <?php echo $estudiante['primer_apellido'] . ' ' . $estudiante['primer_nombre'] . ' - ' . $estudiante['identificacion']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="remision_id" class="form-label">Remisión Asociada (Opcional)</label>
                                <select class="form-select" id="remision_id_form">
                                    <option value="">Seleccione una remisión (opcional)</option>
                                    <?php foreach ($remisiones as $remision): ?>
                                        <option value="<?php echo $remision['id']; ?>">
                                            <?php echo $remision['primer_apellido'] . ' ' . $remision['primer_nombre'] . ' - ' . $remision['identificacion']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_sesion" class="form-label">Fecha de Sesión</label>
                                <input type="date" class="form-control" id="fecha_sesion" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="proxima_revision" class="form-label">Próxima Revisión</label>
                                <input type="date" class="form-control" id="proxima_revision">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="tipo_intervencion" class="form-label">Tipo de Intervención</label>
                            <select class="form-select" id="tipo_intervencion" required>
                                <option value="">Seleccione un tipo</option>
                                <option value="Evaluación">Evaluación</option>
                                <option value="Orientación">Orientación</option>
                                <option value="Terapia Individual">Terapia Individual</option>
                                <option value="Terapia Familiar">Terapia Familiar</option>
                                <option value="Intervención Grupal">Intervención Grupal</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="objetivo_sesion" class="form-label">Objetivo de la Sesión</label>
                            <textarea class="form-control" id="objetivo_sesion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="desarrollo_sesion" class="form-label">Desarrollo de la Sesión</label>
                            <textarea class="form-control" id="desarrollo_sesion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones_conducta" class="form-label">Observaciones de Conducta</label>
                            <textarea class="form-control" id="observaciones_conducta" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="avances_logrados" class="form-label">Avances Logrados</label>
                            <textarea class="form-control" id="avances_logrados" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="recomendaciones_sesion" class="form-label">Recomendaciones de la Sesión</label>
                            <textarea class="form-control" id="recomendaciones_sesion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="documentos_evidencia" class="form-label">Documentos de Evidencia (URLs separadas por coma)</label>
                            <input type="text" class="form-control" id="documentos_evidencia" placeholder="URL1, URL2, URL3...">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarSeguimiento()">Guardar Seguimiento</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Seguimiento -->
    <div class="modal fade" id="verSeguimientoModal" tabindex="-1" aria-labelledby="verSeguimientoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verSeguimientoModalLabel">Detalles de Seguimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detallesSeguimiento">
                    <!-- Los detalles se cargarán dinámicamente -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-warning" id="btnEditarSeguimiento">Editar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Seguimiento -->
    <div class="modal fade" id="editarSeguimientoModal" tabindex="-1" aria-labelledby="editarSeguimientoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editarSeguimientoModalLabel">Editar Seguimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editarSeguimientoForm">
                        <input type="hidden" id="editar_seguimiento_id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="editar_fecha_sesion" class="form-label">Fecha de Sesión</label>
                                <input type="date" class="form-control" id="editar_fecha_sesion" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="editar_proxima_revision" class="form-label">Próxima Revisión</label>
                                <input type="date" class="form-control" id="editar_proxima_revision">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editar_tipo_intervencion" class="form-label">Tipo de Intervención</label>
                            <select class="form-select" id="editar_tipo_intervencion" required>
                                <option value="">Seleccione un tipo</option>
                                <option value="Evaluación">Evaluación</option>
                                <option value="Orientación">Orientación</option>
                                <option value="Terapia Individual">Terapia Individual</option>
                                <option value="Terapia Familiar">Terapia Familiar</option>
                                <option value="Intervención Grupal">Intervención Grupal</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="editar_objetivo_sesion" class="form-label">Objetivo de la Sesión</label>
                            <textarea class="form-control" id="editar_objetivo_sesion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editar_desarrollo_sesion" class="form-label">Desarrollo de la Sesión</label>
                            <textarea class="form-control" id="editar_desarrollo_sesion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editar_observaciones_conducta" class="form-label">Observaciones de Conducta</label>
                            <textarea class="form-control" id="editar_observaciones_conducta" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editar_avances_logrados" class="form-label">Avances Logrados</label>
                            <textarea class="form-control" id="editar_avances_logrados" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editar_recomendaciones_sesion" class="form-label">Recomendaciones de la Sesión</label>
                            <textarea class="form-control" id="editar_recomendaciones_sesion" rows="4"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="actualizarSeguimiento()">Actualizar Seguimiento</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Establecer fecha actual por defecto
        document.getElementById('fecha_sesion').valueAsDate = new Date();

        // Función para ver detalles de un seguimiento
        function verSeguimiento(id) {
            fetch(`../api/psicologia_seguimiento.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const seguimiento = data.seguimiento;
                        let html = `
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>ID Seguimiento:</strong> ${seguimiento.id}<br>
                                    <strong>Estudiante:</strong> ${seguimiento.primer_nombre} ${seguimiento.primer_apellido}<br>
                                    <strong>Identificación:</strong> ${seguimiento.identificacion}<br>
                                    <strong>Fecha Sesión:</strong> ${new Date(seguimiento.fecha_sesion).toLocaleDateString()}
                                </div>
                                <div class="col-md-6">
                                    <strong>Próxima Revisión:</strong> ${seguimiento.proxima_revision ? new Date(seguimiento.proxima_revision).toLocaleDateString() : 'N/A'}<br>
                                    <strong>Tipo Intervención:</strong> ${seguimiento.tipo_intervencion}
                                </div>
                            </div>
                            <div class="mb-3">
                                <strong>Objetivo de la Sesión:</strong><br>
                                <p>${seguimiento.objetivo_sesion || 'N/A'}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Desarrollo de la Sesión:</strong><br>
                                <p>${seguimiento.desarrollo_sesion || 'N/A'}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Observaciones de Conducta:</strong><br>
                                <p>${seguimiento.observaciones_conducta || 'N/A'}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Avances Logrados:</strong><br>
                                <p>${seguimiento.avances_logrados || 'N/A'}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Recomendaciones de la Sesión:</strong><br>
                                <p>${seguimiento.recomendaciones_sesion || 'N/A'}</p>
                            </div>
                        `;
                        
                        // Agregar documentos de evidencia si existen
                        if (seguimiento.documentos_evidencia) {
                            const documentos = JSON.parse(seguimiento.documentos_evidencia);
                            if (documentos && documentos.length > 0) {
                                html += '<div class="mb-3"><strong>Documentos de Evidencia:</strong><br>';
                                documentos.forEach(doc => {
                                    html += `<a href="${doc}" target="_blank" class="d-block">${doc}</a>`;
                                });
                                html += '</div>';
                            }
                        }
                        
                        document.getElementById('detallesSeguimiento').innerHTML = html;
                        document.getElementById('btnEditarSeguimiento').onclick = function() {
                            editarSeguimiento(seguimiento.id);
                        };
                        
                        const modal = new bootstrap.Modal(document.getElementById('verSeguimientoModal'));
                        modal.show();
                    } else {
                        alert('Error al cargar los detalles del seguimiento');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles del seguimiento');
                });
        }

        // Función para editar un seguimiento
        function editarSeguimiento(id) {
            fetch(`../api/psicologia_seguimiento.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const seguimiento = data.seguimiento;
                        
                        document.getElementById('editar_seguimiento_id').value = seguimiento.id;
                        document.getElementById('editar_fecha_sesion').value = seguimiento.fecha_sesion;
                        document.getElementById('editar_proxima_revision').value = seguimiento.proxima_revision || '';
                        document.getElementById('editar_tipo_intervencion').value = seguimiento.tipo_intervencion;
                        document.getElementById('editar_objetivo_sesion').value = seguimiento.objetivo_sesion || '';
                        document.getElementById('editar_desarrollo_sesion').value = seguimiento.desarrollo_sesion || '';
                        document.getElementById('editar_observaciones_conducta').value = seguimiento.observaciones_conducta || '';
                        document.getElementById('editar_avances_logrados').value = seguimiento.avances_logrados || '';
                        document.getElementById('editar_recomendaciones_sesion').value = seguimiento.recomendaciones_sesion || '';
                        
                        const modal = new bootstrap.Modal(document.getElementById('editarSeguimientoModal'));
                        modal.show();
                    } else {
                        alert('Error al cargar los detalles del seguimiento');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles del seguimiento');
                });
        }

        // Función para eliminar un seguimiento
        function eliminarSeguimiento(id) {
            if (confirm('¿Está seguro de eliminar este seguimiento? Esta acción no se puede deshacer.')) {
                fetch(`../api/psicologia_seguimiento.php?id=${id}`, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Seguimiento eliminado correctamente');
                        location.reload();
                    } else {
                        alert('Error al eliminar el seguimiento');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al eliminar el seguimiento');
                });
            }
        }

        // Función para guardar un nuevo seguimiento
        function guardarSeguimiento() {
            const form = document.getElementById('nuevoSeguimientoForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const seguimiento = {
                estudiante_id: document.getElementById('estudiante').value,
                remision_id: document.getElementById('remision_id_form').value || null,
                fecha_sesion: document.getElementById('fecha_sesion').value,
                proxima_revision: document.getElementById('proxima_revision').value || null,
                tipo_intervencion: document.getElementById('tipo_intervencion').value,
                objetivo_sesion: document.getElementById('objetivo_sesion').value,
                desarrollo_sesion: document.getElementById('desarrollo_sesion').value,
                observaciones_conducta: document.getElementById('observaciones_conducta').value,
                avances_logrados: document.getElementById('avances_logrados').value,
                recomendaciones_sesion: document.getElementById('recomendaciones_sesion').value,
                psicologo_id: <?php echo $_SESSION['user_id']; ?>
            };

            // Procesar documentos de evidencia
            const documentosInput = document.getElementById('documentos_evidencia').value;
            if (documentosInput) {
                const documentos = documentosInput.split(',').map(doc => doc.trim());
                seguimiento.documentos_evidencia = JSON.stringify(documentos);
            }

            fetch('../api/psicologia_seguimiento.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(seguimiento)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Seguimiento guardado correctamente');
                    location.reload();
                } else {
                    alert('Error al guardar el seguimiento');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar el seguimiento');
            });
        }

        // Función para actualizar un seguimiento
        function actualizarSeguimiento() {
            const form = document.getElementById('editarSeguimientoForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const seguimiento = {
                id: document.getElementById('editar_seguimiento_id').value,
                fecha_sesion: document.getElementById('editar_fecha_sesion').value,
                proxima_revision: document.getElementById('editar_proxima_revision').value || null,
                tipo_intervencion: document.getElementById('editar_tipo_intervencion').value,
                objetivo_sesion: document.getElementById('editar_objetivo_sesion').value,
                desarrollo_sesion: document.getElementById('editar_desarrollo_sesion').value,
                observaciones_conducta: document.getElementById('editar_observaciones_conducta').value,
                avances_logrados: document.getElementById('editar_avances_logrados').value,
                recomendaciones_sesion: document.getElementById('editar_recomendaciones_sesion').value
            };

            fetch('../api/psicologia_seguimiento.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(seguimiento)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Seguimiento actualizado correctamente');
                    location.reload();
                } else {
                    alert('Error al actualizar el seguimiento');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al actualizar el seguimiento');
            });
        }
    </script>
</body>
</html>