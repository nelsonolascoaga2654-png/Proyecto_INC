<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol, ['admin','coordinador','docente'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$PAGE_TITLE = "Parcelador Docente";
$usuario_id = (int)($_SESSION['user_id'] ?? 0);
$action = $_GET['action'] ?? 'listar';
$id = (int)($_GET['id'] ?? 0);
$msg = '';
try {
    $db = Database::getInstance()->getConnection();
    $colegio = $db->query("SELECT * FROM colegio LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}

// Guardar nuevo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'parcelador') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO parcelador_doc
                (docente_id, area_id, grado_id, grupo_id, asignatura, periodo_id, anio_id, temas, objetivos, competencias, estandares, actividades, recursos, evidencias, evaluacion, fecha_entrega, estado)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                (int)$_POST['docente_id'], $_POST['area_id'] ?: null, $_POST['grado_id'] ?: null, $_POST['grupo_id'] ?: null,
                $_POST['asignatura'] ?? null, $_POST['periodo_id'] ?: null, $_POST['anio_id'] ?: null,
                $_POST['temas'] ?? null, $_POST['objetivos'] ?? null, $_POST['competencias'] ?? null,
                $_POST['estandares'] ?? null, $_POST['actividades'] ?? null, $_POST['recursos'] ?? null,
                $_POST['evidencias'] ?? null, $_POST['evaluacion'] ?? null,
                $_POST['fecha_entrega'] ?: null, $_POST['estado'] ?? 'Pendiente'
            ]);
            $nuevo_id = (int)$db->lastInsertId();
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Parcelador guardado. <a href="?action=ver&id=' . $nuevo_id . '" class="btn-cin btn-sm">Ver documento</a></div>';
            $action = 'listar';
        } catch (Throwable $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Actualizar estado (revisión coordinación)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'revision') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
    } else {
        try {
            $stmt = $db->prepare("UPDATE parcelador_doc SET estado=?, observaciones_coordinacion=?, revisado_por=?, fecha_revision=CURDATE() WHERE id=?");
            $stmt->execute([$_POST['estado'], $_POST['observaciones_coordinacion'] ?? null, $usuario_id, (int)$_POST['id']]);
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Estado actualizado.</div>';
        } catch (Throwable $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

try {
    $docentes = $db->query("SELECT u.id, u.nombre, u.apellido, u.email FROM usuarios u WHERE u.rol_id = 2 AND u.status='Activo' ORDER BY u.nombre")->fetchAll(PDO::FETCH_ASSOC);
    $areas = $db->query("SELECT id, nombre FROM areas ORDER BY orden")->fetchAll(PDO::FETCH_ASSOC);
    $grados = $db->query("SELECT id, nombre FROM grados ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $grupos = $db->query("SELECT id, nombre FROM grupos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    $periodos = $db->query("SELECT id, nombre FROM periodo ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $anios = $db->query("SELECT id, nombre FROM anio WHERE estado='Activo' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $docentes = []; $areas = []; $grados = []; $grupos = []; $periodos = []; $anios = []; }

// Listado
$rows = [];
try {
    $w = []; $p = [];
    if (!empty($_GET['filtro_docente'])) { $w[] = "p.docente_id = ?"; $p[] = (int)$_GET['filtro_docente']; }
    if (!empty($_GET['filtro_estado'])) { $w[] = "p.estado = ?"; $p[] = $_GET['filtro_estado']; }
    $sql = "SELECT p.*, u.nombre, u.apellido, u.email, a.nombre as area_nombre, g.nombre as grado_nombre, gp.nombre as grupo_nombre, pe.nombre as periodo_nombre, an.nombre as anio_nombre
            FROM parcelador_doc p
            LEFT JOIN usuarios u ON p.docente_id = u.id
            LEFT JOIN areas a ON p.area_id = a.id
            LEFT JOIN grados g ON p.grado_id = g.id
            LEFT JOIN grupos gp ON p.grupo_id = gp.id
            LEFT JOIN periodo pe ON p.periodo_id = pe.id
            LEFT JOIN anio an ON p.anio_id = an.id";
    if ($w) $sql .= " WHERE " . implode(' AND ', $w);
    $sql .= " ORDER BY p.created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($p);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$parcela = null;
if ($action === 'ver' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT p.*, u.nombre, u.apellido, u.email, a.nombre as area_nombre, g.nombre as grado_nombre, gp.nombre as grupo_nombre, pe.nombre as periodo_nombre, an.nombre as anio_nombre
                              FROM parcelador_doc p
                              LEFT JOIN usuarios u ON p.docente_id = u.id
                              LEFT JOIN areas a ON p.area_id = a.id
                              LEFT JOIN grados g ON p.grado_id = g.id
                              LEFT JOIN grupos gp ON p.grupo_id = gp.id
                              LEFT JOIN periodo pe ON p.periodo_id = pe.id
                              LEFT JOIN anio an ON p.anio_id = an.id
                              WHERE p.id = ?");
        $stmt->execute([$id]);
        $parcela = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { $parcela = null; }
}
function vv($arr, $k, $d = '') { return htmlspecialchars($arr[$k] ?? $d); }
function opt($arr, $k, $v) { return (($arr[$k] ?? '') == $v) ? 'selected' : ''; }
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
:root {
  --cin-primary:#C8102E; --cin-primary-dark:#8E0A1E; --cin-primary-soft:rgba(200,16,46,0.08);
  --cin-gold:#F5C518; --cin-cream:#FFFDF5; --cin-bg:#FAF8F2;
  --cin-text:#1A1A1A; --cin-muted:#6B7280; --cin-border:#E5E0D5; --cin-card:#FFFFFF;
}
* { box-sizing:border-box; }
body { margin:0; font-family:'Inter','Segoe UI',sans-serif; background:var(--cin-bg); color:var(--cin-text); padding:0; }
.main { padding:22px; max-width:1200px; margin:0 auto; }
.page-head { display:flex; align-items:center; gap:14px; margin-bottom:20px; }
.page-head .icon-box { width:44px; height:44px; border-radius:12px; background:var(--cin-primary-soft); color:var(--cin-primary); display:flex; align-items:center; justify-content:center; font-size:1.2rem; }
.page-head h1 { font-size:1.3rem; font-weight:700; margin:0; color:var(--cin-text); }
.page-head p { font-size:0.82rem; color:var(--cin-muted); margin:0; }
.action-bar { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:18px; padding:12px 16px; background:#fff; border:1px solid var(--cin-border); border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.04); }
.btn-cin { background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%); color:#fff; border:none; border-radius:8px; padding:9px 16px; font-size:0.86rem; font-weight:600; cursor:pointer; box-shadow:0 4px 10px rgba(200,16,46,0.18); transition:all 0.15s; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
.btn-cin:hover { transform:translateY(-1px); color:#fff; box-shadow:0 6px 14px rgba(200,16,46,0.28); }
.btn-cin.btn-sec { background:#fff; color:var(--cin-primary); border:1px solid var(--cin-border); box-shadow:none; }
.btn-cin.btn-sec:hover { background:var(--cin-primary-soft); color:var(--cin-primary); }
.btn-cin.btn-success { background:linear-gradient(135deg,#15803d 0%,#166534 100%); box-shadow:0 4px 10px rgba(21,128,61,0.22); }
.btn-cin.btn-info { background:linear-gradient(135deg,#0284c7 0%,#0369a1 100%); box-shadow:0 4px 10px rgba(2,132,199,0.22); }
.card-cin { background:var(--cin-card); border:1px solid var(--cin-border); border-radius:14px; box-shadow:0 2px 10px rgba(0,0,0,0.04); padding:22px; margin-bottom:20px; }
.card-cin h3 { font-size:1rem; font-weight:700; margin:0 0 16px; color:var(--cin-text); border-bottom:1px solid var(--cin-border); padding-bottom:10px; }
.form-label { font-size:0.83rem; font-weight:500; color:var(--cin-text); margin-bottom:6px; }
.form-control,.form-select { border:1px solid var(--cin-border); border-radius:8px; padding:9px 12px; font-size:0.9rem; }
.form-control:focus,.form-select:focus { border-color:var(--cin-primary); box-shadow:0 0 0 3px var(--cin-primary-soft); outline:none; }
.alert-cin { padding:12px 14px; border-radius:8px; margin-bottom:14px; font-size:0.86rem; border-left:3px solid var(--cin-primary); background:#FFF5F5; color:var(--cin-primary-dark); }
.alert-cin.ok { border-left-color:#15803d; background:#F0FDF4; color:#14532d; }
.empty { text-align:center; padding:30px; color:var(--cin-muted); }
.empty i { font-size:2rem; color:var(--cin-border); margin-bottom:8px; }
.table { width:100%; border-collapse:collapse; font-size:0.86rem; }
.table th { background:var(--cin-cream); color:var(--cin-text); font-weight:600; padding:10px 12px; border-bottom:1px solid var(--cin-border); text-align:left; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px; }
.table td { padding:10px 12px; border-bottom:1px solid var(--cin-border); }
.table tr:hover td { background:var(--cin-primary-soft); }
.badge { display:inline-block; padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:600; }
.b-pendiente { background:#FFF3CD; color:#856404; }
.b-entregado { background:#D1ECF1; color:#0C5460; }
.b-revisado { background:#D4EDDA; color:#155724; }
.b-requiereajustes { background:#F8D7DA; color:#721C24; }

.doc-print { background:#fff; padding:32px 40px; border:1px solid var(--cin-border); border-radius:8px; max-width:800px; margin:0 auto; }
.doc-print .doc-head { text-align:center; margin-bottom:24px; padding-bottom:18px; border-bottom:2px solid var(--cin-primary); }
.doc-print .doc-head img.escudo { width:80px; height:80px; margin-bottom:10px; }
.doc-print .doc-head h2 { color:var(--cin-primary); font-size:1.3rem; margin:0; font-weight:800; letter-spacing:0.5px; }
.doc-print .doc-head p { font-size:0.86rem; color:var(--cin-muted); margin:4px 0; }
.doc-print .doc-title { text-align:center; margin:24px 0 18px; }
.doc-print .doc-title h3 { font-size:1.15rem; font-weight:700; color:var(--cin-text); text-transform:uppercase; letter-spacing:0.8px; }
.doc-print .doc-body p { font-size:0.92rem; line-height:1.6; margin-bottom:10px; }
.doc-print .doc-body .field-row { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:8px; }
.doc-print .doc-body .field-row .field { flex:1; min-width:200px; }
.doc-print .doc-body .field-label { font-size:0.74rem; color:var(--cin-muted); text-transform:uppercase; letter-spacing:0.5px; }
.doc-print .doc-body .field-value { font-size:0.92rem; font-weight:600; color:var(--cin-text); }
.doc-print .doc-block { background:var(--cin-cream); border-left:3px solid var(--cin-primary); padding:12px 16px; margin:14px 0; border-radius:6px; }
.doc-print .doc-block .block-label { font-size:0.74rem; color:var(--cin-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px; }
.doc-print .doc-block .block-value { font-size:0.92rem; line-height:1.5; color:var(--cin-text); }
.doc-print .doc-signatures { display:grid; grid-template-columns:1fr 1fr; gap:30px; margin-top:50px; padding-top:20px; }
.doc-print .doc-signatures .sig { text-align:center; }
.doc-print .doc-signatures .sig .line { border-top:1px solid #444; padding-top:8px; font-size:0.82rem; font-weight:600; }
.doc-print .doc-signatures .sig .sub { font-size:0.74rem; color:var(--cin-muted); margin-top:2px; }
.doc-print .doc-footer { margin-top:40px; padding-top:14px; border-top:1px solid var(--cin-border); text-align:center; font-size:0.74rem; color:var(--cin-muted); }

@media print {
  body { background:#fff; padding:0; }
  .main, .page-head, .action-bar, .alert-cin { display:none !important; }
  .doc-print { border:none; box-shadow:none; max-width:100%; padding:20px; }
}
@media (max-width:768px) {
  .doc-print { padding:20px; }
  .doc-print .doc-signatures { grid-template-columns:1fr; }
}
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-calendar-check"></i></div>
    <div><h1>Parcelador Docente</h1><p>Planeación por docente, área, grado y período.</p></div>
  </div>

  <?php echo $msg; ?>

  <?php if ($action === 'listar'): ?>
    <div class="action-bar">
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nuevo parcelador</a>
      <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap; margin-left:auto;">
        <select name="filtro_docente" class="form-select" style="max-width:240px;">
          <option value="">Todos los docentes</option>
          <?php foreach ($docentes as $d): ?>
            <option value="<?php echo $d['id']; ?>" <?php echo ($_GET['filtro_docente'] ?? '') == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['nombre'].' '.$d['apellido']); ?></option>
          <?php endforeach; ?>
        </select>
        <select name="filtro_estado" class="form-select" style="max-width:170px;">
          <option value="">Todos los estados</option>
          <option value="Pendiente" <?php echo ($_GET['filtro_estado'] ?? '')==='Pendiente'?'selected':''; ?>>Pendiente</option>
          <option value="Entregado" <?php echo ($_GET['filtro_estado'] ?? '')==='Entregado'?'selected':''; ?>>Entregado</option>
          <option value="Revisado" <?php echo ($_GET['filtro_estado'] ?? '')==='Revisado'?'selected':''; ?>>Revisado</option>
          <option value="Requiere Ajustes" <?php echo ($_GET['filtro_estado'] ?? '')==='Requiere Ajustes'?'selected':''; ?>>Requiere Ajustes</option>
        </select>
        <button class="btn-cin btn-sec"><i class="fas fa-filter"></i> Filtrar</button>
      </form>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-list me-2"></i>Parceladores registrados (<?php echo count($rows); ?>)</h3>
      <?php if (empty($rows)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay parceladores</h4><p>Crea el primero con el botón "Crear nuevo parcelador".</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Docente</th><th>Área</th><th>Grado</th><th>Asignatura</th><th>Fecha entrega</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?php echo htmlspecialchars($r['nombre'].' '.$r['apellido']); ?></td>
                  <td><?php echo htmlspecialchars($r['area_nombre'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($r['grado_nombre'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($r['asignatura'] ?? '—'); ?></td>
                  <td><?php echo $r['fecha_entrega'] ? date('d/m/Y', strtotime($r['fecha_entrega'])) : '—'; ?></td>
                  <td><span class="badge b-<?php echo strtolower(str_replace(' ','', $r['estado'])); ?>"><?php echo htmlspecialchars($r['estado']); ?></span></td>
                  <td>
                    <a href="?action=ver&id=<?php echo (int)$r['id']; ?>" class="btn-cin btn-sec" style="padding:5px 10px;font-size:0.76rem;" title="Ver / Imprimir / Enviar"><i class="fas fa-eye"></i></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  <?php elseif ($action === 'nuevo'): ?>
    <div class="action-bar">
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-arrow-left me-1"></i>Volver</a>
      <button type="submit" form="formParcela" class="btn-cin btn-success"><i class="fas fa-save me-1"></i>Guardar parcelador</button>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-plus me-2"></i>Nuevo Parcelador</h3>
      <form method="POST" action="?action=listar" id="formParcela">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="parcelador">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Docente *</label>
            <select name="docente_id" class="form-select" required>
              <option value="">Seleccione...</option>
              <?php foreach ($docentes as $d): ?>
                <option value="<?php echo $d['id']; ?>" data-email="<?php echo htmlspecialchars($d['email'] ?? ''); ?>"><?php echo htmlspecialchars($d['nombre'].' '.$d['apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Asignatura</label><input type="text" name="asignatura" class="form-control" placeholder="Ej: Matemáticas 7°"></div>
          <div class="col-md-4">
            <label class="form-label">Área</label>
            <select name="area_id" class="form-select"><option value="">—</option><?php foreach ($areas as $a): ?><option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['nombre']); ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Grado</label>
            <select name="grado_id" class="form-select"><option value="">—</option><?php foreach ($grados as $g): ?><option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Grupo</label>
            <select name="grupo_id" class="form-select"><option value="">—</option><?php foreach ($grupos as $g): ?><option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Periodo</label>
            <select name="periodo_id" class="form-select"><option value="">—</option><?php foreach ($periodos as $p): ?><option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['nombre']); ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Año académico</label>
            <select name="anio_id" class="form-select"><option value="">—</option><?php foreach ($anios as $a): ?><option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['nombre']); ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-4"><label class="form-label">Fecha de entrega</label><input type="date" name="fecha_entrega" class="form-control"></div>
          <div class="col-12"><label class="form-label">Temas</label><textarea name="temas" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Objetivos</label><textarea name="objetivos" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Competencias</label><textarea name="competencias" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Estándares</label><textarea name="estandares" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Actividades</label><textarea name="actividades" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Recursos</label><textarea name="recursos" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Evidencias</label><textarea name="evidencias" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Evaluación (criterios, sin notas)</label><textarea name="evaluacion" class="form-control" rows="2"></textarea></div>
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
      </form>
    </div>

  <?php elseif ($action === 'ver' && $parcela): ?>
    <?php
      $email_doc = $parcela['email'] ?? '';
      $subj = 'Parcelador Docente - Colegio Integral del Norte';
      $body = "Estimado/a docente " . ($parcela['nombre'] ?? '') . " " . ($parcela['apellido'] ?? '') . ",\n\nSe registra el parcelador de la asignatura " . ($parcela['asignatura'] ?? '—') . " para el grado " . ($parcela['grado_nombre'] ?? '—') . " grupo " . ($parcela['grupo_nombre'] ?? '—') . ", período " . ($parcela['periodo_nombre'] ?? '—') . " del año " . ($parcela['anio_nombre'] ?? '—') . ".\n\nTemas:\n" . ($parcela['temas'] ?? '') . "\n\nObjetivos:\n" . ($parcela['objetivos'] ?? '') . "\n\nCompetencias:\n" . ($parcela['competencias'] ?? '') . "\n\nActividades:\n" . ($parcela['actividades'] ?? '') . "\n\nRecursos:\n" . ($parcela['recursos'] ?? '') . "\n\nEvidencias:\n" . ($parcela['evidencias'] ?? '') . "\n\nEvaluación:\n" . ($parcela['evaluacion'] ?? '') . "\n\nEstado: " . ($parcela['estado'] ?? '') . "\n\nAtentamente,\nColegio Integral del Norte";
      $mailto = 'mailto:' . urlencode($email_doc) . '?subject=' . urlencode($subj) . '&body=' . urlencode($body);
    ?>
    <div class="action-bar">
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-arrow-left me-1"></i>Volver</a>
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nuevo</a>
      <button type="button" class="btn-cin btn-info" onclick="window.print()"><i class="fas fa-print me-1"></i>Imprimir</button>
      <?php if (!empty($email_doc)): ?>
      <a href="<?php echo htmlspecialchars($mailto); ?>" class="btn-cin btn-success"><i class="fas fa-envelope me-1"></i>Enviar al docente</a>
      <?php endif; ?>
    </div>

    <div class="doc-print">
      <div class="doc-head">
        <?php if (file_exists(__DIR__ . '/../../assets/img/escudo.jpg')): ?>
          <img src="../../assets/img/escudo.jpg" alt="Escudo" class="escudo">
        <?php endif; ?>
        <h2><?php echo htmlspecialchars($colegio['nombre'] ?? 'COLEGIO INTEGRAL DEL NORTE'); ?></h2>
        <p><?php echo htmlspecialchars(($colegio['direccion'] ?? '') . ' · Tel: ' . ($colegio['telefono'] ?? '')); ?></p>
        <p><?php echo htmlspecialchars($colegio['email'] ?? ''); ?></p>
      </div>
      <div class="doc-title">
        <h3>Parcelador Docente</h3>
        <p style="font-size:0.84rem; color:var(--cin-muted);">Parcelador N° <?php echo (int)$parcela['id']; ?> · Fecha de entrega: <?php echo !empty($parcela['fecha_entrega']) ? date('d/m/Y', strtotime($parcela['fecha_entrega'])) : '—'; ?></p>
      </div>
      <div class="doc-body">
        <div class="field-row">
          <div class="field"><div class="field-label">Docente</div><div class="field-value"><?php echo htmlspecialchars(($parcela['nombre'] ?? '').' '.($parcela['apellido'] ?? '')); ?></div></div>
          <div class="field"><div class="field-label">Área</div><div class="field-value"><?php echo htmlspecialchars($parcela['area_nombre'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Asignatura</div><div class="field-value"><?php echo htmlspecialchars($parcela['asignatura'] ?? '—'); ?></div></div>
        </div>
        <div class="field-row">
          <div class="field"><div class="field-label">Grado</div><div class="field-value"><?php echo htmlspecialchars($parcela['grado_nombre'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Grupo</div><div class="field-value"><?php echo htmlspecialchars($parcela['grupo_nombre'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Periodo</div><div class="field-value"><?php echo htmlspecialchars($parcela['periodo_nombre'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Año</div><div class="field-value"><?php echo htmlspecialchars($parcela['anio_nombre'] ?? '—'); ?></div></div>
        </div>
        <?php if (!empty($parcela['temas'])): ?><div class="doc-block"><div class="block-label">Temas</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['temas'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['objetivos'])): ?><div class="doc-block"><div class="block-label">Objetivos</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['objetivos'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['competencias'])): ?><div class="doc-block"><div class="block-label">Competencias</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['competencias'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['estandares'])): ?><div class="doc-block"><div class="block-label">Estándares</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['estandares'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['actividades'])): ?><div class="doc-block"><div class="block-label">Actividades</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['actividades'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['recursos'])): ?><div class="doc-block"><div class="block-label">Recursos</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['recursos'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['evidencias'])): ?><div class="doc-block"><div class="block-label">Evidencias</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['evidencias'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['evaluacion'])): ?><div class="doc-block"><div class="block-label">Evaluación (criterios)</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['evaluacion'])); ?></div></div><?php endif; ?>
        <?php if (!empty($parcela['observaciones_coordinacion'])): ?><div class="doc-block"><div class="block-label">Observaciones de coordinación</div><div class="block-value"><?php echo nl2br(htmlspecialchars($parcela['observaciones_coordinacion'])); ?></div></div><?php endif; ?>
        <div class="field-row">
          <div class="field"><div class="field-label">Estado</div><div class="field-value"><?php echo htmlspecialchars($parcela['estado']); ?></div></div>
          <?php if (!empty($parcela['fecha_revision'])): ?>
          <div class="field"><div class="field-label">Fecha revisión</div><div class="field-value"><?php echo date('d/m/Y', strtotime($parcela['fecha_revision'])); ?></div></div>
          <?php endif; ?>
        </div>
        <div class="doc-signatures">
          <div class="sig"><div class="line"><?php echo htmlspecialchars(($parcela['nombre'] ?? '').' '.($parcela['apellido'] ?? '') ?: 'Docente'); ?></div><div class="sub">Docente</div></div>
          <div class="sig"><div class="line">Coordinación Académica</div><div class="sub">Revisó</div></div>
        </div>
      </div>
      <div class="doc-footer">Documento generado el <?php echo date('d/m/Y H:i:s'); ?> · Colegio Integral del Norte · CIN</div>
    </div>

    <!-- Revisión de coordinación -->
    <div class="card-cin" style="margin-top:22px;">
      <h3><i class="fas fa-clipboard-check me-2"></i>Revisión de Coordinación</h3>
      <form method="POST" action="?action=ver&id=<?php echo (int)$id; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="revision">
        <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Estado de revisión</label>
            <select name="estado" class="form-select">
              <option value="Pendiente" <?php echo opt($parcela,'estado','Pendiente'); ?>>Pendiente</option>
              <option value="Entregado" <?php echo opt($parcela,'estado','Entregado'); ?>>Entregado</option>
              <option value="Revisado" <?php echo opt($parcela,'estado','Revisado'); ?>>Revisado</option>
              <option value="Requiere Ajustes" <?php echo opt($parcela,'estado','Requiere Ajustes'); ?>>Requiere Ajustes</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Observaciones de coordinación</label>
            <textarea name="observaciones_coordinacion" class="form-control" rows="3"><?php echo vv($parcela,'observaciones_coordinacion'); ?></textarea>
          </div>
        </div>
        <div class="mt-3"><button type="submit" class="btn-cin btn-success"><i class="fas fa-save me-1"></i>Actualizar revisión</button></div>
      </form>
    </div>

  <?php else: ?>
    <div class="alert-cin">Parcelador no encontrado. <a href="?action=listar" class="btn-cin btn-sec btn-sm">Volver</a></div>
  <?php endif; ?>
</div>
</body>
</html>
