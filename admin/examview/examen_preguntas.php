<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Iniciar sesión
// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

// Verificar rol
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin' && $user_role !== 'docente') {
    header('Location: ../../unauthorized.php');
    exit();
}

// Verificar que se proporcionó un ID de examen
 $examen_id = isset($_GET['examen_id']) ? $_GET['examen_id'] : 0;
if ($examen_id <= 0) {
    header('Location: examenes.php');
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Variables para el formulario
 $accion = isset($_GET['accion']) ? $_GET['accion'] : 'listar';
 $id = isset($_GET['id']) ? $_GET['id'] : 0;
 $mensaje = '';

// Obtener información del examen
try {
    $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre 
              FROM examview_examen e 
              JOIN areas a ON e.area_id = a.id 
              JOIN grados g ON e.grado_id = g.id 
              WHERE e.id = :examen_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $examen = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$examen) {
        $mensaje = '<div class="alert alert-danger">Examen no encontrado</div>';
        header('Location: examenes.php');
        exit();
    }
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    header('Location: examenes.php');
    exit();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['agregar_pregunta'])) {
        try {
            if (empty($_POST['pregunta_id']) || empty($_POST['puntaje'])) {
                throw new Exception("Debe seleccionar una pregunta y especificar el puntaje");
            }

            // Verificar si la pregunta ya está en el examen
            $query = "SELECT COUNT(*) as total FROM examview_examen_preguntas 
                      WHERE examen_id = :examen_id AND pregunta_id = :pregunta_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->bindParam(':pregunta_id', $_POST['pregunta_id']);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                throw new Exception("Esta pregunta ya está agregada al examen");
            }

            // Obtener el siguiente orden
            $query = "SELECT COALESCE(MAX(orden), 0) + 1 as siguiente_orden 
                      FROM examview_examen_preguntas 
                      WHERE examen_id = :examen_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->execute();
            $siguiente_orden = $stmt->fetch(PDO::FETCH_ASSOC)['siguiente_orden'];

            // Insertar pregunta en el examen
            $query = "INSERT INTO examview_examen_preguntas 
                      (examen_id, pregunta_id, orden, puntaje) 
                      VALUES 
                      (:examen_id, :pregunta_id, :orden, :puntaje)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->bindParam(':pregunta_id', $_POST['pregunta_id']);
            $stmt->bindParam(':orden', $siguiente_orden);
            $stmt->bindParam(':puntaje', $_POST['puntaje']);
            
            $stmt->execute();
            
            // Actualizar el número de preguntas y puntaje total del examen
            $query = "UPDATE examview_examen SET 
                      numero_preguntas = (SELECT COUNT(*) FROM examview_examen_preguntas WHERE examen_id = :examen_id),
                      puntaje_total = (SELECT SUM(puntaje) FROM examview_examen_preguntas WHERE examen_id = :examen_id),
                      updated_at = NOW()
                      WHERE id = :examen_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Pregunta agregada correctamente</div>';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['actualizar_orden'])) {
        try {
            // Actualizar el orden de las preguntas
            foreach ($_POST['orden'] as $pregunta_id => $orden) {
                $query = "UPDATE examview_examen_preguntas SET orden = :orden 
                          WHERE examen_id = :examen_id AND pregunta_id = :pregunta_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':orden', $orden);
                $stmt->bindParam(':examen_id', $examen_id);
                $stmt->bindParam(':pregunta_id', $pregunta_id);
                $stmt->execute();
            }
            
            // Actualizar puntajes si se proporcionaron
            if (isset($_POST['puntaje'])) {
                foreach ($_POST['puntaje'] as $pregunta_id => $puntaje) {
                    $query = "UPDATE examview_examen_preguntas SET puntaje = :puntaje 
                              WHERE examen_id = :examen_id AND pregunta_id = :pregunta_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':puntaje', $puntaje);
                    $stmt->bindParam(':examen_id', $examen_id);
                    $stmt->bindParam(':pregunta_id', $pregunta_id);
                    $stmt->execute();
                }
            }
            
            // Actualizar el número de preguntas y puntaje total del examen
            $query = "UPDATE examview_examen SET 
                      numero_preguntas = (SELECT COUNT(*) FROM examview_examen_preguntas WHERE examen_id = :examen_id),
                      puntaje_total = (SELECT SUM(puntaje) FROM examview_examen_preguntas WHERE examen_id = :examen_id),
                      updated_at = NOW()
                      WHERE id = :examen_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Orden y puntajes actualizados correctamente</div>';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['eliminar_pregunta']) && $id > 0) {
        try {
            // Eliminar pregunta del examen
            $query = "DELETE FROM examview_examen_preguntas 
                      WHERE examen_id = :examen_id AND pregunta_id = :pregunta_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->bindParam(':pregunta_id', $id);
            $stmt->execute();
            
            // Reordenar las preguntas restantes
            $query = "SELECT pregunta_id FROM examview_examen_preguntas 
                      WHERE examen_id = :examen_id ORDER BY orden";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->execute();
            $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($preguntas as $index => $pregunta) {
                $nuevo_orden = $index + 1;
                $query = "UPDATE examview_examen_preguntas SET orden = :orden 
                          WHERE examen_id = :examen_id AND pregunta_id = :pregunta_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':orden', $nuevo_orden);
                $stmt->bindParam(':examen_id', $examen_id);
                $stmt->bindParam(':pregunta_id', $pregunta['pregunta_id']);
                $stmt->execute();
            }
            
            // Actualizar el número de preguntas y puntaje total del examen
            $query = "UPDATE examview_examen SET 
                      numero_preguntas = (SELECT COUNT(*) FROM examview_examen_preguntas WHERE examen_id = :examen_id),
                      puntaje_total = (SELECT SUM(puntaje) FROM examview_examen_preguntas WHERE examen_id = :examen_id),
                      updated_at = NOW()
                      WHERE id = :examen_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Pregunta eliminada correctamente</div>';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Obtener preguntas del examen
try {
    $query = "SELECT ep.*, p.enunciado, p.opcion_a, p.opcion_b, p.opcion_c, p.opcion_d, p.respuesta_correcta 
              FROM examview_examen_preguntas ep 
              JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id 
              WHERE ep.examen_id = :examen_id 
              ORDER BY ep.orden";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $preguntas_examen = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}

// Obtener preguntas disponibles para agregar (que no estén ya en el examen)
try {
    $query = "SELECT p.*, ec.nombre as competencia_nombre, a.nombre as area_nombre 
              FROM examview_banco_preguntas p 
              JOIN examview_competencia ec ON p.competencia_id = ec.id 
              JOIN areas a ON ec.area_id = a.id 
              WHERE p.grado_id = :grado_id AND p.estado = 'Activa' 
              AND p.id NOT IN (SELECT pregunta_id FROM examview_examen_preguntas WHERE examen_id = :examen_id)
              ORDER BY a.nombre, ec.nombre, p.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':grado_id', $examen['grado_id']);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $preguntas_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preguntas del Examen - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-group-actions .btn { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .table th { background-color: #f8f9fa; }
        .pregunta-item { 
            border: 1px solid #e9ecef; 
            border-radius: 8px; 
            padding: 15px; 
            margin-bottom: 15px; 
            background-color: #f8f9fa;
            cursor: move;
        }
        .pregunta-item .orden { 
            background-color: #007bff; 
            color: white; 
            width: 30px; 
            height: 30px; 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: bold;
        }
        .sortable-ghost {
            opacity: 0.4;
            background: #c8ebfb;
        }
        .sortable-drag {
            opacity: 0.9;
        }
        .pregunta-disponible {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .pregunta-disponible:hover {
            background-color: #e9ecef;
            border-color: #007bff;
        }
        .pregunta-disponible.selected {
            background-color: #007bff;
            color: white;
            border-color: #0056b3;
        }
        .resumen-examen {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .resumen-examen .stat-item {
            text-align: center;
        }
        .resumen-examen .stat-number {
            font-size: 2rem;
            font-weight: bold;
        }
        .resumen-examen .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-question-circle me-2"></i>Preguntas del Examen</h2>
            <div>
                <a href="examenes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Volver a Exámenes
                </a>
            </div>
        </div>
        
        <!-- Resumen del examen -->
        <div class="resumen-examen">
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo htmlspecialchars($examen['codigo_examen']); ?></div>
                        <div class="stat-label">Código</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo htmlspecialchars($examen['titulo']); ?></div>
                        <div class="stat-label">Título</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo count($preguntas_examen); ?></div>
                        <div class="stat-label">Preguntas</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $examen['puntaje_total']; ?></div>
                        <div class="stat-label">Puntaje Total</div>
                    </div>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-4">
                    <small><strong>Área:</strong> <?php echo htmlspecialchars($examen['area_nombre']); ?></small>
                </div>
                <div class="col-md-4">
                    <small><strong>Grado:</strong> <?php echo htmlspecialchars($examen['grado_nombre']); ?></small>
                </div>
                <div class="col-md-4">
                    <small><strong>Estado:</strong> <?php echo htmlspecialchars($examen['estado']); ?></small>
                </div>
            </div>
        </div>
        
        <?php echo $mensaje; ?>
        
        <div class="row">
            <!-- Columna izquierda: Preguntas del examen -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list-ol me-2"></i>Preguntas en el Examen
                            </h5>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAgregarPregunta">
                                    <i class="fas fa-plus me-1"></i>Agregar Pregunta
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="guardarOrden()">
                                    <i class="fas fa-save me-1"></i>Guardar Orden
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (isset($preguntas_examen) && count($preguntas_examen) > 0): ?>
                            <form method="post" action="" id="formOrden">
                                <input type="hidden" name="actualizar_orden" value="1">
                                <div id="sortable-container">
                                    <?php foreach ($preguntas_examen as $i => $pregunta): ?>
                                    <div class="pregunta-item" data-pregunta-id="<?php echo $pregunta['pregunta_id']; ?>">
                                        <div class="d-flex align-items-start">
                                            <div class="orden me-3"><?php echo $i + 1; ?></div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="mb-1"><?php echo nl2br(htmlspecialchars($pregunta['enunciado'])); ?></h6>
                                                    <div class="btn-group btn-group-actions">
                                                        <input type="number" name="orden[<?php echo $pregunta['pregunta_id']; ?>]" value="<?php echo $pregunta['orden']; ?>" class="form-control form-control-sm d-none" style="width: 60px;">
                                                        <input type="number" name="puntaje[<?php echo $pregunta['pregunta_id']; ?>]" value="<?php echo $pregunta['puntaje']; ?>" class="form-control form-control-sm" style="width: 80px;" placeholder="Puntaje" step="0.01">
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="eliminarPregunta(<?php echo $pregunta['pregunta_id']; ?>)" title="Eliminar">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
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
                                                <div class="mt-2">
                                                    <small class="text-muted">
                                                        <i class="fas fa-bullseye me-1"></i><?php echo htmlspecialchars($pregunta['competencia_nombre']); ?> | 
                                                        <i class="fas fa-trophy me-1"></i>Puntaje: <?php echo $pregunta['puntaje']; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle fa-2x mb-3"></i>
                                <h5>Este examen aún no tiene preguntas</h5>
                                <p>Haga clic en el botón "Agregar Pregunta" para comenzar a construir su examen.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAgregarPregunta">
                                    <i class="fas fa-plus me-1"></i>Agregar Primera Pregunta
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Columna derecha: Preguntas disponibles -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-database me-2"></i>Preguntas Disponibles
                        </h5>
                    </div>
                    <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                        <?php if (isset($preguntas_disponibles) && count($preguntas_disponibles) > 0): ?>
                            <div class="mb-3">
                                <input type="text" class="form-control" id="buscarPregunta" placeholder="Buscar pregunta...">
                            </div>
                            <div id="preguntas-disponibles-container">
                                <?php foreach ($preguntas_disponibles as $pregunta): ?>
                                <div class="pregunta-disponible" data-pregunta-id="<?php echo $pregunta['id']; ?>" onclick="seleccionarPregunta(this)">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($pregunta['area_nombre'] . ' - ' . $pregunta['competencia_nombre']); ?></small>
                                            <p class="mb-1"><?php echo substr(htmlspecialchars($pregunta['enunciado']), 0, 100) . '...'; ?></p>
                                            <small class="text-muted">
                                                <i class="fas fa-layer-group me-1"></i><?php echo htmlspecialchars($pregunta['dificultad']); ?> | 
                                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($pregunta['tipo_pregunta']); ?>
                                            </small>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary ms-2" onclick="agregarPreguntaRapida(<?php echo $pregunta['id']; ?>)">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning text-center">
                                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                                <h6>No hay preguntas disponibles</h6>
                                <p class="mb-0">No existen preguntas para este grado o todas ya están agregadas al examen.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para agregar pregunta -->
    <div class="modal fade" id="modalAgregarPregunta" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar Pregunta al Examen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <input type="hidden" name="agregar_pregunta" value="1">
                        
                        <div class="mb-3">
                            <label for="pregunta_id" class="form-label">Seleccionar Pregunta *</label>
                            <select class="form-select" id="pregunta_id" name="pregunta_id" required>
                                <option value="">Seleccione una pregunta</option>
                                <?php if (isset($preguntas_disponibles)): ?>
                                    <?php foreach ($preguntas_disponibles as $pregunta): ?>
                                        <option value="<?php echo $pregunta['id']; ?>">
                                            <?php echo htmlspecialchars($pregunta['area_nombre'] . ' - ' . $pregunta['competencia_nombre'] . ': ' . substr($pregunta['enunciado'], 0, 80) . '...'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="puntaje" class="form-label">Puntaje *</label>
                            <input type="number" step="0.01" class="form-control" id="puntaje" name="puntaje" required>
                        </div>
                        
                        <div id="vista-previa" class="d-none">
                            <h6>Vista Previa de la Pregunta</h6>
                            <div class="border rounded p-3 bg-light">
                                <div id="previa-contenido"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Agregar Pregunta
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación de eliminación -->
    <div class="modal fade" id="confirmarEliminar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ¿Está seguro de que desea eliminar esta pregunta del examen?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="post" action="" id="formEliminar">
                        <input type="hidden" name="eliminar_pregunta" value="1">
                        <input type="hidden" name="id" id="eliminar_pregunta_id" value="">
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <script>
        // Inicializar Sortable para arrastrar y soltar
        const sortableContainer = document.getElementById('sortable-container');
        if (sortableContainer) {
            new Sortable(sortableContainer, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                dragClass: 'sortable-drag',
                onEnd: function(evt) {
                    // Actualizar los números de orden visualmente
                    const items = sortableContainer.querySelectorAll('.pregunta-item');
                    items.forEach((item, index) => {
                        const ordenElement = item.querySelector('.orden');
                        if (ordenElement) {
                            ordenElement.textContent = index + 1;
                        }
                    });
                }
            });
        }

        // Función para guardar el orden
        function guardarOrden() {
            const form = document.getElementById('formOrden');
            if (form) {
                // Actualizar los valores de orden antes de enviar
                const items = sortableContainer.querySelectorAll('.pregunta-item');
                items.forEach((item, index) => {
                    const preguntaId = item.getAttribute('data-pregunta-id');
                    const ordenInput = form.querySelector(`input[name="orden[${preguntaId}]"]`);
                    if (ordenInput) {
                        ordenInput.value = index + 1;
                    }
                });
                
                form.submit();
            }
        }

        // Función para eliminar pregunta
        function eliminarPregunta(preguntaId) {
            document.getElementById('eliminar_pregunta_id').value = preguntaId;
            const modal = new bootstrap.Modal(document.getElementById('confirmarEliminar'));
            modal.show();
        }

        // Función para agregar pregunta rápida
        function agregarPreguntaRapida(preguntaId) {
            const puntaje = prompt('Ingrese el puntaje para esta pregunta:');
            if (puntaje && !isNaN(puntaje) && parseFloat(puntaje) > 0) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = '';
                
                const input1 = document.createElement('input');
                input1.type = 'hidden';
                input1.name = 'agregar_pregunta';
                input1.value = '1';
                
                const input2 = document.createElement('input');
                input2.type = 'hidden';
                input2.name = 'pregunta_id';
                input2.value = preguntaId;
                
                const input3 = document.createElement('input');
                input3.type = 'hidden';
                input3.name = 'puntaje';
                input3.value = puntaje;
                
                form.appendChild(input1);
                form.appendChild(input2);
                form.appendChild(input3);
                
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Función para seleccionar pregunta en la lista
        function seleccionarPregunta(element) {
            // Remover selección anterior
            document.querySelectorAll('.pregunta-disponible').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Agregar selección actual
            element.classList.add('selected');
            
            // Actualizar el select del modal
            const preguntaId = element.getAttribute('data-pregunta-id');
            const select = document.getElementById('pregunta_id');
            if (select) {
                select.value = preguntaId;
            }
        }

        // Buscar preguntas
        document.getElementById('buscarPregunta')?.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const preguntas = document.querySelectorAll('.pregunta-disponible');
            
            preguntas.forEach(pregunta => {
                const text = pregunta.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    pregunta.style.display = 'block';
                } else {
                    pregunta.style.display = 'none';
                }
            });
        });

        // Vista previa de pregunta seleccionada
        document.getElementById('pregunta_id')?.addEventListener('change', function(e) {
            const preguntaId = e.target.value;
            if (preguntaId) {
                // Aquí podrías hacer una llamada AJAX para obtener los detalles de la pregunta
                // Por ahora, mostraremos un mensaje simple
                document.getElementById('vista-previa').classList.remove('d-none');
                document.getElementById('previa-contenido').innerHTML = 
                    '<p class="text-muted">Vista previa de la pregunta seleccionada...</p>';
            } else {
                document.getElementById('vista-previa').classList.add('d-none');
            }
        });
    </script>
</body>
</html>