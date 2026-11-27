<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin' && $user_role !== 'docente') {
    header('Location: ../../unauthorized.php');
    exit();
}
 $database = Database::getInstance();
 $db = $database->getConnection();

 $examen_id = isset($_GET['id']) ? $_GET['id'] : 0;
 $mensaje = isset($_GET['mensaje']) ? htmlspecialchars($_GET['mensaje']) : '';

if ($examen_id <= 0) {
    header('Location: examenes.php');
    exit();
}

try {
    // Obtener información del examen
    $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre, 
                     te.nombre as tipo_examen_nombre, te.modalidad as tipo_modalidad,
                     u.nombre as creador_nombre, u.apellido as creador_apellido
              FROM examview_examen e 
              JOIN areas a ON e.area_id = a.id 
              JOIN grados g ON e.grado_id = g.id 
              LEFT JOIN examview_tipo_examen te ON e.tipo_examen_id = te.id 
              LEFT JOIN usuarios u ON e.creado_por = u.id 
              WHERE e.id = :examen_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $examen = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$examen) {
        header('Location: examenes.php');
        exit();
    }
    
    // Obtener programación si existe
    $query = "SELECT p.*, g.nombre as grupo_nombre, u.nombre as docente_nombre, u.apellido as docente_apellido
              FROM examview_programacion p 
              LEFT JOIN grupos g ON p.grupo_id = g.id 
              LEFT JOIN usuarios u ON p.docente_id = u.id 
              WHERE p.examen_id = :examen_id 
              ORDER BY p.fecha_programada DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $programaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener preguntas del examen
    $query = "SELECT ep.*, p.enunciado, p.opcion_a, p.opcion_b, p.opcion_c, p.opcion_d, p.respuesta_correcta,
                     ec.nombre as competencia_nombre, a.nombre as area_pregunta_nombre
              FROM examview_examen_preguntas ep 
              JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id 
              JOIN examview_competencia ec ON p.competencia_id = ec.id 
              JOIN areas a ON ec.area_id = a.id 
              WHERE ep.examen_id = :examen_id 
              ORDER BY ep.orden";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener resultados generales
    $query = "SELECT COUNT(*) as total_estudiantes,
                     AVG(porcentaje) as promedio_general,
                     MAX(porcentaje) as nota_maxima,
                     MIN(porcentaje) as nota_minima,
                     STDDEV(porcentaje) as desviacion_estandar,
                     SUM(CASE WHEN nivel_desempeno = 'Excelente' THEN 1 ELSE 0 END) as excelentes,
                     SUM(CASE WHEN nivel_desempeno = 'Satisfactorio' THEN 1 ELSE 0 END) as satisfactorios,
                     SUM(CASE WHEN nivel_desempeno = 'Insuficiente' THEN 1 ELSE 0 END) as insuficientes
              FROM examview_resultado_examen 
              WHERE examen_id = :examen_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $estadisticas_generales = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener análisis por competencia
    $query = "SELECT ac.*, ec.nombre as competencia_nombre, a.nombre as area_nombre,
                     COUNT(DISTINCT re.estudiante_id) as total_estudiantes
              FROM examview_analisis_competencia ac
              JOIN examview_competencia ec ON ac.competencia_id = ec.id
              JOIN areas a ON ec.area_id = a.id
              JOIN examview_resultado_examen re ON ac.resultado_examen_id = re.id
              WHERE re.examen_id = :examen_id
              GROUP BY ac.competencia_id
              ORDER BY a.nombre, ec.nombre";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $analisis_competencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener distribución de notas
    $query = "SELECT 
                     CASE 
                         WHEN porcentaje >= 90 THEN 'Excelente (90-100)'
                         WHEN porcentaje >= 70 THEN 'Satisfactorio (70-89)'
                         WHEN porcentaje >= 50 THEN 'Básico (50-69)'
                         ELSE 'Insuficiente (0-49)'
                     END as rango,
                     COUNT(*) as cantidad
              FROM examview_resultado_examen 
              WHERE examen_id = :examen_id
              GROUP BY rango
              ORDER BY MIN(porcentaje) DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $distribucion_notas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener últimos resultados
    $query = "SELECT re.*, e.primer_nombre, e.primer_apellido, e.identificacion,
                     g.nombre as grado_nombre, gr.nombre as grupo_nombre
              FROM examview_resultado_examen re 
              JOIN estudiantes e ON re.estudiante_id = e.id 
              JOIN grados g ON e.grado_id = g.id 
              LEFT JOIN grupos gr ON e.grupo_id = gr.id 
              WHERE re.examen_id = :examen_id 
              ORDER BY re.fecha_finalizacion DESC 
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $ultimos_resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Examen - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }
        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
        }
        .stat-card .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .competencia-card {
            border-left: 4px solid #007bff;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .progress-custom {
            height: 30px;
            border-radius: 15px;
            overflow: hidden;
        }
        .progress-bar-custom {
            font-weight: bold;
            font-size: 0.9rem;
            line-height: 30px;
        }
        .nav-tabs .nav-link {
            border-radius: 10px 10px 0 0;
            border: none;
            background: #e9ecef;
            color: #495057;
            margin-right: 5px;
        }
        .nav-tabs .nav-link.active {
            background: #007bff;
            color: white;
        }
        .icfes-style {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
        }
        .icfes-metric {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-eye me-2"></i>Ver Examen</h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($examen['codigo_examen'] . ' - ' . $examen['titulo']); ?></p>
            </div>
            <div>
                <a href="examenes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Volver
                </a>
                <button type="button" class="btn btn-primary ms-2" onclick="imprimirInforme()">
                    <i class="fas fa-print me-1"></i>Imprimir Informe
                </button>
            </div>
        </div>
        
        <?php echo $mensaje; ?>
        
        <!-- Información general del examen -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5>Información del Examen</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Código:</strong> <?php echo htmlspecialchars($examen['codigo_examen']); ?></p>
                                <p><strong>Área:</strong> <?php echo htmlspecialchars($examen['area_nombre']); ?></p>
                                <p><strong>Grado:</strong> <?php echo htmlspecialchars($examen['grado_nombre']); ?></p>
                                <p><strong>Modalidad:</strong> <?php echo htmlspecialchars($examen['modalidad']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Duración:</strong> <?php echo $examen['duracion_minutos']; ?> minutos</p>
                                <p><strong>Puntaje Total:</strong> <?php echo $examen['puntaje_total']; ?></p>
                                <p><strong>Número de Preguntas:</strong> <?php echo count($preguntas); ?></p>
                                <p><strong>Creado por:</strong> <?php echo htmlspecialchars($examen['creador_nombre'] . ' ' . $examen['creador_apellido']); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h6>Estado del Examen</h6>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle fa-2x mb-2"></i>
                                <p class="mb-0">Activo</p>
                            </div>
                            <div class="btn-group-vertical w-100">
                                <a href="editar_examen.php?id=<?php echo $examen_id; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-edit me-1"></i>Editar Examen
                                </a>
                                <a href="programar_examen.php?examen_id=<?php echo $examen_id; ?>" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-calendar me-1"></i>Programar Aplicación
                                </a>
                                <?php if ($examen['modalidad'] === 'Físico'): ?>
                                <a href="formato_escaner.php?examen_id=<?php echo $examen_id; ?>" class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-print me-1"></i>Generar Formato
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tabs para diferentes vistas -->
        <ul class="nav nav-tabs mb-4" id="examTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="dashboard-tab" data-bs-toggle="tab" data-bs-target="#dashboard" type="button">
                    <i class="fas fa-chart-line me-2"></i>Dashboard Estadístico
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="preguntas-tab" data-bs-toggle="tab" data-bs-target="#preguntas" type="button">
                    <i class="fas fa-question-circle me-2"></i>Preguntas
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="resultados-tab" data-bs-toggle="tab" data-bs-target="#resultados" type="button">
                    <i class="fas fa-users me-2"></i>Resultados
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="programacion-tab" data-bs-toggle="tab" data-bs-target="#programacion" type="button">
                    <i class="fas fa-calendar-alt me-2"></i>Programación
                </button>
            </li>
        </ul>
        
        <div class="tab-content" id="examTabContent">
            <!-- Dashboard Estadístico -->
            <div class="tab-pane fade show active" id="dashboard" role="tabpanel">
                <!-- Estadísticas estilo ICFES -->
                <div class="icfes-style mb-4">
                    <h4 class="text-center mb-4">
                        <i class="fas fa-chart-bar me-2"></i>Análisis Estadístico - Estilo ICFES
                    </h4>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="icfes-metric">
                                <div class="stat-number"><?php echo number_format($estadisticas_generales['promedio_general'], 1); ?></div>
                                <div class="stat-label">PROMEDIO GRUPO</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="icfes-metric">
                                <div class="stat-number"><?php echo number_format($estadisticas_generales['desviacion_estandar'], 1); ?></div>
                                <div class="stat-label">DESVIACIÓN ESTÁNDAR</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="icfes-metric">
                                <div class="stat-number"><?php echo number_format($estadisticas_generales['nota_maxima'], 1); ?></div>
                                <div class="stat-label">NOTA MÁXIMA</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="icfes-metric">
                                <div class="stat-number"><?php echo number_format($estadisticas_generales['nota_minima'], 1); ?></div>
                                <div class="stat-label">NOTA MÍNIMA</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Gráfico de distribución -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Distribución de Desempeño</h5>
                                <canvas id="distribucionChart" height="300"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Análisis por competencias -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Desempeño por Competencia</h5>
                                <canvas id="competenciasChart" height="300"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Detalle por competencias -->
                <div class="card mt-4">
                    <div class="card-body">
                        <h5 class="card-title mb-4">
                            <i class="fas fa-microscope me-2"></i>Análisis Detallado por Competencia
                        </h5>
                        <div class="row">
                            <?php foreach ($analisis_competencias as $analisis): ?>
                            <div class="col-md-6 mb-3">
                                <div class="competencia-card">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($analisis['competencia_nombre']); ?></h6>
                                        <span class="badge bg-primary"><?php echo $analisis['area_nombre']; ?></span>
                                    </div>
                                    <div class="progress-custom mb-2">
                                        <div class="progress-bar progress-bar-custom bg-<?php echo getProgressBarColor($analisis['porcentaje_acierto']); ?>" 
                                             style="width: <?php echo $analisis['porcentaje_acierto']; ?>%">
                                            <?php echo number_format($analisis['porcentaje_acierto'], 1); ?>%
                                        </div>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <small class="text-muted">Correctas</small>
                                            <div class="fw-bold"><?php echo $analisis['preguntas_correctas']; ?></div>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted">Total</small>
                                            <div class="fw-bold"><?php echo $analisis['total_preguntas']; ?></div>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted">Nivel</small>
                                            <div class="fw-bold text-<?php echo getNivelColor($analisis['nivel_logro']); ?>">
                                                <?php echo $analisis['nivel_logro']; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Preguntas -->
            <div class="tab-pane fade" id="preguntas" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>Preguntas del Examen
                            </h5>
                            <a href="examen_preguntas.php?examen_id=<?php echo $examen_id; ?>" class="btn btn-primary">
                                <i class="fas fa-edit me-1"></i>Gestionar Preguntas
                            </a>
                        </div>
                        
                        <?php foreach ($preguntas as $i => $pregunta): ?>
                        <div class="border rounded p-4 mb-3">
                            <div class="d-flex align-items-start">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                     style="width: 40px; height: 40px; min-width: 40px;">
                                    <?php echo $i + 1; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($pregunta['competencia_nombre']); ?></span>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($pregunta['dificultad']); ?></span>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted">Puntaje: <?php echo $pregunta['puntaje']; ?></small>
                                        </div>
                                    </div>
                                    <p class="mb-3"><?php echo nl2br(htmlspecialchars($pregunta['enunciado'])); ?></p>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'A' ? 'bg-success text-white' : 'bg-light'; ?> rounded mb-1">
                                                <strong>A:</strong> <?php echo nl2br(htmlspecialchars($pregunta['opcion_a'])); ?>
                                            </div>
                                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'B' ? 'bg-success text-white' : 'bg-light'; ?> rounded mb-1">
                                                <strong>B:</strong> <?php echo nl2br(htmlspecialchars($pregunta['opcion_b'])); ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <?php if (!empty($pregunta['opcion_c'])): ?>
                                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'C' ? 'bg-success text-white' : 'bg-light'; ?> rounded mb-1">
                                                <strong>C:</strong> <?php echo nl2br(htmlspecialchars($pregunta['opcion_c'])); ?>
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($pregunta['opcion_d'])): ?>
                                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'D' ? 'bg-success text-white' : 'bg-light'; ?> rounded mb-1">
                                                <strong>D:</strong> <?php echo nl2br(htmlspecialchars($pregunta['opcion_d'])); ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Resultados -->
            <div class="tab-pane fade" id="resultados" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-bar me-2"></i>Resultados de Estudiantes
                            </h5>
                            <div>
                                <a href="respuestas_estudiante.php?examen_id=<?php echo $examen_id; ?>" class="btn btn-outline-primary me-2">
                                    <i class="fas fa-edit me-1"></i>Registrar Respuestas
                                </a>
                                <a href="resultados.php?examen_id=<?php echo $examen_id; ?>" class="btn btn-primary">
                                    <i class="fas fa-list me-1"></i>Ver Todos los Resultados
                                </a>
                            </div>
                        </div>
                        
                        <!-- Últimos resultados -->
                        <h6 class="mb-3">Últimos Resultados Registrados</h6>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Estudiante</th>
                                        <th>Identificación</th>
                                        <th>Grado/Grupo</th>
                                        <th>Puntaje</th>
                                        <th>Porcentaje</th>
                                        <th>Desempeño</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($ultimos_resultados) > 0): ?>
                                        <?php foreach ($ultimos_resultados as $resultado): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($resultado['primer_apellido'] . ' ' . $resultado['primer_nombre']); ?></td>
                                            <td><?php echo htmlspecialchars($resultado['identificacion']); ?></td>
                                            <td><?php echo htmlspecialchars($resultado['grado_nombre'] . ' ' . ($resultado['grupo_nombre'] ?? '')); ?></td>
                                            <td><?php echo number_format($resultado['puntaje_total'], 1); ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress me-2" style="width: 60px; height: 20px;">
                                                        <div class="progress-bar" style="width: <?php echo $resultado['porcentaje']; ?>%"></div>
                                                    </div>
                                                    <span><?php echo number_format($resultado['porcentaje'], 1); ?>%</span>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-<?php echo getNivelBadgeColor($resultado['nivel_desempeno']); ?>"><?php echo $resultado['nivel_desempeno']; ?></span></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($resultado['fecha_finalizacion'])); ?></td>
                                            <td>
                                                <a href="respuestas_estudiante.php?examen_id=<?php echo $examen_id; ?>&estudiante_id=<?php echo $resultado['estudiante_id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No hay resultados registrados</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Programación -->
            <div class="tab-pane fade" id="programacion" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-calendar-alt me-2"></i>Programación del Examen
                            </h5>
                            <a href="programar_examen.php?examen_id=<?php echo $examen_id; ?>" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Nueva Programación
                            </a>
                        </div>
                        
                        <?php if (count($programaciones) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Fecha Programada</th>
                                            <th>Grado/Grupo</th>
                                            <th>Docente</th>
                                            <th>Duración</th>
                                            <th>Salón</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($programaciones as $prog): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($prog['fecha_programada'])); ?></td>
                                            <td><?php echo htmlspecialchars($prog['grado_nombre'] . ' ' . ($prog['grupo_nombre'] ?? 'Todos')); ?></td>
                                            <td><?php echo htmlspecialchars($prog['docente_nombre'] . ' ' . $prog['docente_apellido']); ?></td>
                                            <td><?php echo $prog['duracion_minutos']; ?> min</td>
                                            <td><?php echo htmlspecialchars($prog['salon'] ?? 'No asignado'); ?></td>
                                            <td><span class="badge bg-<?php echo getEstadoBadgeColor($prog['estado']); ?>"><?php echo $prog['estado']; ?></span></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="ver_programacion.php?id=<?php echo $prog['id']; ?>" class="btn btn-outline-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="editar_programacion.php?id=<?php echo $prog['id']; ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle fa-2x mb-3"></i>
                                <h5>Sin programaciones</h5>
                                <p>Este examen aún no tiene programaciones registradas.</p>
                                <a href="programar_examen.php?examen_id=<?php echo $examen_id; ?>" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i>Crear Primera Programación
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gráfico de distribución
        const distribucionCtx = document.getElementById('distribucionChart');
        if (distribucionCtx) {
            new Chart(distribucionCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode(array_column($distribucion_notas, 'rango')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($distribucion_notas, 'cantidad')); ?>,
                        backgroundColor: [
                            '#28a745',
                            '#17a2b8',
                            '#ffc107',
                            '#dc3545'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
        
        // Gráfico de competencias
        const competenciasCtx = document.getElementById('competenciasChart');
        if (competenciasCtx) {
            new Chart(competenciasCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_column($analisis_competencias, 'competencia_nombre')); ?>,
                    datasets: [{
                        label: 'Porcentaje de Acierto',
                        data: <?php echo json_encode(array_column($analisis_competencias, 'porcentaje_acierto')); ?>,
                        backgroundColor: '#007bff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }
        
        function imprimirInforme() {
            window.print();
        }
        
        // Funciones auxiliares
        function getProgressBarColor(porcentaje) {
            if (porcentaje >= 90) return 'success';
            if (porcentaje >= 70) return 'info';
            if (porcentaje >= 50) return 'warning';
            return 'danger';
        }
        
        function getNivelColor(nivel) {
            switch(nivel) {
                case 'Superior': return 'success';
                case 'Adecuado': return 'info';
                case 'Básico': return 'warning';
                default: return 'danger';
            }
        }
        
        function getNivelBadgeColor(nivel) {
            switch(nivel) {
                case 'Excelente': return 'success';
                case 'Satisfactorio': return 'info';
                default: return 'danger';
            }
        }
        
        function getEstadoBadgeColor(estado) {
            switch(estado) {
                case 'Finalizado': return 'success';
                case 'En Progreso': return 'info';
                case 'Programado': return 'warning';
                default: return 'secondary';
            }
        }
    </script>
</body>
</html>

<?php
// Función auxiliar para el color de la barra de progreso
function getProgressBarColor($porcentaje) {
    if ($porcentaje >= 90) return 'success';
    if ($porcentaje >= 70) return 'info';
    if ($porcentaje >= 50) return 'warning';
    return 'danger';
}

function getNivelColor($nivel) {
    switch($nivel) {
        case 'Superior': return 'success';
        case 'Adecuado': return 'info';
        case 'Básico': return 'warning';
        default: return 'danger';
    }
}

function getNivelBadgeColor($nivel) {
    switch($nivel) {
        case 'Excelente': return 'success';
        case 'Satisfactorio': return 'info';
        default: return 'danger';
    }
}

function getEstadoBadgeColor($estado) {
    switch($estado) {
        case 'Finalizado': return 'success';
        case 'En Progreso': return 'info';
        case 'Programado': return 'warning';
        default: return 'secondary';
    }
}
?>