<?php
// docente/academica/diario.php - Diario de clases del docente
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol_usuario = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol_usuario, ['docente', 'admin', 'coordinador'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}

$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$docente_id = (int)($_SESSION['user_id'] ?? 0);
$page_title = "Diario de Clases";

// Mostrar mensajes de sesión
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $db = Database::getInstance()->getConnection();

    $vista = $_GET['vista'] ?? 'listar';
    $id = (int)($_GET['id'] ?? 0);

    // PROCESAR FORMULARIO POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $_SESSION['error_message'] = "Token CSRF inválido. Recarga la página.";
            header('Location: diario.php?vista=listar');
            exit();
        }
        try {
            if ($vista === 'crear') {
                $stmt = $db->prepare("
                    INSERT INTO diario (usuario_id, grado_id, area_id, tema, tarea, es_visible_coordinador, es_visible_estudiante)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $docente_id,
                    !empty($_POST['grado_id']) ? (int)$_POST['grado_id'] : null,
                    !empty($_POST['area_id']) ? (int)$_POST['area_id'] : null,
                    $_POST['tema'] ?? '',
                    $_POST['tarea'] ?? '',
                    isset($_POST['es_visible_coordinador']) ? 1 : 0,
                    isset($_POST['es_visible_estudiante']) ? 1 : 0,
                ]);
                $_SESSION['success_message'] = "Registro de diario creado correctamente.";
            } elseif ($vista === 'editar' && $id > 0) {
                $stmt = $db->prepare("
                    UPDATE diario SET
                        grado_id = ?, area_id = ?, tema = ?, tarea = ?,
                        es_visible_coordinador = ?, es_visible_estudiante = ?
                    WHERE id = ? AND usuario_id = ?
                ");
                $stmt->execute([
                    !empty($_POST['grado_id']) ? (int)$_POST['grado_id'] : null,
                    !empty($_POST['area_id']) ? (int)$_POST['area_id'] : null,
                    $_POST['tema'] ?? '',
                    $_POST['tarea'] ?? '',
                    isset($_POST['es_visible_coordinador']) ? 1 : 0,
                    isset($_POST['es_visible_estudiante']) ? 1 : 0,
                    $id,
                    $docente_id,
                ]);
                $_SESSION['success_message'] = "Registro de diario actualizado correctamente.";
            }
            header('Location: diario.php?vista=listar');
            exit();
        } catch (Throwable $e) {
            error_log("Error guardar diario: " . $e->getMessage());
            $error_message = "Error al guardar: " . $e->getMessage();
        }
    }

    // PROCESAR ELIMINACIÓN
    if ($vista === 'eliminar' && $id > 0) {
        try {
            $stmt = $db->prepare("DELETE FROM diario WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$id, $docente_id]);
            $_SESSION['success_message'] = "Registro eliminado.";
        } catch (Throwable $e) {
            $_SESSION['error_message'] = "Error al eliminar: " . $e->getMessage();
        }
        header('Location: diario.php?vista=listar');
        exit();
    }

    // Cargar listas
    $grados = $db->query("SELECT id, nombre FROM grados ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    $areas = $db->query("SELECT id, nombre FROM areas ORDER BY orden")->fetchAll(PDO::FETCH_ASSOC);

    // Cargar diarios del docente
    $stmt = $db->prepare("SELECT d.*, g.nombre as grado_nombre, a.nombre as area_nombre
                          FROM diario d
                          LEFT JOIN grados g ON d.grado_id = g.id
                          LEFT JOIN areas a ON d.area_id = a.id
                          WHERE d.usuario_id = ?
                          ORDER BY d.created_at DESC");
    $stmt->execute([$docente_id]);
    $diarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Editar: cargar registro
    $diario = null;
    if ($vista === 'editar' && $id > 0) {
        $stmt = $db->prepare("SELECT * FROM diario WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$id, $docente_id]);
        $diario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$diario) {
            $_SESSION['error_message'] = "No tienes permiso para editar este registro.";
            header('Location: diario.php?vista=listar');
            exit();
        }
    }

} catch (Throwable $e) {
    error_log("Error diario.php: " . $e->getMessage());
    $error_message = "Error de conexión: " . $e->getMessage();
    $grados = [];
    $areas = [];
    $diarios = [];
    $diario = null;
}
$page_padre = 'docente_dashboard.php';
function vv($arr, $k, $d = '') { return htmlspecialchars($arr[$k] ?? $d); }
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
  --cin-primary:#C8102E; --cin-primary-dark:#8E0A1E; --cin-primary-soft:rgba(200,16,46,0.08);
  --cin-cream:#FFFDF5; --cin-bg:#FAF8F2; --cin-text:#1A1A1A; --cin-muted:#6B7280;
  --cin-border:#E5E0D5; --cin-card:#FFFFFF;
}
* { box-sizing:border-box; }
body { margin:0; font-family:'Inter','Segoe UI',sans-serif; background:var(--cin-bg); color:var(--cin-text); }
.top-bar { background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%); color:#fff; padding:14px 24px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 4px 14px rgba(200,16,46,0.18); position:sticky; top:0; z-index:1030; }
.top-bar .brand { display:flex; align-items:center; gap:10px; text-decoration:none; color:#fff; font-weight:800; letter-spacing:1px; font-size:1.1rem; }
.top-bar .brand .mark { width:32px; height:32px; background:#fff; color:var(--cin-primary); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:0.9rem; }
.top-bar .actions { display:flex; gap:10px; }
.top-bar .btn-back { background:rgba(255,255,255,0.18); color:#fff; border:1px solid rgba(255,255,255,0.25); padding:7px 14px; border-radius:8px; text-decoration:none; font-size:0.85rem; font-weight:500; }
.top-bar .btn-back:hover { background:rgba(255,255,255,0.30); color:#fff; }
.main { padding:24px; max-width:1200px; margin:0 auto; }
.page-head { display:flex; align-items:center; gap:14px; margin-bottom:22px; }
.page-head .icon-box { width:48px; height:48px; border-radius:12px; background:var(--cin-primary-soft); color:var(--cin-primary); display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
.page-head h1 { font-size:1.45rem; font-weight:700; margin:0; color:var(--cin-text); }
.page-head p { font-size:0.88rem; color:var(--cin-muted); margin:0; }
.card-cin { background:var(--cin-card); border:1px solid var(--cin-border); border-radius:14px; box-shadow:0 4px 14px rgba(0,0,0,0.05); padding:24px; margin-bottom:22px; }
.card-cin h3 { font-size:1.05rem; font-weight:700; margin:0 0 18px; color:var(--cin-text); border-bottom:1px solid var(--cin-border); padding-bottom:10px; }
.form-label { font-size:0.85rem; font-weight:500; color:var(--cin-text); margin-bottom:6px; }
.form-control,.form-select { border:1px solid var(--cin-border); border-radius:8px; padding:9px 12px; font-size:0.92rem; }
.form-control:focus,.form-select:focus { border-color:var(--cin-primary); box-shadow:0 0 0 3px var(--cin-primary-soft); outline:none; }
.form-check-input:checked { background-color:var(--cin-primary); border-color:var(--cin-primary); }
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
.empty { text-align:center; padding:36px; color:var(--cin-muted); }
.empty i { font-size:2.2rem; color:var(--cin-border); margin-bottom:10px; }
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-journal-whills"></i></div>
    <div>
      <h1>Diario de Clases</h1>
      <p>Registro de temas y tareas por clase.</p>
    </div>
  </div>

  <?php if ($success_message): ?>
    <div class="alert-cin ok"><i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>
  <?php if ($error_message): ?>
    <div class="alert-cin"><i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <?php if ($vista === 'crear' || $vista === 'editar'): ?>
    <div class="card-cin">
      <h3><i class="fas fa-<?php echo $vista === 'crear' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> registro de diario</h3>
      <form method="POST" action="diario.php?vista=<?php echo $vista; ?>&id=<?php echo $id; ?>">
        <?php echo csrf_field(); ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Grado</label>
            <select name="grado_id" class="form-select">
              <option value="">Seleccione...</option>
              <?php foreach ($grados as $g): ?>
                <option value="<?php echo $g['id']; ?>" <?php echo (($diario['grado_id'] ?? '') == $g['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['nombre']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Área / Asignatura</label>
            <select name="area_id" class="form-select">
              <option value="">Seleccione...</option>
              <?php foreach ($areas as $a): ?>
                <option value="<?php echo $a['id']; ?>" <?php echo (($diario['area_id'] ?? '') == $a['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($a['nombre']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Tema</label>
            <textarea name="tema" class="form-control" rows="2"><?php echo vv($diario, 'tema'); ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label">Tarea / Actividades</label>
            <textarea name="tarea" class="form-control" rows="3"><?php echo vv($diario, 'tarea'); ?></textarea>
          </div>
          <div class="col-md-6">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="es_visible_coordinador" id="vc" <?php echo !empty($diario['es_visible_coordinador']) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="vc">Visible para coordinación</label>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="es_visible_estudiante" id="ve" <?php echo !empty($diario['es_visible_estudiante']) ? 'checked' : ''; ?>>
              <label class="form-check-label" for="ve">Visible para estudiantes</label>
            </div>
          </div>
        </div>
        <div class="mt-3 d-flex gap-2">
          <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar</button>
          <a href="diario.php?vista=listar" class="btn-cin btn-sec"><i class="fas fa-times me-1"></i>Cancelar</a>
        </div>
      </form>
    </div>
  <?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <a href="diario.php?vista=crear" class="btn-cin"><i class="fas fa-plus me-1"></i>Nuevo registro</a>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-list me-2"></i>Registros del diario (<?php echo count($diarios); ?>)</h3>
      <?php if (empty($diarios)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay registros</h4><p>Crea el primer registro con el botón "Nuevo registro".</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr><th>Fecha</th><th>Grado</th><th>Área</th><th>Tema</th><th>Visible</th><th>Acciones</th></tr>
            </thead>
            <tbody>
              <?php foreach ($diarios as $d): ?>
                <tr>
                  <td><?php echo date('d/m/Y H:i', strtotime($d['created_at'])); ?></td>
                  <td><?php echo htmlspecialchars($d['grado_nombre'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($d['area_nombre'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars(mb_substr($d['tema'] ?? '', 0, 50)); ?></td>
                  <td>
                    <?php if (!empty($d['es_visible_coordinador'])): ?><span style="color:#15803d;">Coord.</span> <?php endif; ?>
                    <?php if (!empty($d['es_visible_estudiante'])): ?><span style="color:#00338D;">Est.</span><?php endif; ?>
                  </td>
                  <td>
                    <a href="diario.php?vista=editar&id=<?php echo (int)$d['id']; ?>" class="btn-cin btn-sm btn-sec"><i class="fas fa-edit"></i></a>
                    <a href="diario.php?vista=eliminar&id=<?php echo (int)$d['id']; ?>" class="btn-cin btn-sm btn-sec" onclick="return confirm('¿Eliminar?')"><i class="fas fa-trash"></i></a>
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
</body>
</html>
