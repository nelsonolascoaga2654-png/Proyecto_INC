<?php
// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/php_errors.log');

// Definir constante para la raíz del proyecto
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

// Incluir bootstrap
try {
    require_once ROOT_PATH . '/bootstrap.php';
} catch (Throwable $e) {
    error_log("Error al incluir bootstrap.php: " . $e->getMessage());
    die('<h1>Error del Sistema</h1><p>No se pudo cargar el archivo de configuración.</p>');
}

// Verificar si la clase Database está definida
if (!class_exists('Database')) {
    try {
        require_once ROOT_PATH . '/config/database.php';
    } catch (Throwable $e) {
        error_log("Error al incluir database.php: " . $e->getMessage());
        die('<h1>Error del Sistema</h1><p>No se pudo conectar a la base de datos.</p>');
    }
}

// Verificar autenticación y rol
if (!function_exists('is_logged_in') || !is_logged_in()) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php');
    exit();
}

if (!function_exists('require_role')) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php');
    exit();
}

try {
    require_role('Admin');
} catch (Exception $e) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php');
    exit();
}

// Variables
 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $user_id = $_SESSION['user_id'];
 $user_role = strtolower($_SESSION['user_role'] ?? '');
 $page_title = "Diario de Clases";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para el diario
    $stmt = $db->query("
        SELECT d.*, g.nombre as grado, a.nombre as area, u.nombre as docente
        FROM diario d 
        LEFT JOIN grados g ON d.grado_id = g.id 
        LEFT JOIN areas a ON d.area_id = a.id 
        LEFT JOIN usuarios u ON d.usuario_id = u.id 
        ORDER BY d.fecha_registro DESC 
        LIMIT 50
    ");
    $diarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para los selects
    $stmt = $db->query("SELECT * FROM grados ORDER BY nombre");
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM areas ORDER BY nombre");
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos del diario
    $diario = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM diario WHERE id = ?");
        $stmt->execute([$id]);
        $diario = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $diarios = [];
    $grados = [];
    $areas = [];
    $diario = null;
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO diario (fecha_registro, fecha_entrega, usuario_id, grado_id, area_id, tema, tarea, es_visible_coordinador, es_visible_estudiante) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $_POST['fecha_registro'],
                $_POST['fecha_entrega'],
                $user_id,
                $_POST['grado_id'],
                $_POST['area_id'],
                $_POST['tema'],
                $_POST['tarea'],
                isset($_POST['es_visible_coordinador']) ? 1 : 0,
                isset($_POST['es_visible_estudiante']) ? 1 : 0
            ]);
            
            $_SESSION['success_message'] = "Diario creado correctamente";
        } elseif ($vista === 'editar' && $id) {
            // Verificar si el usuario puede editar este diario
            if ($user_role !== 'admin') {
                $stmt = $db->prepare("SELECT usuario_id FROM diario WHERE id = ?");
                $stmt->execute([$id]);
                $diario_user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$diario_user || $diario_user['usuario_id'] != $user_id) {
                    $_SESSION['error_message'] = "No tiene permisos para editar este diario";
                    header("Location: diario.php?vista=listar");
                    exit();
                }
            }
            
            $stmt = $db->prepare("UPDATE diario SET 
                fecha_registro = ?, 
                fecha_entrega = ?, 
                grado_id = ?, 
                area_id = ?, 
                tema = ?, 
                tarea = ?, 
                es_visible_coordinador = ?, 
                es_visible_estudiante = ? 
                WHERE id = ?");
            
            $stmt->execute([
                $_POST['fecha_registro'],
                $_POST['fecha_entrega'],
                $_POST['grado_id'],
                $_POST['area_id'],
                $_POST['tema'],
                $_POST['tarea'],
                isset($_POST['es_visible_coordinador']) ? 1 : 0,
                isset($_POST['es_visible_estudiante']) ? 1 : 0,
                $id
            ]);
            
            $_SESSION['success_message'] = "Diario actualizado correctamente";
        }
        
        header("Location: diario.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        // Verificar si el usuario puede eliminar este diario
        if ($user_role !== 'admin') {
            $stmt = $db->prepare("SELECT usuario_id FROM diario WHERE id = ?");
            $stmt->execute([$id]);
            $diario_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$diario_user || $diario_user['usuario_id'] != $user_id) {
                $_SESSION['error_message'] = "No tiene permisos para eliminar este diario";
                header("Location: diario.php?vista=listar");
                exit();
            }
        }
        
        $stmt = $db->prepare("DELETE FROM diario WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = "Diario eliminado correctamente";
        header("Location: diario.php?vista=listar");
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
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-dashboard {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .badge-visible { background-color: #28a745; }
        .badge-no-visible { background-color: #dc3545; }
        .table-responsive { max-height: 600px; }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-journal-whills me-2"></i>
                <strong>COLEGIO INTEGRAL DEL NORTE</strong>
            </a>
            
            <div class="d-flex align-items-center">
                <span class="text-light me-3">
                    <i class="fas fa-user me-1"></i>
                    <?php echo $user_name; ?> (<?php echo ucfirst($user_role); ?>)
                </span>
                <a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Vista Listar -->
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4><i class="fas fa-list me-2"></i>Lista de Diarios de Clase</h4>
                        <a href="diario.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nuevo Diario
                        </a>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <?php if (empty($diarios)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay diarios registrados. <a href="diario.php?vista=crear" class="alert-link">Crear el primero</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Fecha Registro</th>
                                        <th>Grado</th>
                                        <th>Área</th>
                                        <th>Docente</th>
                                        <th>Tema</th>
                                        <th>Visible Coordinador</th>
                                        <th>Visible Estudiante</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($diarios as $diario): ?>
                                    <tr>
                                        <td><?php echo $diario['id']; ?></td>
                                        <td><?php echo $diario['fecha_registro'] ? date('d/m/Y H:i', strtotime($diario['fecha_registro'])) : 'N/A'; ?></td>
                                        <td><?php echo htmlspecialchars($diario['grado'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($diario['area'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($diario['docente'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars(substr($diario['tema'] ?? 'N/A', 0, 50)); ?></td>
                                        <td>
                                            <span class="badge <?php echo $diario['es_visible_coordinador'] ? 'badge-visible' : 'badge-no-visible'; ?>">
                                                <?php echo $diario['es_visible_coordinador'] ? 'Sí' : 'No'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $diario['es_visible_estudiante'] ? 'badge-visible' : 'badge-no-visible'; ?>">
                                                <?php echo $diario['es_visible_estudiante'] ? 'Sí' : 'No'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="diario.php?vista=ver&id=<?php echo $diario['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($user_role === 'admin' || $diario['usuario_id'] == $user_id): ?>
                                                <a href="diario.php?vista=editar&id=<?php echo $diario['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="diario.php?vista=eliminar&id=<?php echo $diario['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este diario?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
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
            <div class="row mb-4">
                <div class="col-12">
                    <h4>
                        <i class="fas fa-<?php echo $vista === 'crear' ? 'plus' : 'edit'; ?> me-2"></i>
                        <?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> Diario de Clase
                    </h4>
                </div>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="grado_id" class="form-label">Grado</label>
                                <select class="form-select" id="grado_id" name="grado_id" required>
                                    <option value="">Seleccionar grado...</option>
                                    <?php foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['id']; ?>" 
                                                <?php echo ($diario['grado_id'] ?? '') == $grado['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grado['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="area_id" class="form-label">Área</label>
                                <select class="form-select" id="area_id" name="area_id" required>
                                    <option value="">Seleccionar área...</option>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo $area['id']; ?>" 
                                                <?php echo ($diario['area_id'] ?? '') == $area['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($area['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_registro" class="form-label">Fecha Registro</label>
                                <input type="datetime-local" class="form-control" id="fecha_registro" name="fecha_registro" 
                                       value="<?php echo $diario['fecha_registro'] ? date('Y-m-d\TH:i', strtotime($diario['fecha_registro'])) : ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_entrega" class="form-label">Fecha Entrega</label>
                                <input type="datetime-local" class="form-control" id="fecha_entrega" name="fecha_entrega" 
                                       value="<?php echo $diario['fecha_entrega'] ? date('Y-m-d\TH:i', strtotime($diario['fecha_entrega'])) : ''; ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="tema" class="form-label">Tema</label>
                            <input type="text" class="form-control" id="tema" name="tema" 
                                   value="<?php echo htmlspecialchars($diario['tema'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="tarea" class="form-label">Tarea</label>
                            <textarea class="form-control" id="tarea" name="tarea" rows="3"><?php echo htmlspecialchars($diario['tarea'] ?? ''); ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="es_visible_coordinador" id="visibleCoordinador" 
                                           <?php echo ($diario['es_visible_coordinador'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="visibleCoordinador">
                                        Visible para Coordinador
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="es_visible_estudiante" id="visibleEstudiante" 
                                           <?php echo ($diario['es_visible_estudiante'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="visibleEstudiante">
                                        Visible para Estudiante
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="diario.php?vista=listar" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i>
                                    Cancelar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Vista Ver -->
        <?php if ($vista === 'ver' && $id): ?>
            <?php 
            $stmt = $db->prepare("
                SELECT d.*, g.nombre as grado, a.nombre as area, u.nombre as docente
                FROM diario d 
                LEFT JOIN grados g ON d.grado_id = g.id 
                LEFT JOIN areas a ON d.area_id = a.id 
                LEFT JOIN usuarios u ON d.usuario_id = u.id 
                WHERE d.id = ?
            ");
            $stmt->execute([$id]);
            $diario = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Diario de Clase</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>ID:</strong> <?php echo $diario['id']; ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Fecha Registro:</strong> <?php echo $diario['fecha_registro'] ? date('d/m/Y H:i', strtotime($diario['fecha_registro'])) : 'N/A'; ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Grado:</strong> <?php echo htmlspecialchars($diario['grado'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Área:</strong> <?php echo htmlspecialchars($diario['area'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Docente:</strong> <?php echo htmlspecialchars($diario['docente'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Fecha Entrega:</strong> <?php echo $diario['fecha_entrega'] ? date('d/m/Y H:i', strtotime($diario['fecha_entrega'])) : 'N/A'; ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>Tema:</strong> <?php echo htmlspecialchars($diario['tema'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>Tarea:</strong> <?php echo nl2br(htmlspecialchars($diario['tarea'] ?? 'N/A')); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Visible para Coordinador:</strong> 
                            <span class="badge <?php echo $diario['es_visible_coordinador'] ? 'badge-visible' : 'badge-no-visible'; ?>">
                                <?php echo $diario['es_visible_coordinador'] ? 'Sí' : 'No'; ?>
                            </span>
                        </div>
                        <div class="col-md-6">
                            <strong>Visible para Estudiante:</strong> 
                            <span class="badge <?php echo $diario['es_visible_estudiante'] ? 'badge-visible' : 'badge-no-visible'; ?>">
                                <?php echo $diario['es_visible_estudiante'] ? 'Sí' : 'No'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <?php if ($user_role === 'admin' || $diario['usuario_id'] == $user_id): ?>
                                <a href="diario.php?vista=editar&id=<?php echo $diario['id']; ?>" class="btn btn-warning">
                                    <i class="fas fa-edit me-1"></i>
                                    Editar
                                </a>
                            <?php endif; ?>
                            <a href="diario.php?vista=listar" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>
                                Volver a la Lista
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Botón flotante para volver al dashboard -->
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle">
        <i class="fas fa-home"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>