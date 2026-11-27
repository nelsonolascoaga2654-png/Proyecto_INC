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
$PAGE_TITLE = "Citaciones y Atención a Padres";
$usuario_id = (int)($_SESSION['user_id'] ?? 0);
$action = $_GET['action'] ?? 'listar';
$id = (int)($_GET['id'] ?? 0);
$msg = '';
$colegio = [];
try {
    $db = Database::getInstance()->getConnection();
    $colegio = $db->query("SELECT * FROM colegio LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {}

// Guardar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'citacion') {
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
                $usuario_id, $_POST['medio_envio'] ?? 'Física',
                isset($_POST['constancia_envio']) ? 1 : 0, $_POST['asistio'] ?? 'Pendiente',
                $_POST['compromisos_acordados'] ?? null, $_POST['fecha_seguimiento'] ?: null,
                $_POST['estado_seguimiento'] ?? 'Pendiente', $_POST['observaciones'] ?? null
            ]);
            $nuevo_id = (int)$db->lastInsertId();
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Citación registrada. <a href="?action=ver&id=' . $nuevo_id . '" class="btn-cin btn-sm">Ver documento</a></div>';
            $action = 'listar';
        } catch (Throwable $e) {
            $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

try {
    $estudiantes = $db->query("SELECT e.id, e.identificacion, e.primer_nombre, e.primer_apellido, e.email_personal, e.grado_id, g.nombre as grado_nombre, gr.nombre as grupo_nombre FROM estudiantes e LEFT JOIN grados g ON e.grado_id = g.id LEFT JOIN grupos gr ON e.grupo_id = gr.id WHERE e.estado='Matriculado' ORDER BY e.primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
    $acudientes = $db->query("SELECT id, identificacion, primer_nombre, primer_apellido, parentesco, celular, email FROM acudientes ORDER BY primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
    $estudiante_acudiente = [];
    foreach ($db->query("SELECT estudiante_id, acudiente_id, principal FROM estudiante_acudiente")->fetchAll(PDO::FETCH_ASSOC) as $ea) {
        $estudiante_acudiente[$ea['estudiante_id']] = $ea['acudiente_id'];
    }
} catch (Throwable $e) {
    $estudiantes = []; $acudientes = []; $estudiante_acudiente = [];
}

// Listado
$where = []; $params = [];
if (!empty($_GET['filtro_tipo'])) { $where[] = "c.tipo_citacion = ?"; $params[] = $_GET['filtro_tipo']; }
if (!empty($_GET['filtro_asistio'])) { $where[] = "c.asistio = ?"; $params[] = $_GET['filtro_asistio']; }
$sql = "SELECT c.*, e.primer_nombre, e.primer_apellido, e.identificacion, e.email_personal,
               a.primer_nombre as acu_nom, a.primer_apellido as acu_ape, a.email as acu_email, a.celular as acu_cel, a.parentesco
        FROM citaciones_padres c
        LEFT JOIN estudiantes e ON c.estudiante_id = e.id
        LEFT JOIN acudientes a ON c.acudiente_id = a.id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY c.fecha_citacion DESC";
$rows = [];
try { $stmt = $db->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}

// Ver
$citacion = null; $estudiante_full = null; $acudiente_full = null;
if ($action === 'ver' && $id > 0) {
    try {
        $stmt = $db->prepare("SELECT c.*, e.primer_nombre, e.segundo_nombre, e.primer_apellido, e.segundo_apellido, e.identificacion, e.email_personal, e.grado_id, e.grupo_id, gd.nombre as grado_nombre, gp.nombre as grupo_nombre, u.nombre as resp_nombre, u.apellido as resp_ape
                              FROM citaciones_padres c
                              LEFT JOIN estudiantes e ON c.estudiante_id = e.id
                              LEFT JOIN grados gd ON e.grado_id = gd.id
                              LEFT JOIN grupos gp ON e.grupo_id = gp.id
                              LEFT JOIN usuarios u ON c.responsable_id = u.id
                              WHERE c.id = ?");
        $stmt->execute([$id]);
        $citacion = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($citacion && $citacion['acudiente_id']) {
            $stmt = $db->prepare("SELECT * FROM acudientes WHERE id = ?");
            $stmt->execute([$citacion['acudiente_id']]);
            $acudiente_full = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) { $citacion = null; }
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
/* Barra de acciones */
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
.badge { display:inline-block; padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:600; }
.b-pendiente { background:#FFF3CD; color:#856404; }
.b-si { background:#D4EDDA; color:#155724; }
.b-no { background:#F8D7DA; color:#721C24; }
.b-reagendada { background:#D1ECF1; color:#0C5460; }
.b-cumplido { background:#D4EDDA; color:#155724; }
.b-incumplido { background:#F8D7DA; color:#721C24; }
.b-proceso { background:#D1ECF1; color:#0C5460; }
.row g-3 > * { padding-right:8px; padding-left:8px; }

/* Documento imprimible */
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
  .doc-print .doc-head { page-break-inside:avoid; }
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
    <div class="icon-box"><i class="fas fa-user-friends"></i></div>
    <div><h1>Citaciones y Atención a Padres</h1><p>Registro, impresión y envío por correo.</p></div>
  </div>

  <?php echo $msg; ?>

  <?php if ($action === 'listar'): ?>
    <!-- VISTA LISTAR -->
    <div class="action-bar">
      <a href="?action=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Crear nueva citación</a>
      <form method="GET" style="display:flex; gap:8px; flex-wrap:wrap; margin-left:auto;">
        <select name="filtro_tipo" class="form-select" style="max-width:200px;">
          <option value="">Todos los tipos</option>
          <option value="Académico" <?php echo ($_GET['filtro_tipo'] ?? '')==='Académico'?'selected':''; ?>>Académico</option>
          <option value="Disciplinario" <?php echo ($_GET['filtro_tipo'] ?? '')==='Disciplinario'?'selected':''; ?>>Disciplinario</option>
          <option value="Convivencial" <?php echo ($_GET['filtro_tipo'] ?? '')==='Convivencial'?'selected':''; ?>>Convivencial</option>
        </select>
        <select name="filtro_asistio" class="form-select" style="max-width:200px;">
          <option value="">Todas las asistencias</option>
          <option value="Pendiente" <?php echo ($_GET['filtro_asistio'] ?? '')==='Pendiente'?'selected':''; ?>>Pendiente</option>
          <option value="Sí" <?php echo ($_GET['filtro_asistio'] ?? '')==='Sí'?'selected':''; ?>>Asistió</option>
          <option value="No" <?php echo ($_GET['filtro_asistio'] ?? '')==='No'?'selected':''; ?>>No asistió</option>
        </select>
        <button type="submit" class="btn-cin btn-sec"><i class="fas fa-filter"></i> Filtrar</button>
      </form>
    </div>

    <div class="card-cin">
      <h3><i class="fas fa-list me-2"></i>Citaciones registradas (<?php echo count($rows); ?>)</h3>
      <?php if (empty($rows)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay citaciones</h4><p>Crea la primera citación con el botón "Crear nueva citación".</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Fecha</th><th>Estudiante</th><th>Acudiente</th><th>Tipo</th><th>Motivo</th><th>Asistencia</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?php echo date('d/m/Y', strtotime($r['fecha_citacion'])); ?></td>
                  <td><?php echo htmlspecialchars($r['primer_nombre'].' '.$r['primer_apellido']); ?></td>
                  <td><?php echo htmlspecialchars(($r['acu_nom'] ?? '').' '.($r['acu_ape'] ?? '')); ?></td>
                  <td><?php echo htmlspecialchars($r['tipo_citacion']); ?></td>
                  <td><?php echo htmlspecialchars(mb_substr($r['motivo'],0,40)).(mb_strlen($r['motivo'])>40?'...':''); ?></td>
                  <td><span class="badge b-<?php echo strtolower(str_replace(['í',' '],['i',''], $r['asistio'])); ?>"><?php echo htmlspecialchars($r['asistio']); ?></span></td>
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
    <!-- VISTA CREAR -->
    <div class="action-bar">
      <a href="?action=listar" class="btn-cin btn-sec"><i class="fas fa-arrow-left me-1"></i>Volver</a>
      <button type="submit" form="formCitacion" class="btn-cin btn-success"><i class="fas fa-save me-1"></i>Guardar citación</button>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-plus me-2"></i>Nueva Citación</h3>
      <form method="POST" action="?action=listar" id="formCitacion">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="citacion">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Estudiante *</label>
            <select name="estudiante_id" id="estudiante_id" class="form-select" required onchange="cambiarEstudiante()">
              <option value="">Seleccione...</option>
              <?php foreach ($estudiantes as $e): ?>
                <option value="<?php echo $e['id']; ?>" data-acudiente="<?php echo $estudiante_acudiente[$e['id']] ?? ''; ?>" data-email="<?php echo htmlspecialchars($e['email_personal'] ?? ''); ?>"><?php echo htmlspecialchars($e['identificacion'].' · '.$e['primer_nombre'].' '.$e['primer_apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Acudiente</label>
            <select name="acudiente_id" id="acudiente_id" class="form-select">
              <option value="">Seleccione...</option>
              <?php foreach ($acudientes as $a): ?>
                <option value="<?php echo $a['id']; ?>" data-email="<?php echo htmlspecialchars($a['email'] ?? ''); ?>" data-celular="<?php echo htmlspecialchars($a['celular'] ?? ''); ?>"><?php echo htmlspecialchars($a['identificacion'].' · '.$a['primer_nombre'].' '.$a['primer_apellido']); ?></option>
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
          <div class="col-md-4"><label class="form-label">Fecha de citación *</label><input type="date" name="fecha_citacion" class="form-control" required value="<?php echo date('Y-m-d'); ?>"></div>
          <div class="col-md-4"><label class="form-label">Hora</label><input type="time" name="hora_citacion" class="form-control"></div>
          <div class="col-md-6">
            <label class="form-label">Medio de envío</label>
            <select name="medio_envio" class="form-select">
              <option value="Física">Física</option>
              <option value="Llamada">Llamada</option>
              <option value="Mensaje WhatsApp">Mensaje WhatsApp</option>
              <option value="Correo">Correo</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Asistencia</label>
            <select name="asistio" class="form-select">
              <option value="Pendiente">Pendiente</option>
              <option value="Sí">Sí</option>
              <option value="No">No</option>
              <option value="Reagendada">Reagendada</option>
            </select>
          </div>
          <div class="col-md-3"><div class="form-check" style="margin-top:32px;"><input class="form-check-input" type="checkbox" name="constancia_envio" id="ce"> <label class="form-check-label" for="ce">Constancia de envío</label></div></div>
          <div class="col-12"><label class="form-label">Motivo *</label><textarea name="motivo" class="form-control" rows="3" required></textarea></div>
          <div class="col-md-4"><label class="form-label">Fecha de seguimiento</label><input type="date" name="fecha_seguimiento" class="form-control"></div>
          <div class="col-md-4">
            <label class="form-label">Estado de seguimiento</label>
            <select name="estado_seguimiento" class="form-select">
              <option value="Pendiente">Pendiente</option>
              <option value="Cumplido">Cumplido</option>
              <option value="Incumplido">Incumplido</option>
              <option value="En proceso">En proceso</option>
            </select>
          </div>
          <div class="col-12"><label class="form-label">Compromisos acordados</label><textarea name="compromisos_acordados" class="form-control" rows="3"></textarea></div>
          <div class="col-12"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control" rows="2"></textarea></div>
        </div>
      </form>
    </div>

  <?php elseif ($action === 'ver' && $citacion): ?>
    <!-- VISTA VER / IMPRIMIR / ENVIAR -->
    <?php
      $email_est = $citacion['email_personal'] ?? '';
      $email_acu = $acudiente_full['email'] ?? '';
      $cc_emails = array_filter([$email_est, $email_acu]);
      $mailto_to = $email_acu ?: $email_est;
      $mailto_cc = $email_acu ? '&cc=' . urlencode($email_est) : '';
      $subj = 'Citación - Colegio Integral del Norte';
      $body = "Estimado/a acudiente,\n\nSe le cita al acudiente del estudiante " . ($citacion['primer_nombre'] ?? '') . " " . ($citacion['primer_apellido'] ?? '') . " con identificación " . ($citacion['identificacion'] ?? '') . ", por motivo " . ($citacion['tipo_citacion'] ?? '') . ".\n\nFecha de citación: " . date('d/m/Y', strtotime($citacion['fecha_citacion'])) . "\nHora: " . ($citacion['hora_citacion'] ?? '—') . "\n\nMotivo: " . ($citacion['motivo'] ?? '') . "\n\nCompromisos acordados:\n" . ($citacion['compromisos_acordados'] ?? '') . "\n\nFecha de seguimiento: " . (!empty($citacion['fecha_seguimiento']) ? date('d/m/Y', strtotime($citacion['fecha_seguimiento'])) : 'Pendiente') . "\n\nAtentamente,\nColegio Integral del Norte";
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
        <h3>Citación a Padres de Familia</h3>
        <p style="font-size:0.84rem; color:var(--cin-muted);">Citación N° <?php echo (int)$citacion['id']; ?> · Fecha: <?php echo date('d/m/Y', strtotime($citacion['fecha_citacion'])); ?></p>
      </div>

      <div class="doc-body">
        <p>Por medio de la presente se cita al acudiente del estudiante abajo nombrado, con el fin de tratar asuntos relacionados con <strong><?php echo htmlspecialchars($citacion['tipo_citacion']); ?></strong>.</p>

        <div class="field-row">
          <div class="field">
            <div class="field-label">Estudiante</div>
            <div class="field-value"><?php echo htmlspecialchars(($citacion['primer_nombre'] ?? '').' '.($citacion['segundo_nombre'] ?? '').' '.($citacion['primer_apellido'] ?? '').' '.($citacion['segundo_apellido'] ?? '')); ?></div>
          </div>
          <div class="field">
            <div class="field-label">Identificación</div>
            <div class="field-value"><?php echo htmlspecialchars($citacion['identificacion'] ?? '—'); ?></div>
          </div>
          <div class="field">
            <div class="field-label">Grado / Grupo</div>
            <div class="field-value"><?php echo htmlspecialchars(($citacion['grado_nombre'] ?? '—') . ' / ' . ($citacion['grupo_nombre'] ?? '—')); ?></div>
          </div>
        </div>

        <?php if ($acudiente_full): ?>
        <div class="field-row">
          <div class="field">
            <div class="field-label">Acudiente</div>
            <div class="field-value"><?php echo htmlspecialchars(($acudiente_full['primer_nombre'] ?? '').' '.($acudiente_full['primer_apellido'] ?? '')); ?></div>
          </div>
          <div class="field">
            <div class="field-label">Parentesco</div>
            <div class="field-value"><?php echo htmlspecialchars($acudiente_full['parentesco'] ?? '—'); ?></div>
          </div>
          <div class="field">
            <div class="field-label">Celular</div>
            <div class="field-value"><?php echo htmlspecialchars($acudiente_full['celular'] ?? '—'); ?></div>
          </div>
        </div>
        <?php endif; ?>

        <div class="field-row">
          <div class="field">
            <div class="field-label">Fecha de citación</div>
            <div class="field-value"><?php echo date('d/m/Y', strtotime($citacion['fecha_citacion'])); ?></div>
          </div>
          <div class="field">
            <div class="field-label">Hora</div>
            <div class="field-value"><?php echo $citacion['hora_citacion'] ? date('H:i', strtotime($citacion['hora_citacion'])) : '—'; ?></div>
          </div>
          <div class="field">
            <div class="field-label">Medio de envío</div>
            <div class="field-value"><?php echo htmlspecialchars($citacion['medio_envio']); ?></div>
          </div>
        </div>

        <div class="doc-block">
          <div class="block-label">Motivo de la citación</div>
          <div class="block-value"><?php echo nl2br(htmlspecialchars($citacion['motivo'])); ?></div>
        </div>

        <?php if (!empty($citacion['compromisos_acordados'])): ?>
        <div class="doc-block">
          <div class="block-label">Compromisos acordados</div>
          <div class="block-value"><?php echo nl2br(htmlspecialchars($citacion['compromisos_acordados'])); ?></div>
        </div>
        <?php endif; ?>

        <div class="field-row">
          <div class="field">
            <div class="field-label">Fecha de seguimiento</div>
            <div class="field-value"><?php echo !empty($citacion['fecha_seguimiento']) ? date('d/m/Y', strtotime($citacion['fecha_seguimiento'])) : 'Pendiente'; ?></div>
          </div>
          <div class="field">
            <div class="field-label">Responsable</div>
            <div class="field-value"><?php echo htmlspecialchars(($citacion['resp_nombre'] ?? '').' '.($citacion['resp_ape'] ?? '')); ?></div>
          </div>
        </div>

        <?php if (!empty($citacion['observaciones'])): ?>
        <div class="doc-block">
          <div class="block-label">Observaciones</div>
          <div class="block-value"><?php echo nl2br(htmlspecialchars($citacion['observaciones'])); ?></div>
        </div>
        <?php endif; ?>

        <div class="doc-signatures">
          <div class="sig">
            <div class="line"><?php echo htmlspecialchars(($citacion['resp_nombre'] ?? '').' '.($citacion['resp_ape'] ?? '') ?: 'Responsable'); ?></div>
            <div class="sub">Responsable de la citación</div>
          </div>
          <div class="sig">
            <div class="line">Acudiente</div>
            <div class="sub">Firma de recibido</div>
          </div>
        </div>
      </div>

      <div class="doc-footer">
        Documento generado el <?php echo date('d/m/Y H:i:s'); ?> · Colegio Integral del Norte · CIN
      </div>
    </div>

  <?php else: ?>
    <div class="alert-cin">Citación no encontrada. <a href="?action=listar" class="btn-cin btn-sec btn-sm">Volver</a></div>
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
