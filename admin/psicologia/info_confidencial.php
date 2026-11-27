<?php
// admin/psicologia/info_confidencial.php - Información confidencial de estudiantes
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';

if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol_usuario = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol_usuario, ['admin', 'psicologo', 'psicólogo', 'coordinador'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}

$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$usuario_id = (int)($_SESSION['user_id'] ?? 0);
$page_title = "Información Confidencial";

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $db = Database::getInstance()->getConnection();

    $vista = $_GET['vista'] ?? 'listar';
    $id = (int)($_GET['id'] ?? 0);

    // POST: crear / editar
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $error_message = "Token CSRF inválido.";
        } else {
            try {
                if ($vista === 'editar' && $id > 0) {
                    $stmt = $db->prepare("UPDATE psicologia_info_confidencial
                        SET estudiante_id = ?, tipo_informacion = ?, descripcion = ?, nivel_confidencialidad = ?, updated_at = NOW()
                        WHERE id = ?");
                    $stmt->execute([
                        (int)$_POST['estudiante_id'],
                        $_POST['tipo_informacion'] ?? 'Otros',
                        $_POST['descripcion'] ?? '',
                        $_POST['nivel_confidencialidad'] ?? 'Alto',
                        $id
                    ]);
                    $success_message = "Información actualizada.";
                } else {
                    $stmt = $db->prepare("INSERT INTO psicologia_info_confidencial
                        (estudiante_id, psicologo_id, fecha_registro, tipo_informacion, descripcion, nivel_confidencialidad)
                        VALUES (?, ?, CURDATE(), ?, ?, ?)");
                    $stmt->execute([
                        (int)$_POST['estudiante_id'],
                        $usuario_id,
                        $_POST['tipo_informacion'] ?? 'Otros',
                        $_POST['descripcion'] ?? '',
                        $_POST['nivel_confidencialidad'] ?? 'Alto'
                    ]);
                    $success_message = "Información confidencial registrada.";
                }
                $vista = 'listar';
            } catch (Throwable $e) {
                error_log("Error info_confidencial: " . $e->getMessage());
                $error_message = "Error al guardar: " . $e->getMessage();
            }
        }
    }

    // Eliminar
    if ($vista === 'eliminar' && $id > 0) {
        try {
            $stmt = $db->prepare("DELETE FROM psicologia_info_confidencial WHERE id = ?");
            $stmt->execute([$id]);
            $success_message = "Registro eliminado.";
        } catch (Throwable $e) {
            $error_message = "Error al eliminar: " . $e->getMessage();
        }
        header('Location: info_confidencial.php?vista=listar');
        exit();
    }

    $estudiantes = $db->query("SELECT id, identificacion, primer_nombre, primer_apellido FROM estudiantes WHERE estado='Matriculado' ORDER BY primer_apellido")->fetchAll(PDO::FETCH_ASSOC);

    // Listar
    $stmt = $db->prepare("SELECT i.*, e.primer_nombre, e.primer_apellido, e.identificacion, u.nombre as psicologo_nombre
                          FROM psicologia_info_confidencial i
                          LEFT JOIN estudiantes e ON i.estudiante_id = e.id
                          LEFT JOIN usuarios u ON i.psicologo_id = u.id
                          ORDER BY i.created_at DESC");
    $stmt->execute();
    $listado = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Editar: cargar
    $info = null;
    if ($vista === 'editar' && $id > 0) {
        $stmt = $db->prepare("SELECT * FROM psicologia_info_confidencial WHERE id = ?");
        $stmt->execute([$id]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$info) {
            $error_message = "Registro no encontrado.";
            $vista = 'listar';
        }
    }

    // Registrar acceso (auditoría)
    try {
        $stmt = $db->prepare("INSERT INTO auditoria_psicologia (usuario_id, accion, fecha_acceso, ip_address) VALUES (?, ?, NOW(), ?)");
        $stmt->execute([$usuario_id, 'Acceso a info confidencial', $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    } catch (Throwable $e) { /* silencioso */ }
} catch (Throwable $e) {
    error_log("Error info_confidencial: " . $e->getMessage());
    $error_message = "Error: " . $e->getMessage();
    $estudiantes = [];
    $listado = [];
    $info = null;
}

$page_padre = $rol_usuario === 'admin' ? 'admin_dashboard.php' :
              ($rol_usuario === 'coordinador' ? 'coordinador_dashboard.php' : 'psicologo_dashboard.php');
function vv($arr, $k, $d = '') { return htmlspecialchars($arr[$k] ?? $d); }
function opt($arr, $k, $v) { return (($arr[$k] ?? '') == $v) ? 'selected' : ''; }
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
.alert-cin.info { border-left-color:#00338D; background:#EFF6FF; color:#1E3A8A; }
.empty { text-align:center; padding:36px; color:var(--cin-muted); }
.empty i { font-size:2.2rem; color:var(--cin-border); margin-bottom:10px; }
.badge { display:inline-block; padding:4px 10px; border-radius:999px; font-size:0.74rem; font-weight:600; }
.b-muyalto { background:#F8D7DA; color:#721C24; }
.b-alto { background:#FFF3CD; color:#856404; }
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-lock"></i></div>
    <div>
      <h1>Información Confidencial</h1>
      <p>Registros de orientación escolar con nivel alto de confidencialidad.</p>
    </div>
  </div>

  <div class="alert-cin info">
    <i class="fas fa-shield-alt me-1"></i>
    <strong>Acceso auditado:</strong> Cada consulta a esta página queda registrada en la auditoría del sistema con tu usuario, fecha y dirección IP.
  </div>

  <?php if ($success_message): ?>
    <div class="alert-cin ok"><i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>
  <?php if ($error_message): ?>
    <div class="alert-cin"><i class="fas fa-exclamation-circle me-1"></i><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <?php if ($vista === 'crear' || $vista === 'editar'): ?>
    <div class="card-cin">
      <h3><i class="fas fa-<?php echo $vista === 'crear' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> registro confidencial</h3>
      <form method="POST" action="info_confidencial.php?vista=<?php echo $vista; ?>&id=<?php echo $id; ?>">
        <?php echo csrf_field(); ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Estudiante *</label>
            <select name="estudiante_id" class="form-select" required>
              <option value="">Seleccione...</option>
              <?php foreach ($estudiantes as $e): ?>
                <option value="<?php echo $e['id']; ?>" <?php echo opt($info, 'estudiante_id', $e['id']); ?>><?php echo htmlspecialchars($e['identificacion'].' · '.$e['primer_nombre'].' '.$e['primer_apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Tipo de información *</label>
            <select name="tipo_informacion" class="form-select" required>
              <option value="Historia Familiar" <?php echo opt($info, 'tipo_informacion', 'Historia Familiar'); ?>>Historia Familiar</option>
              <option value="Aspectos Emocionales" <?php echo opt($info, 'tipo_informacion', 'Aspectos Emocionales'); ?>>Aspectos Emocionales</option>
              <option value="Evaluaciones Psicológicas" <?php echo opt($info, 'tipo_informacion', 'Evaluaciones Psicológicas'); ?>>Evaluaciones Psicológicas</option>
              <option value="Diagnósticos" <?php echo opt($info, 'tipo_informacion', 'Diagnósticos'); ?>>Diagnósticos</option>
              <option value="Otros" <?php echo opt($info, 'tipo_informacion', 'Otros'); ?>>Otros</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Nivel de confidencialidad</label>
            <select name="nivel_confidencialidad" class="form-select">
              <option value="Alto" <?php echo opt($info, 'nivel_confidencialidad', 'Alto'); ?>>Alto</option>
              <option value="Muy Alto" <?php echo opt($info, 'nivel_confidencialidad', 'Muy Alto'); ?>>Muy Alto</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Descripción *</label>
            <textarea name="descripcion" class="form-control" rows="5" required><?php echo vv($info, 'descripcion'); ?></textarea>
          </div>
        </div>
        <div class="mt-3 d-flex gap-2">
          <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar</button>
          <a href="info_confidencial.php?vista=listar" class="btn-cin btn-sec"><i class="fas fa-times me-1"></i>Cancelar</a>
        </div>
      </form>
    </div>
  <?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
      <a href="info_confidencial.php?vista=crear" class="btn-cin"><i class="fas fa-plus me-1"></i>Nuevo registro</a>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-list me-2"></i>Registros confidenciales (<?php echo count($listado); ?>)</h3>
      <?php if (empty($listado)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay registros</h4><p>Crea el primer registro con el botón "Nuevo registro".</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead>
              <tr><th>Fecha</th><th>Estudiante</th><th>Tipo</th><th>Psicólogo</th><th>Nivel</th><th>Acciones</th></tr>
            </thead>
            <tbody>
              <?php foreach ($listado as $l): ?>
                <tr>
                  <td><?php echo !empty($l['fecha_registro']) ? date('d/m/Y', strtotime($l['fecha_registro'])) : '—'; ?></td>
                  <td><?php echo htmlspecialchars(($l['primer_nombre'] ?? '').' '.($l['primer_apellido'] ?? '')); ?></td>
                  <td><?php echo htmlspecialchars($l['tipo_informacion']); ?></td>
                  <td><?php echo htmlspecialchars($l['psicologo_nombre'] ?? '—'); ?></td>
                  <td><span class="badge <?php echo $l['nivel_confidencialidad'] === 'Muy Alto' ? 'b-muyalto' : 'b-alto'; ?>"><?php echo htmlspecialchars($l['nivel_confidencialidad']); ?></span></td>
                  <td>
                    <a href="info_confidencial.php?vista=editar&id=<?php echo (int)$l['id']; ?>" class="btn-cin btn-sm btn-sec"><i class="fas fa-edit"></i></a>
                    <a href="info_confidencial.php?vista=eliminar&id=<?php echo (int)$l['id']; ?>" class="btn-cin btn-sm btn-sec" onclick="return confirm('¿Eliminar este registro confidencial?')"><i class="fas fa-trash"></i></a>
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
