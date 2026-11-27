<?php
// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors',1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';

if (!is_logged_in()) { 
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); 
    exit(); 
}
require_role('Admin');

 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $page_title = "Gestión de Docentes";

try {
    $database = Database::getInstance();    $db = $database->getConnection();
    
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Consulta principal con joins y filtros
    $where = []; $params = [];
    if (!empty($_GET['filtro_sede'])) { $where[] = "d.sede_id = ?"; $params[] = (int)$_GET['filtro_sede']; }
    if (!empty($_GET['filtro_nivel'])) { $where[] = "EXISTS (SELECT 1 FROM carga c JOIN grados g ON c.grado_id = g.id WHERE c.usuario_id = d.usuario_id AND g.nivel_id = ?)"; $params[] = (int)$_GET['filtro_nivel']; }
    if (!empty($_GET['filtro_busqueda'])) {
        $where[] = "(d.identificacion LIKE ? OR d.primer_nombre LIKE ? OR d.primer_apellido LIKE ? OR d.email LIKE ?)";
        $term = '%' . $_GET['filtro_busqueda'] . '%';
        $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
    }
    $sql_where = $where ? " WHERE " . implode(' AND ', $where) : "";

    $sql = "SELECT DISTINCT d.*, 
            u.email as user_email, u.usuario as user_login,
            s.nombre as sede_nombre, 
            j.nombre as jornada_nombre
            FROM docentes d 
            LEFT JOIN usuarios u ON d.usuario_id = u.id 
            LEFT JOIN sede s ON d.sede_id = s.id 
            LEFT JOIN jornada j ON d.jornada_id = j.id 
            $sql_where
            ORDER BY d.primer_apellido, d.primer_nombre";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Datos para los Selects
    $stmt = $db->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre_completo FROM usuarios WHERE rol_id = 2 AND status = 'Activo'");
    $usuarios = $db->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre_completo, usuario FROM usuarios WHERE rol_id = 2 AND status = 'Activo'")->fetchAll(PDO::FETCH_ASSOC);
    
    $sedes = $db->query("SELECT * FROM sede")->fetchAll(PDO::FETCH_ASSOC);
    $jornadas = $db->query("SELECT * FROM jornada")->fetchAll(PDO::FETCH_ASSOC);
    $niveles = $db->query("SELECT * FROM nivel ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

    $docente = null;
    $usuario_actual = []; // Para guardar datos del usuario vinculado en modo editar
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM docentes WHERE id = ?");
        $stmt->execute([$id]);
        $docente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si el docente tiene usuario vinculado, traer sus datos
        if ($docente && !empty($docente['usuario_id'])) {
            $stmt_u = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
            $stmt_u->execute([$docente['usuario_id']]);
            $usuario_actual = $stmt_u->fetch(PDO::FETCH_ASSOC);
        }
    }
    
} catch (Exception $e) {
    error_log("Error en listar.php (Docentes): " . $e->getMessage());
    $docentes = [];
}

// Procesar Formulario (Guardar/Editar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 1. Guardar Datos en Tabla Docentes
        $campos = [
            'usuario_id', 'tipo_id', 'identificacion', 'primer_apellido', 'segundo_apellido',
            'primer_nombre', 'segundo_nombre', 'direccion', 'barrio', 'telefono', 'celular',
            'tipo_sangre', 'email', 'email_institucional', 'fecha_nacimiento', 'lugar_nacimiento',
            'genero', 'foto_url', 'sede_id', 'jornada_id', 'cargo', 'escalafon', 
            'horario_atencion', 'fecha_ingreso', 'experiencia_laboral', 'tipo_vinculacion', 'eps',
            'titulo_primaria', 'institucion_primaria', 'anio_primaria',
            'titulo_secundaria', 'institucion_secundaria', 'anio_secundaria',
            'titulo_pregrado', 'institucion_pregrado', 'anio_pregrado',
            'titulo_especializacion', 'institucion_especializacion', 'anio_especializacion',
            'titulo_maestria', 'institucion_maestria', 'anio_maestria',
            'titulo_doctorado', 'institucion_doctorado', 'anio_doctorado',
            'maximo_nivel', 'formacion', 'capacitacion', 'habilidades', 'blog',
            'contacto1_nombre', 'contacto1_celular', 'ciudad_id', 'ciudad_nacimiento_id'
        ];

        $valores = [];
        $sql_set = [];
        
        foreach ($campos as $campo) {
            $val = isset($_POST[$campo]) ? $_POST[$campo] : null;
            if (in_array($campo, ['fecha_nacimiento', 'fecha_ingreso']) && empty($val)) { $val = null; }
            $valores[] = $val;
            $sql_set[] = "$campo = ?";
        }
        
        if ($vista === 'crear') {
            $placeholders = str_repeat('?,', count($campos)-1) . '?';
            $sql = "INSERT INTO docentes (" . implode(', ', $campos) . ") VALUES ($placeholders)";
            $stmt = $db->prepare($sql);
            $stmt->execute($valores);
            
            // Si es crear y se seleccionó un usuario con contraseña nueva, actualizar usuario
            if (!empty($_POST['usuario_id']) && !empty($_POST['nueva_password'])) {
                $hash = password_hash($_POST['nueva_password'], PASSWORD_DEFAULT);
                $db->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([$hash, $_POST['usuario_id']]);
            }

            $_SESSION['success_message'] = "Docente creado correctamente";
        } elseif ($vista === 'editar' && $id) {
            $valores[] = $id;
            $sql = "UPDATE docentes SET " . implode(', ', $sql_set) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute($valores);
            
            // 2. ACTUALIZAR USUARIO Y CONTRASEÑA (Si se proporcionaron)
            if (!empty($_POST['usuario_id'])) {
                $updates_user = [];
                $params_user = [];
                
                if (!empty($_POST['usuario_login'])) {
                    $updates_user[] = "usuario = ?";
                    $params_user[] = $_POST['usuario_login'];
                }
                
                if (!empty($_POST['nueva_password'])) {
                    $updates_user[] = "password = ?";
                    $params_user[] = password_hash($_POST['nueva_password'], PASSWORD_DEFAULT);
                }
                
                if (!empty($updates_user)) {
                    $params_user[] = $_POST['usuario_id'];
                    $sql_user = "UPDATE usuarios SET " . implode(', ', $updates_user) . " WHERE id = ?";
                    $db->prepare($sql_user)->execute($params_user);
                }
            }

            $_SESSION['success_message'] = "Docente actualizado correctamente";
        }
        
        header("Location: listar.php?vista=listar"); 
        exit();
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
        error_log("Error guardar docente: " . $e->getMessage());
    }
}

if ($vista === 'eliminar' && $id) {
    try {
        $stmt = $db->prepare("DELETE FROM docentes WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success_message'] = "Docente eliminado";
        header("Location: listar.php?vista=listar"); 
        exit();
    } catch (Exception $e) {
        $error_message = "No se puede eliminar (tiene registros relacionados).";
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
        .form-label { font-weight: 600; color: #495057; font-size: 0.9rem; }
        .nav-tabs .nav-link { color: #495057; font-weight: 500; }
        .nav-tabs .nav-link.active { color: #F70C19; font-weight: bold; border-top: 3px solid #F70C19; }
        .tab-pane { padding-top: 20px; }
        fieldset { border: 1px solid #e9ecef; border-radius: 0.5rem; padding: 1.5rem; margin-bottom: 1.5rem; background: #fff; }
        legend { font-size: 0.9rem; font-weight: bold; width: auto; padding: 0 10px; color: #F70C19; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-chalkboard-teacher me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong>
            </a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3"><i class="fas fa-user me-1"></i><?php echo $user_name; ?></span>
                <a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Vista LISTAR -->
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4><i class="fas fa-list me-2"></i>Lista de Docentes</h4>
                            <p class="text-muted mb-0">Registro completo de información personal y académica.</p>
                        </div>
                        <a href="listar.php?vista=crear" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-1"></i> Nuevo Docente
                        </a>
                    </div>
                </div>
            </div>
            
            <?php if(isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Barra de filtros -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-bold small mb-1"><i class="fas fa-search me-1"></i>Buscar</label>
                            <input type="text" name="filtro_busqueda" class="form-control" placeholder="Nombre, documento o email..." value="<?php echo htmlspecialchars($_GET['filtro_busqueda'] ?? ''); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small mb-1"><i class="fas fa-building me-1"></i>Sede</label>
                            <select name="filtro_sede" class="form-select">
                                <option value="">Todas las sedes</option>
                                <?php foreach ($sedes as $s): ?>
                                    <option value="<?php echo $s['id']; ?>" <?php echo ($_GET['filtro_sede'] ?? '') == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small mb-1"><i class="fas fa-sitemap me-1"></i>Nivel</label>
                            <select name="filtro_nivel" class="form-select">
                                <option value="">Todos los niveles</option>
                                <?php foreach ($niveles as $n): ?>
                                    <option value="<?php echo $n['id']; ?>" <?php echo ($_GET['filtro_nivel'] ?? '') == $n['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($n['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filtrar</button>
                            <a href="listar.php" class="btn btn-outline-secondary"><i class="fas fa-times"></i></a>
                        </div>
                    </form>
                    <div class="mt-2 text-muted small">
                        Mostrando <strong><?php echo count($docentes); ?></strong> docente(s)
                        <?php if (!empty($_GET['filtro_sede']) || !empty($_GET['filtro_nivel']) || !empty($_GET['filtro_busqueda'])): ?>
                            con filtros aplicados
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre Completo</th>
                                    <th>Identificación</th>
                                    <th>Email Institucional</th>
                                    <th>Asignatura/Cargo</th>
                                    <th>Sede</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($docentes)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4">
                                        <i class="fas fa-folder-open fa-2x mb-2 d-block"></i>
                                        No se encontraron docentes con los filtros aplicados.
                                    </td></tr>
                                <?php else: ?>
                                <?php foreach ($docentes as $d): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($d['primer_nombre'] . ' ' . $d['segundo_nombre']); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($d['primer_apellido'] . ' ' . $d['segundo_apellido']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($d['tipo_id'] . ' ' . $d['identificacion']); ?></td>
                                    <td><?php echo htmlspecialchars($d['email_institucional'] ?? $d['email']); ?></td>
                                    <td><?php echo htmlspecialchars($d['cargo'] ?? 'No asignado'); ?></td>
                                    <td><?php echo htmlspecialchars($d['sede_nombre'] ?? ''); ?></td>
                                    <td class="text-end">
                                        <a href="listar.php?vista=editar&id=<?php echo $d['id']; ?>" class="btn btn-sm btn-warning" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="listar.php?vista=eliminar&id=<?php echo $d['id']; ?>" class="btn btn-sm btn-danger" title="Eliminar" onclick="return confirm('¿Eliminar docente?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Vista CREAR / EDITAR CON PESTAÑAS -->
        <?php if ($vista === 'crear' || $vista === 'editar'): ?>
            <div class="row mb-3">
                <div class="col-12">
                    <a href="listar.php?vista=listar" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                    <h4 class="d-inline-block ms-3">
                        <i class="fas fa-<?php echo $vista === 'crear' ? 'user-plus' : 'user-edit'; ?> me-2"></i>
                        <?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> Docente
                    </h4>
                </div>
            </div>

            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header bg-white">
                    <ul class="nav nav-tabs card-header-tabs" id="docenteTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab1-tab" data-bs-toggle="tab" data-bs-target="#tab1" type="button" role="tab">1. Datos Personales</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab2-tab" data-bs-toggle="tab" data-bs-target="#tab2" type="button" role="tab">2. Usuario y Contacto</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab3-tab" data-bs-toggle="tab" data-bs-target="#tab3" type="button" role="tab">3. Información Laboral</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab4-tab" data-bs-toggle="tab" data-bs-target="#tab4" type="button" role="tab">4. Formación Académica</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab5-tab" data-bs-toggle="tab" data-bs-target="#tab5" type="button" role="tab">5. Extras</button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="tab-content" id="docenteTabsContent">
                            
                            <!-- TAB 1: DATOS PERSONALES -->
                            <div class="tab-pane fade show active" id="tab1" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Tipo ID</label>
                                        <select class="form-select" name="tipo_id">
                                            <option value="CC" <?php echo ($docente['tipo_id']??'')=='CC'?'selected':''; ?>>CC</option>
                                            <option value="CE" <?php echo ($docente['tipo_id']??'')=='CE'?'selected':''; ?>>CE</option>
                                            <option value="TI" <?php echo ($docente['tipo_id']??'')=='TI'?'selected':''; ?>>TI</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Identificación</label>
                                        <input type="text" class="form-control" name="identificacion" value="<?php echo htmlspecialchars($docente['identificacion']??''); ?>" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">1er Apellido</label>
                                        <input type="text" class="form-control" name="primer_apellido" value="<?php echo htmlspecialchars($docente['primer_apellido']??''); ?>" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">2do Apellido</label>
                                        <input type="text" class="form-control" name="segundo_apellido" value="<?php echo htmlspecialchars($docente['segundo_apellido']??''); ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">1er Nombre</label>
                                        <input type="text" class="form-control" name="primer_nombre" value="<?php echo htmlspecialchars($docente['primer_nombre']??''); ?>" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">2do Nombre</label>
                                        <input type="text" class="form-control" name="segundo_nombre" value="<?php echo htmlspecialchars($docente['segundo_nombre']??''); ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Fecha Nac</label>
                                        <input type="date" class="form-control" name="fecha_nacimiento" value="<?php echo $docente['fecha_nacimiento']??''; ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Género</label>
                                        <select class="form-select" name="genero">
                                            <option value="">Seleccione...</option>
                                            <option value="Masculino" <?php echo ($docente['genero']??'')=='Masculino'?'selected':''; ?>>Masculino</option>
                                            <option value="Femenino" <?php echo ($docente['genero']??'')=='Femenino'?'selected':''; ?>>Femenino</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Lugar Nacimiento</label>
                                        <input type="text" class="form-control" name="lugar_nacimiento" value="<?php echo htmlspecialchars($docente['lugar_nacimiento']??''); ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Tipo Sangre</label>
                                        <input type="text" class="form-control" name="tipo_sangre" value="<?php echo htmlspecialchars($docente['tipo_sangre']??''); ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Foto URL</label>
                                        <input type="text" class="form-control" name="foto_url" value="<?php echo htmlspecialchars($docente['foto_url']??''); ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: USUARIO Y CONTACTO -->
                            <div class="tab-pane fade" id="tab2" role="tabpanel">
                                <div class="alert alert-warning border">
                                    <h6 class="alert-heading"><i class="fas fa-user-shield me-2"></i>Vincular Usuario</h6>
                                    <p class="mb-2 small">Seleccione un usuario existente de la lista para vincularlo a este docente. Luego puede modificar sus datos de acceso abajo.</p>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Usuario del Sistema</label>
                                        <select class="form-select" name="usuario_id" id="usuario_select">
                                            <option value="">Seleccione usuario...</option>
                                            <?php foreach ($usuarios as $u): ?>
                                                <option value="<?php echo $u['id']; ?>" 
                                                        <?php echo (isset($docente['usuario_id']) && $docente['usuario_id'] == $u['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($u['nombre_completo']) . ' (' . htmlspecialchars($u['usuario']) . ')'; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- SECCIÓN MODIFICAR USUARIO Y CONTRASEÑA -->
                                <div id="modificar_usuario_div" class="card bg-light border-0 mt-3" style="display:<?php echo !empty($docente['usuario_id']) ? 'block' : 'none'; ?>;">
                                    <div class="card-body">
                                        <h6 class="fw-bold text-primary mb-3"><i class="fas fa-cog me-2"></i>Modificar Credenciales de Acceso</h6>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Nombre de Usuario (Login)</label>
                                                <input type="text" class="form-control" name="usuario_login" 
                                                       value="<?php echo htmlspecialchars($usuario_actual['usuario'] ?? ''); ?>">
                                                <small class="text-muted">Este es el nombre que usa para entrar al sistema.</small>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Nueva Contraseña</label>
                                                <input type="password" class="form-control" name="nueva_password" placeholder="Dejar vacío para mantener la actual">
                                                <small class="text-muted">Escriba solo si desea cambiarla.</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">
                                <h6 class="fw-bold mt-3 mb-2">Contacto</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Personal</label>
                                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($docente['email']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email Institucional</label>
                                        <input type="email" class="form-control" name="email_institucional" value="<?php echo htmlspecialchars($docente['email_institucional']??''); ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Teléfono</label>
                                        <input type="text" class="form-control" name="telefono" value="<?php echo htmlspecialchars($docente['telefono']??''); ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Celular</label>
                                        <input type="text" class="form-control" name="celular" value="<?php echo htmlspecialchars($docente['celular']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Dirección</label>
                                        <input type="text" class="form-control" name="direccion" value="<?php echo htmlspecialchars($docente['direccion']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Barrio</label>
                                        <input type="text" class="form-control" name="barrio" value="<?php echo htmlspecialchars($docente['barrio']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Blog / Web Personal</label>
                                        <input type="text" class="form-control" name="blog" value="<?php echo htmlspecialchars($docente['blog']??''); ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: INFORMACIÓN LABORAL -->
                            <div class="tab-pane fade" id="tab3" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Sede</label>
                                        <select class="form-select" name="sede_id">
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($sedes as $s): ?>
                                                <option value="<?php echo $s['id']; ?>" <?php echo (isset($docente['sede_id']) && $docente['sede_id'] == $s['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($s['nombre']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Jornada</label>
                                        <select class="form-select" name="jornada_id">
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($jornadas as $j): ?>
                                                <option value="<?php echo $j['id']; ?>" <?php echo (isset($docente['jornada_id']) && $docente['jornada_id'] == $j['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($j['nombre']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Fecha Ingreso</label>
                                        <input type="date" class="form-control" name="fecha_ingreso" value="<?php echo $docente['fecha_ingreso']??''; ?>">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Cargo</label>
                                        <input type="text" class="form-control" name="cargo" value="<?php echo htmlspecialchars($docente['cargo']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Escalafón</label>
                                        <input type="text" class="form-control" name="escalafon" value="<?php echo htmlspecialchars($docente['escalafon']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tipo Vinculación</label>
                                        <input type="text" class="form-control" name="tipo_vinculacion" value="<?php echo htmlspecialchars($docente['tipo_vinculacion']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Horario Atención</label>
                                        <input type="text" class="form-control" name="horario_atencion" value="<?php echo htmlspecialchars($docente['horario_atencion']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">EPS</label>
                                        <input type="text" class="form-control" name="eps" value="<?php echo htmlspecialchars($docente['eps']??''); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Experiencia Laboral (Años)</label>
                                        <input type="number" class="form-control" name="experiencia_laboral" value="<?php echo $docente['experiencia_laboral']??'0'; ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 4: FORMACIÓN ACADÉMICA (Completa) -->
                            <div class="tab-pane fade" id="tab4" role="tabpanel">
                                <fieldset><legend>Primaria</legend><div class="row">
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="titulo_primaria" value="<?php echo htmlspecialchars($docente['titulo_primaria']??''); ?>" placeholder="Título"></div>
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="institucion_primaria" value="<?php echo htmlspecialchars($docente['institucion_primaria']??''); ?>" placeholder="Institución"></div>
                                    <div class="col-md-2 mb-3"><input type="text" class="form-control" name="anio_primaria" value="<?php echo htmlspecialchars($docente['anio_primaria']??''); ?>" placeholder="Año"></div>
                                </div></fieldset>
                                <fieldset><legend>Secundaria (Bachillerato)</legend><div class="row">
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="titulo_secundaria" value="<?php echo htmlspecialchars($docente['titulo_secundaria']??''); ?>" placeholder="Título"></div>
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="institucion_secundaria" value="<?php echo htmlspecialchars($docente['institucion_secundaria']??''); ?>" placeholder="Institución"></div>
                                    <div class="col-md-2 mb-3"><input type="text" class="form-control" name="anio_secundaria" value="<?php echo htmlspecialchars($docente['anio_secundaria']??''); ?>" placeholder="Año"></div>
                                </div></fieldset>
                                <fieldset><legend>Pregrado</legend><div class="row">
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="titulo_pregrado" value="<?php echo htmlspecialchars($docente['titulo_pregrado']??''); ?>" placeholder="Título Profesional"></div>
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="institucion_pregrado" value="<?php echo htmlspecialchars($docente['institucion_pregrado']??''); ?>" placeholder="Universidad"></div>
                                    <div class="col-md-2 mb-3"><input type="text" class="form-control" name="anio_pregrado" value="<?php echo htmlspecialchars($docente['anio_pregrado']??''); ?>" placeholder="Año"></div>
                                </div></fieldset>
                                <fieldset><legend>Especialización</legend><div class="row">
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="titulo_especializacion" value="<?php echo htmlspecialchars($docente['titulo_especializacion']??''); ?>" placeholder="Título"></div>
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="institucion_especializacion" value="<?php echo htmlspecialchars($docente['institucion_especializacion']??''); ?>" placeholder="Institución"></div>
                                    <div class="col-md-2 mb-3"><input type="text" class="form-control" name="anio_especializacion" value="<?php echo htmlspecialchars($docente['anio_especializacion']??''); ?>" placeholder="Año"></div>
                                </div></fieldset>
                                <fieldset><legend>Maestría</legend><div class="row">
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="titulo_maestria" value="<?php echo htmlspecialchars($docente['titulo_maestria']??''); ?>" placeholder="Título"></div>
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="institucion_maestria" value="<?php echo htmlspecialchars($docente['institucion_maestria']??''); ?>" placeholder="Institución"></div>
                                    <div class="col-md-2 mb-3"><input type="text" class="form-control" name="anio_maestria" value="<?php echo htmlspecialchars($docente['anio_maestria']??''); ?>" placeholder="Año"></div>
                                </div></fieldset>
                                <fieldset><legend>Doctorado</legend><div class="row">
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="titulo_doctorado" value="<?php echo htmlspecialchars($docente['titulo_doctorado']??''); ?>" placeholder="Título"></div>
                                    <div class="col-md-4 mb-3"><input type="text" class="form-control" name="institucion_doctorado" value="<?php echo htmlspecialchars($docente['institucion_doctorado']??''); ?>" placeholder="Institución"></div>
                                    <div class="col-md-2 mb-3"><input type="text" class="form-control" name="anio_doctorado" value="<?php echo htmlspecialchars($docente['anio_doctorado']??''); ?>" placeholder="Año"></div>
                                </div></fieldset>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nivel Máximo Alcanzado</label>
                                        <input type="text" class="form-control" name="maximo_nivel" value="<?php echo htmlspecialchars($docente['maximo_nivel']??''); ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 5: EXTRAS -->
                            <div class="tab-pane fade" id="tab5" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-12 mb-3"><label class="form-label">Formación Adicional</label><textarea class="form-control" name="formacion" rows="2"><?php echo htmlspecialchars($docente['formacion']??''); ?></textarea></div>
                                    <div class="col-md-12 mb-3"><label class="form-label">Capacitaciones</label><textarea class="form-control" name="capacitacion" rows="2"><?php echo htmlspecialchars($docente['capacitacion']??''); ?></textarea></div>
                                    <div class="col-md-12 mb-3"><label class="form-label">Habilidades Específicas</label><textarea class="form-control" name="habilidades" rows="2"><?php echo htmlspecialchars($docente['habilidades']??''); ?></textarea></div>
                                </div>
                                <fieldset><legend>Contacto de Emergencia</legend><div class="row">
                                    <div class="col-md-6 mb-3"><label class="form-label">Nombre Contacto</label><input type="text" class="form-control" name="contacto1_nombre" value="<?php echo htmlspecialchars($docente['contacto1_nombre']??''); ?>"></div>
                                    <div class="col-md-3 mb-3"><label class="form-label">Celular Contacto</label><input type="text" class="form-control" name="contacto1_celular" value="<?php echo htmlspecialchars($docente['contacto1_celular']??''); ?>"></div>
                                </div></fieldset>
                            </div>

                        </div> <!-- Fin Tab Content -->
                        
                        <hr>
                        <div class="d-flex justify-content-between">
                            <a href="listar.php?vista=listar" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save me-2"></i>Guardar Información Completa
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle">
        <i class="fas fa-home"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar/Ocultar campos de usuario según la selección
        document.getElementById('usuario_select').addEventListener('change', function() {
            const div = document.getElementById('modificar_usuario_div');
            if (this.value) {
                div.style.display = 'block';
            } else {
                div.style.display = 'none';
            }
        });
    </script>
</body>
</html>