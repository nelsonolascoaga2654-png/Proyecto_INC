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

// Procesar operaciones POST, PUT, DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'crear':
            // Crear nueva historia clínica
            try {
                $query = "INSERT INTO psicologia_historia_clinica 
                          (estudiante_id, remision_id, fecha_apertura, estado, motivo_consulta_principal, 
                          resumen_historial, evolucion_clinica, diagnosticos_principales, planes_tratamiento, 
                          documentos_adjuntos, documentos_clinicos, psicologo_asignado_id) 
                          VALUES 
                          (:estudiante_id, :remision_id, :fecha_apertura, :estado, :motivo_consulta_principal, 
                          :resumen_historial, :evolucion_clinica, :diagnosticos_principales, :planes_tratamiento, 
                          :documentos_adjuntos, :documentos_clinicos, :psicologo_asignado_id)";
                
                $stmt = $db->prepare($query);
                
                // Vincular parámetros
                $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
                $stmt->bindParam(':remision_id', $_POST['remision_id']);
                $stmt->bindParam(':fecha_apertura', $_POST['fecha_apertura']);
                $stmt->bindParam(':estado', $_POST['estado']);
                $stmt->bindParam(':motivo_consulta_principal', $_POST['motivo_consulta_principal']);
                $stmt->bindParam(':resumen_historial', $_POST['resumen_historial']);
                $stmt->bindParam(':evolucion_clinica', $_POST['evolucion_clinica']);
                $stmt->bindParam(':diagnosticos_principales', $_POST['diagnosticos_principales']);
                $stmt->bindParam(':planes_tratamiento', $_POST['planes_tratamiento']);
                $stmt->bindParam(':documentos_adjuntos', $_POST['documentos_adjuntos']);
                $stmt->bindParam(':documentos_clinicos', $_POST['documentos_clinicos']);
                $stmt->bindParam(':psicologo_asignado_id', $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $mensaje = "Historia clínica creada correctamente";
                } else {
                    $error = "Error al crear la historia clínica";
                }
            } catch (PDOException $e) {
                $error = "Error en la base de datos: " . $e->getMessage();
            }
            break;
            
        case 'actualizar':
            // Actualizar historia clínica existente
            try {
                $query = "UPDATE psicologia_historia_clinica SET 
                          fecha_apertura = :fecha_apertura, 
                          fecha_cierre = :fecha_cierre, 
                          estado = :estado, 
                          motivo_consulta_principal = :motivo_consulta_principal, 
                          resumen_historial = :resumen_historial, 
                          evolucion_clinica = :evolucion_clinica, 
                          diagnosticos_principales = :diagnosticos_principales, 
                          planes_tratamiento = :planes_tratamiento, 
                          documentos_adjuntos = :documentos_adjuntos, 
                          documentos_clinicos = :documentos_clinicos
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                
                // Vincular parámetros
                $stmt->bindParam(':id', $_POST['id']);
                $stmt->bindParam(':fecha_apertura', $_POST['fecha_apertura']);
                $stmt->bindParam(':fecha_cierre', $_POST['fecha_cierre']);
                $stmt->bindParam(':estado', $_POST['estado']);
                $stmt->bindParam(':motivo_consulta_principal', $_POST['motivo_consulta_principal']);
                $stmt->bindParam(':resumen_historial', $_POST['resumen_historial']);
                $stmt->bindParam(':evolucion_clinica', $_POST['evolucion_clinica']);
                $stmt->bindParam(':diagnosticos_principales', $_POST['diagnosticos_principales']);
                $stmt->bindParam(':planes_tratamiento', $_POST['planes_tratamiento']);
                $stmt->bindParam(':documentos_adjuntos', $_POST['documentos_adjuntos']);
                $stmt->bindParam(':documentos_clinicos', $_POST['documentos_clinicos']);
                
                if ($stmt->execute()) {
                    $mensaje = "Historia clínica actualizada correctamente";
                } else {
                    $error = "Error al actualizar la historia clínica";
                }
            } catch (PDOException $e) {
                $error = "Error en la base de datos: " . $e->getMessage();
            }
            break;
            
        case 'cerrar':
            // Cerrar historia clínica
            try {
                $fecha_cierre = date('Y-m-d');
                $query = "UPDATE psicologia_historia_clinica SET 
                          estado = 'Cerrada', 
                          fecha_cierre = :fecha_cierre
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $_POST['id']);
                $stmt->bindParam(':fecha_cierre', $fecha_cierre);
                
                if ($stmt->execute()) {
                    $mensaje = "Historia clínica cerrada correctamente";
                } else {
                    $error = "Error al cerrar la historia clínica";
                }
            } catch (PDOException $e) {
                $error = "Error en la base de datos: " . $e->getMessage();
            }
            break;
    }
}

// Obtener datos de historias clínicas
 $query = "SELECT hc.*, e.primer_nombre, e.primer_apellido, e.identificacion 
          FROM psicologia_historia_clinica hc 
          JOIN estudiantes e ON hc.estudiante_id = e.id 
          WHERE hc.psicologo_asignado_id = :psicologo_id 
          ORDER BY hc.fecha_apertura DESC";
 $stmt = $db->prepare($query);
 $stmt->bindParam(':psicologo_id', $_SESSION['user_id']);
 $stmt->execute();
 $historias = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Historia Clínica - CIN</title>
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
        .document-item {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .document-item:hover {
            background-color: #f8f9fa;
        }
        .tab-content {
            padding: 20px 0;
        }
        .nav-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #6c757d;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            color: #007bff;
            border-bottom-color: #007bff;
            background-color: transparent;
        }
        .nav-tabs .nav-link:hover {
            border-bottom-color: #e9ecef;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><i class="fas fa-file-medical me-2"></i>Historia Clínica</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevaHistoriaModal">
                <i class="fas fa-plus me-1"></i>Nueva Historia Clínica
            </button>
        </div>

        <!-- Mensajes de éxito o error -->
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Filtros</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="historia_clinica.php">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="estado_filtro" class="form-label">Estado</label>
                            <select class="form-select" id="estado_filtro" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="Activa" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'Activa') ? 'selected' : ''; ?>>Activa</option>
                                <option value="Inactiva" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'Inactiva') ? 'selected' : ''; ?>>Inactiva</option>
                                <option value="Cerrada" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'Cerrada') ? 'selected' : ''; ?>>Cerrada</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="estudiante_filtro" class="form-label">Estudiante</label>
                            <select class="form-select" id="estudiante_filtro" name="estudiante_id">
                                <option value="">Todos los estudiantes</option>
                                <?php foreach ($estudiantes as $estudiante): ?>
                                    <option value="<?php echo $estudiante['id']; ?>" <?php echo (isset($_GET['estudiante_id']) && $_GET['estudiante_id'] == $estudiante['id']) ? 'selected' : ''; ?>>
                                        <?php echo $estudiante['primer_apellido'] . ' ' . $estudiante['primer_nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Aplicar Filtros</button>
                            <a href="historia_clinica.php" class="btn btn-secondary">Limpiar Filtros</a>
                        </div>
                    </div>
                </form>
            </div>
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
                                <th>Fecha Apertura</th>
                                <th>Fecha Cierre</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historias as $historia): ?>
                            <tr>
                                <td><?php echo $historia['id']; ?></td>
                                <td><?php echo $historia['primer_nombre'] . ' ' . $historia['primer_apellido']; ?></td>
                                <td><?php echo $historia['identificacion']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($historia['fecha_apertura'])); ?></td>
                                <td><?php echo $historia['fecha_cierre'] ? date('d/m/Y', strtotime($historia['fecha_cierre'])) : 'N/A'; ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $historia['estado'] == 'Activa' ? 'success' : 
                                             ($historia['estado'] == 'Inactiva' ? 'warning' : 'secondary'); 
                                    ?>">
                                        <?php echo $historia['estado']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="verHistoria(<?php echo $historia['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="seguimientoHistoria(<?php echo $historia['id']; ?>)">
                                            <i class="fas fa-chart-line"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="editarHistoria(<?php echo $historia['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="cerrarHistoria(<?php echo $historia['id']; ?>)">
                                            <i class="fas fa-times"></i>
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

    <!-- Modal Nueva Historia Clínica -->
    <div class="modal fade" id="nuevaHistoriaModal" tabindex="-1" aria-labelledby="nuevaHistoriaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="nuevaHistoriaModalLabel">Nueva Historia Clínica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="nuevaHistoriaForm" method="POST" action="historia_clinica.php">
                        <input type="hidden" name="action" value="crear">
                        <ul class="nav nav-tabs" id="historiaTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button" role="tab" aria-controls="datos" aria-selected="true">Datos Generales</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="consulta-tab" data-bs-toggle="tab" data-bs-target="#consulta" type="button" role="tab" aria-controls="consulta" aria-selected="false">Consulta</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="historial-tab" data-bs-toggle="tab" data-bs-target="#historial" type="button" role="tab" aria-controls="historial" aria-selected="false">Historial</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="diagnostico-tab" data-bs-toggle="tab" data-bs-target="#diagnostico" type="button" role="tab" aria-controls="diagnostico" aria-selected="false">Diagnóstico</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tratamiento-tab" data-bs-toggle="tab" data-bs-target="#tratamiento" type="button" role="tab" aria-controls="tratamiento" aria-selected="false">Tratamiento</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="documentos-tab" data-bs-toggle="tab" data-bs-target="#documentos" type="button" role="tab" aria-controls="documentos" aria-selected="false">Documentos</button>
                            </li>
                        </ul>
                        <div class="tab-content" id="historiaTabsContent">
                            <div class="tab-pane fade show active" id="datos" role="tabpanel" aria-labelledby="datos-tab">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="estudiante_id" class="form-label">Estudiante</label>
                                        <select class="form-select" id="estudiante_id" name="estudiante_id" required>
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
                                        <select class="form-select" id="remision_id" name="remision_id">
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
                                        <label for="fecha_apertura" class="form-label">Fecha de Apertura</label>
                                        <input type="date" class="form-control" id="fecha_apertura" name="fecha_apertura" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="estado" class="form-label">Estado</label>
                                        <select class="form-select" id="estado" name="estado" required>
                                            <option value="Activa" selected>Activa</option>
                                            <option value="Inactiva">Inactiva</option>
                                            <option value="Cerrada">Cerrada</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="consulta" role="tabpanel" aria-labelledby="consulta-tab">
                                <div class="mb-3">
                                    <label for="motivo_consulta_principal" class="form-label">Motivo de Consulta Principal</label>
                                    <textarea class="form-control" id="motivo_consulta_principal" name="motivo_consulta_principal" rows="4" required></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="historial" role="tabpanel" aria-labelledby="historial-tab">
                                <div class="mb-3">
                                    <label for="resumen_historial" class="form-label">Resumen del Historial</label>
                                    <textarea class="form-control" id="resumen_historial" name="resumen_historial" rows="4"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="evolucion_clinica" class="form-label">Evolución Clínica</label>
                                    <textarea class="form-control" id="evolucion_clinica" name="evolucion_clinica" rows="4"></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="diagnostico" role="tabpanel" aria-labelledby="diagnostico-tab">
                                <div class="mb-3">
                                    <label for="diagnosticos_principales" class="form-label">Diagnósticos Principales</label>
                                    <textarea class="form-control" id="diagnosticos_principales" name="diagnosticos_principales" rows="4"></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="tratamiento" role="tabpanel" aria-labelledby="tratamiento-tab">
                                <div class="mb-3">
                                    <label for="planes_tratamiento" class="form-label">Planes de Tratamiento</label>
                                    <textarea class="form-control" id="planes_tratamiento" name="planes_tratamiento" rows="4"></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="documentos" role="tabpanel" aria-labelledby="documentos-tab">
                                <div class="mb-3">
                                    <label for="documentos_adjuntos" class="form-label">Documentos Adjuntos (URLs separadas por coma)</label>
                                    <input type="text" class="form-control" id="documentos_adjuntos" name="documentos_adjuntos" placeholder="URL1, URL2, URL3...">
                                </div>
                                <div class="mb-3">
                                    <label for="documentos_clinicos" class="form-label">Documentos Clínicos (URLs separadas por coma)</label>
                                    <input type="text" class="form-control" id="documentos_clinicos" name="documentos_clinicos" placeholder="URL1, URL2, URL3...">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="nuevaHistoriaForm" class="btn btn-primary">Guardar Historia Clínica</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Historia Clínica -->
    <div class="modal fade" id="verHistoriaModal" tabindex="-1" aria-labelledby="verHistoriaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verHistoriaModalLabel">Detalles de Historia Clínica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs" id="verHistoriaTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="ver-datos-tab" data-bs-toggle="tab" data-bs-target="#ver-datos" type="button" role="tab" aria-controls="ver-datos" aria-selected="true">Datos Generales</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ver-consulta-tab" data-bs-toggle="tab" data-bs-target="#ver-consulta" type="button" role="tab" aria-controls="ver-consulta" aria-selected="false">Consulta</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ver-historial-tab" data-bs-toggle="tab" data-bs-target="#ver-historial" type="button" role="tab" aria-controls="ver-historial" aria-selected="false">Historial</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ver-diagnostico-tab" data-bs-toggle="tab" data-bs-target="#ver-diagnostico" type="button" role="tab" aria-controls="ver-diagnostico" aria-selected="false">Diagnóstico</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ver-tratamiento-tab" data-bs-toggle="tab" data-bs-target="#ver-tratamiento" type="button" role="tab" aria-controls="ver-tratamiento" aria-selected="false">Tratamiento</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ver-documentos-tab" data-bs-toggle="tab" data-bs-target="#ver-documentos" type="button" role="tab" aria-controls="ver-documentos" aria-selected="false">Documentos</button>
                        </li>
                    </ul>
                    <div class="tab-content" id="verHistoriaTabsContent">
                        <div class="tab-pane fade show active" id="ver-datos" role="tabpanel" aria-labelledby="ver-datos-tab">
                            <div id="datosGenerales">
                                <!-- Los datos generales se cargarán dinámicamente -->
                            </div>
                        </div>
                        <div class="tab-pane fade" id="ver-consulta" role="tabpanel" aria-labelledby="ver-consulta-tab">
                            <div id="motivoConsulta">
                                <!-- El motivo de consulta se cargará dinámicamente -->
                            </div>
                        </div>
                        <div class="tab-pane fade" id="ver-historial" role="tabpanel" aria-labelledby="ver-historial-tab">
                            <div id="resumenHistorial">
                                <!-- El resumen del historial se cargará dinámicamente -->
                            </div>
                        </div>
                        <div class="tab-pane fade" id="ver-diagnostico" role="tabpanel" aria-labelledby="ver-diagnostico-tab">
                            <div id="diagnosticosPrincipales">
                                <!-- Los diagnósticos principales se cargarán dinámicamente -->
                            </div>
                        </div>
                        <div class="tab-pane fade" id="ver-tratamiento" role="tabpanel" aria-labelledby="ver-tratamiento-tab">
                            <div id="planesTratamiento">
                                <!-- Los planes de tratamiento se cargarán dinámicamente -->
                            </div>
                        </div>
                        <div class="tab-pane fade" id="ver-documentos" role="tabpanel" aria-labelledby="ver-documentos-tab">
                            <div id="documentosAdjuntos">
                                <!-- Los documentos adjuntos se cargarán dinámicamente -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-info" id="btnSeguimientoHistoria">Ver Seguimiento</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Historia Clínica -->
    <div class="modal fade" id="editarHistoriaModal" tabindex="-1" aria-labelledby="editarHistoriaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editarHistoriaModalLabel">Editar Historia Clínica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editarHistoriaForm" method="POST" action="historia_clinica.php">
                        <input type="hidden" name="action" value="actualizar">
                        <input type="hidden" id="editar_historia_id" name="id">
                        <ul class="nav nav-tabs" id="editarHistoriaTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="editar-datos-tab" data-bs-toggle="tab" data-bs-target="#editar-datos" type="button" role="tab" aria-controls="editar-datos" aria-selected="true">Datos Generales</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="editar-consulta-tab" data-bs-toggle="tab" data-bs-target="#editar-consulta" type="button" role="tab" aria-controls="editar-consulta" aria-selected="false">Consulta</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="editar-historial-tab" data-bs-toggle="tab" data-bs-target="#editar-historial" type="button" role="tab" aria-controls="editar-historial" aria-selected="false">Historial</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="editar-diagnostico-tab" data-bs-toggle="tab" data-bs-target="#editar-diagnostico" type="button" role="tab" aria-controls="editar-diagnostico" aria-selected="false">Diagnóstico</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="editar-tratamiento-tab" data-bs-toggle="tab" data-bs-target="#editar-tratamiento" type="button" role="tab" aria-controls="editar-tratamiento" aria-selected="false">Tratamiento</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="editar-documentos-tab" data-bs-toggle="tab" data-bs-target="#editar-documentos" type="button" role="tab" aria-controls="editar-documentos" aria-selected="false">Documentos</button>
                            </li>
                        </ul>
                        <div class="tab-content" id="editarHistoriaTabsContent">
                            <div class="tab-pane fade show active" id="editar-datos" role="tabpanel" aria-labelledby="editar-datos-tab">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="editar_fecha_apertura" class="form-label">Fecha de Apertura</label>
                                        <input type="date" class="form-control" id="editar_fecha_apertura" name="fecha_apertura" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="editar_fecha_cierre" class="form-label">Fecha de Cierre</label>
                                        <input type="date" class="form-control" id="editar_fecha_cierre" name="fecha_cierre">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="editar_estado" class="form-label">Estado</label>
                                        <select class="form-select" id="editar_estado" name="estado" required>
                                            <option value="Activa">Activa</option>
                                            <option value="Inactiva">Inactiva</option>
                                            <option value="Cerrada">Cerrada</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="editar-consulta" role="tabpanel" aria-labelledby="editar-consulta-tab">
                                <div class="mb-3">
                                    <label for="editar_motivo_consulta_principal" class="form-label">Motivo de Consulta Principal</label>
                                    <textarea class="form-control" id="editar_motivo_consulta_principal" name="motivo_consulta_principal" rows="4" required></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="editar-historial" role="tabpanel" aria-labelledby="editar-historial-tab">
                                <div class="mb-3">
                                    <label for="editar_resumen_historial" class="form-label">Resumen del Historial</label>
                                    <textarea class="form-control" id="editar_resumen_historial" name="resumen_historial" rows="4"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="editar_evolucion_clinica" class="form-label">Evolución Clínica</label>
                                    <textarea class="form-control" id="editar_evolucion_clinica" name="evolucion_clinica" rows="4"></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="editar-diagnostico" role="tabpanel" aria-labelledby="editar-diagnostico-tab">
                                <div class="mb-3">
                                    <label for="editar_diagnosticos_principales" class="form-label">Diagnósticos Principales</label>
                                    <textarea class="form-control" id="editar_diagnosticos_principales" name="diagnosticos_principales" rows="4"></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="editar-tratamiento" role="tabpanel" aria-labelledby="editar-tratamiento-tab">
                                <div class="mb-3">
                                    <label for="editar_planes_tratamiento" class="form-label">Planes de Tratamiento</label>
                                    <textarea class="form-control" id="editar_planes_tratamiento" name="planes_tratamiento" rows="4"></textarea>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="editar-documentos" role="tabpanel" aria-labelledby="editar-documentos-tab">
                                <div class="mb-3">
                                    <label for="editar_documentos_adjuntos" class="form-label">Documentos Adjuntos (URLs separadas por coma)</label>
                                    <input type="text" class="form-control" id="editar_documentos_adjuntos" name="documentos_adjuntos" placeholder="URL1, URL2, URL3...">
                                </div>
                                <div class="mb-3">
                                    <label for="editar_documentos_clinicos" class="form-label">Documentos Clínicos (URLs separadas por coma)</label>
                                    <input type="text" class="form-control" id="editar_documentos_clinicos" name="documentos_clinicos" placeholder="URL1, URL2, URL3...">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="editarHistoriaForm" class="btn btn-primary">Actualizar Historia Clínica</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario oculto para cerrar historia -->
    <form id="cerrarHistoriaForm" method="POST" action="historia_clinica.php" style="display: none;">
        <input type="hidden" name="action" value="cerrar">
        <input type="hidden" id="cerrar_historia_id" name="id">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Establecer fecha actual por defecto
        document.getElementById('fecha_apertura').valueAsDate = new Date();

        // Función para ver detalles de una historia clínica
        function verHistoria(id) {
            // Realizar una petición AJAX para obtener los detalles de la historia clínica
            fetch(`historia_clinica_detalle.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const historia = data.historia;
                        
                        // Datos Generales
                        let datosHtml = `
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>ID Historia Clínica:</strong> ${historia.id}<br>
                                    <strong>Estudiante:</strong> ${historia.primer_nombre} ${historia.primer_apellido}<br>
                                    <strong>Identificación:</strong> ${historia.identificacion}<br>
                                    <strong>Fecha Apertura:</strong> ${new Date(historia.fecha_apertura).toLocaleDateString()}
                                </div>
                                <div class="col-md-6">
                                    <strong>Fecha Cierre:</strong> ${historia.fecha_cierre ? new Date(historia.fecha_cierre).toLocaleDateString() : 'N/A'}<br>
                                    <strong>Estado:</strong> <span class="badge bg-${historia.estado === 'Activa' ? 'success' : (historia.estado === 'Inactiva' ? 'warning' : 'secondary')}">${historia.estado}</span>
                                </div>
                            </div>
                        `;
                        document.getElementById('datosGenerales').innerHTML = datosHtml;
                        
                        // Motivo de Consulta
                        let consultaHtml = `
                            <div class="mb-3">
                                <strong>Motivo de Consulta Principal:</strong><br>
                                <p>${historia.motivo_consulta_principal}</p>
                            </div>
                        `;
                        document.getElementById('motivoConsulta').innerHTML = consultaHtml;
                        
                        // Historial
                        let historialHtml = `
                            <div class="mb-3">
                                <strong>Resumen del Historial:</strong><br>
                                <p>${historia.resumen_historial || 'N/A'}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Evolución Clínica:</strong><br>
                                <p>${historia.evolucion_clinica || 'N/A'}</p>
                            </div>
                        `;
                        document.getElementById('resumenHistorial').innerHTML = historialHtml;
                        
                        // Diagnóstico
                        let diagnosticoHtml = `
                            <div class="mb-3">
                                <strong>Diagnósticos Principales:</strong><br>
                                <p>${historia.diagnosticos_principales || 'N/A'}</p>
                            </div>
                        `;
                        document.getElementById('diagnosticosPrincipales').innerHTML = diagnosticoHtml;
                        
                        // Tratamiento
                        let tratamientoHtml = `
                            <div class="mb-3">
                                <strong>Planes de Tratamiento:</strong><br>
                                <p>${historia.planes_tratamiento || 'N/A'}</p>
                            </div>
                        `;
                        document.getElementById('planesTratamiento').innerHTML = tratamientoHtml;
                        
                        // Documentos
                        let documentosHtml = '';
                        
                        // Documentos Adjuntos
                        if (historia.documentos_adjuntos) {
                            const documentos = historia.documentos_adjuntos.split(',').map(doc => doc.trim());
                            if (documentos && documentos.length > 0) {
                                documentosHtml += '<div class="mb-3"><strong>Documentos Adjuntos:</strong><br>';
                                documentos.forEach(doc => {
                                    documentosHtml += `<div class="document-item">
                                        <span>${doc}</span>
                                        <a href="${doc}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-external-link-alt"></i></a>
                                    </div>`;
                                });
                                documentosHtml += '</div>';
                            }
                        }
                        
                        // Documentos Clínicos
                        if (historia.documentos_clinicos) {
                            const documentos = historia.documentos_clinicos.split(',').map(doc => doc.trim());
                            if (documentos && documentos.length > 0) {
                                documentosHtml += '<div class="mb-3"><strong>Documentos Clínicos:</strong><br>';
                                documentos.forEach(doc => {
                                    documentosHtml += `<div class="document-item">
                                        <span>${doc}</span>
                                        <a href="${doc}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-external-link-alt"></i></a>
                                    </div>`;
                                });
                                documentosHtml += '</div>';
                            }
                        }
                        
                        if (!documentosHtml) {
                            documentosHtml = '<p>No hay documentos adjuntos</p>';
                        }
                        
                        document.getElementById('documentosAdjuntos').innerHTML = documentosHtml;
                        
                        document.getElementById('btnSeguimientoHistoria').onclick = function() {
                            seguimientoHistoria(historia.id);
                        };
                        
                        const modal = new bootstrap.Modal(document.getElementById('verHistoriaModal'));
                        modal.show();
                    } else {
                        alert('Error al cargar los detalles de la historia clínica');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles de la historia clínica');
                });
        }

        // Función para editar una historia clínica
        function editarHistoria(id) {
            // Realizar una petición AJAX para obtener los detalles de la historia clínica
            fetch(`historia_clinica_detalle.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const historia = data.historia;
                        
                        document.getElementById('editar_historia_id').value = historia.id;
                        document.getElementById('editar_fecha_apertura').value = historia.fecha_apertura;
                        document.getElementById('editar_fecha_cierre').value = historia.fecha_cierre || '';
                        document.getElementById('editar_estado').value = historia.estado;
                        document.getElementById('editar_motivo_consulta_principal').value = historia.motivo_consulta_principal;
                        document.getElementById('editar_resumen_historial').value = historia.resumen_historial || '';
                        document.getElementById('editar_evolucion_clinica').value = historia.evolucion_clinica || '';
                        document.getElementById('editar_diagnosticos_principales').value = historia.diagnosticos_principales || '';
                        document.getElementById('editar_planes_tratamiento').value = historia.planes_tratamiento || '';
                        document.getElementById('editar_documentos_adjuntos').value = historia.documentos_adjuntos || '';
                        document.getElementById('editar_documentos_clinicos').value = historia.documentos_clinicos || '';
                        
                        const modal = new bootstrap.Modal(document.getElementById('editarHistoriaModal'));
                        modal.show();
                    } else {
                        alert('Error al cargar los detalles de la historia clínica');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles de la historia clínica');
                });
        }

        // Función para cerrar una historia clínica
        function cerrarHistoria(id) {
            if (confirm('¿Está seguro de cerrar esta historia clínica? Esta acción no se puede deshacer.')) {
                document.getElementById('cerrar_historia_id').value = id;
                document.getElementById('cerrarHistoriaForm').submit();
            }
        }

        // Función para ver seguimiento de una historia clínica
        function seguimientoHistoria(id) {
            window.location.href = `seguimiento.php?historia_clinica_id=${id}`;
        }
    </script>
</body>
</html>