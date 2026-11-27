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
$PAGE_TITLE = "Mis Citaciones a Padres";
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
    <div class="icon-box"><i class="fas fa-user-friends"></i></div>
    <div>
      <h1><?php echo $PAGE_TITLE; ?></h1>
      <p>Registrar citaciones a padres de familia por motivos académicos o disciplinarios.</p>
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
            $stmt = $db->prepare("INSERT INTO citaciones_padres
                (estudiante_id, acudiente_id, tipo_citacion, motivo, fecha_citacion, hora_citacion, responsable_id, medio_envio, constancia_envio, asistio, compromisos_acordados, fecha_seguimiento, estado_seguimiento, observaciones)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                (int)$_POST['estudiante_id'], $_POST['acudiente_id'] ?: null, $_POST['tipo_citacion'] ?? 'Académico',
                $_POST['motivo'], $_POST['fecha_citacion'], $_POST['hora_citacion'] ?: null,
                $_POST['responsable_id'] ?: null, $_POST['medio_envio'] ?? 'Física',
                isset($_POST['constancia_envio']) ? 1 : 0, $_POST['asistio'] ?? 'Pendiente',
                $_POST['compromisos_acordados'] ?? null, $_POST['fecha_seguimiento'] ?: null,
                $_POST['estado_seguimiento'] ?? 'Pendiente', $_POST['observaciones'] ?? null
            ]);
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Citación registrada correctamente.</div>';
            $action = 'listar';
        } catch (Exception $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}
$estudiantes = $db->query("SELECT e.id, e.identificacion, e.primer_nombre, e.primer_apellido FROM estudiantes e WHERE e.estado='Matriculado' ORDER BY e.primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
$acudientes = $db->query("SELECT id, primer_nombre, primer_apellido, identificacion FROM acudientes ORDER BY primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
$responsables = $db->query("SELECT id, nombre, apellido FROM usuarios WHERE rol_id IN (2,3) AND status='Activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php echo $msg; ?>

<?php if ($action === 'nuevo'): ?>
<div class="card-cin">
  <h3><i class="fas fa-plus me-2"></i>Nueva Citación</h3>
  <form method="POST" action="">
    <?php echo csrf_field(); ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Estudiante *</label>
        <select name="estudiante_id" class="form-select" required>
          <option value="">Seleccione...</option>
          <?php foreach ($estudiantes as $e): ?>
            <option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($e['identificacion'].' · '.$e['primer_nombre'].' '.$e['primer_apellido']); ?></option>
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
      <div class="col-md-4">
        <label class="form-label">Tipo de citación *</label>
        <select name="tipo_citacion" class="form-select" required>
          <option value="Académico">Académico</option>
          <option value="Disciplinario">Disciplinario</option>
          <option value="Convivencial">Convivencial</option>
          <option value="Otros">Otros</option>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Fecha de citación *</label><input type="date" name="fecha_citacion" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Hora</label><input type="time" name="hora_citacion" class="form-control"></div>
      <div class="col-md-6">
        <label class="form-label">Responsable</label>
        <select name="responsable_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($responsables as $r): ?>
            <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['nombre'].' '.$r['apellido']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Medio de envío</label>
        <select name="medio_envio" class="form-select">
          <option value="Física">Física</option>
          <option value="Llamada">Llamada</option>
          <option value="Mensaje WhatsApp">Mensaje WhatsApp</option>
          <option value="Correo">Correo</option>
          <option value="Otro">Otro</option>
        </select>
      </div>
      <div class="col-12"><label class="form-label">Motivo *</label><textarea name="motivo" class="form-control" rows="3" required></textarea></div>
      <div class="col-md-3">
        <label class="form-label">Asistencia</label>
        <select name="asistio" class="form-select">
          <option value="Pendiente">Pendiente</option>
          <option value="Sí">Sí</option>
          <option value="No">No</option>
          <option value="Reagendada">Reagendada</option>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">Fecha de seguimiento</label><input type="date" name="fecha_seguimiento" class="form-control"></div>
      <div class="col-md-3">
        <label class="form-label">Estado de seguimiento</label>
        <select name="estado_seguimiento" class="form-select">
          <option value="Pendiente">Pendiente</option>
          <option value="Cumplido">Cumplido</option>
          <option value="Incumplido">Incumplido</option>
          <option value="En proceso">En proceso</option>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">&nbsp;</label><div class="form-check"><input class="form-check-input" type="checkbox" name="constancia_envio" id="ce"> <label class="form-check-label" for="ce">Constancia de envío</label></div></div>
      <div class="col-12"><label class="form-label">Compromisos acordados</label><textarea name="compromisos_acordados" class="form-control" rows="3"></textarea></div>
      <div class="col-12"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control" rows="2"></textarea></div>
    </div>
    <div class="mt-3 d-flex gap-2">
      <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Registrar Citación</button>
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-times me-1"></i>Cancelar</a>
    </div>
  </form>
</div>
<?php else: ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Nueva Citación</a>
  <form method="GET" class="d-flex gap-2" style="flex-wrap:wrap;">
    <select name="filtro_tipo" class="form-select" style="max-width:200px;">
      <option value="">Todos los tipos</option>
      <option value="Académico">Académico</option>
      <option value="Disciplinario">Disciplinario</option>
      <option value="Convivencial">Convivencial</option>
      <option value="Otros">Otros</option>
    </select>
    <select name="filtro_asistio" class="form-select" style="max-width:180px;">
      <option value="">Todas las asistencias</option>
      <option value="Pendiente">Pendiente</option>
      <option value="Sí">Asistió</option>
      <option value="No">No asistió</option>
      <option value="Reagendada">Reagendada</option>
    </select>
    <button class="btn-cin btn-sec btn-sm"><i class="fas fa-filter"></i> Filtrar</button>
  </form>
</div>
<div class="card-cin">
  <h3><i class="fas fa-list me-2"></i>Citaciones Registradas</h3>
  <?php
  $w = []; $p = [];
  if (!empty($_GET['filtro_tipo'])) { $w[] = "c.tipo_citacion = ?"; $p[] = $_GET['filtro_tipo']; }
  if (!empty($_GET['filtro_asistio'])) { $w[] = "c.asistio = ?"; $p[] = $_GET['filtro_asistio']; }
  $sql = "SELECT c.*, e.primer_nombre, e.primer_apellido, e.identificacion,
                 a.primer_nombre as acu_nom, a.primer_apellido as acu_ape
          FROM citaciones_padres c
          LEFT JOIN estudiantes e ON c.estudiante_id = e.id
          LEFT JOIN acudientes a ON c.acudiente_id = a.id";
  if ($w) $sql .= " WHERE " . implode(' AND ', $w);
  $sql .= " ORDER BY c.fecha_citacion DESC";
  $stmt = $db->prepare($sql); $stmt->execute($p); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if (!$rows): ?>
    <div class="empty">
      <i class="fas fa-folder-open"></i>
      <h4 style="color:var(--cin-text);font-weight:600;">No hay citaciones registradas</h4>
      <p>Registra la primera citación usando el botón "Nueva Citación".</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr><th>Fecha</th><th>Estudiante</th><th>Acudiente</th><th>Tipo</th><th>Motivo</th><th>Asistencia</th><th>Seguimiento</th><th>Acción</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?php echo date('d/m/Y', strtotime($r['fecha_citacion'])); ?></td>
              <td><?php echo htmlspecialchars($r['primer_nombre'].' '.$r['primer_apellido']); ?></td>
              <td><?php echo htmlspecialchars(($r['acu_nom'] ?? '').' '.($r['acu_ape'] ?? '')); ?></td>
              <td><?php echo htmlspecialchars($r['tipo_citacion']); ?></td>
              <td><?php echo htmlspecialchars(mb_substr($r['motivo'],0,40)).(mb_strlen($r['motivo'])>40?'...':''); ?></td>
              <td><span class="badge badge-<?php echo strtolower($r['asistio']==='Sí'?'revisado':($r['asistio']==='No'?'incumplido':'pendiente')); ?>"><?php echo htmlspecialchars($r['asistio']); ?></span></td>
              <td><span class="badge badge-<?php echo strtolower(str_replace(' ','',str_replace('ú','u',$r['estado_seguimiento']))); ?>"><?php echo htmlspecialchars($r['estado_seguimiento']); ?></span></td>
              <td>
                <a href="actas_compromisos.php?estudiante_id=<?php echo $r['estudiante_id']; ?>&citacion_id=<?php echo $r['id']; ?>" class="btn-cin btn-sm btn-sec" title="Crear acta de compromiso"><i class="fas fa-file-contract"></i></a>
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
