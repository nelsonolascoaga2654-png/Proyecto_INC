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

// Conexión a la base de datos y al sistema de auditoría
require_once 'auditoria_psicologia.php';
 $database = Database::getInstance();
 $db = $database->getConnection();

// Procesar formulario de agregar/editar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            // Iniciar transacción
            $db->beginTransaction();
            
            try {
                // Insertar seguimiento
                $query = "INSERT INTO psicologia_seguimiento (remision_id, estudiante_id, psicologo_id, fecha_sesion, tipo_intervencion, objetivo_sesion, desarrollo_sesion, observaciones_conducta, avances_logrados, recomendaciones_sesion, proxima_sesion) 
                          VALUES (:remision_id, :estudiante_id, :psicologo_id, :fecha_sesion, :tipo_intervencion, :objetivo_sesion, :desarrollo_sesion, :observaciones_conducta, :avances_logrados, :recomendaciones_sesion, :proxima_sesion)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':remision_id', empty($_POST['remision_id']) ? null : $_POST['remision_id']);
                $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
                $stmt->bindParam(':psicologo_id', $_POST['psicologo_id']);
                $stmt->bindParam(':fecha_sesion', $_POST['fecha_sesion']);
                $stmt->bindParam(':tipo_intervencion', $_POST['tipo_intervencion']);
                $stmt->bindParam(':objetivo_sesion', $_POST['objetivo_sesion']);
                $stmt->bindParam(':desarrollo_sesion', $_POST['desarrollo_sesion']);
                $stmt->bindParam(':observaciones_conducta', $_POST['observaciones_conducta']);
                $stmt->bindParam(':avances_logrados', $_POST['avances_logrados']);
                $stmt->bindParam(':recomendaciones_sesion', $_POST['recomendaciones_sesion']);
                $stmt->bindParam(':proxima_sesion', empty($_POST['proxima_sesion']) ? null : $_POST['proxima_sesion']);
                $stmt->execute();
                
                $seguimiento_id = $db->lastInsertId();
                
                // Procesar archivos adjuntos si existen
                if (!empty($_FILES['documentos_adjuntos']['name'][0])) {
                    $documentos = [];
                    $upload_dir = '../../uploads/psicologia/seguimientos/';
                    
                    // Crear directorio si no existe
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    foreach ($_FILES['documentos_adjuntos']['name'] as $key => $name) {
                        if ($_FILES['documentos_adjuntos']['error'][$key] === UPLOAD_ERR_OK) {
                            $tmp_name = $_FILES['documentos_adjuntos']['tmp_name'][$key];
                            $file_name = time() . '_' . basename($name);
                            $upload_file = $upload_dir . $file_name;
                            
                            if (move_uploaded_file($tmp_name, $upload_file)) {
                                $documentos[] = [
                                    'nombre_original' => $name,
                                    'nombre_archivo' => $file_name,
                                    'tipo' => $_FILES['documentos_adjuntos']['type'][$key],
                                    'tamano' => $_FILES['documentos_adjuntos']['size'][$key]
                                ];
                            }
                        }
                    }
                    
                    if (!empty($documentos)) {
                        $documentos_json = json_encode($documentos);
                        $query = "UPDATE psicologia_seguimiento SET documentos_evidencia = :documentos WHERE id = :seguimiento_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':documentos', $documentos_json);
                        $stmt->bindParam(':seguimiento_id', $seguimiento_id);
                        $stmt->execute();
                    }
                }
                
                // Registrar acceso a información confidencial si el seguimiento está asociado a una historia clínica
                if (!empty($_POST['remision_id'])) {
                    $query = "SELECT hc.id FROM psicologia_historia_clinica hc
                              WHERE hc.estudiante_id = :estudiante_id AND hc.estado = 'Activa'";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
                    $stmt->execute();
                    $historia = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($historia) {
                        registrarAccesoConfidencial($_SESSION['user_id'], $historia['id'], 'ver', 'Acceso desde seguimiento');
                    }
                }
                
                $db->commit();
                header('Location: seguimiento.php?success=1');
                exit();
            } catch (Exception $e) {
                $db->rollBack();
                header('Location: seguimiento.php?error=1');
                exit();
            }
        } elseif ($_POST['action'] === 'edit') {
            // Similar proceso para edición
            $query = "UPDATE psicologia_seguimiento 
                      SET remision_id = :remision_id, estudiante_id = :estudiante_id, psicologo_id = :psicologo_id, fecha_sesion = :fecha_sesion, tipo_intervencion = :tipo_intervencion, objetivo_sesion = :objetivo_sesion, desarrollo_sesion = :desarrollo_sesion, 
                          observaciones_conducta = :observaciones_conducta, avances_logrados = :avances_logrados, recomendaciones_sesion = :recomendaciones_sesion, proxima_sesion = :proxima_sesion
                      WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $_POST['id']);
            $stmt->bindParam(':remision_id', empty($_POST['remision_id']) ? null : $_POST['remision_id']);
            $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
            $stmt->bindParam(':psicologo_id', $_POST['psicologo_id']);
            $stmt->bindParam(':fecha_sesion', $_POST['fecha_sesion']);
            $stmt->bindParam(':tipo_intervencion', $_POST['tipo_intervencion']);
            $stmt->bindParam(':objetivo_sesion', $_POST['objetivo_sesion']);
            $stmt->bindParam(':desarrollo_sesion', $_POST['desarrollo_sesion']);
            $stmt->bindParam(':observaciones_conducta', $_POST['observaciones_conducta']);
            $stmt->bindParam(':avances_logrados', $_POST['avances_logrados']);
            $stmt->bindParam(':recomendaciones_sesion', $_POST['recomendaciones_sesion']);
            $stmt->bindParam(':proxima_sesion', empty($_POST['proxima_sesion']) ? null : $_POST['proxima_sesion']);
            $stmt->execute();
            
            // Procesar archivos adjuntos si existen
            if (!empty($_FILES['documentos_adjuntos']['name'][0])) {
                // Obtener documentos existentes
                $query = "SELECT documentos_evidencia FROM psicologia_seguimiento WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $_POST['id']);
                $stmt->execute();
                $seguimiento = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $documentos = [];
                if ($seguimiento['documentos_evidencia']) {
                    $documentos = json_decode($seguimiento['documentos_evidencia'], true);
                }
                
                $upload_dir = '../../uploads/psicologia/seguimientos/';
                
                // Crear directorio si no existe
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                foreach ($_FILES['documentos_adjuntos']['name'] as $key => $name) {
                    if ($_FILES['documentos_adjuntos']['error'][$key] === UPLOAD_ERR_OK) {
                        $tmp_name = $_FILES['documentos_adjuntos']['tmp_name'][$key];
                        $file_name = time() . '_' . basename($name);
                        $upload_file = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($tmp_name, $upload_file)) {
                            $documentos[] = [
                                'nombre_original' => $name,
                                'nombre_archivo' => $file_name,
                                'tipo' => $_FILES['documentos_adjuntos']['type'][$key],
                                'tamano' => $_FILES['documentos_adjuntos']['size'][$key]
                            ];
                        }
                    }
                }
                
                if (!empty($documentos)) {
                    $documentos_json = json_encode($documentos);
                    $query = "UPDATE psicologia_seguimiento SET documentos_evidencia = :documentos WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':documentos', $documentos_json);
                    $stmt->bindParam(':id', $_POST['id']);
                    $stmt->execute();
                }
            }
            
            header('Location: seguimiento.php?success=2');
            exit();
        } elseif ($_POST['action'] === 'delete') {
            $query = "DELETE FROM psicologia_seguimiento WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $_POST['id']);
            $stmt->execute();
            header('Location: seguimiento.php?success=3');
            exit();
        }
    }
}

// Obtener lista de seguimientos
 $query = "SELECT s.*, e.primer_nombre, e.primer_apellido, e.segundo_apellido, u.nombre as psicologo_nombre
          FROM psicologia_seguimiento s
          LEFT JOIN estudiantes e ON s.estudiante_id = e.id
          LEFT JOIN usuarios u ON s.psicologo_id = u.id
          ORDER BY s.fecha_sesion DESC";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

// Obtener lista de remisiones
 $query = "SELECT r.id, e.primer_nombre, e.primer_apellido, e.segundo_apellido
          FROM psicologia_remisiones r
          LEFT JOIN estudiantes e ON r.estudiante_id = e.id
          WHERE r.estado IN ('Pendiente', 'En Proceso')
          ORDER BY r.fecha_remision DESC";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $remisiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener seguimiento para editar
 $seguimiento_editar = null;
if (isset($_GET['edit'])) {
    $query = "SELECT * FROM psicologia_seguimiento WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['edit']);
    $stmt->execute();
    $seguimiento_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener documentos adjuntos si existen
    if ($seguimiento_editar && $seguimiento_editar['documentos_evidencia']) {
        $seguimiento_editar['documentos'] = json_decode($seguimiento_editar['documentos_evidencia'], true);
    }
    
    // Obtener permisos de acceso si existen
    if ($seguimiento_editar && $seguimiento_editar['permisos_acceso']) {
        $seguimiento_editar['permisos'] = json_decode($seguimiento_editar['permisos_acceso'], true);
    }
}

// Obtener seguimiento para ver
 $seguimiento_ver = null;
if (isset($_GET['view'])) {
    $query = "SELECT s.*, e.primer_nombre, e.primer_apellido, e.segundo_apellido, u.nombre as psicologo_nombre
              FROM psicologia_seguimiento s
              LEFT JOIN estudiantes e ON s.estudiante_id = e.id
              LEFT JOIN usuarios u ON s.psicologo_id = u.id
              WHERE s.id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['view']);
    $stmt->execute();
    $seguimiento_ver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener documentos adjuntos si existen
    if ($seguimiento_ver && $seguimiento_ver['documentos_evidencia']) {
        $seguimiento_ver['documentos'] = json_decode($seguimiento_ver['documentos_evidencia'], true);
    }
    
    // Obtener permisos de acceso si existen
    if ($seguimiento_ver && $seguimiento_ver['permisos_acceso']) {
        $seguimiento_ver['permisos'] = json_decode($seguimiento_ver['permisos_acceso'], true);
    }
    
    // Registrar acceso a información confidencial
    registrarAccesoConfidencial($_SESSION['user_id'], $seguimiento_ver['id'], 'ver', 'Acceso desde seguimiento');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento Psicológico - CIN</title>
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
        .intervencion-evaluacion { background-color: #d1ecf1; }
        .intervencion-orientacion { background-color: #d4edda; }
        .intervencion-terapia-individual { background-color: #fff3cd; }
        .intervencion-terapia-familiar { background-color: #f8d7da; }
        .intervencion-intervencion-grupal { background-color: #e2e3e5; }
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
                <i class="fas fa-chart-line me-2 text-primary"></i>
                Seguimiento Psicológico
            </h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <button type="button" class="btn btn-sm btn-primary" id="toggleFormBtn">
                        <i class="fas fa-plus me-1"></i>Nuevo Seguimiento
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
                <div class="card quick-access-card" onclick="location.href='agenda.php'">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-alt fa-3x text-warning mb-3"></i>
                        <h5>Agenda</h5>
                        <p class="text-muted">Gestionar citas y sesiones</p>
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
            if ($_GET['success'] == 1) echo "Seguimiento agregado correctamente.";
            elseif ($_GET['success'] == 2) echo "Seguimiento actualizado correctamente.";
            elseif ($_GET['success'] == 3) echo "Seguimiento eliminado correctamente.";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            Ha ocurrido un error al procesar el seguimiento. Por favor, inténtelo de nuevo.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Formulario Agregar (en lugar de modal) -->
        <div class="form-container" id="addFormContainer">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Nuevo Seguimiento</h5>
                    <button type="button" class="btn-close" id="closeFormBtn"></button>
                </div>
                <form action="seguimiento.php" method="post" enctype="multipart/form-data">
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
                                <label for="fecha_sesion" class="form-label">Fecha de Sesión</label>
                                <input type="date" class="form-control" id="fecha_sesion" name="fecha_sesion" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tipo_intervencion" class="form-label">Tipo de Intervención</label>
                                <select class="form-select" id="tipo_intervencion" name="tipo_intervencion" required>
                                    <option value="">Seleccione un tipo</option>
                                    <option value="Evaluación">Evaluación</option>
                                    <option value="Orientación">Orientación</option>
                                    <option value="Terapia Individual">Terapia Individual</option>
                                    <option value="Terapia Familiar">Terapia Familiar</option>
                                    <option value="Intervención Grupal">Intervención Grupal</option>
                                    <option value="Otra Actividad">Otra Actividad</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="remision_id" class="form-label">Remisión Asociada (opcional)</label>
                                <select class="form-select" id="remision_id" name="remision_id">
                                    <option value="">Sin remisión asociada</option>
                                    <?php foreach ($remisiones as $remision): ?>
                                    <option value="<?php echo $remision['id']; ?>">
                                        <?php echo htmlspecialchars($remision['primer_apellido'] . ' ' . 
                                              ($remision['segundo_apellido'] ? $remision['segundo_apellido'] . ' ' : '') . 
                                              $remision['primer_nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="proxima_sesion" class="form-label">Próxima Sesión</label>
                                <input type="date" class="form-control" id="proxima_sesion" name="proxima_sesion">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="objetivo_sesion" class="form-label">Objetivo de la Sesión</label>
                            <textarea class="form-control" id="objetivo_sesion" name="objetivo_sesion" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="desarrollo_sesion" class="form-label">Desarrollo de la Sesión</label>
                            <textarea class="form-control" id="desarrollo_sesion" name="desarrollo_sesion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones_conducta" class="form-label">Observaciones de la Conducta</label>
                            <textarea class="form-control" id="observaciones_conducta" name="observaciones_conducta" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="avances_logrados" class="form-label">Avances Logrados</label>
                            <textarea class="form-control" id="avances_logrados" name="avances_logrados" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="recomendaciones_sesion" class="form-label">Recomendaciones de la Sesión</label>
                            <textarea class="form-control" id="recomendaciones_sesion" name="recomendaciones_sesion" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="documentos_adjuntos" class="form-label">Documentos de Evidencia</label>
                            <input type="file" class="form-control" id="documentos_adjuntos" name="documentos_adjuntos[]" multiple>
                            <div class="form-text">Puede adjuntar múltiples archivos (PDF, imágenes, etc.)</div>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Nota:</strong> Este reporte será enviado al docente seleccionado con las recomendaciones y estrategias necesarias para apoyar al estudiante en el entorno escolar.
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-secondary" id="cancelFormBtn">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de seguimientos -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Lista de Seguimientos</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Fecha Sesión</th>
                                <th>Estudiante</th>
                                <th>Tipo Intervención</th>
                                <th>Psicólogo</th>
                                <th>Próxima Sesión</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($seguimientos as $seguimiento): 
                                $clase_intervencion = '';
                                if ($seguimiento['tipo_intervencion'] == 'Evaluación') $clase_intervencion = 'intervencion-evaluacion';
                                elseif ($seguimiento['tipo_intervencion'] == 'Orientación') $clase_intervencion = 'intervencion-orientacion';
                                elseif ($seguimiento['tipo_intervencion'] == 'Terapia Individual') $clase_intervencion = 'intervencion-terapia-individual';
                                elseif ($seguimiento['tipo_intervencion'] == 'Terapia Familiar') $clase_intervencion = 'intervencion-terapia-familiar';
                                elseif ($seguimiento['tipo_intervencion'] == 'Intervención Grupal') $clase_intervencion = 'intervencion-intervencion-grupal';
                            ?>
                            <tr class="<?php echo $clase_intervencion; ?>">
                                <td><?php echo date('d/m/Y', strtotime($seguimiento['fecha_sesion'])); ?></td>
                                <td>
                                    <?php 
                                    if ($seguimiento['estudiante_id']) {
                                        echo htmlspecialchars($seguimiento['primer_apellido'] . ' ' . 
                                              ($seguimiento['segundo_apellido'] ? $seguimiento['segundo_apellido'] . ' ' : '') . 
                                              $seguimiento['primer_nombre']);
                                    } else {
                                        echo '<span class="text-muted">Sin estudiante asignado</span>';
                                    }
                                    ?>
                                </td>
                                <td><span class="badge <?php echo $clase_intervencion; ?>"><?php echo htmlspecialchars($seguimiento['tipo_intervencion']); ?></span></td>
                                <td><?php echo htmlspecialchars($seguimiento['psicologo_nombre']); ?></td>
                                <td><?php echo $seguimiento['proxima_sesion'] ? date('d/m/Y', strtotime($seguimiento['proxima_sesion'])) : '-'; ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" onclick="location.href='seguimiento.php?view=<?php echo $seguimiento['id']; ?>'">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" onclick="location.href='seguimiento.php?edit=<?php echo $seguimiento['id']; ?>'">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $seguimiento['id']; ?>">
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

    <!-- Modales para cada seguimiento (Ver, Editar, Eliminar) -->
    <?php foreach ($seguimientos as $seguimiento): ?>
    <!-- Modal Ver -->
    <div class="modal fade" id="viewModal<?php echo $seguimiento['id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo $seguimiento['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel<?php echo $seguimiento['id']; ?>">Detalles del Seguimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Fecha de Sesión:</strong>
                            <p><?php echo date('d/m/Y H:i', strtotime($seguimiento['fecha_sesion'])); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Tipo de Intervención:</strong>
                            <p><span class="badge <?php echo $clase_intervencion; ?>"><?php echo htmlspecialchars($seguimiento['tipo_intervencion']); ?></span></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Estudiante:</strong>
                            <p>
                                <?php 
                                if ($seguimiento['estudiante_id']) {
                                    echo htmlspecialchars($seguimiento['primer_apellido'] . ' ' . 
                                          ($seguimiento['segundo_apellido'] ? $seguimiento['segundo_apellido'] . ' ' : '') . 
                                          $seguimiento['primer_nombre']);
                                } else {
                                    echo '<span class="text-muted">Sin estudiante asignado</span>';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Psicólogo:</strong>
                            <p><?php echo htmlspecialchars($seguimiento['psicologo_nombre']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Próxima Sesión:</strong>
                            <p><?php echo $seguimiento['proxima_sesion'] ? date('d/m/Y', strtotime($seguimiento['proxima_sesion'])) : '-'; ?></p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Objetivo de la Sesión:</strong>
                        <p><?php echo nl2br(htmlspecialchars($seguimiento['objetivo_sesion'] ?? 'Sin objetivo definido')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Observaciones de la Conducta:</strong>
                        <p><?php echo nl2br(htmlspecialchars($seguimiento['observaciones_conducta'] ?? 'Sin observaciones')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Avances Logrados:</strong>
                        <p><?php echo nl2br(htmlspecialchars($seguimiento['avances_logrados'] ?? 'Sin avances registrados')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Recomendaciones de la Sesión:</strong>
                        <p><?php echo nl2br(htmlspecialchars($seguimiento['recomendaciones_sesion'] ?? 'Sin recomendaciones')); ?></p>
                    </div>
                    
                    <!-- Documentos adjuntos -->
                    <?php if (!empty($seguimiento['documentos_evidencia'])): ?>
                    <div class="mb-3">
                        <strong>Documentos de Evidencia:</strong>
                        <?php 
                        $documentos = json_decode($seguimiento['documentos_evidencia']);
                        if (!empty($documentos)):
                        ?>
                        <div class="mt-2">
                            <?php foreach ($documentos as $documento): ?>
                            <div class="file-item">
                                <i class="fas fa-file-shield"></i>
                                <a href="../../uploads/psicologia/seguimientos/<?php echo $documento->nombre_archivo; ?>" target="_blank">
                                    <?php echo htmlspecialchars($documento->nombre_original); ?>
                                </a>
                                <span class="text-muted small"><?php echo number_format($documento->tamano / 1024, 2); ?> KB</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">No hay documentos de evidencia adjuntos.</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar -->
    <div class="modal fade" id="editModal<?php echo $seguimiento['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $seguimiento['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel<?php echo $seguimiento['id']; ?>">Editar Seguimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="seguimiento.php" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?php echo $seguimiento['id']; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante_id_edit<?php echo $seguimiento['id']; ?>" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante_id_edit<?php echo $seguimiento['id']; ?>" name="estudiante_id" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                    <option value="<?php echo $estudiante['id']; ?>" <?php echo $seguimiento['estudiante_id'] == $estudiante['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . 
                                              ($estudiante['segundo_apellido'] ? $estudiante['segundo_apellido'] . ' ' : '') . 
                                              $estudiante['primer_nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="psicologo_id_edit<?php echo $seguimiento['id']; ?>" class="form-label">Psicólogo</label>
                                <select class="form-select" id="psicologo_id_edit<?php echo $seguimiento['id']; ?>" name="psicologo_id" required>
                                    <option value="">Seleccione un psicólogo</option>
                                    <?php foreach ($psicologos as $psicologo): ?>
                                    <option value="<?php echo $psicologo['id']; ?>" <?php echo $seguimiento['psicologo_id'] == $psicologo['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($psicologo['nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_sesion_edit<?php echo $seguimiento['id']; ?>" class="form-label">Fecha de Sesión</label>
                                <input type="date" class="form-control" id="fecha_sesion_edit<?php echo $seguimiento['id']; ?>" name="fecha_sesion" 
                                       value="<?php echo date('Y-m-d', strtotime($seguimiento['fecha_sesion'])); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="tipo_intervencion_edit<?php echo $seguimiento['id']; ?>" class="form-label">Tipo de Intervención</label>
                                <select class="form-select" id="tipo_intervencion_edit<?php echo $seguimiento['id']; ?>" name="tipo_intervencion" required>
                                    <option value="">Seleccione un tipo</option>
                                    <option value="Evaluación" <?php echo $seguimiento['tipo_intervencion'] == 'Evaluación' ? 'selected' : ''; ?>>Evaluación</option>
                                    <option value="Orientación" <?php echo $seguimiento['tipo_intervencion'] == 'Orientación' ? 'selected' : ''; ?>>Orientación</option>
                                    <option value="Terapia Individual" <?php echo $seguimiento['tipo_intervencion'] == 'Terapia Individual' ? 'selected' : ''; ?>>Terapia Individual</option>
                                    <option value="Terapia Familiar" <?php echo $seguimiento['tipo_intervencion'] == 'Terapia Familiar' ? 'selected' : ''; ?>>Terapia Familiar</option>
                                    <option value="Intervención Grupal" <?php echo $seguimiento['tipo_intervencion'] == 'Intervención Grupal' ? 'selected' : ''; ?>>Intervención Grupal</option>
                                    <option value="Otra Actividad" <?php echo $seguimiento['tipo_intervencion'] == 'Otra Actividad' ? 'selected' : ''; ?>>Otra Actividad</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="proxima_sesion_edit<?php echo $seguimiento['id']; ?>" class="form-label">Próxima Sesión</label>
                                <input type="date" class="form-control" id="proxima_sesion_edit<?php echo $seguimiento['id']; ?>" name="proxima_sesion" 
                                       value="<?php echo $seguimiento['proxima_sesion'] ? date('Y-m-d', strtotime($seguimiento['proxima_sesion'])) : ''; ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="objetivo_sesion_edit<?php echo $seguimiento['id']; ?>" class="form-label">Objetivo de la Sesión</label>
                            <textarea class="form-control" id="objetivo_sesion_edit<?php echo $seguimiento['id']; ?>" name="objetivo_sesion" rows="3"><?php echo htmlspecialchars($seguimiento['objetivo_sesion'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="desarrollo_sesion_edit<?php echo $seguimiento['id']; ?>" class="form-label">Desarrollo de la Sesión</label>
                            <textarea class="form-control" id="desarrollo_sesion_edit<?php echo $seguimiento['id']; ?>" name="desarrollo_sesion" rows="4"><?php echo htmlspecialchars($seguimiento['desarrollo_sesion'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones_conducta_edit<?php echo $seguimiento['id']; ?>" class="form-label">Observaciones de la Conducta</label>
                            <textarea class="form-control" id="observaciones_conducta_edit<?php echo $seguimiento['id']; ?>" name="observaciones_conducta" rows="3"><?php echo htmlspecialchars($seguimiento['observaciones_conducta'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="avances_logrados_edit<?php echo $seguimiento['id']; ?>" class="form-label">Avances Logrados</label>
                            <textarea class="form-control" id="avances_logrados_edit<?php echo $seguimiento['id']; ?>" name="avances_logrados" rows="3"><?php echo htmlspecialchars($seguimiento['avances_logrados'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="recomendaciones_sesion_edit<?php echo $seguimiento['id']; ?>" class="form-label">Recomendaciones de la Sesión</label>
                            <textarea class="form-control" id="recomendaciones_sesion_edit<?php echo $seguimiento['id']; ?>" name="recomendaciones_sesion" rows="3"><?php echo htmlspecialchars($seguimiento['recomendaciones_sesion'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="documentos_adjuntos_edit<?php echo $seguimiento['id']; ?>" class="form-label">Documentos de Evidencia</label>
                            <input type="file" class="form-control" id="documentos_adjuntos_edit<?php echo $seguimiento['id']; ?>" name="documentos_adjuntos[]" multiple>
                            <div class="form-text">Puede adjuntar múltiples archivos (PDF, imágenes, etc.)</div>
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
    <div class="modal fade" id="deleteModal<?php echo $seguimiento['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $seguimiento['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel<?php echo $seguimiento['id']; ?>">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Está seguro de que desea eliminar este seguimiento?</p>
                    <p><strong>Fecha de Sesión:</strong> <?php echo date('d/m/Y', strtotime($seguimiento['fecha_sesion'])); ?></p>
                    <p><strong>Estudiante:</strong> 
                        <?php 
                        if ($seguimiento['estudiante_id']) {
                            echo htmlspecialchars($seguimiento['primer_apellido'] . ' ' . 
                                  ($seguimiento['segundo_apellido'] ? $seguimiento['segundo_apellido'] . ' ' : '') . 
                                  $seguimiento['primer_nombre']);
                        } else {
                            echo '<span class="text-muted">Sin estudiante asignado</span>';
                        }
                        ?>
                    </p>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Advertencia Crítica:</strong> Esta acción es irreversible y eliminará permanentemente toda la información del seguimiento.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form action="seguimiento.php" method="post" style="display: inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $seguimiento['id']; ?>">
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
            document.getElementById('addFormContainer').classList.add('show');
            window.scrollTo({ top: document.getElementById('addFormContainer').offsetTop - 20, behavior: 'smooth' });
        });

        document.getElementById('closeFormBtn').addEventListener('click', function() {
            document.getElementById('addFormContainer').classList.remove('show');
        });

        document.getElementById('cancelFormBtn').addEventListener('click', function() {
            document.getElementById('addFormContainer').classList.remove('show');
        });
        
        // Función para confirmar eliminación con doble verificación
        function confirmDelete(id) {
            if (confirm('¿Está absolutamente seguro de que desea eliminar este seguimiento?')) {
                if (confirm('Esta acción es irreversible. ¿Desea continuar?')) {
                    document.getElementById('deleteForm' + id).submit();
                }
            }
        }
        
        // Función para registrar acceso a información confidencial
        function logAccess(id) {
            // Aquí se podría implementar un registro de auditoría
            console.log('Acceso a información confidencial ID: ' + id + ' por usuario: <?php echo $_SESSION['user_id']; ?>');
        }
        
        // Registrar acceso cuando se abre un modal de visualización
        document.addEventListener('DOMContentLoaded', function() {
            <?php foreach ($seguimientos as $seguimiento): ?>
            document.getElementById('viewModal<?php echo $seguimiento['id']; ?>').addEventListener('show.bs.modal', function () {
                logAccess(<?php echo $seguimiento['id']; ?>);
            });
            <?php endforeach; ?>
        });
    </script>
</body>
</html>