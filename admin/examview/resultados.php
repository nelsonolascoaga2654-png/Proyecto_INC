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

// Variables para filtros
 $examen_id = isset($_GET['examen_id']) ? $_GET['examen_id'] : '';
 $grado_id = isset($_GET['grado_id']) ? $_GET['grado_id'] : '';
 $grupo_id = isset($_GET['grupo_id']) ? $_GET['grupo_id'] : '';
 $mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['exportar_excel'])) {
        // Aquí iría el código para exportar a Excel
        $mensaje = '<div class="alert alert-info">Función de exportación a Excel en desarrollo</div>';
    } elseif (isset($_POST['recalcular_todo']) && $examen_id) {
        try {
            // Recalcular todos los resultados del examen
            $query = "SELECT DISTINCT estudiante_id FROM examview_respuesta_estudiante WHERE examen_id = :examen_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->execute();
            $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($estudiantes as $est) {
                // Recalcular resultado para cada estudiante
                $query = "SELECT SUM(puntaje_obtenido) as total_puntaje, 
                                 COUNT(*) as total_preguntas,
                                 SUM(CASE WHEN es_correcta = 1 THEN 1 ELSE 0 END) as correctas,
                                 SUM(CASE WHEN es_correcta = 0 THEN 1 ELSE 0 END) as incorrectas
                          FROM examview_respuesta_estudiante 
                          WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $examen_id);
                $stmt->bindParam(':estudiante_id', $est['estudiante_id']);
                $stmt->execute();
                $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Obtener puntaje total del examen
                $query = "SELECT puntaje_total FROM examview_examen WHERE id = :examen_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $examen_id);
                $stmt->execute();
                $examen_info = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $porcentaje = ($resultado['total_puntaje'] / $examen_info['puntaje_total']) * 100;
                $nivel_desempeno = 'Insuficiente';
                if ($porcentaje >= 90) $nivel_desempeno = 'Excelente';
                elseif ($porcentaje >= 70) $nivel_desempeno = 'Satisfactorio';
                
                // Actualizar o insertar resultado
                $query = "INSERT INTO examview_resultado_examen 
                          (examen_id, estudiante_id, puntaje_total, porcentaje, preguntas_correctas, preguntas_incorrectas, nivel_desempeno, fecha_finalizacion) 
                          VALUES (:examen_id, :estudiante_id, :puntaje_total, :porcentaje, :correctas, :incorrectas, :nivel_desempeno, NOW())
                          ON DUPLICATE KEY UPDATE 
                          puntaje_total = VALUES(puntaje_total),
                          porcentaje = VALUES(porcentaje),
                          preguntas_correctas = VALUES(preguntas_correctas),
                          preguntas_incorrectas = VALUES(preguntas_incorrectas),
                          nivel_desempeno = VALUES(nivel_desempeno),
                          fecha_finalizacion = VALUES(fecha_finalizacion),
                          updated_at = NOW()";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $examen_id);
                $stmt->bindParam(':estudiante_id', $est['estudiante_id']);
                $stmt->bindParam(':puntaje_total', $resultado['total_puntaje']);
                $stmt->bindParam(':porcentaje', $porcentaje);
                $stmt->bindParam(':correctas', $resultado['correctas']);
                $stmt->bindParam(':incorrectas', $resultado['incorrectas']);
                $stmt->bindParam(':nivel_desempeno', $nivel_desempeno);
                $stmt->execute();
            }
            
            $mensaje = '<div class="alert alert-success">Resultados recalculados correctamente</div>';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Obtener listas para filtros
try {
    // Exámenes
    $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre 
              FROM examview_examen e 
              JOIN areas a ON e.area_id = a.id 
              JOIN grados g ON e.grado_id = g.id 
              WHERE e.estado IN ('Aplicado', 'Calificado')
              ORDER BY e.fecha_aplicacion DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $examenes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Grados
    $query = "SELECT * FROM grados ORDER BY orden";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Grupos
    if ($grado_id) {
        $query = "SELECT * FROM grupos WHERE grado_id = :grado_id ORDER BY nombre";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':grado_id', $grado_id);
        $stmt->execute();
        $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Obtener resultados si hay filtros
    if ($examen_id) {
        $query = "SELECT re.*, e.primer_nombre, e.primer_apellido, e.identificacion,
                         g.nombre as grado_nombre, gr.nombre as grupo_nombre,
                         ex.codigo_examen, ex.titulo, ex.puntaje_total as puntaje_maximo
                  FROM examview_resultado_examen re 
                  JOIN estudiantes e ON re.estudiante_id = e.id 
                  JOIN grados g ON e.grado_id = g.id 
                  LEFT JOIN grupos gr ON e.grupo_id = gr.id 
                  JOIN examview_examen ex ON re.examen_id = ex.id 
                  WHERE re.examen_id = :examen_id";
        
        $params = array(':examen_id' => $examen_id);
        
        if ($grado_id) {
            $query .= " AND e.grado_id = :grado_id";
            $params[':grado_id'] = $grado_id;
        }
        
        if ($grupo_id) {
            $query .= " AND e.grupo_id = :grupo_id";
            $params[':grupo_id'] = $grupo_id;
        }
        
        $query .= " ORDER BY re.porcentaje DESC, e.primer_apellido, e.primer_nombre";
        
        $stmt = $db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Estadísticas del examen
        $query = "SELECT AVG(porcentaje) as promedio, 
                         MAX(porcentaje) as maximo, 
                         MIN(porcentaje) as minimo,
                         COUNT(*) as total_estudiantes,
                         SUM(CASE WHEN nivel_desempeno = 'Excelente' THEN 1 ELSE 0 END) as excelentes,
                         SUM(CASE WHEN nivel_desempeno = 'Satisfactorio' THEN 1 ELSE 0 END) as satisfactorios,
                         SUM(CASE WHEN nivel_desempeno = 'Insuficiente' THEN 1 ELSE 0 END) as insuficientes
                  FROM examview_resultado_examen 
                  WHERE examen_id = :examen_id";
        
        $params_stats = array(':examen_id' => $examen_id);
        if ($grado_id) {
            $query .= " AND estudiante_id IN (SELECT id FROM estudiantes WHERE grado_id = :grado_id)";
            $params_stats[':grado_id'] = $grado_id;
        }
        if ($grupo_id) {
            $query .= " AND estudiante_id IN (SELECT id FROM estudiantes WHERE grupo_id = :grupo_id)";
            $params_stats[':grupo_id'] = $grupo_id;
        }
        
        $stmt = $db->prepare($query);
        foreach ($params_stats as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);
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
    <title>Resultados de Exámenes - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table th { background-color: #f8f9fa; }
        .desempeno-Excelente { color: #28a745; font-weight: bold; }
        .desempeno-Satisfactorio { color: #ffc107; font-weight: bold; }
        .desempeno-Insuficiente { color: #dc3545; font-weight: bold; }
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
        .progress {
            height: 25px;
        }
        .progress-bar {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-chart-bar me-2"></i>Resultados de Exámenes</h2>
            <div>
                <a href="examenes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Volver a Exámenes
                </a>
            </div>
        </div>
        
        <?php echo $mensaje; ?>
        
        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" action="">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="examen_id" class="form-label">Examen</label>
                            <select class="form-select" id="examen_id" name="examen_id" onchange="this.form.submit()">
                                <option value="">Seleccione un examen</option>
                                <?php if (isset($examenes)): ?>
                                    <?php foreach ($examenes as $examen): ?>
                                        <option value="<?php echo $examen['id']; ?>" <?php echo ($examen_id == $examen['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($examen['codigo_examen'] . ' - ' . $examen['titulo']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="grado_id" class="form-label">Grado</label>
                            <select class="form-select" id="grado_id" name="grado_id" onchange="this.form.submit()">
                                <option value="">Todos los grados</option>
                                <?php if (isset($grados)): ?>
                                    <?php foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['id']; ?>" <?php echo ($grado_id == $grado['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grado['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="grupo_id" class="form-label">Grupo</label>
                            <select class="form-select" id="grupo_id" name="grupo_id" onchange="this.form.submit()">
                                <option value="">Todos los grupos</option>
                                <?php if (isset($grupos)): ?>
                                    <?php foreach ($grupos as $grupo): ?>
                                        <option value="<?php echo $grupo['id']; ?>" <?php echo ($grupo_id == $grupo['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grupo['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-1"></i>Buscar
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($examen_id && isset($resultados)): ?>
            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $estadisticas['total_estudiantes']; ?></div>
                        <div class="stat-label">Estudiantes</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($estadisticas['promedio'], 1); ?>%</div>
                        <div class="stat-label">Promedio</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($estadisticas['maximo'], 1); ?>%</div>
                        <div class="stat-label">Máximo</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($estadisticas['minimo'], 1); ?>%</div>
                        <div class="stat-label">Mínimo</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $estadisticas['excelentes']; ?></div>
                        <div class="stat-label">Excelentes</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $estadisticas['satisfactorios']; ?></div>
                        <div class="stat-label">Satisfactorios</div>
                    </div>
                </div>
            </div>
            
            <!-- Gráfico de distribución -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Distribución de Desempeño
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Excelentes</span>
                                    <span><?php echo $estadisticas['excelentes']; ?> estudiantes</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-success" style="width: <?php echo ($estadisticas['total_estudiantes'] > 0) ? ($estadisticas['excelentes'] / $estadisticas['total_estudiantes'] * 100) : 0; ?>%">
                                        <?php echo round(($estadisticas['total_estudiantes'] > 0) ? ($estadisticas['excelentes'] / $estadisticas['total_estudiantes'] * 100) : 0); ?>%
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Satisfactorios</span>
                                    <span><?php echo $estadisticas['satisfactorios']; ?> estudiantes</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-warning" style="width: <?php echo ($estadisticas['total_estudiantes'] > 0) ? ($estadisticas['satisfactorios'] / $estadisticas['total_estudiantes'] * 100) : 0; ?>%">
                                        <?php echo round(($estadisticas['total_estudiantes'] > 0) ? ($estadisticas['satisfactorios'] / $estadisticas['total_estudiantes'] * 100) : 0); ?>%
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Insuficientes</span>
                                    <span><?php echo $estadisticas['insuficientes']; ?> estudiantes</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-danger" style="width: <?php echo ($estadisticas['total_estudiantes'] > 0) ? ($estadisticas['insuficientes'] / $estadisticas['total_estudiantes'] * 100) : 0; ?>%">
                                        <?php echo round(($estadisticas['total_estudiantes'] > 0) ? ($estadisticas['insuficientes'] / $estadisticas['total_estudiantes'] * 100) : 0); ?>%
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabla de resultados -->
            <div class="card">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list me-2"></i>Resultados Detallados
                        </h5>
                        <div>
                            <form method="post" action="" class="d-inline">
                                <input type="hidden" name="examen_id" value="<?php echo $examen_id; ?>">
                                <input type="hidden" name="grado_id" value="<?php echo $grado_id; ?>">
                                <input type="hidden" name="grupo_id" value="<?php echo $grupo_id; ?>">
                                <button type="submit" name="recalcular_todo" class="btn btn-warning btn-sm me-2">
                                    <i class="fas fa-sync-alt me-1"></i>Recalcular Todo
                                </button>
                                <button type="submit" name="exportar_excel" class="btn btn-success btn-sm">
                                    <i class="fas fa-file-excel me-1"></i>Exportar Excel
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Estudiante</th>
                                    <th>Identificación</th>
                                    <th>Grado/Grupo</th>
                                    <th>Puntaje</th>
                                    <th>Porcentaje</th>
                                    <th>Correctas</th>
                                    <th>Incorrectas</th>
                                    <th>Desempeño</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (isset($resultados) && count($resultados) > 0): ?>
                                    <?php foreach ($resultados as $i => $resultado): ?>
                                    <tr>
                                        <td><?php echo $i + 1; ?></td>
                                        <td><?php echo htmlspecialchars($resultado['primer_apellido'] . ' ' . $resultado['primer_nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($resultado['identificacion']); ?></td>
                                        <td><?php echo htmlspecialchars($resultado['grado_nombre'] . ' ' . ($resultado['grupo_nombre'] ?? '')); ?></td>
                                        <td><?php echo number_format($resultado['puntaje_total'], 1); ?>/<?php echo number_format($resultado['puntaje_maximo'], 1); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="progress me-2" style="width: 60px; height: 20px;">
                                                    <div class="progress-bar <?php echo ($resultado['porcentaje'] >= 70) ? 'bg-success' : (($resultado['porcentaje'] >= 40) ? 'bg-warning' : 'bg-danger'); ?>" 
                                                         style="width: <?php echo $resultado['porcentaje']; ?>%"></div>
                                                </div>
                                                <span><?php echo number_format($resultado['porcentaje'], 1); ?>%</span>
                                            </div>
                                        </td>
                                        <td><?php echo $resultado['preguntas_correctas']; ?></td>
                                        <td><?php echo $resultado['preguntas_incorrectas']; ?></td>
                                        <td><span class="desempeno-<?php echo $resultado['nivel_desempeno']; ?>"><?php echo htmlspecialchars($resultado['nivel_desempeno']); ?></span></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($resultado['fecha_finalizacion'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-actions">
                                                <a href="respuestas_estudiante.php?examen_id=<?php echo $examen_id; ?>&estudiante_id=<?php echo $resultado['estudiante_id']; ?>" class="btn btn-sm btn-info" title="Ver Respuestas">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-primary" onclick="imprimirResultado(<?php echo $resultado['estudiante_id']; ?>)" title="Imprimir">
                                                    <i class="fas fa-print"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center">No hay resultados registrados para los filtros seleccionados</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        <?php elseif ($examen_id): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h5>No hay resultados</h5>
                <p>No hay resultados registrados para este examen con los filtros seleccionados.</p>
            </div>
            
        <?php else: ?>
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                <h5>Seleccione un examen</h5>
                <p>Por favor, seleccione un examen para ver los resultados.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function imprimirResultado(estudianteId) {
            const examenId = '<?php echo $examen_id; ?>';
            const url = `imprimir_resultado.php?examen_id=${examenId}&estudiante_id=${estudianteId}`;
            window.open(url, '_blank', 'width=800,height=600');
        }
        
        // Actualizar grupos cuando cambia el grado
        document.getElementById('grado_id')?.addEventListener('change', function() {
            document.getElementById('grupo_id').value = '';
            this.form.submit();
        });
    </script>
</body>
</html>