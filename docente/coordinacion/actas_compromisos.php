<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol, ['admin','coordinador','docente'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}
$pagina_padre = $rol === 'docente' ? 'docente_dashboard.php' : ($rol === 'coordinador' ? 'coordinador_dashboard.php' : 'admin_dashboard.php');
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$db = Database::getInstance()->getConnection();
$PAGE_TITLE = "Mis Actas de Compromisos";
function opt_sel($current, $val) { return ($current === $val) ? 'selected' : ''; }
function old_val($arr, $k, $d='') { return htmlspecialchars($arr[$k] ?? $d); }
function opt_checked($c, $v) { return ($c === $v) ? 'selected' : ''; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $PAGE_TITLE; ?> · CIN</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {{
  --cin-primary:#C8102E; --cin-primary-dark:#8E0A1E; --cin-primary-soft:rgba(200,16,46,0.08);
  --cin-gold:#F5C518; --cin-blue:#00338D; --cin-cream:#FFFDF5; --cin-bg:#FAF8F2;
  --cin-text:#1A1A1A; --cin-muted:#6B7280; --cin-border:#E5E0D5; --cin-card:#FFFFFF;
}}
*{{box-sizing:border-box;}}
body{{margin:0;font-family:'Inter','Segoe UI',sans-serif;background:var(--cin-bg);color:var(--cin-text);}}
.top-bar{{background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%);color:#fff;padding:14px 24px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 4px 14px rgba(200,16,46,0.18);position:sticky;top:0;z-index:1030;}}
.top-bar .brand{{display:flex;align-items:center;gap:10px;text-decoration:none;color:#fff;font-weight:800;letter-spacing:1px;font-size:1.1rem;}}
.top-bar .brand .mark{{width:32px;height:32px;background:#fff;color:var(--cin-primary);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:0.9rem;}}
.top-bar .actions{{display:flex;gap:10px;}}
.top-bar .btn-back{{background:rgba(255,255,255,0.18);color:#fff;border:1px solid rgba(255,255,255,0.25);padding:7px 14px;border-radius:8px;text-decoration:none;font-size:0.85rem;font-weight:500;}}
.top-bar .btn-back:hover{{background:rgba(255,255,255,0.30);color:#fff;}}
.main{{padding:24px;max-width:1400px;margin:0 auto;}}
.page-head{{display:flex;align-items:center;gap:14px;margin-bottom:22px;}}
.page-head .icon-box{{width:48px;height:48px;border-radius:12px;background:var(--cin-primary-soft);color:var(--cin-primary);display:flex;align-items:center;justify-content:center;font-size:1.3rem;}}
.page-head h1{{font-size:1.45rem;font-weight:700;margin:0;color:var(--cin-text);}}
.page-head p{{font-size:0.88rem;color:var(--cin-muted);margin:0;}}
.card-cin{{background:var(--cin-card);border:1px solid var(--cin-border);border-radius:14px;box-shadow:0 4px 14px rgba(0,0,0,0.05);padding:24px;margin-bottom:22px;}}
.card-cin h3{{font-size:1.05rem;font-weight:700;margin:0 0 18px;color:var(--cin-text);border-bottom:1px solid var(--cin-border);padding-bottom:10px;}}
.form-label{{font-size:0.85rem;font-weight:500;color:var(--cin-text);margin-bottom:6px;}}
.form-control,.form-select{{border:1px solid var(--cin-border);border-radius:8px;padding:9px 12px;font-size:0.92rem;color:var(--cin-text);background:#fff;}}
.form-control:focus,.form-select:focus{{border-color:var(--cin-primary);box-shadow:0 0 0 3px var(--cin-primary-soft);outline:none;}}
.btn-cin{{background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%);color:#fff;border:none;border-radius:8px;padding:10px 20px;font-size:0.9rem;font-weight:600;cursor:pointer;box-shadow:0 6px 16px rgba(200,16,46,0.22);transition:all 0.2s;}}
.btn-cin:hover{{transform:translateY(-1px);box-shadow:0 10px 22px rgba(200,16,46,0.32);}}
.btn-cin.btn-sec{{background:#fff;color:var(--cin-primary);border:1px solid var(--cin-border);box-shadow:none;}}
.btn-cin.btn-sec:hover{{background:var(--cin-primary-soft);}}
.btn-cin.btn-sm{{padding:6px 12px;font-size:0.8rem;}}
.table{{width:100%;border-collapse:collapse;font-size:0.88rem;}}
.table th{{background:var(--cin-cream);color:var(--cin-text);font-weight:600;padding:10px 12px;border-bottom:1px solid var(--cin-border);text-align:left;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.5px;}}
.table td{{padding:10px 12px;border-bottom:1px solid var(--cin-border);}}
.table tr:hover td{{background:var(--cin-primary-soft);}}
.badge{{display:inline-block;padding:4px 10px;border-radius:999px;font-size:0.74rem;font-weight:600;}}
.badge-pendiente,.badge-formulado{{background:#FFF3CD;color:#856404;}}
.badge-entregado,.badge-ejecucion{{background:#D1ECF1;color:#0C5460;}}
.badge-revisado,.badge-cumplido{{background:#D4EDDA;color:#155724;}}
.badge-requiere,.badge-incumplido,.badge-vencido{{background:#F8D7DA;color:#721C24;}}
.badge-vigente{{background:#D4EDDA;color:#155724;}}
.empty{{text-align:center;padding:36px;color:var(--cin-muted);}}
.empty i{{font-size:2.2rem;color:var(--cin-border);margin-bottom:10px;}}
.row-filtros{{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:18px;}}
.alert-cin{{padding:12px 14px;border-radius:8px;margin-bottom:14px;font-size:0.88rem;border-left:3px solid var(--cin-primary);background:#FFF5F5;color:var(--cin-primary-dark);}}
.alert-cin.ok{{border-left-color:#15803d;background:#F0FDF4;color:#14532d;}}
.muted{{color:var(--cin-muted);font-size:0.82rem;}}
@media (max-width:768px){{.top-bar{{flex-direction:column;gap:8px;}}.main{{padding:16px;}}}}
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-file-contract"></i></div>
    <div>
      <h1><?php echo $PAGE_TITLE; ?></h1>
      <p>Actas de compromisos que has suscrito con acudientes.</p>
    </div>
  </div>
<?php
$action = $_GET['action'] ?? 'listar';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO actas_compromisos
                (citacion_id, estudiante_id, acudiente_id, fecha_acta, lugar, responsable_id, compromisos, plazos, estado)
                VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $_POST['citacion_id'] ?: null, (int)$_POST['estudiante_id'], $_POST['acudiente_id'] ?: null,
                $_POST['fecha_acta'], $_POST['lugar'] ?? null, $_POST['responsable_id'] ?: null,
                $_POST['compromisos'], $_POST['plazos'] ?? null, $_POST['estado'] ?? 'Vigente'
            ]);
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Acta de compromiso registrada.</div>';
            $action = 'listar';
        } catch (Exception $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
$estudiantes = $db->query("SELECT e.id, e.identificacion, e.primer_nombre, e.primer_apellido FROM estudiantes e WHERE e.estado='Matriculado' ORDER BY e.primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
$acudientes = $db->query("SELECT id, primer_nombre, primer_apellido, identificacion FROM acudientes ORDER BY primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
$responsables = $db->query("SELECT id, nombre, apellido FROM usuarios WHERE rol_id IN (2,3) AND status='Activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$citacion_id_pre = (int)($_GET['citacion_id'] ?? 0);
$estudiante_id_pre = (int)($_GET['estudiante_id'] ?? 0);
?>
<?php echo $msg; ?>

<?php if ($action === 'nuevo'): ?>
<div class="card-cin">
  <h3><i class="fas fa-plus me-2"></i>Nueva Acta de Compromiso</h3>
  <form method="POST" action="?action=listar">
    <?php echo csrf_field(); ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Estudiante *</label>
        <select name="estudiante_id" class="form-select" required>
          <option value="">Seleccione...</option>
          <?php foreach ($estudiantes as $e): ?>
            <option value="<?php echo $e['id']; ?>" <?php echo opt_sel($estudiante_id_pre, $e['id']); ?>><?php echo htmlspecialchars($e['identificacion'].' · '.$e['primer_nombre'].' '.$e['primer_apellido']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Acudiente</label>
        <select name="acudiente_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($acudientes as $a): ?>
            <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['identificacion'].' · '.$a['primer_nombre'].' '.$a['primer_apellido']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Citación relacionada (opcional)</label>
        <input type="number" name="citacion_id" class="form-control" value="<?php echo $citacion_id_pre; ?>">
      </div>
      <div class="col-md-6"><label class="form-label">Lugar</label><input type="text" name="lugar" class="form-control" placeholder="Ej: Coordinación"></div>
      <div class="col-md-6"><label class="form-label">Fecha del acta *</label><input type="date" name="fecha_acta" class="form-control" required value="<?php echo date('Y-m-d'); ?>"></div>
      <div class="col-md-6">
        <label class="form-label">Responsable</label>
        <select name="responsable_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($responsables as $r): ?>
            <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['nombre'].' '.$r['apellido']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12"><label class="form-label">Compromisos *</label><textarea name="compromisos" class="form-control" rows="4" required></textarea></div>
      <div class="col-12"><label class="form-label">Plazos</label><textarea name="plazos" class="form-control" rows="2" placeholder="Ej: 30 días, fin de periodo, etc."></textarea></div>
      <div class="col-md-4">
        <label class="form-label">Estado</label>
        <select name="estado" class="form-select">
          <option value="Vigente">Vigente</option>
          <option value="Cumplido">Cumplido</option>
          <option value="Incumplido">Incumplido</option>
          <option value="Anulado">Anulado</option>
        </select>
      </div>
    </div>
    <div class="mt-3 d-flex gap-2">
      <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar Acta</button>
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-times me-1"></i>Cancelar</a>
    </div>
  </form>
</div>
<?php else: ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Nueva Acta</a>
  <form method="GET" class="d-flex gap-2" style="flex-wrap:wrap;">
    <select name="filtro_estado" class="form-select" style="max-width:160px;">
      <option value="">Todos los estados</option>
      <option value="Vigente">Vigente</option>
      <option value="Cumplido">Cumplido</option>
      <option value="Incumplido">Incumplido</option>
      <option value="Anulado">Anulado</option>
    </select>
    <button class="btn-cin btn-sec btn-sm"><i class="fas fa-filter"></i> Filtrar</button>
  </form>
</div>
<div class="card-cin">
  <h3><i class="fas fa-list me-2"></i>Actas de Compromisos</h3>
  <?php
  $w = []; $p = [];
  if (!empty($_GET['filtro_estado'])) { $w[] = "a.estado = ?"; $p[] = $_GET['filtro_estado']; }
  $sql = "SELECT a.*, e.primer_nombre, e.primer_apellido, e.identificacion,
                 ac.primer_nombre as acu_nom, ac.primer_apellido as acu_ape
          FROM actas_compromisos a
          LEFT JOIN estudiantes e ON a.estudiante_id = e.id
          LEFT JOIN acudientes ac ON a.acudiente_id = ac.id";
  if ($w) $sql .= " WHERE " . implode(' AND ', $w);
  $sql .= " ORDER BY a.fecha_acta DESC";
  $stmt = $db->prepare($sql); $stmt->execute($p); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if (!$rows): ?>
    <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay actas registradas</h4><p>Registra la primera acta usando el botón "Nueva Acta".</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Fecha</th><th>Estudiante</th><th>Acudiente</th><th>Lugar</th><th>Compromisos</th><th>Estado</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?php echo date('d/m/Y', strtotime($r['fecha_acta'])); ?></td>
              <td><?php echo htmlspecialchars($r['primer_nombre'].' '.$r['primer_apellido']); ?></td>
              <td><?php echo htmlspecialchars(($r['acu_nom'] ?? '').' '.($r['acu_ape'] ?? '')); ?></td>
              <td><?php echo htmlspecialchars($r['lugar'] ?? '—'); ?></td>
              <td><?php echo htmlspecialchars(mb_substr($r['compromisos'],0,50)).(mb_strlen($r['compromisos'])>50?'...':''); ?></td>
              <td><span class="badge badge-<?php echo strtolower($r['estado']); ?>"><?php echo htmlspecialchars($r['estado']); ?></span></td>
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
