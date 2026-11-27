<?php
// admin/psicologia/piar/piar_anexo1.php - Anexo 1: Diagnóstico (Decreto 1421/2017 MEN Colombia)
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
$piar_id = (int)($_GET['piar_id'] ?? 0);
$msg = '';

if (!$piar_id) {
    header('Location: gestion_piar.php?vista=listar'); exit();
}

try {
    $db = Database::getInstance()->getConnection();

    // Datos del PIAR principal
    $stmt = $db->prepare("SELECT p.*, e.primer_nombre, e.primer_apellido, e.identificacion, e.fecha_nacimiento
                          FROM piar_principal p
                          LEFT JOIN estudiantes e ON p.estudiante_id = e.id
                          WHERE p.id = ?");
    $stmt->execute([$piar_id]);
    $piar = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$piar) { header('Location: gestion_piar.php?vista=listar'); exit(); }

    // Cargar Anexo 1 si existe
    $stmt = $db->prepare("SELECT * FROM piar_anexo1 WHERE piar_id = ?");
    $stmt->execute([$piar_id]);
    $anexo = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    // Guardar / Actualizar
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $msg = '<div class="alert-cin">Token CSRF inválido.</div>';
        } else {
            // Lista de campos válidos
            $campos = [
                'institucion_educativa','medio_transporte','distancia_institucion','fecha','ciudad','departamento',
                'persona_diligencia','rol_persona_diligencia','bajo_proteccion','lugar_proteccion',
                'pertenece_grupo_etnico','grupo_etnico_detalle','victima_conflicto_armado','registro_victima_conflicto',
                'sistema_salud','eps_nombre','lugar_emergencia','atencion_salud','frecuencia_atencion',
                'diagnostico_medico','diagnostico_descripcion','atendido_sector_salud','asiste_terapias','terapias_descripcion',
                'tratamiento_medico','tratamiento_descripcion','consume_medicamentos','medicamentos_descripcion','frecuencia_horario',
                'usa_elementos_apoyo','elementos_apoyo_detalle',
                'nombre_madre','ocupacion_madre','telefono_madre','nivel_educativo_madre',
                'nombre_padre','ocupacion_padre','telefono_padre','nivel_educativo_padre',
                'cuidador_principal','parentesco_cuidador','nivel_educativo_cuidador','telefono_cuidador','email_cuidador',
                'numero_hermanos','personas_con_vive','apoyos_crianza',
                'subsidio_familia','subsidio_descripcion',
                'trayectoria_educativa','vinculado_otra_ie','otras_ie_detalle',
                'ultimo_grado_cursado','ultimo_grado_aprobado','observaciones_escolares',
                'recibe_informe_precedente','institucion_procedencia','programas_complementarios','programas_descripcion'
            ];
            $booleanos = ['bajo_proteccion','pertenece_grupo_etnico','victima_conflicto_armado','atencion_salud',
                          'diagnostico_medico','atendido_sector_salud','asiste_terapias','tratamiento_medico',
                          'consume_medicamentos','usa_elementos_apoyo','subsidio_familia','vinculado_otra_ie',
                          'ultimo_grado_aprobado','recibe_informe_precedente','programas_complementarios'];

            $valores = []; $sets = [];
            foreach ($campos as $c) {
                if (in_array($c, $booleanos)) {
                    $valores[$c] = isset($_POST[$c]) ? 1 : 0;
                } else {
                    $valores[$c] = $_POST[$c] ?? null;
                }
                $sets[] = "$c = :$c";
            }

            if ($anexo) {
                // UPDATE
                $sets_str = implode(', ', $sets);
                $sql = "UPDATE piar_anexo1 SET $sets_str WHERE piar_id = :piar_id";
                $stmt = $db->prepare($sql);
                $valores['piar_id'] = $piar_id;
                $stmt->execute($valores);
            } else {
                // INSERT
                $valores['piar_id'] = $piar_id;
                $cols = 'piar_id, ' . implode(', ', $campos);
                $ph = ':piar_id, :' . implode(', :', $campos);
                $sql = "INSERT INTO piar_anexo1 ($cols) VALUES ($ph)";
                $stmt = $db->prepare($sql);
                $stmt->execute($valores);
            }
            $msg = '<div class="alert-cin ok"><i class="fas fa-check me-1"></i>Anexo 1 guardado correctamente.</div>';
            // Recargar
            $stmt = $db->prepare("SELECT * FROM piar_anexo1 WHERE piar_id = ?");
            $stmt->execute([$piar_id]);
            $anexo = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    }
} catch (Throwable $e) {
    error_log('piar_anexo1: ' . $e->getMessage());
    $msg = '<div class="alert-cin">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

function v($campo, $anexo) { return htmlspecialchars($anexo[$campo] ?? ''); }
function chk($campo, $anexo) { return !empty($anexo[$campo]) ? 'checked' : ''; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Anexo 1 - Diagnóstico PIAR · CIN</title>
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
.main { padding:24px; max-width:1200px; margin:0 auto; }
.page-head { display:flex; align-items:center; gap:14px; margin-bottom:22px; }
.page-head .icon-box { width:48px; height:48px; border-radius:12px; background:var(--cin-primary-soft); color:var(--cin-primary); display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
.page-head h1 { font-size:1.45rem; font-weight:700; margin:0; color:var(--cin-text); }
.page-head p { font-size:0.88rem; color:var(--cin-muted); margin:0; }
.card-cin { background:var(--cin-card); border:1px solid var(--cin-border); border-radius:14px; box-shadow:0 4px 14px rgba(0,0,0,0.05); padding:24px; margin-bottom:22px; }
.card-cin h3 { font-size:1.05rem; font-weight:700; margin:0 0 18px; color:var(--cin-text); border-bottom:1px solid var(--cin-border); padding-bottom:10px; }
.form-label { font-size:0.85rem; font-weight:500; color:var(--cin-text); margin-bottom:6px; }
.form-control,.form-select { border:1px solid var(--cin-border); border-radius:8px; padding:9px 12px; font-size:0.92rem; }
.form-control:focus,.form-select:focus { border-color:var(--cin-primary); box-shadow:0 0 0 3px var(--cin-primary-soft); outline:none; }
.form-check-input:checked { background-color:var(--cin-primary); border-color:var(--cin-primary); }
.btn-cin { background:linear-gradient(135deg,var(--cin-primary) 0%,var(--cin-primary-dark) 100%); color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:0.9rem; font-weight:600; cursor:pointer; box-shadow:0 6px 16px rgba(200,16,46,0.22); transition:all 0.2s; text-decoration:none; display:inline-block; }
.btn-cin:hover { transform:translateY(-1px); color:#fff; box-shadow:0 10px 22px rgba(200,16,46,0.32); }
.btn-cin.btn-sec { background:#fff; color:var(--cin-primary); border:1px solid var(--cin-border); box-shadow:none; }
.btn-cin.btn-sec:hover { background:var(--cin-primary-soft); color:var(--cin-primary); }
.alert-cin { padding:12px 14px; border-radius:8px; margin-bottom:14px; font-size:0.88rem; border-left:3px solid var(--cin-primary); background:#FFF5F5; color:var(--cin-primary-dark); }
.alert-cin.ok { border-left-color:#15803d; background:#F0FDF4; color:#14532d; }
.info-est { background:var(--cin-cream); border:1px solid var(--cin-border); border-radius:10px; padding:14px 18px; margin-bottom:18px; font-size:0.92rem; }
.info-est strong { color:var(--cin-primary); }
.form-section { background:var(--cin-cream); border-radius:10px; padding:16px 18px; margin-bottom:18px; border:1px solid var(--cin-border); }
.form-section h4 { font-size:0.95rem; font-weight:700; color:var(--cin-primary); margin:0 0 14px; padding-bottom:8px; border-bottom:1px solid var(--cin-border); }
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-file-medical"></i></div>
    <div>
      <h1>Anexo 1 · Diagnóstico del Estudiante</h1>
      <p>PIAR · Decreto 1421 de 2017 · Ministerio de Educación Nacional de Colombia</p>
    </div>
  </div>

  <?php echo $msg; ?>

  <div class="info-est">
    <strong>Estudiante:</strong> <?php echo htmlspecialchars(($piar['primer_nombre'] ?? '').' '.($piar['primer_apellido'] ?? '')); ?>
    · <strong>Identificación:</strong> <?php echo htmlspecialchars($piar['identificacion'] ?? '—'); ?>
    · <strong>Fecha elaboración:</strong> <?php echo htmlspecialchars($piar['fecha_elaboracion'] ?? '—'); ?>
    · <strong>Código PIAR:</strong> <?php echo htmlspecialchars($piar['codigo_piar'] ?? '—'); ?>
  </div>

  <form method="POST" action="">
    <?php echo csrf_field(); ?>

    <div class="card-cin">
      <h3><i class="fas fa-school me-2"></i>Datos de la Institución Educativa</h3>
      <div class="form-section">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Institución educativa</label><input type="text" name="institucion_educativa" class="form-control" value="<?php echo v('institucion_educativa',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Medio de transporte</label><input type="text" name="medio_transporte" class="form-control" value="<?php echo v('medio_transporte',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Distancia a la institución</label><input type="text" name="distancia_institucion" class="form-control" value="<?php echo v('distancia_institucion',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Fecha de diligenciamiento</label><input type="date" name="fecha" class="form-control" value="<?php echo v('fecha',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Ciudad</label><input type="text" name="ciudad" class="form-control" value="<?php echo v('ciudad',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Departamento</label><input type="text" name="departamento" class="form-control" value="<?php echo v('departamento',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Persona que diligencia</label><input type="text" name="persona_diligencia" class="form-control" value="<?php echo v('persona_diligencia',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Rol de la persona</label><input type="text" name="rol_persona_diligencia" class="form-control" value="<?php echo v('rol_persona_diligencia',$anexo); ?>"></div>
        </div>
      </div>
    </div>

    <div class="card-cin">
      <h3><i class="fas fa-shield-alt me-2"></i>Condición de Vulnerabilidad</h3>
      <div class="form-section">
        <div class="row g-3">
          <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="bajo_proteccion" id="bp" <?php echo chk('bajo_proteccion',$anexo); ?>><label class="form-check-label" for="bp">Bajo medida de protección del ICBF</label></div></div>
          <div class="col-md-8"><label class="form-label">Lugar donde se cumple la medida</label><input type="text" name="lugar_proteccion" class="form-control" value="<?php echo v('lugar_proteccion',$anexo); ?>"></div>
          <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="pertenece_grupo_etnico" id="pge" <?php echo chk('pertenece_grupo_etnico',$anexo); ?>><label class="form-check-label" for="pge">Pertenece a grupo étnico</label></div></div>
          <div class="col-md-8"><label class="form-label">Grupo étnico (detalle)</label><input type="text" name="grupo_etnico_detalle" class="form-control" value="<?php echo v('grupo_etnico_detalle',$anexo); ?>"></div>
          <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="victima_conflicto_armado" id="vca" <?php echo chk('victima_conflicto_armado',$anexo); ?>><label class="form-check-label" for="vca">Víctima del conflicto armado</label></div></div>
          <div class="col-md-8"><label class="form-label">Registro único de víctimas</label>
            <select name="registro_victima_conflicto" class="form-select">
              <option value="">Seleccione...</option>
              <option value="Sí" <?php echo ($anexo['registro_victima_conflicto']??'')==='Sí'?'selected':''; ?>>Sí</option>
              <option value="No" <?php echo ($anexo['registro_victima_conflicto']??'')==='No'?'selected':''; ?>>No</option>
              <option value="No aplica" <?php echo ($anexo['registro_victima_conflicto']??'')==='No aplica'?'selected':''; ?>>No aplica</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="card-cin">
      <h3><i class="fas fa-heartbeat me-2"></i>Salud</h3>
      <div class="form-section">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label">Sistema de salud</label><input type="text" name="sistema_salud" class="form-control" value="<?php echo v('sistema_salud',$anexo); ?>" placeholder="Ej: Contributivo, Subsidiado"></div>
          <div class="col-md-4"><label class="form-label">EPS</label><input type="text" name="eps_nombre" class="form-control" value="<?php echo v('eps_nombre',$anexo); ?>"></div>
          <div class="col-md-4"><label class="form-label">Lugar de atención de emergencia</label><input type="text" name="lugar_emergencia" class="form-control" value="<?php echo v('lugar_emergencia',$anexo); ?>"></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="atencion_salud" id="as" <?php echo chk('atencion_salud',$anexo); ?>><label class="form-check-label" for="as">Recibe atención en salud</label></div></div>
          <div class="col-md-3"><label class="form-label">Frecuencia de atención</label><input type="text" name="frecuencia_atencion" class="form-control" value="<?php echo v('frecuencia_atencion',$anexo); ?>"></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="diagnostico_medico" id="dm" <?php echo chk('diagnostico_medico',$anexo); ?>><label class="form-check-label" for="dm">Tiene diagnóstico médico</label></div></div>
          <div class="col-md-12"><label class="form-label">Descripción del diagnóstico</label><textarea name="diagnostico_descripcion" class="form-control" rows="2"><?php echo v('diagnostico_descripcion',$anexo); ?></textarea></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="atendido_sector_salud" id="ass" <?php echo chk('atendido_sector_salud',$anexo); ?>><label class="form-check-label" for="ass">Atendido por sector salud</label></div></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="asiste_terapias" id="at" <?php echo chk('asiste_terapias',$anexo); ?>><label class="form-check-label" for="at">Asiste a terapias</label></div></div>
          <div class="col-md-6"><label class="form-label">Descripción de terapias</label><input type="text" name="terapias_descripcion" class="form-control" value="<?php echo v('terapias_descripcion',$anexo); ?>"></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="tratamiento_medico" id="tm" <?php echo chk('tratamiento_medico',$anexo); ?>><label class="form-check-label" for="tm">Recibe tratamiento médico</label></div></div>
          <div class="col-md-9"><label class="form-label">Descripción del tratamiento</label><input type="text" name="tratamiento_descripcion" class="form-control" value="<?php echo v('tratamiento_descripcion',$anexo); ?>"></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="consume_medicamentos" id="cm" <?php echo chk('consume_medicamentos',$anexo); ?>><label class="form-check-label" for="cm">Consume medicamentos</label></div></div>
          <div class="col-md-6"><label class="form-label">Medicamentos y descripción</label><input type="text" name="medicamentos_descripcion" class="form-control" value="<?php echo v('medicamentos_descripcion',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Frecuencia / horario</label><input type="text" name="frecuencia_horario" class="form-control" value="<?php echo v('frecuencia_horario',$anexo); ?>"></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="usa_elementos_apoyo" id="uea" <?php echo chk('usa_elementos_apoyo',$anexo); ?>><label class="form-check-label" for="uea">Usa elementos de apoyo</label></div></div>
          <div class="col-md-9"><label class="form-label">Elementos de apoyo (detalle)</label><input type="text" name="elementos_apoyo_detalle" class="form-control" value="<?php echo v('elementos_apoyo_detalle',$anexo); ?>"></div>
        </div>
      </div>
    </div>

    <div class="card-cin">
      <h3><i class="fas fa-users me-2"></i>Familia</h3>
      <div class="form-section">
        <h4>Madre</h4>
        <div class="row g-3 mb-3">
          <div class="col-md-4"><label class="form-label">Nombre</label><input type="text" name="nombre_madre" class="form-control" value="<?php echo v('nombre_madre',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Ocupación</label><input type="text" name="ocupacion_madre" class="form-control" value="<?php echo v('ocupacion_madre',$anexo); ?>"></div>
          <div class="col-md-2"><label class="form-label">Teléfono</label><input type="text" name="telefono_madre" class="form-control" value="<?php echo v('telefono_madre',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Nivel educativo</label><input type="text" name="nivel_educativo_madre" class="form-control" value="<?php echo v('nivel_educativo_madre',$anexo); ?>"></div>
        </div>
        <h4>Padre</h4>
        <div class="row g-3 mb-3">
          <div class="col-md-4"><label class="form-label">Nombre</label><input type="text" name="nombre_padre" class="form-control" value="<?php echo v('nombre_padre',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Ocupación</label><input type="text" name="ocupacion_padre" class="form-control" value="<?php echo v('ocupacion_padre',$anexo); ?>"></div>
          <div class="col-md-2"><label class="form-label">Teléfono</label><input type="text" name="telefono_padre" class="form-control" value="<?php echo v('telefono_padre',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Nivel educativo</label><input type="text" name="nivel_educativo_padre" class="form-control" value="<?php echo v('nivel_educativo_padre',$anexo); ?>"></div>
        </div>
        <h4>Cuidador principal</h4>
        <div class="row g-3">
          <div class="col-md-3"><label class="form-label">Nombre</label><input type="text" name="cuidador_principal" class="form-control" value="<?php echo v('cuidador_principal',$anexo); ?>"></div>
          <div class="col-md-2"><label class="form-label">Parentesco</label><input type="text" name="parentesco_cuidador" class="form-control" value="<?php echo v('parentesco_cuidador',$anexo); ?>"></div>
          <div class="col-md-3"><label class="form-label">Nivel educativo</label><input type="text" name="nivel_educativo_cuidador" class="form-control" value="<?php echo v('nivel_educativo_cuidador',$anexo); ?>"></div>
          <div class="col-md-2"><label class="form-label">Teléfono</label><input type="text" name="telefono_cuidador" class="form-control" value="<?php echo v('telefono_cuidador',$anexo); ?>"></div>
          <div class="col-md-2"><label class="form-label">Email</label><input type="email" name="email_cuidador" class="form-control" value="<?php echo v('email_cuidador',$anexo); ?>"></div>
        </div>
      </div>
    </div>

    <div class="card-cin">
      <h3><i class="fas fa-home me-2"></i>Composición Familiar</h3>
      <div class="form-section">
        <div class="row g-3">
          <div class="col-md-3"><label class="form-label">Número de hermanos</label><input type="number" name="numero_hermanos" class="form-control" value="<?php echo v('numero_hermanos',$anexo); ?>"></div>
          <div class="col-md-9"><label class="form-label">Personas con quien vive</label><textarea name="personas_con_vive" class="form-control" rows="2"><?php echo v('personas_con_vive',$anexo); ?></textarea></div>
          <div class="col-md-6"><label class="form-label">Apoyos para la crianza</label><textarea name="apoyos_crianza" class="form-control" rows="2"><?php echo v('apoyos_crianza',$anexo); ?></textarea></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="subsidio_familia" id="sf" <?php echo chk('subsidio_familia',$anexo); ?>><label class="form-check-label" for="sf">Recibe subsidio familiar</label></div></div>
          <div class="col-md-9"><label class="form-label">Subsidio (descripción)</label><input type="text" name="subsidio_descripcion" class="form-control" value="<?php echo v('subsidio_descripcion',$anexo); ?>"></div>
        </div>
      </div>
    </div>

    <div class="card-cin">
      <h3><i class="fas fa-graduation-cap me-2"></i>Trayectoria Educativa</h3>
      <div class="form-section">
        <div class="row g-3">
          <div class="col-md-12"><label class="form-label">Trayectoria educativa</label><textarea name="trayectoria_educativa" class="form-control" rows="2"><?php echo v('trayectoria_educativa',$anexo); ?></textarea></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="vinculado_otra_ie" id="voie" <?php echo chk('vinculado_otra_ie',$anexo); ?>><label class="form-check-label" for="voie">Vinculado a otra institución</label></div></div>
          <div class="col-md-9"><label class="form-label">Otras instituciones (detalle)</label><input type="text" name="otras_ie_detalle" class="form-control" value="<?php echo v('otras_ie_detalle',$anexo); ?>"></div>
          <div class="col-md-4"><label class="form-label">Último grado cursado</label><input type="text" name="ultimo_grado_cursado" class="form-control" value="<?php echo v('ultimo_grado_cursado',$anexo); ?>"></div>
          <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="ultimo_grado_aprobado" id="uga" <?php echo chk('ultimo_grado_aprobado',$anexo); ?>><label class="form-check-label" for="uga">Último grado aprobado</label></div></div>
          <div class="col-md-12"><label class="form-label">Observaciones escolares</label><textarea name="observaciones_escolares" class="form-control" rows="2"><?php echo v('observaciones_escolares',$anexo); ?></textarea></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="recibe_informe_precedente" id="rip" <?php echo chk('recibe_informe_precedente',$anexo); ?>><label class="form-check-label" for="rip">Recibe informe precedente</label></div></div>
          <div class="col-md-9"><label class="form-label">Institución de procedencia</label><input type="text" name="institucion_procedencia" class="form-control" value="<?php echo v('institucion_procedencia',$anexo); ?>"></div>
          <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="programas_complementarios" id="pc" <?php echo chk('programas_complementarios',$anexo); ?>><label class="form-check-label" for="pc">Recibe programas complementarios</label></div></div>
          <div class="col-md-9"><label class="form-label">Programas (descripción)</label><input type="text" name="programas_descripcion" class="form-control" value="<?php echo v('programas_descripcion',$anexo); ?>"></div>
        </div>
      </div>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" class="btn-cin"><i class="fas fa-save me-1"></i>Guardar Anexo 1</button>
      <a href="gestion_piar.php?vista=listar" class="btn-cin btn-sec"><i class="fas fa-arrow-left me-1"></i>Volver a PIAR</a>
      <a href="seguimiento.php?piar_id=<?php echo (int)$piar_id; ?>" class="btn-cin btn-sec"><i class="fas fa-chart-line me-1"></i>Ir a Seguimiento</a>
    </div>
  </form>
</div>
</body>
</html>
