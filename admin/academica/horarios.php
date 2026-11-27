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
 $page_title = "Horarios Académicos";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para los horarios
    $stmt = $db->query("
        SELECT h.*, g.nombre as grado, a.nombre as area, u.nombre as docente, s.nombre as salon
        FROM horarios h 
        LEFT JOIN carga c ON h.carga_id = c.id
        LEFT JOIN grados g ON c.grado_id = g.id 
        LEFT JOIN areas a ON c.area_id = a.id 
        LEFT JOIN usuarios u ON c.usuario_id = u.id 
        LEFT JOIN salon s ON h.salon_id = s.id
        ORDER BY h.dia_semana, h.hora_inicio
    ");
    $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para los selects
    $stmt = $db->query("
        SELECT c.id, g.nombre as grado, a.nombre as area, u.nombre as docente
        FROM carga c
        LEFT JOIN grados g ON c.grado_id = g.id 
        LEFT JOIN areas a ON c.area_id = a.id 
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        ORDER BY g.nombre, a.nombre
    ");
    $cargas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM salon ORDER BY nombre");
    $salones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos del horario
    $horario = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM horarios WHERE id = ?");
        $stmt->execute([$id]);
        $horario = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $horarios = [];
    $cargas = [];
    $salones = [];
    $horario = null;
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO horarios (carga_id, dia_semana, hora_inicio, hora_fin, salon_id) 
                                 VALUES (?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $_POST['carga_id'],
                $_POST['dia_semana'],
                $_POST['hora_inicio'],
                $_POST['hora_fin'],
                $_POST['salon_id'] ?? null
            ]);
            
            $_SESSION['success_message'] = "Horario creado correctamente";
        } elseif ($vista === 'editar' && $id) {
            // Verificar si el usuario puede editar este horario
            if ($user_role !== 'admin') {
                $stmt = $db->prepare("
                    SELECT c.usuario_id 
                    FROM horarios h 
                    LEFT JOIN carga c ON h.carga_id = c.id 
                    WHERE h.id = ?
                ");
                $stmt->execute([$id]);
                $horario_user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$horario_user || $horario_user['usuario_id'] != $user_id) {
                    $_SESSION['error_message'] = "No tiene permisos para editar este horario";
                    header("Location: horarios.php?vista=listar");
                    exit();
                }
            }
            
            $stmt = $db->prepare("UPDATE horarios SET 
                carga_id = ?, 
                dia_semana = ?, 
                hora_inicio = ?, 
                hora_fin = ?, 
                salon_id = ? 
                WHERE id = ?");
            
            $stmt->execute([
                $_POST['carga_id'],
                $_POST['dia_semana'],
                $_POST['hora_inicio'],
                $_POST['hora_fin'],
                $_POST['salon_id'] ?? null,
                $id
            ]);
            
            $_SESSION['success_message'] = "Horario actualizado correctamente";
        }
        
        header("Location: horarios.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        // Verificar si el usuario puede eliminar este horario
        if ($user_role !== 'admin') {
            $stmt = $db->prepare("
                SELECT c.usuario_id 
                FROM horarios h 
                LEFT JOIN carga c ON h.carga_id = c.id 
                WHERE h.id = ?
            ");
            $stmt->execute([$id]);
            $horario_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$horario_user || $horario_user['usuario_id'] != $user_id) {
                $_SESSION['error_message'] = "No tiene permisos para eliminar este horario";
                header("Location: horarios.php?vista=listar");
                exit();
            }
        }
        
        $stmt = $db->prepare("DELETE FROM horarios WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = "Horario eliminado correctamente";
        header("Location: horarios.php?vista=listar");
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
        .table-responsive { max-height: 600px; }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-clock me-2"></i>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Horarios Académicos</h4>
                        <a href="horarios.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Nuevo Horario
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
                    <?php if (empty($horarios)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay horarios registrados. <a href="horarios.php?vista=crear" class="alert-link">Crear el primero</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Día Semana</th>
                                        <th>Hora Inicio</th>
                                        <th>Hora Fin</th>
                                        <th>Grado</th>
                                        <th>Área</th>
                                        <th>Docente</th>
                                        <th>Salón</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($horarios as $horario): ?>
                                    <tr>
                                        <td><?php echo $horario['id']; ?></td>
                                        <td><?php echo htmlspecialchars($horario['dia_semana'] ?? 'N/A'); ?></td>
                                        <td><?php echo $horario['hora_inicio'] ?? 'N/A'; ?></td>
                                        <td><?php echo $horario['hora_fin'] ?? 'N/A'; ?></td>
                                        <td><?php echo htmlspecialchars($horario['grado'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($horario['area'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($horario['docente'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($horario['salon'] ?? 'N/A'); ?></td>
                                        <td>
                                            <a href="horarios.php?vista=ver&id=<?php echo $horario['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($user_role === 'admin' || $horario['usuario_id'] == $user_id): ?>
                                                <a href="horarios.php?vista=editar&id=<?php echo $horario['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="horarios.php?vista=eliminar&id=<?php echo $horario['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este horario?')">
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
                        <?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> Horario Académico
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
                                <label for="carga_id" class="form-label">Carga Académica</label>
                                <select class="form-select" id="carga_id" name="carga_id" required>
                                    <option value="">Seleccionar carga académica...</option>
                                    <?php foreach ($cargas as $carga): ?>
                                        <option value="<?php echo $carga['id']; ?>" 
                                                <?php echo ($horario['carga_id'] ?? '') == $carga['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($carga['grado'] . ' - ' . $carga['area'] . ' - ' . $carga['docente']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="dia_semana" class="form-label">Día Semana</label>
                                <select class="form-select" id="dia_semana" name="dia_semana" required>
                                    <option value="">Seleccionar día...</option>
                                    <option value="Lunes" <?php echo ($horario['dia_semana'] ?? '') === 'Lunes' ? 'selected' : ''; ?>>Lunes</option>
                                    <option value="Martes" <?php echo ($horario['dia_semana'] ?? '') === 'Martes' ? 'selected' : ''; ?>>Martes</option>
                                    <option value="Miércoles" <?php echo ($horario['dia_semana'] ?? '') === 'Miércoles' ? 'selected' : ''; ?>>Miércoles</option>
                                    <option value="Jueves" <?php echo ($horario['dia_semana'] ?? '') === 'Jueves' ? 'selected' : ''; ?>>Jueves</option>
                                    <option value="Viernes" <?php echo ($horario['dia_semana'] ?? '') === 'Viernes' ? 'selected' : ''; ?>>Viernes</option>
                                    <option value="Sábado" <?php echo ($horario['dia_semana'] ?? '') === 'Sábado' ? 'selected' : ''; ?>>Sábado</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="hora_inicio" class="form-label">Hora Inicio</label>
                                <input type="time" class="form-control" id="hora_inicio" name="hora_inicio" 
                                       value="<?php echo htmlspecialchars($horario['hora_inicio'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="hora_fin" class="form-label">Hora Fin</label>
                                <input type="time" class="form-control" id="hora_fin" name="hora_fin" 
                                       value="<?php echo htmlspecialchars($horario['hora_fin'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="salon_id" class="form-label">Salón</label>
                            <select class="form-select" id="salon_id" name="salon_id">
                                <option value="">Seleccionar salón...</option>
                                <?php foreach ($salones as $salon): ?>
                                    <option value="<?php echo $salon['id']; ?>" 
                                            <?php echo ($horario['salon_id'] ?? '') == $salon['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($salon['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="horarios.php?vista=listar" class="btn btn-secondary">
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
                SELECT h.*, g.nombre as grado, a.nombre as area, u.nombre as docente, s.nombre as salon
                FROM horarios h 
                LEFT JOIN carga c ON h.carga_id = c.id
                LEFT JOIN grados g ON c.grado_id = g.id 
                LEFT JOIN areas a ON c.area_id = a.id 
                LEFT JOIN usuarios u ON c.usuario_id = u.id 
                LEFT JOIN salon s ON h.salon_id = s.id
                WHERE h.id = ?
            ");
            $stmt->execute([$id]);
            $horario = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Horario Académico</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>ID:</strong> <?php echo $horario['id']; ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Día Semana:</strong> <?php echo htmlspecialchars($horario['dia_semana'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Hora Inicio:</strong> <?php echo $horario['hora_inicio'] ?? 'N/A'; ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Hora Fin:</strong> <?php echo $horario['hora_fin'] ?? 'N/A'; ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Grado:</strong> <?php echo htmlspecialchars($horario['grado'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Área:</strong> <?php echo htmlspecialchars($horario['area'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Docente:</strong> <?php echo htmlspecialchars($horario['docente'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Salón:</strong> <?php echo htmlspecialchars($horario['salon'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <?php if ($user_role === 'admin' || $horario['usuario_id'] == $user_id): ?>
                                <a href="horarios.php?vista=editar&id=<?php echo $horario['id']; ?>" class="btn btn-warning">
                                    <i class="fas fa-edit me-1"></i>
                                    Editar
                                </a>
                            <?php endif; ?>
                            <a href="horarios.php?vista=listar" class="btn btn-secondary">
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