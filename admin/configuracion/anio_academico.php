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
 $page_title = "Gestión de Años Académicos";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para los años
    $stmt = $db->query("SELECT * FROM anio ORDER BY nombre DESC");
    $anios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos del año
    $anio = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM anio WHERE id = ?");
        $stmt->execute([$id]);
        $anio = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $anios = [];
    $anio = null;
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO anio (nombre, fecha_inicio, fecha_fin, estado) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $_POST['nombre'],
                $_POST['fecha_inicio'],
                $_POST['fecha_fin'],
                $_POST['estado'] ?? 'Activo'
            ]);
            
            $_SESSION['success_message'] = "Año académico creado correctamente";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE anio SET nombre = ?, fecha_inicio = ?, fecha_fin = ?, estado = ? WHERE id = ?");
            $stmt->execute([
                $_POST['nombre'],
                $_POST['fecha_inicio'],
                $_POST['fecha_fin'],
                $_POST['estado'] ?? 'Activo',
                $id
            ]);
            
            $_SESSION['success_message'] = "Año académico actualizado correctamente";
        }
        
        header("Location: anio_academico.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        // Verificar si hay periodos asociados antes de eliminar
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM periodo WHERE anio_id = ?");
        $stmt->execute([$id]);
        $periodos_asociados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        if ($periodos_asociados > 0) {
            $_SESSION['error_message'] = "No se puede eliminar el año académico porque tiene periodos asociados. Elimine los periodos primero.";
        } else {
            $stmt = $db->prepare("DELETE FROM anio WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = "Año académico eliminado correctamente";
        }
        
        header("Location: anio_academico.php?vista=listar");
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
                <i class="fas fa-calendar-alt me-2"></i>
                <strong>Gestión de Años Académicos</strong>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Años Académicos</h4>
                        <a href="anio_academico.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nuevo Año Académico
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
                    <?php if (empty($anios)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay años académicos registrados. <a href="anio_academico.php?vista=crear" class="alert-link">Crear el primero</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Fecha Inicio</th>
                                        <th>Fecha Fin</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($anios as $anio): ?>
                                    <tr>
                                        <td><?php echo $anio['id']; ?></td>
                                        <td><?php echo htmlspecialchars($anio['nombre']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($anio['fecha_inicio'])); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($anio['fecha_fin'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $anio['estado'] === 'Activo' ? 'success' : 'danger'; ?>">
                                                <?php echo $anio['estado']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="anio_academico.php?vista=ver&id=<?php echo $anio['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="anio_academico.php?vista=editar&id=<?php echo $anio['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="anio_academico.php?vista=eliminar&id=<?php echo $anio['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este año académico?')">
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
                        <?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> Año Académico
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
                                <label for="nombre" class="form-label required-field">Nombre del Año</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($anio['nombre'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label required-field">Estado</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="Activo" <?php echo ($anio['estado'] ?? 'Activo') === 'Activo' ? 'selected' : ''; ?>>Activo</option>
                                    <option value="Inactivo" <?php echo ($anio['estado'] ?? '') === 'Inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_inicio" class="form-label required-field">Fecha de Inicio</label>
                                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                                       value="<?php echo $anio['fecha_inicio'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_fin" class="form-label required-field">Fecha de Fin</label>
                                <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" 
                                       value="<?php echo $anio['fecha_fin'] ?? ''; ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="anio_academico.php?vista=listar" class="btn btn-secondary">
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
            $stmt = $db->prepare("SELECT * FROM anio WHERE id = ?");
            $stmt->execute([$id]);
            $anio = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Detalles del Año Académico</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>ID:</strong> <?php echo $anio['id']; ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Nombre:</strong> <?php echo htmlspecialchars($anio['nombre']); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Fecha de Inicio:</strong> <?php echo date('d/m/Y', strtotime($anio['fecha_inicio'])); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Fecha de Fin:</strong> <?php echo date('d/m/Y', strtotime($anio['fecha_fin'])); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Estado:</strong> 
                            <span class="badge bg-<?php echo $anio['estado'] === 'Activo' ? 'success' : 'danger'; ?>">
                                <?php echo $anio['estado']; ?>
                            </span>
                        </div>
                        <div class="col-md-6">
                            <strong>Fecha de Creación:</strong> <?php echo date('d/m/Y H:i', strtotime($anio['created_at'])); ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <a href="anio_academico.php?vista=editar&id=<?php echo $anio['id']; ?>" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i>
                                Editar
                            </a>
                            <a href="anio_academico.php?vista=listar" class="btn btn-secondary">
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