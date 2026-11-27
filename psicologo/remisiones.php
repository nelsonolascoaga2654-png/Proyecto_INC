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

// Obtener datos de remisiones
 $query = "SELECT r.*, e.primer_nombre, e.primer_apellido, e.identificacion, d.primer_nombre as docente_nombre, d.primer_apellido as docente_apellido 
          FROM psicologia_remisiones r 
          JOIN estudiantes e ON r.estudiante_id = e.id 
          JOIN docentes d ON r.docente_remitente_id = d.id 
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
    <title>Remisiones - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table th { background-color: #f8f9fa; }
        .badge { font-size: 0.8em; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><i class="fas fa-comments me-2"></i>Remisiones</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevaRemisionModal">
                <i class="fas fa-plus me-1"></i>Nueva Remisión
            </button>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Estudiante</th>
                                <th>Identificación</th>
                                <th>Docente Remitente</th>
                                <th>Fecha</th>
                                <th>Motivo</th>
                                <th>Urgencia</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($remisiones as $remision): ?>
                            <tr>
                                <td><?php echo $remision['id']; ?></td>
                                <td><?php echo $remision['primer_nombre'] . ' ' . $remision['primer_apellido']; ?></td>
                                <td><?php echo $remision['identificacion']; ?></td>
                                <td><?php echo $remision['docente_nombre'] . ' ' . $remision['docente_apellido']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($remision['fecha_remision'])); ?></td>
                                <td><?php echo $remision['motivo_remision']; ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $remision['urgencia'] == 'Alta' ? 'danger' : 
                                             ($remision['urgencia'] == 'Media' ? 'warning' : 'info'); 
                                    ?>">
                                        <?php echo $remision['urgencia']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $remision['estado'] == 'Pendiente' ? 'warning' : 
                                             ($remision['estado'] == 'En Proceso' ? 'info' : 
                                             ($remision['estado'] == 'Atendida' ? 'success' : 'secondary')); 
                                    ?>">
                                        <?php echo $remision['estado']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="verRemision(<?php echo $remision['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success" onclick="atenderRemision(<?php echo $remision['id']; ?>)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="seguimientoRemision(<?php echo $remision['id']; ?>)">
                                            <i class="fas fa-chart-line"></i>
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

    <!-- Modal Nueva Remisión -->
    <div class="modal fade" id="nuevaRemisionModal" tabindex="-1" aria-labelledby="nuevaRemisionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="nuevaRemisionModalLabel">Nueva Remisión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="nuevaRemisionForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php
                                    $query = "SELECT id, primer_nombre, primer_apellido, identificacion FROM estudiantes ORDER BY primer_apellido, primer_nombre";
                                    $stmt = $db->query($query);
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . $row['id'] . '">' . $row['primer_apellido'] . ' ' . $row['primer_nombre'] . ' - ' . $row['identificacion'] . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="docente_remitente" class="form-label">Docente Remitente</label>
                                <select class="form-select" id="docente_remitente" required>
                                    <option value="">Seleccione un docente</option>
                                    <?php
                                    $query = "SELECT id, primer_nombre, primer_apellido FROM docentes ORDER BY primer_apellido, primer_nombre";
                                    $stmt = $db->query($query);
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . $row['id'] . '">' . $row['primer_apellido'] . ' ' . $row['primer_nombre'] . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_remision" class="form-label">Fecha de Remisión</label>
                                <input type="date" class="form-control" id="fecha_remision" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="motivo_remision" class="form-label">Motivo de Remisión</label>
                                <select class="form-select" id="motivo_remision" required>
                                    <option value="">Seleccione un motivo</option>
                                    <option value="Problemas Conducta">Problemas Conducta</option>
                                    <option value="Dificultades Aprendizaje">Dificultades Aprendizaje</option>
                                    <option value="Problemas Emocionales">Problemas Emocionales</option>
                                    <option value="Situación Familiar">Situación Familiar</option>
                                    <option value="Relación con Pares">Relación con Pares</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion_situacion" class="form-label">Descripción de la Situación</label>
                            <textarea class="form-control" id="descripcion_situacion" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones_docente" class="form-label">Observaciones del Docente</label>
                            <textarea class="form-control" id="observaciones_docente" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="acciones_realizadas" class="form-label">Acciones Realizadas</label>
                            <textarea class="form-control" id="acciones_realizadas" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="urgencia" class="form-label">Nivel de Urgencia</label>
                            <select class="form-select" id="urgencia" required>
                                <option value="Baja">Baja</option>
                                <option value="Media" selected>Media</option>
                                <option value="Alta">Alta</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarRemision()">Guardar Remisión</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Remisión -->
    <div class="modal fade" id="verRemisionModal" tabindex="-1" aria-labelledby="verRemisionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verRemisionModalLabel">Detalles de Remisión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detallesRemision">
                    <!-- Los detalles se cargarán dinámicamente -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" id="btnAtenderRemision">Atender Remisión</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Establecer fecha actual por defecto
        document.getElementById('fecha_remision').valueAsDate = new Date();

        // Función para ver detalles de una remisión
        function verRemision(id) {
            fetch(`../api/psicologia_remisiones.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const remision = data.remision;
                        let html = `
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>ID Remisión:</strong> ${remision.id}<br>
                                    <strong>Estudiante:</strong> ${remision.primer_nombre} ${remision.primer_apellido}<br>
                                    <strong>Identificación:</strong> ${remision.identificacion}<br>
                                    <strong>Fecha Remisión:</strong> ${new Date(remision.fecha_remision).toLocaleDateString()}
                                </div>
                                <div class="col-md-6">
                                    <strong>Docente Remitente:</strong> ${remision.docente_nombre} ${remision.docente_apellido}<br>
                                    <strong>Motivo:</strong> ${remision.motivo_remision}<br>
                                    <strong>Urgencia:</strong> <span class="badge bg-${remision.urgencia === 'Alta' ? 'danger' : (remision.urgencia === 'Media' ? 'warning' : 'info')}">${remision.urgencia}</span><br>
                                    <strong>Estado:</strong> <span class="badge bg-${remision.estado === 'Pendiente' ? 'warning' : (remision.estado === 'En Proceso' ? 'info' : (remision.estado === 'Atendida' ? 'success' : 'secondary'))}">${remision.estado}</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <strong>Descripción de la Situación:</strong><br>
                                <p>${remision.descripcion_situacion}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Observaciones del Docente:</strong><br>
                                <p>${remision.observaciones_docente || 'N/A'}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Acciones Realizadas:</strong><br>
                                <p>${remision.acciones_realizadas || 'N/A'}</p>
                            </div>
                        `;
                        
                        document.getElementById('detallesRemision').innerHTML = html;
                        document.getElementById('btnAtenderRemision').onclick = function() {
                            atenderRemision(remision.id);
                        };
                        
                        const modal = new bootstrap.Modal(document.getElementById('verRemisionModal'));
                        modal.show();
                    } else {
                        alert('Error al cargar los detalles de la remisión');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles de la remisión');
                });
        }

        // Función para atender una remisión
        function atenderRemision(id) {
            if (confirm('¿Está seguro de marcar esta remisión como "En Proceso"?')) {
                fetch(`../api/psicologia_remisiones.php`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: id,
                        estado: 'En Proceso'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Remisión actualizada correctamente');
                        location.reload();
                    } else {
                        alert('Error al actualizar la remisión');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al actualizar la remisión');
                });
            }
        }

        // Función para ver seguimiento de una remisión
        function seguimientoRemision(id) {
            window.location.href = `seguimiento.php?remision_id=${id}`;
        }

        // Función para guardar una nueva remisión
        function guardarRemision() {
            const form = document.getElementById('nuevaRemisionForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const remision = {
                estudiante_id: document.getElementById('estudiante').value,
                docente_remitente_id: document.getElementById('docente_remitente').value,
                fecha_remision: document.getElementById('fecha_remision').value,
                motivo_remision: document.getElementById('motivo_remision').value,
                descripcion_situacion: document.getElementById('descripcion_situacion').value,
                observaciones_docente: document.getElementById('observaciones_docente').value,
                acciones_realizadas: document.getElementById('acciones_realizadas').value,
                urgencia: document.getElementById('urgencia').value,
                psicologo_asignado_id: <?php echo $_SESSION['user_id']; ?>
            };

            fetch('../api/psicologia_remisiones.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(remision)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Remisión guardada correctamente');
                    location.reload();
                } else {
                    alert('Error al guardar la remisión');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar la remisión');
            });
        }
    </script>
</body>
</html>