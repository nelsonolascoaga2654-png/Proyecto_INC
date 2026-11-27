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
    header('location: ' . ROOT_PATH . '/403.php');  // CORREGIDO: unauthorized.php -> 403.php
    exit();
}

try {
    require_role('Admin');
} catch (Exception $e) {
    header('location: ' . ROOT_PATH . '/403.php');  // CORREGIDO: unauthorized.php -> 403.php
    exit();
}

// Variables
 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $user_id = $_SESSION['user_id'];
 $user_role = strtolower($_SESSION['user_role'] ?? '');
 $page_title = "Gestión de Usuarios";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para los usuarios con el nombre del rol
    $stmt_usuarios = $db->query("
        SELECT u.id, u.nombre, u.apellido, u.usuario, u.email, u.status, r.nombre as rol_nombre 
        FROM usuarios u
        LEFT JOIN rol r ON u.rol_id = r.id
        ORDER BY u.nombre
    ");
    $usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para los roles
    $stmt_roles = $db->prepare("SELECT id, nombre FROM rol ORDER BY nombre");
    $stmt_roles->execute();
    $roles = $stmt_roles->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos del usuario
    $usuario = null;
    if ($vista === 'editar' && $id) {
        $stmt_usuario = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt_usuario->execute([$id]);
        $usuario = $stmt_usuario->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $usuarios = [];
    $roles = [];
    $usuario = null;
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nombre = $_POST['nombre'];
        $apellido = $_POST['apellido'];
        $usuario = $_POST['usuario'];
        $email = $_POST['email'];
        $rol_id = $_POST['rol_id'];
        $status = $_POST['status'] ?? 'Activo';
        $password = $_POST['password'] ?? '';

        if ($vista === 'crear') {
            // Crear usuario: la contraseña es obligatoria
            if (empty($password)) {
                throw new Exception("La contraseña es obligatoria para crear un nuevo usuario.");
            }
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("INSERT INTO usuarios (nombre, apellido, usuario, password, email, rol_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $apellido, $usuario, $password_hash, $email, $rol_id, $status]);
            
            $_SESSION['success_message'] = "Usuario creado correctamente";
        } elseif ($vista === 'editar' && $id) {
            // Editar usuario: la contraseña es opcional
            if (!empty($password)) {
                // Si se proporciona una nueva contraseña, actualizarla
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, usuario = ?, password = ?, email = ?, rol_id = ?, status = ? WHERE id = ?");
                $stmt->execute([$nombre, $apellido, $usuario, $password_hash, $email, $rol_id, $status, $id]);
            } else {
                // Si no, actualizar los demás campos
                $stmt = $db->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, usuario = ?, email = ?, rol_id = ?, status = ? WHERE id = ?");
                $stmt->execute([$nombre, $apellido, $usuario, $email, $rol_id, $status, $id]);
            }
            
            $_SESSION['success_message'] = "Usuario actualizado correctamente";
        }
        
        header("Location: usuarios.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
        error_log("Error al guardar usuario: " . $e->getMessage());
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        // No permitir eliminar al usuario logueado
        if ($id == $_SESSION['user_id']) {
            throw new Exception("No puedes eliminar tu propio usuario.");
        }

        $stmt = $db->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = "Usuario eliminado correctamente";
        header("Location: usuarios.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al eliminar: " . $e->getMessage();
        error_log("Error al eliminar usuario: " . $e->getMessage());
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
                <i class="fas fa-users-cog me-2"></i>
                <strong>Gestión de Usuarios</strong>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Usuarios</h4>
                        <a href="usuarios.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nuevo Usuario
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
            <?php if (empty($roles) && !isset($error_message)): ?>
                <div class="debug-info">
                    <h5><i class="fas fa-exclamation-triangle me-2"></i>Advertencia de Depuración</h5>
                    <p>No se encontraron <strong>roles</strong> en la base de datos. El menú desplegable de roles aparecerá vacío.</p>
                    <p><strong>Posibles causas:</strong></p>
                    <ul>
                        <li>La tabla <code>rol</code> está vacía.</li>
                        <li>Hay un error en el nombre de la tabla en la consulta SQL (debe ser <code>rol</code> en singular).</li>
                        <li>El usuario de la base de datos no tiene permisos de lectura sobre la tabla <code>rol</code>.</li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <?php if (empty($usuarios)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay usuarios registrados. <a href="usuarios.php?vista=crear" class="alert-link">Crear el primero</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Usuario</th>
                                        <th>Email</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($usuarios as $usuario_item): ?>
                                    <tr>
                                        <td><?php echo $usuario_item['id']; ?></td>
                                        <td><?php echo htmlspecialchars($usuario_item['nombre'] . ' ' . $usuario_item['apellido']); ?></td>
                                        <td><?php echo htmlspecialchars($usuario_item['usuario']); ?></td>
                                        <td><?php echo htmlspecialchars($usuario_item['email']); ?></td>
                                        <td><?php echo htmlspecialchars($usuario_item['rol_nombre'] ?? 'N/A'); ?></td>
                                        <td><span class="badge bg-<?php echo $usuario_item['status'] === 'Activo' ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars($usuario_item['status']); ?></span></td>
                                        <td>
                                            <a href="usuarios.php?vista=editar&id=<?php echo $usuario_item['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($usuario_item['id'] != $_SESSION['user_id']): ?>
                                                <a href="usuarios.php?vista=eliminar&id=<?php echo $usuario_item['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este usuario?')">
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
                        <?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> Usuario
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
                                <label for="nombre" class="form-label required-field">Nombre</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($usuario['nombre'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apellido" class="form-label required-field">Apellido</label>
                                <input type="text" class="form-control" id="apellido" name="apellido" 
                                       value="<?php echo htmlspecialchars($usuario['apellido'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="usuario" class="form-label required-field">Nombre de Usuario</label>
                                <input type="text" class="form-control" id="usuario" name="usuario" 
                                       value="<?php echo htmlspecialchars($usuario['usuario'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label required-field">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($usuario['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="rol_id" class="form-label required-field">Rol</label>
                                <select class="form-select" id="rol_id" name="rol_id" required>
                                    <option value="">Seleccionar rol...</option>
                                    <?php if (!empty($roles)): ?>
                                        <?php foreach ($roles as $rol): ?>
                                            <option value="<?php echo $rol['id']; ?>" 
                                                    <?php echo ($usuario['rol_id'] ?? '') == $rol['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($rol['nombre']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No hay roles disponibles</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label required-field">Estado</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="Activo" <?php echo ($usuario['status'] ?? 'Activo') === 'Activo' ? 'selected' : ''; ?>>Activo</option>
                                    <option value="Inactivo" <?php echo ($usuario['status'] ?? '') === 'Inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="password" class="form-label <?php echo $vista === 'crear' ? 'required-field' : ''; ?>">Contraseña <?php echo $vista === 'editar' ? '(Dejar en blanco para mantener la actual)' : ''; ?></label>
                                <input type="password" class="form-control" id="password" name="password" <?php echo $vista === 'crear' ? 'required' : ''; ?>>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="usuarios.php?vista=listar" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i>
                                    Cancelar
                                </a>
                            </div>
                        </div>
                    </form>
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