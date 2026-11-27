<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol, ['admin','coordinador','docente'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$PAGE_TITLE = "Actas de Compromisos";
$usuario_id = (int)($_SESSION['user_id'] ?? 0);
$action = $_GET['action'] ?? 'listar';
$id = (int)($_GET['id'] ?? 0);
$msg = '';
try {
    $db = Database::getInstance()->getConnection();
    $colegio = $db->query("SELECT * FROM colegio LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'acta') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO actas_compromisos
                (citacion_id, estudiante_id, acudiente_id, fecha_acta, lugar, responsable_id, compromisos, plazos, estado)
                VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $_POST['citacion_id'] ?: null, (int)$_POST['estudiante_id'], $_POST['acudiente_id'] ?: null,
                $_POST['fecha_acta'], $_POST['lugar'] ?? null, $usuario_id,
                $_POST['compromisos'], $_POST['plazos'] ?? null, $_POST['estado'] ?? 'Vigente'
            ]);
            $nuevo_id = (int)$db->lastInsertId();
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Acta registrada. <a href="?action=ver&id=' . $nuevo_id . '" class="btn-cin btn-sm">Ver documento</a></div>';
            $action = 'listar';
        } catch (Throwable $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

try {
    $estudiantes = $db->query("SELECT e.id, e.identificacion, e.primer_nombre, e.primer_apellido, e.email_personal, gd.nombre as grado_nombre, gp.nombre as grupo_nombre FROM estudiantes e LEFT JOIN grados gd ON e.grado_id = gd.id LEFT JOIN grupos gp ON e.grupo_id = gp.id WHERE e.estado='Matriculado' ORDER BY e.primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
    $acudientes = $db->query("SELECT id, identificacion, primer_nombre, primer_apellido, parentesco, celular, email FROM acudientes ORDER BY primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
    $estudiante_acudiente = [];
    foreach ($db->query("SELECT estudiante_id, acudiente_id FROM estudiante_acudiente WHERE principal=1")->fetchAll(PDO::FETCH_ASSOC) as $ea) {
        $estudiante_acudiente[$ea['estudiante_id']] = $ea['acudiente_id'];
    }
} catch (Throwable $e) { $estudiantes = []; $acudientes = []; $estudiante_acudiente = []; }

$rows = [];
try {
    $rows = $db->query("SELECT a.*, e.primer_nombre, e.primer_apellido, e.identificacion, e.email_personal,
                              ac.primer_nombre as acu_nom, ac.primer_apellido as acu_ape, ac.email as acu_email, ac.parentesco
                       FROM actas_compromisos a
                       LEFT JOIN estudiantes e ON a.estudiante_id = e.id
                       LEFT JOIN acudientes ac ON a.acudiente_id = ac.id
                       ORDER BY a.fecha_acta DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$acta = null; $acudiente_full = null; $responsable_full = null;
if ($action === 'ver' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT a.*, e.primer_nombre, e.segundo_nombre, e.primer_apellido, e.segundo_apellido, e.identificacion, e.email_personal, gd.nombre as grado_nombre, gp.nombre as grupo_nombre, u.nombre as resp_nombre, u.apellido as resp_ape
                              FROM actas_compromisos a
                              LEFT JOIN estudiantes e ON a.estudiante_id = e.id
                              LEFT JOIN grados gd ON e.grado_id = gd.id
                              LEFT JOIN grupos gp ON e.grupo_id = gp.id
                              LEFT JOIN usuarios u ON a.responsable_id = u.id
                              WHERE a.id = ?");
        $stmt->execute([$id]);
        $acta = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($acta && $acta['acudiente_id']) {
            $stmt = $db->prepare("SELECT * FROM acudientes WHERE id = ?");
            $stmt->execute([$acta['acudiente_id']]);
            $acudiente_full = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) { $acta = null; }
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
.alert-cin { padding:12px 14px; border-radius:8px; margin-bottom:14px; font-size:0.86rem; border-left:3px solid var(--cin-primary); background:#FFF5F5; color:var(--cin-primary-dark); }
.alert-cin.ok { border-left-color:#15803d; background:#F0FDF4; color:#14532d; }
.empty { text-align:center; padding:30px; color:var(--cin-muted); }
.empty i { font-size:2rem; color:var(--cin-border); margin-bottom:8px; }
.table { width:100%; border-collapse:collapse; font-size:0.86rem; }
.table th { background:var(--cin-cream); color:var(--cin-text); font-weight:600; padding:10px 12px; border-bottom:1px solid var(--cin-border); text-align:left; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px; }
.table td { padding:10px 12px; border-bottom:1px solid var(--cin-border); }
.table tr:hover td { background:var(--cin-primary-soft); }
.badge { display:inline-block; padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:600; }
.b-vigente { background:#D4EDDA; color:#155724; }
.b-cumplido { background:#D1ECF1; color:#0C5460; }
.b-incumplido { background:#F8D7DA; color:#721C24; }
.b-anulado { background:#E2E3E5; color:#383d41; }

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
    <div class="icon-box"><i class="fas fa-file-contract"></i></div>
    <div><h1>Actas de Compromisos</h1><p>Registro, impresión y envío por correo.</p></div>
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
            <thead><tr><th>Fecha</th><th>Estudiante</th><th>Acudiente</th><th>Lugar</th><th>Compromisos</th><th>Estado</th><th>Acción</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?php echo date('d/m/Y', strtotime($r['fecha_acta'])); ?></td>
                  <td><?php echo htmlspecialchars($r['primer_nombre'].' '.$r['primer_apellido']); ?></td>
                  <td><?php echo htmlspecialchars(($r['acu_nom'] ?? '').' '.($r['acu_ape'] ?? '')); ?></td>
                  <td><?php echo htmlspecialchars($r['lugar'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars(mb_substr($r['compromisos'],0,40)).(mb_strlen($r['compromisos'])>40?'...':''); ?></td>
                  <td><span class="badge b-<?php echo strtolower($r['estado']); ?>"><?php echo htmlspecialchars($r['estado']); ?></span></td>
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
      <button type="submit" form="formActa" class="btn-cin btn-success"><i class="fas fa-save me-1"></i>Guardar acta</button>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-plus me-2"></i>Nueva Acta de Compromiso</h3>
      <form method="POST" action="?action=listar" id="formActa">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="acta">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Estudiante *</label>
            <select name="estudiante_id" id="estudiante_id" class="form-select" required onchange="cambiarEstudiante()">
              <option value="">Seleccione...</option>
              <?php foreach ($estudiantes as $e): ?>
                <option value="<?php echo $e['id']; ?>" data-acudiente="<?php echo $estudiante_acudiente[$e['id']] ?? ''; ?>"><?php echo htmlspecialchars($e['identificacion'].' · '.$e['primer_nombre'].' '.$e['primer_apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Acudiente</label>
            <select name="acudiente_id" id="acudiente_id" class="form-select">
              <option value="">Seleccione...</option>
              <?php foreach ($acudientes as $a): ?>
                <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['identificacion'].' · '.$a['primer_nombre'].' '.$a['primer_apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6"><label class="form-label">Citación relacionada (ID)</label><input type="number" name="citacion_id" class="form-control"></div>
          <div class="col-md-6"><label class="form-label">Lugar</label><input type="text" name="lugar" class="form-control" placeholder="Ej: Coordinación"></div>
          <div class="col-md-6"><label class="form-label">Fecha del acta *</label><input type="date" name="fecha_acta" class="form-control" required value="<?php echo date('Y-m-d'); ?>"></div>
          <div class="col-md-6">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
              <option value="Vigente">Vigente</option>
              <option value="Cumplido">Cumplido</option>
              <option value="Incumplido">Incumplido</option>
              <option value="Anulado">Anulado</option>
            </select>
          </div>
          <div class="col-12"><label class="form-label">Compromisos *</label><textarea name="compromisos" class="form-control" rows="4" required></textarea></div>
          <div class="col-12"><label class="form-label">Plazos</label><textarea name="plazos" class="form-control" rows="2" placeholder="Ej: 30 días, fin de periodo, etc."></textarea></div>
        </div>
      </form>
    </div>

  <?php elseif ($action === 'ver' && $acta): ?>
    <?php
      $email_est = $acta['email_personal'] ?? '';
      $email_acu = $acudiente_full['email'] ?? '';
      $mailto_to = $email_acu ?: $email_est;
      $mailto_cc = $email_acu ? '&cc=' . urlencode($email_est) : '';
      $subj = 'Acta de Compromiso - Colegio Integral del Norte';
      $body = "Estimado/a acudiente,\n\nSe suscribe el siguiente acta de compromiso con el estudiante " . ($acta['primer_nombre'] ?? '') . " " . ($acta['primer_apellido'] ?? '') . " (identificación " . ($acta['identificacion'] ?? '') . ") el día " . date('d/m/Y', strtotime($acta['fecha_acta'])) . ".\n\nLugar: " . ($acta['lugar'] ?? '—') . "\n\nCompromisos:\n" . ($acta['compromisos'] ?? '') . "\n\nPlazos:\n" . ($acta['plazos'] ?? '') . "\n\nEstado: " . ($acta['estado'] ?? '') . "\n\nAtentamente,\nColegio Integral del Norte";
      $mailto = 'mailto:' . urlencode($mailto_to) . '?subject=' . urlencode($subj) . $mailto_cc . '&body=' . urlencode($body);
    ?>
    <div class="action-bar">
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-arrow-left me-1"></i>Volver</a>
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nueva</a>
      <button type="button" class="btn-cin btn-info" onclick="window.print()"><i class="fas fa-print me-1"></i>Imprimir</button>
      <a href="<?php echo htmlspecialchars($mailto); ?>" class="btn-cin btn-success"><i class="fas fa-envelope me-1"></i>Enviar por correo</a>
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
        <h3>Acta de Compromisos</h3>
        <p style="font-size:0.84rem; color:var(--cin-muted);">Acta N° <?php echo (int)$acta['id']; ?> · Fecha: <?php echo date('d/m/Y', strtotime($acta['fecha_acta'])); ?></p>
      </div>
      <div class="doc-body">
        <p>Siendo el día <strong><?php echo date('d/m/Y', strtotime($acta['fecha_acta'])); ?></strong>, en <strong><?php echo htmlspecialchars($acta['lugar'] ?? 'la institución'); ?></strong>, se reúnen el responsable del Colegio Integral del Norte, el estudiante y el acudiente, para suscribir el presente acta de compromisos:</p>
        <div class="field-row">
          <div class="field"><div class="field-label">Estudiante</div><div class="field-value"><?php echo htmlspecialchars(($acta['primer_nombre'] ?? '').' '.($acta['segundo_nombre'] ?? '').' '.($acta['primer_apellido'] ?? '').' '.($acta['segundo_apellido'] ?? '')); ?></div></div>
          <div class="field"><div class="field-label">Identificación</div><div class="field-value"><?php echo htmlspecialchars($acta['identificacion'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Grado / Grupo</div><div class="field-value"><?php echo htmlspecialchars(($acta['grado_nombre'] ?? '—') . ' / ' . ($acta['grupo_nombre'] ?? '—')); ?></div></div>
        </div>
        <?php if ($acudiente_full): ?>
        <div class="field-row">
          <div class="field"><div class="field-label">Acudiente</div><div class="field-value"><?php echo htmlspecialchars(($acudiente_full['primer_nombre'] ?? '').' '.($acudiente_full['primer_apellido'] ?? '')); ?></div></div>
          <div class="field"><div class="field-label">Parentesco</div><div class="field-value"><?php echo htmlspecialchars($acudiente_full['parentesco'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Celular</div><div class="field-value"><?php echo htmlspecialchars($acudiente_full['celular'] ?? '—'); ?></div></div>
        </div>
        <?php endif; ?>
        <div class="doc-block">
          <div class="block-label">Compromisos adquiridos</div>
          <div class="block-value"><?php echo nl2br(htmlspecialchars($acta['compromisos'])); ?></div>
        </div>
        <?php if (!empty($acta['plazos'])): ?>
        <div class="doc-block">
          <div class="block-label">Plazos</div>
          <div class="block-value"><?php echo nl2br(htmlspecialchars($acta['plazos'])); ?></div>
        </div>
        <?php endif; ?>
        <div class="field-row">
          <div class="field"><div class="field-label">Estado</div><div class="field-value"><?php echo htmlspecialchars($acta['estado']); ?></div></div>
          <div class="field"><div class="field-label">Responsable</div><div class="field-value"><?php echo htmlspecialchars(($acta['resp_nombre'] ?? '').' '.($acta['resp_ape'] ?? '')); ?></div></div>
        </div>
        <p style="margin-top:18px; font-size:0.86rem; color:var(--cin-muted);">Para constancia de lo anterior, se firma el presente acta por las partes intervinientes.</p>
        <div class="doc-signatures">
          <div class="sig"><div class="line"><?php echo htmlspecialchars(($acta['resp_nombre'] ?? '').' '.($acta['resp_ape'] ?? '') ?: 'Responsable'); ?></div><div class="sub">Responsable de la institución</div></div>
          <div class="sig"><div class="line">Acudiente</div><div class="sub">Firma</div></div>
        </div>
      </div>
      <div class="doc-footer">Documento generado el <?php echo date('d/m/Y H:i:s'); ?> · Colegio Integral del Norte · CIN</div>
    </div>

  <?php else: ?>
    <div class="alert-cin">Acta no encontrada. <a href="?action=listar" class="btn-cin btn-sec btn-sm">Volver</a></div>
  <?php endif; ?>
</div>
<script>
function cambiarEstudiante() {
  const sel = document.getElementById('estudiante_id');
  const acuSel = document.getElementById('acudiente_id');
  if (!sel || !acuSel) return;
  const opt = sel.options[sel.selectedIndex];
  const acuId = opt.getAttribute('data-acudiente');
  if (acuId) {
    for (let i = 0; i < acuSel.options.length; i++) {
      if (acuSel.options[i].value === acuId) {
        acuSel.selectedIndex = i;
        break;
      }
    }
  }
}
</script>
</body>
</html>
