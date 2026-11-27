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
 $page_title = "Gestión de Ciudades";

// Inicializar variables para evitar errores
 $ciudades = [];
 $departamentos = [];
 $ciudad = null;
 $error_message = '';

// Conexión a base de datos y obtención de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // --- LÓGICA DE PROCESAMIENTO (POST/GET) ---

    // Procesar formulario de creación/edición
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if ($vista === 'crear') {
                $stmt = $db->prepare("INSERT INTO ciudad (nombre, departamento_id) VALUES (?, ?)");
                $stmt->execute([$_POST['nombre'], $_POST['departamento_id']]);
                $_SESSION['success_message'] = "Ciudad creada correctamente";
            } elseif ($vista === 'editar' && $id) {
                $stmt = $db->prepare("UPDATE ciudad SET nombre = ?, departamento_id = ? WHERE id = ?");
                $stmt->execute([$_POST['nombre'], $_POST['departamento_id'], $id]);
                $_SESSION['success_message'] = "Ciudad actualizada correctamente";
            }
            header("Location: ciudades.php?vista=listar");
            exit();
        } catch (Exception $e) {
            $error_message = "Error al guardar: " . $e->getMessage();
        }
    }

    // Procesar eliminación
    if ($vista === 'eliminar' && $id) {
        try {
            // Verificar si hay estudiantes asociados antes de eliminar
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM estudiantes WHERE ciudad_id = ?");
            $stmt->execute([$id]);
            $estudiantes_asociados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Verificar si hay colegios asociados
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM colegio WHERE ciudad_id = ?");
            $stmt->execute([$id]);
            $colegios_asociados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            if ($estudiantes_asociados > 0 || $colegios_asociados > 0) {
                $_SESSION['error_message'] = "No se puede eliminar la ciudad porque tiene estudiantes o colegios asociados. Elimine las asociaciones primero.";
            } else {
                $stmt = $db->prepare("DELETE FROM ciudad WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['success_message'] = "Ciudad eliminada correctamente";
            }
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error al eliminar: " . $e->getMessage();
        }
        header("Location: ciudades.php?vista=listar");
        exit();
    }
    
    // --- OBTENCIÓN DE DATOS PARA LAS VISTAS ---

    // Obtener lista de departamentos para el select del formulario y el filtro
    $stmt = $db->query("SELECT id, nombre FROM departamento ORDER BY nombre");
    if ($stmt) {
        $departamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        throw new Exception("No se pudieron cargar los departamentos.");
    }

    // Obtener lista de ciudades con el nombre del departamento, aplicando el filtro si existe
    $sql_ciudades = "
        SELECT c.id, c.nombre, c.departamento_id, d.nombre as departamento_nombre
        FROM ciudad c 
        LEFT JOIN departamento d ON c.departamento_id = d.id
    ";
    $params = [];

    // *** INICIO DE LA LÓGICA DEL FILTRO ***
    $departamento_filtro = $_GET['departamento_filtro'] ?? null;
    if (!empty($departamento_filtro) && is_numeric($departamento_filtro)) {
        $sql_ciudades .= " WHERE c.departamento_id = ?";
        $params[] = $departamento_filtro;
    }
    // *** FIN DE LA LÓGICA DEL FILTRO ***

    $sql_ciudades .= " ORDER BY c.nombre";

    $stmt = $db->prepare($sql_ciudades);
    $stmt->execute($params);
    if ($stmt) {
        $ciudades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        throw new Exception("No se pudieron cargar las ciudades.");
    }
    
    // Si estamos editando o viendo, obtener los datos de la ciudad específica
    if (($vista === 'editar' || $vista === 'ver') && $id) {
        $stmt = $db->prepare("SELECT * FROM ciudad WHERE id = ?");
        $stmt->execute([$id]);
        $ciudad = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ciudad) {
            $_SESSION['error_message'] = "Ciudad no encontrada.";
            header("Location: ciudades.php?vista=listar");
            exit();
        }
    }
    
} catch (Exception $e) {
    // Si hay un error grave de conexión o consulta, lo mostramos
    $error_message = "Error de base de datos: " . $e->getMessage();
    error_log("Error en ciudades.php: " . $e->getMessage());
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
                <i class="fas fa-city me-2"></i>
                <strong>Gestión de Ciudades</strong>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Ciudades</h4>
                        <a href="ciudades.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nueva Ciudad
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Mensajes de Éxito o Error -->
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

            <?php if ($error_message): // Mostrar error de conexión grave ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- *** INICIO DEL FORMULARIO DE FILTRO *** -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="ciudades.php" class="row g-3 align-items-end">
                        <input type="hidden" name="vista" value="listar">
                        <div class="col-md-4">
                            <label for="departamento_filtro" class="form-label">Filtrar por Departamento</label>
                            <select class="form-select" id="departamento_filtro" name="departamento_filtro" onchange="this.form.submit()">
                                <option value="">Todos los Departamentos</option>
                                <?php foreach ($departamentos as $departamento): ?>
                                    <option value="<?php echo $departamento['id']; ?>" 
                                            <?php echo (isset($departamento_filtro) && $departamento_filtro == $departamento['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($departamento['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
            </div>
            <!-- *** FIN DEL FORMULARIO DE FILTRO *** -->
            
            <div class="card">
                <div class="card-body">
                    <?php if (empty($ciudades)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No se encontraron ciudades para el filtro seleccionado. <a href="ciudades.php?vista=listar" class="alert-link">Ver todas</a> o <a href="ciudades.php?vista=crear" class="alert-link">crear una nueva</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Departamento</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ciudades as $ciudad_item): ?>
                                    <tr>
                                        <td><?php echo $ciudad_item['id']; ?></td>
                                        <td><?php echo htmlspecialchars($ciudad_item['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($ciudad_item['departamento_nombre'] ?? 'Sin Departamento'); ?></td>
                                        <td class="text-center">
                                            <a href="ciudades.php?vista=ver&id=<?php echo $ciudad_item['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver"><i class="fas fa-eye"></i></a>
                                            <a href="ciudades.php?vista=editar&id=<?php echo $ciudad_item['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                            <a href="ciudades.php?vista=eliminar&id=<?php echo $ciudad_item['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar esta ciudad?')"><i class="fas fa-trash"></i></a>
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
                    <h4><i class="fas fa-<?php echo $vista === 'crear' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $vista === 'crear' ? 'Nueva' : 'Editar'; ?> Ciudad</h4>
                </div>
            </div>
            
            <?php if ($error_message): ?>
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
                                <label for="nombre" class="form-label required-field">Nombre de la Ciudad</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($ciudad['nombre'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="departamento_id" class="form-label required-field">Departamento</label>
                                <select class="form-select" id="departamento_id" name="departamento_id" required>
                                    <option value="">Seleccionar departamento...</option>
                                    <?php foreach ($departamentos as $departamento): ?>
                                        <option value="<?php echo $departamento['id']; ?>" 
                                                <?php echo (isset($ciudad['departamento_id']) && $ciudad['departamento_id'] == $departamento['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($departamento['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i><?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="ciudades.php?vista=listar" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i>Cancelar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Vista Ver -->
        <?php if ($vista === 'ver' && $ciudad): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Detalles de la Ciudad</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>ID:</strong> <?php echo $ciudad['id']; ?></div>
                        <div class="col-md-6"><strong>Nombre:</strong> <?php echo htmlspecialchars($ciudad['nombre']); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>ID Departamento:</strong> <?php echo $ciudad['departamento_id']; ?></div>
                        <div class="col-md-6"><strong>Departamento:</strong> <?php echo htmlspecialchars($ciudad['departamento_nombre'] ?? 'N/A'); ?></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <a href="ciudades.php?vista=editar&id=<?php echo $ciudad['id']; ?>" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i>Editar
                            </a>
                            <a href="ciudades.php?vista=listar" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>Volver a la Lista
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Botón flotante para volver al dashboard -->
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle" title="Ir al Dashboard">
        <i class="fas fa-home"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>