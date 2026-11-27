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
            // Validar campos obligatorios
            if (empty($_POST['area_id']) || empty($_POST['competencia_id']) || empty($_POST['componente_id']) || 
                empty($_POST['grado_id']) || empty($_POST['enunciado']) || empty($_POST['opcion_a']) || 
                empty($_POST['opcion_b']) || empty($_POST['respuesta_correcta'])) {
                throw new Exception("Todos los campos obligatorios deben ser completados");
            }

            if ($accion === 'editar' && $id > 0) {
                // Actualizar pregunta existente
                $query = "UPDATE examview_banco_preguntas SET 
                          area_id = :area_id,
                          competencia_id = :competencia_id, 
                          componente_id = :componente_id, 
                          grado_id = :grado_id, 
                          enunciado = :enunciado, 
                          opcion_a = :opcion_a, 
                          opcion_b = :opcion_b, 
                          opcion_c = :opcion_c, 
                          opcion_d = :opcion_d, 
                          respuesta_correcta = :respuesta_correcta, 
                          dificultad = :dificultad, 
                          tipo_pregunta = :tipo_pregunta, 
                          justificacion = :justificacion, 
                          estado = :estado,
                          revisado_por = :revisado_por,
                          fecha_revision = :fecha_revision,
                          updated_at = NOW()
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
            } else {
                // Insertar nueva pregunta
                $query = "INSERT INTO examview_banco_preguntas 
                          (area_id, competencia_id, componente_id, grado_id, enunciado, opcion_a, opcion_b, opcion_c, opcion_d, 
                           respuesta_correcta, dificultad, tipo_pregunta, justificacion, estado, creado_por) 
                          VALUES 
                          (:area_id, :competencia_id, :componente_id, :grado_id, :enunciado, :opcion_a, :opcion_b, :opcion_c, :opcion_d, 
                           :respuesta_correcta, :dificultad, :tipo_pregunta, :justificacion, :estado, :creado_por)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':creado_por', $_SESSION['user_id']);
            }

            // Bind de parámetros
            $stmt->bindParam(':area_id', $_POST['area_id']);
            $stmt->bindParam(':competencia_id', $_POST['competencia_id']);
            $stmt->bindParam(':componente_id', $_POST['componente_id']);
            $stmt->bindParam(':grado_id', $_POST['grado_id']);
            $stmt->bindParam(':enunciado', $_POST['enunciado']);
            $stmt->bindParam(':opcion_a', $_POST['opcion_a']);
            $stmt->bindParam(':opcion_b', $_POST['opcion_b']);
            $stmt->bindParam(':opcion_c', $_POST['opcion_c']);
            $stmt->bindParam(':opcion_d', $_POST['opcion_d']);
            $stmt->bindParam(':respuesta_correcta', $_POST['respuesta_correcta']);
            $stmt->bindParam(':dificultad', $_POST['dificultad']);
            $stmt->bindParam(':tipo_pregunta', $_POST['tipo_pregunta']);
            $stmt->bindParam(':justificacion', $_POST['justificacion']);
            $stmt->bindParam(':estado', $_POST['estado']);
            
            if ($accion === 'editar' && $id > 0) {
                $stmt->bindParam(':revisado_por', $_SESSION['user_id']);
                $stmt->bindValue(':fecha_revision', date('Y-m-d'));
            }
            
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Pregunta guardada correctamente</div>';
            $accion = 'listar';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
            error_log("Error en banco de preguntas: " . $e->getMessage());
        }
    } elseif (isset($_POST['eliminar']) && $id > 0) {
        try {
            $query = "DELETE FROM examview_banco_preguntas WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Pregunta eliminada correctamente</div>';
            $accion = 'listar';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
            error_log("Error al eliminar pregunta: " . $e->getMessage());
        }
    }
}

// Obtener datos para editar
if ($accion === 'editar' && $id > 0) {
    try {
        $query = "SELECT * FROM examview_banco_preguntas WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$pregunta) {
            $mensaje = '<div class="alert alert-danger">Pregunta no encontrada</div>';
            $accion = 'listar';
        }
    } catch (Exception $e) {
        $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        $accion = 'listar';
        error_log("Error al obtener pregunta: " . $e->getMessage());
    }
}

// Obtener listas de datos para selects
try {
    // Áreas
    $query = "SELECT * FROM areas ORDER BY nombre";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Competencias (para el JSON de JavaScript)
    $query = "SELECT * FROM examview_competencia WHERE estado = 'Activa' ORDER BY area_id, nombre";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $competencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $competencias_json = json_encode($competencias);

    // Componentes (para el JSON de JavaScript)
    $query = "SELECT * FROM componente WHERE estado = 'Activa' ORDER BY area_id, nombre";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $componentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $componentes_json = json_encode($componentes);
    
    // Grados
    $query = "SELECT * FROM grados ORDER BY orden";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Listado de preguntas
    if ($accion === 'listar') {
        $query = "SELECT p.*, a.nombre as area_nombre, ec.nombre as competencia_nombre, c.nombre as componente_nombre, g.nombre as grado_nombre 
                  FROM examview_banco_preguntas p 
                  JOIN areas a ON p.area_id = a.id
                  JOIN examview_competencia ec ON p.competencia_id = ec.id 
                  JOIN componente c ON p.componente_id = c.id 
                  JOIN grados g ON p.grado_id = g.id 
                  ORDER BY p.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    error_log("Error al obtener datos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banco de Preguntas - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- TinyMCE Editor (Versión Auto-Hospedada - Sin API Key) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js"></script>
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-group-actions .btn { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .table th { background-color: #f8f9fa; }
        .estado-Activa { color: #28a745; }
        .estado-Inactiva { color: #dc3545; }
        .estado-Revisión { color: #ffc107; }
        .dificultad-Baja { color: #28a745; }
        .dificultad-Media { color: #ffc107; }
        .dificultad-Alta { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-database me-2"></i>Banco de Preguntas</h2>
            <div>
                <?php if ($accion === 'listar'): ?>
                <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#importarModal">
                    <i class="fas fa-file-import me-1"></i>Importar Preguntas
                </button>
                <a href="?accion=nuevo" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Nueva Pregunta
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
        <!-- Listado de preguntas -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Área</th>
                                <th>Competencia</th>
                                <th>Componente</th>
                                <th>Grado</th>
                                <th>Enunciado</th>
                                <th>Tipo</th>
                                <th>Dificultad</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($preguntas) && count($preguntas) > 0): ?>
                                <?php foreach ($preguntas as $preg): ?>
                                <tr>
                                    <td><?php echo $preg['id']; ?></td>
                                    <td><?php echo htmlspecialchars($preg['area_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($preg['competencia_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($preg['componente_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($preg['grado_nombre']); ?></td>
                                    <td><?php echo substr(strip_tags($preg['enunciado']), 0, 50) . '...'; ?></td>
                                    <td><?php echo htmlspecialchars($preg['tipo_pregunta']); ?></td>
                                    <td><span class="dificultad-<?php echo $preg['dificultad']; ?>"><?php echo htmlspecialchars($preg['dificultad']); ?></span></td>
                                    <td><span class="estado-<?php echo $preg['estado']; ?>"><?php echo htmlspecialchars($preg['estado']); ?></span></td>
                                    <td>
                                        <div class="btn-group btn-group-actions">
                                            <a href="?accion=ver&id=<?php echo $preg['id']; ?>" class="btn btn-sm btn-info" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?accion=editar&id=<?php echo $preg['id']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#confirmarEliminar" data-id="<?php echo $preg['id']; ?>" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="11" class="text-center">No hay preguntas registradas</td>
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
                        ¿Está seguro de que desea eliminar esta pregunta? Esta acción no se puede deshacer.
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
        
        <!-- Modal de importación de preguntas -->
        <div class="modal fade" id="importarModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Importar Preguntas</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="formatoImportacion" class="form-label">Formato del archivo</label>
                            <select class="form-select" id="formatoImportacion" onchange="mostrarInstrucciones()">
                                <option value="excel">Excel (.xlsx) - RECOMENDADO</option>
                                <option value="json">JSON</option>
                                <option value="csv">CSV (compatible Excel)</option>
                                <option value="xml">XML</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="archivoImportacion" class="form-label">Seleccionar archivo</label>
                            <input class="form-control" type="file" id="archivoImportacion" accept=".xlsx,.json,.csv,.xml">
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-file-excel me-1"></i>Plantilla Excel de muestra</h6>
                            <p>Descarga el archivo Excel de muestra con la estructura correcta, IDs de áreas y grados, y ejemplos:</p>
                            <a href="plantilla_banco_preguntas.xlsx" class="btn btn-success btn-sm" download>
                                <i class="fas fa-download me-1"></i>Descargar plantilla Excel (.xlsx)
                            </a>
                        </div>
                        
                        <div id="instruccionesEXCEL" class="alert alert-info">
                            <h6><i class="fas fa-file-excel me-1"></i>Instrucciones para formato Excel (.xlsx):</h6>
                            <p>El archivo Excel debe contener una fila de cabecera con los nombres de las columnas, seguida de una fila por pregunta.</p>
                            <p>Columnas requeridas: <code>area_id, competencia_id, componente_id, grado_id, enunciado, opcion_a, opcion_b, opcion_c, opcion_d, respuesta_correcta, dificultad, tipo_pregunta, justificacion, estado</code></p>
                            <p>La columna <strong>respuesta_correcta</strong> solo acepta: A, B, C o D.</p>
                            <p>La columna <strong>dificultad</strong> solo acepta: Baja, Media o Alta.</p>
                            <p>La columna <strong>tipo_pregunta</strong> solo acepta: Selección Múltiple, Falso/Verdadero, Completar o Emparejamiento.</p>
                            <p>La columna <strong>estado</strong> solo acepta: Activa, Inactiva o Revisión.</p>
                            <p><a href="plantilla_banco_preguntas.xlsx" download>Descargar plantilla Excel de muestra aquí</a>.</p>
                        </div>
                        
                        <div id="instruccionesJSON" class="alert alert-info" style="display:none;">
                            <h6>Instrucciones para formato JSON:</h6>
                            <p>El archivo JSON debe contener un array de objetos con la siguiente estructura:</p>
                            <pre>[
  {
    "area_id": 1,
    "competencia_id": 1,
    "componente_id": 1,
    "grado_id": 1,
    "enunciado": "¿Cuál es la capital de Francia?",
    "opcion_a": "Londres",
    "opcion_b": "París",
    "opcion_c": "Berlín",
    "opcion_d": "Madrid",
    "respuesta_correcta": "B",
    "dificultad": "Media",
    "tipo_pregunta": "Selección Múltiple",
    "justificacion": "París es la capital de Francia",
    "estado": "Activa"
  }
]</pre>
                            <p>Puedes descargar una <a href="#" onclick="descargarPlantilla('json')">plantilla de ejemplo aquí</a>.</p>
                        </div>
                        
                        <div id="instruccionesCSV" class="alert alert-info" style="display:none;">
                            <h6>Instrucciones para formato CSV:</h6>
                            <p>El CSV también puede ser generado desde Excel (Guardar como CSV).
                            <p>El archivo CSV debe tener las siguientes columnas en este orden:</p>
                            <p>area_id, competencia_id, componente_id, grado_id, enunciado, opcion_a, opcion_b, opcion_c, opcion_d, respuesta_correcta, dificultad, tipo_pregunta, justificacion, estado</p>
                            <p>La primera fila debe contener los nombres de las columnas.</p>
                            <p>Puedes descargar una <a href="#" onclick="descargarPlantilla('csv')">plantilla de ejemplo aquí</a>.</p>
                        </div>
                        
                        <div id="instruccionesXML" class="alert alert-info" style="display:none;">
                            <h6>Instrucciones para formato XML:</h6>
                            <p>El archivo XML debe seguir esta estructura:</p>
                            <pre>&lt;preguntas&gt;
  &lt;pregunta&gt;
    &lt;area_id&gt;1&lt;/area_id&gt;
    &lt;competencia_id&gt;1&lt;/competencia_id&gt;
    &lt;componente_id&gt;1&lt;/componente_id&gt;
    &lt;grado_id&gt;1&lt;/grado_id&gt;
    &lt;enunciado&gt;¿Cuál es la capital de Francia?&lt;/enunciado&gt;
    &lt;opcion_a&gt;Londres&lt;/opcion_a&gt;
    &lt;opcion_b&gt;París&lt;/opcion_b&gt;
    &lt;opcion_c&gt;Berlín&lt;/opcion_c&gt;
    &lt;opcion_d&gt;Madrid&lt;/opcion_d&gt;
    &lt;respuesta_correcta&gt;B&lt;/respuesta_correcta&gt;
    &lt;dificultad&gt;Media&lt;/dificultad&gt;
    &lt;tipo_pregunta&gt;Selección Múltiple&lt;/tipo_pregunta&gt;
    &lt;justificacion&gt;París es la capital de Francia&lt;/justificacion&gt;
    &lt;estado&gt;Activa&lt;/estado&gt;
  &lt;/pregunta&gt;
&lt;/preguntas&gt;</pre>
                            <p>Puedes descargar una <a href="#" onclick="descargarPlantilla('xml')">plantilla de ejemplo aquí</a>.</p>
                        </div>
                        
                        <div id="resultadoImportacion" class="mt-3"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="importarPreguntas()">Importar</button>
                    </div>
                </div>
            </div>
        </div>
        
        <?php elseif ($accion === 'ver' && isset($pregunta)): ?>
        <!-- Vista detallada de pregunta -->
        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h5>Información General</h5>
                        <p><strong>ID:</strong> <?php echo $pregunta['id']; ?></p>
                        <p><strong>Área:</strong> <?php echo htmlspecialchars($pregunta['area_nombre']); ?></p>
                        <p><strong>Competencia:</strong> <?php echo htmlspecialchars($pregunta['competencia_nombre']); ?></p>
                        <p><strong>Componente:</strong> <?php echo htmlspecialchars($pregunta['componente_nombre']); ?></p>
                        <p><strong>Grado:</strong> <?php echo htmlspecialchars($pregunta['grado_nombre']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h5>Propiedades</h5>
                        <p><strong>Tipo:</strong> <?php echo htmlspecialchars($pregunta['tipo_pregunta']); ?></p>
                        <p><strong>Dificultad:</strong> <span class="dificultad-<?php echo $pregunta['dificultad']; ?>"><?php echo htmlspecialchars($pregunta['dificultad']); ?></span></p>
                        <p><strong>Estado:</strong> <span class="estado-<?php echo $pregunta['estado']; ?>"><?php echo htmlspecialchars($pregunta['estado']); ?></span></p>
                        <p><strong>Creado:</strong> <?php echo date('d/m/Y H:i', strtotime($pregunta['created_at'])); ?></p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h5>Enunciado</h5>
                    <div class="p-3 bg-light rounded">
                        <?php echo $pregunta['enunciado']; ?>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h5>Opciones</h5>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'A' ? 'bg-success text-white' : 'bg-light'; ?> rounded">
                                <strong>A:</strong> <?php echo $pregunta['opcion_a']; ?>
                            </div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'B' ? 'bg-success text-white' : 'bg-light'; ?> rounded">
                                <strong>B:</strong> <?php echo $pregunta['opcion_b']; ?>
                            </div>
                        </div>
                        <?php if (!empty($pregunta['opcion_c'])): ?>
                        <div class="col-md-6 mb-2">
                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'C' ? 'bg-success text-white' : 'bg-light'; ?> rounded">
                                <strong>C:</strong> <?php echo $pregunta['opcion_c']; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($pregunta['opcion_d'])): ?>
                        <div class="col-md-6 mb-2">
                            <div class="p-2 <?php echo $pregunta['respuesta_correcta'] === 'D' ? 'bg-success text-white' : 'bg-light'; ?> rounded">
                                <strong>D:</strong> <?php echo $pregunta['opcion_d']; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!empty($pregunta['justificacion'])): ?>
                <div class="mb-3">
                    <h5>Justificación</h5>
                    <div class="p-3 bg-light rounded">
                        <?php echo $pregunta['justificacion']; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between">
                    <a href="?accion=listar" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Volver al Listado
                    </a>
                    <a href="?accion=editar&id=<?php echo $pregunta['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-1"></i>Editar Pregunta
                    </a>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Formulario de creación/edición -->
        <div class="card">
            <div class="card-body">
                <form method="post" action="">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="area_id" class="form-label">Área *</label>
                            <select class="form-select" id="area_id" name="area_id" required onchange="filtrarPorArea()">
                                <option value="">Seleccione un área</option>
                                <?php if (isset($areas)): ?>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo $area['id']; ?>" <?php echo (isset($pregunta) && $pregunta['area_id'] == $area['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($area['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="competencia_id" class="form-label">Competencia *</label>
                            <select class="form-select" id="competencia_id" name="competencia_id" required>
                                <option value="">Seleccione primero un área</option>
                                <?php if (isset($pregunta)): ?>
                                    <?php foreach ($competencias as $comp): ?>
                                        <?php if ($comp['area_id'] == $pregunta['area_id']): ?>
                                            <option value="<?php echo $comp['id']; ?>" <?php echo ($pregunta['competencia_id'] == $comp['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($comp['nombre']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="componente_id" class="form-label">Componente *</label>
                            <select class="form-select" id="componente_id" name="componente_id" required>
                                <option value="">Seleccione primero un área</option>
                                <?php if (isset($pregunta)): ?>
                                    <?php foreach ($componentes as $comp): ?>
                                        <?php if ($comp['area_id'] == $pregunta['area_id']): ?>
                                            <option value="<?php echo $comp['id']; ?>" <?php echo ($pregunta['componente_id'] == $comp['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($comp['nombre']); ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="grado_id" class="form-label">Grado *</label>
                            <select class="form-select" id="grado_id" name="grado_id" required>
                                <option value="">Seleccione un grado</option>
                                <?php if (isset($grados)): ?>
                                    <?php foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['id']; ?>" <?php echo (isset($pregunta) && $pregunta['grado_id'] == $grado['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grado['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="enunciado" class="form-label">Enunciado *</label>
                        <textarea class="form-control" id="enunciado" name="enunciado" rows="4" required><?php echo isset($pregunta) ? $pregunta['enunciado'] : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="opcion_a" class="form-label">Opción A *</label>
                            <textarea class="form-control" id="opcion_a" name="opcion_a" rows="2" required><?php echo isset($pregunta) ? $pregunta['opcion_a'] : ''; ?></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="opcion_b" class="form-label">Opción B *</label>
                            <textarea class="form-control" id="opcion_b" name="opcion_b" rows="2" required><?php echo isset($pregunta) ? $pregunta['opcion_b'] : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="opcion_c" class="form-label">Opción C</label>
                            <textarea class="form-control" id="opcion_c" name="opcion_c" rows="2"><?php echo isset($pregunta) ? $pregunta['opcion_c'] : ''; ?></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="opcion_d" class="form-label">Opción D</label>
                            <textarea class="form-control" id="opcion_d" name="opcion_d" rows="2"><?php echo isset($pregunta) ? $pregunta['opcion_d'] : ''; ?></textarea>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="respuesta_correcta" class="form-label">Respuesta Correcta *</label>
                            <select class="form-select" id="respuesta_correcta" name="respuesta_correcta" required>
                                <option value="">Seleccione</option>
                                <option value="A" <?php echo (isset($pregunta) && $pregunta['respuesta_correcta'] === 'A') ? 'selected' : ''; ?>>A</option>
                                <option value="B" <?php echo (isset($pregunta) && $pregunta['respuesta_correcta'] === 'B') ? 'selected' : ''; ?>>B</option>
                                <option value="C" <?php echo (isset($pregunta) && $pregunta['respuesta_correcta'] === 'C') ? 'selected' : ''; ?>>C</option>
                                <option value="D" <?php echo (isset($pregunta) && $pregunta['respuesta_correcta'] === 'D') ? 'selected' : ''; ?>>D</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="dificultad" class="form-label">Dificultad</label>
                            <select class="form-select" id="dificultad" name="dificultad">
                                <option value="Baja" <?php echo (isset($pregunta) && $pregunta['dificultad'] === 'Baja') ? 'selected' : ''; ?>>Baja</option>
                                <option value="Media" <?php echo (isset($pregunta) && $pregunta['dificultad'] === 'Media') ? 'selected' : ''; ?>>Media</option>
                                <option value="Alta" <?php echo (isset($pregunta) && $pregunta['dificultad'] === 'Alta') ? 'selected' : ''; ?>>Alta</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="tipo_pregunta" class="form-label">Tipo de Pregunta</label>
                            <select class="form-select" id="tipo_pregunta" name="tipo_pregunta">
                                <option value="Selección Múltiple" <?php echo (isset($pregunta) && $pregunta['tipo_pregunta'] === 'Selección Múltiple') ? 'selected' : ''; ?>>Selección Múltiple</option>
                                <option value="Falso/Verdadero" <?php echo (isset($pregunta) && $pregunta['tipo_pregunta'] === 'Falso/Verdadero') ? 'selected' : ''; ?>>Falso/Verdadero</option>
                                <option value="Completar" <?php echo (isset($pregunta) && $pregunta['tipo_pregunta'] === 'Completar') ? 'selected' : ''; ?>>Completar</option>
                                <option value="Emparejamiento" <?php echo (isset($pregunta) && $pregunta['tipo_pregunta'] === 'Emparejamiento') ? 'selected' : ''; ?>>Emparejamiento</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="justificacion" class="form-label">Justificación</label>
                        <textarea class="form-control" id="justificacion" name="justificacion" rows="3"><?php echo isset($pregunta) ? $pregunta['justificacion'] : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="Activa" <?php echo (isset($pregunta) && $pregunta['estado'] === 'Activa') ? 'selected' : ''; ?>>Activa</option>
                                <option value="Inactiva" <?php echo (isset($pregunta) && $pregunta['estado'] === 'Inactiva') ? 'selected' : ''; ?>>Inactiva</option>
                                <option value="Revisión" <?php echo (isset($pregunta) && $pregunta['estado'] === 'Revisión') ? 'selected' : ''; ?>>Revisión</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?accion=listar" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Cancelar
                        </a>
                        <button type="submit" name="guardar" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Guardar Pregunta
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Datos para los selects dinámicos
        const competencias = <?php echo $competencias_json; ?>;
        const componentes = <?php echo $componentes_json; ?>;

        // Inicializar TinyMCE para todos los campos de texto
        tinymce.init({
            selector: 'textarea',
            plugins: 'image media link paste',
            toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist outdent indent | link image media | help',
            menubar: false,
            height: 200,
            paste_data_images: true,
            images_upload_handler: function(blobInfo, success, failure) {
                // Convertir imagen a base64
                const reader = new FileReader();
                reader.onload = function() {
                    success(reader.result);
                };
                reader.readAsDataURL(blobInfo.blob());
            }
        });
        
        // Función para mostrar instrucciones según el formato seleccionado
        function mostrarInstrucciones() {
            const formato = document.getElementById('formatoImportacion').value;
            
            // Ocultar todas las instrucciones
            ['EXCEL','JSON','CSV','XML'].forEach(function(f) {
                const el = document.getElementById('instrucciones' + f);
                if (el) el.style.display = 'none';
            });
            
            // Mostrar solo las instrucciones del formato seleccionado
            const id = 'instrucciones' + formato.toUpperCase();
            const elToShow = document.getElementById(id);
            if (elToShow) elToShow.style.display = 'block';
        }

        // Función para descargar plantillas
        function descargarPlantilla(formato) {
            if (formato === 'json') {
                const data = [
                    {
                        area_id: 1,
                        competencia_id: 1,
                        componente_id: 1,
                        grado_id: 1,
                        enunciado: "¿Cuál es la capital de Francia?",
                        opcion_a: "Londres",
                        opcion_b: "París",
                        opcion_c: "Berlín",
                        opcion_d: "Madrid",
                        respuesta_correcta: "B",
                        dificultad: "Media",
                        tipo_pregunta: "Selección Múltiple",
                        justificacion: "París es la capital de Francia",
                        estado: "Activa"
                    }
                ];
                
                const dataStr = JSON.stringify(data, null, 2);
                const dataUri = 'data:application/json;charset=utf-8,'+ encodeURIComponent(dataStr);
                
                const exportFileDefaultName = 'plantilla_preguntas.json';
                
                const linkElement = document.createElement('a');
                linkElement.setAttribute('href', dataUri);
                linkElement.setAttribute('download', exportFileDefaultName);
                linkElement.click();
            } else if (formato === 'csv') {
                let csvContent = "area_id,competencia_id,componente_id,grado_id,enunciado,opcion_a,opcion_b,opcion_c,opcion_d,respuesta_correcta,dificultad,tipo_pregunta,justificacion,estado\n";
                csvContent += "1,1,1,1,\"¿Cuál es la capital de Francia?\",\"Londres\",\"París\",\"Berlín\",\"Madrid\",\"B\",\"Media\",\"Selección Múltiple\",\"París es la capital de Francia\",\"Activa\"";
                
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                
                const linkElement = document.createElement('a');
                linkElement.setAttribute('href', url);
                linkElement.setAttribute('download', 'plantilla_preguntas.csv');
                linkElement.click();
            } else if (formato === 'xml') {
                const xmlContent = `<?xml version="1.0" encoding="UTF-8"?>
<preguntas>
  <pregunta>
    <area_id>1</area_id>
    <competencia_id>1</competencia_id>
    <componente_id>1</componente_id>
    <grado_id>1</grado_id>
    <enunciado>¿Cuál es la capital de Francia?</enunciado>
    <opcion_a>Londres</opcion_a>
    <opcion_b>París</opcion_b>
    <opcion_c>Berlín</opcion_c>
    <opcion_d>Madrid</opcion_d>
    <respuesta_correcta>B</respuesta_correcta>
    <dificultad>Media</dificultad>
    <tipo_pregunta>Selección Múltiple</tipo_pregunta>
    <justificacion>París es la capital de Francia</justificacion>
    <estado>Activa</estado>
  </pregunta>
</preguntas>`;
                
                const blob = new Blob([xmlContent], { type: 'text/xml' });
                const url = URL.createObjectURL(blob);
                
                const linkElement = document.createElement('a');
                linkElement.setAttribute('href', url);
                linkElement.setAttribute('download', 'plantilla_preguntas.xml');
                linkElement.click();
            }
        }

        // Función para importar preguntas
        function importarPreguntas() {
            const formato = document.getElementById('formatoImportacion').value;
            const archivo = document.getElementById('archivoImportacion').files[0];
            const resultadoDiv = document.getElementById('resultadoImportacion');
            
            if (!archivo) {
                resultadoDiv.innerHTML = '<div class="alert alert-danger">Por favor, seleccione un archivo.</div>';
                return;
            }
            
            const formData = new FormData();
            formData.append('archivo', archivo);
            formData.append('formato', formato);
            
            // Mostrar indicador de carga
            resultadoDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin me-2"></i>Procesando archivo...</div>';
            
            fetch('importar_preguntas.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultadoDiv.innerHTML = `
                        <div class="alert alert-success">
                            <h6>Importación completada</h6>
                            <p>${data.mensaje}</p>
                            <p><strong>Importadas:</strong> ${data.importadas}</p>
                            <p><strong>Con errores:</strong> ${data.con_errores}</p>
                            ${data.errores.length > 0 ? '<button type="button" class="btn btn-sm btn-outline-danger mt-2" data-bs-toggle="collapse" data-bs-target="#erroresDetalles">Ver detalles de errores</button>' : ''}
                        </div>
                        ${data.errores.length > 0 ? `
                            <div class="collapse mt-2" id="erroresDetalles">
                                <div class="card card-body">
                                    <h6>Detalles de errores:</h6>
                                    <ul class="list-unstyled">
                                        ${data.errores.map(error => `<li><i class="fas fa-exclamation-triangle text-danger me-2"></i> ${error}</li>`).join('')}
                                    </ul>
                                </div>
                            </div>
                        ` : ''}
                    `;
                    
                    // Recargar la página después de 3 segundos para mostrar las nuevas preguntas
                    setTimeout(() => {
                        location.reload();
                    }, 3000);
                } else {
                    resultadoDiv.innerHTML = `<div class="alert alert-danger"><h6>Error en la importación</h6><p>${data.mensaje}</p></div>`;
                }
            })
            .catch(error => {
                resultadoDiv.innerHTML = `<div class="alert alert-danger"><h6>Error en la importación</h6><p>${error.message}</p></div>`;
            });
        }
        
        // Función para filtrar competencias y componentes por área
        function filtrarPorArea() {
            const areaId = document.getElementById('area_id').value;
            const competenciaSelect = document.getElementById('competencia_id');
            const componenteSelect = document.getElementById('componente_id');

            // Limpiar selects
            competenciaSelect.innerHTML = '<option value="">Seleccione una competencia</option>';
            componenteSelect.innerHTML = '<option value="">Seleccione un componente</option>';

            if (!areaId) {
                return;
            }

            // Filtrar y agregar competencias
            competencias.filter(comp => comp.area_id == areaId).forEach(comp => {
                const option = document.createElement('option');
                option.value = comp.id;
                option.textContent = comp.nombre;
                competenciaSelect.appendChild(option);
            });

            // Filtrar y agregar componentes
            componentes.filter(comp => comp.area_id == areaId).forEach(comp => {
                const option = document.createElement('option');
                option.value = comp.id;
                option.textContent = comp.nombre;
                componenteSelect.appendChild(option);
            });
        }
        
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
            
            // Si se está editando, ejecutar el filtro para cargar los datos correctos
            const areaSelect = document.getElementById('area_id');
            if (areaSelect && areaSelect.value) {
                filtrarPorArea();
            }
        });
    </script>
</body>
</html>