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

 $examen_id = isset($_GET['examen_id']) ? $_GET['examen_id'] : 0;
 $accion = isset($_GET['accion']) ? $_GET['accion'] : 'listar';
 $programacion_id = isset($_GET['id']) ? $_GET['id'] : 0;

if ($examen_id <= 0) {
    header('Location: examenes.php');
    exit();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['guardar_programacion'])) {
        try {
            $db->beginTransaction();
            
            // Validar que no exista programación en el mismo horario
            $query = "SELECT COUNT(*) as total FROM examview_programacion 
                      WHERE examen_id = :examen_id 
                      AND fecha_programada BETWEEN :fecha_inicio AND :fecha_fin
                      AND id != :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $_POST['examen_id']);
            $stmt->bindParam(':fecha_inicio', $_POST['fecha_programada']);
            $stmt->bindParam(':fecha_fin', date('Y-m-d H:i:s', strtotime($_POST['fecha_programada']) . ' + ' . $_POST['duracion_minutos'] . ' minutes'));
            $stmt->bindParam(':id', $_POST['id'] ?? 0);
            $stmt->execute();
            $conflicto = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($conflicto['total'] > 0) {
                throw new Exception('Ya existe una programación para este examen en el mismo horario');
            }
            
            if ($accion === 'editar' && $programacion_id > 0) {
                // Actualizar programación existente
                $query = "UPDATE examview_programacion SET 
                          examen_id = :examen_id, 
                          grado_id = :grado_id, 
                          grupo_id = :grupo_id, 
                          docente_id = :docente_id, 
                          fecha_programada = :fecha_programada, 
                          duracion_minutos = :duracion_minutos, 
                          salon = :salon, 
                          instrucciones_adicionales = :instrucciones_adicionales,
                          codigo_acceso = :codigo_acceso,
                          updated_at = NOW()
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $programacion_id);
            } else {
                // Insertar nueva programación
                $query = "INSERT INTO examview_programacion 
                          (examen_id, grado_id, grupo_id, docente_id, fecha_programada, duracion_minutos, 
                           salon, instrucciones_adicionales, codigo_acceso, estado) 
                          VALUES 
                          (:examen_id, :grado_id, :grupo_id, :docente_id, :fecha_programada, :duracion_minutos, 
                           :salon, :instrucciones_adicionales, :codigo_acceso, 'Programado')";
                
                $stmt = $db->prepare($query);
            }

            $stmt->bindParam(':examen_id', $_POST['examen_id']);
            $stmt->bindParam(':grado_id', $_POST['grado_id']);
            $stmt->bindParam(':grupo_id', !empty($_POST['grupo_id']) ? $_POST['grupo_id'] : null);
            $stmt->bindParam(':docente_id', $_POST['docente_id']);
            $stmt->bindParam(':fecha_programada', $_POST['fecha_programada']);
            $stmt->bindParam(':duracion_minutos', $_POST['duracion_minutos']);
            $stmt->bindParam(':salon', $_POST['salon']);
            $stmt->bindParam(':instrucciones_adicionales', $_POST['instrucciones_adicionales']);
            $stmt->bindParam(':codigo_acceso', $_POST['codigo_acceso']);
            
            $stmt->execute();
            
            // Si es nueva programación, obtener el ID
            if ($accion !== 'editar') {
                $programacion_id = $db->lastInsertId();
            }
            
            // Enviar notificaciones a los estudiantes
            if (isset($_POST['notificar_estudiantes']) && $_POST['notificar_estudiantes']) {
                notificarEstudiantes($db, $programacion_id);
            }
            
            $db->commit();
            
            $mensaje = '<div class="alert alert-success">Programación guardada correctamente</div>';
            
        } catch (Exception $e) {
            $db->rollBack();
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['eliminar']) && $programacion_id > 0) {
        try {
            // Verificar que no haya sesiones activas
            $query = "SELECT COUNT(*) as total FROM examview_sesion WHERE programacion_id = :programacion_id AND estado IN ('Iniciado', 'En Progreso')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':programacion_id', $programacion_id);
            $stmt->execute();
            $sesiones_activas = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($sesiones_activas['total'] > 0) {
                throw new Exception('No se puede eliminar la programación porque hay sesiones activas');
            }
            
            $query = "DELETE FROM examview_programacion WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $programacion_id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Programación eliminada correctamente</div>';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Obtener datos del examen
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
        header('Location: examenes.php');
        exit();
    }
    
    // Obtener programaciones existentes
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
    
    // Obtener datos para editar
    if ($accion === 'editar' && $programacion_id > 0) {
        $query = "SELECT * FROM examview_programacion WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $programacion_id);
        $stmt->execute();
        $programacion = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Obtener listas para selects
    $query = "SELECT * FROM grados ORDER BY orden";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $query = "SELECT * FROM grupos WHERE grado_id = :grado_id ORDER BY nombre";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':grado_id', $examen['grado_id']);
    $stmt->execute();
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener docentes disponibles
    if ($_SESSION['user_role'] === 'admin') {
        $query = "SELECT u.id, u.nombre, u.apellido 
                  FROM usuarios u 
                  JOIN docentes d ON u.id = d.usuario_id 
                  WHERE u.status = 'Activo'
                  ORDER BY u.nombre, u.apellido";
    } else {
        $query = "SELECT u.id, u.nombre, u.apellido 
                  FROM usuarios u 
                  WHERE u.id = :user_id AND u.status = 'Activo'";
    }
    $stmt = $db->prepare($query);
    if ($_SESSION['user_role'] !== 'admin') {
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $stmt->execute();
    $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}

function notificarEstudiantes($db, $programacion_id) {
    // Obtener estudiantes del grupo
    $query = "SELECT p.*, e.email, e.primer_nombre, e.primer_apellido
              FROM examview_programacion p 
              JOIN estudiantes e ON e.grado_id = p.grado_id 
              WHERE p.id = :programacion_id AND e.estado = 'Matriculado'
              AND (p.grupo_id IS NULL OR e.grupo_id = p.grupo_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':programacion_id', $programacion_id);
    $stmt->execute();
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($estudiantes as $estudiante) {
        // Aquí iría el código para enviar notificación por email o sistema
        // Por ahora, solo registramos la notificación
        $query = "INSERT INTO notification_queue 
                  (destinatario_usuario_id, canal, asunto, cuerpo, estado) 
                  VALUES 
                  (:estudiante_id, 'email', 'Nueva Programación de Examen', :cuerpo, 'pendiente')";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':estudiante_id', $estudiante['id']);
        $stmt->bindValue(':cuerpo', "Estimado(a) {$estudiante['primer_nombre']}, se ha programado un nuevo examen para el día " . date('d/m/Y H:i', strtotime($estudiante['fecha_programada'])));
        $stmt->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Programar Examen - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .calendar-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .programacion-card {
            border-left: 4px solid #007bff;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        .programacion-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }
        .programacion-card.finalizada {
            border-left-color: #28a745;
        }
        .programacion-card.en-progreso {
            border-left-color: #ffc107;
        }
        .programacion-card.cancelada {
            border-left-color: #dc3545;
        }
        .estado-badge {
            font-size: 0.8rem;
            padding: 4px 8px;
        }
        .conflict-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-calendar-alt me-2"></i>Programar Examen</h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($examen['codigo_examen'] . ' - ' . $examen['titulo']); ?></p>
            </div>
            <div>
                <a href="examenes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Volver
                </a>
                <?php if ($accion !== 'editar'): ?>
                <a href="?examen_id=<?php echo $examen_id; ?>&accion=nuevo" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Nueva Programación
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php echo $mensaje; ?>
        
        <?php if ($accion === 'listar'): ?>
        <!-- Lista de programaciones -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="fas fa-list me-2"></i>Programaciones Existentes
                </h5>
                
                <?php if (count($programaciones) > 0): ?>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="input-group mb-3">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" id="buscarProgramacion" placeholder="Buscar programación...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" id="filtroEstado">
                                <option value="">Todos los estados</option>
                                <option value="Programado">Programado</option>
                                <option value="En Progreso">En Progreso</option>
                                <option value="Finalizado">Finalizado</option>
                                <option value="Cancelado">Cancelado</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="programacionesList">
                        <?php foreach ($programaciones as $prog): ?>
                        <div class="programacion-card <?php echo getCardClass($prog['estado']); ?>" data-estado="<?php echo $prog['estado']; ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-2">
                                        <h6 class="mb-0 me-3">
                                            <?php echo date('d/m/Y H:i', strtotime($prog['fecha_programada'])); ?>
                                        </h6>
                                        <span class="badge estado-badge bg-<?php echo getEstadoColor($prog['estado']); ?>">
                                            <?php echo $prog['estado']; ?>
                                        </span>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Grado/Grupo:</strong> <?php echo htmlspecialchars($prog['grado_nombre'] . ' ' . ($prog['grupo_nombre'] ?? 'Todos')); ?></p>
                                            <p class="mb-1"><strong>Docente:</strong> <?php echo htmlspecialchars($prog['docente_nombre'] . ' ' . $prog['docente_apellido']); ?></p>
                                            <p class="mb-1"><strong>Salón:</strong> <?php echo htmlspecialchars($prog['salon'] ?? 'No asignado'); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Duración:</strong> <?php echo $prog['duracion_minutos']; ?> minutos</p>
                                            <?php if ($prog['codigo_acceso']): ?>
                                            <p class="mb-1"><strong>Código:</strong> <code><?php echo htmlspecialchars($prog['codigo_acceso']); ?></code></p>
                                            <?php endif; ?>
                                            <p class="mb-1"><strong>Creada:</strong> <?php echo date('d/m/Y', strtotime($prog['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    <?php if ($prog['instrucciones_adicionales']): ?>
                                    <div class="mt-2">
                                        <small class="text-muted"><strong>Instrucciones:</strong> <?php echo nl2br(htmlspecialchars($prog['instrucciones_adicionales'])); ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ms-3">
                                    <div class="btn-group-vertical btn-group-sm">
                                        <a href="ver_programacion.php?id=<?php echo $prog['id']; ?>" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?examen_id=<?php echo $examen_id; ?>&accion=editar&id=<?php echo $prog['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($prog['estado'] === 'Programado'): ?>
                                        <a href="aplicar_examen.php?programacion_id=<?php echo $prog['id']; ?>" class="btn btn-outline-success">
                                            <i class="fas fa-play"></i>
                                        </a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-outline-danger" onclick="confirmarEliminacion(<?php echo $prog['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5>No hay programaciones</h5>
                        <p class="text-muted">Este examen aún no ha sido programado.</p>
                        <a href="?examen_id=<?php echo $examen_id; ?>&accion=nuevo" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Crear Primera Programación
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Formulario de programación -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="fas fa-calendar-plus me-2"></i>
                    <?php echo $accion === 'editar' ? 'Editar' : 'Nueva'; ?> Programación
                </h5>
                
                <form method="post" action="">
                    <input type="hidden" name="examen_id" value="<?php echo $examen_id; ?>">
                    <?php if ($accion === 'editar'): ?>
                    <input type="hidden" name="id" value="<?php echo $programacion_id; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fecha_programada" class="form-label">Fecha y Hora *</label>
                            <input type="text" class="form-control" id="fecha_programada" name="fecha_programada" 
                                   value="<?php echo isset($programacion['fecha_programada']) ? date('d/m/Y H:i', strtotime($programacion['fecha_programada'])) : ''; ?>" 
                                   required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="duracion_minutos" class="form-label">Duración (minutos) *</label>
                            <input type="number" class="form-control" id="duracion_minutos" name="duracion_minutos" 
                                   value="<?php echo isset($programacion['duracion_minutos']) ? $programacion['duracion_minutos'] : $examen['duracion_minutos']; ?>" 
                                   min="1" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="grado_id" class="form-label">Grado *</label>
                            <select class="form-select" id="grado_id" name="grado_id" required>
                                <option value="">Seleccione un grado</option>
                                <?php foreach ($grados as $grado): ?>
                                <option value="<?php echo $grado['id']; ?>" <?php echo (isset($programacion['grado_id']) && $programacion['grado_id'] == $grado['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($grado['nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="grupo_id" class="form-label">Grupo</label>
                            <select class="form-select" id="grupo_id" name="grupo_id">
                                <option value="">Todos los grupos</option>
                                <?php foreach ($grupos as $grupo): ?>
                                <option value="<?php echo $grupo['id']; ?>" <?php echo (isset($programacion['grupo_id']) && $programacion['grupo_id'] == $grupo['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($grupo['nombre']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="docente_id" class="form-label">Docente Responsable *</label>
                            <select class="form-select" id="docente_id" name="docente_id" required>
                                <option value="">Seleccione un docente</option>
                                <?php foreach ($docentes as $docente): ?>
                                <option value="<?php echo $docente['id']; ?>" <?php echo (isset($programacion['docente_id']) && $programacion['docente_id'] == $docente['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($docente['nombre'] . ' ' . $docente['apellido']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="salon" class="form-label">Salón</label>
                            <input type="text" class="form-control" id="salon" name="salon" 
                                   value="<?php echo isset($programacion['salon']) ? htmlspecialchars($programacion['salon']) : ''; ?>" 
                                   placeholder="Ej: Aula 101">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigo_acceso" class="form-label">Código de Acceso</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="codigo_acceso" name="codigo_acceso" 
                                       value="<?php echo isset($programacion['codigo_acceso']) ? htmlspecialchars($programacion['codigo_acceso']) : ''; ?>" 
                                       placeholder="Opcional">
                                <button type="button" class="btn btn-outline-secondary" onclick="generarCodigo()">
                                    <i class="fas fa-sync"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instrucciones_adicionales" class="form-label">Instrucciones Adicionales</label>
                        <textarea class="form-control" id="instrucciones_adicionales" name="instrucciones_adicionales" rows="3"><?php echo isset($programacion['instrucciones_adicionales']) ? htmlspecialchars($programacion['instrucciones_adicionales']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="notificar_estudiantes" name="notificar_estudiantes" checked>
                            <label class="form-check-label" for="notificar_estudiantes">
                                Notificar a los estudiantes por correo electrónico
                            </label>
                        </div>
                    </div>
                    
                    <!-- Verificación de conflictos -->
                    <div id="conflictosContainer"></div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?examen_id=<?php echo $examen_id; ?>&accion=listar" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Cancelar
                        </a>
                        <button type="submit" name="guardar_programacion" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Guardar Programación
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal de confirmación de eliminación -->
    <div class="modal fade" id="confirmarEliminacionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    ¿Está seguro de que desea eliminar esta programación? Esta acción no se puede deshacer.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="post" action="" id="formEliminar">
                        <input type="hidden" name="eliminar" value="1">
                        <input type="hidden" name="id" id="eliminarId">
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <script>
        // Inicializar Flatpickr para fecha y hora
        flatpickr("#fecha_programada", {
            enableTime: true,
            dateFormat: "d/m/Y H:i",
            time_24hr: true,
            locale: "es",
            minDate: "today",
            defaultDate: "<?php echo isset($programacion['fecha_programada']) ? date('d/m/Y H:i', strtotime($programacion['fecha_programada'])) : ''; ?>"
        });
        
        // Generar código aleatorio
        function generarCodigo() {
            const codigo = Math.random().toString(36).substring(2, 8).toUpperCase();
            document.getElementById('codigo_acceso').value = codigo;
        }
        
        // Confirmar eliminación
        function confirmarEliminacion(id) {
            document.getElementById('eliminarId').value = id;
            const modal = new bootstrap.Modal(document.getElementById('confirmarEliminacionModal'));
            modal.show();
        }
        
        // Buscar programaciones
        document.getElementById('buscarProgramacion')?.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            document.querySelectorAll('.programacion-card').forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(searchTerm) ? 'block' : 'none';
            });
        });
        
        // Filtrar por estado
        document.getElementById('filtroEstado')?.addEventListener('change', function(e) {
            const estado = e.target.value;
            document.querySelectorAll('.programacion-card').forEach(card => {
                if (estado === '' || card.dataset.estado === estado) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
        
        // Verificar conflictos de horario
        document.getElementById('fecha_programada')?.addEventListener('change', verificarConflictos);
        document.getElementById('duracion_minutos')?.addEventListener('change', verificarConflictos);
        
        function verificarConflictos() {
            const fecha = document.getElementById('fecha_programada').value;
            const duracion = document.getElementById('duracion_minutos').value;
            
            if (!fecha || !duracion) return;
            
            // Convertir fecha a objeto Date
            const [datePart, timePart] = fecha.split(' ');
            const [day, month, year] = datePart.split('/');
            const [hour, minute] = timePart.split(':');
            const fechaInicio = new Date(year, month - 1, day, hour, minute);
            const fechaFin = new Date(fechaInicio.getTime() + (parseInt(duracion) * 60000));
            
            // Aquí iría la lógica para verificar conflictos con otras programaciones
            // Por ahora, solo mostramos un mensaje informativo
            const container = document.getElementById('conflictosContainer');
            container.innerHTML = `
                <div class="conflict-warning">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Verificación de horario:</strong> 
                    Se programará el examen desde ${fecha.toLocaleString()} hasta ${fechaFin.toLocaleString()}
                </div>
            `;
        }
    </script>
</body>
</html>

<?php
function getCardClass($estado) {
    switch($estado) {
        case 'Finalizado': return 'finalizada';
        case 'En Progreso': return 'en-progreso';
        case 'Cancelado': return 'cancelada';
        default: return '';
    }
}

function getEstadoColor($estado) {
    switch($estado) {
        case 'Programado': return 'info';
        case 'En Progreso': return 'warning';
        case 'Finalizado': return 'success';
        case 'Cancelado': return 'danger';
        default: return 'secondary';
    }
}
?>