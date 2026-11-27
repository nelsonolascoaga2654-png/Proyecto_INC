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

 $paso = isset($_GET['paso']) ? (int)$_GET['paso'] : 1;
 $examen_data = isset($_SESSION['examen_data']) ? $_SESSION['examen_data'] : array();
 $mensaje = '';

// Procesar cada paso
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($paso) {
        case 1: // Información básica
            $_SESSION['examen_data'] = array(
                'titulo' => $_POST['titulo'],
                'descripcion' => $_POST['descripcion'],
                'tipo_examen_id' => $_POST['tipo_examen_id'],
                'area_id' => $_POST['area_id'],
                'grado_id' => $_POST['grado_id'],
                'grupo_id' => $_POST['grupo_id'],
                'modalidad' => $_POST['modalidad'],
                'duracion_minutos' => $_POST['duracion_minutos'],
                'puntaje_total' => $_POST['puntaje_total'],
                'instrucciones' => $_POST['instrucciones']
            );
            header('Location: ?paso=2');
            exit();
            
        case 2: // Selección de competencias
            $_SESSION['examen_data']['competencias'] = $_POST['competencias'];
            header('Location: ?paso=3');
            exit();
            
        case 3: // Selección de preguntas
            $_SESSION['examen_data']['preguntas'] = $_POST['preguntas_seleccionadas'];
            $_SESSION['examen_data']['puntajes'] = $_POST['puntajes'];
            header('Location: ?paso=4');
            exit();
            
        case 4: // Configuración adicional
            $_SESSION['examen_data']['configuracion'] = array(
                'aleatorio_preguntas' => isset($_POST['aleatorio_preguntas']),
                'aleatorio_opciones' => isset($_POST['aleatorio_opciones']),
                'mostrar_resultados' => isset($_POST['mostrar_resultados']),
                'permitir_retroceso' => isset($_POST['permitir_retroceso']),
                'fecha_aplicacion' => $_POST['fecha_aplicacion'],
                'hora_inicio' => $_POST['hora_inicio']
            );
            header('Location: ?paso=5');
            exit();
            
        case 5: // Confirmación y guardado
            try {
                $db->beginTransaction();
                
                // Insertar examen
                $query = "INSERT INTO examview_examen 
                          (codigo_examen, titulo, descripcion, tipo_examen_id, area_id, grado_id, 
                           modalidad, duracion_minutos, puntaje_total, instrucciones, 
                           aleatorio_preguntas, aleatorio_opciones, mostrar_resultados, permitir_retroceso, 
                           creado_por) 
                          VALUES 
                          (:codigo_examen, :titulo, :descripcion, :tipo_examen_id, :area_id, :grado_id, 
                           :modalidad, :duracion_minutos, :puntaje_total, :instrucciones, 
                           :aleatorio_preguntas, :aleatorio_opciones, :mostrar_resultados, :permitir_retroceso, 
                           :creado_por)";
                
                $stmt = $db->prepare($query);
                $codigo_examen = 'EXAM-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
                
                $stmt->bindParam(':codigo_examen', $codigo_examen);
                $stmt->bindParam(':titulo', $_SESSION['examen_data']['titulo']);
                $stmt->bindParam(':descripcion', $_SESSION['examen_data']['descripcion']);
                $stmt->bindParam(':tipo_examen_id', $_SESSION['examen_data']['tipo_examen_id']);
                $stmt->bindParam(':area_id', $_SESSION['examen_data']['area_id']);
                $stmt->bindParam(':grado_id', $_SESSION['examen_data']['grado_id']);
                $stmt->bindParam(':modalidad', $_SESSION['examen_data']['modalidad']);
                $stmt->bindParam(':duracion_minutos', $_SESSION['examen_data']['duracion_minutos']);
                $stmt->bindParam(':puntaje_total', $_SESSION['examen_data']['puntaje_total']);
                $stmt->bindParam(':instrucciones', $_SESSION['examen_data']['instrucciones']);
                $stmt->bindParam(':aleatorio_preguntas', $_SESSION['examen_data']['configuracion']['aleatorio_preguntas']);
                $stmt->bindParam(':aleatorio_opciones', $_SESSION['examen_data']['configuracion']['aleatorio_opciones']);
                $stmt->bindParam(':mostrar_resultados', $_SESSION['examen_data']['configuracion']['mostrar_resultados']);
                $stmt->bindParam(':permitir_retroceso', $_SESSION['examen_data']['configuracion']['permitir_retroceso']);
                $stmt->bindParam(':creado_por', $_SESSION['user_id']);
                
                $stmt->execute();
                $examen_id = $db->lastInsertId();
                
                // Insertar preguntas del examen
                foreach ($_SESSION['examen_data']['preguntas'] as $index => $pregunta_id) {
                    $query = "INSERT INTO examview_examen_preguntas 
                              (examen_id, pregunta_id, orden, puntaje) 
                              VALUES 
                              (:examen_id, :pregunta_id, :orden, :puntaje)";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':examen_id', $examen_id);
                    $stmt->bindParam(':pregunta_id', $pregunta_id);
                    $stmt->bindParam(':orden', $index + 1);
                    $stmt->bindParam(':puntaje', $_SESSION['examen_data']['puntajes'][$pregunta_id]);
                    $stmt->execute();
                }
                
                // Si es físico, crear programación
                if ($_SESSION['examen_data']['modalidad'] === 'Físico') {
                    $query = "INSERT INTO examview_programacion 
                              (examen_id, grado_id, grupo_id, docente_id, fecha_programada, duracion_minutos, estado) 
                              VALUES 
                              (:examen_id, :grado_id, :grupo_id, :docente_id, :fecha_programada, :duracion_minutos, 'Programado')";
                    
                    $stmt = $db->prepare($query);
                    $fecha_programada = $_SESSION['examen_data']['configuracion']['fecha_aplicacion'] . ' ' . $_SESSION['examen_data']['configuracion']['hora_inicio'];
                    
                    $stmt->bindParam(':examen_id', $examen_id);
                    $stmt->bindParam(':grado_id', $_SESSION['examen_data']['grado_id']);
                    $stmt->bindParam(':grupo_id', $_SESSION['examen_data']['grupo_id']);
                    $stmt->bindParam(':docente_id', $_SESSION['user_id']);
                    $stmt->bindParam(':fecha_programada', $fecha_programada);
                    $stmt->bindParam(':duracion_minutos', $_SESSION['examen_data']['duracion_minutos']);
                    $stmt->execute();
                }
                
                $db->commit();
                
                // Limpiar sesión
                unset($_SESSION['examen_data']);
                
                $mensaje = '<div class="alert alert-success">Examen creado correctamente con código: ' . $codigo_examen . '</div>';
                
                // Redirigir a vista del examen
                header('Location: ver_examen.php?id=' . $examen_id . '&mensaje=' . urlencode($mensaje));
                exit();
                
            } catch (Exception $e) {
                $db->rollBack();
                $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
            }
            break;
    }
}

// Obtener datos para los formularios
try {
    // Tipos de examen
    $query = "SELECT * FROM examview_tipo_examen WHERE activo = 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $tipos_examen = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Áreas (filtradas por docente si no es admin)
    if ($user_role === 'admin') {
        $query = "SELECT * FROM areas ORDER BY orden";
    } else {
        $query = "SELECT DISTINCT a.* FROM areas a 
                  JOIN carga c ON a.id = c.area_id 
                  WHERE c.usuario_id = :user_id AND c.anio_id = (SELECT id FROM anio WHERE estado = 'Activo' LIMIT 1)";
    }
    $stmt = $db->prepare($query);
    if ($user_role !== 'admin') {
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $stmt->execute();
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Grados
    $query = "SELECT * FROM grados ORDER BY orden";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Grupos (si se seleccionó grado)
    if (isset($examen_data['grado_id'])) {
        $query = "SELECT * FROM grupos WHERE grado_id = :grado_id ORDER BY nombre";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':grado_id', $examen_data['grado_id']);
        $stmt->execute();
        $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Competencias (si se seleccionó área y grado)
    if (isset($examen_data['area_id']) && isset($examen_data['grado_id'])) {
        $query = "SELECT ec.*, a.nombre as area_nombre 
                  FROM examview_competencia ec 
                  JOIN areas a ON ec.area_id = a.id 
                  WHERE ec.area_id = :area_id AND ec.estado = 'Activa'
                  AND ec.id IN (
                    SELECT DISTINCT competencia_id 
                    FROM examview_banco_preguntas 
                    WHERE grado_id = :grado_id AND estado = 'Activa'
                  )
                  ORDER BY a.nombre, ec.nombre";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':area_id', $examen_data['area_id']);
        $stmt->bindParam(':grado_id', $examen_data['grado_id']);
        $stmt->execute();
        $competencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Preguntas disponibles (si se seleccionaron competencias)
    if (isset($examen_data['competencias'])) {
        $placeholders = str_repeat('?,', count($examen_data['competencias']) - 1) . '?';
        $query = "SELECT p.*, ec.nombre as competencia_nombre, a.nombre as area_nombre 
                  FROM examview_banco_preguntas p 
                  JOIN examview_competencia ec ON p.competencia_id = ec.id 
                  JOIN areas a ON ec.area_id = a.id 
                  WHERE p.competencia_id IN ($placeholders) 
                  AND p.grado_id = ? AND p.estado = 'Activa'
                  ORDER BY ec.nombre, p.created_at DESC";
        
        $stmt = $db->prepare($query);
        $params = array_merge($examen_data['competencias'], [$examen_data['grado_id']]);
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
        $stmt->execute();
        $preguntas_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Examen - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .step-wizard { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .step-wizard-item { 
            flex: 1; 
            text-align: center; 
            position: relative; 
        }
        .step-wizard-item::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 50%;
            right: -50%;
            height: 2px;
            background: #dee2e6;
            z-index: -1;
        }
        .step-wizard-item:last-child::before {
            display: none;
        }
        .step-wizard-item.active::before {
            background: #007bff;
        }
        .step-wizard-item.completed::before {
            background: #28a745;
        }
        .step-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #dee2e6;
            color: #6c757d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .step-wizard-item.active .step-icon {
            background: #007bff;
            color: white;
        }
        .step-wizard-item.completed .step-icon {
            background: #28a745;
            color: white;
        }
        .pregunta-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .pregunta-card:hover {
            border-color: #007bff;
            box-shadow: 0 2px 8px rgba(0,123,255,0.15);
        }
        .pregunta-card.selected {
            border-color: #007bff;
            background-color: #e3f2fd;
        }
        .competencia-chip {
            display: inline-block;
            padding: 4px 12px;
            background: #e9ecef;
            border-radius: 16px;
            font-size: 0.875rem;
            margin: 2px;
        }
        .competencia-chip.selected {
            background: #007bff;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-plus-circle me-2"></i>Crear Nuevo Examen</h2>
            <a href="examenes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Volver
            </a>
        </div>
        
        <?php echo $mensaje; ?>
        
        <!-- Progreso del wizard -->
        <div class="step-wizard">
            <div class="step-wizard-item <?php echo $paso >= 1 ? ($paso > 1 ? 'completed' : 'active') : ''; ?>">
                <div class="step-icon">1</div>
                <div>Información Básica</div>
            </div>
            <div class="step-wizard-item <?php echo $paso >= 2 ? ($paso > 2 ? 'completed' : 'active') : ''; ?>">
                <div class="step-icon">2</div>
                <div>Competencias</div>
            </div>
            <div class="step-wizard-item <?php echo $paso >= 3 ? ($paso > 3 ? 'completed' : 'active') : ''; ?>">
                <div class="step-icon">3</div>
                <div>Preguntas</div>
            </div>
            <div class="step-wizard-item <?php echo $paso >= 4 ? ($paso > 4 ? 'completed' : 'active') : ''; ?>">
                <div class="step-icon">4</div>
                <div>Configuración</div>
            </div>
            <div class="step-wizard-item <?php echo $paso >= 5 ? ($paso > 5 ? 'completed' : 'active') : ''; ?>">
                <div class="step-icon">5</div>
                <div>Confirmación</div>
            </div>
        </div>
        
        <!-- Paso 1: Información básica -->
        <?php if ($paso === 1): ?>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="fas fa-info-circle me-2"></i>Información Básica del Examen
                </h5>
                <form method="post" action="?paso=1">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="titulo" class="form-label">Título del Examen *</label>
                            <input type="text" class="form-control" id="titulo" name="titulo" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tipo_examen_id" class="form-label">Tipo de Examen *</label>
                            <select class="form-select" id="tipo_examen_id" name="tipo_examen_id" required>
                                <option value="">Seleccione un tipo</option>
                                <?php foreach ($tipos_examen as $tipo): ?>
                                <option value="<?php echo $tipo['id']; ?>">
                                    <?php echo htmlspecialchars($tipo['nombre']); ?> (<?php echo $tipo['modalidad']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="area_id" class="form-label">Área *</label>
                            <select class="form-select" id="area_id" name="area_id" required>
                                <option value="">Seleccione un área</option>
                                <?php foreach ($areas as $area): ?>
                                <option value="<?php echo $area['id']; ?>"><?php echo htmlspecialchars($area['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="grado_id" class="form-label">Grado *</label>
                            <select class="form-select" id="grado_id" name="grado_id" required>
                                <option value="">Seleccione un grado</option>
                                <?php foreach ($grados as $grado): ?>
                                <option value="<?php echo $grado['id']; ?>"><?php echo htmlspecialchars($grado['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="grupo_id" class="form-label">Grupo</label>
                            <select class="form-select" id="grupo_id" name="grupo_id">
                                <option value="">Todos los grupos</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="modalidad" class="form-label">Modalidad *</label>
                            <select class="form-select" id="modalidad" name="modalidad" required>
                                <option value="Online">Online</option>
                                <option value="Físico">Físico</option>
                                <option value="Mixto">Mixto</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="duracion_minutos" class="form-label">Duración (minutos) *</label>
                            <input type="number" class="form-control" id="duracion_minutos" name="duracion_minutos" min="1" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="puntaje_total" class="form-label">Puntaje Total *</label>
                            <input type="number" step="0.01" class="form-control" id="puntaje_total" name="puntaje_total" value="100" min="0.01" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instrucciones" class="form-label">Instrucciones</label>
                        <textarea class="form-control" id="instrucciones" name="instrucciones" rows="4"></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            Siguiente <i class="fas fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Paso 2: Selección de competencias -->
        <?php elseif ($paso === 2): ?>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="fas fa-bullseye me-2"></i>Seleccionar Competencias a Evaluar
                </h5>
                <p class="text-muted mb-4">
                    Seleccione las competencias que desea evaluar en este examen. Solo se muestran las competencias que tienen preguntas disponibles para el grado seleccionado.
                </p>
                
                <form method="post" action="?paso=2">
                    <div class="row">
                        <?php if (isset($competencias) && count($competencias) > 0): ?>
                            <?php foreach ($competencias as $competencia): ?>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="<?php echo $competencia['id']; ?>" 
                                           id="comp_<?php echo $competencia['id']; ?>" name="competencias[]">
                                    <label class="form-check-label" for="comp_<?php echo $competencia['id']; ?>">
                                        <strong><?php echo htmlspecialchars($competencia['nombre']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($competencia['area_nombre']); ?></small>
                                    </label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    No hay competencias disponibles con preguntas para el área y grado seleccionados.
                                    <br><a href="?paso=1" class="btn btn-sm btn-warning mt-2">
                                        <i class="fas fa-arrow-left me-1"></i>Volver y modificar selección
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?paso=1" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Anterior
                        </a>
                        <button type="submit" class="btn btn-primary" <?php echo (!isset($competencias) || count($competencias) === 0) ? 'disabled' : ''; ?>>
                            Siguiente <i class="fas fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Paso 3: Selección de preguntas -->
        <?php elseif ($paso === 3): ?>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="fas fa-question-circle me-2"></i>Seleccionar Preguntas
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Preguntas seleccionadas:</strong> <span id="contador-seleccionadas">0</span>
                            <br><strong>Puntaje asignado:</strong> <span id="puntaje-asignado">0</span> / <?php echo $examen_data['puntaje_total']; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <input type="text" class="form-control" id="buscar-pregunta" placeholder="Buscar preguntas...">
                    </div>
                </div>
                
                <form method="post" action="?paso=3" id="form-preguntas">
                    <div class="row" id="preguntas-container">
                        <?php if (isset($preguntas_disponibles) && count($preguntas_disponibles) > 0): ?>
                            <?php foreach ($preguntas_disponibles as $pregunta): ?>
                            <div class="col-md-6 mb-3 pregunta-item" data-competencia="<?php echo $pregunta['competencia_id']; ?>">
                                <div class="pregunta-card" onclick="togglePregunta(this, <?php echo $pregunta['id']; ?>)">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <span class="competencia-chip me-2"><?php echo htmlspecialchars($pregunta['competencia_nombre']); ?></span>
                                                <small class="text-muted"><?php echo htmlspecialchars($pregunta['dificultad']); ?></small>
                                            </div>
                                            <p class="mb-2"><?php echo substr(htmlspecialchars($pregunta['enunciado']), 0, 150) . '...'; ?></p>
                                            <div class="row">
                                                <div class="col-6">
                                                    <small class="text-muted">A) <?php echo substr(htmlspecialchars($pregunta['opcion_a']), 0, 30) . '...'; ?></small>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">B) <?php echo substr(htmlspecialchars($pregunta['opcion_b']), 0, 30) . '...'; ?></small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ms-2">
                                            <input type="number" step="0.01" class="form-control form-control-sm puntaje-input" 
                                                   placeholder="Puntaje" min="0.01" step="0.01"
                                                   onclick="event.stopPropagation()" 
                                                   data-pregunta-id="<?php echo $pregunta['id']; ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    No hay preguntas disponibles para las competencias seleccionadas.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <input type="hidden" name="preguntas_seleccionadas" id="preguntas-seleccionadas" value="">
                    
                    <div class="d-flex justify-content-between">
                        <a href="?paso=2" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Anterior
                        </a>
                        <button type="submit" class="btn btn-primary" id="btn-continuar-paso3" disabled>
                            Siguiente <i class="fas fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Paso 4: Configuración adicional -->
        <?php elseif ($paso === 4): ?>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="fas fa-cog me-2"></i>Configuración Adicional
                </h5>
                
                <form method="post" action="?paso=4">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="mb-3">Opciones del Examen</h6>
                            
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="aleatorio_preguntas" name="aleatorio_preguntas">
                                <label class="form-check-label" for="aleatorio_preguntas">
                                    Orden aleatorio de preguntas
                                </label>
                            </div>
                            
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="aleatorio_opciones" name="aleatorio_opciones">
                                <label class="form-check-label" for="aleatorio_opciones">
                                    Orden aleatorio de opciones
                                </label>
                            </div>
                            
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="mostrar_resultados" name="mostrar_resultados" checked>
                                <label class="form-check-label" for="mostrar_resultados">
                                    Mostrar resultados al estudiante
                                </label>
                            </div>
                            
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="permitir_retroceso" name="permitir_retroceso" checked>
                                <label class="form-check-label" for="permitir_retroceso">
                                    Permitir retroceso entre preguntas
                                </label>
                            </div>
                        </div>
                        
                        <?php if ($examen_data['modalidad'] === 'Físico'): ?>
                        <div class="col-md-6">
                            <h6 class="mb-3">Programación del Examen Físico</h6>
                            
                            <div class="mb-3">
                                <label for="fecha_aplicacion" class="form-label">Fecha de Aplicación *</label>
                                <input type="date" class="form-control" id="fecha_aplicacion" name="fecha_aplicacion" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="hora_inicio" class="form-label">Hora de Inicio *</label>
                                <input type="time" class="form-control" id="hora_inicio" name="hora_inicio" required>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?paso=3" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Anterior
                        </a>
                        <button type="submit" class="btn btn-primary">
                            Siguiente <i class="fas fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Paso 5: Confirmación -->
        <?php elseif ($paso === 5): ?>
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="fas fa-check-circle me-2"></i>Confirmar y Crear Examen
                </h5>
                
                <div class="row">
                    <div class="col-md-8">
                        <h6>Resumen del Examen</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Título:</strong></td>
                                <td><?php echo htmlspecialchars($examen_data['titulo']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Área:</strong></td>
                                <td><?php echo htmlspecialchars($areas[array_search($examen_data['area_id'], array_column($areas, 'id'))]['nombre']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Grado:</strong></td>
                                <td><?php echo htmlspecialchars($grados[array_search($examen_data['grado_id'], array_column($grados, 'id'))]['nombre']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Modalidad:</strong></td>
                                <td><?php echo htmlspecialchars($examen_data['modalidad']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Duración:</strong></td>
                                <td><?php echo $examen_data['duracion_minutos']; ?> minutos</td>
                            </tr>
                            <tr>
                                <td><strong>Puntaje Total:</strong></td>
                                <td><?php echo $examen_data['puntaje_total']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Número de Preguntas:</strong></td>
                                <td><?php echo count($examen_data['preguntas']); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-4">
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Próximos pasos</h6>
                            <ul class="mb-0">
                                <li>Se creará el examen con código único</li>
                                <li>Las preguntas quedarán asignadas</li>
                                <?php if ($examen_data['modalidad'] === 'Físico'): ?>
                                <li>Se programará la aplicación física</li>
                                <li>Podrá imprimir formatos de respuesta</li>
                                <?php endif; ?>
                                <li>Podrá monitorear los resultados</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <form method="post" action="?paso=5">
                    <div class="d-flex justify-content-between">
                        <a href="?paso=4" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Anterior
                        </a>
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-check me-1"></i>Crear Examen
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables globales
        let preguntasSeleccionadas = new Set();
        let puntajesAsignados = {};
        
        // Actualizar grupos cuando cambia el grado
        document.getElementById('grado_id')?.addEventListener('change', function() {
            const gradoId = this.value;
            if (gradoId) {
                fetch(`../../ajax/get_grupos.php?grado_id=${gradoId}`)
                    .then(response => response.json())
                    .then(data => {
                        const select = document.getElementById('grupo_id');
                        select.innerHTML = '<option value="">Todos los grupos</option>';
                        data.forEach(grupo => {
                            select.innerHTML += `<option value="${grupo.id}">${grupo.nombre}</option>`;
                        });
                    });
            }
        });
        
        // Función para seleccionar/deseleccionar preguntas
        function togglePregunta(element, preguntaId) {
            element.classList.toggle('selected');
            
            if (element.classList.contains('selected')) {
                preguntasSeleccionadas.add(preguntaId);
            } else {
                preguntasSeleccionadas.delete(preguntaId);
                delete puntajesAsignados[preguntaId];
            }
            
            actualizarContadores();
        }
        
        // Actualizar contadores
        function actualizarContadores() {
            document.getElementById('contador-seleccionadas').textContent = preguntasSeleccionadas.size;
            
            let totalPuntaje = 0;
            preguntasSeleccionadas.forEach(preguntaId => {
                const input = document.querySelector(`input[data-pregunta-id="${preguntaId}"]`);
                if (input && input.value) {
                    totalPuntaje += parseFloat(input.value);
                }
            });
            
            document.getElementById('puntaje-asignado').textContent = totalPuntaje.toFixed(2);
            
            // Habilitar/deshabilitar botón de continuar
            const btnContinuar = document.getElementById('btn-continuar-paso3');
            if (btnContinuar) {
                btnContinuar.disabled = preguntasSeleccionadas.size === 0 || totalPuntaje <= 0;
            }
        }
        
        // Manejar cambios en los inputs de puntaje
        document.querySelectorAll('.puntaje-input').forEach(input => {
            input.addEventListener('input', function() {
                const preguntaId = this.getAttribute('data-pregunta-id');
                if (this.value && preguntasSeleccionadas.has(parseInt(preguntaId))) {
                    puntajesAsignados[preguntaId] = parseFloat(this.value);
                }
                actualizarContadores();
            });
        });
        
        // Buscar preguntas
        document.getElementById('buscar-pregunta')?.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            document.querySelectorAll('.pregunta-item').forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(searchTerm) ? 'block' : 'none';
            });
        });
        
        // Enviar formulario de preguntas
        document.getElementById('form-preguntas')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validar que todas las preguntas seleccionadas tengan puntaje
            let valido = true;
            preguntasSeleccionadas.forEach(preguntaId => {
                const input = document.querySelector(`input[data-pregunta-id="${preguntaId}"]`);
                if (!input || !input.value || parseFloat(input.value) <= 0) {
                    valido = false;
                    input.classList.add('is-invalid');
                } else {
                    input.classList.remove('is-invalid');
                }
            });
            
            if (!valido) {
                alert('Todas las preguntas seleccionadas deben tener un puntaje asignado mayor a 0.');
                return;
            }
            
            // Preparar datos para enviar
            const preguntasArray = Array.from(preguntasSeleccionadas);
            document.getElementById('preguntas-seleccionadas').value = JSON.stringify(preguntasArray);
            
            // Agregar puntajes al formulario
            preguntasArray.forEach(preguntaId => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `puntajes[${preguntaId}]`;
                input.value = puntajesAsignados[preguntaId];
                this.appendChild(input);
            });
            
            this.submit();
        });
    </script>
</body>
</html>