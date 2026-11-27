<?php
// admin/psicologia/piar/gestion_piar.php - Gestión integral PIAR (Anexos 2 y 3)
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
$vista = $_GET['vista'] ?? 'listar';
$piar_id = (int)($_GET['id'] ?? 0);
$msg = '';

try {
    $db = Database::getInstance()->getConnection();

    // === POST: crear / actualizar PIAR principal ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'piar_principal') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
        } else {
            $codigo = $_POST['codigo_piar'] ?? (date('Y') . sprintf('%03d', rand(1, 999)));
            $id_edit = (int)($_POST['id'] ?? 0);
            if ($id_edit > 0) {
                $stmt = $db->prepare("UPDATE piar_principal SET estudiante_id=?, codigo_piar=?, fecha_elaboracion=?, estado=?, periodo_academico_id=?, docente_responsable_id=?, updated_at=NOW() WHERE id=?");
                $stmt->execute([
                    (int)$_POST['estudiante_id'], $codigo, $_POST['fecha_elaboracion'],
                    $_POST['estado'], (int)$_POST['periodo_academico_id'],
                    (int)$_POST['docente_responsable_id'], $id_edit
                ]);
                $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>PIAR actualizado correctamente.</div>';
                $vista = 'editar'; $piar_id = $id_edit;
            } else {
                $stmt = $db->prepare("INSERT INTO piar_principal (estudiante_id, codigo_piar, fecha_elaboracion, estado, periodo_academico_id, docente_responsable_id) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([
                    (int)$_POST['estudiante_id'], $codigo, $_POST['fecha_elaboracion'],
                    $_POST['estado'] ?? 'En Proceso', (int)$_POST['periodo_academico_id'],
                    (int)$_POST['docente_responsable_id']
                ]);
                $piar_id = (int)$db->lastInsertId();
                $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>PIAR creado. Continúa con los anexos.</div>';
                $vista = 'editar';
            }
        }
    }

    // === POST: guardar Anexo 2 ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'anexo2') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
        } else {
            $anexo2_id_piar = (int)$_POST['piar_id'];
            $campos2 = ['periodo_id','institucion_educativa','sede','jornada','docentes_elaboran','cargos_docentes',
                        'caracteristicas_estudiante','descripcion_habilidades','objetivos_propositos','barreras_contexto',
                        'ajustes_razonables','evaluacion_ajustes','convivencia','socializacion','participacion',
                        'autonomia','autocontrol','recomendaciones_mejoramiento',
                        'acciones_familia','estrategias_familia','acciones_docentes','estrategias_docentes',
                        'acciones_directivos','estrategias_directivos','acciones_administrativos','estrategias_administrativos',
                        'acciones_pares','estrategias_pares','observaciones_finales','estado'];
            $valores = ['piar_id' => $anexo2_id_piar];
            foreach ($campos2 as $c) {
                $valores[$c] = $_POST[$c] ?? null;
            }
            $stmt = $db->prepare("SELECT id FROM piar_anexo2 WHERE piar_id = ?");
            $stmt->execute([$anexo2_id_piar]);
            $ex2 = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($ex2) {
                $sets = [];
                foreach ($campos2 as $c) $sets[] = "$c = :$c";
                $sql = "UPDATE piar_anexo2 SET " . implode(', ', $sets) . " WHERE piar_id = :piar_id";
                $stmt = $db->prepare($sql);
                $stmt->execute($valores);
            } else {
                $cols = 'piar_id, ' . implode(', ', $campos2);
                $ph = ':piar_id, :' . implode(', :', $campos2);
                $sql = "INSERT INTO piar_anexo2 ($cols) VALUES ($ph)";
                $stmt = $db->prepare($sql);
                $stmt->execute($valores);
            }
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Anexo 2 guardado correctamente.</div>';
            $vista = 'editar';
        }
    }

    // === POST: guardar Anexo 3 ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'anexo3') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
        } else {
            $anexo3_id_piar = (int)$_POST['piar_id'];
            $campos3 = ['familiar1_nombre','familiar1_parentesco','familiar2_nombre','familiar2_parentesco',
                        'compromisos_familia','actividades_casa',
                        'actividad1_nombre','actividad1_descripcion','actividad1_frecuencia',
                        'actividad2_nombre','actividad2_descripcion','actividad2_frecuencia',
                        'actividad3_nombre','actividad3_descripcion','actividad3_frecuencia',
                        'actividad4_nombre','actividad4_descripcion','actividad4_frecuencia',
                        'actividad5_nombre','actividad5_descripcion','actividad5_frecuencia'];
            $valores3 = ['piar_id' => $anexo3_id_piar];
            foreach ($campos3 as $c) $valores3[$c] = $_POST[$c] ?? null;
            $stmt = $db->prepare("SELECT id FROM piar_anexo3 WHERE piar_id = ?");
            $stmt->execute([$anexo3_id_piar]);
            $ex3 = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($ex3) {
                $sets = [];
                foreach ($campos3 as $c) $sets[] = "$c = :$c";
                $sql = "UPDATE piar_anexo3 SET " . implode(', ', $sets) . " WHERE piar_id = :piar_id";
                $stmt = $db->prepare($sql);
                $stmt->execute($valores3);
            } else {
                $cols = 'piar_id, ' . implode(', ', $campos3);
                $ph = ':piar_id, :' . implode(', :', $campos3);
                $sql = "INSERT INTO piar_anexo3 ($cols) VALUES ($ph)";
                $stmt = $db->prepare($sql);
                $stmt->execute($valores3);
            }
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Anexo 3 guardado correctamente.</div>';
            $vista = 'editar';
        }
    }

    // Cargar datos
    $estudiantes = $db->query("SELECT id, identificacion, primer_nombre, primer_apellido FROM estudiantes WHERE estado='Matriculado' ORDER BY primer_apellido")->fetchAll(PDO::FETCH_ASSOC);
    $docentes = $db->query("SELECT id, nombre, apellido FROM usuarios WHERE rol_id=2 AND status='Activo' ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
    $periodos = $db->query("SELECT id, nombre FROM periodo ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

    $piar = null; $anexo2 = null; $anexo3 = null;
    if ($vista === 'editar' && $piar_id > 0) {
        $stmt = $db->prepare("SELECT * FROM piar_principal WHERE id = ?");
        $stmt->execute([$piar_id]);
        $piar = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$piar) { $vista = 'listar'; }
        else {
            $stmt = $db->prepare("SELECT * FROM piar_anexo2 WHERE piar_id = ?");
            $stmt->execute([$piar_id]);
            $anexo2 = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $stmt = $db->prepare("SELECT * FROM piar_anexo3 WHERE piar_id = ?");
            $stmt->execute([$piar_id]);
            $anexo3 = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    }

    $lista = $db->query("SELECT p.*, e.primer_nombre, e.primer_apellido, e.identificacion
                          FROM piar_principal p
                          LEFT JOIN estudiantes e ON p.estudiante_id = e.id
                          ORDER BY p.fecha_elaboracion DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('gestion_piar: ' . $e->getMessage());
    $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    $estudiantes = $docentes = $periodos = $lista = [];
    $piar = $anexo2 = $anexo3 = null;
}

function vv($arr, $k) { return htmlspecialchars($arr[$k] ?? ''); }
function opt($arr, $k, $v) { return (($arr[$k] ?? '') == $v) ? 'selected' : ''; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestión PIAR · CIN</title>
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
.form-label { font-size:0.85rem; font-weight:500; color:var(--cin-text); margin-bottom:6px; }
.form-control,.form-select { border:1px solid var(--cin-border); border-radius:8px; padding:9px 12px; font-size:0.92rem; }
.form-control:focus,.form-select:focus { border-color:var(--cin-primary); box-shadow:0 0 0 3px var(--cin-primary-soft); outline:none; }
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
.form-section { background:var(--cin-cream); border-radius:10px; padding:16px 18px; margin-bottom:18px; border:1px solid var(--cin-border); }
.form-section h4 { font-size:0.95rem; font-weight:700; color:var(--cin-primary); margin:0 0 14px; padding-bottom:8px; border-bottom:1px solid var(--cin-border); }
.nav-tabs .nav-link { color:var(--cin-muted); }
.nav-tabs .nav-link.active { color:var(--cin-primary); font-weight:700; border-bottom:2px solid var(--cin-primary); background:transparent; }
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-universal-access"></i></div>
    <div>
      <h1>Gestión Integral PIAR</h1>
      <p>Planes Individualizados de Ajustes Razonables · Decreto 1421 de 2017 · MEN Colombia</p>
    </div>
  </div>

  <?php echo $msg; ?>

  <?php if ($vista === 'listar'): ?>
    <div class="d-flex justify-content-between align-items-center mb-3" style="flex-wrap:wrap; gap:12px;">
      <a href="?vista=nuevo" class="btn-cin"><i class="fas fa-plus me-1"></i>Nuevo PIAR</a>
    </div>
    <div class="card-cin">
      <h3><i class="fas fa-list me-2"></i>PIAR Registrados (<?php echo count($lista); ?>)</h3>
      <?php if (empty($lista)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">No hay PIAR registrados</h4><p>Crea el primer PIAR con el botón "Nuevo PIAR".</p></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table">
            <thead><tr><th>Código</th><th>Estudiante</th><th>Identificación</th><th>Fecha</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach ($lista as $l): ?>
                <tr>
                  <td><?php echo htmlspecialchars($l['codigo_piar']); ?></td>
                  <td><?php echo htmlspecialchars(($l['primer_nombre'] ?? '').' '.($l['primer_apellido'] ?? '')); ?></td>
                  <td><?php echo htmlspecialchars($l['identificacion'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($l['fecha_elaboracion']); ?></td>
                  <td><span class="badge b-<?php echo strtolower(str_replace(' ','', $l['estado'])); ?>"><?php echo htmlspecialchars($l['estado']); ?></span></td>
                  <td>
                    <a href="?vista=editar&id=<?php echo (int)$l['id']; ?>" class="btn-cin btn-sm btn-sec"><i class="fas fa-edit"></i></a>
                    <a href="piar_anexo1.php?piar_id=<?php echo (int)$l['id']; ?>" class="btn-cin btn-sm btn-sec" title="Anexo 1"><i class="fas fa-file-medical"></i></a>
                    <a href="seguimiento.php?piar_id=<?php echo (int)$l['id']; ?>" class="btn-cin btn-sm btn-sec" title="Seguimiento"><i class="fas fa-chart-line"></i></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  <?php elseif ($vista === 'nuevo'): ?>
    <div class="card-cin">
      <h3><i class="fas fa-plus me-2"></i>Nuevo PIAR</h3>
      <form method="POST" action="?vista=listar">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="piar_principal">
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
          <div class="col-md-3"><label class="form-label">Código PIAR</label><input type="text" name="codigo_piar" class="form-control" placeholder="Ej: 2026001"></div>
          <div class="col-md-3"><label class="form-label">Fecha elaboración *</label><input type="date" name="fecha_elaboracion" class="form-control" required value="<?php echo date('Y-m-d'); ?>"></div>
          <div class="col-md-4">
            <label class="form-label">Periodo</label>
            <select name="periodo_academico_id" class="form-select">
              <option value="">Seleccione...</option>
              <?php foreach ($periodos as $p): ?>
                <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['nombre']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Docente responsable *</label>
            <select name="docente_responsable_id" class="form-select" required>
              <option value="">Seleccione...</option>
              <?php foreach ($docentes as $d): ?>
                <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['nombre'].' '.$d['apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
              <option value="En Proceso">En Proceso</option>
              <option value="Activo">Activo</option>
              <option value="Finalizado">Finalizado</option>
              <option value="Suspendido">Suspendido</option>
            </select>
          </div>
        </div>
        <div class="mt-3 d-flex gap-2">
          <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Crear PIAR</button>
          <a href="?vista=listar" class="btn-cin btn-sec"><i class="fas fa-times me-1"></i>Cancelar</a>
        </div>
      </form>
    </div>

  <?php elseif ($vista === 'editar' && $piar): ?>
    <div class="card-cin">
      <h3><i class="fas fa-edit me-2"></i>PIAR #<?php echo htmlspecialchars($piar['codigo_piar']); ?> · Datos principales</h3>
      <form method="POST" action="?vista=editar&id=<?php echo (int)$piar_id; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="piar_principal">
        <input type="hidden" name="id" value="<?php echo (int)$piar['id']; ?>">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Estudiante *</label>
            <select name="estudiante_id" class="form-select" required>
              <?php foreach ($estudiantes as $e): ?>
                <option value="<?php echo $e['id']; ?>" <?php echo opt($piar,'estudiante_id',$e['id']); ?>><?php echo htmlspecialchars($e['identificacion'].' · '.$e['primer_nombre'].' '.$e['primer_apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3"><label class="form-label">Código PIAR</label><input type="text" name="codigo_piar" class="form-control" value="<?php echo vv($piar,'codigo_piar'); ?>"></div>
          <div class="col-md-3"><label class="form-label">Fecha elaboración</label><input type="date" name="fecha_elaboracion" class="form-control" value="<?php echo vv($piar,'fecha_elaboracion'); ?>"></div>
          <div class="col-md-4">
            <label class="form-label">Periodo</label>
            <select name="periodo_academico_id" class="form-select">
              <?php foreach ($periodos as $p): ?>
                <option value="<?php echo $p['id']; ?>" <?php echo opt($piar,'periodo_academico_id',$p['id']); ?>><?php echo htmlspecialchars($p['nombre']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Docente responsable</label>
            <select name="docente_responsable_id" class="form-select">
              <?php foreach ($docentes as $d): ?>
                <option value="<?php echo $d['id']; ?>" <?php echo opt($piar,'docente_responsable_id',$d['id']); ?>><?php echo htmlspecialchars($d['nombre'].' '.$d['apellido']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select">
              <option value="En Proceso" <?php echo opt($piar,'estado','En Proceso'); ?>>En Proceso</option>
              <option value="Activo" <?php echo opt($piar,'estado','Activo'); ?>>Activo</option>
              <option value="Finalizado" <?php echo opt($piar,'estado','Finalizado'); ?>>Finalizado</option>
              <option value="Suspendido" <?php echo opt($piar,'estado','Suspendido'); ?>>Suspendido</option>
            </select>
          </div>
        </div>
        <div class="mt-3">
          <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Actualizar datos principales</button>
          <a href="piar_anexo1.php?piar_id=<?php echo (int)$piar_id; ?>" class="btn-cin btn-sec"><i class="fas fa-file-medical me-1"></i>Ir al Anexo 1</a>
          <a href="seguimiento.php?piar_id=<?php echo (int)$piar_id; ?>" class="btn-cin btn-sec"><i class="fas fa-chart-line me-1"></i>Ir a Seguimiento</a>
        </div>
      </form>
    </div>

    <!-- ====== ANEXO 2 ====== -->
    <div class="card-cin">
      <h3><i class="fas fa-file-alt me-2"></i>Anexo 2 · Seguimiento Pedagógico</h3>
      <form method="POST" action="?vista=editar&id=<?php echo (int)$piar_id; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="anexo2">
        <input type="hidden" name="piar_id" value="<?php echo (int)$piar_id; ?>">
        <div class="form-section">
          <h4>Datos generales</h4>
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label">Periodo</label>
              <select name="periodo_id" class="form-select">
                <option value="">—</option>
                <?php foreach ($periodos as $p): ?>
                  <option value="<?php echo $p['id']; ?>" <?php echo opt($anexo2,'periodo_id',$p['id']); ?>><?php echo htmlspecialchars($p['nombre']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3"><label class="form-label">Institución educativa</label><input type="text" name="institucion_educativa" class="form-control" value="<?php echo vv($anexo2,'institucion_educativa'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Sede</label><input type="text" name="sede" class="form-control" value="<?php echo vv($anexo2,'sede'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Jornada</label><input type="text" name="jornada" class="form-control" value="<?php echo vv($anexo2,'jornada'); ?>"></div>
            <div class="col-md-6"><label class="form-label">Docentes que elaboran</label><input type="text" name="docentes_elaboran" class="form-control" value="<?php echo vv($anexo2,'docentes_elaboran'); ?>"></div>
            <div class="col-md-6"><label class="form-label">Cargos de los docentes</label><input type="text" name="cargos_docentes" class="form-control" value="<?php echo vv($anexo2,'cargos_docentes'); ?>"></div>
          </div>
        </div>
        <div class="form-section">
          <h4>Características del estudiante y ajustes razonables</h4>
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Características del estudiante</label><textarea name="caracteristicas_estudiante" class="form-control" rows="2"><?php echo vv($anexo2,'caracteristicas_estudiante'); ?></textarea></div>
            <div class="col-12"><label class="form-label">Descripción de habilidades</label><textarea name="descripcion_habilidades" class="form-control" rows="2"><?php echo vv($anexo2,'descripcion_habilidades'); ?></textarea></div>
            <div class="col-12"><label class="form-label">Objetivos y propósitos</label><textarea name="objetivos_propositos" class="form-control" rows="2"><?php echo vv($anexo2,'objetivos_propositos'); ?></textarea></div>
            <div class="col-12"><label class="form-label">Barreras del contexto</label><textarea name="barreras_contexto" class="form-control" rows="2"><?php echo vv($anexo2,'barreras_contexto'); ?></textarea></div>
            <div class="col-12"><label class="form-label">Ajustes razonables</label><textarea name="ajustes_razonables" class="form-control" rows="3"><?php echo vv($anexo2,'ajustes_razonables'); ?></textarea></div>
            <div class="col-12"><label class="form-label">Evaluación de ajustes</label><textarea name="evaluacion_ajustes" class="form-control" rows="2"><?php echo vv($anexo2,'evaluacion_ajustes'); ?></textarea></div>
          </div>
        </div>
        <div class="form-section">
          <h4>Convivencia, socialización y autonomía</h4>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Convivencia</label><textarea name="convivencia" class="form-control" rows="2"><?php echo vv($anexo2,'convivencia'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Socialización</label><textarea name="socializacion" class="form-control" rows="2"><?php echo vv($anexo2,'socializacion'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Participación</label><textarea name="participacion" class="form-control" rows="2"><?php echo vv($anexo2,'participacion'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Autonomía</label><textarea name="autonomia" class="form-control" rows="2"><?php echo vv($anexo2,'autonomia'); ?></textarea></div>
            <div class="col-12"><label class="form-label">Autocontrol</label><textarea name="autocontrol" class="form-control" rows="2"><?php echo vv($anexo2,'autocontrol'); ?></textarea></div>
          </div>
        </div>
        <div class="form-section">
          <h4>Acciones y estrategias por actor</h4>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Acciones con la familia</label><textarea name="acciones_familia" class="form-control" rows="2"><?php echo vv($anexo2,'acciones_familia'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Estrategias para la familia</label><textarea name="estrategias_familia" class="form-control" rows="2"><?php echo vv($anexo2,'estrategias_familia'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Acciones de docentes</label><textarea name="acciones_docentes" class="form-control" rows="2"><?php echo vv($anexo2,'acciones_docentes'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Estrategias para docentes</label><textarea name="estrategias_docentes" class="form-control" rows="2"><?php echo vv($anexo2,'estrategias_docentes'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Acciones de directivos</label><textarea name="acciones_directivos" class="form-control" rows="2"><?php echo vv($anexo2,'acciones_directivos'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Estrategias para directivos</label><textarea name="estrategias_directivos" class="form-control" rows="2"><?php echo vv($anexo2,'estrategias_directivos'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Acciones de administrativos</label><textarea name="acciones_administrativos" class="form-control" rows="2"><?php echo vv($anexo2,'acciones_administrativos'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Estrategias para administrativos</label><textarea name="estrategias_administrativos" class="form-control" rows="2"><?php echo vv($anexo2,'estrategias_administrativos'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Acciones con pares</label><textarea name="acciones_pares" class="form-control" rows="2"><?php echo vv($anexo2,'acciones_pares'); ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Estrategias con pares</label><textarea name="estrategias_pares" class="form-control" rows="2"><?php echo vv($anexo2,'estrategias_pares'); ?></textarea></div>
          </div>
        </div>
        <div class="form-section">
          <h4>Observaciones finales y estado</h4>
          <div class="row g-3">
            <div class="col-md-8"><label class="form-label">Observaciones finales</label><textarea name="observaciones_finales" class="form-control" rows="2"><?php echo vv($anexo2,'observaciones_finales'); ?></textarea></div>
            <div class="col-md-4"><label class="form-label">Estado del anexo</label><input type="text" name="estado" class="form-control" value="<?php echo vv($anexo2,'estado') ?: 'Activo'; ?>"></div>
          </div>
        </div>
        <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar Anexo 2</button>
      </form>
    </div>

    <!-- ====== ANEXO 3 ====== -->
    <div class="card-cin">
      <h3><i class="fas fa-file-contract me-2"></i>Anexo 3 · Compromisos de la Familia</h3>
      <form method="POST" action="?vista=editar&id=<?php echo (int)$piar_id; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="form_type" value="anexo3">
        <input type="hidden" name="piar_id" value="<?php echo (int)$piar_id; ?>">
        <div class="form-section">
          <h4>Familiares responsables</h4>
          <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Familiar 1 - Nombre</label><input type="text" name="familiar1_nombre" class="form-control" value="<?php echo vv($anexo3,'familiar1_nombre'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Familiar 1 - Parentesco</label><input type="text" name="familiar1_parentesco" class="form-control" value="<?php echo vv($anexo3,'familiar1_parentesco'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Familiar 2 - Nombre</label><input type="text" name="familiar2_nombre" class="form-control" value="<?php echo vv($anexo3,'familiar2_nombre'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Familiar 2 - Parentesco</label><input type="text" name="familiar2_parentesco" class="form-control" value="<?php echo vv($anexo3,'familiar2_parentesco'); ?>"></div>
          </div>
        </div>
        <div class="form-section">
          <h4>Compromisos y actividades en casa</h4>
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Compromisos de la familia</label><textarea name="compromisos_familia" class="form-control" rows="3"><?php echo vv($anexo3,'compromisos_familia'); ?></textarea></div>
            <div class="col-12"><label class="form-label">Actividades en casa</label><textarea name="actividades_casa" class="form-control" rows="2"><?php echo vv($anexo3,'actividades_casa'); ?></textarea></div>
          </div>
        </div>
        <div class="form-section">
          <h4>Actividades específicas</h4>
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <div class="row g-3 mb-2">
              <div class="col-md-4"><label class="form-label">Actividad <?php echo $i; ?> - Nombre</label><input type="text" name="actividad<?php echo $i; ?>_nombre" class="form-control" value="<?php echo vv($anexo3,"actividad{$i}_nombre"); ?>"></div>
              <div class="col-md-5"><label class="form-label">Descripción</label><input type="text" name="actividad<?php echo $i; ?>_descripcion" class="form-control" value="<?php echo vv($anexo3,"actividad{$i}_descripcion"); ?>"></div>
              <div class="col-md-3">
                <label class="form-label">Frecuencia</label>
                <select name="actividad<?php echo $i; ?>_frecuencia" class="form-select">
                  <option value="">—</option>
                  <option value="Diaria" <?php echo opt($anexo3,"actividad{$i}_frecuencia",'Diaria'); ?>>Diaria</option>
                  <option value="Semanal" <?php echo opt($anexo3,"actividad{$i}_frecuencia",'Semanal'); ?>>Semanal</option>
                  <option value="Periódica" <?php echo opt($anexo3,"actividad{$i}_frecuencia",'Periódica'); ?>>Periódica</option>
                </select>
              </div>
            </div>
          <?php endfor; ?>
        </div>
        <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar Anexo 3</button>
      </form>
    </div>

  <?php endif; ?>
</div>
</body>
</html>
