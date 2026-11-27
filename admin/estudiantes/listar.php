<?php
// Configuración de errores
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';

if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
require_role('Admin');

$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
$page_title = "Gestión de Estudiantes";
$rol_actual = strtolower($_SESSION['user_role'] ?? '');
$pagina_padre = 'admin_dashboard.php';

try {
    $database = Database::getInstance();
    $db = $database->getConnection();

    $vista = $_GET['vista'] ?? 'listar';
    $id = (int)($_GET['id'] ?? 0);
    $success_message = $_SESSION['success_message'] ?? '';
    $error_message = $_SESSION['error_message'] ?? '';
    unset($_SESSION['success_message'], $_SESSION['error_message']);

    // --- PROCESAR CREAR ESTUDIANTE CON ACUDIENTE + USUARIO AUTOMÁTICO ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'crear_con_acudiente') {
        try {
            $db->beginTransaction();

            // 1. Crear acudiente
            $stmt_acu = $db->prepare("INSERT INTO acudientes
                (tipo_identificacion, identificacion, primer_apellido, segundo_apellido, primer_nombre, segundo_nombre, parentesco, celular, email)
                VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt_acu->execute([
                $_POST['acu_tipo_identificacion'] ?? null,
                $_POST['acu_identificacion'] ?? null,
                $_POST['acu_primer_apellido'] ?? '',
                $_POST['acu_segundo_apellido'] ?? null,
                $_POST['acu_primer_nombre'] ?? '',
                $_POST['acu_segundo_nombre'] ?? null,
                $_POST['acu_parentesco'] ?? null,
                $_POST['acu_celular'] ?? null,
                $_POST['acu_email'] ?? null,
            ]);
            $acudiente_id = $db->lastInsertId();

            // 2. Crear estudiante
            $stmt_est = $db->prepare("INSERT INTO estudiantes
                (tipo_identificacion, identificacion, primer_nombre, segundo_nombre, primer_apellido, segundo_apellido,
                 email_personal, sede_id, grado_id, grupo_id, jornada_id, nivel_id, fecha_matricula, estado, codigo_estudiante)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Matriculado',?)");
            $codigo_est = 'EST-' . date('Y') . '-' . str_pad((string)rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            $stmt_est->execute([
                $_POST['tipo_identificacion'] ?? 'TI',
                $_POST['identificacion'],
                $_POST['primer_nombre'],
                $_POST['segundo_nombre'] ?? null,
                $_POST['primer_apellido'],
                $_POST['segundo_apellido'] ?? null,
                $_POST['email'] ?? null,
                $_POST['sede_id'] ?: null,
                $_POST['grado_id'] ?: null,
                $_POST['grupo_id'] ?: null,
                $_POST['jornada_id'] ?: null,
                $_POST['nivel_id'] ?: null,
                date('Y-m-d'),
                $codigo_est,
            ]);
            $estudiante_id = $db->lastInsertId();

            // 3. Vincular estudiante con acudiente (principal)
            $stmt_vinc = $db->prepare("INSERT INTO estudiante_acudiente (estudiante_id, acudiente_id, principal) VALUES (?, ?, 1)");
            $stmt_vinc->execute([$estudiante_id, $acudiente_id]);

            // 4. Crear usuario automático con rol estudiante (rol_id=5)
            $usuario_login = $_POST['identificacion']; // usuario = número de identificación
            $password_generada = 'CIN' . date('Y') . '!'; // contraseña inicial predecible
            $password_hash = password_hash($password_generada, PASSWORD_DEFAULT);

            // Verificar que no exista el usuario
            $stmt_chk = $db->prepare("SELECT id FROM usuarios WHERE usuario = ?");
            $stmt_chk->execute([$usuario_login]);
            if ($stmt_chk->fetch()) {
                // Ya existe, no crear duplicado
                $usuario_id = null;
            } else {
                $stmt_usr = $db->prepare("INSERT INTO usuarios
                    (nombre, apellido, usuario, password, rol_id, email, status, estudiante_id)
                    VALUES (?,?,?,?,5,?,'Activo',?)");
                $stmt_usr->execute([
                    $_POST['primer_nombre'] . ' ' . ($_POST['segundo_nombre'] ?? ''),
                    $_POST['primer_apellido'] . ' ' . ($_POST['segundo_apellido'] ?? ''),
                    $usuario_login,
                    $password_hash,
                    $_POST['email'] ?? null,
                    $estudiante_id,
                ]);
                $usuario_id = $db->lastInsertId();
            }

            $db->commit();
            $_SESSION['success_message'] = "Estudiante creado con éxito. Usuario generado: <strong>$usuario_login</strong> · Contraseña inicial: <strong>$password_generada</strong> (debe cambiarse al primer ingreso).";
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['error_message'] = "Error al crear estudiante: " . $e->getMessage();
        }
        header("Location: listar.php?vista=listar");
        exit();
    }

    // --- PROCESAR VINCULAR ACUDIENTE EXISTENTE ---
    if (isset($_POST['action']) && $_POST['action'] === 'vincular_acudiente') {
        try {
            $stmt = $db->prepare("INSERT INTO estudiante_acudiente (estudiante_id, acudiente_id, principal) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['estudiante_id'], $_POST['acudiente_id'], isset($_POST['principal']) ? 1 : 0]);
            $_SESSION['success_message'] = "Acudiente vinculado correctamente";
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error al vincular: " . $e->getMessage();
        }
        header("Location: listar.php?vista=listar");
        exit();
    }

    // --- ELIMINAR ---
    if ($vista === 'eliminar' && $id) {
        try {
            // 1. Obtener el usuario_id vinculado antes de eliminar
            $stmt_get = $db->prepare("SELECT id, identificacion FROM estudiantes WHERE id = ?");
            $stmt_get->execute([$id]);
            $est_data = $stmt_get->fetch(PDO::FETCH_ASSOC);

            // 2. Eliminar relaciones estudiante-acudiente
            $stmt = $db->prepare("DELETE FROM estudiante_acudiente WHERE estudiante_id = ?");
            $stmt->execute([$id]);

            // 3. Eliminar el usuario vinculado (por estudiante_id o por usuario = identificación)
            if ($est_data && !empty($est_data['identificacion'])) {
                $stmt = $db->prepare("DELETE FROM usuarios WHERE estudiante_id = ? OR usuario = ?");
                $stmt->execute([$id, $est_data['identificacion']]);
            } else {
                $stmt = $db->prepare("DELETE FROM usuarios WHERE estudiante_id = ?");
                $stmt->execute([$id]);
            }

            // 4. Eliminar el estudiante (DELETE real, no soft delete)
            $stmt = $db->prepare("DELETE FROM estudiantes WHERE id = ?");
            $stmt->execute([$id]);

            $_SESSION['success_message'] = "Estudiante eliminado completamente (incluye usuario vinculado)";
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error: " . $e->getMessage();
        }
        header("Location: listar.php?vista=listar");
        exit();
    }

    // --- EDITAR (modificar datos del estudiante + usuario vinculado) ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'editar_estudiante') {
        try {
            $est_id = (int)$_POST['estudiante_id'];
            // 1. Actualizar estudiante
            $stmt = $db->prepare("UPDATE estudiantes SET
                tipo_identificacion = ?, identificacion = ?, primer_nombre = ?, segundo_nombre = ?,
                primer_apellido = ?, segundo_apellido = ?, email_personal = ?,
                sede_id = ?, grado_id = ?, grupo_id = ?, jornada_id = ?, nivel_id = ?
                WHERE id = ?");
            $stmt->execute([
                $_POST['tipo_identificacion'] ?? 'TI',
                $_POST['identificacion'],
                $_POST['primer_nombre'],
                $_POST['segundo_nombre'] ?? null,
                $_POST['primer_apellido'],
                $_POST['segundo_apellido'] ?? null,
                $_POST['email'] ?? null,
                $_POST['sede_id'] ?: null,
                $_POST['grado_id'] ?: null,
                $_POST['grupo_id'] ?: null,
                $_POST['jornada_id'] ?: null,
                $_POST['nivel_id'] ?: null,
                $est_id
            ]);

            // 2. Actualizar el usuario vinculado (nombre, apellido, email, usuario)
            $nombre_completo = trim($_POST['primer_nombre'] . ' ' . ($_POST['segundo_nombre'] ?? ''));
            $apellido_completo = trim($_POST['primer_apellido'] . ' ' . ($_POST['segundo_apellido'] ?? ''));
            $stmt_usr = $db->prepare("UPDATE usuarios SET
                nombre = ?, apellido = ?, usuario = ?, email = ?
                WHERE estudiante_id = ?");
            $stmt_usr->execute([
                $nombre_completo,
                $apellido_completo,
                $_POST['identificacion'],
                $_POST['email'] ?? null,
                $est_id
            ]);

            $_SESSION['success_message'] = "Estudiante y usuario actualizados correctamente";
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error al editar: " . $e->getMessage();
        }
        header("Location: listar.php?vista=listar");
        exit();
    }

    // --- FILTROS: sede, grado, curso ---
    $where_clauses = ["(e.estado = 'Matriculado' OR e.estado IS NULL)"];
    $params = [];
    if (!empty($_GET['filtro_sede'])) { $where_clauses[] = "e.sede_id = ?"; $params[] = (int)$_GET['filtro_sede']; }
    if (!empty($_GET['filtro_grado'])) { $where_clauses[] = "e.grado_id = ?"; $params[] = (int)$_GET['filtro_grado']; }
    if (!empty($_GET['filtro_grupo'])) { $where_clauses[] = "e.grupo_id = ?"; $params[] = (int)$_GET['filtro_grupo']; }
    if (!empty($_GET['filtro_busqueda'])) {
        $where_clauses[] = "(e.identificacion LIKE ? OR e.primer_nombre LIKE ? OR e.primer_apellido LIKE ? OR e.codigo_estudiante LIKE ?)";
        $term = '%' . $_GET['filtro_busqueda'] . '%';
        $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
    }
    $sql_where = " WHERE " . implode(' AND ', $where_clauses);

    $sql = "SELECT e.*, s.nombre as sede_nombre, n.nombre as nivel_nombre, j.nombre as jornada_nombre,
                   g.nombre as grado_nombre, gr.nombre as grupo_nombre
            FROM estudiantes e
            LEFT JOIN sede s ON e.sede_id = s.id
            LEFT JOIN nivel n ON e.nivel_id = n.id
            LEFT JOIN jornada j ON e.jornada_id = j.id
            LEFT JOIN grados g ON e.grado_id = g.id
            LEFT JOIN grupos gr ON e.grupo_id = gr.id
            $sql_where
            ORDER BY e.grado_id, gr.nombre, e.primer_apellido, e.primer_nombre";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Datos para selects
    $sedes = $db->query("SELECT id, nombre FROM sede ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    $niveles = $db->query("SELECT id, nombre FROM nivel ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $grados = $db->query("SELECT id, nombre FROM grados ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    $grupos = $db->query("SELECT id, nombre FROM grupos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    $jornadas = $db->query("SELECT id, nombre FROM jornada ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    $acudientes = $db->query("SELECT id, identificacion, primer_nombre, primer_apellido FROM acudientes ORDER BY primer_apellido")->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Error en listar.php (Estudiantes): " . $e->getMessage());
    $estudiantes = [];
    $sedes = $niveles = $grados = $grupos = $jornadas = $acudientes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> · CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --cin-primary: #C8102E;
            --cin-primary-dark: #8E0A1E;
            --cin-primary-soft: rgba(200,16,46,0.08);
            --cin-gold: #F5C518;
            --cin-blue: #00338D;
            --cin-cream: #FFFDF5;
            --cin-bg: #FAF8F2;
            --cin-text: #1A1A1A;
            --cin-muted: #6B7280;
            --cin-border: #E5E0D5;
            --cin-card: #FFFFFF;
        }
        * { box-sizing: border-box; }
        body { margin:0; font-family:'Inter','Segoe UI',sans-serif; background:var(--cin-bg); color:var(--cin-text); }
        .top-bar { background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%); color:#fff; padding:14px 24px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 4px 14px rgba(200,16,46,0.18); position:sticky; top:0; z-index:1030; }
        .top-bar .brand { display:flex; align-items:center; gap:10px; text-decoration:none; color:#fff; font-weight:800; letter-spacing:1px; font-size:1.1rem; }
        .top-bar .brand .mark { width:32px; height:32px; background:#fff; color:var(--cin-primary); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:0.9rem; }
        .top-bar .actions { display:flex; gap:10px; }
        .top-bar .btn-back { background:rgba(255,255,255,0.18); color:#fff; border:1px solid rgba(255,255,255,0.25); padding:7px 14px; border-radius:8px; text-decoration:none; font-size:0.85rem; font-weight:500; }
        .top-bar .btn-back:hover { background:rgba(255,255,255,0.30); color:#fff; }
        .main { padding:24px; max-width:1400px; margin:0 auto; }
        .page-head { display:flex; align-items:center; gap:14px; margin-bottom:22px; }
        .page-head .icon-box { width:48px; height:48px; border-radius:12px; background:var(--cin-primary-soft); color:var(--cin-primary); display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
        .page-head h1 { font-size:1.45rem; font-weight:700; margin:0; color:var(--cin-text); }
        .page-head p { font-size:0.88rem; color:var(--cin-muted); margin:0; }
        .card-cin { background:var(--cin-card); border:1px solid var(--cin-border); border-radius:14px; box-shadow:0 4px 14px rgba(0,0,0,0.05); padding:24px; margin-bottom:22px; }
        .card-cin h3 { font-size:1.05rem; font-weight:700; margin:0 0 18px; color:var(--cin-text); border-bottom:1px solid var(--cin-border); padding-bottom:10px; }
        .form-label { font-size:0.85rem; font-weight:500; color:var(--cin-text); margin-bottom:6px; }
        .form-control, .form-select { border:1px solid var(--cin-border); border-radius:8px; padding:9px 12px; font-size:0.92rem; color:var(--cin-text); background:#fff; }
        .form-control:focus, .form-select:focus { border-color:var(--cin-primary); box-shadow:0 0 0 3px var(--cin-primary-soft); outline:none; }
        .btn-cin { background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%); color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:0.9rem; font-weight:600; cursor:pointer; box-shadow:0 6px 16px rgba(200,16,46,0.22); transition:all 0.2s; text-decoration:none; display:inline-block; }
        .btn-cin:hover { transform:translateY(-1px); color:#fff; box-shadow:0 10px 22px rgba(200,16,46,0.32); }
        .btn-cin.btn-sec { background:#fff; color:var(--cin-primary); border:1px solid var(--cin-border); box-shadow:none; }
        .btn-cin.btn-sec:hover { background:var(--cin-primary-soft); color:var(--cin-primary); }
        .btn-cin.btn-sm { padding:6px 12px; font-size:0.8rem; }
        .table { width:100%; border-collapse:collapse; font-size:0.88rem; }
        .table th { background:var(--cin-cream); color:var(--cin-text); font-weight:600; padding:10px 12px; border-bottom:1px solid var(--cin-border); text-align:left; font-size:0.82rem; text-transform:uppercase; letter-spacing:0.5px; }
        .table td { padding:10px 12px; border-bottom:1px solid var(--cin-border); }
        .table tr:hover td { background:var(--cin-primary-soft); }
        .alert-cin { padding:12px 14px; border-radius:8px; margin-bottom:14px; font-size:0.88rem; border-left:3px solid var(--cin-primary); background:#FFF5F5; color:var(--cin-primary-dark); }
        .alert-cin.ok { border-left-color:#15803d; background:#F0FDF4; color:#14532d; }
        .filter-bar { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px; margin-bottom:18px; }
        .empty { text-align:center; padding:36px; color:var(--cin-muted); }
        .empty i { font-size:2.2rem; color:var(--cin-border); margin-bottom:10px; }
        .badge-cin { display:inline-block; padding:4px 10px; border-radius:999px; font-size:0.74rem; font-weight:600; background:var(--cin-primary-soft); color:var(--cin-primary); }
        .form-section { background:var(--cin-cream); border-radius:10px; padding:16px; margin-bottom:16px; border:1px solid var(--cin-border); }
        .form-section h4 { font-size:0.92rem; font-weight:700; color:var(--cin-primary); margin:0 0 14px; padding-bottom:8px; border-bottom:1px solid var(--cin-border); }
    </style>
</head>
<body>
<div class="main">
    <div class="page-head">
        <div class="icon-box"><i class="fas fa-user-graduate"></i></div>
        <div>
            <h1>Gestión de Estudiantes</h1>
            <p>Crear estudiantes con acudiente y usuario automático. Listar por sede, grado o curso.</p>
        </div>
    </div>

    <?php if ($success_message): ?>
        <div class="alert-cin ok"><i class="fas fa-check-circle me-1"></i><?php echo $success_message; ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert-cin"><i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if ($vista === 'crear'): ?>
        <!-- FORMULARIO CREAR ESTUDIANTE CON ACUDIENTE + USUARIO AUTOMÁTICO -->
        <div class="card-cin">
            <h3><i class="fas fa-user-plus me-2"></i>Nuevo Estudiante (con acudiente y usuario automático)</h3>
            <form method="POST" action="listar.php?vista=listar">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="crear_con_acudiente">

                <div class="form-section">
                    <h4><i class="fas fa-id-card me-2"></i>Datos del Estudiante</h4>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Tipo de documento *</label>
                            <select name="tipo_identificacion" class="form-select" required>
                                <option value="TI">Tarjeta de Identidad</option>
                                <option value="CC">Cédula de Ciudadanía</option>
                                <option value="RC">Registro Civil</option>
                                <option value="CE">Cédula de Extranjería</option>
                                <option value="PS">Pasaporte</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Número de documento *</label>
                            <input type="text" name="identificacion" class="form-control" required pattern="[0-9]+" title="Solo números">
                            <small class="text-muted">Se usará como usuario de acceso.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Primer nombre *</label>
                            <input type="text" name="primer_nombre" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Segundo nombre</label>
                            <input type="text" name="segundo_nombre" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Primer apellido *</label>
                            <input type="text" name="primer_apellido" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Segundo apellido</label>
                            <input type="text" name="segundo_apellido" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Email personal</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sede</label>
                            <select name="sede_id" class="form-select">
                                <option value="">Seleccione...</option>
                                <?php foreach ($sedes as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Grado</label>
                            <select name="grado_id" class="form-select">
                                <option value="">Seleccione...</option>
                                <?php foreach ($grados as $g): ?>
                                    <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Grupo / Curso</label>
                            <select name="grupo_id" class="form-select">
                                <option value="">Seleccione...</option>
                                <?php foreach ($grupos as $g): ?>
                                    <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Jornada</label>
                            <select name="jornada_id" class="form-select">
                                <option value="">Seleccione...</option>
                                <?php foreach ($jornadas as $j): ?>
                                    <option value="<?php echo $j['id']; ?>"><?php echo htmlspecialchars($j['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Nivel</label>
                            <select name="nivel_id" class="form-select">
                                <option value="">Seleccione...</option>
                                <?php foreach ($niveles as $n): ?>
                                    <option value="<?php echo $n['id']; ?>"><?php echo htmlspecialchars($n['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h4><i class="fas fa-user-friends me-2"></i>Datos del Acudiente</h4>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Tipo de documento</label>
                            <select name="acu_tipo_identificacion" class="form-select">
                                <option value="CC">Cédula de Ciudadanía</option>
                                <option value="CE">Cédula de Extranjería</option>
                                <option value="TI">Tarjeta de Identidad</option>
                                <option value="PS">Pasaporte</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Número de documento</label>
                            <input type="text" name="acu_identificacion" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Primer nombre</label>
                            <input type="text" name="acu_primer_nombre" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Segundo nombre</label>
                            <input type="text" name="acu_segundo_nombre" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Primer apellido</label>
                            <input type="text" name="acu_primer_apellido" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Segundo apellido</label>
                            <input type="text" name="acu_segundo_apellido" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Parentesco</label>
                            <select name="acu_parentesco" class="form-select">
                                <option value="">Seleccione...</option>
                                <option value="Madre">Madre</option>
                                <option value="Padre">Padre</option>
                                <option value="Abuelo/a">Abuelo/a</option>
                                <option value="Tío/a">Tío/a</option>
                                <option value="Hermano/a">Hermano/a</option>
                                <option value="Tutor legal">Tutor legal</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Celular</label>
                            <input type="text" name="acu_celular" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="acu_email" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="alert-cin" style="background:#FFF8E1; border-left-color:var(--cin-gold); color:#8B6914;">
                    <i class="fas fa-info-circle me-1"></i>
                    Al guardar, se creará automáticamente el usuario con rol <strong>Estudiante</strong>. Usuario: número de documento. Contraseña inicial: <strong>CIN&lt;año&gt;!</strong>.
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Crear Estudiante</button>
                    <a href="?vista=listar" class="btn-cin btn-sec"><i class="fas fa-times me-1"></i>Cancelar</a>
                </div>
            </form>
        </div>

    <?php else: ?>
        <!-- VISTA LISTAR CON FILTROS -->
        <div class="d-flex justify-content-between align-items-center mb-3" style="flex-wrap:wrap; gap:12px;">
            <a href="?vista=crear" class="btn-cin"><i class="fas fa-user-plus me-1"></i>Nuevo Estudiante</a>
            <form method="GET" class="filter-bar" style="flex:1; min-width:300px;">
                <select name="filtro_sede" class="form-select">
                    <option value="">Todas las sedes</option>
                    <?php foreach ($sedes as $s): ?>
                        <option value="<?php echo $s['id']; ?>" <?php echo ($_GET['filtro_sede'] ?? '') == $s['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="filtro_grado" class="form-select">
                    <option value="">Todos los grados</option>
                    <?php foreach ($grados as $g): ?>
                        <option value="<?php echo $g['id']; ?>" <?php echo ($_GET['filtro_grado'] ?? '') == $g['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="filtro_grupo" class="form-select">
                    <option value="">Todos los cursos</option>
                    <?php foreach ($grupos as $g): ?>
                        <option value="<?php echo $g['id']; ?>" <?php echo ($_GET['filtro_grupo'] ?? '') == $g['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="filtro_busqueda" class="form-control" placeholder="Buscar por nombre o documento..." value="<?php echo htmlspecialchars($_GET['filtro_busqueda'] ?? ''); ?>">
                <button type="submit" class="btn-cin btn-sec"><i class="fas fa-filter me-1"></i>Filtrar</button>
            </form>
        </div>

        <div class="card-cin">
            <h3><i class="fas fa-list me-2"></i>Estudiantes Registrados (<?php echo count($estudiantes); ?>)</h3>
            <?php if (empty($estudiantes)): ?>
                <div class="empty">
                    <i class="fas fa-folder-open"></i>
                    <h4 style="color:var(--cin-text); font-weight:600;">No hay estudiantes registrados</h4>
                    <p>Crea el primer estudiante con el botón "Nuevo Estudiante".</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Documento</th>
                                <th>Nombre completo</th>
                                <th>Sede</th>
                                <th>Grado</th>
                                <th>Curso</th>
                                <th>Jornada</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estudiantes as $e): ?>
                                <tr>
                                    <td><span class="badge-cin"><?php echo htmlspecialchars($e['codigo_estudiante'] ?? '—'); ?></span></td>
                                    <td><?php echo htmlspecialchars($e['identificacion']); ?></td>
                                    <td><?php echo htmlspecialchars(($e['primer_nombre'] ?? '').' '.($e['segundo_nombre'] ?? '').' '.($e['primer_apellido'] ?? '').' '.($e['segundo_apellido'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars($e['sede_nombre'] ?? '—'); ?></td>
                                    <td><?php echo htmlspecialchars($e['grado_nombre'] ?? '—'); ?></td>
                                    <td><?php echo htmlspecialchars($e['grupo_nombre'] ?? '—'); ?></td>
                                    <td><?php echo htmlspecialchars($e['jornada_nombre'] ?? '—'); ?></td>
                                    <td>
                                        <a href="estudiante_acudiente.php?estudiante_id=<?php echo (int)$e['id']; ?>" class="btn-cin btn-sm btn-sec" title="Vincular acudiente"><i class="fas fa-link"></i></a>
                                        <button type="button" class="btn-cin btn-sm btn-sec" title="Editar" onclick="editarEstudiante(<?php echo (int)$e['id']; ?>)"><i class="fas fa-edit"></i></button>
                                        <a href="?vista=eliminar&id=<?php echo (int)$e['id']; ?>" class="btn-cin btn-sm btn-sec" title="Eliminar" onclick="return confirm('¿Eliminar estudiante y su usuario? Esta acción no se puede deshacer.')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Editar Estudiante -->
<div id="modalEditar" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:#C8102E;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Editar Estudiante</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="listar.php?vista=listar" id="formEditar">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="editar_estudiante">
                    <input type="hidden" name="estudiante_id" id="edit_estudiante_id">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Tipo doc.</label>
                            <select name="tipo_identificacion" id="edit_tipo_id" class="form-select">
                                <option value="TI">TI</option><option value="CC">CC</option>
                                <option value="RC">RC</option><option value="CE">CE</option>
                            </select>
                        </div>
                        <div class="col-md-3"><label class="form-label">N° documento *</label><input type="text" name="identificacion" id="edit_identificacion" class="form-control" required></div>
                        <div class="col-md-3"><label class="form-label">Primer nombre *</label><input type="text" name="primer_nombre" id="edit_pnombre" class="form-control" required></div>
                        <div class="col-md-3"><label class="form-label">Segundo nombre</label><input type="text" name="segundo_nombre" id="edit_snombre" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Primer apellido *</label><input type="text" name="primer_apellido" id="edit_papellido" class="form-control" required></div>
                        <div class="col-md-3"><label class="form-label">Segundo apellido</label><input type="text" name="segundo_apellido" id="edit_sapellido" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" id="edit_email" class="form-control"></div>
                        <div class="col-md-3">
                            <label class="form-label">Sede</label>
                            <select name="sede_id" id="edit_sede" class="form-select">
                                <option value="">—</option>
                                <?php foreach ($sedes as $s): ?><option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['nombre']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Grado</label>
                            <select name="grado_id" id="edit_grado" class="form-select">
                                <option value="">—</option>
                                <?php foreach ($grados as $g): ?><option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Grupo</label>
                            <select name="grupo_id" id="edit_grupo" class="form-select">
                                <option value="">—</option>
                                <?php foreach ($grupos as $g): ?><option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Jornada</label>
                            <select name="jornada_id" id="edit_jornada" class="form-select">
                                <option value="">—</option>
                                <?php foreach ($jornadas as $j): ?><option value="<?php echo $j['id']; ?>"><?php echo htmlspecialchars($j['nombre']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Nivel</label>
                            <select name="nivel_id" id="edit_nivel" class="form-select">
                                <option value="">—</option>
                                <?php foreach ($niveles as $n): ?><option value="<?php echo $n['id']; ?>"><?php echo htmlspecialchars($n['nombre']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3 d-flex gap-2">
                        <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar cambios</button>
                        <button type="button" class="btn-cin btn-sec" data-bs-dismiss="modal">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Datos de estudiantes en JSON para el modal de editar
const estudiantesData = <?php
    $est_json = [];
    foreach ($estudiantes as $e) {
        $est_json[] = [
            'id' => (int)$e['id'],
            'tipo_identificacion' => $e['tipo_identificacion'] ?? 'TI',
            'identificacion' => $e['identificacion'] ?? '',
            'primer_nombre' => $e['primer_nombre'] ?? '',
            'segundo_nombre' => $e['segundo_nombre'] ?? '',
            'primer_apellido' => $e['primer_apellido'] ?? '',
            'segundo_apellido' => $e['segundo_apellido'] ?? '',
            'email_personal' => $e['email_personal'] ?? '',
            'sede_id' => $e['sede_id'] ?? '',
            'grado_id' => $e['grado_id'] ?? '',
            'grupo_id' => $e['grupo_id'] ?? '',
            'jornada_id' => $e['jornada_id'] ?? '',
            'nivel_id' => $e['nivel_id'] ?? '',
        ];
    }
    echo json_encode($est_json);
?>;

function editarEstudiante(id) {
    const est = estudiantesData.find(e => e.id === id);
    if (!est) { alert('Estudiante no encontrado'); return; }
    document.getElementById('edit_estudiante_id').value = est.id;
    document.getElementById('edit_tipo_id').value = est.tipo_identificacion;
    document.getElementById('edit_identificacion').value = est.identificacion;
    document.getElementById('edit_pnombre').value = est.primer_nombre;
    document.getElementById('edit_snombre').value = est.segundo_nombre || '';
    document.getElementById('edit_papellido').value = est.primer_apellido;
    document.getElementById('edit_sapellido').value = est.segundo_apellido || '';
    document.getElementById('edit_email').value = est.email_personal || '';
    if (est.sede_id) document.getElementById('edit_sede').value = est.sede_id;
    if (est.grado_id) document.getElementById('edit_grado').value = est.grado_id;
    if (est.grupo_id) document.getElementById('edit_grupo').value = est.grupo_id;
    if (est.jornada_id) document.getElementById('edit_jornada').value = est.jornada_id;
    if (est.nivel_id) document.getElementById('edit_nivel').value = est.nivel_id;
    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
    modal.show();
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
