<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol, ['admin','coordinador','docente'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$PAGE_TITLE = "Actas de Visita y Acompañamiento";
$usuario_id = (int)($_SESSION['user_id'] ?? 0);
$action = $_GET['action'] ?? 'listar';
$id = (int)($_GET['id'] ?? 0);
$msg = '';
try {
    $db = Database::getInstance()->getConnection();
    $colegio = $db->query("SELECT * FROM colegio LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'visita') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO actas_visita
                (docente_id, grupo_id, grado_id, asignatura, tipo_visita, fecha_visita, proposito, aspectos_observados, fortalezas, oportunidades_mejora, recomendaciones, compromisos, responsable_compromisos, fecha_proxima_revision, constancia_docente, visitador_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                (int)$_POST['docente_id'], $_POST['grupo_id'] ?: null, $_POST['grado_id'] ?: null,
                $_POST['asignatura'] ?? null, $_POST['tipo_visita'] ?? 'Clase', $_POST['fecha_visita'],
                $_POST['proposito'] ?? null, $_POST['aspectos_observados'] ?? null,
                $_POST['fortalezas'] ?? null, $_POST['oportunidades_mejora'] ?? null,
                $_POST['recomendaciones'] ?? null, $_POST['compromisos'] ?? null,
                $_POST['responsable_compromisos'] ?? null, $_POST['fecha_proxima_revision'] ?: null,
                isset($_POST['constancia_docente']) ? 1 : 0, $usuario_id
            ]);
            $nuevo_id = (int)$db->lastInsertId();
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Acta de visita registrada. <a href="?action=ver&id=' . $nuevo_id . '" class="btn-cin btn-sm">Ver documento</a></div>';
            $action = 'listar';
        } catch (Throwable $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

try {
    $docentes = $db->query("SELECT u.id, u.nombre, u.apellido, u.email FROM usuarios u WHERE u.rol_id = 2 AND u.status='Activo' ORDER BY u.nombre")->fetchAll(PDO::FETCH_ASSOC);
    $grados = $db->query("SELECT id, nombre FROM grados ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $grupos = $db->query("SELECT id, nombre FROM grupos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $docentes = []; $grados = []; $grupos = []; }

$rows = [];
try {
    $rows = $db->query("SELECT v.*, u.nombre, u.apellido, u.email, g.nombre as grado_nombre, gp.nombre as grupo_nombre
                        FROM actas_visita v
                        LEFT JOIN usuarios u ON v.docente_id = u.id
                        LEFT JOIN grados g ON v.grado_id = g.id
                        LEFT JOIN grupos gp ON v.grupo_id = gp.id
                        ORDER BY v.fecha_visita DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$visita = null;
if ($action === 'ver' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT v.*, u.nombre, u.apellido, u.email, g.nombre as grado_nombre, gp.nombre as grupo_nombre, uv.nombre as visit_nombre, uv.apellido as visit_ape
                              FROM actas_visita v
                              LEFT JOIN usuarios u ON v.docente_id = u.id
                              LEFT JOIN grados g ON v.grado_id = g.id
                              LEFT JOIN grupos gp ON v.grupo_id = gp.id
                              LEFT JOIN usuarios uv ON v.visitador_id = uv.id
                              WHERE v.id = ?");
        $stmt->execute([$id]);
        $visita = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { $visita = null; }
}
function vv($arr, $k, $d = '') { return htmlspecialchars($arr[$k] ?? $d); }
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
.main { padding:24px; max-width:1200px; margin:0 auto; }
.page-head { display:flex; align-items:center; gap:14px; margin-bottom:22px; }
.page-head .icon-box { width:44px; height:44px; border-radius:12px; background:var(--cin-primary-soft); color:var(--cin-primary); display:flex; align-items:center; justify-content:center; font-size:1.2rem; }
.page-head h1 { font-size:1.3rem; font-weight:700; margin:0; color:var(--cin-text); }
.page-head p { font-size:0.82rem; color:var(--cin-muted); margin:0; }
.action-bar { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:18px; padding:14px 18px; background:#fff; border:1px solid var(--cin-border); border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.04); }
.btn-cin { background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%); color:#fff; border:none; border-radius:8px; padding:9px 16px; font-size:0.86rem; font-weight:600; cursor:pointer; box-shadow:0 4px 10px rgba(200,16,46,0.18); transition:all 0.15s; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
.btn-cin:hover { transform:translateY(-1px); color:#fff; box-shadow:0 6px 14px rgba(200,16,46,0.28); }
.btn-cin.btn-sec { background:#fff; color:var(--cin-primary); border:1px solid var(--cin-border); box-shadow:none; }
.btn-cin.btn-sec:hover { background:var(--cin-primary-soft); color:var(--cin-primary); }
.btn-cin.btn-success { background:linear-gradient(135deg,#15803d 0%,#166534 100%); box-shadow:0 4px 10px rgba(21,128,61,0.22); }
.btn-cin.btn-info { background:linear-gradient(135deg,#0284c7 0%,#0369a1 100%); box-shadow:0 4px 10px rgba(2,132,199,0.22); }
.card-cin { background:var(--cin-card); border:1px solid var(--cin-border); border-radius:14px; box-shadow:0 2px 10px rgba(0,0,0,0.04); padding:24px; margin-bottom:22px; }
.card-cin h3 { font-size:1rem; font-weight:700; margin:0 0 18px; color:var(--cin-text); border-bottom:1px solid var(--cin-border); padding-bottom:10px; }
.form-label { font-size:0.83rem; font-weight:500; color:var(--cin-text); margin-bottom:6px; }
.form-control,.form-select { border:1px solid var(--cin-border); border-radius:8px; padding:9px 12px; font-size:0.9rem; }
.form-control:focus,.form-select:focus { border-color:var(--cin-primary); box-shadow:0 0 0 3px var(--cin-primary-soft); outline:none; }
.form-check-input:checked { background-color:var(--cin-primary); border-color:var(--cin-primary); }
.alert-cin { padding:12px 14px; border-radius:8px; margin-bottom:14px; font-size:0.86rem; border-left:3px solid var(--cin-primary); background:#FFF5F5; color:var(--cin-primary-dark); }
.alert-cin.ok { border-left-color:#15803d; background:#F0FDF4; color:#14532d; }
.empty { text-align:center; padding:30px; color:var(--cin-muted); }
.empty i { font-size:2rem; color:var(--cin-border); margin-bottom:8px; }
.table { width:100%; border-collapse:collapse; font-size:0.86rem; }
.table th { background:var(--cin-cream); color:var(--cin-text); font-weight:600; padding:10px 12px; border-bottom:1px solid var(--cin-border); text-align:left; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px; }
.table td { padding:10px 12px; border-bottom:1px solid var(--cin-border); }
.table tr:hover td { background:var(--cin-primary-soft); }

.doc-print { background:#fff; padding:32px 40px; border:1px solid var(--cin-border); border-radius:8px; max-width:800px; margin:0 auto; }
.doc-print .doc-head { text-align:center; margin-bottom:24px; padding-bottom:18px; border-bottom:2px solid var(--cin-primary); }
.doc-print .doc-head img.escudo { width:80px; height:80px; margin-bottom:10px; }
.doc-print .doc-head h2 { color:var(--cin-primary); font-size:1.3rem; margin:0; font-weight:800; letter-spacing:0.5px; }
.doc-print .doc-head p { font-size:0.86rem; color:var(--cin-muted); margin:4px 0; }
.doc-print .doc-title { text-align:center; margin:24px 0 18px; }
.doc-print .doc-title h3 { font-size:1.15rem; font-weight:700; color:var(--cin-text); text-transform:uppercase; letter-spacing:0.8px; }
.doc-print .doc-body p { font-size:0.92rem; line-height:1.6; margin-bottom:10px; }
.doc-print .doc-body strong { color:var(--cin-text); }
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
    <div class="icon-box"><i class="fas fa-clipboard-check"></i></div>
    <div><h1>Actas de Visita y Acompañamiento</h1><p>Visitas a clases y revisión de planeaciones.</p></div>
  </div>

  <?php echo $msg; ?>

  <?php if ($action === 'listar'): ?>
    <div class="action-bar">
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nueva acta</a>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-list me-2"></i>Actas registradas (<?php echo count($rows); ?>)</h3>
      <?php if (empty($rows)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay actas</h4><p>Crea la primera con el botón "Crear nueva acta".</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Fecha</th><th>Docente</th><th>Asignatura</th><th>Grado</th><th>Tipo</th><th>Próxima revisión</th><th>Acción</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?php echo date('d/m/Y', strtotime($r['fecha_visita'])); ?></td>
                  <td><?php echo htmlspecialchars($r['nombre'].' '.$r['apellido']); ?></td>
                  <td><?php echo htmlspecialchars($r['asignatura'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($r['grado_nombre'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($r['tipo_visita']); ?></td>
                  <td><?php echo $r['fecha_proxima_revision'] ? date('d/m/Y', strtotime($r['fecha_proxima_revision'])) : '—'; ?></td>
                  <td><a href="?action=ver&id=<?php echo (int)$r['id']; ?>" class="btn-cin btn-sec" style="padding:5px 10px;font-size:0.76rem;" title="Ver / Imprimir / Enviar"><i class="fas fa-eye"></i></a></td>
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
      <button type="submit" form="formVisita" class="btn-cin btn-success"><i class="fas fa-save me-1"></i>Guardar acta</button>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-plus me-2"></i>Nueva Acta de Visita</h3>
      <form method="POST" action="?action=listar" id="formVisita">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="visita">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Docente visitado *</label>
            <select name="docente_id" class="form-select" required>
              <option value="">Seleccione...</option>
              <?php foreach ($docentes as $d): ?>
                <option value="<?php echo $d['id']; ?>" data-email="<?php echo htmlspecialchars($d['email'] ?? ''); ?>"><?php echo htmlspecialchars($d['nombre'].' '.$d['apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Asignatura</label><input type="text" name="asignatura" class="form-control"></div>
          <div class="col-md-4">
            <label class="form-label">Grado</label>
            <select name="grado_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($grados as $g): ?>
                <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Grupo</label>
            <select name="grupo_id" class="form-select">
              <option value="">—</option>
              <?php foreach ($grupos as $g): ?>
                <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['nombre']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Tipo de visita</label>
            <select name="tipo_visita" class="form-select">
              <option value="Clase">Clase</option>
              <option value="Revisión Planeación">Revisión Planeación</option>
              <option value="Acompañamiento Pedagógico">Acompañamiento Pedagógico</option>
              <option value="Otros">Otros</option>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Fecha de visita *</label><input type="date" name="fecha_visita" class="form-control" required value="<?php echo date('Y-m-d'); ?>"></div>
          <div class="col-md-6"><label class="form-label">Fecha próxima revisión</label><input type="date" name="fecha_proxima_revision" class="form-control"></div>
          <div class="col-12"><label class="form-label">Propósito</label><textarea name="proposito" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Aspectos observados</label><textarea name="aspectos_observados" class="form-control" rows="3"></textarea></div>
          <div class="col-md-6"><label class="form-label">Fortalezas</label><textarea name="fortalezas" class="form-control" rows="3"></textarea></div>
          <div class="col-md-6"><label class="form-label">Oportunidades de mejora</label><textarea name="oportunidades_mejora" class="form-control" rows="3"></textarea></div>
          <div class="col-12"><label class="form-label">Recomendaciones</label><textarea name="recomendaciones" class="form-control" rows="2"></textarea></div>
          <div class="col-md-6"><label class="form-label">Compromisos</label><textarea name="compromisos" class="form-control" rows="2"></textarea></div>
          <div class="col-md-6"><label class="form-label">Responsable de compromisos</label><input type="text" name="responsable_compromisos" class="form-control"></div>
          <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="constancia_docente" id="cd"> <label class="form-check-label" for="cd">Constancia de conocimiento del docente</label></div></div>
        </div>
      </form>
    </div>

  <?php elseif ($action === 'ver' && $visita): ?>
    <?php
      $email_doc = $visita['email'] ?? '';
      $subj = 'Acta de Visita y Acompañamiento - Colegio Integral del Norte';
      $body = "Estimado/a docente " . ($visita['nombre'] ?? '') . " " . ($visita['apellido'] ?? '') . ",\n\nSe realiza visita de " . ($visita['tipo_visita'] ?? '') . " el día " . date('d/m/Y', strtotime($visita['fecha_visita'])) . ".\n\nAsignatura: " . ($visita['asignatura'] ?? '—') . "\nGrado: " . ($visita['grado_nombre'] ?? '—') . "\n\nPropósito:\n" . ($visita['proposito'] ?? '') . "\n\nFortalezas:\n" . ($visita['fortalezas'] ?? '') . "\n\nOportunidades de mejora:\n" . ($visita['oportunidades_mejora'] ?? '') . "\n\nRecomendaciones:\n" . ($visita['recomendaciones'] ?? '') . "\n\nCompromisos:\n" . ($visita['compromisos'] ?? '') . "\n\nPróxima revisión: " . (!empty($visita['fecha_proxima_revision']) ? date('d/m/Y', strtotime($visita['fecha_proxima_revision'])) : 'Pendiente') . "\n\nAtentamente,\nColegio Integral del Norte";
      $mailto = 'mailto:' . urlencode($email_doc) . '?subject=' . urlencode($subj) . '&body=' . urlencode($body);
    ?>
    <div class="action-bar">
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-arrow-left me-1"></i>Volver</a>
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nueva</a>
      <button type="button" class="btn-cin btn-info" onclick="window.print()"><i class="fas fa-print me-1"></i>Imprimir</button>
      <?php if (!empty($email_doc)): ?>
      <a href="<?php echo htmlspecialchars($mailto); ?>" class="btn-cin btn-success"><i class="fas fa-envelope me-1"></i>Enviar por correo</a>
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
        <h3>Acta de Visita y Acompañamiento</h3>
        <p style="font-size:0.84rem; color:var(--cin-muted);">Acta N° <?php echo (int)$visita['id']; ?> · Fecha: <?php echo date('d/m/Y', strtotime($visita['fecha_visita'])); ?></p>
      </div>
      <div class="doc-body">
        <p>Siendo el día <strong><?php echo date('d/m/Y', strtotime($visita['fecha_visita'])); ?></strong>, se realiza visita de tipo <strong><?php echo htmlspecialchars($visita['tipo_visita']); ?></strong> al docente abajo relacionado.</p>
        <div class="field-row">
          <div class="field"><div class="field-label">Docente</div><div class="field-value"><?php echo htmlspecialchars(($visita['nombre'] ?? '').' '.($visita['apellido'] ?? '')); ?></div></div>
          <div class="field"><div class="field-label">Asignatura</div><div class="field-value"><?php echo htmlspecialchars($visita['asignatura'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Grado / Grupo</div><div class="field-value"><?php echo htmlspecialchars(($visita['grado_nombre'] ?? '—') . ' / ' . ($visita['grupo_nombre'] ?? '—')); ?></div></div>
        </div>
        <div class="field-row">
          <div class="field"><div class="field-label">Visitador</div><div class="field-value"><?php echo htmlspecialchars(($visita['visit_nombre'] ?? '').' '.($visita['visit_ape'] ?? '')); ?></div></div>
          <div class="field"><div class="field-label">Próxima revisión</div><div class="field-value"><?php echo !empty($visita['fecha_proxima_revision']) ? date('d/m/Y', strtotime($visita['fecha_proxima_revision'])) : 'Pendiente'; ?></div></div>
        </div>
        <?php if (!empty($visita['proposito'])): ?>
        <div class="doc-block"><div class="block-label">Propósito</div><div class="block-value"><?php echo nl2br(htmlspecialchars($visita['proposito'])); ?></div></div>
        <?php endif; ?>
        <?php if (!empty($visita['aspectos_observados'])): ?>
        <div class="doc-block"><div class="block-label">Aspectos observados</div><div class="block-value"><?php echo nl2br(htmlspecialchars($visita['aspectos_observados'])); ?></div></div>
        <?php endif; ?>
        <?php if (!empty($visita['fortalezas'])): ?>
        <div class="doc-block"><div class="block-label">Fortalezas</div><div class="block-value"><?php echo nl2br(htmlspecialchars($visita['fortalezas'])); ?></div></div>
        <?php endif; ?>
        <?php if (!empty($visita['oportunidades_mejora'])): ?>
        <div class="doc-block"><div class="block-label">Oportunidades de mejora</div><div class="block-value"><?php echo nl2br(htmlspecialchars($visita['oportunidades_mejora'])); ?></div></div>
        <?php endif; ?>
        <?php if (!empty($visita['recomendaciones'])): ?>
        <div class="doc-block"><div class="block-label">Recomendaciones</div><div class="block-value"><?php echo nl2br(htmlspecialchars($visita['recomendaciones'])); ?></div></div>
        <?php endif; ?>
        <?php if (!empty($visita['compromisos'])): ?>
        <div class="doc-block"><div class="block-label">Compromisos</div><div class="block-value"><?php echo nl2br(htmlspecialchars($visita['compromisos'])); ?></div></div>
        <?php endif; ?>
        <div class="doc-signatures">
          <div class="sig"><div class="line"><?php echo htmlspecialchars(($visita['visit_nombre'] ?? '').' '.($visita['visit_ape'] ?? '') ?: 'Visitador'); ?></div><div class="sub">Visitador / Coordinación</div></div>
          <div class="sig"><div class="line"><?php echo htmlspecialchars(($visita['nombre'] ?? '').' '.($visita['apellido'] ?? '') ?: 'Docente'); ?></div><div class="sub">Docente visitado</div></div>
        </div>
      </div>
      <div class="doc-footer">Documento generado el <?php echo date('d/m/Y H:i:s'); ?> · Colegio Integral del Norte · CIN</div>
    </div>

  <?php else: ?>
    <div class="alert-cin">Acta no encontrada. <a href="?action=listar" class="btn-cin btn-sec btn-sm">Volver</a></div>
  <?php endif; ?>
</div>
</body>
</html>
