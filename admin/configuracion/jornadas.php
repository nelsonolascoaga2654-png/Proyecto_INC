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
 $page_title = "Gestión de Jornadas";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para las jornadas
    $stmt = $db->query("SELECT * FROM jornada ORDER BY nombre");
    $jornadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos de la jornada
    $jornada = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM jornada WHERE id = ?");
        $stmt->execute([$id]);
        $jornada = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $jornadas = [];
    $jornada = null;
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO jornada (nombre) VALUES (?)");
            $stmt->execute([$_POST['nombre']]);
            
            $_SESSION['success_message'] = "Jornada creada correctamente";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE jornada SET nombre = ? WHERE id = ?");
            $stmt->execute([$_POST['nombre'], $id]);
            
            $_SESSION['success_message'] = "Jornada actualizada correctamente";
        }
        
        header("Location: jornadas.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        // Verificar si hay grupos asociados antes de eliminar
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM grupos WHERE jornada_id = ?");
        $stmt->execute([$id]);
        $grupos_asociados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        if ($grupos_asociados > 0) {
            $_SESSION['error_message'] = "No se puede eliminar la jornada porque tiene grupos asociados. Elimine las asociaciones primero.";
        } else {
            $stmt = $db->prepare("DELETE FROM jornada WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Jornada eliminada correctamente";
        }
        
        header("Location: jornadas.php?vista=listar");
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
        body { background-color: #f8f9fa; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-dashboard { position: fixed; bottom: 20px; right: 20px; z-index: 1000; }
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-label { font-weight: 600; color: #495057; }
        .required-field::after { content: " *"; color: #dc3545; }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-clock me-2"></i>
                <strong>Gestión de Jornadas</strong>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Jornadas</h4>
                        <a href="jornadas.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nueva Jornada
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
            
            <div class="card">
                <div class="card-body">
                    <?php if (empty($jornadas)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay jornadas registradas. <a href="jornadas.php?vista=crear" class="alert-link">Crear la primera</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($jornadas as $jornada): ?>
                                    <tr>
                                        <td><?php echo $jornada['id']; ?></td>
                                        <td><?php echo htmlspecialchars($jornada['nombre']); ?></td>
                                        <td>
                                            <a href="jornadas.php?vista=ver&id=<?php echo $jornada['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="jornadas.php?vista=editar&id=<?php echo $jornada['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="jornadas.php?vista=eliminar&id=<?php echo $jornada['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar esta jornada?')">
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
                        <?php echo $vista === 'crear' ? 'Nueva' : 'Editar'; ?> Jornada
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
                                <label for="nombre" class="form-label required-field">Nombre de la Jornada</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($jornada['nombre'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="jornadas.php?vista=listar" class="btn btn-secondary">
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
            $stmt = $db->prepare("SELECT * FROM jornada WHERE id = ?");
            $stmt->execute([$id]);
            $jornada = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Detalles de la Jornada</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>ID:</strong> <?php echo $jornada['id']; ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Nombre:</strong> <?php echo htmlspecialchars($jornada['nombre']); ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <a href="jornadas.php?vista=editar&id=<?php echo $jornada['id']; ?>" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i>
                                Editar
                            </a>
                            <a href="jornadas.php?vista=listar" class="btn btn-secondary">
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