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
 $page_title = "Gestión de Sedes";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para las sedes
    $stmt = $db->query("
        SELECT s.*, j.nombre as jornada_nombre
        FROM sede s 
        LEFT JOIN jornada j ON s.jornada_id = j.id 
        ORDER BY s.nombre
    ");
    $sedes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para las jornadas de forma más robusta
    $stmt_jornadas = $db->prepare("SELECT id, nombre FROM jornada ORDER BY nombre");
    $stmt_jornadas->execute();
    $jornadas = $stmt_jornadas->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos de la sede
    $sede = null;
    if ($vista === 'editar' && $id) {
        $stmt_sede = $db->prepare("SELECT * FROM sede WHERE id = ?");
        $stmt_sede->execute([$id]);
        $sede = $stmt_sede->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $sedes = [];
    $jornadas = [];
    $sede = null;
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO sede (codigo, nombre, jornada_id, direccion, telefono) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['codigo'],
                $_POST['nombre'],
                $_POST['jornada_id'],
                $_POST['direccion'],
                $_POST['telefono']
            ]);
            
            $_SESSION['success_message'] = "Sede creada correctamente";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE sede SET codigo = ?, nombre = ?, jornada_id = ?, direccion = ?, telefono = ? WHERE id = ?");
            $stmt->execute([
                $_POST['codigo'],
                $_POST['nombre'],
                $_POST['jornada_id'],
                $_POST['direccion'],
                $_POST['telefono'],
                $id
            ]);
            
            $_SESSION['success_message'] = "Sede actualizada correctamente";
        }
        
        header("Location: sedes.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
        error_log("Error al guardar: " . $e->getMessage());
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        // Verificar si hay grupos asociados a esta sede
        $stmt_check = $db->prepare("SELECT COUNT(*) as count FROM grupos WHERE sede_id = ?");
        $stmt_check->execute([$id]);
        $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['error_message'] = "No se puede eliminar esta sede porque hay grupos asociados a ella.";
        } else {
            $stmt = $db->prepare("DELETE FROM sede WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Sede eliminada correctamente";
        }
        
        header("Location: sedes.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al eliminar: " . $e->getMessage();
        error_log("Error al eliminar: " . $e->getMessage());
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
        .table-responsive { max-height: 600px; }
        .debug-info {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .form-label { font-weight: 600; color: #495057; }
        .required-field::after { content: " *"; color: #dc3545; }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-building me-2"></i>
                <strong>Gestión de Sedes</strong>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Sedes</h4>
                        <a href="sedes.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nueva Sede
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
            
            <!-- Información de depuración más clara -->
            <?php if (empty($jornadas) && !isset($error_message)): ?>
                <div class="debug-info">
                    <h5><i class="fas fa-exclamation-triangle me-2"></i>Advertencia de Depuración</h5>
                    <p>No se encontraron <strong>jornadas</strong> en la base de datos. El menú desplegable de jornada aparecerá vacío.</p>
                    <p><strong>Posibles causas:</strong></p>
                    <ul>
                        <li>La tabla <code>jornada</code> está vacía.</li>
                        <li>Hay un error en la consulta a la base de datos (revisa el mensaje de error si hay uno).</li>
                        <li>El usuario de la base de datos no tiene permisos de lectura sobre la tabla <code>jornada</code>.</li>
                    </ul>
                    <hr>
                    <p class="mb-0"><small>Verifica que la tabla <code>jornada</code> exista y contenga registros como ('Mañana', 'Tarde').</small></p>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <?php if (empty($sedes)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay sedes registradas. <a href="sedes.php?vista=crear" class="alert-link">Crear la primera</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Código</th>
                                        <th>Nombre</th>
                                        <th>Jornada</th>
                                        <th>Dirección</th>
                                        <th>Teléfono</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sedes as $sede_item): ?>
                                    <tr>
                                        <td><?php echo $sede_item['id']; ?></td>
                                        <td><?php echo htmlspecialchars($sede_item['codigo']); ?></td>
                                        <td><?php echo htmlspecialchars($sede_item['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($sede_item['jornada_nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($sede_item['direccion'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($sede_item['telefono'] ?? 'N/A'); ?></td>
                                        <td>
                                            <a href="sedes.php?vista=ver&id=<?php echo $sede_item['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="sedes.php?vista=editar&id=<?php echo $sede_item['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="sedes.php?vista=eliminar&id=<?php echo $sede_item['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar esta sede?')">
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
                        <?php echo $vista === 'crear' ? 'Nueva' : 'Editar'; ?> Sede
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
                                <label for="codigo" class="form-label required-field">Código</label>
                                <input type="text" class="form-control" id="codigo" name="codigo" 
                                       value="<?php echo htmlspecialchars($sede['codigo'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label required-field">Nombre de la Sede</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($sede['nombre'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="jornada_id" class="form-label required-field">Jornada</label>
                                <select class="form-select" id="jornada_id" name="jornada_id" required>
                                    <option value="">Seleccionar jornada...</option>
                                    <?php if (!empty($jornadas)): ?>
                                        <?php foreach ($jornadas as $jornada): ?>
                                            <option value="<?php echo $jornada['id']; ?>" 
                                                    <?php echo ($sede['jornada_id'] ?? '') == $jornada['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($jornada['nombre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No hay jornadas disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="telefono" class="form-label">Teléfono</label>
                                <input type="text" class="form-control" id="telefono" name="telefono" 
                                       value="<?php echo htmlspecialchars($sede['telefono'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="direccion" class="form-label">Dirección</label>
                                <textarea class="form-control" id="direccion" name="direccion" rows="2"><?php echo htmlspecialchars($sede['direccion'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="sedes.php?vista=listar" class="btn btn-secondary">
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
            $stmt_sede_ver = $db->prepare("
                SELECT s.*, j.nombre as jornada_nombre
                FROM sede s 
                LEFT JOIN jornada j ON s.jornada_id = j.id 
                WHERE s.id = ?
            ");
            $stmt_sede_ver->execute([$id]);
            $sede_ver = $stmt_sede_ver->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Detalles de la Sede</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <?php if ($sede_ver): ?>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>ID:</strong> <?php echo $sede_ver['id']; ?></div>
                            <div class="col-md-6"><strong>Código:</strong> <?php echo htmlspecialchars($sede_ver['codigo']); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Nombre:</strong> <?php echo htmlspecialchars($sede_ver['nombre']); ?></div>
                            <div class="col-md-6"><strong>Jornada:</strong> <?php echo htmlspecialchars($sede_ver['jornada_nombre'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6"><strong>Dirección:</strong> <?php echo htmlspecialchars($sede_ver['direccion'] ?? 'N/A'); ?></div>
                            <div class="col-md-6"><strong>Teléfono:</strong> <?php echo htmlspecialchars($sede_ver['telefono'] ?? 'N/A'); ?></div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <a href="sedes.php?vista=editar&id=<?php echo $sede_ver['id']; ?>" class="btn btn-warning">
                                    <i class="fas fa-edit me-1"></i> Editar
                                </a>
                                <a href="sedes.php?vista=listar" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Volver a la Lista
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">No se encontró la sede solicitada.</div>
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