<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$rol = strtolower($_SESSION['user_role'] ?? '');
if (!in_array($rol, ['admin','coordinador','docente'])) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/unauthorized.php'); exit();
}
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Usuario');
$PAGE_TITLE = "Panel de Control de Coordinación";
$usuario_id = (int)($_SESSION['user_id'] ?? 0);

try {
    $db = Database::getInstance()->getConnection();
    $colegio = $db->query("SELECT * FROM colegio LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];

    $parceladores_pend = (int)$db->query("SELECT COUNT(*) FROM parcelador_doc WHERE estado IN ('Pendiente','Requiere Ajustes')")->fetchColumn();
    $parceladores_total = (int)$db->query("SELECT COUNT(*) FROM parcelador_doc")->fetchColumn();
    $citaciones_pend = (int)$db->query("SELECT COUNT(*) FROM citaciones_padres WHERE asistio='Pendiente'")->fetchColumn();
    $citaciones_total = (int)$db->query("SELECT COUNT(*) FROM citaciones_padres")->fetchColumn();
    $compromisos_venc = (int)$db->query("SELECT COUNT(*) FROM citaciones_padres WHERE fecha_seguimiento < CURDATE() AND estado_seguimiento='Pendiente'")->fetchColumn();
    $planes_pend = (int)$db->query("SELECT COUNT(*) FROM planes_mejoramiento WHERE estado IN ('Formulado','En Ejecución','Requiere Seguimiento')")->fetchColumn();
    $planes_total = (int)$db->query("SELECT COUNT(*) FROM planes_mejoramiento")->fetchColumn();
    $visitas_mes = (int)$db->query("SELECT COUNT(*) FROM actas_visita WHERE MONTH(fecha_visita)=MONTH(CURDATE()) AND YEAR(fecha_visita)=YEAR(CURDATE())")->fetchColumn();
    $visitas_total = (int)$db->query("SELECT COUNT(*) FROM actas_visita")->fetchColumn();
    $prox_visitas = (int)$db->query("SELECT COUNT(*) FROM actas_visita WHERE fecha_proxima_revision IS NOT NULL AND fecha_proxima_revision >= CURDATE() AND fecha_proxima_revision <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
    $actas_compromisos_venc = (int)$db->query("SELECT COUNT(*) FROM actas_compromisos WHERE estado='Vigente' AND YEAR(fecha_acta) < YEAR(CURDATE())")->fetchColumn();
} catch (Throwable $e) {
    $parceladores_pend = $parceladores_total = $citaciones_pend = $citaciones_total = 0;
    $compromisos_venc = $planes_pend = $planes_total = $visitas_mes = $visitas_total = $prox_visitas = $actas_compromisos_venc = 0;
}

// Exportar CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="panel_coordinacion_' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    echo "Indicador,Valor\r\n";
    echo "Parceladores pendientes,$parceladores_pend\r\n";
    echo "Parceladores totales,$parceladores_total\r\n";
    echo "Citaciones sin atender,$citaciones_pend\r\n";
    echo "Citaciones totales,$citaciones_total\r\n";
    echo "Compromisos vencidos,$compromisos_venc\r\n";
    echo "Planes de mejoramiento pendientes,$planes_pend\r\n";
    echo "Planes de mejoramiento totales,$planes_total\r\n";
    echo "Visitas del mes,$visitas_mes\r\n";
    echo "Visitas totales,$visitas_total\r\n";
    echo "Próximas visitas (7 días),$prox_visitas\r\n";
    exit;
}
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
.main { padding:22px; max-width:1300px; margin:0 auto; }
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

/* KPI cards grandes con gradiente */
.kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:22px; }
.kpi-card { background:#fff; border:1px solid var(--cin-border); border-radius:14px; padding:20px; box-shadow:0 4px 14px rgba(0,0,0,0.05); position:relative; overflow:hidden; transition:all 0.2s; }
.kpi-card:hover { transform:translateY(-3px); box-shadow:0 12px 26px rgba(200,16,46,0.10); }
.kpi-card .kpi-icon { width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; margin-bottom:14px; }
.kpi-card.red .kpi-icon { background:var(--cin-primary-soft); color:var(--cin-primary); }
.kpi-card.gold .kpi-icon { background:rgba(245,197,24,0.15); color:#B8860B; }
.kpi-card.blue .kpi-icon { background:rgba(0,51,141,0.10); color:var(--cin-blue); }
.kpi-card.green .kpi-icon { background:rgba(34,197,94,0.12); color:#15803d; }
.kpi-card .kpi-num { font-size:2rem; font-weight:800; line-height:1; color:var(--cin-text); }
.kpi-card .kpi-lbl { font-size:0.82rem; color:var(--cin-muted); margin-top:6px; line-height:1.3; }
.kpi-card .kpi-sub { font-size:0.72rem; color:var(--cin-muted); margin-top:4px; }
.kpi-card .kpi-bar { position:absolute; bottom:0; left:0; right:0; height:4px; background:var(--cin-primary); }
.kpi-card.gold .kpi-bar { background:var(--cin-gold); }
.kpi-card.blue .kpi-bar { background:var(--cin-blue); }
.kpi-card.green .kpi-bar { background:#15803d; }

.section-title { display:flex; align-items:center; gap:8px; font-size:0.98rem; font-weight:700; color:var(--cin-text); margin:0 0 12px; }
.section-title i { color:var(--cin-primary); }
.section-title::after { content:''; flex:1; height:1px; background:var(--cin-border); }

.two-col { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:20px; }
@media (max-width:992px) { .two-col { grid-template-columns:1fr; } }

.summary-card { background:#fff; border:1px solid var(--cin-border); border-radius:12px; padding:16px 18px; box-shadow:0 2px 10px rgba(0,0,0,0.04); }
.summary-card h4 { font-size:0.9rem; font-weight:700; margin:0 0 12px; color:var(--cin-text); padding-bottom:8px; border-bottom:1px solid var(--cin-border); }
.summary-row { display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px dashed var(--cin-border); }
.summary-row:last-child { border-bottom:none; }
.summary-row .lbl { font-size:0.84rem; color:var(--cin-muted); }
.summary-row .val { font-size:0.92rem; font-weight:700; color:var(--cin-text); }
.summary-row .val.alert { color:var(--cin-primary); }

.table { width:100%; border-collapse:collapse; font-size:0.86rem; }
.table th { background:var(--cin-cream); color:var(--cin-text); font-weight:600; padding:10px 12px; border-bottom:1px solid var(--cin-border); text-align:left; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.5px; }
.table td { padding:10px 12px; border-bottom:1px solid var(--cin-border); }
.table tr:hover td { background:var(--cin-primary-soft); }
.badge { display:inline-block; padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:600; }
.b-pendiente { background:#FFF3CD; color:#856404; }
.b-entregado { background:#D1ECF1; color:#0C5460; }
.b-revisado { background:#D4EDDA; color:#155724; }
.b-requiereajustes { background:#F8D7DA; color:#721C24; }
.b-si { background:#D4EDDA; color:#155724; }
.b-no { background:#F8D7DA; color:#721C24; }
.b-pendiente2 { background:#FFF3CD; color:#856404; }
.b-cumplido { background:#D4EDDA; color:#155724; }
.b-incumplido { background:#F8D7DA; color:#721C24; }
.b-proceso { background:#D1ECF1; color:#0C5460; }
.empty { text-align:center; padding:20px; color:var(--cin-muted); font-size:0.84rem; }

@media print {
  body { background:#fff; padding:0; }
  .main, .page-head, .action-bar, .alert-cin { display:none !important; }
  .kpi-grid, .two-col, .card-cin, .summary-card { page-break-inside:avoid; }
}
</style>
</head>
<body>
<div class="main">
  <div class="page-head">
    <div class="icon-box"><i class="fas fa-tachometer-alt"></i></div>
    <div><h1>Panel de Control de Coordinación</h1><p>Visión consolidada del estado institucional.</p></div>
  </div>

  <div class="action-bar">
    <a href="?export=csv" class="btn-cin btn-success"><i class="fas fa-file-csv me-1"></i>Exportar CSV</a>
    <button type="button" class="btn-cin btn-info" onclick="window.print()"><i class="fas fa-print me-1"></i>Imprimir reporte</button>
    <a href="citaciones_padres.php" class="btn-cin btn-sec" style="margin-left:auto;"><i class="fas fa-user-friends me-1"></i>Citaciones</a>
    <a href="actas_compromisos.php" class="btn-cin btn-sec"><i class="fas fa-file-contract me-1"></i>Actas</a>
    <a href="planes_mejoramiento.php" class="btn-cin btn-sec"><i class="fas fa-people-arrows me-1"></i>Planes</a>
    <a href="actas_visita.php" class="btn-cin btn-sec"><i class="fas fa-clipboard-check me-1"></i>Visitas</a>
    <a href="parcelador_doc.php" class="btn-cin btn-sec"><i class="fas fa-calendar-check me-1"></i>Parceladores</a>
  </div>

  <!-- KPI principales -->
  <div class="section-title"><i class="fas fa-chart-line"></i> Indicadores Principales</div>
  <div class="kpi-grid">
    <div class="kpi-card red">
      <div class="kpi-icon"><i class="fas fa-calendar-check"></i></div>
      <div class="kpi-num"><?php echo $parceladores_pend; ?></div>
      <div class="kpi-lbl">Parceladores pendientes</div>
      <div class="kpi-sub">de <?php echo $parceladores_total; ?> totales</div>
      <div class="kpi-bar"></div>
    </div>
    <div class="kpi-card gold">
      <div class="kpi-icon"><i class="fas fa-user-friends"></i></div>
      <div class="kpi-num"><?php echo $citaciones_pend; ?></div>
      <div class="kpi-lbl">Citaciones sin atender</div>
      <div class="kpi-sub">de <?php echo $citaciones_total; ?> totales</div>
      <div class="kpi-bar"></div>
    </div>
    <div class="kpi-card blue">
      <div class="kpi-icon"><i class="fas fa-file-contract"></i></div>
      <div class="kpi-num"><?php echo $compromisos_venc; ?></div>
      <div class="kpi-lbl">Compromisos vencidos</div>
      <div class="kpi-sub">con seguimiento vencido</div>
      <div class="kpi-bar"></div>
    </div>
    <div class="kpi-card green">
      <div class="kpi-icon"><i class="fas fa-people-arrows"></i></div>
      <div class="kpi-num"><?php echo $planes_pend; ?></div>
      <div class="kpi-lbl">Planes de mejoramiento</div>
      <div class="kpi-sub">de <?php echo $planes_total; ?> totales</div>
      <div class="kpi-bar"></div>
    </div>
    <div class="kpi-card red">
      <div class="kpi-icon"><i class="fas fa-clipboard-check"></i></div>
      <div class="kpi-num"><?php echo $visitas_mes; ?></div>
      <div class="kpi-lbl">Visitas del mes</div>
      <div class="kpi-sub">de <?php echo $visitas_total; ?> totales</div>
      <div class="kpi-bar"></div>
    </div>
    <div class="kpi-card gold">
      <div class="kpi-icon"><i class="fas fa-calendar-day"></i></div>
      <div class="kpi-num"><?php echo $prox_visitas; ?></div>
      <div class="kpi-lbl">Próximas visitas</div>
      <div class="kpi-sub">en los próximos 7 días</div>
      <div class="kpi-bar"></div>
    </div>
  </div>

  <!-- Resumen general -->
  <div class="two-col">
    <div class="summary-card">
      <h4><i class="fas fa-list-alt me-2" style="color:var(--cin-primary);"></i>Resumen de Pendientes</h4>
      <div class="summary-row"><span class="lbl">Parceladores pendientes</span><span class="val <?php echo $parceladores_pend>0?'alert':''; ?>"><?php echo $parceladores_pend; ?></span></div>
      <div class="summary-row"><span class="lbl">Citaciones sin atender</span><span class="val <?php echo $citaciones_pend>0?'alert':''; ?>"><?php echo $citaciones_pend; ?></span></div>
      <div class="summary-row"><span class="lbl">Compromisos vencidos</span><span class="val <?php echo $compromisos_venc>0?'alert':''; ?>"><?php echo $compromisos_venc; ?></span></div>
      <div class="summary-row"><span class="lbl">Planes de mejoramiento activos</span><span class="val <?php echo $planes_pend>0?'alert':''; ?>"><?php echo $planes_pend; ?></span></div>
      <div class="summary-row"><span class="lbl">Próximas visitas (7 días)</span><span class="val <?php echo $prox_visitas>0?'alert':''; ?>"><?php echo $prox_visitas; ?></span></div>
    </div>
    <div class="summary-card">
      <h4><i class="fas fa-check-circle me-2" style="color:#15803d;"></i>Resumen de Totales</h4>
      <div class="summary-row"><span class="lbl">Parceladores totales</span><span class="val"><?php echo $parceladores_total; ?></span></div>
      <div class="summary-row"><span class="lbl">Citaciones totales</span><span class="val"><?php echo $citaciones_total; ?></span></div>
      <div class="summary-row"><span class="lbl">Planes de mejoramiento totales</span><span class="val"><?php echo $planes_total; ?></span></div>
      <div class="summary-row"><span class="lbl">Visitas totales</span><span class="val"><?php echo $visitas_total; ?></span></div>
      <div class="summary-row"><span class="lbl">Visitas del mes actual</span><span class="val"><?php echo $visitas_mes; ?></span></div>
    </div>
  </div>

  <!-- Citaciones recientes -->
  <div class="card-cin">
    <h3><i class="fas fa-user-friends me-2"></i>Citaciones Recientes</h3>
    <?php
    $rows = [];
    try {
      $rows = $db->query("SELECT c.*, e.primer_nombre, e.primer_apellido FROM citaciones_padres c LEFT JOIN estudiantes e ON c.estudiante_id = e.id ORDER BY c.fecha_citacion DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
    if (empty($rows)): ?>
      <div class="empty"><i class="fas fa-folder-open"></i> No hay citaciones registradas.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Fecha</th><th>Estudiante</th><th>Tipo</th><th>Asistencia</th><th>Seguimiento</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?php echo date('d/m/Y', strtotime($r['fecha_citacion'])); ?></td>
                <td><?php echo htmlspecialchars($r['primer_nombre'].' '.$r['primer_apellido']); ?></td>
                <td><?php echo htmlspecialchars($r['tipo_citacion']); ?></td>
                <td><span class="badge b-<?php echo strtolower(str_replace(' ','', $r['asistio']==='Sí'?'si':($r['asistio']==='No'?'no':'pendiente2'))); ?>"><?php echo htmlspecialchars($r['asistio']); ?></span></td>
                <td><span class="badge b-<?php echo strtolower(str_replace(' ','', $r['estado_seguimiento']==='Cumplido'?'cumplido':($r['estado_seguimiento']==='Incumplido'?'incumplido':($r['estado_seguimiento']==='En proceso'?'proceso':'pendiente2')))); ?>"><?php echo htmlspecialchars($r['estado_seguimiento']); ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Próximas visitas -->
  <div class="card-cin">
    <h3><i class="fas fa-clipboard-check me-2"></i>Próximas Visitas Programadas</h3>
    <?php
    $rows = [];
    try {
      $rows = $db->query("SELECT v.*, u.nombre, u.apellido FROM actas_visita v LEFT JOIN usuarios u ON v.docente_id = u.id WHERE v.fecha_proxima_revision IS NOT NULL ORDER BY v.fecha_proxima_revision ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
    if (empty($rows)): ?>
      <div class="empty"><i class="fas fa-folder-open"></i> No hay próximas visitas programadas.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Próxima revisión</th><th>Docente</th><th>Asignatura</th><th>Tipo</th><th>Compromisos</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><strong><?php echo date('d/m/Y', strtotime($r['fecha_proxima_revision'])); ?></strong></td>
                <td><?php echo htmlspecialchars($r['nombre'].' '.$r['apellido']); ?></td>
                <td><?php echo htmlspecialchars($r['asignatura'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($r['tipo_visita']); ?></td>
                <td><?php echo htmlspecialchars(mb_substr($r['compromisos'] ?? '', 0, 60)); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Parceladores por docente -->
  <div class="card-cin">
    <h3><i class="fas fa-calendar-check me-2"></i>Estado de Parceladores por Docente</h3>
    <?php
    $rows = [];
    try {
      $rows = $db->query("SELECT u.nombre, u.apellido, p.estado, COUNT(*) as c FROM parcelador_doc p LEFT JOIN usuarios u ON p.docente_id = u.id GROUP BY p.docente_id, p.estado ORDER BY u.nombre")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
    $by_doc = [];
    foreach ($rows as $r) { $k = $r['nombre'].' '.$r['apellido']; if (!isset($by_doc[$k])) $by_doc[$k] = ['Pendiente'=>0,'Entregado'=>0,'Revisado'=>0,'Requiere Ajustes'=>0]; $by_doc[$k][$r['estado']] = $r['c']; }
    if (empty($by_doc)): ?>
      <div class="empty"><i class="fas fa-folder-open"></i> No hay parceladores registrados.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Docente</th><th>Pendiente</th><th>Entregado</th><th>Revisado</th><th>Requiere Ajustes</th><th>Total</th></tr></thead>
          <tbody>
            <?php foreach ($by_doc as $doc => $vals):
              $total = $vals['Pendiente']+$vals['Entregado']+$vals['Revisado']+$vals['Requiere Ajustes']; ?>
              <tr>
                <td><?php echo htmlspecialchars($doc); ?></td>
                <td><span class="badge b-pendiente"><?php echo $vals['Pendiente']; ?></span></td>
                <td><span class="badge b-entregado"><?php echo $vals['Entregado']; ?></span></td>
                <td><span class="badge b-revisado"><?php echo $vals['Revisado']; ?></span></td>
                <td><span class="badge b-requiereajustes"><?php echo $vals['Requiere Ajustes']; ?></span></td>
                <td><strong><?php echo $total; ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
