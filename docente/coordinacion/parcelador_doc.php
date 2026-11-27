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
$PAGE_TITLE = "Mi Parcelador";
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
    <div class="icon-box"><i class="fas fa-calendar-check"></i></div>
    <div>
      <h1><?php echo $PAGE_TITLE; ?></h1>
      <p>Mi planeación pedagógica por área, grado y período.</p>
    </div>
  </div>
<?php
$action = $_GET['action'] ?? 'listar';
$id = (int)($_GET['id'] ?? 0);
$msg = '';

// Procesar POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
    } else {
        try {
            $docente_id = (int)$_POST['docente_id'];
            $stmt = $db->prepare("INSERT INTO parcelador_doc
                (docente_id, area_id, grado_id, grupo_id, asignatura, periodo_id, anio_id, temas, objetivos, competencias, estandares, actividades, recursos, evidencias, evaluacion, fecha_entrega, estado)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $docente_id,
                $_POST['area_id'] ?: null, $_POST['grado_id'] ?: null, $_POST['grupo_id'] ?: null,
                $_POST['asignatura'] ?? null, $_POST['periodo_id'] ?: null, $_POST['anio_id'] ?: null,
                $_POST['temas'] ?? null, $_POST['objetivos'] ?? null, $_POST['competencias'] ?? null,
                $_POST['estandares'] ?? null, $_POST['actividades'] ?? null, $_POST['recursos'] ?? null,
                $_POST['evidencias'] ?? null, $_POST['evaluacion'] ?? null,
                $_POST['fecha_entrega'] ?: null,
                $_POST['estado'] ?? 'Pendiente'
            ]);
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Parcelador guardado correctamente.</div>';
            $action = 'listar';
        } catch (Exception $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Actualizar estado/observaciones de coordinación
if (isset($_POST['update_coordinacion'])) {
    try {
        $stmt = $db->prepare("UPDATE parcelador_doc SET estado=?, observaciones_coordinacion=?, revisado_por=?, fecha_revision=CURDATE() WHERE id=?");
        $stmt->execute([$_POST['estado'], $_POST['observaciones_coordinacion'] ?? null, $_SESSION['user_id'], (int)$_POST['id']]);
        $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Estado actualizado.</div>';
    } catch (Exception $e) {
        $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Datos para selects
$docentes = $db->query("SELECT u.id, u.nombre, u.apellido FROM usuarios u WHERE u.rol_id = 2 AND u.status='Activo' ORDER BY u.nombre")->fetchAll(PDO::FETCH_ASSOC);
$areas = $db->query("SELECT id, nombre FROM areas ORDER BY orden")->fetchAll(PDO::FETCH_ASSOC);
$grados = $db->query("SELECT id, nombre FROM grados ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$grupos = $db->query("SELECT id, nombre FROM grupos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$periodos = $db->query("SELECT id, nombre FROM periodo ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$anios = $db->query("SELECT id, nombre FROM anio WHERE estado='Activo' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php echo $msg; ?>

<?php if ($action === 'nuevo' || $action === 'editar'): ?>
<div class="card-cin">
  <h3><i class="fas fa-plus me-2"></i><?php echo $action === 'editar' ? 'Editar' : 'Nuevo'; ?> Parcelador</h3>
  <form method="POST" action="">
    <?php echo csrf_field(); ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Docente *</label>
        <select name="docente_id" class="form-select" required>
          <option value="">Seleccione...</option>
          <?php foreach ($docentes as $d): ?>
            <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['nombre'].' '.$d['apellido']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6"><label class="form-label">Asignatura</label><input type="text" name="asignatura" class="form-control" placeholder="Ej: Matemáticas 7°"></div>
      <div class="col-md-4">
        <label class="form-label">Área</label>
        <select name="area_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($areas as $a): ?>
            <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['nombre']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Grado</label>
        <select name="grado_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($grados as $g): ?>
            <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Grupo</label>
        <select name="grupo_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($grupos as $g): ?>
            <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Periodo</label>
        <select name="periodo_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($periodos as $p): ?>
            <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['nombre']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Año académico</label>
        <select name="anio_id" class="form-select">
          <option value="">Seleccione...</option>
          <?php foreach ($anios as $a): ?>
            <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['nombre']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Fecha de entrega</label><input type="date" name="fecha_entrega" class="form-control"></div>
      <div class="col-12"><label class="form-label">Temas</label><textarea name="temas" class="form-control" rows="2"></textarea></div>
      <div class="col-12"><label class="form-label">Objetivos</label><textarea name="objetivos" class="form-control" rows="2"></textarea></div>
      <div class="col-12"><label class="form-label">Competencias</label><textarea name="competencias" class="form-control" rows="2"></textarea></div>
      <div class="col-12"><label class="form-label">Estándares</label><textarea name="estandares" class="form-control" rows="2"></textarea></div>
      <div class="col-12"><label class="form-label">Actividades</label><textarea name="actividades" class="form-control" rows="2"></textarea></div>
      <div class="col-12"><label class="form-label">Recursos</label><textarea name="recursos" class="form-control" rows="2"></textarea></div>
      <div class="col-12"><label class="form-label">Evidencias</label><textarea name="evidencias" class="form-control" rows="2"></textarea></div>
      <div class="col-12"><label class="form-label">Evaluación (criterios, no notas)</label><textarea name="evaluacion" class="form-control" rows="2"></textarea></div>
      <div class="col-md-4">
        <label class="form-label">Estado</label>
        <select name="estado" class="form-select">
          <option value="Pendiente">Pendiente</option>
          <option value="Entregado">Entregado</option>
          <option value="Revisado">Revisado</option>
          <option value="Requiere Ajustes">Requiere Ajustes</option>
        </select>
      </div>
    </div>
    <div class="mt-3 d-flex gap-2">
      <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar</button>
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-times me-1"></i>Cancelar</a>
    </div>
  </form>
</div>
<?php else: ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Nuevo Parcelador</a>
  <form method="GET" class="d-flex gap-2" style="flex-wrap:wrap;">
    <select name="filtro_docente" class="form-select" style="max-width:240px;">
      <option value="">Todos los docentes</option>
      <?php foreach ($docentes as $d): ?>
        <option value="<?php echo $d['id']; ?>" <?php echo opt_sel($_GET['filtro_docente'] ?? '', $d['id']); ?>><?php echo htmlspecialchars($d['nombre'].' '.$d['apellido']); ?></option>
      <?php endforeach; ?>
    </select>
    <select name="filtro_estado" class="form-select" style="max-width:160px;">
      <option value="">Todos los estados</option>
      <option value="Pendiente" <?php echo opt_sel($_GET['filtro_estado'] ?? '', 'Pendiente'); ?>>Pendiente</option>
      <option value="Entregado" <?php echo opt_sel($_GET['filtro_estado'] ?? '', 'Entregado'); ?>>Entregado</option>
      <option value="Revisado" <?php echo opt_sel($_GET['filtro_estado'] ?? '', 'Revisado'); ?>>Revisado</option>
      <option value="Requiere Ajustes" <?php echo opt_sel($_GET['filtro_estado'] ?? '', 'Requiere Ajustes'); ?>>Requiere Ajustes</option>
    </select>
    <button class="btn-cin btn-sec btn-sm"><i class="fas fa-filter"></i> Filtrar</button>
  </form>
</div>
<div class="card-cin">
  <h3><i class="fas fa-list me-2"></i>Parceladores Registrados</h3>
  <?php
  $w = []; $p = [];
  if (!empty($_GET['filtro_docente'])) { $w[] = "p.docente_id = ?"; $p[] = (int)$_GET['filtro_docente']; }
  if (!empty($_GET['filtro_estado'])) { $w[] = "p.estado = ?"; $p[] = $_GET['filtro_estado']; }
  $sql = "SELECT p.*, u.nombre, u.apellido, a.nombre as area_nombre, g.nombre as grado_nombre
          FROM parcelador_doc p
          LEFT JOIN usuarios u ON p.docente_id = u.id
          LEFT JOIN areas a ON p.area_id = a.id
          LEFT JOIN grados g ON p.grado_id = g.id";
  if ($w) $sql .= " WHERE " . implode(' AND ', $w);
  $sql .= " ORDER BY p.created_at DESC";
  $stmt = $db->prepare($sql);
  $stmt->execute($p);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if (!$rows): ?>
    <div class="empty">
      <i class="fas fa-folder-open"></i>
      <h4 style="color:var(--cin-text);font-weight:600;">No hay parceladores registrados</h4>
      <p>Crea el primer parcelador usando el botón "Nuevo Parcelador".</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr><th>Docente</th><th>Área</th><th>Grado</th><th>Asignatura</th><th>Fecha entrega</th><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?php echo htmlspecialchars($r['nombre'].' '.$r['apellido']); ?></td>
              <td><?php echo htmlspecialchars($r['area_nombre'] ?? '—'); ?></td>
              <td><?php echo htmlspecialchars($r['grado_nombre'] ?? '—'); ?></td>
              <td><?php echo htmlspecialchars($r['asignatura'] ?? '—'); ?></td>
              <td><?php echo $r['fecha_entrega'] ? date('d/m/Y', strtotime($r['fecha_entrega'])) : '—'; ?></td>
              <td><span class="badge badge-<?php echo strtolower(str_replace(' ','',str_replace('ú','u',$r['estado']))); ?>"><?php echo htmlspecialchars($r['estado']); ?></span></td>
              <td>
                <a href="?action=editar&id=<?php echo $r['id']; ?>" class="btn-cin btn-sm btn-sec"><i class="fas fa-edit"></i></a>
                <button class="btn-cin btn-sm btn-sec" data-bs-toggle="modal" data-bs-target="#modal-<?php echo $r['id']; ?>"><i class="fas fa-eye"></i></button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal de revisión -->
<?php foreach ($rows as $r): ?>
<div class="modal fade" id="modal-<?php echo $r['id']; ?>" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Parcelador #<?php echo $r['id']; ?> · <?php echo htmlspecialchars($r['nombre'].' '.$r['apellido']); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form method="POST" action="?action=listar">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="update_coordinacion" value="1">
          <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
          <div class="mb-3">
            <label class="form-label">Estado de revisión</label>
            <select name="estado" class="form-select">
              <option value="Pendiente" <?php echo opt_checked($r['estado'],'Pendiente'); ?>>Pendiente</option>
              <option value="Entregado" <?php echo opt_checked($r['estado'],'Entregado'); ?>>Entregado</option>
              <option value="Revisado" <?php echo opt_checked($r['estado'],'Revisado'); ?>>Revisado</option>
              <option value="Requiere Ajustes" <?php echo opt_checked($r['estado'],'Requiere Ajustes'); ?>>Requiere Ajustes</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Observaciones de coordinación</label>
            <textarea name="observaciones_coordinacion" class="form-control" rows="4"><?php echo htmlspecialchars($r['observaciones_coordinacion'] ?? ''); ?></textarea>
          </div>
          <button class="btn-cin"><i class="fas fa-save me-1"></i>Actualizar</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php endif; ?>

</div>
</body>
</html>
