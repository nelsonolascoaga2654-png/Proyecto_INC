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
    header('location: ' . ROOT_PATH . '/unauthorized.php');
    exit();
}

try {
    require_role('Admin');
} catch (Exception $e) {
    header('location: ' . ROOT_PATH . '/unauthorized.php');
    exit();
}

// Variables
 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $user_id = $_SESSION['user_id'];
 $user_role = strtolower($_SESSION['user_role'] ?? '');
 $page_title = "Gestión de Grupos";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Forzar a PDO a mostrar excepciones en errores de consulta
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para los grupos
    $stmt_grupos = $db->query("
        SELECT g.*, s.nombre as sede_nombre, j.nombre as jornada_nombre, gr.nombre as grado_nombre
        FROM grupos g 
        LEFT JOIN sede s ON g.sede_id = s.id 
        LEFT JOIN jornada j ON g.jornada_id = j.id 
        LEFT JOIN grados gr ON g.grado_id = gr.id 
        ORDER BY g.nombre
    ");
    $grupos = $stmt_grupos->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para las sedes
    $stmt_sedes = $db->prepare("SELECT id, nombre FROM sede ORDER BY nombre");
    $stmt_sedes->execute();
    $sedes = $stmt_sedes->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para las jornadas
    $stmt_jornadas = $db->prepare("SELECT id, nombre FROM jornada ORDER BY nombre");
    $stmt_jornadas->execute();
    $jornadas = $stmt_jornadas->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para los grados
    $stmt_grados = $db->prepare("SELECT id, nombre FROM grados ORDER BY nombre");
    $stmt_grados->execute();
    $grados = $stmt_grados->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos del grupo
    $grupo = null;
    if ($vista === 'editar' && $id) {
        $stmt_grupo = $db->prepare("SELECT * FROM grupos WHERE id = ?");
        $stmt_grupo->execute([$id]);
        $grupo = $stmt_grupo->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    // Capturar errores de PDO específicamente
    $grupos = [];
    $sedes = [];
    $jornadas = [];
    $grados = [];
    $grupo = null;
    $error_message = "Error de base de datos: " . $e->getMessage();
    error_log("Error de PDO en grupos.php: " . $e->getMessage());
} catch (Exception $e) {
    $grupos = [];
    $sedes = [];
    $jornadas = [];
    $grados = [];
    $grupo = null;
    $error_message = "Error general: " . $e->getMessage();
    error_log("Error general en grupos.php: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO grupos (nombre, sede_id, jornada_id, grado_id, capacidad) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['nombre'],
                $_POST['sede_id'],
                $_POST['jornada_id'],
                $_POST['grado_id'],
                $_POST['capacidad'] ?? 30
            ]);
            
            $_SESSION['success_message'] = "Grupo creado correctamente";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE grupos SET nombre = ?, sede_id = ?, jornada_id = ?, grado_id = ?, capacidad = ? WHERE id = ?");
            $stmt->execute([
                $_POST['nombre'],
                $_POST['sede_id'],
                $_POST['jornada_id'],
                $_POST['grado_id'],
                $_POST['capacidad'] ?? 30,
                $id
            ]);
            
            $_SESSION['success_message'] = "Grupo actualizado correctamente";
        }
        
        header("Location: grupos.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
        error_log("Error al guardar grupo: " . $e->getMessage());
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        // Verificar si hay estudiantes asociados antes de eliminar
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM estudiantes WHERE grupo_id = ?");
        $stmt->execute([$id]);
        $estudiantes_asociados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        if ($estudiantes_asociados > 0) {
            $_SESSION['error_message'] = "No se puede eliminar el grupo porque tiene estudiantes asociados. Elimine las asociaciones primero.";
        } else {
            $stmt = $db->prepare("DELETE FROM grupos WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Grupo eliminado correctamente";
        }
        
        header("Location: grupos.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al eliminar: " . $e->getMessage();
        error_log("Error al eliminar grupo: " . $e->getMessage());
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
        body { background-color: #f8f9fa; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-dashboard { position: fixed; bottom: 20px; right: 20px; z-index: 1000; }
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-label { font-weight: 600; color: #495057; }
        .required-field::after { content: " *"; color: #dc3545; }
        .debug-info {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-users me-2"></i>
                <strong>Gestión de Grupos</strong>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Grupos</h4>
                        <a href="grupos.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nuevo Grupo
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

            <!-- Información de depuración más clara -->
            <?php if ((empty($sedes) || empty($jornadas) || empty($grados)) && !isset($error_message)): ?>
                <div class="debug-info">
                    <h5><i class="fas fa-exclamation-triangle me-2"></i>Advertencia de Depuración</h5>
                    <p>Uno o más menús desplegables podrían estar vacíos porque no se encontraron datos en la base de datos.</p>
                    <ul>
                        <?php if (empty($sedes)): ?><li>No se encontraron <strong>sedes</strong>.</li><?php endif; ?>
                        <?php if (empty($jornadas)): ?><li>No se encontraron <strong>jornadas</strong>.</li><?php endif; ?>
                        <?php if (empty($grados)): ?><li>No se encontraron <strong>grados</strong>.</li><?php endif; ?>
                    </ul>
                    <p><strong>Posibles causas:</strong></p>
                    <ul>
                        <li>Las tablas <code>sede</code>, <code>jornada</code> o <code>grados</code> están vacías.</li>
                        <li>Hay un error en el nombre de una tabla en la consulta SQL.</li>
                        <li>El usuario de la base de datos no tiene permisos de lectura.</li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <?php if (empty($grupos)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay grupos registrados. <a href="grupos.php?vista=crear" class="alert-link">Crear el primero</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Sede</th>
                                        <th>Jornada</th>
                                        <th>Grado</th>
                                        <th>Capacidad</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grupos as $grupo_item): ?>
                                    <tr>
                                        <td><?php echo $grupo_item['id']; ?></td>
                                        <td><?php echo htmlspecialchars($grupo_item['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($grupo_item['sede_nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($grupo_item['jornada_nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($grupo_item['grado_nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo $grupo_item['capacidad']; ?></td>
                                        <td>
                                            <a href="grupos.php?vista=ver&id=<?php echo $grupo_item['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="grupos.php?vista=editar&id=<?php echo $grupo_item['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="grupos.php?vista=eliminar&id=<?php echo $grupo_item['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este grupo?')">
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
            <div class="row mb-4">
                <div class="col-12">
                    <h4>
                        <i class="fas fa-<?php echo $vista === 'crear' ? 'plus' : 'edit'; ?> me-2"></i>
                        <?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> Grupo
                    </h4>
                </div>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error:</strong> <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label required-field">Nombre del Grupo</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($grupo['nombre'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="capacidad" class="form-label required-field">Capacidad</label>
                                <input type="number" class="form-control" id="capacidad" name="capacidad" 
                                       value="<?php echo $grupo['capacidad'] ?? 30; ?>" min="1" max="100" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="sede_id" class="form-label required-field">Sede</label>
                                <select class="form-select" id="sede_id" name="sede_id" required>
                                    <option value="">Seleccionar sede...</option>
                                    <?php if (!empty($sedes)): ?>
                                        <?php foreach ($sedes as $sede): ?>
                                            <option value="<?php echo $sede['id']; ?>" 
                                                    <?php echo ($grupo['sede_id'] ?? '') == $sede['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($sede['nombre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No hay sedes disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="jornada_id" class="form-label required-field">Jornada</label>
                                <select class="form-select" id="jornada_id" name="jornada_id" required>
                                    <option value="">Seleccionar jornada...</option>
                                    <?php if (!empty($jornadas)): ?>
                                        <?php foreach ($jornadas as $jornada): ?>
                                            <option value="<?php echo $jornada['id']; ?>" 
                                                    <?php echo ($grupo['jornada_id'] ?? '') == $jornada['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($jornada['nombre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No hay jornadas disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="grado_id" class="form-label required-field">Grado</label>
                                <select class="form-select" id="grado_id" name="grado_id" required>
                                    <option value="">Seleccionar grado...</option>
                                    <?php if (!empty($grados)): ?>
                                        <?php foreach ($grados as $grado): ?>
                                            <option value="<?php echo $grado['id']; ?>" 
                                                    <?php echo ($grupo['grado_id'] ?? '') == $grado['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($grado['nombre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No hay grados disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="grupos.php?vista=listar" class="btn btn-secondary">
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
            $stmt_grupo_ver = $db->prepare("
                SELECT g.*, s.nombre as sede_nombre, j.nombre as jornada_nombre, gr.nombre as grado_nombre
                FROM grupos g 
                LEFT JOIN sede s ON g.sede_id = s.id 
                LEFT JOIN jornada j ON g.jornada_id = j.id 
                LEFT JOIN grados gr ON g.grado_id = gr.id 
                WHERE g.id = ?
            ");
            $stmt_grupo_ver->execute([$id]);
            $grupo_ver = $stmt_grupo_ver->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Detalles del Grupo</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <?php if ($grupo_ver): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>ID:</strong> <?php echo $grupo_ver['id']; ?></div>
                            <div class="col-md-6"><strong>Nombre:</strong> <?php echo htmlspecialchars($grupo_ver['nombre']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Sede:</strong> <?php echo htmlspecialchars($grupo_ver['sede_nombre'] ?? 'N/A'); ?></div>
                            <div class="col-md-6"><strong>Jornada:</strong> <?php echo htmlspecialchars($grupo_ver['jornada_nombre'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Grado:</strong> <?php echo htmlspecialchars($grupo_ver['grado_nombre'] ?? 'N/A'); ?></div>
                            <div class="col-md-6"><strong>Capacidad:</strong> <?php echo $grupo_ver['capacidad']; ?></div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <a href="grupos.php?vista=editar&id=<?php echo $grupo_ver['id']; ?>" class="btn btn-warning">
                                    <i class="fas fa-edit me-1"></i>
                                    Editar
                                </a>
                                <a href="grupos.php?vista=listar" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>
                                    Volver a la Lista
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">No se encontró el grupo solicitado.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Botón flotante para volver al dashboard -->
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle" title="Dashboard">
        <i class="fas fa-home"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>