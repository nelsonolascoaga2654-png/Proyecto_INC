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
 $examen_id = isset($_GET['examen_id']) ? $_GET['examen_id'] : '';
 $mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['guardar_formato'])) {
        try {
            $configuracion = array(
                'orientacion' => $_POST['orientacion'],
                'tipo_papel' => $_POST['tipo_papel'],
                'margen_superior' => $_POST['margen_superior'],
                'margen_inferior' => $_POST['margen_inferior'],
                'margen_izquierdo' => $_POST['margen_izquierdo'],
                'margen_derecho' => $_POST['margen_derecho'],
                'espacio_preguntas' => $_POST['espacio_preguntas'],
                'tamano_fuente' => $_POST['tamano_fuente'],
                'incluir_codigo' => isset($_POST['incluir_codigo']),
                'incluir_nombre' => isset($_POST['incluir_nombre']),
                'incluir_fecha' => isset($_POST['incluir_fecha']),
                'incluir_instrucciones' => isset($_POST['incluir_instrucciones']),
                'numero_columnas' => $_POST['numero_columnas'],
                'espacio_respuesta' => $_POST['espacio_respuesta']
            );
            
            if ($accion === 'editar' && $id > 0) {
                // Actualizar formato existente
                $query = "UPDATE examview_formato_escaner SET 
                          examen_id = :examen_id, 
                          codigo_formato = :codigo_formato, 
                          configuracion = :configuracion,
                          ruta_plantilla = :ruta_plantilla,
                          creado_por = :creado_por
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
            } else {
                // Insertar nuevo formato
                $query = "INSERT INTO examview_formato_escaner 
                          (examen_id, codigo_formato, configuracion, ruta_plantilla, creado_por) 
                          VALUES 
                          (:examen_id, :codigo_formato, :configuracion, :ruta_plantilla, :creado_por)";
                
                $stmt = $db->prepare($query);
            }

            $stmt->bindParam(':examen_id', $_POST['examen_id']);
            $stmt->bindParam(':codigo_formato', $_POST['codigo_formato']);
            $stmt->bindParam(':configuracion', json_encode($configuracion));
            $stmt->bindParam(':ruta_plantilla', $_POST['ruta_plantilla']);
            $stmt->bindParam(':creado_por', $_SESSION['user_id']);
            
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Formato guardado correctamente</div>';
            $accion = 'listar';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['generar_pdf']) && $examen_id) {
        try {
            // Generar PDF del formato
            $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre 
                      FROM examview_examen e 
                      JOIN areas a ON e.area_id = a.id 
                      JOIN grados g ON e.grado_id = g.id 
                      WHERE e.id = :examen_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':examen_id', $examen_id);
            $stmt->execute();
            $examen = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($examen) {
                // Obtener preguntas del examen
                $query = "SELECT ep.*, p.enunciado, p.opcion_a, p.opcion_b, p.opcion_c, p.opcion_d 
                          FROM examview_examen_preguntas ep 
                          JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id 
                          WHERE ep.examen_id = :examen_id 
                          ORDER BY ep.orden";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':examen_id', $examen_id);
                $stmt->execute();
                $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Aquí iría el código para generar el PDF usando una librería como TCPDF o FPDF
                // Por ahora, solo mostraremos un mensaje
                $mensaje = '<div class="alert alert-info">Función de generación de PDF en desarrollo. Se generará un formato para ' . count($preguntas) . ' preguntas.</div>';
            }
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['eliminar']) && $id > 0) {
        try {
            $query = "DELETE FROM examview_formato_escaner WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Formato eliminado correctamente</div>';
            $accion = 'listar';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Obtener datos para editar
if ($accion === 'editar' && $id > 0) {
    try {
        $query = "SELECT fe.*, e.codigo_examen, e.titulo 
                  FROM examview_formato_escaner fe 
                  JOIN examview_examen e ON fe.examen_id = e.id 
                  WHERE fe.id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $formato = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$formato) {
            $mensaje = '<div class="alert alert-danger">Formato no encontrado</div>';
            $accion = 'listar';
        } else {
            $configuracion = json_decode($formato['configuracion'], true);
        }
    } catch (Exception $e) {
        $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        $accion = 'listar';
    }
}

// Obtener listas de datos para selects
try {
    // Exámenes
    $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre 
              FROM examview_examen e 
              JOIN areas a ON e.area_id = a.id 
              JOIN grados g ON e.grado_id = g.id 
              WHERE e.estado IN ('Programado', 'Aplicado')
              ORDER BY e.fecha_aplicacion DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $examenes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Listado de formatos
    if ($accion === 'listar') {
        $query = "SELECT fe.*, e.codigo_examen, e.titulo, a.nombre as area_nombre, g.nombre as grado_nombre 
                  FROM examview_formato_escaner fe 
                  JOIN examview_examen e ON fe.examen_id = e.id 
                  JOIN areas a ON e.area_id = a.id 
                  JOIN grados g ON e.grado_id = g.id 
                  ORDER BY fe.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $formatos = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Formato Escáner - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-group-actions .btn { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .table th { background-color: #f8f9fa; }
        .preview-box {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background-color: #f8f9fa;
            min-height: 200px;
        }
        .config-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-print me-2"></i>Formato Escáner</h2>
            <div>
                <?php if ($accion === 'listar'): ?>
                <a href="?accion=nuevo" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Nuevo Formato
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
        <!-- Listado de formatos -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Código Formato</th>
                                <th>Examen</th>
                                <th>Área</th>
                                <th>Grado</th>
                                <th>Configuración</th>
                                <th>Creado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($formatos) && count($formatos) > 0): ?>
                                <?php foreach ($formatos as $formato): ?>
                                    <?php $config = json_decode($formato['configuracion'], true); ?>
                                <tr>
                                    <td><?php echo $formato['id']; ?></td>
                                    <td><?php echo htmlspecialchars($formato['codigo_formato']); ?></td>
                                    <td><?php echo htmlspecialchars($formato['codigo_examen'] . ' - ' . $formato['titulo']); ?></td>
                                    <td><?php echo htmlspecialchars($formato['area_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($formato['grado_nombre']); ?></td>
                                    <td>
                                        <small>
                                            <?php echo htmlspecialchars($config['orientacion'] ?? 'Vertical'); ?> | 
                                            <?php echo htmlspecialchars($config['tipo_papel'] ?? 'Carta'); ?> | 
                                            <?php echo $config['numero_columnas'] ?? '1'; ?> columnas
                                        </small>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($formato['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-actions">
                                            <a href="?accion=ver&id=<?php echo $formato['id']; ?>" class="btn btn-sm btn-info" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?accion=editar&id=<?php echo $formato['id']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-success" onclick="generarPDF(<?php echo $formato['examen_id']; ?>)" title="Generar PDF">
                                                <i class="fas fa-file-pdf"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#confirmarEliminar" data-id="<?php echo $formato['id']; ?>" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No hay formatos registrados</td>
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
                        ¿Está seguro de que desea eliminar este formato? Esta acción no se puede deshacer.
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
        
        <?php elseif ($accion === 'ver' && isset($formato)): ?>
        <!-- Vista detallada del formato -->
        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h5>Información General</h5>
                        <p><strong>ID:</strong> <?php echo $formato['id']; ?></p>
                        <p><strong>Código Formato:</strong> <?php echo htmlspecialchars($formato['codigo_formato']); ?></p>
                        <p><strong>Examen:</strong> <?php echo htmlspecialchars($formato['codigo_examen'] . ' - ' . $formato['titulo']); ?></p>
                        <p><strong>Área:</strong> <?php echo htmlspecialchars($formato['area_nombre']); ?></p>
                        <p><strong>Grado:</strong> <?php echo htmlspecialchars($formato['grado_nombre']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h5>Configuración</h5>
                        <?php if (isset($configuracion)): ?>
                            <p><strong>Orientación:</strong> <?php echo htmlspecialchars($configuracion['orientacion']); ?></p>
                            <p><strong>Tipo Papel:</strong> <?php echo htmlspecialchars($configuracion['tipo_papel']); ?></p>
                            <p><strong>Columnas:</strong> <?php echo $configuracion['numero_columnas']; ?></p>
                            <p><strong>Fuente:</strong> <?php echo $configuracion['tamano_fuente']; ?>px</p>
                            <p><strong>Creado:</strong> <?php echo date('d/m/Y H:i', strtotime($formato['created_at'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="preview-box">
                    <i class="fas fa-file-pdf fa-3x text-muted mb-3"></i>
                    <h5>Vista Previa del Formato</h5>
                    <p class="text-muted">El formato se generará con la configuración especificada.</p>
                    <button type="button" class="btn btn-primary" onclick="generarPDF(<?php echo $formato['examen_id']; ?>)">
                        <i class="fas fa-download me-1"></i>Generar PDF
                    </button>
                </div>
                
                <div class="d-flex justify-content-between mt-4">
                    <a href="?accion=listar" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Volver al Listado
                    </a>
                    <a href="?accion=editar&id=<?php echo $formato['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-1"></i>Editar Formato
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
                        <div class="col-md-6 mb-3">
                            <label for="examen_id" class="form-label">Examen *</label>
                            <select class="form-select" id="examen_id" name="examen_id" required onchange="actualizarCodigo()">
                                <option value="">Seleccione un examen</option>
                                <?php if (isset($examenes)): ?>
                                    <?php foreach ($examenes as $examen): ?>
                                        <option value="<?php echo $examen['id']; ?>" <?php echo (isset($formato) && $formato['examen_id'] == $examen['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($examen['codigo_examen'] . ' - ' . $examen['titulo'] . ' (' . $examen['area_nombre'] . ' - ' . $examen['grado_nombre'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigo_formato" class="form-label">Código Formato *</label>
                            <input type="text" class="form-control" id="codigo_formato" name="codigo_formato" value="<?php echo isset($formato) ? htmlspecialchars($formato['codigo_formato']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <!-- Configuración de página -->
                    <div class="config-section">
                        <h6><i class="fas fa-cog me-2"></i>Configuración de Página</h6>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="orientacion" class="form-label">Orientación</label>
                                <select class="form-select" id="orientacion" name="orientacion">
                                    <option value="Vertical" <?php echo (isset($configuracion['orientacion']) && $configuracion['orientacion'] === 'Vertical') ? 'selected' : ''; ?>>Vertical</option>
                                    <option value="Horizontal" <?php echo (isset($configuracion['orientacion']) && $configuracion['orientacion'] === 'Horizontal') ? 'selected' : ''; ?>>Horizontal</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="tipo_papel" class="form-label">Tipo Papel</label>
                                <select class="form-select" id="tipo_papel" name="tipo_papel">
                                    <option value="Carta" <?php echo (isset($configuracion['tipo_papel']) && $configuracion['tipo_papel'] === 'Carta') ? 'selected' : ''; ?>>Carta</option>
                                    <option value="Oficio" <?php echo (isset($configuracion['tipo_papel']) && $configuracion['tipo_papel'] === 'Oficio') ? 'selected' : ''; ?>>Oficio</option>
                                    <option value="A4" <?php echo (isset($configuracion['tipo_papel']) && $configuracion['tipo_papel'] === 'A4') ? 'selected' : ''; ?>>A4</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="numero_columnas" class="form-label">Número Columnas</label>
                                <select class="form-select" id="numero_columnas" name="numero_columnas">
                                    <option value="1" <?php echo (isset($configuracion['numero_columnas']) && $configuracion['numero_columnas'] == '1') ? 'selected' : ''; ?>>1</option>
                                    <option value="2" <?php echo (isset($configuracion['numero_columnas']) && $configuracion['numero_columnas'] == '2') ? 'selected' : ''; ?>>2</option>
                                    <option value="3" <?php echo (isset($configuracion['numero_columnas']) && $configuracion['numero_columnas'] == '3') ? 'selected' : ''; ?>>3</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="tamano_fuente" class="form-label">Tamaño Fuente (px)</label>
                                <input type="number" class="form-control" id="tamano_fuente" name="tamano_fuente" value="<?php echo isset($configuracion['tamano_fuente']) ? $configuracion['tamano_fuente'] : '12'; ?>" min="8" max="20">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Márgenes -->
                    <div class="config-section">
                        <h6><i class="fas fa-ruler-combined me-2"></i>Márgenes (cm)</h6>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="margen_superior" class="form-label">Superior</label>
                                <input type="number" step="0.1" class="form-control" id="margen_superior" name="margen_superior" value="<?php echo isset($configuracion['margen_superior']) ? $configuracion['margen_superior'] : '2'; ?>" min="0" max="5">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="margen_inferior" class="form-label">Inferior</label>
                                <input type="number" step="0.1" class="form-control" id="margen_inferior" name="margen_inferior" value="<?php echo isset($configuracion['margen_inferior']) ? $configuracion['margen_inferior'] : '2'; ?>" min="0" max="5">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="margen_izquierdo" class="form-label">Izquierdo</label>
                                <input type="number" step="0.1" class="form-control" id="margen_izquierdo" name="margen_izquierdo" value="<?php echo isset($configuracion['margen_izquierdo']) ? $configuracion['margen_izquierdo'] : '2'; ?>" min="0" max="5">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="margen_derecho" class="form-label">Derecho</label>
                                <input type="number" step="0.1" class="form-control" id="margen_derecho" name="margen_derecho" value="<?php echo isset($configuracion['margen_derecho']) ? $configuracion['margen_derecho'] : '2'; ?>" min="0" max="5">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Espaciado -->
                    <div class="config-section">
                        <h6><i class="fas fa-arrows-alt-v me-2"></i>Espaciado</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="espacio_preguntas" class="form-label">Espacio entre Preguntas (px)</label>
                                <input type="number" class="form-control" id="espacio_preguntas" name="espacio_preguntas" value="<?php echo isset($configuracion['espacio_preguntas']) ? $configuracion['espacio_preguntas'] : '20'; ?>" min="10" max="50">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="espacio_respuesta" class="form-label">Espacio para Respuesta (px)</label>
                                <input type="number" class="form-control" id="espacio_respuesta" name="espacio_respuesta" value="<?php echo isset($configuracion['espacio_respuesta']) ? $configuracion['espacio_respuesta'] : '30'; ?>" min="20" max="100">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Elementos a incluir -->
                    <div class="config-section">
                        <h6><i class="fas fa-check-square me-2"></i>Elementos a Incluir</h6>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="incluir_codigo" name="incluir_codigo" <?php echo (isset($configuracion['incluir_codigo']) && $configuracion['incluir_codigo']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="incluir_codigo">
                                        Código del Examen
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="incluir_nombre" name="incluir_nombre" <?php echo (isset($configuracion['incluir_nombre']) && $configuracion['incluir_nombre']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="incluir_nombre">
                                        Nombre del Estudiante
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="incluir_fecha" name="incluir_fecha" <?php echo (isset($configuracion['incluir_fecha']) && $configuracion['incluir_fecha']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="incluir_fecha">
                                        Fecha
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="incluir_instrucciones" name="incluir_instrucciones" <?php echo (isset($configuracion['incluir_instrucciones']) && $configuracion['incluir_instrucciones']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="incluir_instrucciones">
                                        Instrucciones
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="ruta_plantilla" class="form-label">Ruta Plantilla (opcional)</label>
                        <input type="text" class="form-control" id="ruta_plantilla" name="ruta_plantilla" value="<?php echo isset($formato) ? htmlspecialchars($formato['ruta_plantilla']) : ''; ?>" placeholder="ruta/a/plantilla_personalizada.php">
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?accion=listar" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Cancelar
                        </a>
                        <div>
                            <?php if (isset($formato['examen_id'])): ?>
                            <button type="button" class="btn btn-info me-2" onclick="generarPDF(<?php echo $formato['examen_id']; ?>)">
                                <i class="fas fa-eye me-1"></i>Vista Previa
                            </button>
                            <?php endif; ?>
                            <button type="submit" name="guardar_formato" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>Guardar Formato
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Actualizar código del formato cuando se selecciona un examen
        function actualizarCodigo() {
            const examenSelect = document.getElementById('examen_id');
            const codigoInput = document.getElementById('codigo_formato');
            
            if (examenSelect.value && !codigoInput.value) {
                const selectedOption = examenSelect.options[examenSelect.selectedIndex];
                const examenText = selectedOption.text;
                const codigo = examenText.split(' - ')[0];
                codigoInput.value = 'FMT-' + codigo + '-' + new Date().getFullYear();
            }
        }
        
        // Generar PDF
        function generarPDF(examenId) {
            const form = document.createElement('form');
            form.method = 'post';
            form.action = '';
            
            const input1 = document.createElement('input');
            input1.type = 'hidden';
            input1.name = 'generar_pdf';
            input1.value = '1';
            
            const input2 = document.createElement('input');
            input2.type = 'hidden';
            input2.name = 'examen_id';
            input2.value = examenId;
            
            form.appendChild(input1);
            form.appendChild(input2);
            
            document.body.appendChild(form);
            form.submit();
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
        });
    </script>
</body>
</html>