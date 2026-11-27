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
require_once 'auditoria_psicologia.php'; // Agregado: incluir archivo de auditoría
 $database = Database::getInstance();
 $db = $database->getConnection();

// Procesar formulario de agregar/editar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            // Iniciar transacción
            $db->beginTransaction();
            
            try {
                // Insertar reporte a docentes
                $query = "INSERT INTO psicologia_reportes_docentes (seguimiento_id, docente_destinatario_id, fecha_reporte, recomendaciones_generales, estrategias_aula, observaciones_importantes, nivel_confidencialidad, estado) 
                          VALUES (:seguimiento_id, :docente_destinatario_id, :fecha_reporte, :recomendaciones_generales, :estrategias_aula, :observaciones_importantes, :nivel_confidencialidad, :estado)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':seguimiento_id', empty($_POST['seguimiento_id']) ? null : $_POST['seguimiento_id']);
                $stmt->bindParam(':docente_destinatario_id', $_POST['docente_destinatario_id']);
                $stmt->bindParam(':fecha_reporte', $_POST['fecha_reporte']);
                $stmt->bindParam(':recomendaciones_generales', $_POST['recomendaciones_generales']);
                $stmt->bindParam(':estrategias_aula', $_POST['estrategias_aula']);
                $stmt->bindParam(':observaciones_importantes', $_POST['observaciones_importantes']);
                $stmt->bindParam(':nivel_confidencialidad', $_POST['nivel_confidencialidad']);
                $stmt->bindParam(':estado', $_POST['estado']);
                $stmt->execute();
                
                $reporte_id = $db->lastInsertId();
                
                // Si se marcó la opción de agregar información confidencial
                if (isset($_POST['agregar_info_confidencial']) && $_POST['agregar_info_confidencial'] == '1') {
                    // Obtener información del seguimiento para obtener el estudiante
                    $query = "SELECT estudiante_id FROM psicologia_seguimiento WHERE id = :seguimiento_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':seguimiento_id', $_POST['seguimiento_id']);
                    $stmt->execute();
                    $seguimiento = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($seguimiento) {
                        // Insertar información confidencial
                        $query = "INSERT INTO psicologia_info_confidencial (estudiante_id, psicologo_id, fecha_registro, tipo_informacion, descripcion, nivel_confidencialidad, reporte_docente_id) 
                                  VALUES (:estudiante_id, :psicologo_id, :fecha_registro, :tipo_informacion, :descripcion, :nivel_confidencialidad, :reporte_docente_id)";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':estudiante_id', $seguimiento['estudiante_id']);
                        $stmt->bindParam(':psicologo_id', $_SESSION['user_id']);
                        $stmt->bindParam(':fecha_registro', $_POST['fecha_reporte']);
                        $stmt->bindParam(':tipo_informacion', $_POST['tipo_informacion']);
                        $stmt->bindParam(':descripcion', $_POST['descripcion_confidencial']);
                        $stmt->bindParam(':nivel_confidencialidad', $_POST['nivel_confidencialidad']);
                        $stmt->bindParam(':reporte_docente_id', $reporte_id);
                        $stmt->execute();
                        
                        // Procesar permisos de acceso
                        if (!empty($_POST['permisos_acceso'])) {
                            $permisos_json = json_encode($_POST['permisos_acceso']);
                            $query = "UPDATE psicologia_info_confidencial SET permisos_acceso = :permisos_acceso WHERE id = :info_id";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':permisos_acceso', $permisos_json);
                            $stmt->bindValue(':info_id', $db->lastInsertId());
                            $stmt->execute();
                        }
                    }
                }
                
                // Procesar archivos adjuntos si existen
                if (!empty($_FILES['documentos_adjuntos']['name'][0])) {
                    $documentos = [];
                    $upload_dir = '../../uploads/psicologia/reportes/';
                    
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
                        $query = "UPDATE psicologia_reportes_docentes SET documentos_adjuntos = :documentos WHERE id = :reporte_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':documentos', $documentos_json);
                        $stmt->bindParam(':reporte_id', $reporte_id);
                        $stmt->execute();
                    }
                }
                
                $db->commit();
                header('Location: reportes_docentes.php?success=1');
                exit();
            } catch (Exception $e) {
                $db->rollBack();
                header('Location: reportes_docentes.php?error=1');
                exit();
            }
        } elseif ($_POST['action'] === 'edit') {
            // Similar proceso para edición
            $query = "UPDATE psicologia_reportes_docentes 
                      SET seguimiento_id = :seguimiento_id, docente_destinatario_id = :docente_destinatario_id, fecha_reporte = :fecha_reporte, 
                          recomendaciones_generales = :recomendaciones_generales, estrategias_aula = :estrategias_aula, 
                          observaciones_importantes = :observaciones_importantes, nivel_confidencialidad = :nivel_confidencialidad, estado = :estado
                      WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $_POST['id']);
            $stmt->bindParam(':seguimiento_id', empty($_POST['seguimiento_id']) ? null : $_POST['seguimiento_id']);
            $stmt->bindParam(':docente_destinatario_id', $_POST['docente_destinatario_id']);
            $stmt->bindParam(':fecha_reporte', $_POST['fecha_reporte']);
            $stmt->bindParam(':recomendaciones_generales', $_POST['recomendaciones_generales']);
            $stmt->bindParam(':estrategias_aula', $_POST['estrategias_aula']);
            $stmt->bindParam(':observaciones_importantes', $_POST['observaciones_importantes']);
            $stmt->bindParam(':nivel_confidencialidad', $_POST['nivel_confidencialidad']);
            $stmt->bindParam(':estado', $_POST['estado']);
            $stmt->execute();
            
            // Procesar archivos adjuntos si existen
            if (!empty($_FILES['documentos_adjuntos']['name'][0])) {
                // Obtener documentos existentes
                $query = "SELECT documentos_adjuntos FROM psicologia_reportes_docentes WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $_POST['id']);
                $stmt->execute();
                $reporte = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $documentos = [];
                if ($reporte['documentos_adjuntos']) {
                    $documentos = json_decode($reporte['documentos_adjuntos'], true);
                }
                
                $upload_dir = '../../uploads/psicologia/reportes/';
                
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
                    $query = "UPDATE psicologia_reportes_docentes SET documentos_adjuntos = :documentos WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':documentos', $documentos_json);
                    $stmt->bindParam(':id', $_POST['id']);
                    $stmt->execute();
                }
            }
            
            header('Location: reportes_docentes.php?success=2');
            exit();
        } elseif ($_POST['action'] === 'delete') {
            $query = "DELETE FROM psicologia_reportes_docentes WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $_POST['id']);
            $stmt->execute();
            header('Location: reportes_docentes.php?success=3');
            exit();
        }
    }
}

// Obtener lista de reportes
 $query = "SELECT rd.*, s.fecha_sesion, e.primer_nombre, e.primer_apellido, e.segundo_apellido, 
                 d.primer_nombre as docente_nombre, d.primer_apellido as docente_apellido, d.segundo_apellido as docente_segundo_apellido
          FROM psicologia_reportes_docentes rd
          LEFT JOIN psicologia_seguimiento s ON rd.seguimiento_id = s.id
          LEFT JOIN estudiantes e ON s.estudiante_id = e.id
          LEFT JOIN docentes d ON rd.docente_destinatario_id = d.id
          ORDER BY rd.fecha_reporte DESC";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agregado: Registrar acceso a reportes confidenciales
foreach ($reportes as $reporte) {
    registrarAccesoConfidencial($_SESSION['user_id'], $reporte['id'], 'ver', 'Acceso desde reportes a docentes');
}

// Obtener lista de docentes
 $query = "SELECT d.id, d.primer_nombre, d.primer_apellido, d.segundo_apellido 
          FROM docentes d
          INNER JOIN usuarios u ON d.usuario_id = u.id
          WHERE u.status = 'Activo'
          ORDER BY d.primer_apellido, d.primer_nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de seguimientos
 $query = "SELECT s.id, e.primer_nombre, e.primer_apellido, e.segundo_apellido, s.fecha_sesion
          FROM psicologia_seguimiento s
          LEFT JOIN estudiantes e ON s.estudiante_id = e.id
          ORDER BY s.fecha_sesion DESC";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de psicólogos para permisos de acceso
 $query = "SELECT id, nombre FROM usuarios WHERE rol_id = 6 AND status = 'Activo' ORDER BY nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $psicologos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener reporte para editar
 $reporte_editar = null;
if (isset($_GET['edit'])) {
    $query = "SELECT * FROM psicologia_reportes_docentes WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['edit']);
    $stmt->execute();
    $reporte_editar = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener documentos adjuntos si existen
    if ($reporte_editar && $reporte_editar['documentos_adjuntos']) {
        $reporte_editar['documentos'] = json_decode($reporte_editar['documentos_adjuntos'], true);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes a Docentes - CIN</title>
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
        .confidencialidad-basico { background-color: #d1ecf1; }
        .confidencialidad-medio { background-color: #fff3cd; }
        .confidencialidad-alto { background-color: #f8d7da; }
        .estado-enviado { background-color: #d4edda; }
        .estado-leido { background-color: #d1ecf1; }
        .confidential-notice {
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .form-container {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            display: none;
        }
        .form-container.show {
            display: block;
        }
        .tab-content {
            padding-top: 20px;
        }
        .nav-tabs .nav-link.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        .file-item {
            display: flex;
            align-items: center;
            padding: 8px;
            margin-bottom: 5px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .file-item i {
            margin-right: 10px;
            color: var(--primary-color);
        }
        .file-item a {
            text-decoration: none;
            color: #333;
            flex-grow: 1;
        }
        .file-item a:hover {
            color: var(--primary-color);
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
                <i class="fas fa-file-alt me-2 text-primary"></i>
                Reportes a Docentes
            </h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <button type="button" class="btn btn-sm btn-primary" id="toggleFormBtn">
                        <i class="fas fa-plus me-1"></i>Nuevo Reporte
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

        <!-- Aviso de confidencialidad -->
        <div class="confidential-notice">
            <div class="d-flex align-items-center">
                <i class="fas fa-info-circle fa-2x text-warning me-3"></i>
                <div>
                    <h5 class="mb-1">Información para Docentes</h5>
                    <p class="mb-0">Estos reportes contienen información confidencial sobre estudiantes que debe ser manejada con discreción y profesionalismo por parte del personal docente.</p>
                </div>
            </div>
        </div>

        <!-- Mensajes de éxito/error -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php 
            if ($_GET['success'] == 1) echo "Reporte agregado correctamente.";
            elseif ($_GET['success'] == 2) echo "Reporte actualizado correctamente.";
            elseif ($_GET['success'] == 3) echo "Reporte eliminado correctamente.";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            Ha ocurrido un error al procesar el reporte. Por favor, inténtelo de nuevo.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Formulario Agregar (en lugar de modal) -->
        <div class="form-container" id="addFormContainer">
            <div class="card">
                <div class="card-header bg-white">
                    <ul class="nav nav-tabs card-header-tabs" id="reportTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="reporte-tab" data-bs-toggle="tab" data-bs-target="#reporte" type="button" role="tab" aria-controls="reporte" aria-selected="true">Reporte a Docente</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="confidencial-tab" data-bs-toggle="tab" data-bs-target="#confidencial" type="button" role="tab" aria-controls="confidencial" aria-selected="false">Información Confidencial</button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="reportTabContent">
                        <!-- Tab de Reporte -->
                        <div class="tab-pane fade show active" id="reporte" role="tabpanel" aria-labelledby="reporte-tab">
                            <form action="reportes_docentes.php" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="add">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="docente_destinatario_id" class="form-label">Docente Destinatario</label>
                                        <select class="form-select" id="docente_destinatario_id" name="docente_destinatario_id" required>
                                            <option value="">Seleccione un docente</option>
                                            <?php foreach ($docentes as $docente): ?>
                                            <option value="<?php echo $docente['id']; ?>">
                                                <?php echo htmlspecialchars($docente['primer_apellido'] . ' ' . 
                                                      ($docente['segundo_apellido'] ? $docente['segundo_apellido'] . ' ' : '') . 
                                                      $docente['primer_nombre']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="fecha_reporte" class="form-label">Fecha del Reporte</label>
                                        <input type="date" class="form-control" id="fecha_reporte" name="fecha_reporte" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="seguimiento_id" class="form-label">Seguimiento Asociado (opcional)</label>
                                        <select class="form-select" id="seguimiento_id" name="seguimiento_id">
                                            <option value="">Sin seguimiento asociado</option>
                                            <?php foreach ($seguimientos as $seguimiento): ?>
                                            <option value="<?php echo $seguimiento['id']; ?>">
                                                <?php echo htmlspecialchars($seguimiento['primer_apellido'] . ' ' . 
                                                      ($seguimiento['segundo_apellido'] ? $seguimiento['segundo_apellido'] . ' ' : '') . 
                                                      $seguimiento['primer_nombre'] . ' - ' . date('d/m/Y', strtotime($seguimiento['fecha_sesion']))); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="nivel_confidencialidad" class="form-label">Nivel de Confidencialidad</label>
                                        <select class="form-select" id="nivel_confidencialidad" name="nivel_confidencialidad" required>
                                            <option value="Básico">Básico</option>
                                            <option value="Medio" selected>Medio</option>
                                            <option value="Alto">Alto</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="estado" class="form-label">Estado</label>
                                        <select class="form-select" id="estado" name="estado" required>
                                            <option value="Enviado" selected>Enviado</option>
                                            <option value="Leído">Leído</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" id="agregar_info_confidencial" name="agregar_info_confidencial" value="1">
                                            <label class="form-check-label" for="agregar_info_confidencial">
                                                Agregar información confidencial
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="recomendaciones_generales" class="form-label">Recomendaciones Generales</label>
                                    <textarea class="form-control" id="recomendaciones_generales" name="recomendaciones_generales" rows="4" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="estrategias_aula" class="form-label">Estrategias para el Aula</label>
                                    <textarea class="form-control" id="estrategias_aula" name="estrategias_aula" rows="4"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="observaciones_importantes" class="form-label">Observaciones Importantes</label>
                                    <textarea class="form-control" id="observaciones_importantes" name="observaciones_importantes" rows="4"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="documentos_adjuntos" class="form-label">Documentos Adjuntos</label>
                                    <input type="file" class="form-control" id="documentos_adjuntos" name="documentos_adjuntos[]" multiple>
                                    <div class="form-text">Puede adjuntar múltiples archivos (PDF, imágenes, etc.)</div>
                                </div>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Nota:</strong> Este reporte será enviado al docente seleccionado con las recomendaciones y estrategias necesarias para apoyar al estudiante en el entorno escolar.
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="button" class="btn btn-secondary me-2" id="cancelFormBtn">Cancelar</button>
                                    <button type="submit" class="btn btn-primary">Guardar Reporte</button>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Tab de Información Confidencial -->
                        <div class="tab-pane fade" id="confidencial" role="tabpanel" aria-labelledby="confidencial-tab">
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Advertencia:</strong> Esta sección contiene información extremadamente confidencial. Solo debe ser utilizada cuando sea absolutamente necesario para el tratamiento del estudiante.
                            </div>
                            <form id="confidencialForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="tipo_informacion" class="form-label">Tipo de Información</label>
                                        <select class="form-select" id="tipo_informacion" name="tipo_informacion" required>
                                            <option value="">Seleccione un tipo</option>
                                            <option value="Historia Familiar">Historia Familiar</option>
                                            <option value="Aspectos Emocionales">Aspectos Emocionales</option>
                                            <option value="Evaluaciones Psicológicas">Evaluaciones Psicológicas</option>
                                            <option value="Diagnósticos">Diagnósticos</option>
                                            <option value="Otros">Otros</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="nivel_confidencialidad_conf" class="form-label">Nivel de Confidencialidad</label>
                                        <select class="form-select" id="nivel_confidencialidad_conf" name="nivel_confidencialidad" required>
                                            <option value="Alto">Alto</option>
                                            <option value="Muy Alto">Muy Alto</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="descripcion_confidencial" class="form-label">Descripción</label>
                                    <textarea class="form-control" id="descripcion_confidencial" name="descripcion_confidencial" rows="6" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Permisos de Acceso</label>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Psicólogos</h6>
                                            <?php foreach ($psicologos as $psicologo): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permisos_acceso[]" value="psicologo_<?php echo $psicologo['id']; ?>" id="psicologo_<?php echo $psicologo['id']; ?>">
                                                <label class="form-check-label" for="psicologo_<?php echo $psicologo['id']; ?>">
                                                    <?php echo htmlspecialchars($psicologo['nombre']); ?>
                                                </label>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Docentes</h6>
                                            <?php foreach ($docentes as $docente): ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="permisos_acceso[]" value="docente_<?php echo $docente['id']; ?>" id="docente_<?php echo $docente['id']; ?>">
                                                <label class="form-check-label" for="docente_<?php echo $docente['id']; ?>">
                                                    <?php echo htmlspecialchars($docente['primer_apellido'] . ' ' . 
                                                          ($docente['segundo_apellido'] ? $docente['segundo_apellido'] . ' ' : '') . 
                                                          $docente['primer_nombre']); ?>
                                                </label>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Nota:</strong> La información confidencial se agregará automáticamente a la historia clínica del estudiante asociado al seguimiento seleccionado.
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de reportes -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Lista de Reportes a Docentes</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Fecha Reporte</th>
                                <th>Docente Destinatario</th>
                                <th>Estudiante</th>
                                <th>Nivel Confidencialidad</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportes as $reporte): 
                                $clase_confidencialidad = '';
                                if ($reporte['nivel_confidencialidad'] == 'Básico') $clase_confidencialidad = 'confidencialidad-basico';
                                elseif ($reporte['nivel_confidencialidad'] == 'Medio') $clase_confidencialidad = 'confidencialidad-medio';
                                elseif ($reporte['nivel_confidencialidad'] == 'Alto') $clase_confidencialidad = 'confidencialidad-alto';
                                
                                $clase_estado = '';
                                if ($reporte['estado'] == 'Enviado') $clase_estado = 'estado-enviado';
                                elseif ($reporte['estado'] == 'Leído') $clase_estado = 'estado-leido';
                            ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($reporte['fecha_reporte'])); ?></td>
                                <td>
                                    <?php 
                                    if ($reporte['docente_destinatario_id']) {
                                        echo htmlspecialchars($reporte['docente_apellido'] . ' ' . 
                                              ($reporte['docente_segundo_apellido'] ? $reporte['docente_segundo_apellido'] . ' ' : '') . 
                                              $reporte['docente_nombre']);
                                    } else {
                                        echo '<span class="text-muted">Sin docente asignado</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($reporte['primer_nombre']) {
                                        echo htmlspecialchars($reporte['primer_apellido'] . ' ' . 
                                              ($reporte['segundo_apellido'] ? $reporte['segundo_apellido'] . ' ' : '') . 
                                              $reporte['primer_nombre']);
                                    } else {
                                        echo '<span class="text-muted">Sin estudiante asociado</span>';
                                    }
                                    ?>
                                </td>
                                <td><span class="badge <?php echo $clase_confidencialidad; ?>"><?php echo htmlspecialchars($reporte['nivel_confidencialidad']); ?></span></td>
                                <td><span class="badge <?php echo $clase_estado; ?>"><?php echo htmlspecialchars($reporte['estado']); ?></span></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $reporte['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $reporte['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $reporte['id']; ?>">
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

    <!-- Modales para cada reporte (Ver, Editar, Eliminar) -->
    <?php foreach ($reportes as $reporte): ?>
    <!-- Modal Ver -->
    <div class="modal fade" id="viewModal<?php echo $reporte['id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo $reporte['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel<?php echo $reporte['id']; ?>">Detalles del Reporte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Fecha del Reporte:</strong>
                            <p><?php echo date('d/m/Y', strtotime($reporte['fecha_reporte'])); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Estado:</strong>
                            <p><span class="badge <?php echo $clase_estado; ?>"><?php echo htmlspecialchars($reporte['estado']); ?></span></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Docente Destinatario:</strong>
                            <p>
                                <?php 
                                if ($reporte['docente_destinatario_id']) {
                                    echo htmlspecialchars($reporte['docente_apellido'] . ' ' . 
                                          ($reporte['docente_segundo_apellido'] ? $reporte['docente_segundo_apellido'] . ' ' : '') . 
                                          $reporte['docente_nombre']);
                                } else {
                                    echo '<span class="text-muted">Sin docente asignado</span>';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Nivel de Confidencialidad:</strong>
                            <p><span class="badge <?php echo $clase_confidencialidad; ?>"><?php echo htmlspecialchars($reporte['nivel_confidencialidad']); ?></span></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Estudiante Asociado:</strong>
                            <p>
                                <?php 
                                if ($reporte['primer_nombre']) {
                                    echo htmlspecialchars($reporte['primer_apellido'] . ' ' . 
                                          ($reporte['segundo_apellido'] ? $reporte['segundo_apellido'] . ' ' : '') . 
                                          $reporte['primer_nombre']);
                                } else {
                                    echo '<span class="text-muted">Sin estudiante asociado</span>';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Fecha de Seguimiento:</strong>
                            <p><?php echo $reporte['fecha_sesion'] ? date('d/m/Y', strtotime($reporte['fecha_sesion'])) : '-'; ?></p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Recomendaciones Generales:</strong>
                        <p><?php echo nl2br(htmlspecialchars($reporte['recomendaciones_generales'])); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Estrategias para el Aula:</strong>
                        <p><?php echo nl2br(htmlspecialchars($reporte['estrategias_aula'] ?? 'Sin estrategias registradas')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Observaciones Importantes:</strong>
                        <p><?php echo nl2br(htmlspecialchars($reporte['observaciones_importantes'] ?? 'Sin observaciones')); ?></p>
                    </div>
                    
                    <!-- Documentos adjuntos -->
                    <?php if ($reporte['documentos_adjuntos']): ?>
                    <div class="mb-3">
                        <strong>Documentos Adjuntos:</strong>
                        <?php 
                        $documentos = json_decode($reporte['documentos_adjuntos'], true);
                        if (!empty($documentos)):
                        ?>
                        <div class="mt-2">
                            <?php foreach ($documentos as $documento): ?>
                            <div class="file-item">
                                <i class="fas fa-file"></i>
                                <a href="../../uploads/psicologia/reportes/<?php echo $documento['nombre_archivo']; ?>" target="_blank">
                                    <?php echo htmlspecialchars($documento['nombre_original']); ?>
                                </a>
                                <span class="text-muted small"><?php echo number_format($documento['tamano'] / 1024, 2); ?> KB</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">No hay documentos adjuntos.</p>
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
    <div class="modal fade" id="editModal<?php echo $reporte['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $reporte['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel<?php echo $reporte['id']; ?>">Editar Reporte a Docente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="reportes_docentes.php" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?php echo $reporte['id']; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="docente_destinatario_id_edit<?php echo $reporte['id']; ?>" class="form-label">Docente Destinatario</label>
                                <select class="form-select" id="docente_destinatario_id_edit<?php echo $reporte['id']; ?>" name="docente_destinatario_id" required>
                                    <option value="">Seleccione un docente</option>
                                    <?php foreach ($docentes as $docente): ?>
                                    <option value="<?php echo $docente['id']; ?>" <?php echo $reporte['docente_destinatario_id'] == $docente['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($docente['primer_apellido'] . ' ' . 
                                              ($docente['segundo_apellido'] ? $docente['segundo_apellido'] . ' ' : '') . 
                                              $docente['primer_nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_reporte_edit<?php echo $reporte['id']; ?>" class="form-label">Fecha del Reporte</label>
                                <input type="date" class="form-control" id="fecha_reporte_edit<?php echo $reporte['id']; ?>" name="fecha_reporte" 
                                       value="<?php echo date('Y-m-d', strtotime($reporte['fecha_reporte'])); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="seguimiento_id_edit<?php echo $reporte['id']; ?>" class="form-label">Seguimiento Asociado (opcional)</label>
                                <select class="form-select" id="seguimiento_id_edit<?php echo $reporte['id']; ?>" name="seguimiento_id">
                                    <option value="">Sin seguimiento asociado</option>
                                    <?php foreach ($seguimientos as $seguimiento): ?>
                                    <option value="<?php echo $seguimiento['id']; ?>" <?php echo $reporte['seguimiento_id'] == $seguimiento['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($seguimiento['primer_apellido'] . ' ' . 
                                              ($seguimiento['segundo_apellido'] ? $seguimiento['segundo_apellido'] . ' ' : '') . 
                                              $seguimiento['primer_nombre'] . ' - ' . date('d/m/Y', strtotime($seguimiento['fecha_sesion']))); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nivel_confidencialidad_edit<?php echo $reporte['id']; ?>" class="form-label">Nivel de Confidencialidad</label>
                                <select class="form-select" id="nivel_confidencialidad_edit<?php echo $reporte['id']; ?>" name="nivel_confidencialidad" required>
                                    <option value="Básico" <?php echo $reporte['nivel_confidencialidad'] == 'Básico' ? 'selected' : ''; ?>>Básico</option>
                                    <option value="Medio" <?php echo $reporte['nivel_confidencialidad'] == 'Medio' ? 'selected' : ''; ?>>Medio</option>
                                    <option value="Alto" <?php echo $reporte['nivel_confidencialidad'] == 'Alto' ? 'selected' : ''; ?>>Alto</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estado_edit<?php echo $reporte['id']; ?>" class="form-label">Estado</label>
                                <select class="form-select" id="estado_edit<?php echo $reporte['id']; ?>" name="estado" required>
                                    <option value="Enviado" <?php echo $reporte['estado'] == 'Enviado' ? 'selected' : ''; ?>>Enviado</option>
                                    <option value="Leído" <?php echo $reporte['estado'] == 'Leído' ? 'selected' : ''; ?>>Leído</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="recomendaciones_generales_edit<?php echo $reporte['id']; ?>" class="form-label">Recomendaciones Generales</label>
                            <textarea class="form-control" id="recomendaciones_generales_edit<?php echo $reporte['id']; ?>" name="recomendaciones_generales" rows="4" required><?php echo htmlspecialchars($reporte['recomendaciones_generales']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="estrategias_aula_edit<?php echo $reporte['id']; ?>" class="form-label">Estrategias para el Aula</label>
                            <textarea class="form-control" id="estrategias_aula_edit<?php echo $reporte['id']; ?>" name="estrategias_aula" rows="4"><?php echo htmlspecialchars($reporte['estrategias_aula'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones_importantes_edit<?php echo $reporte['id']; ?>" class="form-label">Observaciones Importantes</label>
                            <textarea class="form-control" id="observaciones_importantes_edit<?php echo $reporte['id']; ?>" name="observaciones_importantes" rows="4"><?php echo htmlspecialchars($reporte['observaciones_importantes'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- Documentos adjuntos existentes -->
                        <?php if ($reporte['documentos_adjuntos']): ?>
                        <div class="mb-3">
                            <label class="form-label">Documentos Adjuntos Existentes:</label>
                            <?php 
                            $documentos = json_decode($reporte['documentos_adjuntos'], true);
                            if (!empty($documentos)):
                            ?>
                            <div class="mt-2">
                                <?php foreach ($documentos as $documento): ?>
                                <div class="file-item">
                                    <i class="fas fa-file"></i>
                                    <a href="../../uploads/psicologia/reportes/<?php echo $documento['nombre_archivo']; ?>" target="_blank">
                                        <?php echo htmlspecialchars($documento['nombre_original']); ?>
                                    </a>
                                    <span class="text-muted small"><?php echo number_format($documento['tamano'] / 1024, 2); ?> KB</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="documentos_adjuntos_edit<?php echo $reporte['id']; ?>" class="form-label">Agregar Nuevos Documentos:</label>
                            <input type="file" class="form-control" id="documentos_adjuntos_edit<?php echo $reporte['id']; ?>" name="documentos_adjuntos[]" multiple>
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
    <div class="modal fade" id="deleteModal<?php echo $reporte['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $reporte['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel<?php echo $reporte['id']; ?>">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Está seguro de que desea eliminar este reporte?</p>
                    <p><strong>Fecha del Reporte:</strong> <?php echo date('d/m/Y', strtotime($reporte['fecha_reporte'])); ?></p>
                    <p><strong>Docente Destinatario:</strong> 
                        <?php 
                        if ($reporte['docente_destinatario_id']) {
                            echo htmlspecialchars($reporte['docente_apellido'] . ' ' . 
                                  ($reporte['docente_segundo_apellido'] ? $reporte['docente_segundo_apellido'] . ' ' : '') . 
                                  $reporte['docente_nombre']);
                        } else {
                            echo '<span class="text-muted">Sin docente asignado</span>';
                        }
                        ?>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form action="reportes_docentes.php" method="post" style="display: inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $reporte['id']; ?>">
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
        
        // Sincronizar datos entre pestañas
        document.getElementById('nivel_confidencialidad').addEventListener('change', function() {
            document.getElementById('nivel_confidencialidad_conf').value = this.value;
        });
        
        document.getElementById('nivel_confidencialidad_conf').addEventListener('change', function() {
            document.getElementById('nivel_confidencialidad').value = this.value;
        });
        
        // Al enviar el formulario principal, incluir datos de la pestaña de información confidencial si está marcada
        document.querySelector('form[action="reportes_docentes.php"]').addEventListener('submit', function(e) {
            if (document.getElementById('agregar_info_confidencial').checked) {
                // Clonar campos de la pestaña de información confidencial al formulario principal
                const confidencialForm = document.getElementById('confidencialForm');
                const tipoInformacion = document.createElement('input');
                tipoInformacion.type = 'hidden';
                tipoInformacion.name = 'tipo_informacion';
                tipoInformacion.value = document.getElementById('tipo_informacion').value;
                this.appendChild(tipoInformacion);
                
                const descripcionConfidencial = document.createElement('input');
                descripcionConfidencial.type = 'hidden';
                descripcionConfidencial.name = 'descripcion_confidencial';
                descripcionConfidencial.value = document.getElementById('descripcion_confidencial').value;
                this.appendChild(descripcionConfidencial);
                
                // Clonar checkboxes de permisos de acceso
                const permisosCheckboxes = document.querySelectorAll('input[name="permisos_acceso[]"]:checked');
                permisosCheckboxes.forEach(checkbox => {
                    const permisoInput = document.createElement('input');
                    permisoInput.type = 'hidden';
                    permisoInput.name = 'permisos_acceso[]';
                    permisoInput.value = checkbox.value;
                    this.appendChild(permisoInput);
                });
            }
        });
    </script>
</body>
</html>