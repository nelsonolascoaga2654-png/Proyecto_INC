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
 $page_title = "Datos del Colegio";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Obtener datos del colegio
    $stmt = $db->query("SELECT * FROM colegio LIMIT 1");
    $colegio = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener departamentos
    $stmt = $db->query("SELECT * FROM departamento ORDER BY nombre");
    $departamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener ciudades
    $stmt = $db->query("SELECT * FROM ciudad ORDER BY nombre");
    $ciudades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $colegio = null;
    $departamentos = [];
    $ciudades = [];
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($colegio) {
            // Actualizar datos existentes
            $stmt = $db->prepare("UPDATE colegio SET nombre = ?, id_Cin = ?, nit = ?, codigo_dane = ?, codigo_icfes = ?, rector = ?, secretaria = ?, direccion = ?, telefono = ?, email = ?, horario_atencion = ?, departamento_id = ?, ciudad_id = ? WHERE id = ?");
            $stmt->execute([
                $_POST['nombre'],
                $_POST['id_Cin'],
                $_POST['nit'],
                $_POST['codigo_dane'],
                $_POST['codigo_icfes'],
                $_POST['rector'],
                $_POST['secretaria'],
                $_POST['direccion'],
                $_POST['telefono'],
                $_POST['email'],
                $_POST['horario_atencion'],
                $_POST['departamento_id'],
                $_POST['ciudad_id'],
                $colegio['id']
            ]);
        } else {
            // Insertar nuevos datos
            $stmt = $db->prepare("INSERT INTO colegio (nombre, id_Cin, nit, codigo_dane, codigo_icfes, rector, secretaria, direccion, telefono, email, horario_atencion, departamento_id, ciudad_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['nombre'],
                $_POST['id_Cin'],
                $_POST['nit'],
                $_POST['codigo_dane'],
                $_POST['codigo_icfes'],
                $_POST['rector'],
                $_POST['secretaria'],
                $_POST['direccion'],
                $_POST['telefono'],
                $_POST['email'],
                $_POST['horario_atencion'],
                $_POST['departamento_id'],
                $_POST['ciudad_id']
            ]);
        }
        
        $_SESSION['success_message'] = "Datos del colegio actualizados correctamente";
        header("Location: colegio.php");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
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
        .form-label {
            font-weight: 600;
            color: #495057;
        }
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-school me-2"></i>
                <strong>Datos del Colegio</strong>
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
        <div class="row mb-4">
            <div class="col-12">
                <h4><i class="fas fa-edit me-2"></i>Editar Datos del Colegio</h4>
            </div>
        </div>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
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
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nombre" class="form-label required-field">Nombre del Colegio</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" 
                                   value="<?php echo htmlspecialchars($colegio['nombre'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="id_Cin" class="form-label">ID Cin</label>
                            <input type="text" class="form-control" id="id_Cin" name="id_Cin" 
                                   value="<?php echo htmlspecialchars($colegio['id_Cin'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nit" class="form-label">NIT</label>
                            <input type="text" class="form-control" id="nit" name="nit" 
                                   value="<?php echo htmlspecialchars($colegio['nit'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigo_dane" class="form-label">Código DANE</label>
                            <input type="text" class="form-control" id="codigo_dane" name="codigo_dane" 
                                   value="<?php echo htmlspecialchars($colegio['codigo_dane'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="codigo_icfes" class="form-label">Código ICFES</label>
                            <input type="text" class="form-control" id="codigo_icfes" name="codigo_icfes" 
                                   value="<?php echo htmlspecialchars($colegio['codigo_icfes'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($colegio['email'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="rector" class="form-label">Rector</label>
                            <input type="text" class="form-control" id="rector" name="rector" 
                                   value="<?php echo htmlspecialchars($colegio['rector'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="secretaria" class="form-label">Secretaria</label>
                            <input type="text" class="form-control" id="secretaria" name="secretaria" 
                                   value="<?php echo htmlspecialchars($colegio['secretaria'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="text" class="form-control" id="telefono" name="telefono" 
                                   value="<?php echo htmlspecialchars($colegio['telefono'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="horario_atencion" class="form-label">Horario de Atención</label>
                            <input type="text" class="form-control" id="horario_atencion" name="horario_atencion" 
                                   value="<?php echo htmlspecialchars($colegio['horario_atencion'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="departamento_id" class="form-label">Departamento</label>
                            <select class="form-select" id="departamento_id" name="departamento_id">
                                <option value="">Seleccionar departamento...</option>
                                <?php foreach ($departamentos as $departamento): ?>
                                    <option value="<?php echo $departamento['id']; ?>" 
                                            <?php echo ($colegio['departamento_id'] ?? '') == $departamento['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($departamento['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ciudad_id" class="form-label">Ciudad</label>
                            <select class="form-select" id="ciudad_id" name="ciudad_id">
                                <option value="">Seleccionar ciudad...</option>
                                <?php foreach ($ciudades as $ciudad): ?>
                                    <option value="<?php echo $ciudad['id']; ?>" 
                                            <?php echo ($colegio['ciudad_id'] ?? '') == $ciudad['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($ciudad['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <textarea class="form-control" id="direccion" name="direccion" rows="2"><?php echo htmlspecialchars($colegio['direccion'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>
                                Guardar Cambios
                            </button>
                            <a href="<?php echo ROOT_PATH; ?>/admin_dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i>
                                Cancelar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Botón flotante para volver al dashboard -->
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle">
        <i class="fas fa-home"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>