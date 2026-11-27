<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Parcelador Académico";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;

    // Obtener la carga académica del docente para los select
    $stmt = $db->prepare("
        SELECT c.id, g.nombre as grado_nombre, a.nombre as area_nombre, gr.nombre as grupo_nombre 
        FROM carga c
        LEFT JOIN grados g ON c.grado_id = g.id
        LEFT JOIN areas a ON c.area_id = a.id
        LEFT JOIN grupos gr ON c.grupo_id = gr.id
        WHERE c.usuario_id = ?
        ORDER BY g.nombre, a.nombre
    ");
    $stmt->execute([$docente_id]);
    $carga_academica = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener clases disponibles para planificar
    $stmt = $db->prepare("
        SELECT cl.id, cl.nombre_clase, g.nombre as grado_nombre, a.nombre as area_nombre
        FROM clase cl
        LEFT JOIN grados g ON cl.grado_id = g.id
        LEFT JOIN areas a ON cl.area_id = a.id
        WHERE cl.grado_id IN (SELECT DISTINCT grado_id FROM carga WHERE usuario_id = ?)
           OR cl.area_id IN (SELECT DISTINCT area_id FROM carga WHERE usuario_id = ?)
        ORDER BY g.nombre, a.nombre, cl.nombre_clase
    ");
    $stmt->execute([$docente_id, $docente_id]);
    $clases_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener las planificaciones del docente
    $stmt = $db->prepare("
        SELECT p.*, g.nombre as grado_nombre, a.nombre as area_nombre, gr.nombre as grupo_nombre, cl.nombre_clase
        FROM parcelador p
        LEFT JOIN grados g ON p.grado_id = g.id
        LEFT JOIN areas a ON p.area_id = a.id
        LEFT JOIN grupos gr ON p.grupo_id = gr.id
        LEFT JOIN clase cl ON p.clase_id = cl.id
        WHERE p.usuario_id = ?
        ORDER BY p.fecha_inicial DESC
    ");
    $stmt->execute([$docente_id]);
    $planificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener datos para editar si es necesario
    $planificacion = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("
            SELECT * FROM parcelador WHERE id = ? AND usuario_id = ?
        ");
        $stmt->execute([$id, $docente_id]);
        $planificacion = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$planificacion) {
            $_SESSION['error_message'] = "No tienes permiso para editar esta planificación.";
            header("Location: parcelador.php?vista=listar");
            exit();
        }
    }

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $carga_academica = [];
    $clases_disponibles = [];
    $planificaciones = [];
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("
                INSERT INTO parcelador (usuario_id, grado_id, area_id, grupo_id, periodo_id, fecha_inicial, fecha_final, hora, clase_id, actividades, recursos, actividades_evaluacion, observaciones) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $docente_id,
                $_POST['grado_id'],
                $_POST['area_id'],
                $_POST['grupo_id'],
                $_POST['periodo_id'] ?? null, // Asumir que hay un periodo activo
                $_POST['fecha_inicial'],
                $_POST['fecha_final'],
                $_POST['hora'],
                $_POST['clase_id'],
                $_POST['actividades'],
                $_POST['recursos'],
                $_POST['actividades_evaluacion'],
                $_POST['observaciones']
            ]);
            $_SESSION['success_message'] = "Planificación creada correctamente.";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("
                UPDATE parcelador SET 
                    grado_id = ?, area_id = ?, grupo_id = ?, periodo_id = ?, fecha_inicial = ?, fecha_final = ?, hora = ?, 
                    clase_id = ?, actividades = ?, recursos = ?, actividades_evaluacion = ?, observaciones = ?, ejecutada = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['grado_id'],
                $_POST['area_id'],
                $_POST['grupo_id'],
                $_POST['periodo_id'] ?? null,
                $_POST['fecha_inicial'],
                $_POST['fecha_final'],
                $_POST['hora'],
                $_POST['clase_id'],
                $_POST['actividades'],
                $_POST['recursos'],
                $_POST['actividades_evaluacion'],
                $_POST['observaciones'],
                $_POST['ejecutada'] ?? 0,
                $id
            ]);
            $_SESSION['success_message'] = "Planificación actualizada correctamente.";
        }
        header("Location: parcelador.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        $stmt = $db->prepare("DELETE FROM parcelador WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$id, $docente_id]);
        $_SESSION['success_message'] = "Planificación eliminada correctamente.";
        header("Location: parcelador.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al eliminar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fas fa-calendar-check me-2"></i>Parcelador Académico</h3>
            <a href="parcelador.php?vista=crear" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Nueva Planificación
            </a>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Vista Listar -->
        <?php if ($vista === 'listar'): ?>
            <div class="card">
                <div class="card-body">
                    <?php if (empty($planificaciones)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            No tienes planificaciones registradas. <a href="parcelador.php?vista=crear" class="alert-link">Crea la primera</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Asignatura</th>
                                        <th>Grado / Grupo</th>
                                        <th>Tema / Clase</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($planificaciones as $p): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($p['fecha_inicial'])); ?></td>
                                        <td><?php echo htmlspecialchars($p['hora'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($p['area_nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars(($p['grado_nombre'] ?? '') . ' ' . ($p['grupo_nombre'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars($p['nombre_clase'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php if ($p['ejecutada']): ?>
                                                <span class="badge bg-success">Ejecutada</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Pendiente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="parcelador.php?vista=editar&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="parcelador.php?vista=eliminar&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar esta planificación?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Vista Crear/Editar -->
        <?php if ($vista === 'crear' || $vista === 'editar'): ?>
            <div class="card">
                <div class="card-body">
                    <h4 class="mb-4">
                        <i class="fas fa-<?php echo $vista === 'crear' ? 'plus' : 'edit'; ?> me-2"></i>
                        <?php echo $vista === 'crear' ? 'Nueva' : 'Editar'; ?> Planificación
                    </h4>
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="carga_id" class="form-label">Asignatura (Carga Académica)</label>
                                <select class="form-select" id="carga_id" name="carga_id" required onchange="cargarDetallesCarga(this.value)">
                                    <option value="">Selecciona tu asignatura...</option>
                                    <?php foreach ($carga_academica as $carga): ?>
                                        <option value="<?php echo $carga['id']; ?>" 
                                                data-grado="<?php echo htmlspecialchars($carga['grado_nombre']); ?>"
                                                data-area="<?php echo htmlspecialchars($carga['area_nombre']); ?>"
                                                data-grupo="<?php echo htmlspecialchars($carga['grupo_nombre']); ?>"
                                                <?php echo ($planificacion['carga_id'] ?? '') == $carga['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($carga['area_nombre'] . ' - ' . $carga['grado_nombre'] . ' ' . $carga['grupo_nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="clase_id" class="form-label">Tema / Clase Específica</label>
                                <select class="form-select" id="clase_id" name="clase_id" required>
                                    <option value="">Primero selecciona una asignatura...</option>
                                    <?php foreach ($clases_disponibles as $clase): ?>
                                        <option value="<?php echo $clase['id']; ?>"
                                                <?php echo ($planificacion['clase_id'] ?? '') == $clase['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($clase['nombre_clase'] . ' (' . $clase['grado_nombre'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="fecha_inicial" class="form-label">Fecha Inicial</label>
                                <input type="date" class="form-control" id="fecha_inicial" name="fecha_inicial" value="<?php echo htmlspecialchars($planificacion['fecha_inicial'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="fecha_final" class="form-label">Fecha Final</label>
                                <input type="date" class="form-control" id="fecha_final" name="fecha_final" value="<?php echo htmlspecialchars($planificacion['fecha_final'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="hora" class="form-label">Hora</label>
                                <input type="time" class="form-control" id="hora" name="hora" value="<?php echo htmlspecialchars($planificacion['hora'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="ejecutada" class="form-label">Estado</label>
                                <select class="form-select" id="ejecutada" name="ejecutada">
                                    <option value="0" <?php echo ($planificacion['ejecutada'] ?? 0) == 0 ? 'selected' : ''; ?>>Pendiente</option>
                                    <option value="1" <?php echo ($planificacion['ejecutada'] ?? 0) == 1 ? 'selected' : ''; ?>>Ejecutada</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="actividades" class="form-label">Actividades a Desarrollar</label>
                                <textarea class="form-control" id="actividades" name="actividades" rows="3"><?php echo htmlspecialchars($planificacion['actividades'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="recursos" class="form-label">Recursos</label>
                                <textarea class="form-control" id="recursos" name="recursos" rows="3"><?php echo htmlspecialchars($planificacion['recursos'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="actividades_evaluacion" class="form-label">Actividades de Evaluación</label>
                                <textarea class="form-control" id="actividades_evaluacion" name="actividades_evaluacion" rows="3"><?php echo htmlspecialchars($planificacion['actividades_evaluacion'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="observaciones" class="form-label">Observaciones</label>
                                <textarea class="form-control" id="observaciones" name="observaciones" rows="3"><?php echo htmlspecialchars($planificacion['observaciones'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="parcelador.php?vista=listar" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i>Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>
                                <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Esta función puede ser útil para autocompletar campos basados en la carga seleccionada
        function cargarDetallesCarga(cargaId) {
            const option = document.querySelector(`#carga_id option[value="${cargaId}"]`);
            if (option) {
                console.log('Carga seleccionada:', option.dataset);
                // Aquí podrías autocompletar otros campos si fuera necesario
            }
        }
    </script>
</body>
</html>