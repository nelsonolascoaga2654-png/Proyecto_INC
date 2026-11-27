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
 $estudiante_id = isset($_GET['estudiante_id']) ? $_GET['estudiante_id'] : '';
 $mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['guardar_respuestas'])) {
        try {
            $db->beginTransaction();
            
            foreach ($_POST['respuestas'] as $pregunta_id => $respuesta) {
                // Verificar si ya existe una respuesta
                $query = "SELECT id FROM examview_respuesta_estudiante 
                          WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id AND pregunta_id = :pregunta_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $_POST['examen_id']);
                $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
                $stmt->bindParam(':pregunta_id', $pregunta_id);
                $stmt->execute();
                $existente = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Obtener la respuesta correcta
                $query = "SELECT respuesta_correcta, puntaje FROM examview_examen_preguntas ep 
                          JOIN examview_banco_preguntas bp ON ep.pregunta_id = bp.id 
                          WHERE ep.examen_id = :examen_id AND ep.pregunta_id = :pregunta_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $_POST['examen_id']);
                $stmt->bindParam(':pregunta_id', $pregunta_id);
                $stmt->execute();
                $pregunta_info = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $es_correcta = ($respuesta === $pregunta_info['respuesta_correcta']) ? 1 : 0;
                $puntaje_obtenido = $es_correcta ? $pregunta_info['puntaje'] : 0;
                
                if ($existente) {
                    // Actualizar respuesta existente
                    $query = "UPDATE examview_respuesta_estudiante SET 
                              respuesta_seleccionada = :respuesta, 
                              es_correcta = :es_correcta, 
                              puntaje_obtenido = :puntaje_obtenido,
                              fecha_respuesta = NOW()
                              WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $existente['id']);
                } else {
                    // Insertar nueva respuesta
                    $query = "INSERT INTO examview_respuesta_estudiante 
                              (examen_id, estudiante_id, pregunta_id, respuesta_seleccionada, es_correcta, puntaje_obtenido) 
                              VALUES 
                              (:examen_id, :estudiante_id, :pregunta_id, :respuesta, :es_correcta, :puntaje_obtenido)";
                    $stmt = $db->prepare($query);
                }
                
                $stmt->bindParam(':examen_id', $_POST['examen_id']);
                $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
                $stmt->bindParam(':pregunta_id', $pregunta_id);
                $stmt->bindParam(':respuesta', $respuesta);
                $stmt->bindParam(':es_correcta', $es_correcta);
                $stmt->bindParam(':puntaje_obtenido', $puntaje_obtenido);
                $stmt->execute();
            }
            
            // Actualizar resultado del examen
            $query = "SELECT SUM(puntaje_obtenido) as total_puntaje, 
                             COUNT(*) as total_preguntas,
                             SUM(CASE WHEN es_correcta = 1 THEN 1 ELSE 0 END) as correctas,
                             SUM(CASE WHEN es_correcta = 0 THEN 1 ELSE 0 END) as incorrectas
                      FROM examview_respuesta_estudiante 
                      WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $_POST['examen_id']);
            $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
            $stmt->execute();
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Obtener puntaje total del examen
            $query = "SELECT puntaje_total FROM examview_examen WHERE id = :examen_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $_POST['examen_id']);
            $stmt->execute();
            $examen_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $porcentaje = ($resultado['total_puntaje'] / $examen_info['puntaje_total']) * 100;
            $nivel_desempeno = 'Insuficiente';
            if ($porcentaje >= 90) $nivel_desempeno = 'Excelente';
            elseif ($porcentaje >= 70) $nivel_desempeno = 'Satisfactorio';
            
            // Verificar si ya existe un resultado
            $query = "SELECT id FROM examview_resultado_examen 
                      WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $_POST['examen_id']);
            $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
            $stmt->execute();
            $resultado_existente = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($resultado_existente) {
                $query = "UPDATE examview_resultado_examen SET 
                          puntaje_total = :puntaje_total, 
                          porcentaje = :porcentaje, 
                          preguntas_correctas = :correctas, 
                          preguntas_incorrectas = :incorrectas,
                          nivel_desempeno = :nivel_desempeno,
                          fecha_finalizacion = NOW(),
                          updated_at = NOW()
                          WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $resultado_existente['id']);
            } else {
                $query = "INSERT INTO examview_resultado_examen 
                          (examen_id, estudiante_id, puntaje_total, porcentaje, preguntas_correctas, preguntas_incorrectas, nivel_desempeno, fecha_finalizacion) 
                          VALUES 
                          (:examen_id, :estudiante_id, :puntaje_total, :porcentaje, :correctas, :incorrectas, :nivel_desempeno, NOW())";
                $stmt = $db->prepare($query);
            }
            
            $stmt->bindParam(':examen_id', $_POST['examen_id']);
            $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
            $stmt->bindParam(':puntaje_total', $resultado['total_puntaje']);
            $stmt->bindParam(':porcentaje', $porcentaje);
            $stmt->bindParam(':correctas', $resultado['correctas']);
            $stmt->bindParam(':incorrectas', $resultado['incorrectas']);
            $stmt->bindParam(':nivel_desempeno', $nivel_desempeno);
            $stmt->execute();
            
            $db->commit();
            $mensaje = '<div class="alert alert-success">Respuestas guardadas correctamente</div>';
            
        } catch (Exception $e) {
            $db->rollBack();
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
              WHERE e.estado IN ('Programado', 'Aplicado', 'Calificado')
              ORDER BY e.fecha_aplicacion DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $examenes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Estudiantes
    $query = "SELECT e.id, e.primer_nombre, e.primer_apellido, e.identificacion, 
                     g.nombre as grado_nombre, gr.nombre as grupo_nombre
              FROM estudiantes e 
              JOIN grados g ON e.grado_id = g.id 
              LEFT JOIN grupos gr ON e.grupo_id = gr.id 
              WHERE e.estado = 'Matriculado'
              ORDER BY g.orden, e.primer_apellido, e.primer_nombre";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener respuestas si hay filtros
    if ($examen_id && $estudiante_id) {
        $query = "SELECT re.*, p.enunciado, p.opcion_a, p.opcion_b, p.opcion_c, p.opcion_d, p.respuesta_correcta, ep.puntaje as puntaje_pregunta
                  FROM examview_respuesta_estudiante re 
                  JOIN examview_banco_preguntas p ON re.pregunta_id = p.id 
                  JOIN examview_examen_preguntas ep ON re.pregunta_id = ep.pregunta_id AND re.examen_id = ep.examen_id
                  WHERE re.examen_id = :examen_id AND re.estudiante_id = :estudiante_id
                  ORDER BY ep.orden";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':examen_id', $examen_id);
        $stmt->bindParam(':estudiante_id', $estudiante_id);
        $stmt->execute();
        $respuestas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obtener resultado del examen
        $query = "SELECT * FROM examview_resultado_examen 
                  WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':examen_id', $examen_id);
        $stmt->bindParam(':estudiante_id', $estudiante_id);
        $stmt->execute();
        $resultado_examen = $stmt->fetch(PDO::FETCH_ASSOC);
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
    <title>Respuestas de Estudiantes - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table th { background-color: #f8f9fa; }
        .respuesta-correcta { background-color: #d4edda; border-color: #c3e6cb; }
        .respuesta-incorrecta { background-color: #f8d7da; border-color: #f5c6cb; }
        .opcion-seleccionada { border: 2px solid #007bff; }
        .opcion-correcta { border: 2px solid #28a745; }
        .resumen-resultado {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .resumen-resultado .stat-item {
            text-align: center;
        }
        .resumen-resultado .stat-number {
            font-size: 2rem;
            font-weight: bold;
        }
        .resumen-resultado .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-check-circle me-2"></i>Respuestas de Estudiantes</h2>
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
                        <div class="col-md-5 mb-3">
                            <label for="examen_id" class="form-label">Examen</label>
                            <select class="form-select" id="examen_id" name="examen_id" onchange="this.form.submit()">
                                <option value="">Seleccione un examen</option>
                                <?php if (isset($examenes)): ?>
                                    <?php foreach ($examenes as $examen): ?>
                                        <option value="<?php echo $examen['id']; ?>" <?php echo ($examen_id == $examen['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($examen['codigo_examen'] . ' - ' . $examen['titulo'] . ' (' . $examen['area_nombre'] . ' - ' . $examen['grado_nombre'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label for="estudiante_id" class="form-label">Estudiante</label>
                            <select class="form-select" id="estudiante_id" name="estudiante_id" onchange="this.form.submit()">
                                <option value="">Seleccione un estudiante</option>
                                <?php if (isset($estudiantes)): ?>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                        <option value="<?php echo $estudiante['id']; ?>" <?php echo ($estudiante_id == $estudiante['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . $estudiante['primer_nombre'] . ' - ' . $estudiante['grado_nombre'] . ' ' . ($estudiante['grupo_nombre'] ?? '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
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
        
        <?php if ($examen_id && $estudiante_id && isset($respuestas)): ?>
            <!-- Resumen del resultado -->
            <?php if ($resultado_examen): ?>
            <div class="resumen-resultado">
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo number_format($resultado_examen['puntaje_total'], 1); ?></div>
                            <div class="stat-label">Puntaje Obtenido</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo number_format($resultado_examen['porcentaje'], 1); ?>%</div>
                            <div class="stat-label">Porcentaje</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $resultado_examen['preguntas_correctas']; ?>/<?php echo $resultado_examen['preguntas_correctas'] + $resultado_examen['preguntas_incorrectas']; ?></div>
                            <div class="stat-label">Correctas</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo htmlspecialchars($resultado_examen['nivel_desempeno']); ?></div>
                            <div class="stat-label">Desempeño</div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Formulario de respuestas -->
            <div class="card">
                <div class="card-header bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-edit me-2"></i>Registrar/Editar Respuestas
                        </h5>
                        <button type="submit" form="formRespuestas" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Guardar Respuestas
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <form method="post" action="" id="formRespuestas">
                        <input type="hidden" name="examen_id" value="<?php echo $examen_id; ?>">
                        <input type="hidden" name="estudiante_id" value="<?php echo $estudiante_id; ?>">
                        <input type="hidden" name="guardar_respuestas" value="1">
                        
                        <?php foreach ($respuestas as $i => $respuesta): ?>
                        <div class="border rounded p-4 mb-4 <?php echo $respuesta['es_correcta'] ? 'respuesta-correcta' : 'respuesta-incorrecta'; ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <h6>Pregunta <?php echo $i + 1; ?></h6>
                                    <p class="mb-3"><?php echo nl2br(htmlspecialchars($respuesta['enunciado'])); ?></p>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="respuestas[<?php echo $respuesta['pregunta_id']; ?>]" value="A" id="resp_<?php echo $respuesta['pregunta_id']; ?>_A" <?php echo ($respuesta['respuesta_seleccionada'] === 'A') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="resp_<?php echo $respuesta['pregunta_id']; ?>_A">
                                                    <strong>A:</strong> <?php echo nl2br(htmlspecialchars($respuesta['opcion_a'])); ?>
                                                </label>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="respuestas[<?php echo $respuesta['pregunta_id']; ?>]" value="B" id="resp_<?php echo $respuesta['pregunta_id']; ?>_B" <?php echo ($respuesta['respuesta_seleccionada'] === 'B') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="resp_<?php echo $respuesta['pregunta_id']; ?>_B">
                                                    <strong>B:</strong> <?php echo nl2br(htmlspecialchars($respuesta['opcion_b'])); ?>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <?php if (!empty($respuesta['opcion_c'])): ?>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="respuestas[<?php echo $respuesta['pregunta_id']; ?>]" value="C" id="resp_<?php echo $respuesta['pregunta_id']; ?>_C" <?php echo ($respuesta['respuesta_seleccionada'] === 'C') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="resp_<?php echo $respuesta['pregunta_id']; ?>_C">
                                                    <strong>C:</strong> <?php echo nl2br(htmlspecialchars($respuesta['opcion_c'])); ?>
                                                </label>
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($respuesta['opcion_d'])): ?>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="radio" name="respuestas[<?php echo $respuesta['pregunta_id']; ?>]" value="D" id="resp_<?php echo $respuesta['pregunta_id']; ?>_D" <?php echo ($respuesta['respuesta_seleccionada'] === 'D') ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="resp_<?php echo $respuesta['pregunta_id']; ?>_D">
                                                    <strong>D:</strong> <?php echo nl2br(htmlspecialchars($respuesta['opcion_d'])); ?>
                                                </label>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-center">
                                        <h6>Resultado</h6>
                                        <div class="alert <?php echo $respuesta['es_correcta'] ? 'alert-success' : 'alert-danger'; ?> mb-2">
                                            <?php if ($respuesta['es_correcta']): ?>
                                                <i class="fas fa-check-circle fa-2x"></i>
                                                <p class="mb-0 mt-2"><strong>Correcta</strong></p>
                                            <?php else: ?>
                                                <i class="fas fa-times-circle fa-2x"></i>
                                                <p class="mb-0 mt-2"><strong>Incorrecta</strong></p>
                                            <?php endif; ?>
                                        </div>
                                        <p class="mb-1"><strong>Respuesta correcta:</strong> <?php echo $respuesta['respuesta_correcta']; ?></p>
                                        <p class="mb-0"><strong>Puntaje:</strong> <?php echo $respuesta['puntaje_obtenido']; ?>/<?php echo $respuesta['puntaje_pregunta']; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </form>
                </div>
            </div>
            
        <?php elseif ($examen_id && $estudiante_id): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h5>No hay respuestas registradas</h5>
                <p>Este estudiante aún no tiene respuestas registradas para este examen.</p>
            </div>
            
        <?php else: ?>
            <div class="alert alert-warning text-center">
                <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                <h5>Seleccione filtros</h5>
                <p>Por favor, seleccione un examen y un estudiante para ver o registrar las respuestas.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Cambiar el color de las opciones cuando se seleccionan
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const name = this.name;
                document.querySelectorAll(`input[name="${name}"]`).forEach(r => {
                    r.closest('.form-check').classList.remove('opcion-seleccionada');
                });
                this.closest('.form-check').classList.add('opcion-seleccionada');
            });
        });
        
        // Marcar las opciones seleccionadas al cargar
        document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
            radio.closest('.form-check').classList.add('opcion-seleccionada');
        });
    </script>
</body>
</html>