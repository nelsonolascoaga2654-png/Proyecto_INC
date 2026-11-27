<?php
// psico/piar_listar.php - Lista PIAR para Psicólogo / Admin / Coordinador
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/database.php';

if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }

$rol_usuario = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol_usuario, ['admin', 'psicologo', 'psicólogo', 'coordinador'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}

$page_padre = $rol_usuario === 'admin' ? 'admin_dashboard.php' :
              ($rol_usuario === 'coordinador' ? 'coordinador_dashboard.php' : 'psicologo_dashboard.php');
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');

try {
    $db = Database::getInstance()->getConnection();
    // LEFT JOIN para no romper si faltan datos en docentes
    $stmt = $db->prepare("
        SELECT p.*, e.primer_nombre, e.primer_apellido, e.identificacion,
               u.nombre as docente_nombre, u.apellido as docente_apellido,
               pe.nombre as periodo_nombre
        FROM piar_principal p
        LEFT JOIN estudiantes e ON p.estudiante_id = e.id
        LEFT JOIN usuarios u ON p.docente_responsable_id = u.id
        LEFT JOIN periodo pe ON p.periodo_academico_id = pe.id
        ORDER BY p.fecha_elaboracion DESC
    ");
    $stmt->execute();
    $piar_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->query("SELECT id, primer_nombre, primer_apellido, identificacion FROM estudiantes WHERE estado='Matriculado' ORDER BY primer_apellido");
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->query("SELECT id, nombre FROM periodo ORDER BY id");
    $periodos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('piar_listar: ' . $e->getMessage());
    $piar_list = [];
    $estudiantes = [];
    $periodos = [];
    $error_db = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lista PIAR · CIN</title>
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
.main { padding:24px; max-width:1400px; margin:0 auto; }
.page-head { display:flex; align-items:center; gap:14px; margin-bottom:22px; }
.page-head .icon-box { width:48px; height:48px; border-radius:12px; background:var(--cin-primary-soft); color:var(--cin-primary); display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
.page-head h1 { font-size:1.45rem; font-weight:700; margin:0; color:var(--cin-text); }
.page-head p { font-size:0.88rem; color:var(--cin-muted); margin:0; }
.card-cin { background:var(--cin-card); border:1px solid var(--cin-border); border-radius:14px; box-shadow:0 4px 14px rgba(0,0,0,0.05); padding:24px; margin-bottom:22px; }
.card-cin h3 { font-size:1.05rem; font-weight:700; margin:0 0 18px; color:var(--cin-text); border-bottom:1px solid var(--cin-border); padding-bottom:10px; }
.btn-cin { background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%); color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:0.9rem; font-weight:600; cursor:pointer; box-shadow:0 6px 16px rgba(200,16,46,0.22); transition:all 0.2s; text-decoration:none; display:inline-block; }
.btn-cin:hover { transform:translateY(-1px); color:#fff; box-shadow:0 10px 22px rgba(200,16,46,0.32); }
.btn-cin.btn-sec { background:#fff; color:var(--cin-primary); border:1px solid var(--cin-border); box-shadow:none; }
.btn-cin.btn-sec:hover { background:var(--cin-primary-soft); color:var(--cin-primary); }
.btn-cin.btn-sm { padding:6px 12px; font-size:0.8rem; }
.table { width:100%; border-collapse:collapse; font-size:0.88rem; }
.table th { background:var(--cin-cream); color:var(--cin-text); font-weight:600; padding:10px 12px; border-bottom:1px solid var(--cin-border); text-align:left; font-size:0.82rem; text-transform:uppercase; letter-spacing:0.5px; }
.table td { padding:10px 12px; border-bottom:1px solid var(--cin-border); }
.table tr:hover td { background:var(--cin-primary-soft); }
.badge { display:inline-block; padding:4px 10px; border-radius:999px; font-size:0.74rem; font-weight:600; }
.b-activo { background:#D4EDDA; color:#155724; }
.b-proceso { background:#FFF3CD; color:#856404; }
.b-finalizado { background:#D1ECF1; color:#0C5460; }
.b-suspendido { background:#F8D7DA; color:#721C24; }
.alert-cin { padding:12px 14px; border-radius:8px; margin-bottom:14px; font-size:0.88rem; border-left:3px solid var(--cin-primary); background:#FFF5F5; color:var(--cin-primary-dark); }
.alert-cin.ok { border-left-color:#15803d; background:#F0FDF4; color:#14532d; }
.empty { text-align:center; padding:36px; color:var(--cin-muted); }
.empty i { font-size:2.2rem; color:var(--cin-border); margin-bottom:10px; }
.form-label { font-size:0.85rem; font-weight:500; color:var(--cin-text); margin-bottom:6px; }
.form-control,.form-select { border:1px solid var(--cin-border); border-radius:8px; padding:9px 12px; font-size:0.92rem; }
.form-control:focus,.form-select:focus { border-color:var(--cin-primary); box-shadow:0 0 0 3px var(--cin-primary-soft); outline:none; }
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-universal-access"></i></div>
    <div>
      <h1>Lista PIAR</h1>
      <p>Planes Individualizados de Ajustes Razonables (Decreto 1421 de 2017 - MEN Colombia).</p>
    </div>
  </div>

  <?php if (!empty($error_db)): ?>
    <div class="alert-cin"><i class="fas fa-exclamation-circle me-1"></i>Error de base de datos: <?php echo htmlspecialchars($error_db); ?></div>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-center mb-3" style="flex-wrap:wrap; gap:12px;">
    <a href="../admin/psicologia/piar/gestion_piar.php?vista=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Nuevo PIAR</a>
  </div>

  <div class="card-cin">
    <h3><i class="fas fa-list me-2"></i>PIAR Registrados (<?php echo count($piar_list); ?>)</h3>
    <?php if (empty($piar_list)): ?>
      <div class="empty">
        <i class="fas fa-folder-open"></i>
        <h4 style="color:var(--cin-text);font-weight:600;">No hay PIAR registrados</h4>
        <p>Crea el primer PIAR con el botón "Nuevo PIAR".</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Código</th><th>Estudiante</th><th>Identificación</th><th>Docente responsable</th>
              <th>Periodo</th><th>Fecha</th><th>Estado</th><th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($piar_list as $p): ?>
              <tr>
                <td><?php echo htmlspecialchars($p['codigo_piar'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars(($p['primer_nombre'] ?? '').' '.($p['primer_apellido'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars($p['identificacion'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars(($p['docente_nombre'] ?? '').' '.($p['docente_apellido'] ?? '') ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($p['periodo_nombre'] ?? '—'); ?></td>
                <td><?php echo !empty($p['fecha_elaboracion']) ? date('d/m/Y', strtotime($p['fecha_elaboracion'])) : '—'; ?></td>
                <td>
                  <?php
                    $est = $p['estado'] ?? '';
                    $cls = 'b-' . strtolower(str_replace(' ', '', $est));
                  ?>
                  <span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($est); ?></span>
                </td>
                <td>
                  <div class="btn-group">
                    <a href="../admin/psicologia/piar/piar_anexo1.php?piar_id=<?php echo (int)$p['id']; ?>" class="btn-cin btn-sm btn-sec" title="Anexo 1 - Diagnóstico"><i class="fas fa-file-medical"></i></a>
                    <a href="../admin/psicologia/piar/gestion_piar.php?vista=editar&id=<?php echo (int)$p['id']; ?>" class="btn-cin btn-sm btn-sec" title="Anexo 2 - Pedagógico"><i class="fas fa-file-alt"></i></a>
                    <a href="../admin/psicologia/piar/gestion_piar.php?vista=editar&id=<?php echo (int)$p['id']; ?>" class="btn-cin btn-sm btn-sec" title="Anexo 3 - Compromisos"><i class="fas fa-file-contract"></i></a>
                    <a href="../admin/psicologia/piar/seguimiento.php?piar_id=<?php echo (int)$p['id']; ?>" class="btn-cin btn-sm btn-sec" title="Seguimiento"><i class="fas fa-chart-line"></i></a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
