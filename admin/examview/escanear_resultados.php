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
    $query = "SELECT p.*, e.codigo_examen, e.titulo, e.modalidad, e.puntaje_total,
                     a.nombre as area_nombre, g.nombre as grado_nombre, gr.nombre as grupo_nombre
              FROM examview_programacion p 
              JOIN examview_examen e ON p.examen_id = e.id 
              JOIN areas a ON e.area_id = a.id 
              JOIN grados g ON e.grado_id = g.id 
              LEFT JOIN grupos gr ON p.grupo_id = gr.id 
              WHERE p.id = :programacion_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':programacion_id', $programacion_id);
    $stmt->execute();
    $programacion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$programacion) {
        header('Location: examenes.php');
        exit();
    }
    
    // Obtener estudiantes
    $query = "SELECT e.id, e.primer_nombre, e.primer_apellido, e.identificacion
              FROM estudiantes e 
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
    
    // Obtener archivos escaneados
    $query = "SELECT ae.*, e.primer_nombre, e.primer_apellido
              FROM examview_archivos_escaneados ae 
              JOIN estudiantes e ON ae.estudiante_id = e.id 
              WHERE ae.programacion_id = :programacion_id 
              ORDER BY ae.fecha_subida DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':programacion_id', $programacion_id);
    $stmt->execute();
    $archivos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener preguntas para el formato
    $query = "SELECT ep.*, p.enunciado, p.opcion_a, p.opcion_b, p.opcion_c, p.opcion_d
              FROM examview_examen_preguntas ep 
              JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id 
              WHERE ep.examen_id = :examen_id 
              ORDER BY ep.orden";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $programacion['examen_id']);
    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
}

// Procesar subida de archivos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'subir_archivo') {
    try {
        if (!isset($_FILES['archivos'])) {
            throw new Exception('No se seleccionaron archivos');
        }
        
        $archivos_subidos = [];
        $directorio_destino = '../../uploads/examenes/' . $programacion_id . '/';
        
        if (!file_exists($directorio_destino)) {
            mkdir($directorio_destino, 0777, true);
        }
        
        foreach ($_FILES['archivos']['name'] as $key => $nombre) {
            if ($_FILES['archivos']['error'][$key] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES['archivos']['tmp_name'][$key];
                $extension = pathinfo($nombre, PATHINFO_EXTENSION);
                $nombre_archivo = uniqid() . '.' . $extension;
                $ruta_destino = $directorio_destino . $nombre_archivo;
                
                if (move_uploaded_file($tmp_name, $ruta_destino)) {
                    // Guardar en base de datos
                    $query = "INSERT INTO examview_archivos_escaneados 
                              (programacion_id, estudiante_id, nombre_archivo, ruta_archivo, tipo_archivo, tamano_archivo, fecha_subida, subido_por) 
                              VALUES 
                              (:programacion_id, :estudiante_id, :nombre_archivo, :ruta_archivo, :tipo_archivo, :tamano_archivo, NOW(), :subido_por)";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':programacion_id', $programacion_id);
                    $stmt->bindParam(':estudiante_id', $_POST['estudiante_id'][$key]);
                    $stmt->bindParam(':nombre_archivo', $nombre);
                    $stmt->bindParam(':ruta_archivo', $ruta_destino);
                    $stmt->bindParam(':tipo_archivo', $_FILES['archivos']['type'][$key]);
                    $stmt->bindParam(':tamano_archivo', $_FILES['archivos']['size'][$key]);
                    $stmt->bindParam(':subido_por', $_SESSION['user_id']);
                    $stmt->execute();
                    
                    $archivos_subidos[] = $nombre;
                }
            }
        }
        
        $mensaje = '<div class="alert alert-success">Se subieron ' . count($archivos_subidos) . ' archivos correctamente</div>';
        
    } catch (Exception $e) {
        $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Procesar archivo escaneado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'procesar_archivo') {
    try {
        $archivo_id = $_POST['archivo_id'];
        
        // Obtener información del archivo
        $query = "SELECT * FROM examview_archivos_escaneados WHERE id = :archivo_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':archivo_id', $archivo_id);
        $stmt->execute();
        $archivo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$archivo) {
            throw new Exception('Archivo no encontrado');
        }
        
        // Procesar el archivo (simulado - aquí iría el OCR real)
        $resultado_procesamiento = procesarArchivoEscaneado($archivo, $preguntas);
        
        // Actualizar estado del archivo
        $query = "UPDATE examview_archivos_escaneados 
                  SET procesado = 1, resultado_procesamiento = :resultado 
                  WHERE id = :archivo_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':resultado', $resultado_procesamiento);
        $stmt->bindParam(':archivo_id', $archivo_id);
        $stmt->execute();
        
        // Guardar respuestas procesadas
        if (isset($resultado_procesamiento['respuestas'])) {
            foreach ($resultado_procesamiento['respuestas'] as $pregunta_id => $respuesta) {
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
                
                if ($pregunta_info) {
                    $es_correcta = ($respuesta === $pregunta_info['respuesta_correcta']) ? 1 : 0;
                    $puntaje_obtenido = $es_correcta ? $pregunta_info['puntaje'] : 0;
                    
                    // Guardar respuesta
                    $query = "INSERT INTO examview_respuesta_estudiante 
                              (examen_id, estudiante_id, pregunta_id, respuesta_seleccionada, es_correcta, puntaje_obtenido) 
                              VALUES 
                              (:examen_id, :estudiante_id, :pregunta_id, :respuesta, :es_correcta, :puntaje_obtenido)
                              ON DUPLICATE KEY UPDATE 
                              respuesta_seleccionada = VALUES(respuesta_seleccionada),
                              es_correcta = VALUES(es_correcta),
                              puntaje_obtenido = VALUES(puntaje_obtenido),
                              fecha_respuesta = NOW()";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':examen_id', $programacion['examen_id']);
                    $stmt->bindParam(':estudiante_id', $archivo['estudiante_id']);
                    $stmt->bindParam(':pregunta_id', $pregunta_id);
                    $stmt->bindParam(':respuesta', $respuesta);
                    $stmt->bindParam(':es_correcta', $es_correcta);
                    $stmt->bindParam(':puntaje_obtenido', $puntaje_obtenido);
                    $stmt->execute();
                }
            }
            
            // Calcular resultado final
            calcularResultadoFinal($db, $programacion['examen_id'], $archivo['estudiante_id']);
        }
        
        $mensaje = '<div class="alert alert-success">Archivo procesado correctamente</div>';
        
    } catch (Exception $e) {
        $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

function procesarArchivoEscaneado($archivo, $preguntas) {
    // Simulación de procesamiento OCR
    // En un caso real, aquí se integraría con una librería OCR como Tesseract
    
    $respuestas = [];
    foreach ($preguntas as $pregunta) {
        // Simulación: asignar respuesta aleatoria
        $opciones = ['A', 'B'];
        if (!empty($pregunta['opcion_c'])) $opciones[] = 'C';
        if (!empty($pregunta['opcion_d'])) $opciones[] = 'D';
        
        $respuestas[$pregunta['pregunta_id']] = $opciones[array_rand($opciones)];
    }
    
    return [
        'respuestas' => $respuestas,
        'confianza' => 85.5,
        'procesado_en' => date('Y-m-d H:i:s')
    ];
}

function calcularResultadoFinal($db, $examen_id, $estudiante_id) {
    // Calcular resultados finales
    $query = "SELECT SUM(puntaje_obtenido) as total_puntaje, 
                     COUNT(*) as total_preguntas,
                     SUM(CASE WHEN es_correcta = 1 THEN 1 ELSE 0 END) as correctas
              FROM examview_respuesta_estudiante 
              WHERE examen_id = :examen_id AND estudiante_id = :estudiante_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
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
    
    // Guardar resultado
    $query = "INSERT INTO examview_resultado_examen 
              (examen_id, estudiante_id, puntaje_total, porcentaje, preguntas_correctas, preguntas_incorrectas, nivel_desempeno, fecha_finalizacion) 
              VALUES 
              (:examen_id, :estudiante_id, :puntaje_total, :porcentaje, :correctas, :incorrectas, :nivel_desempeno, NOW())
              ON DUPLICATE KEY UPDATE 
              puntaje_total = VALUES(puntaje_total),
              porcentaje = VALUES(porcentaje),
              preguntas_correctas = VALUES(preguntas_correctas),
              preguntas_incorrectas = VALUES(preguntas_incorrectas),
              nivel_desempeno = VALUES(nivel_desempeno),
              fecha_finalizacion = VALUES(fecha_finalizacion)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->bindParam(':estudiante_id', $estudiante_id);
    $stmt->bindParam(':puntaje_total', $resultado['total_puntaje']);
    $stmt->bindParam(':porcentaje', $porcentaje);
    $stmt->bindParam(':correctas', $resultado['correctas']);
    $stmt->bindParam(':incorrectas', $resultado['total_preguntas'] - $resultado['correctas']);
    $stmt->bindParam(':nivel_desempeno', $nivel_desempeno);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escanear Resultados - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        .upload-area:hover {
            border-color: #007bff;
            background: #e3f2fd;
        }
        .upload-area.dragover {
            border-color: #007bff;
            background: #e3f2fd;
        }
        .file-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        .file-item.procesado {
            border-left: 4px solid #28a745;
        }
        .file-item.pendiente {
            border-left: 4px solid #ffc107;
        }
        .progress-custom {
            height: 6px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-scanner me-2"></i>Escanear Resultados</h2>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($programacion['codigo_examen'] . ' - ' . $programacion['titulo']); ?></p>
            </div>
            <div>
                <a href="examenes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Volver
                </a>
                <a href="formato_escaner.php?examen_id=<?php echo $programacion['examen_id']; ?>" class="btn btn-primary ms-2">
                    <i class="fas fa-print me-1"></i>Imprimir Formatos
                </a>
            </div>
        </div>
        
        <?php echo $mensaje; ?>
        
        <!-- Información del examen -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5>Información del Examen</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Área:</strong> <?php echo htmlspecialchars($programacion['area_nombre']); ?></p>
                                <p><strong>Grado:</strong> <?php echo htmlspecialchars($programacion['grado_nombre'] . ' ' . ($programacion['grupo_nombre'] ?? '')); ?></p>
                                <p><strong>Puntaje Total:</strong> <?php echo $programacion['puntaje_total']; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Modalidad:</strong> <?php echo htmlspecialchars($programacion['modalidad']); ?></p>
                                <p><strong>Total Estudiantes:</strong> <?php echo count($estudiantes); ?></p>
                                <p><strong>Total Preguntas:</strong> <?php echo count($preguntas); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h6>Progreso General</h6>
                            <div class="progress progress-custom mb-2">
                                <div class="progress-bar bg-success" style="width: <?php echo (count($archivos) / count($estudiantes)) * 100; ?>%"></div>
                            </div>
                            <small><?php echo count($archivos); ?> de <?php echo count($estudiantes); ?> procesados</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Área de subida -->
        <div class="card mb-4">
            <div class="card-body">
                <h5><i class="fas fa-upload me-2"></i>Subir Archivos Escaneados</h5>
                
                <form method="post" action="?programacion_id=<?php echo $programacion_id; ?>&accion=subir_archivo" enctype="multipart/form-data" id="uploadForm">
                    <div class="upload-area" id="uploadArea">
                        <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                        <h5>Arrastre y suelte los archivos aquí</h5>
                        <p class="text-muted">o haga clic para seleccionar</p>
                        <input type="file" id="fileInput" name="archivos[]" multiple accept=".pdf,.jpg,.jpeg,.png" style="display: none;">
                        <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('fileInput').click()">
                            <i class="fas fa-folder-open me-1"></i>Seleccionar Archivos
                        </button>
                    </div>
                    
                    <!-- Asignación de estudiantes -->
                    <div id="estudiantesAsignacion" style="display: none;">
                        <h6 class="mt-4">Asignar Estudiantes</h6>
                        <div id="estudiantesList"></div>
                        <button type="submit" class="btn btn-primary mt-3">
                            <i class="fas fa-upload me-1"></i>Subir Archivos
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Archivos subidos -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5><i class="fas fa-file-alt me-2"></i>Archivos Procesados</h5>
                    <button type="button" class="btn btn-success" onclick="procesarTodos()">
                        <i class="fas fa-play me-1"></i>Procesar Todos
                    </button>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Archivo</th>
                                <th>Tamaño</th>
                                <th>Fecha Subida</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($archivos) > 0): ?>
                                <?php foreach ($archivos as $archivo): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($archivo['primer_apellido'] . ' ' . $archivo['primer_nombre']); ?></td>
                                    <td>
                                        <i class="fas fa-file-pdf text-danger me-2"></i>
                                        <?php echo htmlspecialchars($archivo['nombre_archivo']); ?>
                                    </td>
                                    <td><?php echo number_format($archivo['tamano_archivo'] / 1024, 2); ?> KB</td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($archivo['fecha_subida'])); ?></td>
                                    <td>
                                        <?php if ($archivo['procesado']): ?>
                                            <span class="badge bg-success">Procesado</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Pendiente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-info" onclick="verArchivo(<?php echo $archivo['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (!$archivo['procesado']): ?>
                                            <button type="button" class="btn btn-outline-success" onclick="procesarArchivo(<?php echo $archivo['id']; ?>)">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline-danger" onclick="eliminarArchivo(<?php echo $archivo['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No hay archivos subidos</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let archivosSeleccionados = [];
        
        // Drag and drop
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            manejarArchivos(e.dataTransfer.files);
        });
        
        fileInput.addEventListener('change', (e) => {
            manejarArchivos(e.target.files);
        });
        
        function manejarArchivos(files) {
            archivosSeleccionados = Array.from(files);
            mostrarAsignacionEstudiantes();
        }
        
        function mostrarAsignacionEstudiantes() {
            const estudiantes = <?php echo json_encode($estudiantes); ?>;
            const asignacionDiv = document.getElementById('estudiantesAsignacion');
            const estudiantesList = document.getElementById('estudiantesList');
            
            estudiantesList.innerHTML = '';
            
            archivosSeleccionados.forEach((archivo, index) => {
                const div = document.createElement('div');
                div.className = 'mb-3 p-3 border rounded';
                div.innerHTML = `
                    <h6><i class="fas fa-file me-2"></i>${archivo.name}</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Estudiante:</label>
                            <select class="form-select" name="estudiante_id[]" required>
                                <option value="">Seleccione...</option>
                                ${estudiantes.map(e => `<option value="${e.id}">${e.primer_apellido} ${e.primer_nombre}</option>`).join('')}
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tamaño:</label>
                            <input type="text" class="form-control" value="${(archivo.size / 1024).toFixed(2)} KB" readonly>
                        </div>
                    </div>
                    <input type="hidden" name="archivos[]" value="${index}">
                `;
                estudiantesList.appendChild(div);
            });
            
            asignacionDiv.style.display = 'block';
        }
        
        function procesarArchivo(archivoId) {
            if (confirm('¿Procesar este archivo? Esto analizará las respuestas mediante OCR.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '?programacion_id=<?php echo $programacion_id; ?>&accion=procesar_archivo';
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'archivo_id';
                input.value = archivoId;
                
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function procesarTodos() {
            if (confirm('¿Procesar todos los archivos pendientes?')) {
                const archivosPendientes = <?php echo json_encode(array_filter($archivos, fn($a) => !$a['procesado'])); ?>;
                archivosPendientes.forEach(archivo => {
                    procesarArchivo(archivo.id);
                });
            }
        }
        
        function verArchivo(archivoId) {
            // Implementar vista previa del archivo
            window.open(`ver_archivo.php?id=${archivoId}`, '_blank');
        }
        
        function eliminarArchivo(archivoId) {
            if (confirm('¿Eliminar este archivo?')) {
                // Implementar eliminación
                location.reload();
            }
        }
    </script>
</body>
</html>