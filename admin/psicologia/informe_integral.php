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

// Procesar formulario de generar informe
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'generate') {
        $estudiante_id = $_POST['estudiante_id'];
        $tipo_informe = $_POST['tipo_informe'];
        $fecha_informe = $_POST['fecha_informe'];
        $resumen_ejecutivo = $_POST['resumen_ejecutivo'];
        $antecedentes_relevantes = $_POST['antecedentes_relevantes'];
        $evaluaciones_realizadas = $_POST['evaluaciones_realizadas'];
        $diagnosticos = $_POST['diagnosticos'];
        $plan_intervencion = $_POST['plan_intervencion'];
        $recomendaciones = $_POST['recomendaciones'];
        $compartido_con = json_encode($_POST['compartido_con'] ?? []);
        
        // Insertar informe en la base de datos
        $query = "INSERT INTO psicologia_informes_estudiante 
                  (estudiante_id, psicologo_id, tipo_informe, fecha_informe, resumen_ejecutivo, 
                   antecedentes_relevantes, evaluaciones_realizadas, diagnosticos, plan_intervencion, 
                   recomendaciones, estado, compartido_con) 
                  VALUES (:estudiante_id, :psicologo_id, :tipo_informe, :fecha_informe, :resumen_ejecutivo, 
                          :antecedentes_relevantes, :evaluaciones_realizadas, :diagnosticos, :plan_intervencion, 
                          :recomendaciones, :estado, :compartido_con)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':estudiante_id', $estudiante_id);
        $stmt->bindParam(':psicologo_id', $_SESSION['user_id']);
        $stmt->bindParam(':tipo_informe', $tipo_informe);
        $stmt->bindParam(':fecha_informe', $fecha_informe);
        $stmt->bindParam(':resumen_ejecutivo', $resumen_ejecutivo);
        $stmt->bindParam(':antecedentes_relevantes', $antecedentes_relevantes);
        $stmt->bindParam(':evaluaciones_realizadas', $evaluaciones_realizadas);
        $stmt->bindParam(':diagnosticos', $diagnosticos);
        $stmt->bindParam(':plan_intervencion', $plan_intervencion);
        $stmt->bindParam(':recomendaciones', $recomendaciones);
        $stmt->bindValue(':estado', 'Finalizado');
        $stmt->bindParam(':compartido_con', $compartido_con);
        $stmt->execute();
        
        $informe_id = $db->lastInsertId();
        
        // Procesar archivos adjuntos si existen
        if (!empty($_FILES['documentos_adjuntos']['name'][0])) {
            $documentos = [];
            $upload_dir = '../../uploads/psicologia/informes/';
            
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
                $query = "UPDATE psicologia_informes_estudiante SET documentos_adjuntos = :documentos WHERE id = :informe_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':documentos', $documentos_json);
                $stmt->bindParam(':informe_id', $informe_id);
                $stmt->execute();
            }
        }
        
        header('Location: informe_integral.php?success=1&estudiante_id=' . $estudiante_id);
        exit();
    }
}

// Obtener lista de estudiantes
 $query = "SELECT id, primer_nombre, primer_apellido, segundo_apellido FROM estudiantes WHERE estado = 'Matriculado' ORDER BY primer_apellido, primer_nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de docentes para compartir informes
 $query = "SELECT d.id, d.primer_nombre, d.primer_apellido, d.segundo_apellido 
          FROM docentes d
          INNER JOIN usuarios u ON d.usuario_id = u.id
          WHERE u.status = 'Activo'
          ORDER BY d.primer_apellido, d.primer_nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de psicólogos para compartir informes
 $query = "SELECT id, nombre FROM usuarios WHERE rol_id = 6 AND status = 'Activo' ORDER BY nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $psicologos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener informes existentes
 $informes = [];
if (isset($_GET['estudiante_id'])) {
    $estudiante_id = $_GET['estudiante_id'];
    
    // Obtener información completa del estudiante
    $query = "SELECT e.*, 
                     hc.id as historia_clinica_id, hc.fecha_apertura, hc.motivo_consulta_principal, hc.resumen_historial, 
                     hc.evolucion_clinica, hc.diagnosticos_principales, hc.planes_tratamiento,
                     u.nombre as psicologo_nombre
              FROM estudiantes e
              LEFT JOIN psicologia_historia_clinica hc ON e.id = hc.estudiante_id
              LEFT JOIN usuarios u ON hc.psicologo_asignado_id = u.id
              WHERE e.id = :estudiante_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $estudiante_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener remisiones del estudiante
    $query = "SELECT r.*, d.primer_nombre as docente_nombre, d.primer_apellido as docente_apellido, d.segundo_apellido as docente_segundo_apellido,
                     u.nombre as psicologo_nombre
              FROM psicologia_remisiones r
              LEFT JOIN docentes d ON r.docente_remitente_id = d.id
              LEFT JOIN usuarios u ON r.psicologo_asignado_id = u.id
              WHERE r.estudiante_id = :estudiante_id
              ORDER BY r.fecha_remision DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $remisiones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener seguimientos del estudiante
    $query = "SELECT s.*, u.nombre as psicologo_nombre
              FROM psicologia_seguimiento s
              LEFT JOIN usuarios u ON s.psicologo_id = u.id
              WHERE s.estudiante_id = :estudiante_id
              ORDER BY s.fecha_sesion DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener reportes a docentes del estudiante
    $query = "SELECT rd.*, d.primer_nombre as docente_nombre, d.primer_apellido as docente_apellido, d.segundo_apellido as docente_segundo_apellido
              FROM psicologia_reportes_docentes rd
              LEFT JOIN psicologia_seguimiento s ON rd.seguimiento_id = s.id
              LEFT JOIN docentes d ON rd.docente_destinatario_id = d.id
              WHERE s.estudiante_id = :estudiante_id OR rd.seguimiento_id IS NULL
              ORDER BY rd.fecha_reporte DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $reportes_docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener información confidencial del estudiante
    $query = "SELECT ic.*, u.nombre as psicologo_nombre
              FROM psicologia_info_confidencial ic
              LEFT JOIN usuarios u ON ic.psicologo_id = u.id
              WHERE ic.estudiante_id = :estudiante_id
              ORDER BY ic.fecha_registro DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $info_confidencial = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener informes previos del estudiante
    $query = "SELECT ie.*, u.nombre as psicologo_nombre
              FROM psicologia_informes_estudiante ie
              LEFT JOIN usuarios u ON ie.psicologo_id = u.id
              WHERE ie.estudiante_id = :estudiante_id
              ORDER BY ie.fecha_informe DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $informes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Agregado: Registrar acceso a informes confidenciales
    foreach ($informes as $informe) {
        registrarAccesoConfidencial($_SESSION['user_id'], $informe['id'], 'ver', 'Acceso desde informe integral');
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe Integral Psicológico - CIN</title>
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
            box-shadow: 0 0 0 2px #e9ecef;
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
        .quick-access-card {
            transition: all 0.3s ease;
            cursor: pointer;
            border-left: 4px solid var(--info-color);
        }
        .quick-access-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .informe-preview {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background-color: white;
        }
        .informe-header {
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .informe-section {
            margin-bottom: 20px;
        }
        .informe-section h5 {
            color: var(--primary-color);
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .informe-preview {
                border: none;
                box-shadow: none;
            }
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
                <i class="fas fa-file-medical-alt me-2 text-primary"></i>
                Informe Integral Psicológico
            </h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <button type="button" class="btn btn-sm btn-primary" id="toggleFormBtn">
                        <i class="fas fa-plus me-1"></i>Nuevo Informe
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
                <div class="card quick-access-card" onclick="location.href='agenda.php'">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar-alt fa-3x text-primary mb-3"></i>
                        <h5>Agenda</h5>
                        <p class="text-muted">Gestionar citas y sesiones</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mensajes de éxito -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            Informe generado correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Selector de estudiante -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Seleccionar Estudiante</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="informe_integral.php">
                    <div class="row">
                        <div class="col-md-10">
                            <select class="form-select" name="estudiante_id" required>
                                <option value="">Seleccione un estudiante</option>
                                <?php foreach ($estudiantes as $estudiante): ?>
                                <option value="<?php echo $estudiante['id']; ?>" <?php echo (isset($_GET['estudiante_id']) && $_GET['estudiante_id'] == $estudiante['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . 
                                          ($estudiante['segundo_apellido'] ? $estudiante['segundo_apellido'] . ' ' : '') . 
                                          $estudiante['primer_nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Ver Información</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Formulario para generar nuevo informe -->
        <div class="form-container" id="addFormContainer">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Generar Nuevo Informe Integral</h5>
                    <button type="button" class="btn-close" id="closeFormBtn"></button>
                </div>
                <form action="informe_integral.php" method="post" enctype="multipart/form-data">
                    <div class="card-body">
                        <input type="hidden" name="action" value="generate">
                        <input type="hidden" name="estudiante_id" value="<?php echo $_GET['estudiante_id'] ?? ''; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tipo_informe" class="form-label">Tipo de Informe</label>
                                <select class="form-select" id="tipo_informe" name="tipo_informe" required>
                                    <option value="">Seleccione un tipo</option>
                                    <option value="Inicial">Inicial</option>
                                    <option value="Seguimiento">Seguimiento</option>
                                    <option value="Final">Final</option>
                                    <option value="Evaluación Externa">Evaluación Externa</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_informe" class="form-label">Fecha del Informe</label>
                                <input type="date" class="form-control" id="fecha_informe" name="fecha_informe" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="resumen_ejecutivo" class="form-label">Resumen Ejecutivo</label>
                            <textarea class="form-control" id="resumen_ejecutivo" name="resumen_ejecutivo" rows="4" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="antecedentes_relevantes" class="form-label">Antecedentes Relevantes</label>
                            <textarea class="form-control" id="antecedentes_relevantes" name="antecedentes_relevantes" rows="4"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="evaluaciones_realizadas" class="form-label">Evaluaciones Realizadas</label>
                            <textarea class="form-control" id="evaluaciones_realizadas" name="evaluaciones_realizadas" rows="4"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="diagnosticos" class="form-label">Diagnósticos</label>
                            <textarea class="form-control" id="diagnosticos" name="diagnosticos" rows="4"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="plan_intervencion" class="form-label">Plan de Intervención</label>
                            <textarea class="form-control" id="plan_intervencion" name="plan_intervencion" rows="4"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="recomendaciones" class="form-label">Recomendaciones</label>
                            <textarea class="form-control" id="recomendaciones" name="recomendaciones" rows="4"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Compartir Informe Con:</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Docentes</h6>
                                    <?php foreach ($docentes as $docente): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compartido_con[]" value="docente_<?php echo $docente['id']; ?>" id="docente_<?php echo $docente['id']; ?>">
                                        <label class="form-check-label" for="docente_<?php echo $docente['id']; ?>">
                                            <?php echo htmlspecialchars($docente['primer_apellido'] . ' ' . 
                                                  ($docente['segundo_apellido'] ? $docente['segundo_apellido'] . ' ' : '') . 
                                                  $docente['primer_nombre']); ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="col-md-6">
                                    <h6>Psicólogos</h6>
                                    <?php foreach ($psicologos as $psicologo): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="compartido_con[]" value="psicologo_<?php echo $psicologo['id']; ?>" id="psicologo_<?php echo $psicologo['id']; ?>">
                                        <label class="form-check-label" for="psicologo_<?php echo $psicologo['id']; ?>">
                                            <?php echo htmlspecialchars($psicologo['nombre']); ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="documentos_adjuntos" class="form-label">Documentos Adjuntos</label>
                            <input type="file" class="form-control" id="documentos_adjuntos" name="documentos_adjuntos[]" multiple>
                            <div class="form-text">Puede adjuntar múltiples archivos (PDF, imágenes, etc.)</div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="button" class="btn btn-secondary" id="cancelFormBtn">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Generar Informe</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Información del estudiante e informes -->
        <?php if (isset($estudiante_info)): ?>
        <div class="row">
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Información del Estudiante</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($estudiante_info['primer_apellido'] . ' ' . 
                              ($estudiante_info['segundo_apellido'] ? $estudiante_info['segundo_apellido'] . ' ' : '') . 
                              $estudiante_info['primer_nombre']); ?></p>
                        <p><strong>Identificación:</strong> <?php echo htmlspecialchars($estudiante_info['identificacion']); ?></p>
                        <p><strong>Fecha de Nacimiento:</strong> <?php echo $estudiante_info['fecha_nacimiento'] ? date('d/m/Y', strtotime($estudiante_info['fecha_nacimiento'])) : 'No registrada'; ?></p>
                        <p><strong>Grado:</strong> <?php echo htmlspecialchars($estudiante_info['grado_id'] ?? 'No asignado'); ?></p>
                        <p><strong>Grupo:</strong> <?php echo htmlspecialchars($estudiante_info['grupo_id'] ?? 'No asignado'); ?></p>
                        <p><strong>Psicólogo Asignado:</strong> <?php echo htmlspecialchars($estudiante_info['psicologo_nombre'] ?? 'No asignado'); ?></p>
                        
                        <?php if ($estudiante_info['historia_clinica_id']): ?>
                        <div class="mt-3">
                            <a href="historia_clinica.php?view=<?php echo $estudiante_info['historia_clinica_id']; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-eye me-1"></i>Ver Historia Clínica
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Informes previos -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Informes Previos</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($informes)): ?>
                        <div class="list-group">
                            <?php foreach ($informes as $informe): ?>
                            <a href="#" class="list-group-item list-group-item-action" onclick="verInforme(<?php echo $informe['id']; ?>)">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($informe['tipo_informe']); ?></h6>
                                    <small><?php echo date('d/m/Y', strtotime($informe['fecha_informe'])); ?></small>
                                </div>
                                <p class="mb-1">Por: <?php echo htmlspecialchars($informe['psicologo_nombre']); ?></p>
                                <small>Estado: <span class="badge bg-<?php echo $informe['estado'] == 'Finalizado' ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars($informe['estado']); ?></span></small>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">No hay informes previos para este estudiante.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <!-- Pestañas de información -->
                <ul class="nav nav-tabs" id="informacionTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="timeline-tab" data-bs-toggle="tab" data-bs-target="#timeline" type="button" role="tab" aria-controls="timeline" aria-selected="true">Línea de Tiempo</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="historia-tab" data-bs-toggle="tab" data-bs-target="#historia" type="button" role="tab" aria-controls="historia" aria-selected="false">Historia Clínica</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="seguimientos-tab" data-bs-toggle="tab" data-bs-target="#seguimientos" type="button" role="tab" aria-controls="seguimientos" aria-selected="false">Seguimientos</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reportes-tab" data-bs-toggle="tab" data-bs-target="#reportes" type="button" role="tab" aria-controls="reportes" aria-selected="false">Reportes a Docentes</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="confidencial-tab" data-bs-toggle="tab" data-bs-target="#confidencial" type="button" role="tab" aria-controls="confidencial" aria-selected="false">Información Confidencial</button>
                    </li>
                </ul>
                
                <div class="tab-content" id="informacionTabsContent">
                    <!-- Línea de Tiempo -->
                    <div class="tab-pane fade show active" id="timeline" role="tabpanel" aria-labelledby="timeline-tab">
                        <div class="timeline">
                            <?php if (!empty($remisiones)): ?>
                            <?php foreach ($remisiones as $remision): ?>
                            <div class="timeline-item">
                                <div class="timeline-date"><?php echo date('d/m/y', strtotime($remision['fecha_remision'])); ?></div>
                                <div class="timeline-content">
                                    <div class="timeline-title">Remisión por <?php echo htmlspecialchars($remision['motivo_remision']); ?></div>
                                    <div>Remitido por: <?php echo htmlspecialchars($remision['docente_apellido'] . ' ' . 
                                          ($remision['docente_segundo_apellido'] ? $remision['docente_segundo_apellido'] . ' ' : '') . 
                                          $remision['docente_nombre']); ?></div>
                                    <div>Estado: <span class="badge bg-<?php echo $remision['estado'] == 'Atendida' ? 'success' : 'warning'; ?>"><?php echo htmlspecialchars($remision['estado']); ?></span></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                            
                            <?php if (!empty($seguimientos)): ?>
                            <?php foreach ($seguimientos as $seguimiento): ?>
                            <div class="timeline-item">
                                <div class="timeline-date"><?php echo date('d/m/y', strtotime($seguimiento['fecha_sesion'])); ?></div>
                                <div class="timeline-content">
                                    <div class="timeline-title">Sesión de <?php echo htmlspecialchars($seguimiento['tipo_intervencion']); ?></div>
                                    <div>Psicólogo: <?php echo htmlspecialchars($seguimiento['psicologo_nombre']); ?></div>
                                    <?php if ($seguimiento['avances_logrados']): ?>
                                    <div>Avances: <?php echo htmlspecialchars(substr($seguimiento['avances_logrados'], 0, 100)) . '...'; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                            
                            <?php if (!empty($reportes_docentes)): ?>
                            <?php foreach ($reportes_docentes as $reporte): ?>
                            <div class="timeline-item">
                                <div class="timeline-date"><?php echo date('d/m/y', strtotime($reporte['fecha_reporte'])); ?></div>
                                <div class="timeline-content">
                                    <div class="timeline-title">Reporte a Docente</div>
                                    <div>Destinatario: <?php echo htmlspecialchars($reporte['docente_apellido'] . ' ' . 
                                          ($reporte['docente_segundo_apellido'] ? $reporte['docente_segundo_apellido'] . ' ' : '') . 
                                          $reporte['docente_nombre']); ?></div>
                                    <div>Confidencialidad: <span class="badge bg-<?php echo $reporte['nivel_confidencialidad'] == 'Básico' ? 'info' : 'warning'; ?>"><?php echo htmlspecialchars($reporte['nivel_confidencialidad']); ?></span></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                            
                            <?php if (!empty($informes)): ?>
                            <?php foreach ($informes as $informe): ?>
                            <div class="timeline-item">
                                <div class="timeline-date"><?php echo date('d/m/y', strtotime($informe['fecha_informe'])); ?></div>
                                <div class="timeline-content">
                                    <div class="timeline-title">Informe <?php echo htmlspecialchars($informe['tipo_informe']); ?></div>
                                    <div>Elaborado por: <?php echo htmlspecialchars($informe['psicologo_nombre']); ?></div>
                                    <div>Estado: <span class="badge bg-<?php echo $informe['estado'] == 'Finalizado' ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars($informe['estado']); ?></span></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Historia Clínica -->
                    <div class="tab-pane fade" id="historia" role="tabpanel" aria-labelledby="historia-tab">
                        <?php if ($estudiante_info['historia_clinica_id']): ?>
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Historia Clínica</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <strong>Fecha de Apertura:</strong>
                                        <p><?php echo date('d/m/Y', strtotime($estudiante_info['fecha_apertura'])); ?></p>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>Psicólogo Asignado:</strong>
                                        <p><?php echo htmlspecialchars($estudiante_info['psicologo_nombre']); ?></p>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <strong>Motivo de Consulta Principal:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($estudiante_info['motivo_consulta_principal'])); ?></p>
                                </div>
                                <div class="mb-3">
                                    <strong>Resumen del Historial:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($estudiante_info['resumen_historial'] ?? 'Sin resumen')); ?></p>
                                </div>
                                <div class="mb-3">
                                    <strong>Evolución Clínica:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($estudiante_info['evolucion_clinica'] ?? 'Sin evolución registrada')); ?></p>
                                </div>
                                <div class="mb-3">
                                    <strong>Diagnósticos Principales:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($estudiante_info['diagnosticos_principales'] ?? 'Sin diagnósticos registrados')); ?></p>
                                </div>
                                <div class="mb-3">
                                    <strong>Planes de Tratamiento:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($estudiante_info['planes_tratamiento'] ?? 'Sin planes registrados')); ?></p>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Este estudiante no tiene una historia clínica registrada.
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Seguimientos -->
                    <div class="tab-pane fade" id="seguimientos" role="tabpanel" aria-labelledby="seguimientos-tab">
                        <?php if (!empty($seguimientos)): ?>
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Seguimientos</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($seguimientos as $seguimiento): ?>
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($seguimiento['tipo_intervencion']); ?></h6>
                                            <small><?php echo date('d/m/Y', strtotime($seguimiento['fecha_sesion'])); ?></small>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Psicólogo:</strong> <?php echo htmlspecialchars($seguimiento['psicologo_nombre']); ?></p>
                                        <?php if ($seguimiento['objetivo_sesion']): ?>
                                        <p><strong>Objetivo de la Sesión:</strong> <?php echo nl2br(htmlspecialchars($seguimiento['objetivo_sesion'])); ?></p>
                                        <?php endif; ?>
                                        <?php if ($seguimiento['desarrollo_sesion']): ?>
                                        <p><strong>Desarrollo de la Sesión:</strong> <?php echo nl2br(htmlspecialchars($seguimiento['desarrollo_sesion'])); ?></p>
                                        <?php endif; ?>
                                        <?php if ($seguimiento['avances_logrados']): ?>
                                        <p><strong>Avances Logrados:</strong> <?php echo nl2br(htmlspecialchars($seguimiento['avances_logrados'])); ?></p>
                                        <?php endif; ?>
                                        <?php if ($seguimiento['recomendaciones_sesion']): ?>
                                        <p><strong>Recomendaciones:</strong> <?php echo nl2br(htmlspecialchars($seguimiento['recomendaciones_sesion'])); ?></p>
                                        <?php endif; ?>
                                        <?php if ($seguimiento['proxima_sesion']): ?>
                                        <p><strong>Próxima Sesión:</strong> <?php echo date('d/m/Y', strtotime($seguimiento['proxima_sesion'])); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay seguimientos registrados para este estudiante.
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Reportes a Docentes -->
                    <div class="tab-pane fade" id="reportes" role="tabpanel" aria-labelledby="reportes-tab">
                        <?php if (!empty($reportes_docentes)): ?>
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Reportes a Docentes</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($reportes_docentes as $reporte): ?>
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-0">Reporte a Docente</h6>
                                            <small><?php echo date('d/m/Y', strtotime($reporte['fecha_reporte'])); ?></small>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Docente Destinatario:</strong> <?php echo htmlspecialchars($reporte['docente_apellido'] . ' ' . 
                                              ($reporte['docente_segundo_apellido'] ? $reporte['docente_segundo_apellido'] . ' ' : '') . 
                                              $reporte['docente_nombre']); ?></p>
                                        <p><strong>Nivel de Confidencialidad:</strong> <span class="badge bg-<?php echo $reporte['nivel_confidencialidad'] == 'Básico' ? 'info' : 'warning'; ?>"><?php echo htmlspecialchars($reporte['nivel_confidencialidad']); ?></span></p>
                                        <p><strong>Estado:</strong> <span class="badge bg-<?php echo $reporte['estado'] == 'Leído' ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars($reporte['estado']); ?></span></p>
                                        <p><strong>Recomendaciones Generales:</strong> <?php echo nl2br(htmlspecialchars($reporte['recomendaciones_generales'])); ?></p>
                                        <?php if ($reporte['estrategias_aula']): ?>
                                        <p><strong>Estrategias para el Aula:</strong> <?php echo nl2br(htmlspecialchars($reporte['estrategias_aula'])); ?></p>
                                        <?php endif; ?>
                                        <?php if ($reporte['observaciones_importantes']): ?>
                                        <p><strong>Observaciones Importantes:</strong> <?php echo nl2br(htmlspecialchars($reporte['observaciones_importantes'])); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay reportes a docentes registrados para este estudiante.
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Información Confidencial -->
                    <div class="tab-pane fade" id="confidencial" role="tabpanel" aria-labelledby="confidencial-tab">
                        <div class="confidential-notice">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-lock fa-2x text-warning me-3"></i>
                                <div>
                                    <h5 class="mb-1">INFORMACIÓN CONFIDENCIAL</h5>
                                    <p class="mb-0">Esta sección contiene información confidencial protegida por la ley. Solo el personal autorizado puede acceder a estos datos.</p>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($info_confidencial)): ?>
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Información Confidencial</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($info_confidencial as $info): ?>
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($info['tipo_informacion']); ?></h6>
                                            <small><?php echo date('d/m/Y', strtotime($info['fecha_registro'])); ?></small>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Psicólogo:</strong> <?php echo htmlspecialchars($info['psicologo_nombre']); ?></p>
                                        <p><strong>Nivel de Confidencialidad:</strong> <span class="badge bg-<?php echo $info['nivel_confidencialidad'] == 'Alto' ? 'danger' : 'warning'; ?>"><?php echo htmlspecialchars($info['nivel_confidencialidad']); ?></span></p>
                                        <p><strong>Descripción:</strong> <?php echo nl2br(htmlspecialchars($info['descripcion'])); ?></p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay información confidencial registrada para este estudiante.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- Modal para ver informe completo -->
    <div class="modal fade" id="informeModal" tabindex="-1" aria-labelledby="informeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="informeModalLabel">Informe Integral</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="informeContent">
                        <!-- El contenido del informe se cargará aquí mediante AJAX -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary" id="printInforme">
                        <i class="fas fa-print me-1"></i>Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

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
        
        // Función para ver informe completo
        function verInforme(informeId) {
            // Cargar el contenido del informe mediante AJAX
            fetch(`get_informe.php?id=${informeId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('informeContent').innerHTML = data.html;
                        const modal = new bootstrap.Modal(document.getElementById('informeModal'));
                        modal.show();
                    } else {
                        alert('Error al cargar el informe: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar el informe');
                });
        }
        
        // Función para imprimir informe
        document.getElementById('printInforme').addEventListener('click', function() {
            window.print();
        });
    </script>
</body>
</html>