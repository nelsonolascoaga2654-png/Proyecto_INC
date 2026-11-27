<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol, ['admin','coordinador','docente'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$PAGE_TITLE = "Planes de Mejoramiento";
$usuario_id = (int)($_SESSION['user_id'] ?? 0);
$action = $_GET['action'] ?? 'listar';
$id = (int)($_GET['id'] ?? 0);
$msg = '';
try {
    $db = Database::getInstance()->getConnection();
    $colegio = $db->query("SELECT * FROM colegio LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}

// Guardar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'plan') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO planes_mejoramiento
                (estudiante_id, area_id, tipo, dificultades, objetivo, actividades, recursos, responsables, fecha_inicio, fecha_plazo, evidencias, acuerdos_acudiente, observaciones, estado)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                (int)$_POST['estudiante_id'], $_POST['area_id'] ?: null, $_POST['tipo'] ?? 'Académico',
                $_POST['dificultades'], $_POST['objetivo'],
                $_POST['actividades'] ?? null, $_POST['recursos'] ?? null, $_POST['responsables'] ?? null,
                $_POST['fecha_inicio'] ?: null, $_POST['fecha_plazo'] ?: null,
                $_POST['evidencias'] ?? null, $_POST['acuerdos_acudiente'] ?? null, $_POST['observaciones'] ?? null,
                $_POST['estado'] ?? 'Formulado'
            ]);
            $nuevo_id = (int)$db->lastInsertId();
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Plan de mejoramiento registrado. <a href="?action=ver&id=' . $nuevo_id . '" class="btn-cin btn-sm">Ver documento</a></div>';
            $action = 'listar';
        } catch (Throwable $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

try {
    $estudiantes = $db->query("SELECT e.id, e.identificacion, e.primer_nombre, e.primer_apellido, e.email_personal, gd.nombre as grado_nombre, gp.nombre as grupo_nombre FROM estudiantes e LEFT JOIN grados gd ON e.grado_id = gd.id LEFT JOIN grupos gp ON e.grupo_id = gp.id WHERE e.estado='Matriculado' ORDER BY e.primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
    $areas = $db->query("SELECT id, nombre FROM areas ORDER BY orden")->fetchAll(PDO::FETCH_ASSOC);
    $estudiante_acudiente = [];
    foreach ($db->query("SELECT estudiante_id, acudiente_id FROM estudiante_acudiente WHERE principal=1")->fetchAll(PDO::FETCH_ASSOC) as $ea) {
        $estudiante_acudiente[$ea['estudiante_id']] = $ea['acudiente_id'];
    }
} catch (Throwable $e) { $estudiantes = []; $areas = []; $estudiante_acudiente = []; }

$rows = [];
try {
    $w = []; $p = [];
    if (!empty($_GET['filtro_estado'])) { $w[] = "pm.estado = ?"; $p[] = $_GET['filtro_estado']; }
    $sql = "SELECT pm.*, e.primer_nombre, e.primer_apellido, e.identificacion, e.email_personal,
                   a.nombre as area_nombre, ac.primer_nombre as acu_nom, ac.primer_apellido as acu_ape, ac.email as acu_email, ac.celular as acu_cel, ac.parentesco
            FROM planes_mejoramiento pm
            LEFT JOIN estudiantes e ON pm.estudiante_id = e.id
            LEFT JOIN areas a ON pm.area_id = a.id
            LEFT JOIN acudientes ac ON (
                SELECT acudiente_id FROM estudiante_acudiente WHERE estudiante_id = e.id AND principal=1 LIMIT 1
            ) = ac.id";
    if ($w) $sql .= " WHERE " . implode(' AND ', $w);
    $sql .= " ORDER BY pm.created_at DESC";
    $stmt = $db->prepare($sql); $stmt->execute($p); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$plan = null; $acudiente_full = null;
if ($action === 'ver' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT pm.*, e.primer_nombre, e.segundo_nombre, e.primer_apellido, e.segundo_apellido, e.identificacion, e.email_personal, gd.nombre as grado_nombre, gp.nombre as grupo_nombre, a.nombre as area_nombre,
                                     u.nombre as resp_nombre, u.apellido as resp_ape
                              FROM planes_mejoramiento pm
                              LEFT JOIN estudiantes e ON pm.estudiante_id = e.id
                              LEFT JOIN grados gd ON e.grado_id = gd.id
                              LEFT JOIN grupos gp ON e.grupo_id = gp.id
                              LEFT JOIN areas a ON pm.area_id = a.id
                              LEFT JOIN usuarios u ON e.id = u.estudiante_id
                              WHERE pm.id = ?");
        $stmt->execute([$id]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($plan) {
            $stmt = $db->prepare("SELECT ac.* FROM acudientes ac JOIN estudiante_acudiente ea ON ac.id = ea.acudiente_id WHERE ea.estudiante_id = ? AND ea.principal=1 LIMIT 1");
            $stmt->execute([$plan['estudiante_id']]);
            $acudiente_full = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) { $plan = null; }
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
.b-formulado { background:#FFF3CD; color:#856404; }
.b-enejecución { background:#D1ECF1; color:#0C5460; }
.b-cumplido { background:#D4EDDA; color:#155724; }
.b-requiereeguimiento { background:#F8D7DA; color:#721C24; }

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
    <div class="icon-box"><i class="fas fa-people-arrows"></i></div>
    <div><h1>Planes de Mejoramiento</h1><p>Registro, impresión y envío por correo. Sin manejo de notas.</p></div>
  </div>

  <?php echo $msg; ?>

  <?php if ($action === 'listar'): ?>
    <div class="action-bar">
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nuevo plan</a>
      <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap; margin-left:auto;">
        <select name="filtro_estado" class="form-select" style="max-width:220px;">
          <option value="">Todos los estados</option>
          <option value="Formulado" <?php echo ($_GET['filtro_estado'] ?? '')==='Formulado'?'selected':''; ?>>Formulado</option>
          <option value="En Ejecución" <?php echo ($_GET['filtro_estado'] ?? '')==='En Ejecución'?'selected':''; ?>>En Ejecución</option>
          <option value="Cumplido" <?php echo ($_GET['filtro_estado'] ?? '')==='Cumplido'?'selected':''; ?>>Cumplido</option>
          <option value="Requiere Seguimiento" <?php echo ($_GET['filtro_estado'] ?? '')==='Requiere Seguimiento'?'selected':''; ?>>Requiere Seguimiento</option>
        </select>
        <button class="btn-cin btn-sec"><i class="fas fa-filter"></i> Filtrar</button>
      </form>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-list me-2"></i>Planes registrados (<?php echo count($rows); ?>)</h3>
      <?php if (empty($rows)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay planes</h4><p>Crea el primero con el botón "Crear nuevo plan".</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Estudiante</th><th>Área</th><th>Tipo</th><th>Objetivo</th><th>Plazo</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?php echo htmlspecialchars($r['primer_nombre'].' '.$r['primer_apellido']); ?></td>
                  <td><?php echo htmlspecialchars($r['area_nombre'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($r['tipo']); ?></td>
                  <td><?php echo htmlspecialchars(mb_substr($r['objetivo'],0,40)).(mb_strlen($r['objetivo'])>40?'...':''); ?></td>
                  <td><?php echo $r['fecha_plazo'] ? date('d/m/Y', strtotime($r['fecha_plazo'])) : '—'; ?></td>
                  <td><span class="badge b-<?php echo strtolower(str_replace(' ','',str_replace('ú','u',$r['estado']))); ?>"><?php echo htmlspecialchars($r['estado']); ?></span></td>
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
      <button type="submit" form="formPlan" class="btn-cin btn-success"><i class="fas fa-save me-1"></i>Guardar plan</button>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-plus me-2"></i>Nuevo Plan de Mejoramiento</h3>
      <form method="POST" action="?action=listar" id="formPlan">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="plan">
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
          <div class="col-md-3">
            <label class="form-label">Área / Competencia</label>
            <select name="area_id" class="form-select"><option value="">—</option><?php foreach ($areas as $a): ?><option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['nombre']); ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Tipo</label>
            <select name="tipo" class="form-select">
              <option value="Académico">Académico</option>
              <option value="Comportamental">Comportamental</option>
              <option value="Asistencia">Asistencia</option>
              <option value="Convivencial">Convivencial</option>
            </select>
          </div>
          <div class="col-12"><label class="form-label">Dificultades identificadas *</label><textarea name="dificultades" class="form-control" rows="3" required></textarea></div>
          <div class="col-12"><label class="form-label">Objetivo de mejoramiento *</label><textarea name="objetivo" class="form-control" rows="2" required></textarea></div>
          <div class="col-12"><label class="form-label">Actividades</label><textarea name="actividades" class="form-control" rows="3"></textarea></div>
          <div class="col-md-6"><label class="form-label">Recursos</label><textarea name="recursos" class="form-control" rows="2"></textarea></div>
          <div class="col-md-6"><label class="form-label">Responsables</label><textarea name="responsables" class="form-control" rows="2"></textarea></div>
          <div class="col-md-4"><label class="form-label">Fecha de inicio</label><input type="date" name="fecha_inicio" class="form-control"></div>
          <div class="col-md-4"><label class="form-label">Fecha de plazo</label><input type="date" name="fecha_plazo" class="form-control"></div>
          <div class="col-md-4">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
              <option value="Formulado">Formulado</option>
              <option value="En Ejecución">En Ejecución</option>
              <option value="Cumplido">Cumplido</option>
              <option value="Requiere Seguimiento">Requiere Seguimiento</option>
            </select>
          </div>
          <div class="col-12"><label class="form-label">Evidencias</label><textarea name="evidencias" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Acuerdos con el acudiente</label><textarea name="acuerdos_acudiente" class="form-control" rows="2"></textarea></div>
          <div class="col-12"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control" rows="2"></textarea></div>
        </div>
      </form>
    </div>

  <?php elseif ($action === 'ver' && $plan): ?>
    <?php
      $email_est = $plan['email_personal'] ?? '';
      $email_acu = $acudiente_full['email'] ?? '';
      $mailto_to = $email_acu ?: $email_est;
      $mailto_cc = $email_acu ? '&cc=' . urlencode($email_est) : '';
      $subj = 'Plan de Mejoramiento - Colegio Integral del Norte';
      $body = "Estimado/a acudiente,\n\nSe formula plan de mejoramiento para el estudiante " . ($plan['primer_nombre'] ?? '') . " " . ($plan['primer_apellido'] ?? '') . " con identificación " . ($plan['identificacion'] ?? '') . ".\n\nTipo: " . ($plan['tipo'] ?? '') . "\nÁrea: " . ($plan['area_nombre'] ?? '—') . "\n\nDificultades identificadas:\n" . ($plan['dificultades'] ?? '') . "\n\nObjetivo de mejoramiento:\n" . ($plan['objetivo'] ?? '') . "\n\nActividades:\n" . ($plan['actividades'] ?? '') . "\n\nResponsables: " . ($plan['responsables'] ?? '') . "\nFecha de inicio: " . (!empty($plan['fecha_inicio']) ? date('d/m/Y', strtotime($plan['fecha_inicio'])) : '—') . "\nFecha de plazo: " . (!empty($plan['fecha_plazo']) ? date('d/m/Y', strtotime($plan['fecha_plazo'])) : '—') . "\nEstado: " . ($plan['estado'] ?? '') . "\n\nAtentamente,\nColegio Integral del Norte";
      $mailto = 'mailto:' . urlencode($mailto_to) . '?subject=' . urlencode($subj) . $mailto_cc . '&body=' . urlencode($body);
    ?>
    <div class="action-bar">
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-arrow-left me-1"></i>Volver</a>
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nuevo</a>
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
        <h3>Plan de Mejoramiento</h3>
        <p style="font-size:0.84rem; color:var(--cin-muted);">Plan N° <?php echo (int)$plan['id']; ?> · Fecha: <?php echo date('d/m/Y'); ?></p>
      </div>
      <div class="doc-body">
        <p>Por medio del presente documento se formaliza el plan de mejoramiento para el estudiante abajo relacionado, con el fin de superar las dificultades identificadas y alcanzar los objetivos propuestos.</p>
        <div class="field-row">
          <div class="field"><div class="field-label">Estudiante</div><div class="field-value"><?php echo htmlspecialchars(($plan['primer_nombre'] ?? '').' '.($plan['segundo_nombre'] ?? '').' '.($plan['primer_apellido'] ?? '').' '.($plan['segundo_apellido'] ?? '')); ?></div></div>
          <div class="field"><div class="field-label">Identificación</div><div class="field-value"><?php echo htmlspecialchars($plan['identificacion'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Grado / Grupo</div><div class="field-value"><?php echo htmlspecialchars(($plan['grado_nombre'] ?? '—') . ' / ' . ($plan['grupo_nombre'] ?? '—')); ?></div></div>
        </div>
        <?php if ($acudiente_full): ?>
        <div class="field-row">
          <div class="field"><div class="field-label">Acudiente</div><div class="field-value"><?php echo htmlspecialchars(($acudiente_full['primer_nombre'] ?? '').' '.($acudiente_full['primer_apellido'] ?? '')); ?></div></div>
          <div class="field"><div class="field-label">Parentesco</div><div class="field-value"><?php echo htmlspecialchars($acudiente_full['parentesco'] ?? '—'); ?></div></div>
          <div class="field"><div class="field-label">Celular</div><div class="field-value"><?php echo htmlspecialchars($acudiente_full['celular'] ?? '—'); ?></div></div>
        </div>
        <?php endif; ?>
        <div class="field-row">
          <div class="field"><div class="field-label">Tipo de plan</div><div class="field-value"><?php echo htmlspecialchars($plan['tipo']); ?></div></div>
          <div class="field"><div class="field-label">Área</div><div class="field-value"><?php echo htmlspecialchars($plan['area_nombre'] ?? '—'); ?></div></div>
        </div>
        <div class="doc-block"><div class="block-label">Dificultades identificadas</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['dificultades'])); ?></div></div>
        <div class="doc-block"><div class="block-label">Objetivo de mejoramiento</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['objetivo'])); ?></div></div>
        <?php if (!empty($plan['actividades'])): ?><div class="doc-block"><div class="block-label">Actividades</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['actividades'])); ?></div></div><?php endif; ?>
        <?php if (!empty($plan['recursos'])): ?><div class="doc-block"><div class="block-label">Recursos</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['recursos'])); ?></div></div><?php endif; ?>
        <?php if (!empty($plan['responsables'])): ?><div class="doc-block"><div class="block-label">Responsables</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['responsables'])); ?></div></div><?php endif; ?>
        <?php if (!empty($plan['evidencias'])): ?><div class="doc-block"><div class="block-label">Evidencias</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['evidencias'])); ?></div></div><?php endif; ?>
        <?php if (!empty($plan['acuerdos_acudiente'])): ?><div class="doc-block"><div class="block-label">Acuerdos con el acudiente</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['acuerdos_acudiente'])); ?></div></div><?php endif; ?>
        <?php if (!empty($plan['observaciones'])): ?><div class="doc-block"><div class="block-label">Observaciones</div><div class="block-value"><?php echo nl2br(htmlspecialchars($plan['observaciones'])); ?></div></div><?php endif; ?>
        <div class="field-row">
          <div class="field"><div class="field-label">Fecha de inicio</div><div class="field-value"><?php echo !empty($plan['fecha_inicio']) ? date('d/m/Y', strtotime($plan['fecha_inicio'])) : '—'; ?></div></div>
          <div class="field"><div class="field-label">Fecha de plazo</div><div class="field-value"><?php echo !empty($plan['fecha_plazo']) ? date('d/m/Y', strtotime($plan['fecha_plazo'])) : '—'; ?></div></div>
          <div class="field"><div class="field-label">Estado</div><div class="field-value"><?php echo htmlspecialchars($plan['estado']); ?></div></div>
        </div>
        <div class="doc-signatures">
          <div class="sig"><div class="line">Coordinación Académica</div><div class="sub">Responsable</div></div>
          <div class="sig"><div class="line">Acudiente</div><div class="sub">Firma de compromiso</div></div>
        </div>
      </div>
      <div class="doc-footer">Documento generado el <?php echo date('d/m/Y H:i:s'); ?> · Colegio Integral del Norte · CIN</div>
    </div>

  <?php else: ?>
    <div class="alert-cin">Plan no encontrado. <a href="?action=listar" class="btn-cin btn-sec btn-sm">Volver</a></div>
  <?php endif; ?>
</div>
<script>
function cambiarEstudiante() {
  // Placeholder para futura funcionalidad de autocompletar acudiente
}
</script>
</body>
</html>
