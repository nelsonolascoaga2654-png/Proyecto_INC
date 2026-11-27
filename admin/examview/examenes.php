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

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Variables para el formulario
 $accion = isset($_GET['accion']) ? $_GET['accion'] : 'listar';
 $id = isset($_GET['id']) ? $_GET['id'] : 0;
 $mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['guardar'])) {
        try {
            if (empty($_POST['codigo_examen']) || empty($_POST['titulo']) || empty($_POST['grado_id']) || empty($_POST['area_id'])) {
                throw new Exception("Todos los campos obligatorios deben ser completados");
            }

            if ($accion === 'editar' && $id > 0) {
                // Actualizar examen existente
                $query = "UPDATE examview_examen SET 
                          codigo_examen = :codigo_examen, 
                          titulo = :titulo, 
                          descripcion = :descripcion, 
                          grado_id = :grado_id, 
                          area_id = :area_id, 
                          fecha_aplicacion = :fecha_aplicacion, 
                          duracion_minutos = :duracion_minutos, 
                          numero_preguntas = :numero_preguntas, 
                          puntaje_total = :puntaje_total, 
                          instrucciones = :instrucciones, 
                          estado = :estado,
                          updated_at = NOW()
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
            } else {
                // Insertar nuevo examen
                $query = "INSERT INTO examview_examen 
                          (codigo_examen, titulo, descripcion, grado_id, area_id, fecha_aplicacion, 
                           duracion_minutos, numero_preguntas, puntaje_total, instrucciones, estado, creado_por) 
                          VALUES 
                          (:codigo_examen, :titulo, :descripcion, :grado_id, :area_id, :fecha_aplicacion, 
                           :duracion_minutos, :numero_preguntas, :puntaje_total, :instrucciones, :estado, :creado_por)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':creado_por', $_SESSION['user_id']);
            }

            $stmt->bindParam(':codigo_examen', $_POST['codigo_examen']);
            $stmt->bindParam(':titulo', $_POST['titulo']);
            $stmt->bindParam(':descripcion', $_POST['descripcion']);
            $stmt->bindParam(':grado_id', $_POST['grado_id']);
            $stmt->bindParam(':area_id', $_POST['area_id']);
            $stmt->bindParam(':fecha_aplicacion', $_POST['fecha_aplicacion']);
            $stmt->bindParam(':duracion_minutos', $_POST['duracion_minutos']);
            $stmt->bindParam(':numero_preguntas', $_POST['numero_preguntas']);
            $stmt->bindParam(':puntaje_total', $_POST['puntaje_total']);
            $stmt->bindParam(':instrucciones', $_POST['instrucciones']);
            $stmt->bindParam(':estado', $_POST['estado']);
            
            $stmt->execute();
            
            // Si es un nuevo examen, obtener el ID para redirigir a la página de preguntas
            if ($accion !== 'editar' || $id == 0) {
                $id = $db->lastInsertId();
                $mensaje = '<div class="alert alert-success">Examen creado correctamente. Ahora puede agregar preguntas.</div>';
            } else {
                $mensaje = '<div class="alert alert-success">Examen actualizado correctamente</div>';
            }
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['eliminar']) && $id > 0) {
        try {
            // Eliminar primero las relaciones de preguntas
            $query = "DELETE FROM examview_examen_preguntas WHERE examen_id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            // Eliminar respuestas de estudiantes
            $query = "DELETE FROM examview_respuesta_estudiante WHERE examen_id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            // Eliminar resultados
            $query = "DELETE FROM examview_resultado_examen WHERE examen_id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            // Eliminar formato escáner si existe
            $query = "DELETE FROM examview_formato_escaner WHERE examen_id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            // Finalmente eliminar el examen
            $query = "DELETE FROM examview_examen WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Examen eliminado correctamente</div>';
            $accion = 'listar';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['aplicar_examen']) && $id > 0) {
        try {
            // Cambiar estado a "Aplicado"
            $query = "UPDATE examview_examen SET estado = 'Aplicado', updated_at = NOW() WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Examen marcado como aplicado correctamente</div>';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Obtener datos para editar
if ($accion === 'editar' && $id > 0) {
    try {
        $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre 
                  FROM examview_examen e 
                  JOIN areas a ON e.area_id = a.id 
                  JOIN grados g ON e.grado_id = g.id 
                  WHERE e.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $examen = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$examen) {
            $mensaje = '<div class="alert alert-danger">Examen no encontrado</div>';
            $accion = 'listar';
        }
    } catch (Exception $e) {
        $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        $accion = 'listar';
    }
}

// Obtener listas de datos para selects
try {
    // Áreas
    $query = "SELECT * FROM areas ORDER BY orden";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Grados
    $query = "SELECT * FROM grados ORDER BY orden";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Listado de exámenes
    if ($accion === 'listar') {
        $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre, 
                  (SELECT COUNT(*) FROM examview_examen_preguntas WHERE examen_id = e.id) as num_preguntas
                  FROM examview_examen e 
                  JOIN areas a ON e.area_id = a.id 
                  JOIN grados g ON e.grado_id = g.id 
                  ORDER BY e.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $examenes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Obtener preguntas del examen si estamos viendo o editando
    if (($accion === 'ver' || $accion === 'editar') && $id > 0) {
        $query = "SELECT ep.*, p.enunciado, p.opcion_a, p.opcion_b, p.opcion_c, p.opcion_d, p.respuesta_correcta 
                  FROM examview_examen_preguntas ep 
                  JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id 
                  WHERE ep.examen_id = :id 
                  ORDER BY ep.orden";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $preguntas_examen = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Exámenes - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-group-actions .btn { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .table th { background-color: #f8f9fa; }
        .estado-Borrador { color: #6c757d; }
        .estado-Programado { color: #17a2b8; }
        .estado-Aplicado { color: #28a745; }
        .estado-Calificado { color: #fd7e14; }
        .pregunta-item { 
            border: 1px solid #e9ecef; 
            border-radius: 8px; 
            padding: 15px; 
            margin-bottom: 15px; 
            background-color: #f8f9fa;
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
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-file-alt me-2"></i>Exámenes</h2>
            <div>
                <?php if ($accion === 'listar'): ?>
                <a href="?accion=nuevo" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Nuevo Examen
                </a>
                <?php else: ?>
                <a href="?accion=listar" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Volver al Listado
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php echo $mensaje; ?>
        
        <?php if ($accion === 'listar'): ?>
        <!-- Listado de exámenes -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Código</th>
                                <th>Título</th>
                                <th>Área</th>
                                <th>Grado</th>
                                <th>Fecha Aplicación</th>
                                <th>Preguntas</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($examenes) && count($examenes) > 0): ?>
                                <?php foreach ($examenes as $exam): ?>
                                <tr>
                                    <td><?php echo $exam['id']; ?></td>
                                    <td><?php echo htmlspecialchars($exam['codigo_examen']); ?></td>
                                    <td><?php echo htmlspecialchars($exam['titulo']); ?></td>
                                    <td><?php echo htmlspecialchars($exam['area_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($exam['grado_nombre']); ?></td>
                                    <td><?php echo $exam['fecha_aplicacion'] ? date('d/m/Y', strtotime($exam['fecha_aplicacion'])) : 'No definida'; ?></td>
                                    <td><?php echo $exam['num_preguntas']; ?></td>
                                    <td><span class="estado-<?php echo $exam['estado']; ?>"><?php echo htmlspecialchars($exam['estado']); ?></span></td>
                                    <td>
                                        <div class="btn-group btn-group-actions">
                                            <a href="?accion=ver&id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-info" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?accion=editar&id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="examen_preguntas.php?examen_id=<?php echo $exam['id']; ?>" class="btn btn-sm btn-primary" title="Gestionar Preguntas">
                                                <i class="fas fa-question-circle"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#confirmarEliminar" data-id="<?php echo $exam['id']; ?>" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center">No hay exámenes registrados</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
                        ¿Está seguro de que desea eliminar este examen? Esta acción eliminará también todas las preguntas, respuestas y resultados asociados. No se puede deshacer.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <form method="post" action="?accion=eliminar&id=" id="formEliminar">
                            <input type="hidden" name="eliminar" value="1">
                            <button type="submit" class="btn btn-danger">Eliminar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($accion === 'ver' && isset($examen)): ?>
        <!-- Vista detallada de examen -->
        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h5>Información General</h5>
                        <p><strong>ID:</strong> <?php echo $examen['id']; ?></p>
                        <p><strong>Código:</strong> <?php echo htmlspecialchars($examen['codigo_examen']); ?></p>
                        <p><strong>Título:</strong> <?php echo htmlspecialchars($examen['titulo']); ?></p>
                        <p><strong>Área:</strong> <?php echo htmlspecialchars($examen['area_nombre']); ?></p>
                        <p><strong>Grado:</strong> <?php echo htmlspecialchars($examen['grado_nombre']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h5>Configuración</h5>
                        <p><strong>Fecha Aplicación:</strong> <?php echo $examen['fecha_aplicacion'] ? date('d/m/Y', strtotime($examen['fecha_aplicacion'])) : 'No definida'; ?></p>
                        <p><strong>Duración:</strong> <?php echo $examen['duracion_minutos']; ?> minutos</p>
                        <p><strong>Número de Preguntas:</strong> <?php echo $examen['numero_preguntas']; ?></p>
                        <p><strong>Puntaje Total:</strong> <?php echo $examen['puntaje_total']; ?></p>
                        <p><strong>Estado:</strong> <span class="estado-<?php echo $examen['estado']; ?>"><?php echo htmlspecialchars($examen['estado']); ?></span></p>
                    </div>
                </div>
                
                <?php if (!empty($examen['descripcion'])): ?>
                <div class="mb-3">
                    <h5>Descripción</h5>
                    <div class="p-3 bg-light rounded">
                        <?php echo nl2br(htmlspecialchars($examen['descripcion'])); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($examen['instrucciones'])): ?>
                <div class="mb-3">
                    <h5>Instrucciones</h5>
                    <div class="p-3 bg-light rounded">
                        <?php echo nl2br(htmlspecialchars($examen['instrucciones'])); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <h5>Preguntas del Examen</h5>
                    <?php if (isset($preguntas_examen) && count($preguntas_examen) > 0): ?>
                        <?php foreach ($preguntas_examen as $i => $pregunta): ?>
                        <div class="pregunta-item">
                            <div class="d-flex align-items-start">
                                <div class="orden me-3"><?php echo $i + 1; ?></div>
                                <div class="flex-grow-1">
                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($pregunta['enunciado'])); ?></p>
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
                                        <small class="text-muted">Puntaje: <?php echo $pregunta['puntaje']; ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">Este examen aún no tiene preguntas asignadas.</div>
                    <?php endif; ?>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="?accion=listar" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Volver al Listado
                    </a>
                    <div>
                        <a href="examen_preguntas.php?examen_id=<?php echo $examen['id']; ?>" class="btn btn-primary me-2">
                            <i class="fas fa-question-circle me-1"></i>Gestionar Preguntas
                        </a>
                        <?php if ($examen['estado'] === 'Programado'): ?>
                        <form method="post" action="?accion=aplicar&id=<?php echo $examen['id']; ?>" class="d-inline">
                            <input type="hidden" name="aplicar_examen" value="1">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check me-1"></i>Marcar como Aplicado
                            </button>
                        </form>
                        <?php endif; ?>
                        <a href="?accion=editar&id=<?php echo $examen['id']; ?>" class="btn btn-warning ms-2">
                            <i class="fas fa-edit me-1"></i>Editar Examen
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Formulario de creación/edición -->
        <div class="card">
            <div class="card-body">
                <form method="post" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="codigo_examen" class="form-label">Código del Examen *</label>
                            <input type="text" class="form-control" id="codigo_examen" name="codigo_examen" value="<?php echo isset($examen) ? htmlspecialchars($examen['codigo_examen']) : ''; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="titulo" class="form-label">Título del Examen *</label>
                            <input type="text" class="form-control" id="titulo" name="titulo" value="<?php echo isset($examen) ? htmlspecialchars($examen['titulo']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="area_id" class="form-label">Área *</label>
                            <select class="form-select" id="area_id" name="area_id" required>
                                <option value="">Seleccione un área</option>
                                <?php if (isset($areas)): ?>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo $area['id']; ?>" <?php echo (isset($examen) && $examen['area_id'] == $area['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($area['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="grado_id" class="form-label">Grado *</label>
                            <select class="form-select" id="grado_id" name="grado_id" required>
                                <option value="">Seleccione un grado</option>
                                <?php if (isset($grados)): ?>
                                    <?php foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['id']; ?>" <?php echo (isset($examen) && $examen['grado_id'] == $grado['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grado['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3"><?php echo isset($examen) ? htmlspecialchars($examen['descripcion']) : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="fecha_aplicacion" class="form-label">Fecha de Aplicación</label>
                            <input type="date" class="form-control" id="fecha_aplicacion" name="fecha_aplicacion" value="<?php echo isset($examen) ? $examen['fecha_aplicacion'] : ''; ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="duracion_minutos" class="form-label">Duración (minutos)</label>
                            <input type="number" class="form-control" id="duracion_minutos" name="duracion_minutos" value="<?php echo isset($examen) ? $examen['duracion_minutos'] : '60'; ?>" min="1">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="Borrador" <?php echo (isset($examen) && $examen['estado'] === 'Borrador') ? 'selected' : ''; ?>>Borrador</option>
                                <option value="Programado" <?php echo (isset($examen) && $examen['estado'] === 'Programado') ? 'selected' : ''; ?>>Programado</option>
                                <option value="Aplicado" <?php echo (isset($examen) && $examen['estado'] === 'Aplicado') ? 'selected' : ''; ?>>Aplicado</option>
                                <option value="Calificado" <?php echo (isset($examen) && $examen['estado'] === 'Calificado') ? 'selected' : ''; ?>>Calificado</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="numero_preguntas" class="form-label">Número de Preguntas</label>
                            <input type="number" class="form-control" id="numero_preguntas" name="numero_preguntas" value="<?php echo isset($examen) ? $examen['numero_preguntas'] : '0'; ?>" min="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="puntaje_total" class="form-label">Puntaje Total</label>
                            <input type="number" step="0.01" class="form-control" id="puntaje_total" name="puntaje_total" value="<?php echo isset($examen) ? $examen['puntaje_total'] : '100.00'; ?>" min="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instrucciones" class="form-label">Instrucciones</label>
                        <textarea class="form-control" id="instrucciones" name="instrucciones" rows="4"><?php echo isset($examen) ? htmlspecialchars($examen['instrucciones']) : ''; ?></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?accion=listar" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Cancelar
                        </a>
                        <button type="submit" name="guardar" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Guardar Examen
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($accion === 'editar' && $id > 0): ?>
        <!-- Sección de preguntas si estamos editando -->
        <div class="card mt-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5>Preguntas del Examen</h5>
                    <a href="examen_preguntas.php?examen_id=<?php echo $id; ?>" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>Gestionar Preguntas
                    </a>
                </div>
                
                <?php if (isset($preguntas_examen) && count($preguntas_examen) > 0): ?>
                    <?php foreach ($preguntas_examen as $i => $pregunta): ?>
                    <div class="pregunta-item">
                        <div class="d-flex align-items-start">
                            <div class="orden me-3"><?php echo $i + 1; ?></div>
                            <div class="flex-grow-1">
                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($pregunta['enunciado'])); ?></p>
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
                                    <small class="text-muted">Puntaje: <?php echo $pregunta['puntaje']; ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">Este examen aún no tiene preguntas asignadas. <a href="examen_preguntas.php?examen_id=<?php echo $id; ?>">Haga clic aquí para agregar preguntas</a>.</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script para el modal de eliminación
        document.addEventListener('DOMContentLoaded', function() {
            const confirmarEliminarModal = document.getElementById('confirmarEliminar');
            if (confirmarEliminarModal) {
                confirmarEliminarModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const id = button.getAttribute('data-id');
                    const form = document.getElementById('formEliminar');
                    form.action = '?accion=eliminar&id=' + id;
                });
            }
        });
    </script>
</body>
</html>