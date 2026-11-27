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
 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
 $user_id = $_SESSION['user_id'];
 $user_role = strtolower($_SESSION['user_role'] ?? '');
 $page_title = 'Parcelador Académico';
 $action = $_GET['action'] ?? 'listar';
 $id = $_GET['id'] ?? null;
 $message = '';
 $message_type = '';

// Conexión a base de datos con más manejo de errores
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Verificar que la conexión sea válida
    if (!$db) {
        throw new Exception("No se pudo establecer la conexión a la base de datos");
    }
    
    // Obtener datos para los selects
    try {
        $grados = $db->query("SELECT * FROM grados ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando grados: " . $e->getMessage());
        $grados = [];
    }
    
    try {
        $areas = $db->query("SELECT * FROM areas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando áreas: " . $e->getMessage());
        $areas = [];
    }
    
    try {
        $usuarios = $db->query("SELECT * FROM usuarios WHERE status = 'Activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando usuarios: " . $e->getMessage());
        $usuarios = [];
    }
    
    try {
        $jornadas = $db->query("SELECT * FROM jornada ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando jornadas: " . $e->getMessage());
        $jornadas = [];
    }
    
    try {
        $sedes = $db->query("SELECT * FROM sede ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando sedes: " . $e->getMessage());
        $sedes = [];
    }
    
    // Obtener períodos ACTIVOS
    try {
        $periodos = $db->query("SELECT * FROM periodo WHERE estado = 'Activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando períodos: " . $e->getMessage());
        $periodos = [];
    }
    
    // Obtener todos los grupos para el filtro dinámico
    try {
        $grupos = $db->query("
            SELECT g.*, gr.nombre as nombre_grado
            FROM grupos g 
            LEFT JOIN grados gr ON g.grado_id = gr.id 
            ORDER BY gr.nombre, g.nombre
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando grupos: " . $e->getMessage());
        $grupos = [];
    }
    
    // Obtener todas las clases para el filtro dinámico
    try {
        $clases = $db->query("
            SELECT c.*, g.nombre as nombre_grado, a.nombre as nombre_area
            FROM clase c 
            LEFT JOIN grados g ON c.grado_id = g.id 
            LEFT JOIN areas a ON c.area_id = a.id 
            ORDER BY g.nombre, a.nombre, c.nombre_clase
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error consultando clases: " . $e->getMessage());
        $clases = [];
    }
    
} catch (Exception $e) {
    error_log("Error de base de datos: " . $e->getMessage());
    $message = "Error de conexión a la base de datos: " . $e->getMessage();
    $message_type = "danger";
    
    // Inicializar arrays vacíos para evitar errores en las vistas
    $grados = $areas = $usuarios = $jornadas = $sedes = $periodos = $grupos = $clases = [];
}

// Procesar formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($_POST['form_action'] === 'crear') {
            $stmt = $db->prepare("INSERT INTO parcelador (usuario_id, grado_id, area_id, grupo_id, periodo_id, fecha_inicial, fecha_final, hora, clase_id, actividades, recursos, actividades_evaluacion, observaciones, ejecutada) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $user_id,
                $_POST['grado_id'],
                $_POST['area_id'],
                $_POST['grupo_id'] ?? null,
                $_POST['periodo_id'] ?? null,
                $_POST['fecha_inicial'],
                $_POST['fecha_final'],
                $_POST['hora'],
                $_POST['clase_id'] ?? null,
                $_POST['actividades'],
                $_POST['recursos'],
                $_POST['actividades_evaluacion'],
                $_POST['observaciones'],
                isset($_POST['ejecutada']) ? 1 : 0
            ]);
            
            $message = "Parcelador creado correctamente";
            $message_type = "success";
            $action = 'listar';
            
        } elseif ($_POST['form_action'] === 'editar' && $id) {
            // Verificar si el usuario puede editar este parcelador
            if ($user_role !== 'admin') {
                $stmt = $db->prepare("SELECT usuario_id FROM parcelador WHERE id = ?");
                $stmt->execute([$id]);
                $parcelador_user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$parcelador_user || $parcelador_user['usuario_id'] != $user_id) {
                    $message = "No tiene permisos para editar este parcelador";
                    $message_type = "danger";
                    $action = 'listar';
                } else {
                    $stmt = $db->prepare("UPDATE parcelador SET 
                        usuario_id = ?, grado_id = ?, area_id = ?, grupo_id = ?, periodo_id = ?, 
                        fecha_inicial = ?, fecha_final = ?, hora = ?, clase_id = ?, actividades = ?, 
                        recursos = ?, actividades_evaluacion = ?, observaciones = ?, ejecutada = ? 
                        WHERE id = ?");
                    
                    $stmt->execute([
                        $user_id,
                        $_POST['grado_id'],
                        $_POST['area_id'],
                        $_POST['grupo_id'] ?? null,
                        $_POST['periodo_id'] ?? null,
                        $_POST['fecha_inicial'],
                        $_POST['fecha_final'],
                        $_POST['hora'],
                        $_POST['clase_id'] ?? null,
                        $_POST['actividades'],
                        $_POST['recursos'],
                        $_POST['actividades_evaluacion'],
                        $_POST['observaciones'],
                        isset($_POST['ejecutada']) ? 1 : 0,
                        $id
                    ]);
                    
                    $message = "Parcelador actualizado correctamente";
                    $message_type = "success";
                    $action = 'listar';
                }
            } else {
                // Admin puede editar cualquier parcelador
                $stmt = $db->prepare("UPDATE parcelador SET 
                    usuario_id = ?, grado_id = ?, area_id = ?, grupo_id = ?, periodo_id = ?, 
                    fecha_inicial = ?, fecha_final = ?, hora = ?, clase_id = ?, actividades = ?, 
                    recursos = ?, actividades_evaluacion = ?, observaciones = ?, ejecutada = ? 
                    WHERE id = ?");
                
                $stmt->execute([
                    $user_id,
                    $_POST['grado_id'],
                    $_POST['area_id'],
                    $_POST['grupo_id'] ?? null,
                    $_POST['periodo_id'] ?? null,
                    $_POST['fecha_inicial'],
                    $_POST['fecha_final'],
                    $_POST['hora'],
                    $_POST['clase_id'] ?? null,
                    $_POST['actividades'],
                    $_POST['recursos'],
                    $_POST['actividades_evaluacion'],
                    $_POST['observaciones'],
                    isset($_POST['ejecutada']) ? 1 : 0,
                    $id
                ]);
                
                $message = "Parcelador actualizado correctamente";
                $message_type = "success";
                $action = 'listar';
            }
        }
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
        error_log("Error al guardar parcelador: " . $e->getMessage());
    }
}

// Procesar eliminación
if ($action === 'eliminar' && $id) {
    try {
        // Verificar si el usuario puede eliminar este parcelador
        if ($user_role !== 'admin') {
            $stmt = $db->prepare("SELECT usuario_id FROM parcelador WHERE id = ?");
            $stmt->execute([$id]);
            $parcelador_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$parcelador_user || $parcelador_user['usuario_id'] != $user_id) {
                $message = "No tiene permisos para eliminar este parcelador";
                $message_type = "danger";
                $action = 'listar';
            } else {
                $stmt = $db->prepare("DELETE FROM parcelador WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Parcelador eliminado correctamente";
                $message_type = "success";
                $action = 'listar';
            }
        } else {
            // Admin puede eliminar cualquier parcelador
            $stmt = $db->prepare("DELETE FROM parcelador WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Parcelador eliminado correctamente";
            $message_type = "success";
            $action = 'listar';
        }
    } catch (Exception $e) {
        $message = "Error al eliminar: " . $e->getMessage();
        $message_type = "danger";
    }
}

// Obtener parceladores para listar (filtrar según rol)
 $parceladores = [];
try {
    if ($user_role === 'admin') {
        // Admin ve todos los parceladores
        $stmt = $db->query("
            SELECT p.*, g.nombre as grado, a.nombre as area, u.nombre as docente, 
                   c.nombre_clase as clase, per.nombre as periodo
            FROM parcelador p 
            LEFT JOIN grados g ON p.grado_id = g.id 
            LEFT JOIN areas a ON p.area_id = a.id 
            LEFT JOIN usuarios u ON p.usuario_id = u.id 
            LEFT JOIN clase c ON p.clase_id = c.id
            LEFT JOIN periodo per ON p.periodo_id = per.id
            ORDER BY p.fecha_inicial DESC 
            LIMIT 50
        ");
    } else {
        // Docente solo ve sus parceladores
        $stmt = $db->prepare("
            SELECT p.*, g.nombre as grado, a.nombre as area, u.nombre as docente, 
                   c.nombre_clase as clase, per.nombre as periodo
            FROM parcelador p 
            LEFT JOIN grados g ON p.grado_id = g.id 
            LEFT JOIN areas a ON p.area_id = a.id 
            LEFT JOIN usuarios u ON p.usuario_id = u.id 
            LEFT JOIN clase c ON p.clase_id = c.id
            LEFT JOIN periodo per ON p.periodo_id = per.id
            WHERE p.usuario_id = ?
            ORDER BY p.fecha_inicial DESC 
            LIMIT 50
        ");
        $stmt->execute([$user_id]);
    }
    $parceladores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error consultando parceladores: " . $e->getMessage());
}

// Obtener parcelador para editar/ver
 $parcelador = null;
if (($action === 'editar' || $action === 'ver') && $id) {
    try {
        $stmt = $db->prepare("SELECT * FROM parcelador WHERE id = ?");
        $stmt->execute([$id]);
        $parcelador = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verificar permisos para editar
        if ($action === 'editar' && $user_role !== 'admin') {
            if (!$parcelador || $parcelador['usuario_id'] != $user_id) {
                $message = "No tiene permisos para editar este parcelador";
                $message_type = "danger";
                $action = 'listar';
                $parcelador = null;
            }
        }
    } catch (Exception $e) {
        error_log("Error obteniendo parcelador: " . $e->getMessage());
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
            margin-bottom: 20px;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .badge-ejecutada {
            background-color: #28a745;
        }
        .badge-pendiente {
            background-color: #ffc107;
        }
        .btn-dashboard {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }
        .loading-spinner {
            display: none;
            margin-left: 10px;
        }
        .clase-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 4px solid #007bff;
        }
        .clase-info h6 {
            color: #007bff;
            margin-bottom: 10px;
        }
        .clase-info p {
            margin-bottom: 5px;
            font-size: 0.9rem;
        }
        .readonly-field {
            background-color: #e9ecef;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-calendar-check me-2"></i>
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
        <!-- Mensajes -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Título y botones -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h4><i class="fas fa-calendar-check me-2"></i>Parcelador Académico</h4>
                    <div>
                        <?php if ($action !== 'crear'): ?>
                            <a href="?action=crear" class="btn btn-success">
                                <i class="fas fa-plus me-1"></i> Nuevo Parcelador
                            </a>
                        <?php endif; ?>
                        <?php if ($action !== 'listar'): ?>
                            <a href="?action=listar" class="btn btn-primary">
                                <i class="fas fa-list me-1"></i> Listar
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Vista Listar -->
        <?php if ($action === 'listar'): ?>
            <div class="card">
                <div class="card-body">
                    <?php if (empty($parceladores)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay parceladores registrados. 
                            <a href="?action=crear" class="btn btn-sm btn-primary">Crear el primero</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Docente</th>
                                        <th>Grado</th>
                                        <th>Área</th>
                                        <th>Grupo</th>
                                        <th>Período</th>
                                        <th>Clase</th>
                                        <th>Fecha Inicial</th>
                                        <th>Fecha Final</th>
                                        <th>Hora</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($parceladores as $p): ?>
                                        <tr>
                                            <td><?php echo $p['id']; ?></td>
                                            <td><?php echo htmlspecialchars($p['docente'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($p['grado'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($p['area'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($p['grupo_id'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($p['periodo'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($p['clase'] ?? 'N/A'); ?></td>
                                            <td><?php echo $p['fecha_inicial'] ? date('d/m/Y', strtotime($p['fecha_inicial'])) : 'N/A'; ?></td>
                                            <td><?php echo $p['fecha_final'] ? date('d/m/Y', strtotime($p['fecha_final'])) : 'N/A'; ?></td>
                                            <td><?php echo htmlspecialchars($p['hora'] ?? 'N/A'); ?></td>
                                            <td>
                                                <?php if ($p['ejecutada']): ?>
                                                    <span class="badge badge-ejecutada">Ejecutada</span>
                                                <?php else: ?>
                                                    <span class="badge badge-pendiente">Pendiente</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="?action=ver&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($user_role === 'admin' || $p['usuario_id'] == $user_id): ?>
                                                    <a href="?action=editar&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($user_role === 'admin' || $p['usuario_id'] == $user_id): ?>
                                                    <a href="?action=eliminar&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar este parcelador?')">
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
        
        <!-- Vista Crear -->
        <?php if ($action === 'crear'): ?>
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-plus me-2"></i>Nuevo Parcelador Académico</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="parceladorForm">
                        <input type="hidden" name="form_action" value="crear">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="grado_id" class="form-label">Grado</label>
                                <select class="form-select" id="grado_id" name="grado_id" required>
                                    <option value="">Seleccionar grado...</option>
                                    <?php foreach ($grados as $g): ?>
                                        <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="area_id" class="form-label">Área</label>
                                <select class="form-select" id="area_id" name="area_id" required>
                                    <option value="">Seleccionar área...</option>
                                    <?php foreach ($areas as $a): ?>
                                        <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="grupo_id" class="form-label">Grupo</label>
                                <select class="form-select" id="grupo_id" name="grupo_id" disabled>
                                    <option value="">Seleccione primero un grado...</option>
                                </select>
                                <span class="loading-spinner">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando grupos...
                                </span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="periodo_id" class="form-label">Período</label>
                                <select class="form-select" id="periodo_id" name="periodo_id" required>
                                    <option value="">Seleccionar período...</option>
                                    <?php foreach ($periodos as $p): ?>
                                        <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="clase_id" class="form-label">Clase</label>
                                <select class="form-select" id="clase_id" name="clase_id" disabled>
                                    <option value="">Seleccione grado y área...</option>
                                </select>
                                <span class="loading-spinner">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando clases...
                                </span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="jornada_id" class="form-label">Jornada</label>
                                <select class="form-select" id="jornada_id" name="jornada_id">
                                    <option value="">Seleccionar jornada...</option>
                                    <?php foreach ($jornadas as $j): ?>
                                        <option value="<?php echo $j['id']; ?>"><?php echo htmlspecialchars($j['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Información de la clase seleccionada -->
                        <div id="claseInfo" class="clase-info" style="display: none;">
                            <h6><i class="fas fa-info-circle me-2"></i>Información de la Clase</h6>
                            <div id="claseInfoContent"></div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_inicial" class="form-label">Fecha Inicial</label>
                                <input type="date" class="form-control" id="fecha_inicial" name="fecha_inicial" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_final" class="form-label">Fecha Final</label>
                                <input type="date" class="form-control" id="fecha_final" name="fecha_final" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="hora" class="form-label">Hora</label>
                                <input type="time" class="form-control" id="hora" name="hora">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="sede_id" class="form-label">Sede</label>
                                <select class="form-select" id="sede_id" name="sede_id">
                                    <option value="">Seleccionar sede...</option>
                                    <?php foreach ($sedes as $s): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="actividades" class="form-label">Actividades</label>
                            <textarea class="form-control" id="actividades" name="actividades" rows="3" placeholder="Describa las actividades a realizar..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="recursos" class="form-label">Recursos</label>
                            <textarea class="form-control" id="recursos" name="recursos" rows="2" placeholder="Recursos necesarios..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="actividades_evaluacion" class="form-label">Actividades de Evaluación</label>
                            <textarea class="form-control" id="actividades_evaluacion" name="actividades_evaluacion" rows="2" placeholder="Actividades de evaluación..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="2" placeholder="Observaciones adicionales..."></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="ejecutada" id="ejecutada">
                                <label class="form-check-label" for="ejecutada">
                                    Marcado como ejecutado
                                </label>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Guardar
                                </button>
                                <a href="?action=listar" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i> Cancelar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Vista Editar -->
        <?php if ($action === 'editar' && $parcelador): ?>
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-edit me-2"></i>Editar Parcelador Académico</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="parceladorFormEdit">
                        <input type="hidden" name="form_action" value="editar">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="grado_id" class="form-label">Grado</label>
                                <select class="form-select" id="grado_id" name="grado_id" required>
                                    <option value="">Seleccionar grado...</option>
                                    <?php foreach ($grados as $g): ?>
                                        <option value="<?php echo $g['id']; ?>" <?php echo $parcelador['grado_id'] == $g['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="area_id" class="form-label">Área</label>
                                <select class="form-select" id="area_id" name="area_id" required>
                                    <option value="">Seleccionar área...</option>
                                    <?php foreach ($areas as $a): ?>
                                        <option value="<?php echo $a['id']; ?>" <?php echo $parcelador['area_id'] == $a['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($a['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="grupo_id" class="form-label">Grupo</label>
                                <select class="form-select" id="grupo_id" name="grupo_id">
                                    <option value="">Seleccionar grupo...</option>
                                </select>
                                <span class="loading-spinner">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando grupos...
                                </span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="periodo_id" class="form-label">Período</label>
                                <select class="form-select" id="periodo_id" name="periodo_id" required>
                                    <option value="">Seleccionar período...</option>
                                    <?php foreach ($periodos as $p): ?>
                                        <option value="<?php echo $p['id']; ?>" <?php echo $parcelador['periodo_id'] == $p['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="clase_id" class="form-label">Clase</label>
                                <select class="form-select" id="clase_id" name="clase_id">
                                    <option value="">Seleccionar clase...</option>
                                </select>
                                <span class="loading-spinner">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando clases...
                                </span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="jornada_id" class="form-label">Jornada</label>
                                <select class="form-select" id="jornada_id" name="jornada_id">
                                    <option value="">Seleccionar jornada...</option>
                                    <?php foreach ($jornadas as $j): ?>
                                        <option value="<?php echo $j['id']; ?>" <?php echo $parcelador['jornada_id'] == $j['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($j['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Información de la clase seleccionada -->
                        <div id="claseInfoEdit" class="clase-info" style="display: none;">
                            <h6><i class="fas fa-info-circle me-2"></i>Información de la Clase</h6>
                            <div id="claseInfoContentEdit"></div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_inicial" class="form-label">Fecha Inicial</label>
                                <input type="date" class="form-control" id="fecha_inicial" name="fecha_inicial" value="<?php echo $parcelador['fecha_inicial']; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_final" class="form-label">Fecha Final</label>
                                <input type="date" class="form-control" id="fecha_final" name="fecha_final" value="<?php echo $parcelador['fecha_final']; ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="hora" class="form-label">Hora</label>
                                <input type="time" class="form-control" id="hora" name="hora" value="<?php echo htmlspecialchars($parcelador['hora'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="sede_id" class="form-label">Sede</label>
                                <select class="form-select" id="sede_id" name="sede_id">
                                    <option value="">Seleccionar sede...</option>
                                    <?php foreach ($sedes as $s): ?>
                                        <option value="<?php echo $s['id']; ?>" <?php echo $parcelador['sede_id'] == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="actividades" class="form-label">Actividades</label>
                            <textarea class="form-control" id="actividades" name="actividades" rows="3" placeholder="Describa las actividades a realizar..."><?php echo htmlspecialchars($parcelador['actividades'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="recursos" class="form-label">Recursos</label>
                            <textarea class="form-control" id="recursos" name="recursos" rows="2" placeholder="Recursos necesarios..."><?php echo htmlspecialchars($parcelador['recursos'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="actividades_evaluacion" class="form-label">Actividades de Evaluación</label>
                            <textarea class="form-control" id="actividades_evaluacion" name="actividades_evaluacion" rows="2" placeholder="Actividades de evaluación..."><?php echo htmlspecialchars($parcelador['actividades_evaluacion'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones" name="observaciones" rows="2" placeholder="Observaciones adicionales..."><?php echo htmlspecialchars($parcelador['observaciones'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="ejecutada" id="ejecutada" <?php echo $parcelador['ejecutada'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="ejecutada">
                                    Marcado como ejecutado
                                </label>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Actualizar
                                </button>
                                <a href="?action=listar" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i> Cancelar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Vista Ver -->
        <?php if ($action === 'ver' && $parcelador): ?>
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-eye me-2"></i>Ver Parcelador Académico</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>ID:</strong> <?php echo $parcelador['id']; ?></div>
                        <div class="col-md-6"><strong>Fecha Creación:</strong> <?php echo $parcelador['created_at'] ? date('d/m/Y H:i', strtotime($parcelador['created_at'])) : 'N/A'; ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>Grado:</strong> <?php echo htmlspecialchars($parcelador['grado'] ?? 'N/A'); ?></div>
                        <div class="col-md-6"><strong>Área:</strong> <?php echo htmlspecialchars($parcelador['area'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>Grupo:</strong> <?php echo htmlspecialchars($parcelador['grupo_id'] ?? 'N/A'); ?></div>
                        <div class="col-md-6"><strong>Período:</strong> <?php echo htmlspecialchars($parcelador['periodo'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>Fecha Inicial:</strong> <?php echo $parcelador['fecha_inicial'] ? date('d/m/Y', strtotime($parcelador['fecha_inicial'])) : 'N/A'; ?></div>
                        <div class="col-md-6"><strong>Fecha Final:</strong> <?php echo $parcelador['fecha_final'] ? date('d/m/Y', strtotime($parcelador['fecha_final'])) : 'N/A'; ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6"><strong>Hora:</strong> <?php echo htmlspecialchars($parcelador['hora'] ?? 'N/A'); ?></div>
                        <div class="col-md-6"><strong>Estado:</strong> 
                            <?php if ($parcelador['ejecutada']): ?>
                                <span class="badge badge-ejecutada">Ejecutada</span>
                            <?php else: ?>
                                <span class="badge badge-pendiente">Pendiente</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><strong>Actividades:</strong> <?php echo nl2br(htmlspecialchars($parcelador['actividades'] ?? 'N/A')); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><strong>Recursos:</strong> <?php echo nl2br(htmlspecialchars($parcelador['recursos'] ?? 'N/A')); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><strong>Actividades de Evaluación:</strong> <?php echo nl2br(htmlspecialchars($parcelador['actividades_evaluacion'] ?? 'N/A')); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><strong>Observaciones:</strong> <?php echo nl2br(htmlspecialchars($parcelador['observaciones'] ?? 'N/A')); ?></div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <?php if ($user_role === 'admin' || $parcelador['usuario_id'] == $user_id): ?>
                                <a href="?action=editar&id=<?php echo $parcelador['id']; ?>" class="btn btn-warning">
                                    <i class="fas fa-edit me-1"></i> Editar
                                </a>
                            <?php endif; ?>
                            <a href="?action=listar" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Volver a la Lista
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
    <script>
        // Datos para los filtros dinámicos
        const gruposData = <?php echo json_encode($grupos); ?>;
        const clasesData = <?php echo json_encode($clases); ?>;
        
        // Función para cargar grupos según el grado seleccionado
        function cargarGruposPorGrado(gradoId, targetSelectId, selectedGrupoId = null) {
            const selectGrupos = document.getElementById(targetSelectId);
            const spinner = selectGrupos.parentElement.querySelector('.loading-spinner');
            
            // Mostrar spinner
            if (spinner) {
                spinner.style.display = 'inline-block';
            }
            
            // Limpiar selector
            selectGrupos.innerHTML = '<option value="">Cargando...</option>';
            selectGrupos.disabled = true;
            
            // Simular pequeña demora para mostrar el spinner
            setTimeout(() => {
                // Filtrar grupos por grado
                const gruposFiltrados = gruposData.filter(grupo => grupo.grado_id == gradoId);
                
                // Actualizar selector
                selectGrupos.innerHTML = '<option value="">Seleccionar grupo...</option>';
                
                if (gruposFiltrados.length > 0) {
                    gruposFiltrados.forEach(grupo => {
                        const option = document.createElement('option');
                        option.value = grupo.id;
                        option.textContent = grupo.nombre;
                        
                        // Marcar como seleccionado si coincide
                        if (selectedGrupoId && grupo.id == selectedGrupoId) {
                            option.selected = true;
                        }
                        
                        selectGrupos.appendChild(option);
                    });
                    selectGrupos.disabled = false;
                } else {
                    selectGrupos.innerHTML = '<option value="">No hay grupos para este grado</option>';
                    selectGrupos.disabled = true;
                }
                
                // Ocultar spinner
                if (spinner) {
                    spinner.style.display = 'none';
                }
            }, 300);
        }
        
        // Función para cargar clases según grado y área
        function cargarClasesPorGradoArea(gradoId, areaId, targetSelectId, selectedClaseId = null) {
            const selectClases = document.getElementById(targetSelectId);
            const spinner = selectClases.parentElement.querySelector('.loading-spinner');
            
            // Mostrar spinner
            if (spinner) {
                spinner.style.display = 'inline-block';
            }
            
            // Limpiar selector
            selectClases.innerHTML = '<option value="">Cargando...</option>';
            selectClases.disabled = true;
            
            // Ocultar información de clase
            const claseInfo = document.getElementById(targetSelectId === 'clase_id' ? 'claseInfo' : 'claseInfoEdit');
            if (claseInfo) {
                claseInfo.style.display = 'none';
            }
            
            // Simular pequeña demora para mostrar el spinner
            setTimeout(() => {
                // Filtrar clases por grado y área
                const clasesFiltradas = clasesData.filter(clase => clase.grado_id == gradoId && clase.area_id == areaId);
                
                // Actualizar selector
                selectClases.innerHTML = '<option value="">Seleccionar clase...</option>';
                
                if (clasesFiltradas.length > 0) {
                    clasesFiltradas.forEach(clase => {
                        const option = document.createElement('option');
                        option.value = clase.id;
                        option.textContent = clase.nombre_clase;
                        
                        // Guardar datos completos de la clase en el option
                        option.dataset.claseInfo = JSON.stringify(clase);
                        
                        // Marcar como seleccionado si coincide
                        if (selectedClaseId && clase.id == selectedClaseId) {
                            option.selected = true;
                        }
                        
                        selectClases.appendChild(option);
                    });
                    selectClases.disabled = false;
                } else {
                    selectClases.innerHTML = '<option value="">No hay clases para este grado y área</option>';
                    selectClases.disabled = true;
                }
                
                // Ocultar spinner
                if (spinner) {
                    spinner.style.display = 'none';
                }
            }, 300);
        }
        
        // Función para mostrar información de la clase seleccionada
        function mostrarInfoClase(selectId, infoId) {
            const selectClases = document.getElementById(selectId);
            const claseInfo = document.getElementById(infoId);
            const claseInfoContent = document.getElementById(infoId + 'Content');
            
            if (selectClases.value && selectClases.options[selectClases.selectedIndex].dataset.claseInfo) {
                const claseInfoData = JSON.parse(selectClases.options[selectClases.selectedIndex].dataset.claseInfo);
                
                let html = '';
                if (claseInfoData.estandar) {
                    html += `<p><strong>Estandar:</strong> ${claseInfoData.estandar}</p>`;
                }
                if (claseInfoData.contenidos_generales) {
                    html += `<p><strong>Contenidos Generales:</strong> ${claseInfoData.contenidos_generales}</p>`;
                }
                if (claseInfoData.contenidos_especificos) {
                    html += `<p><strong>Contenidos Específicos:</strong> ${claseInfoData.contenidos_especificos}</p>`;
                }
                if (claseInfoData.dba) {
                    html += `<p><strong>DBA:</strong> ${claseInfoData.dba}</p>`;
                }
                if (claseInfoData.ods) {
                    html += `<p><strong>ODS:</strong> ${claseInfoData.ods}</p>`;
                }
                if (claseInfoData.aprendizajes) {
                    html += `<p><strong>Aprendizajes:</strong> ${claseInfoData.aprendizajes}</p>`;
                }
                if (claseInfoData.evidencias_aprendizaje) {
                    html += `<p><strong>Evidencias de Aprendizaje:</strong> ${claseInfoData.evidencias_aprendizaje}</p>`;
                }
                
                claseInfoContent.innerHTML = html;
                claseInfo.style.display = 'block';
            } else {
                claseInfo.style.display = 'none';
            }
        }
        
        // Event listener para el formulario de crear
        document.addEventListener('DOMContentLoaded', function() {
            // Formulario de crear
            const gradoSelectCrear = document.getElementById('grado_id');
            const areaSelectCrear = document.getElementById('area_id');
            const grupoSelectCrear = document.getElementById('grupo_id');
            const claseSelectCrear = document.getElementById('clase_id');
            
            if (gradoSelectCrear && grupoSelectCrear) {
                gradoSelectCrear.addEventListener('change', function() {
                    const gradoId = this.value;
                    if (gradoId) {
                        cargarGruposPorGrado(gradoId, 'grupo_id');
                        
                        // También cargar clases si ya hay área seleccionada
                        const areaId = areaSelectCrear.value;
                        if (areaId) {
                            cargarClasesPorGradoArea(gradoId, areaId, 'clase_id');
                        }
                    } else {
                        grupoSelectCrear.innerHTML = '<option value="">Seleccione primero un grado...</option>';
                        grupoSelectCrear.disabled = true;
                        claseSelectCrear.innerHTML = '<option value="">Seleccione grado y área...</option>';
                        claseSelectCrear.disabled = true;
                        document.getElementById('claseInfo').style.display = 'none';
                    }
                });
            }
            
            if (areaSelectCrear && claseSelectCrear) {
                areaSelectCrear.addEventListener('change', function() {
                    const areaId = this.value;
                    const gradoId = gradoSelectCrear.value;
                    if (areaId && gradoId) {
                        cargarClasesPorGradoArea(gradoId, areaId, 'clase_id');
                    } else {
                        claseSelectCrear.innerHTML = '<option value="">Seleccione grado y área...</option>';
                        claseSelectCrear.disabled = true;
                        document.getElementById('claseInfo').style.display = 'none';
                    }
                });
            }
            
            // Mostrar información de clase al seleccionar
            if (claseSelectCrear) {
                claseSelectCrear.addEventListener('change', function() {
                    mostrarInfoClase('clase_id', 'claseInfo');
                });
            }
            
            // Formulario de editar
            const gradoSelectEditar = document.querySelector('#parceladorFormEdit #grado_id');
            const areaSelectEditar = document.querySelector('#parceladorFormEdit #area_id');
            const grupoSelectEditar = document.querySelector('#parceladorFormEdit #grupo_id');
            const claseSelectEditar = document.querySelector('#parceladorFormEdit #clase_id');
            
            if (gradoSelectEditar && grupoSelectEditar) {
                // Cargar grupos y clases del grado y área actual al cargar la página
                const gradoIdActual = gradoSelectEditar.value;
                const areaIdActual = areaSelectEditar.value;
                const grupoIdActual = '<?php echo $parcelador['grupo_id'] ?? ''; ?>';
                const claseIdActual = '<?php echo $parcelador['clase_id'] ?? ''; ?>';
                
                if (gradoIdActual) {
                    cargarGruposPorGrado(gradoIdActual, 'grupo_id', grupoIdActual);
                }
                
                if (gradoIdActual && areaIdActual) {
                    cargarClasesPorGradoArea(gradoIdActual, areaIdActual, 'clase_id', claseIdActual);
                    
                    // Mostrar información de la clase seleccionada
                    setTimeout(() => {
                        mostrarInfoClase('clase_id', 'claseInfoEdit');
                    }, 500);
                }
                
                gradoSelectEditar.addEventListener('change', function() {
                    const gradoId = this.value;
                    const areaId = areaSelectEditar.value;
                    if (gradoId) {
                        cargarGruposPorGrado(gradoId, 'grupo_id');
                        
                        // También cargar clases si ya hay área seleccionada
                        if (areaId) {
                            cargarClasesPorGradoArea(gradoId, areaId, 'clase_id');
                        }
                    } else {
                        grupoSelectEditar.innerHTML = '<option value="">Seleccionar grupo...</option>';
                        grupoSelectEditar.disabled = true;
                        claseSelectEditar.innerHTML = '<option value="">Seleccionar grado y área...</option>';
                        claseSelectEditar.disabled = true;
                        document.getElementById('claseInfoEdit').style.display = 'none';
                    }
                });
            }
            
            if (areaSelectEditar && claseSelectEditar) {
                areaSelectEditar.addEventListener('change', function() {
                    const areaId = this.value;
                    const gradoId = gradoSelectEditar.value;
                    if (areaId && gradoId) {
                        cargarClasesPorGradoArea(gradoId, areaId, 'clase_id');
                    } else {
                        claseSelectEditar.innerHTML = '<option value="">Seleccionar grado y área...</option>';
                        claseSelectEditar.disabled = true;
                        document.getElementById('claseInfoEdit').style.display = 'none';
                    }
                });
            }
            
            // Mostrar información de clase al seleccionar en editar
            if (claseSelectEditar) {
                claseSelectEditar.addEventListener('change', function() {
                    mostrarInfoClase('clase_id', 'claseInfoEdit');
                });
            }
        });
    </script>
</body>
</html>