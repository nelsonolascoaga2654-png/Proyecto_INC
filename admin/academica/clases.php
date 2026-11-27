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
 $page_title = "Gestión de Clases";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Obtener datos para las clases
    $stmt = $db->query("
        SELECT c.*, g.nombre as grado_nombre, a.nombre as area_nombre
        FROM clase c 
        LEFT JOIN grados g ON c.grado_id = g.id 
        LEFT JOIN areas a ON c.area_id = a.id 
        ORDER BY g.nombre, a.nombre, c.nombre_clase
    ");
    $clases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener datos para los selects
    $stmt = $db->query("SELECT * FROM grados ORDER BY nombre");
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM areas ORDER BY nombre");
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si estamos editando, obtener los datos de la clase
    $clase = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM clase WHERE id = ?");
        $stmt->execute([$id]);
        $clase = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $clases = [];
    $grados = [];
    $areas = [];
    $clase = null;
    error_log("Error obteniendo datos: " . $e->getMessage());
}

// Procesar formulario de creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO clase (grado_id, area_id, nombre_clase, estandar, contenidos_generales, contenidos_especificos, dba, ods, aprendizajes, evidencias_aprendizaje) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $_POST['grado_id'],
                $_POST['area_id'],
                $_POST['nombre_clase'],
                $_POST['estandar'] ?? '',
                $_POST['contenidos_generales'] ?? '',
                $_POST['contenidos_especificos'] ?? '',
                $_POST['dba'] ?? '',
                $_POST['ods'] ?? '',
                $_POST['aprendizajes'] ?? '',
                $_POST['evidencias_aprendizaje'] ?? ''
            ]);
            
            $_SESSION['success_message'] = "Clase creada correctamente";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE clase SET 
                grado_id = ?, 
                area_id = ?, 
                nombre_clase = ?, 
                estandar = ?, 
                contenidos_generales = ?, 
                contenidos_especificos = ?, 
                dba = ?, 
                ods = ?, 
                aprendizajes = ?, 
                evidencias_aprendizaje = ? 
                WHERE id = ?");
            
            $stmt->execute([
                $_POST['grado_id'],
                $_POST['area_id'],
                $_POST['nombre_clase'],
                $_POST['estandar'] ?? '',
                $_POST['contenidos_generales'] ?? '',
                $_POST['contenidos_especificos'] ?? '',
                $_POST['dba'] ?? '',
                $_POST['ods'] ?? '',
                $_POST['aprendizajes'] ?? '',
                $_POST['evidencias_aprendizaje'] ?? '',
                $id
            ]);
            
            $_SESSION['success_message'] = "Clase actualizada correctamente";
        }
        
        header("Location: clases.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
        error_log("Error detallado: " . $e->getMessage());
    }
}

// Procesar eliminación
if ($vista === 'eliminar' && $id) {
    try {
        $stmt = $db->prepare("DELETE FROM clase WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = "Clase eliminada correctamente";
        header("Location: clases.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al eliminar: " . $e->getMessage();
    }
}

// Procesar descarga de modelo Excel
if (isset($_GET['action']) && $_GET['action'] === 'descargar_modelo') {
    $filename = "modelo_clases.csv";
    
    $headers = array(
        'grado_id',
        'area_id', 
        'nombre_clase',
        'estandar',
        'contenidos_generales',
        'contenidos_especificos',
        'dba',
        'ods',
        'aprendizajes',
        'evidencias_aprendizaje'
    );
    
    $data = array();
    $data[] = array(
        '1',
        '1',
        'Ejemplo de clase',
        'Ejemplo de estándar',
        'Ejemplo de contenidos generales',
        'Ejemplo de contenidos específicos',
        'Ejemplo de DBA',
        'Ejemplo de ODS',
        'Ejemplo de aprendizajes',
        'Ejemplo de evidencias de aprendizaje'
    );
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $headers);
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}

// Procesar importación de archivo
if (isset($_POST['action']) && $_POST['action'] === 'importar') {
    if (isset($_FILES['archivo_csv']) && $_FILES['archivo_csv']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['archivo_csv']['tmp_name'];
        $file_type = pathinfo($_FILES['archivo_csv']['name'], PATHINFO_EXTENSION);
        
        if ($file_type !== 'csv') {
            $_SESSION['error_message'] = "El archivo debe ser un archivo CSV (.csv)";
            header("Location: clases.php?vista=listar");
            exit();
        }
        
        if (($handle = fopen($file, "r")) !== FALSE) {
            $headers = fgetcsv($handle, 1000, ",");
            
            $importados = 0;
            $errores = 0;
            $error_detalle = array();
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                try {
                    if (count($data) < 10) {
                        $errores++;
                        $error_detalle[] = "Fila con datos incompletos: " . implode(", ", $data);
                        continue;
                    }
                    
                    $stmt = $db->prepare("INSERT INTO clase (grado_id, area_id, nombre_clase, estandar, contenidos_generales, contenidos_especificos, dba, ods, aprendizajes, evidencias_aprendizaje) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    $stmt->execute([
                        $data[0],
                        $data[1],
                        $data[2],
                        $data[3] ?? '',
                        $data[4] ?? '',
                        $data[5] ?? '',
                        $data[6] ?? '',
                        $data[7] ?? '',
                        $data[8] ?? '',
                        $data[9] ?? ''
                    ]);
                    
                    $importados++;
                } catch (Exception $e) {
                    $errores++;
                    $error_detalle[] = "Error en la fila: " . implode(", ", $data) . " - " . $e->getMessage();
                }
            }
            
            fclose($handle);
            
            if ($importados > 0) {
                $_SESSION['success_message'] = "Se importaron correctamente {$importados} clases.";
            }
            
            if ($errores > 0) {
                $_SESSION['error_message'] = "Se encontraron {$errores} errores durante la importación.";
                $_SESSION['error_detalle'] = $error_detalle;
            }
            
            header("Location: clases.php?vista=listar");
            exit();
        } else {
            $_SESSION['error_message'] = "No se pudo abrir el archivo";
            header("Location: clases.php?vista=listar");
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Error al subir el archivo: " . $_FILES['archivo_csv']['error'];
        header("Location: clases.php?vista=listar");
        exit();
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
        .content-preview {
            max-height: 100px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }
        .import-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .error-list {
            max-height: 200px;
            overflow-y: auto;
            background-color: #f8d7da;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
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
                <i class="fas fa-chalkboard me-2"></i>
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
                        <h4><i class="fas fa-list me-2"></i>Lista de Clases</h4>
                        <div>
                            <a href="clases.php?vista=crear" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Nueva Clase
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sección de importación -->
            <div class="import-section">
                <h5><i class="fas fa-file-import me-2"></i>Importar Clases desde Archivo</h5>
                <p class="text-muted">Puedes importar múltiples clases a través de un archivo CSV. Primero descarga el modelo, llénalo con tus datos y súbelo.</p>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <a href="clases.php?action=descargar_modelo" class="btn btn-success w-100">
                            <i class="fas fa-download me-2"></i>Descargar Modelo Excel
                        </a>
                    </div>
                    <div class="col-md-6 mb-3">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="importar">
                            <div class="input-group">
                                <input type="file" class="form-control" name="archivo_csv" accept=".csv" required>
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-upload me-1"></i>Subir Archivo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['error_detalle']) && !empty($_SESSION['error_detalle'])): ?>
                    <div class="mt-3">
                        <h6>Detalles de errores:</h6>
                        <div class="error-list">
                            <ul class="mb-0">
                                <?php foreach ($_SESSION['error_detalle'] as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <?php unset($_SESSION['error_detalle']); ?>
                <?php endif; ?>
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
                    <?php if (empty($clases)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay clases registradas. <a href="clases.php?vista=crear" class="alert-link">Crear la primera</a> o importa un archivo CSV.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Grado</th>
                                        <th>Área</th>
                                        <th>Estándar</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($clases as $clase): ?>
                                    <tr>
                                        <td><?php echo $clase['id']; ?></td>
                                        <td><?php echo htmlspecialchars($clase['nombre_clase']); ?></td>
                                        <td><?php echo htmlspecialchars($clase['grado_nombre'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($clase['area_nombre'] ?? 'N/A'); ?></td>
                                        <td>
                                            <div class="content-preview">
                                                <?php echo htmlspecialchars($clase['estandar'] ?? 'N/A'); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="clases.php?vista=ver&id=<?php echo $clase['id']; ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="clases.php?vista=editar&id=<?php echo $clase['id']; ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                                                <i class="formulario fa-edit"></i>
                                            </a>
                                            <a href="clases.php?vista=eliminar&id=<?php echo $clase['id']; ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar esta clase?')">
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
                        <?php echo $vista === 'crear' ? 'Nueva' : 'Editar'; ?> Clase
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
                            <div class="col-md-4 mb-3">
                                <label for="nombre_clase" class="form-label required-field">Nombre de la Clase</label>
                                <input type="text" class="form-control" id="nombre_clase" name="nombre_clase" 
                                       value="<?php echo htmlspecialchars($clase['nombre_clase'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="grado_id" class="form-label required-field">Grado</label>
                                <select class="form-select" id="grado_id" name="grado_id" required>
                                    <option value="">Seleccionar grado...</option>
                                    <?php foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['id']; ?>" 
                                                <?php echo ($clase['grado_id'] ?? '') == $grado['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grado['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="area_id" class="form-label required-field">Área</label>
                                <select class="form-select" id="area_id" name="area_id" required>
                                    <option value="">Seleccionar área...</option>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?php echo $area['id']; ?>" 
                                                <?php echo ($clase['area_id'] ?? '') == $area['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($area['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="estandar" class="form-label">Estándar</label>
                                <textarea class="form-control" id="estandar" name="estandar" rows="3"><?php echo htmlspecialchars($clase['estandar'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="contenidos_generales" class="form-label">Contenidos Generales</label>
                                <textarea class="form-control" id="contenidos_generales" name="contenidos_generales" rows="3"><?php echo htmlspecialchars($clase['contenidos_generales'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="contenidos_especificos" class="form-label">Contenidos Específicos</label>
                                <textarea class="form-control" id="contenidos_especificos" name="contenidos_especificos" rows="3"><?php echo htmlspecialchars($clase['contenidos_especificos'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="dba" class="form-label">DBA (Derechos Básicos de Aprendizaje)</label>
                                <textarea class="form-control" id="dba" name="dba" rows="3"><?php echo htmlspecialchars($clase['dba'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="ods" class="form-label">ODS (Objetivos de Desarrollo Sostenible)</label>
                                <textarea class="form-control" id="ods" name="ods" rows="3"><?php echo htmlspecialchars($clase['ods'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="aprendizajes" class="form-label">Aprendizajes</label>
                                <textarea class="form-control" id="aprendizajes" name="aprendizajes" rows="3"><?php echo htmlspecialchars($clase['aprendizajes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12 mb-3">
                                <label for="evidencias_aprendizaje" class="form-label">Evidencias de Aprendizaje</label>
                                <textarea class="form-control" id="evidencias_aprendizaje" name="evidencias_aprendizaje" rows="3"><?php echo htmlspecialchars($clase['evidencias_aprendizaje'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>
                                    <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?>
                                </button>
                                <a href="clases.php?vista=listar" class="btn btn-secondary">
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
                SELECT c.*, g.nombre as grado_nombre, a.nombre as area_nombre
                FROM clase c 
                LEFT JOIN grados g ON c.grado_id = g.id 
                LEFT JOIN areas a ON c.area_id = a.id 
                WHERE c.id = ?
            ");
            $stmt->execute([$id]);
            $clase = $stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-eye me-2"></i>Ver Detalles de la Clase</h4>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>ID:</strong> <?php echo $clase['id']; ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Nombre:</strong> <?php echo htmlspecialchars($clase['nombre_clase']); ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Grado:</strong> <?php echo htmlspecialchars($clase['grado_nombre'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Área:</strong> <?php echo htmlspecialchars($clase['area_nombre'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>Estándar:</strong>
                            <p class="mt-1"><?php echo nl2br(htmlspecialchars($clase['estandar'] ?? 'N/A')); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>Contenidos Generales:</strong>
                            <p class="mt-1"><?php echo nl2br(htmlspecialchars($clase['contenidos_generales'] ?? 'N/A')); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>Contenidos Específicos:</strong>
                            <p class="mt-1"><?php echo nl2br(htmlspecialchars($clase['contenidos_especificos'] ?? 'N/A')); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>DBA (Derechos Básicos de Aprendizaje):</strong>
                            <p class="mt-1"><?php echo nl2br(htmlspecialchars($clase['dba'] ?? 'N/A')); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>ODS (Objetivos de Desarrollo Sostenible):</strong>
                            <p class="mt-1"><?php echo nl2br(htmlspecialchars($clase['ods'] ?? 'N/A')); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>Aprendizajes:</strong>
                            <p class="mt-1"><?php echo nl2br(htmlspecialchars($clase['aprendizajes'] ?? 'N/A')); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-12">
                            <strong>Evidencias de Aprendizaje:</strong>
                            <p class="mt-1"><?php echo nl2br(htmlspecialchars($clase['evidencias_aprendizaje'] ?? 'N/A')); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Fecha de Creación:</strong> <?php echo date('d/m/Y H:i', strtotime($clase['created_at'])); ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <a href="clases.php?vista=editar&id=<?php echo $clase['id']; ?>" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i>
                                Editar
                            </a>
                            <a href="clases.php?vista=listar" class="btn btn-secondary">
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