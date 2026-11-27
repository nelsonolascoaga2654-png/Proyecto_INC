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

 $programacion_id = isset($_GET['programacion_id']) ? $_GET['programacion_id'] : 0;
 $accion = isset($_GET['accion']) ? $_GET['accion'] : 'vista';

if ($programacion_id <= 0) {
    header('Location: examenes.php');
    exit();
}

try {
    // Obtener programación
    $query = "SELECT p.*, e.codigo_examen, e.titulo, e.modalidad, e.duracion_minutos, 
                     e.aleatorio_preguntas, e.aleatorio_opciones, e.mostrar_resultados, e.permitir_retroceso,
                     a.nombre as area_nombre, g.nombre as grado_nombre, gr.nombre as grupo_nombre,
                     u.nombre as docente_nombre, u.apellido as docente_apellido
              FROM examview_programacion p 
              JOIN examview_examen e ON p.examen_id = e.id 
              JOIN areas a ON e.area_id = a.id 
              JOIN grados g ON e.grado_id = g.id 
              LEFT JOIN grupos gr ON p.grupo_id = gr.id 
              LEFT JOIN usuarios u ON p.docente_id = u.id 
              WHERE p.id = :programacion_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':programacion_id', $programacion_id);
    $stmt->execute();
    $programacion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$programacion) {
        header('Location: examenes.php');
        exit();
    }
    
    // Obtener estudiantes del grupo
    $query = "SELECT e.id, e.primer_nombre, e.primer_apellido, e.identificacion,
                     g.nombre as grado_nombre, gr.nombre as grupo_nombre
              FROM estudiantes e 
              JOIN grados g ON e.grado_id = g.id 
              LEFT JOIN grupos gr ON e.grupo_id = gr.id 
              WHERE e.grado_id = :grado_id 
              AND (p.grupo_id IS NULL OR e.grupo_id = p.grupo_id)
              AND e.estado = 'Matriculado'
              ORDER BY e.primer_apellido, e.primer_nombre";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':grado_id', $programacion['grado_id']);
    if ($programacion['grupo_id']) {
        $stmt->bindParam(':grupo_id', $programacion['grupo_id']);
    }
    $stmt->execute();
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener preguntas del examen
    $query = "SELECT ep.*, p.enunciado, p.opcion_a, p.opcion_b, p.opcion_c, p.opcion_d, p.respuesta_correcta,
                     ec.nombre as competencia_nombre
              FROM examview_examen_preguntas ep 
              JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id 
              JOIN examview_competencia ec ON p.competencia_id = ec.id 
              WHERE ep.examen_id = :examen_id 
              ORDER BY ep.orden";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $programacion['examen_id']);
    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si es aleatorio, mezclar preguntas
    if ($programacion['aleatorio_preguntas']) {
        shuffle($preguntas);
    }
    
    // Obtener sesiones activas
    $query = "SELECT s.*, e.primer_nombre, e.primer_apellido
              FROM examview_sesion s 
              JOIN estudiantes e ON s.estudiante_id = e.id 
              WHERE s.programacion_id = :programacion_id 
              ORDER BY s.fecha_inicio DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':programacion_id', $programacion_id);
    $stmt->execute();
    $sesiones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($accion) {
        case 'iniciar_sesion':
            try {
                $estudiante_id = $_POST['estudiante_id'];
                $codigo_acceso = $_POST['codigo_acceso'];
                
                // Validar código de acceso
                if ($programacion['codigo_acceso'] && $codigo_acceso !== $programacion['codigo_acceso']) {
                    throw new Exception('Código de acceso incorrecto');
                }
                
                // Verificar si ya tiene una sesión activa
                $query = "SELECT id FROM examview_sesion 
                          WHERE programacion_id = :programacion_id AND estudiante_id = :estudiante_id 
                          AND estado IN ('Iniciado', 'En Progreso')";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':programacion_id', $programacion_id);
                $stmt->bindParam(':estudiante_id', $estudiante_id);
                $stmt->execute();
                $sesion_existente = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($sesion_existente) {
                    $_SESSION['sesion_id'] = $sesion_existente['id'];
                    header('Location: ?programacion_id=' . $programacion_id . '&accion=examen');
                    exit();
                }
                
                // Crear nueva sesión
                $query = "INSERT INTO examview_sesion 
                          (programacion_id, estudiante_id, fecha_inicio, estado, ip_address, user_agent) 
                          VALUES 
                          (:programacion_id, :estudiante_id, NOW(), 'Iniciado', :ip_address, :user_agent)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':programacion_id', $programacion_id);
                $stmt->bindParam(':estudiante_id', $estudiante_id);
                $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
                $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);
                $stmt->execute();
                
                $sesion_id = $db->lastInsertId();
                $_SESSION['sesion_id'] = $sesion_id;
                
                header('Location: ?programacion_id=' . $programacion_id . '&accion=examen');
                exit();
                
            } catch (Exception $e) {
                $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
            }
            break;
            
        case 'guardar_respuesta':
            try {
                $sesion_id = $_SESSION['sesion_id'];
                $pregunta_id = $_POST['pregunta_id'];
                $respuesta = $_POST['respuesta'];
                $tiempo_pregunta = $_POST['tiempo_pregunta'];
                
                // Obtener información de la pregunta
                $query = "SELECT ep.puntaje, p.respuesta_correcta 
                          FROM examview_examen_preguntas ep 
                          JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id 
                          WHERE ep.examen_id = :examen_id AND ep.pregunta_id = :pregunta_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $programacion['examen_id']);
                $stmt->bindParam(':pregunta_id', $pregunta_id);
                $stmt->execute();
                $pregunta_info = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $es_correcta = ($respuesta === $pregunta_info['respuesta_correcta']) ? 1 : 0;
                $puntaje_obtenido = $es_correcta ? $pregunta_info['puntaje'] : 0;
                
                // Guardar respuesta
                $query = "INSERT INTO examview_respuesta_estudiante 
                          (examen_id, estudiante_id, pregunta_id, respuesta_seleccionada, es_correcta, puntaje_obtenido, tiempo_respuesta) 
                          VALUES 
                          (:examen_id, :estudiante_id, :pregunta_id, :respuesta, :es_correcta, :puntaje_obtenido, :tiempo_respuesta)
                          ON DUPLICATE KEY UPDATE 
                          respuesta_seleccionada = VALUES(respuesta_seleccionada),
                          es_correcta = VALUES(es_correcta),
                          puntaje_obtenido = VALUES(puntaje_obtenido),
                          tiempo_respuesta = VALUES(tiempo_respuesta),
                          fecha_respuesta = NOW()";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $programacion['examen_id']);
                $stmt->bindParam(':estudiante_id', $_SESSION['estudiante_id']);
                $stmt->bindParam(':pregunta_id', $pregunta_id);
                $stmt->bindParam(':respuesta', $respuesta);
                $stmt->bindParam(':es_correcta', $es_correcta);
                $stmt->bindParam(':puntaje_obtenido', $puntaje_obtenido);
                $stmt->bindParam(':tiempo_respuesta', $tiempo_pregunta);
                $stmt->execute();
                
                echo json_encode(['success' => true]);
                exit();
                
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
                exit();
            }
            break;
            
        case 'finalizar_examen':
            try {
                $sesion_id = $_SESSION['sesion_id'];
                
                // Actualizar sesión
                $query = "UPDATE examview_sesion SET estado = 'Finalizado', fecha_fin = NOW() 
                          WHERE id = :sesion_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':sesion_id', $sesion_id);
                $stmt->execute();
                
                // Calcular resultados
                $query = "SELECT SUM(puntaje_obtenido) as total_puntaje, 
                                 COUNT(*) as total_preguntas,
                                 SUM(CASE WHEN es_correcta = 1 THEN 1 ELSE 0 END) as correctas
                          FROM examview_respuesta_estudiante 
                          WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $programacion['examen_id']);
                $stmt->bindParam(':estudiante_id', $_SESSION['estudiante_id']);
                $stmt->execute();
                $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Obtener puntaje total del examen
                $query = "SELECT puntaje_total FROM examview_examen WHERE id = :examen_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $programacion['examen_id']);
                $stmt->execute();
                $examen_info = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $porcentaje = ($resultado['total_puntaje'] / $examen_info['puntaje_total']) * 100;
                $nivel_desempeno = 'Insuficiente';
                if ($porcentaje >= 90) $nivel_desempeno = 'Excelente';
                elseif ($porcentaje >= 70) $nivel_desempeno = 'Satisfactorio';
                
                // Guardar resultado
                $query = "INSERT INTO examview_resultado_examen 
                          (examen_id, estudiante_id, programacion_id, sesion_id, puntaje_total, porcentaje, 
                           preguntas_correctas, preguntas_incorrectas, nivel_desempeno, fecha_finalizacion) 
                          VALUES 
                          (:examen_id, :estudiante_id, :programacion_id, :sesion_id, :puntaje_total, :porcentaje, 
                           :correctas, :incorrectas, :nivel_desempeno, NOW())
                          ON DUPLICATE KEY UPDATE 
                          puntaje_total = VALUES(puntaje_total),
                          porcentaje = VALUES(porcentaje),
                          preguntas_correctas = VALUES(preguntas_correctas),
                          preguntas_incorrectas = VALUES(preguntas_incorrectas),
                          nivel_desempeno = VALUES(nivel_desempeno),
                          fecha_finalizacion = VALUES(fecha_finalizacion)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $programacion['examen_id']);
                $stmt->bindParam(':estudiante_id', $_SESSION['estudiante_id']);
                $stmt->bindParam(':programacion_id', $programacion_id);
                $stmt->bindParam(':sesion_id', $sesion_id);
                $stmt->bindParam(':puntaje_total', $resultado['total_puntaje']);
                $stmt->bindParam(':porcentaje', $porcentaje);
                $stmt->bindParam(':correctas', $resultado['correctas']);
                $stmt->bindParam(':incorrectas', $resultado['total_preguntas'] - $resultado['correctas']);
                $stmt->bindParam(':nivel_desempeno', $nivel_desempeno);
                $stmt->execute();
                
                // Generar análisis por competencia
                generarAnalisisPorCompetencia($db, $programacion['examen_id'], $_SESSION['estudiante_id']);
                
                unset($_SESSION['sesion_id']);
                unset($_SESSION['estudiante_id']);
                
                header('Location: ?programacion_id=' . $programacion_id . '&accion=resultados&estudiante_id=' . $_SESSION['estudiante_id']);
                exit();
                
            } catch (Exception $e) {
                $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
            }
            break;
    }
}

function generarAnalisisPorCompetencia($db, $examen_id, $estudiante_id) {
    // Obtener resultado del examen
    $query = "SELECT id FROM examview_resultado_examen 
              WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$resultado) return;
    
    // Analizar por competencia
    $query = "SELECT p.competencia_id, ec.nombre as competencia_nombre,
                     COUNT(*) as total_preguntas,
                     SUM(CASE WHEN re.es_correcta = 1 THEN 1 ELSE 0 END) as correctas
              FROM examview_respuesta_estudiante re 
              JOIN examview_banco_preguntas p ON re.pregunta_id = p.id 
              JOIN examview_competencia ec ON p.competencia_id = ec.id 
              WHERE re.examen_id = :examen_id AND re.estudiante_id = :estudiante_id 
              GROUP BY p.competencia_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->execute();
    $competencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($competencias as $comp) {
        $porcentaje = ($comp['correctas'] / $comp['total_preguntas']) * 100;
        $nivel_logro = 'Insuficiente';
        if ($porcentaje >= 90) $nivel_logro = 'Superior';
        elseif ($porcentaje >= 70) $nivel_logro = 'Adecuado';
        elseif ($porcentaje >= 50) $nivel_logro = 'Básico';
        
        $query = "INSERT INTO examview_analisis_competencia 
                  (resultado_examen_id, competencia_id, total_preguntas, preguntas_correctas, porcentaje_acierto, nivel_logro) 
                  VALUES 
                  (:resultado_examen_id, :competencia_id, :total_preguntas, :preguntas_correctas, :porcentaje_acierto, :nivel_logro)
                  ON DUPLICATE KEY UPDATE 
                  total_preguntas = VALUES(total_preguntas),
                  preguntas_correctas = VALUES(preguntas_correctas),
                  porcentaje_acierto = VALUES(porcentaje_acierto),
                  nivel_logro = VALUES(nivel_logro)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':resultado_examen_id', $resultado['id']);
        $stmt->bindParam(':competencia_id', $comp['competencia_id']);
        $stmt->bindParam(':total_preguntas', $comp['total_preguntas']);
        $stmt->bindParam(':preguntas_correctas', $comp['correctas']);
        $stmt->bindParam(':porcentaje_acierto', $porcentaje);
        $stmt->bindParam(':nivel_logro', $nivel_logro);
        $stmt->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplicar Examen - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .timer {
            font-size: 2rem;
            font-weight: bold;
            color: #dc3545;
        }
        .pregunta-container {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .opcion-card {
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .opcion-card:hover {
            border-color: #007bff;
            background: #e3f2fd;
        }
        .opcion-card.selected {
            border-color: #007bff;
            background: #e3f2fd;
        }
        .opcion-card.correct {
            border-color: #28a745;
            background: #d4edda;
        }
        .opcion-card.incorrect {
            border-color: #dc3545;
            background: #f8d7da;
        }
        .progress-tiempo {
            height: 8px;
            border-radius: 4px;
        }
        .estudiante-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        .estudiante-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .sesion-activa {
            border-left: 4px solid #28a745;
            background: #d4edda;
        }
        .exam-mode {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            min-height: 100vh;
        }
        .exam-container {
            background: white;
            border-radius: 15px;
            margin: 20px auto;
            max-width: 800px;
        }
    </style>
</head>
<body>
    <?php if ($accion === 'vista'): ?>
    <!-- Vista del docente -->
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-play-circle me-2"></i>Aplicar Examen</h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($programacion['codigo_examen'] . ' - ' . $programacion['titulo']); ?></p>
            </div>
            <a href="examenes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Volver
            </a>
        </div>
        
        <?php echo $mensaje; ?>
        
        <!-- Información de la programación -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5>Información de la Aplicación</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Fecha y Hora:</strong> <?php echo date('d/m/Y H:i', strtotime($programacion['fecha_programada'])); ?></p>
                                <p><strong>Duración:</strong> <?php echo $programacion['duracion_minutos']; ?> minutos</p>
                                <p><strong>Grado:</strong> <?php echo htmlspecialchars($programacion['grado_nombre'] . ' ' . ($programacion['grupo_nombre'] ?? 'Todos')); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Docente:</strong> <?php echo htmlspecialchars($programacion['docente_nombre'] . ' ' . $programacion['docente_apellido']); ?></p>
                                <p><strong>Modalidad:</strong> <?php echo htmlspecialchars($programacion['modalidad']); ?></p>
                                <p><strong>Salón:</strong> <?php echo htmlspecialchars($programacion['salon'] ?? 'No asignado'); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h6>Estado</h6>
                            <div class="alert alert-<?php echo getEstadoColor($programacion['estado']); ?>">
                                <?php echo htmlspecialchars($programacion['estado']); ?>
                            </div>
                            <?php if ($programacion['estado'] === 'Programado'): ?>
                            <button type="button" class="btn btn-success" onclick="iniciarExamen()">
                                <i class="fas fa-play me-1"></i>Iniciar Examen
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Control de acceso -->
        <div class="card mb-4">
            <div class="card-body">
                <h5><i class="fas fa-key me-2"></i>Control de Acceso</h5>
                <?php if ($programacion['codigo_acceso']): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Código de Acceso:</strong> <code style="font-size: 1.2rem;"><?php echo htmlspecialchars($programacion['codigo_acceso']); ?></code>
                    <button type="button" class="btn btn-sm btn-outline-primary ms-2" onclick="copiarCodigo()">
                        <i class="fas fa-copy me-1"></i>Copiar
                    </button>
                </div>
                <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    No se ha configurado un código de acceso. Los estudiantes podrán ingresar sin restricción.
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6>Estudiantes del Grupo</h6>
                        <div class="list-group" style="max-height: 300px; overflow-y: auto;">
                            <?php foreach ($estudiantes as $estudiante): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . $estudiante['primer_nombre']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($estudiante['identificacion']); ?></small>
                                    </div>
                                    <span class="badge bg-secondary">Pendiente</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6>Sesiones Activas</h6>
                        <div class="list-group" style="max-height: 300px; overflow-y: auto;">
                            <?php if (count($sesiones) > 0): ?>
                                <?php foreach ($sesiones as $sesion): ?>
                                <div class="list-group-item sesion-activa">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?php echo htmlspecialchars($sesion['primer_apellido'] . ' ' . $sesion['primer_nombre']); ?></strong>
                                            <br><small class="text-muted">
                                                Inicio: <?php echo date('H:i:s', strtotime($sesion['fecha_inicio'])); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php echo getSesionColor($sesion['estado']); ?>">
                                            <?php echo $sesion['estado']; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-users fa-2x mb-2"></i>
                                    <p>No hay sesiones activas</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Monitoreo en tiempo real -->
        <div class="card">
            <div class="card-body">
                <h5><i class="fas fa-chart-line me-2"></i>Monitoreo en Tiempo Real</h5>
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center">
                            <h3 class="text-primary"><?php echo count($sesiones); ?></h3>
                            <p class="text-muted">Sesiones Activas</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h3 class="text-success"><?php echo count($estudiantes); ?></h3>
                            <p class="text-muted">Total Estudiantes</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h3 class="text-info"><?php echo count($preguntas); ?></h3>
                            <p class="text-muted">Preguntas</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h3 class="text-warning"><?php echo $programacion['duracion_minutos']; ?></h3>
                            <p class="text-muted">Minutos</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php elseif ($accion === 'login'): ?>
    <!-- Login del estudiante -->
    <div class="container-fluid vh-100 d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div class="card shadow-lg" style="width: 100%; max-width: 500px;">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <i class="fas fa-graduation-cap fa-3x text-primary mb-3"></i>
                    <h3>Acceso al Examen</h3>
                    <p class="text-muted"><?php echo htmlspecialchars($programacion['codigo_examen'] . ' - ' . $programacion['titulo']); ?></p>
                </div>
                
                <form method="post" action="?programacion_id=<?php echo $programacion_id; ?>&accion=iniciar_sesion">
                    <div class="mb-3">
                        <label for="estudiante_id" class="form-label">Seleccione su nombre</label>
                        <select class="form-select" id="estudiante_id" name="estudiante_id" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($estudiantes as $estudiante): ?>
                            <option value="<?php echo $estudiante['id']; ?>">
                                <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . $estudiante['primer_nombre']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($programacion['codigo_acceso']): ?>
                    <div class="mb-3">
                        <label for="codigo_acceso" class="form-label">Código de Acceso</label>
                        <input type="text" class="form-control" id="codigo_acceso" name="codigo_acceso" required>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="confirmacion" required>
                            <label class="form-check-label" for="confirmacion">
                                Confirmo que estoy listo para comenzar el examen
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-sign-in-alt me-2"></i>Iniciar Examen
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <?php elseif ($accion === 'examen'): ?>
    <!-- Interfaz del examen -->
    <div class="exam-mode">
        <div class="container-fluid py-3">
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center text-white">
                        <div>
                            <h4 class="mb-0"><?php echo htmlspecialchars($programacion['titulo']); ?></h4>
                            <small>Estudiante: <?php echo htmlspecialchars($_SESSION['estudiante_nombre']); ?></small>
                        </div>
                        <div class="text-end">
                            <div class="timer" id="timer">00:00:00</div>
                            <small>Tiempo restante</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="exam-container">
            <div class="card-body">
                <!-- Barra de progreso -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Pregunta <span id="numero-pregunta">1</span> de <?php echo count($preguntas); ?></span>
                        <span id="porcentaje-progreso">0%</span>
                    </div>
                    <div class="progress progress-tiempo">
                        <div class="progress-bar bg-info" id="barra-progreso" style="width: 0%"></div>
                    </div>
                </div>
                
                <!-- Contenedor de preguntas -->
                <div id="preguntas-container">
                    <?php foreach ($preguntas as $index => $pregunta): ?>
                    <div class="pregunta-container" id="pregunta-<?php echo $index; ?>" style="<?php echo $index === 0 ? '' : 'display: none;'; ?>">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5>Pregunta <?php echo $index + 1; ?></h5>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($pregunta['competencia_nombre']); ?></span>
                        </div>
                        
                        <div class="mb-4">
                            <p class="lead"><?php echo nl2br(htmlspecialchars($pregunta['enunciado'])); ?></p>
                        </div>
                        
                        <div class="opciones-container">
                            <?php 
                            $opciones = ['A' => $pregunta['opcion_a'], 'B' => $pregunta['opcion_b']];
                            if (!empty($pregunta['opcion_c'])) $opciones['C'] = $pregunta['opcion_c'];
                            if (!empty($pregunta['opcion_d'])) $opciones['D'] = $pregunta['opcion_d'];
                            
                            if ($programacion['aleatorio_opciones']) {
                                $keys = array_keys($opciones);
                                shuffle($keys);
                                $opciones_aleatorias = [];
                                foreach ($keys as $key) {
                                    $opciones_aleatorias[$key] = $opciones[$key];
                                }
                                $opciones = $opciones_aleatorias;
                            }
                            ?>
                            
                            <?php foreach ($opciones as $letra => $opcion): ?>
                            <div class="opcion-card" data-letra="<?php echo $letra; ?>" onclick="seleccionarOpcion(this, '<?php echo $pregunta['id']; ?>', '<?php echo $letra; ?>')">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                             style="width: 30px; height: 30px; min-width: 30px;">
                                            <?php echo $letra; ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <?php echo nl2br(htmlspecialchars($opcion)); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn btn-secondary" onclick="anteriorPregunta()" <?php echo $index === 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-arrow-left me-1"></i>Anterior
                            </button>
                            <button type="button" class="btn btn-primary" onclick="siguientePregunta()" <?php echo $index === count($preguntas) - 1 ? 'onclick="finalizarExamen()"' : ''; ?>>
                                <?php echo $index === count($preguntas) - 1 ? 'Finalizar' : 'Siguiente'; ?>
                                <i class="fas fa-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php elseif ($accion === 'resultados'): ?>
    <!-- Resultados del estudiante -->
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-chart-bar me-2"></i>Resultados del Examen</h2>
            <a href="examenes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Volver
            </a>
        </div>
        
        <div class="card">
            <div class="card-body text-center">
                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                <h3>¡Examen Completado!</h3>
                <p class="lead">Tus respuestas han sido guardadas correctamente.</p>
                <p class="text-muted">El docente te informará sobre los resultados.</p>
                <button type="button" class="btn btn-primary" onclick="window.close()">
                    <i class="fas fa-times me-1"></i>Cerrar
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let preguntaActual = 0;
        let totalPreguntas = <?php echo count($preguntas); ?>;
        let respuestas = {};
        let tiempoInicio = Date.now();
        let timerInterval;
        let duracionMinutos = <?php echo $programacion['duracion_minutos']; ?>;
        
        // Iniciar examen
        function iniciarExamen() {
            if (confirm('¿Está seguro de iniciar el examen? Los estudiantes podrán comenzar a ingresar.')) {
                // Actualizar estado de programación
                fetch('actualizar_estado.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        programacion_id: <?php echo $programacion_id; ?>,
                        estado: 'En Progreso'
                    })
                }).then(() => {
                    location.reload();
                });
            }
        }
        
        // Copiar código de acceso
        function copiarCodigo() {
            const codigo = '<?php echo $programacion['codigo_acceso']; ?>';
            navigator.clipboard.writeText(codigo).then(() => {
                alert('Código copiado al portapapeles');
            });
        }
        
        // Timer del examen
        function iniciarTimer() {
            const tiempoLimite = duracionMinutos * 60 * 1000; // Convertir a milisegundos
            
            timerInterval = setInterval(() => {
                const tiempoTranscurrido = Date.now() - tiempoInicio;
                const tiempoRestante = tiempoLimite - tiempoTranscurrido;
                
                if (tiempoRestante <= 0) {
                    clearInterval(timerInterval);
                    finalizarExamen();
                    return;
                }
                
                const horas = Math.floor(tiempoRestante / 3600000);
                const minutos = Math.floor((tiempoRestante % 3600000) / 60000);
                const segundos = Math.floor((tiempoRestante % 60000) / 1000);
                
                document.getElementById('timer').textContent = 
                    `${String(horas).padStart(2, '0')}:${String(minutos).padStart(2, '0')}:${String(segundos).padStart(2, '0')}`;
            }, 1000);
        }
        
        // Seleccionar opción
        function seleccionarOpcion(elemento, preguntaId, letra) {
            // Remover selección anterior
            elemento.parentElement.querySelectorAll('.opcion-card').forEach(op => {
                op.classList.remove('selected');
            });
            
            // Marcar nueva selección
            elemento.classList.add('selected');
            
            // Guardar respuesta
            respuestas[preguntaId] = letra;
            
            // Enviar respuesta al servidor
            fetch('?programacion_id=<?php echo $programacion_id; ?>&accion=guardar_respuesta', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `pregunta_id=${preguntaId}&respuesta=${letra}&tiempo_pregunta=${Date.now() - tiempoInicio}`
            });
        }
        
        // Navegación entre preguntas
        function siguientePregunta() {
            if (preguntaActual < totalPreguntas - 1) {
                document.getElementById(`pregunta-${preguntaActual}`).style.display = 'none';
                preguntaActual++;
                document.getElementById(`pregunta-${preguntaActual}`).style.display = 'block';
                actualizarProgreso();
            }
        }
        
        function anteriorPregunta() {
            if (preguntaActual > 0) {
                document.getElementById(`pregunta-${preguntaActual}`).style.display = 'none';
                preguntaActual--;
                document.getElementById(`pregunta-${preguntaActual}`).style.display = 'block';
                actualizarProgreso();
            }
        }
        
        function actualizarProgreso() {
            const progreso = ((preguntaActual + 1) / totalPreguntas) * 100;
            document.getElementById('numero-pregunta').textContent = preguntaActual + 1;
            document.getElementById('porcentaje-progreso').textContent = Math.round(progreso) + '%';
            document.getElementById('barra-progreso').style.width = progreso + '%';
        }
        
        // Finalizar examen
        function finalizarExamen() {
            if (confirm('¿Está seguro de finalizar el examen? No podrá modificar sus respuestas después.')) {
                clearInterval(timerInterval);
                
                fetch('?programacion_id=<?php echo $programacion_id; ?>&accion=finalizar_examen', {
                    method: 'POST'
                }).then(() => {
                    window.location.href = '?programacion_id=<?php echo $programacion_id; ?>&accion=resultados';
                });
            }
        }
        
        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('timer')) {
                iniciarTimer();
            }
        });
        
        // Prevenir cierre de ventana
        window.addEventListener('beforeunload', function(e) {
            if (document.getElementById('timer')) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    </script>
</body>
</html>

<?php
function getEstadoColor($estado) {
    switch($estado) {
        case 'Programado': return 'info';
        case 'En Progreso': return 'warning';
        case 'Finalizado': return 'success';
        case 'Cancelado': return 'danger';
        default: return 'secondary';
    }
}

function getSesionColor($estado) {
    switch($estado) {
        case 'Iniciado': return 'info';
        case 'En Progreso': return 'warning';
        case 'Finalizado': return 'success';
        case 'Abandonado': return 'danger';
        default: return 'secondary';
    }
}
?>