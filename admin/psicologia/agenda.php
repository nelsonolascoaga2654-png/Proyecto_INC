<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Iniciar sesión
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

// Verificar permisos
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin' && $user_role !== 'psicologo') {
    header('Location: ../../unauthorized.php');
    exit();
}

// Conexión a la base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Procesar formulario de agregar/editar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            try {
                // Insertar evento/cita
                $query = "INSERT INTO psicologia_agenda (estudiante_id, psicologo_id, fecha_cita, tipo_actividad, descripcion, observaciones, estado) 
                          VALUES (:estudiante_id, :psicologo_id, :fecha_cita, :tipo_actividad, :descripcion, :observaciones, :estado)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
                $stmt->bindParam(':psicologo_id', $_POST['psicologo_id']);
                $stmt->bindParam(':fecha_cita', $_POST['fecha_cita']);
                $stmt->bindParam(':tipo_actividad', $_POST['tipo_actividad']);
                $stmt->bindParam(':descripcion', $_POST['descripcion']);
                $stmt->bindParam(':observaciones', $_POST['observaciones']);
                $stmt->bindParam(':estado', $_POST['estado']);
                $stmt->execute();
                
                header('Location: agenda.php?success=1');
                exit();
            } catch (Exception $e) {
                header('Location: agenda.php?error=1');
                exit();
            }
        } elseif ($_POST['action'] === 'edit') {
            try {
                // Actualizar evento/cita
                $query = "UPDATE psicologia_agenda 
                          SET estudiante_id = :estudiante_id, psicologo_id = :psicologo_id, fecha_cita = :fecha_cita, 
                              tipo_actividad = :tipo_actividad, descripcion = :descripcion, observaciones = :observaciones, estado = :estado
                          WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $_POST['id']);
                $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
                $stmt->bindParam(':psicologo_id', $_POST['psicologo_id']);
                $stmt->bindParam(':fecha_cita', $_POST['fecha_cita']);
                $stmt->bindParam(':tipo_actividad', $_POST['tipo_actividad']);
                $stmt->bindParam(':descripcion', $_POST['descripcion']);
                $stmt->bindParam(':observaciones', $_POST['observaciones']);
                $stmt->bindParam(':estado', $_POST['estado']);
                $stmt->execute();
                
                header('Location: agenda.php?success=2');
                exit();
            } catch (Exception $e) {
                header('Location: agenda.php?error=1');
                exit();
            }
        } elseif ($_POST['action'] === 'delete') {
            try {
                // Eliminar evento/cita
                $query = "DELETE FROM psicologia_agenda WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $_POST['id']);
                $stmt->execute();
                
                header('Location: agenda.php?success=3');
                exit();
            } catch (Exception $e) {
                header('Location: agenda.php?error=1');
                exit();
            }
        }
    }
}

// Obtener lista de eventos/citas - ESTA ES LA PARTE QUE FALTABA
 $query = "SELECT a.*, e.primer_nombre, e.primer_apellido, e.segundo_apellido, u.nombre as psicologo_nombre
          FROM psicologia_agenda a
          LEFT JOIN estudiantes e ON a.estudiante_id = e.id
          LEFT JOIN usuarios u ON a.psicologo_id = u.id
          ORDER BY a.fecha_cita DESC";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $eventos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de estudiantes
 $query = "SELECT id, primer_nombre, primer_apellido, segundo_apellido FROM estudiantes WHERE estado = 'Matriculado' ORDER BY primer_apellido, primer_nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de psicólogos
 $query = "SELECT id, nombre FROM usuarios WHERE rol_id = 6 AND status = 'Activo' ORDER BY nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $psicologos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Psicológica - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
        }
        
        .navbar-dark { background: var(--primary-color) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-primary { background-color: var(--primary-color); border-color: var(--primary-color); }
        .btn-primary:hover { background-color: var(--secondary-color); border-color: var(--secondary-color); }
        .table-responsive { border-radius: 10px; overflow: hidden; }
        .modal-content { border-radius: 15px; }
        
        /* Estilos para eventos según su estado */
        .event-past { background-color: #f8f9fa; opacity: 0.8; }
        .event-today { background-color: #e7f3ff; }
        .event-future { }
        
        /* Estilos para badges de estado */
        .status-programada { background-color: #0dcaf0; }
        .status-realizada { background-color: #198754; }
        .status-cancelada { background-color: #dc3545; }
        .status-reprogramada { background-color: #fd7e14; }
        
        .timeline {
            position: relative;
            padding: 20px 0;
        }
        .timeline::before {
            content: '';
            position: absolute;
            top: 0;
            left: 30px;
            height: 100%;
            width: 2px;
            background: #e9ecef;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
            padding-left: 70px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 22px;
            top: 5px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--primary-color);
            border: 2px solid white;
            box-shadow: 0 0 0 0 2px #e9ecef;
        }
        .timeline-date {
            position: absolute;
            left: 0;
            top: 0;
            width: 50px;
            text-align: right;
            font-size: 0.8rem;
            color: #6c757d;
        }
        .timeline-content {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
        }
        .timeline-title {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .timeline-content:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .quick-access-card {
            transition: all 0.3s ease;
            cursor: pointer;
            border-left: 4px solid var(--info-color);
        }
        .quick-access-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../admin_dashboard.php">
                <i class="fas fa-graduation-cap me-2"></i>
                <strong>COLEGIO INTEGRAL DEL NORTE 2025</strong>
            </a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3">
                    <i class="fas fa-user me-1"></i>
                    <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>
                <a href="../../logout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container-fluid py-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
            <h1 class="h2">
                <i class="fas fa-calendar-alt me-2 text-primary"></i>
                Agenda Psicológica
            </h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <button type="button" class="btn btn-sm btn-primary" id="toggleFormBtn">
                        <i class="fas fa-plus me-1"></i>Nueva Cita
                    </button>
                    <a href="../../admin_dashboard.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Volver
                    </a>
                </div>
            </div>
        </div>

        <!-- Accesos Directos -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card quick-access-card" onclick="location.href='remisiones.php'">
                    <div class="card-body text-center">
                        <i class="fas fa-file-medical fa-3x text-info mb-3"></i>
                        <h5>Remisiones</h5>
                        <p class="text-muted">Gestionar remisiones de estudiantes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card quick-access-card" onclick="location.href='historia_clinica.php'">
                    <div class="card-body text-center">
                        <i class="fas fa-notes-medical fa-3x text-success mb-3"></i>
                        <h5>Historia Clínica</h5>
                        <p class="text-muted">Historial clínico de estudiantes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card quick-access-card" onclick="location.href='seguimiento.php'">
                    <div class="card-body text-center">
                        <i class="fas fa-chart-line fa-3x text-warning mb-3"></i>
                        <h5>Seguimiento</h5>
                        <p class="text-muted">Seguimiento de casos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card quick-access-card" onclick="location.href='informe_integral.php'">
                    <div class="card-body text-center">
                        <i class="fas fa-file-medical-alt fa-3x text-primary mb-3"></i>
                        <h5>Informe Integral</h5>
                        <p class="text-muted">Generar informes completos</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mensajes de éxito/error -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php 
            if ($_GET['success'] == 1) echo "Cita agregada correctamente.";
            elseif ($_GET['success'] == 2) echo "Cita actualizada correctamente.";
            elseif ($_GET['success'] == 3) echo "Cita eliminada correctamente.";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            Ha ocurrido un error al procesar la cita. Por favor, inténtelo de nuevo.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Formulario Agregar (en lugar de modal) -->
        <div class="form-container" id="addFormContainer" style="display: none;">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Nueva Cita</h5>
                    <button type="button" class="btn-close" id="closeFormBtn"></button>
                </div>
                <form action="agenda.php" method="post">
                    <div class="card-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante_id" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante_id" name="estudiante_id" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                    <option value="<?php echo $estudiante['id']; ?>">
                                        <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . 
                                              ($estudiante['segundo_apellido'] ? $estudiante['segundo_apellido'] . ' ' : '') . 
                                              $estudiante['primer_nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="psicologo_id" class="form-label">Psicólogo</label>
                                <select class="form-select" id="psicologo_id" name="psicologo_id" required>
                                    <option value="">Seleccione un psicólogo</option>
                                    <?php foreach ($psicologos as $psicologo): ?>
                                    <option value="<?php echo $psicologo['id']; ?>">
                                        <?php echo htmlspecialchars($psicologo['nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_cita" class="form-label">Fecha y Hora</label>
                                <input type="datetime-local" class="form-control" id="fecha_cita" name="fecha_cita" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tipo_actividad" class="form-label">Tipo de Actividad</label>
                                <select class="form-select" id="tipo_actividad" name="tipo_actividad" required>
                                    <option value="">Seleccione un tipo</option>
                                    <option value="Sesión Individual">Sesión Individual</option>
                                    <option value="Sesión Grupal">Sesión Grupal</option>
                                    <option value="Entrevista Familiar">Entrevista Familiar</option>
                                    <option value="Reunión Docentes">Reunión Docentes</option>
                                    <option value="Otra Actividad">Otra Actividad</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="Programada">Programada</option>
                                    <option value="Realizada">Realizada</option>
                                    <option value="Cancelada">Cancelada</option>
                                    <option value="Reprogramada">Reprogramada</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-secondary" id="cancelFormBtn">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cita</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de eventos -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Eventos Programados</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Estudiante</th>
                                <th>Tipo de Actividad</th>
                                <th>Estado</th>
                                <th>Psicólogo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($eventos as $evento): 
                                $fecha_evento = new DateTime($evento['fecha_cita']);
                                $fecha_actual = new DateTime();
                                $clase_fila = '';
                                
                                if ($fecha_evento < $fecha_actual) {
                                    $clase_fila = 'event-past';
                                } elseif ($fecha_evento->format('Y-m-d') == $fecha_actual->format('Y-m-d')) {
                                    $clase_fila = 'event-today';
                                } else {
                                    $clase_fila = 'event-future';
                                }
                                
                                $clase_estado = '';
                                if ($evento['estado'] == 'Programada') $clase_estado = 'status-programada';
                                elseif ($evento['estado'] == 'Realizada') $clase_estado = 'status-realizada';
                                elseif ($evento['estado'] == 'Cancelada') $clase_estado = 'status-cancelada';
                                elseif ($evento['estado'] == 'Reprogramada') $clase_estado = 'status-reprogramada';
                            ?>
                            <tr class="<?php echo $clase_fila; ?>">
                                <td><?php echo date('d/m/Y H:i', strtotime($evento['fecha_cita'])); ?></td>
                                <td>
                                    <?php 
                                    if ($evento['estudiante_id']) {
                                        echo htmlspecialchars($evento['primer_apellido'] . ' ' . 
                                              ($evento['segundo_apellido'] ? $evento['segundo_apellido'] . ' ' : '') . 
                                              $evento['primer_nombre']);
                                    } else {
                                        echo '<span class="text-muted">Sin estudiante asignado</span>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($evento['tipo_actividad']); ?></td>
                                <td><span class="badge <?php echo $clase_estado; ?>"><?php echo htmlspecialchars($evento['estado']); ?></span></td>
                                <td><?php echo htmlspecialchars($evento['psicologo_nombre']); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $evento['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $evento['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $evento['id']; ?>">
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
    </main>

    <!-- Modales para cada evento (Ver, Editar, Eliminar) -->
    <?php foreach ($eventos as $evento): ?>
    <!-- Modal Ver -->
    <div class="modal fade" id="viewModal<?php echo $evento['id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo $evento['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel<?php echo $evento['id']; ?>">Detalles de la Cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Fecha y Hora:</strong>
                            <p><?php echo date('d/m/Y H:i', strtotime($evento['fecha_cita'])); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Estado:</strong>
                            <p><span class="badge <?php echo $clase_estado; ?>"><?php echo htmlspecialchars($evento['estado']); ?></span></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Estudiante:</strong>
                            <p>
                                <?php 
                                if ($evento['estudiante_id']) {
                                    echo htmlspecialchars($evento['primer_apellido'] . ' ' . 
                                          ($evento['segundo_apellido'] ? $evento['segundo_apellido'] . ' ' : '') . 
                                          $evento['primer_nombre']);
                                } else {
                                    echo '<span class="text-muted">Sin estudiante asignado</span>';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Psicólogo:</strong>
                            <p><?php echo htmlspecialchars($evento['psicologo_nombre']); ?></p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Descripción:</strong>
                        <p><?php echo nl2br(htmlspecialchars($evento['descripcion'] ?? 'Sin descripción')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Observaciones:</strong>
                        <p><?php echo nl2br(htmlspecialchars($evento['observaciones'] ?? 'Sin observaciones')); ?></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar -->
    <div class="modal fade" id="editModal<?php echo $evento['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $evento['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel<?php echo $evento['id']; ?>">Editar Cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="agenda.php" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?php echo $evento['id']; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante_id_edit<?php echo $evento['id']; ?>" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante_id_edit<?php echo $evento['id']; ?>" name="estudiante_id" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                    <option value="<?php echo $estudiante['id']; ?>" <?php echo $evento['estudiante_id'] == $estudiante['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . 
                                              ($estudiante['segundo_apellido'] ? $estudiante['segundo_apellido'] . ' ' : '') . 
                                              $estudiante['primer_nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_cita_edit<?php echo $evento['id']; ?>" class="form-label">Fecha y Hora</label>
                                <input type="datetime-local" class="form-control" id="fecha_cita_edit<?php echo $evento['id']; ?>" name="fecha_cita" 
                                       value="<?php echo date('Y-m-d\TH:i', strtotime($evento['fecha_cita'])); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tipo_actividad_edit<?php echo $evento['id']; ?>" class="form-label">Tipo de Actividad</label>
                                <select class="form-select" id="tipo_actividad_edit<?php echo $evento['id']; ?>" name="tipo_actividad" required>
                                    <option value="">Seleccione un tipo</option>
                                    <option value="Sesión Individual" <?php echo $evento['tipo_actividad'] == 'Sesión Individual' ? 'selected' : ''; ?>>Sesión Individual</option>
                                    <option value="Sesión Grupal" <?php echo $evento['tipo_actividad'] == 'Sesión Grupal' ? 'selected' : ''; ?>>Sesión Grupal</option>
                                    <option value="Entrevista Familiar" <?php echo $evento['tipo_actividad'] == 'Entrevista Familiar' ? 'selected' : ''; ?>>Entrevista Familiar</option>
                                    <option value="Reunión Docentes" <?php echo $evento['tipo_actividad'] == 'Reunión Docentes' ? 'selected' : ''; ?>>Reunión Docentes</option>
                                    <option value="Otra Actividad" <?php echo $evento['tipo_actividad'] == 'Otra Actividad' ? 'selected' : ''; ?>>Otra Actividad</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="estado_edit<?php echo $evento['id']; ?>" class="form-label">Estado</label>
                                <select class="form-select" id="estado_edit<?php echo $evento['id']; ?>" name="estado" required>
                                    <option value="Programada" <?php echo $evento['estado'] == 'Programada' ? 'selected' : ''; ?>>Programada</option>
                                    <option value="Realizada" <?php echo $evento['estado'] == 'Realizada' ? 'selected' : ''; ?>>Realizada</option>
                                    <option value="Cancelada" <?php echo $evento['estado'] == 'Cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                    <option value="Reprogramada" <?php echo $evento['estado'] == 'Reprogramada' ? 'selected' : ''; ?>>Reprogramada</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion_edit<?php echo $evento['id']; ?>" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion_edit<?php echo $evento['id']; ?>" name="descripcion" rows="4"><?php echo htmlspecialchars($evento['descripcion'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones_edit<?php echo $evento['id']; ?>" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones_edit<?php echo $evento['id']; ?>" name="observaciones" rows="3"><?php echo htmlspecialchars($evento['observaciones'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="modal fade" id="deleteModal<?php echo $evento['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $evento['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel<?php echo $evento['id']; ?>">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Está seguro de que desea eliminar esta cita?</p>
                    <p><strong>Fecha y Hora:</strong> <?php echo date('d/m/Y H:i', strtotime($evento['fecha_cita'])); ?></p>
                    <p><strong>Estudiante:</strong> 
                        <?php 
                        if ($evento['estudiante_id']) {
                            echo htmlspecialchars($evento['primer_apellido'] . ' ' . 
                                  ($evento['segundo_apellido'] ? $evento['segundo_apellido'] . ' ' : '') . 
                                  $evento['primer_nombre']);
                        } else {
                            echo '<span class="text-muted">Sin estudiante asignado</span>';
                        }
                        ?>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form action="agenda.php" method="post" style="display: inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $evento['id']; ?>">
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar/Ocultar formulario de agregar
        document.getElementById('toggleFormBtn').addEventListener('click', function() {
            document.getElementById('addFormContainer').style.display = 'block';
            window.scrollTo({ top: document.getElementById('addFormContainer').offsetTop - 20, behavior: 'smooth' });
        });

        document.getElementById('closeFormBtn').addEventListener('click', function() {
            document.getElementById('addFormContainer').style.display = 'none';
        });

        document.getElementById('cancelFormBtn').addEventListener('click', function() {
            document.getElementById('addFormContainer').style.display = 'none';
        });
    </script>
</body>
</html>