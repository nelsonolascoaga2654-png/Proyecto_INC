<?php
// admin/psicologia/piar/seguimiento.php - Seguimiento de PIAR (Decreto 1421/2017 MEN Colombia)
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
define('ROOT_PATH', dirname(dirname(dirname(dirname(__FILE__)))));

require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';

if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 3) . '/index.php'); exit(); }
$rol_usuario = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol_usuario, ['admin', 'psicologo', 'psicólogo', 'coordinador'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 3) . '/unauthorized.php'); exit();
}

$page_padre = $rol_usuario === 'admin' ? 'admin_dashboard.php' :
              ($rol_usuario === 'coordinador' ? 'coordinador_dashboard.php' : 'psicologo_dashboard.php');
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$usuario_id = (int)($_SESSION['user_id'] ?? 0);
$piar_id = (int)($_GET['piar_id'] ?? 0);
$msg = '';

if (!$piar_id) { header('Location: gestion_piar.php?vista=listar'); exit(); }

try {
    $db = Database::getInstance()->getConnection();

    // Datos del PIAR
    $stmt = $db->prepare("SELECT p.*, e.primer_nombre, e.primer_apellido, e.identificacion
                          FROM piar_principal p
                          LEFT JOIN estudiantes e ON p.estudiante_id = e.id
                          WHERE p.id = ?");
    $stmt->execute([$piar_id]);
    $piar = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$piar) { header('Location: gestion_piar.php?vista=listar'); exit(); }

    // Guardar nuevo seguimiento
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
        } else {
            $stmt = $db->prepare("INSERT INTO piar_seguimiento
                (piar_id, fecha_seguimiento, responsable_id, avances_logrados, dificultades_presentadas, estrategias_ajustadas, recomendaciones, proxima_revision)
                VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $piar_id, $_POST['fecha_seguimiento'], $usuario_id,
                $_POST['avances_logrados'] ?? '', $_POST['dificultades_presentadas'] ?? null,
                $_POST['estrategias_ajustadas'] ?? null, $_POST['recomendaciones'] ?? null,
                $_POST['proxima_revision'] ?: null
            ]);
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Seguimiento registrado correctamente.</div>';
        }
    }

    // Listar seguimientos
    $stmt = $db->prepare("SELECT s.*, u.nombre, u.apellido
                          FROM piar_seguimiento s
                          LEFT JOIN usuarios u ON s.responsable_id = u.id
                          WHERE s.piar_id = ?
                          ORDER BY s.fecha_seguimiento DESC");
    $stmt->execute([$piar_id]);
    $seguimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('piar_seguimiento: ' . $e->getMessage());
    $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    $piar = null;
    $seguimientos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Seguimiento PIAR · CIN</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
  --cin-primary:#C8102E; --cin-primary-dark:#8E0A1E; --cin-primary-soft:rgba(200,16,46,0.08);
  --cin-gold:#F5C518; --cin-blue:#00338D; --cin-cream:#FFFDF5; --cin-bg:#FAF8F2;
  --cin-text:#1A1A1A; --cin-muted:#6B7280; --cin-border:#E5E0D5; --cin-card:#FFFFFF;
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
.alert-cin { padding:12px 14px; border-radius:8px; margin-bottom:14px; font-size:0.88rem; border-left:3px solid var(--cin-primary); background:#FFF5F5; color:var(--cin-primary-dark); }
.alert-cin.ok { border-left-color:#15803d; background:#F0FDF4; color:#14532d; }
.info-est { background:var(--cin-cream); border:1px solid var(--cin-border); border-radius:10px; padding:14px 18px; margin-bottom:18px; font-size:0.92rem; }
.info-est strong { color:var(--cin-primary); }
.empty { text-align:center; padding:36px; color:var(--cin-muted); }
.empty i { font-size:2.2rem; color:var(--cin-border); margin-bottom:10px; }
.timeline-item { background:var(--cin-cream); border:1px solid var(--cin-border); border-radius:10px; padding:16px 18px; margin-bottom:12px; }
.timeline-item .head { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:8px; }
.timeline-item .fecha { font-weight:700; color:var(--cin-primary); }
.timeline-item .resp { font-size:0.82rem; color:var(--cin-muted); }
.timeline-item .field { margin-bottom:8px; }
.timeline-item .field-label { font-size:0.78rem; font-weight:600; color:var(--cin-muted); text-transform:uppercase; letter-spacing:0.4px; }
.timeline-item .field-val { font-size:0.9rem; color:var(--cin-text); }
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-chart-line"></i></div>
    <div>
      <h1>Seguimiento PIAR</h1>
      <p>Registro periódico de avances, dificultades y ajustes · Decreto 1421 de 2017</p>
    </div>
  </div>

  <?php echo $msg; ?>

  <?php if ($piar): ?>
  <div class="info-est">
    <strong>Estudiante:</strong> <?php echo htmlspecialchars(($piar['primer_nombre'] ?? '').' '.($piar['primer_apellido'] ?? '')); ?>
    · <strong>Identificación:</strong> <?php echo htmlspecialchars($piar['identificacion'] ?? '—'); ?>
    · <strong>Código PIAR:</strong> <?php echo htmlspecialchars($piar['codigo_piar']); ?>
    · <strong>Estado:</strong> <?php echo htmlspecialchars($piar['estado']); ?>
  </div>
  <?php endif; ?>

  <div class="card-cin">
    <h3><i class="fas fa-plus me-2"></i>Nuevo Registro de Seguimiento</h3>
    <form method="POST" action="">
      <?php echo csrf_field(); ?>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Fecha de seguimiento *</label><input type="date" name="fecha_seguimiento" class="form-control" required value="<?php echo date('Y-m-d'); ?>"></div>
        <div class="col-md-4"><label class="form-label">Próxima revisión</label><input type="date" name="proxima_revision" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Responsable</label><input type="text" class="form-control" value="<?php echo htmlspecialchars($user_name); ?>" disabled></div>
        <div class="col-12"><label class="form-label">Avances logrados *</label><textarea name="avances_logrados" class="form-control" rows="2" required></textarea></div>
        <div class="col-12"><label class="form-label">Dificultades presentadas</label><textarea name="dificultades_presentadas" class="form-control" rows="2"></textarea></div>
        <div class="col-12"><label class="form-label">Estrategias ajustadas</label><textarea name="estrategias_ajustadas" class="form-control" rows="2"></textarea></div>
        <div class="col-12"><label class="form-label">Recomendaciones</label><textarea name="recomendaciones" class="form-control" rows="2"></textarea></div>
      </div>
      <div class="mt-3">
        <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar Seguimiento</button>
      </div>
    </form>
  </div>

  <div class="card-cin">
    <h3><i class="fas fa-history me-2"></i>Historial de Seguimientos (<?php echo count($seguimientos); ?>)</h3>
    <?php if (empty($seguimientos)): ?>
      <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay seguimientos registrados</h4><p>El primer seguimiento aparecerá aquí cuando se registre.</p></div>
    <?php else: ?>
      <?php foreach ($seguimientos as $s): ?>
        <div class="timeline-item">
          <div class="head">
            <span class="fecha"><i class="fas fa-calendar me-1"></i><?php echo date('d/m/Y', strtotime($s['fecha_seguimiento'])); ?></span>
            <span class="resp">Responsable: <?php echo htmlspecialchars(($s['nombre'] ?? '').' '.($s['apellido'] ?? '')); ?> · <?php echo date('H:i', strtotime($s['created_at'])); ?></span>
          </div>
          <?php if (!empty($s['avances_logrados'])): ?>
            <div class="field"><div class="field-label">Avances logrados</div><div class="field-val"><?php echo nl2br(htmlspecialchars($s['avances_logrados'])); ?></div></div>
          <?php endif; ?>
          <?php if (!empty($s['dificultades_presentadas'])): ?>
            <div class="field"><div class="field-label">Dificultades presentadas</div><div class="field-val"><?php echo nl2br(htmlspecialchars($s['dificultades_presentadas'])); ?></div></div>
          <?php endif; ?>
          <?php if (!empty($s['estrategias_ajustadas'])): ?>
            <div class="field"><div class="field-label">Estrategias ajustadas</div><div class="field-val"><?php echo nl2br(htmlspecialchars($s['estrategias_ajustadas'])); ?></div></div>
          <?php endif; ?>
          <?php if (!empty($s['recomendaciones'])): ?>
            <div class="field"><div class="field-label">Recomendaciones</div><div class="field-val"><?php echo nl2br(htmlspecialchars($s['recomendaciones'])); ?></div></div>
          <?php endif; ?>
          <?php if (!empty($s['proxima_revision'])): ?>
            <div class="field"><div class="field-label">Próxima revisión</div><div class="field-val"><?php echo date('d/m/Y', strtotime($s['proxima_revision'])); ?></div></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
