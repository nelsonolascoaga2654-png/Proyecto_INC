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
            if (empty($_POST['area_id']) || empty($_POST['codigo']) || empty($_POST['nombre'])) {
                throw new Exception("Todos los campos obligatorios deben ser completados");
            }

            if ($accion === 'editar' && $id > 0) {
                // Actualizar competencia existente
                $query = "UPDATE examview_competencia SET 
                          area_id = :area_id, 
                          codigo = :codigo, 
                          nombre = :nombre, 
                          descripcion = :descripcion, 
                          tipo_competencia = :tipo_competencia, 
                          estado = :estado
                          WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
            } else {
                // Insertar nueva competencia
                $query = "INSERT INTO examview_competencia 
                          (area_id, codigo, nombre, descripcion, tipo_competencia, estado, creado_por) 
                          VALUES 
                          (:area_id, :codigo, :nombre, :descripcion, :tipo_competencia, :estado, :creado_por)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':creado_por', $_SESSION['user_id']);
            }

            $stmt->bindParam(':area_id', $_POST['area_id']);
            $stmt->bindParam(':codigo', $_POST['codigo']);
            $stmt->bindParam(':nombre', $_POST['nombre']);
            $stmt->bindParam(':descripcion', $_POST['descripcion']);
            $stmt->bindParam(':tipo_competencia', $_POST['tipo_competencia']);
            $stmt->bindParam(':estado', $_POST['estado']);
            
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Competencia guardada correctamente</div>';
            $accion = 'listar';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } elseif (isset($_POST['eliminar']) && $id > 0) {
        try {
            // Verificar si hay preguntas asociadas
            $query = "SELECT COUNT(*) as total FROM examview_banco_preguntas WHERE competencia_id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                throw new Exception("No se puede eliminar esta competencia porque tiene preguntas asociadas");
            }
            
            $query = "DELETE FROM examview_competencia WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $mensaje = '<div class="alert alert-success">Competencia eliminada correctamente</div>';
            $accion = 'listar';
            
        } catch (Exception $e) {
            $mensaje = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Obtener datos para editar
if ($accion === 'editar' && $id > 0) {
    try {
        $query = "SELECT * FROM examview_competencia WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $competencia = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$competencia) {
            $mensaje = '<div class="alert alert-danger">Competencia no encontrada</div>';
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
    
    // Listado de competencias
    if ($accion === 'listar') {
        $query = "SELECT c.*, a.nombre as area_nombre FROM examview_competencia c 
                  JOIN areas a ON c.area_id = a.id 
                  ORDER BY a.orden, a.nombre, c.codigo";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $competencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Competencias - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-group-actions .btn { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .table th { background-color: #f8f9fa; }
        .estado-Activa { color: #28a745; }
        .estado-Inactiva { color: #dc3545; }
        .tipo-Saber { color: #007bff; }
        .tipo-Hacer { color: #28a745; }
        .tipo-Ser { color: #6f42c1; }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-bullseye me-2"></i>Competencias</h2>
            <div>
                <?php if ($accion === 'listar'): ?>
                <a href="?accion=nuevo" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i>Nueva Competencia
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
        <!-- Listado de competencias -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Área</th>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($competencias) && count($competencias) > 0): ?>
                                <?php foreach ($competencias as $comp): ?>
                                <tr>
                                    <td><?php echo $comp['id']; ?></td>
                                    <td><?php echo htmlspecialchars($comp['area_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($comp['codigo']); ?></td>
                                    <td><?php echo htmlspecialchars($comp['nombre']); ?></td>
                                    <td><span class="tipo-<?php echo $comp['tipo_competencia']; ?>"><?php echo htmlspecialchars($comp['tipo_competencia']); ?></span></td>
                                    <td><span class="estado-<?php echo $comp['estado']; ?>"><?php echo htmlspecialchars($comp['estado']); ?></span></td>
                                    <td>
                                        <div class="btn-group btn-group-actions">
                                            <a href="?accion=ver&id=<?php echo $comp['id']; ?>" class="btn btn-sm btn-info" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="?accion=editar&id=<?php echo $comp['id']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#confirmarEliminar" data-id="<?php echo $comp['id']; ?>" title="Eliminar">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No hay competencias registradas</td>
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
                        ¿Está seguro de que desea eliminar esta competencia? Esta acción no se puede deshacer.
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
        
        <?php elseif ($accion === 'ver' && isset($competencia)): ?>
        <!-- Vista detallada de competencia -->
        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h5>Información General</h5>
                        <p><strong>ID:</strong> <?php echo $competencia['id']; ?></p>
                        <p><strong>Área:</strong> <?php echo htmlspecialchars($competencia['area_nombre']); ?></p>
                        <p><strong>Código:</strong> <?php echo htmlspecialchars($competencia['codigo']); ?></p>
                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($competencia['nombre']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h5>Propiedades</h5>
                        <p><strong>Tipo:</strong> <span class="tipo-<?php echo $competencia['tipo_competencia']; ?>"><?php echo htmlspecialchars($competencia['tipo_competencia']); ?></span></p>
                        <p><strong>Estado:</strong> <span class="estado-<?php echo $competencia['estado']; ?>"><?php echo htmlspecialchars($competencia['estado']); ?></span></p>
                        <p><strong>Creada:</strong> <?php echo date('d/m/Y H:i', strtotime($competencia['created_at'])); ?></p>
                    </div>
                </div>
                
                <?php if (!empty($competencia['descripcion'])): ?>
                <div class="mb-3">
                    <h5>Descripción</h5>
                    <div class="p-3 bg-light rounded">
                        <?php echo nl2br(htmlspecialchars($competencia['descripcion'])); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between">
                    <a href="?accion=listar" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Volver al Listado
                    </a>
                    <a href="?accion=editar&id=<?php echo $competencia['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-1"></i>Editar Competencia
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
                            <label for="area_id" class="form-label">Área *</label>
                            <select class="form-select" id="area_id" name="area_id" required>
                                <option value="">Seleccione un área</option>
                                <?php if (isset($areas)): ?>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo $area['id']; ?>" <?php echo (isset($competencia) && $competencia['area_id'] == $area['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($area['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigo" class="form-label">Código *</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" value="<?php echo isset($competencia) ? htmlspecialchars($competencia['codigo']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre *</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo isset($competencia) ? htmlspecialchars($competencia['nombre']) : ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="4"><?php echo isset($competencia) ? htmlspecialchars($competencia['descripcion']) : ''; ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tipo_competencia" class="form-label">Tipo de Competencia</label>
                            <select class="form-select" id="tipo_competencia" name="tipo_competencia">
                                <option value="Saber" <?php echo (isset($competencia) && $competencia['tipo_competencia'] === 'Saber') ? 'selected' : ''; ?>>Saber</option>
                                <option value="Hacer" <?php echo (isset($competencia) && $competencia['tipo_competencia'] === 'Hacer') ? 'selected' : ''; ?>>Hacer</option>
                                <option value="Ser" <?php echo (isset($competencia) && $competencia['tipo_competencia'] === 'Ser') ? 'selected' : ''; ?>>Ser</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="Activa" <?php echo (isset($competencia) && $competencia['estado'] === 'Activa') ? 'selected' : ''; ?>>Activa</option>
                                <option value="Inactiva" <?php echo (isset($competencia) && $competencia['estado'] === 'Inactiva') ? 'selected' : ''; ?>>Inactiva</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="?accion=listar" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Cancelar
                        </a>
                        <button type="submit" name="guardar" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Guardar Competencia
                        </button>
                    </div>
                </form>
            </div>
        </div>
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