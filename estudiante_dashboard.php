<?php
require_once 'bootstrap.php';
require_once 'config/database.php';

if (!is_logged_in()) { header('Location: index.php'); exit(); }
require_role('Estudiante');

log_action($_SESSION['user_id'], 'Acceso al dashboard del estudiante', "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

$page_title = "Panel del Estudiante";
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Estudiante');
$estudiante_id = (int)($_SESSION['estudiante_id'] ?? 0);

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    $stmt = $db->prepare("SELECT e.*, g.nombre as grupo_nombre, gr.nombre as grado_nombre
                          FROM estudiantes e
                          LEFT JOIN grupos g ON e.grupo_id = g.id
                          LEFT JOIN grados gr ON e.grado_id = gr.id
                          WHERE e.id = ?");
    $stmt->execute([$estudiante_id]);
    $estudiante = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['primer_nombre'=>'', 'primer_apellido'=>'', 'codigo_estudiante'=>'N/A', 'grado_nombre'=>'No asignado', 'grupo_nombre'=>'No asignado'];

    $stmt = $db->prepare("SELECT p.*, e.titulo, e.descripcion, e.duracion_minutos, e.modalidad, e.numero_preguntas, a.nombre as area_nombre
                          FROM examview_programacion p
                          JOIN examview_examen e ON p.examen_id = e.id
                          LEFT JOIN areas a ON e.area_id = a.id
                          WHERE p.grado_id = ? AND p.estado IN ('Programado','En Progreso')
                          AND p.fecha_programada >= NOW() - INTERVAL 1 DAY
                          ORDER BY p.fecha_programada ASC LIMIT 10");
    $stmt->execute([$estudiante['grado_id'] ?? 0]);
    $examenes_proximos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->prepare("SELECT r.*, e.titulo, a.nombre as area_nombre
                          FROM examview_resultado_examen r
                          JOIN examview_examen e ON r.examen_id = e.id
                          LEFT JOIN areas a ON e.area_id = a.id
                          WHERE r.estudiante_id = ? ORDER BY r.created_at DESC LIMIT 5");
    $stmt->execute([$estudiante_id]);
    $resultados_recientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $estudiante = ['primer_nombre'=>'', 'primer_apellido'=>'', 'codigo_estudiante'=>'N/A', 'grado_nombre'=>'No asignado', 'grupo_nombre'=>'No asignado'];
    $examenes_proximos = []; $resultados_recientes = [];
}
$examenes_count = count($examenes_proximos);
$resultados_count = count($resultados_recientes);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars(cin_asset_url('/favicon.ico')); ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo htmlspecialchars(cin_asset_url('/assets/img/cin-favicon.png')); ?>">
    <title><?php echo $page_title; ?> · CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --cin-primary: #C8102E; --cin-primary-dark: #8E0A1E; --cin-primary-soft: rgba(200,16,46,0.08);
            --cin-gold: #F5C518; --cin-cream: #FFFDF5; --cin-bg: #FAF8F2;
            --cin-text: #1A1A1A; --cin-muted: #6B7280; --cin-border: #E5E0D5; --cin-card: #FFFFFF;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', 'Segoe UI', sans-serif; background: var(--cin-bg); color: var(--cin-text); }
        .top-nav { background: linear-gradient(135deg, var(--cin-primary) 0%, var(--cin-primary-dark) 100%); color: #fff; position: sticky; top: 0; z-index: 1030; box-shadow: 0 4px 18px rgba(200,16,46,0.18); }
        .nav-container { display: flex; align-items: center; padding: 0 18px; gap: 16px; min-height: 56px; flex-wrap: nowrap; overflow: visible; }
        .navbar-brand { display: flex; align-items: center; gap: 10px; color: #fff !important; text-decoration: none; font-weight: 800; letter-spacing: 0.5px; font-size: 1rem; flex-shrink: 0; }
        .navbar-brand img.brand-escudo { width: 36px; height: 36px; background: #fff; border-radius: 50%; padding: 2px; box-shadow: 0 4px 10px rgba(0,0,0,0.18); object-fit: contain; }
        .navbar-brand .brand-info { display: flex; flex-direction: column; line-height: 1.1; }
        .navbar-brand .brand-info .brand-name { font-size: 0.92rem; }
        .navbar-brand .brand-info .brand-sub { font-size: 0.66rem; opacity: 0.85; }
        .top-nav .nav { display: flex; list-style: none; margin: 0; padding: 0; gap: 1px; flex: 1; justify-content: center; flex-wrap: nowrap; overflow: visible; }
        .top-nav .nav-item { position: relative; flex-shrink: 0; }
        .top-nav .nav-link { color: #fff !important; padding: 18px 14px; display: flex; align-items: center; text-decoration: none; font-weight: 500; font-size: 0.84rem; border: none !important; white-space: nowrap; cursor: pointer; background: transparent; transition: background 0.15s; border-bottom: 3px solid transparent; }
        .top-nav .nav-link:hover, .top-nav .nav-link.active { background: rgba(255,255,255,0.12); border-bottom-color: var(--cin-gold); }
        .top-nav .nav-link i { margin-right: 6px; font-size: 0.82rem; }
        .top-nav .user-zone { margin-left: auto; display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
        .top-nav .user-chip { display: flex; align-items: center; gap: 8px; padding: 4px 12px; background: rgba(255,255,255,0.14); border-radius: 999px; font-size: 0.82rem; }
        .top-nav .user-chip .avatar { width: 26px; height: 26px; border-radius: 50%; background: #fff; color: var(--cin-primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.76rem; }
        .top-nav .user-chip .uname { font-size: 0.76rem; font-weight: 600; }
        .top-nav .btn-logout { background: rgba(255,255,255,0.16); color: #fff; border: 1px solid rgba(255,255,255,0.22); padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 0.78rem; font-weight: 500; }
        .top-nav .btn-logout:hover { background: rgba(255,255,255,0.28); color: #fff; }
        .main-wrap { padding: 22px 22px; max-width: 1200px; margin: 0 auto; }
        .welcome-card { background: linear-gradient(135deg, var(--cin-primary) 0%, var(--cin-primary-dark) 100%); color: #fff; border-radius: 16px; padding: 22px 26px; margin-bottom: 22px; box-shadow: 0 12px 28px rgba(200,16,46,0.20); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; position: relative; overflow: hidden; }
        .welcome-card::before { content: ''; position: absolute; top: -30px; right: -30px; width: 160px; height: 160px; background: radial-gradient(circle, var(--cin-gold) 0%, transparent 70%); opacity: 0.22; border-radius: 50%; }
        .welcome-card h2 { font-size: 1.35rem; font-weight: 700; margin: 0 0 4px; position: relative; }
        .welcome-card p { font-size: 0.9rem; opacity: 0.92; margin: 0; position: relative; }
        .welcome-card .info-pills { display: flex; gap: 8px; flex-wrap: wrap; position: relative; }
        .welcome-card .info-pills .pill { background: rgba(255,255,255,0.18); padding: 6px 12px; border-radius: 999px; font-size: 0.78rem; border: 1px solid rgba(255,255,255,0.22); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 22px; }
        .stat-card { background: var(--cin-card); border-radius: 12px; padding: 18px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid var(--cin-border); display: flex; align-items: center; gap: 12px; }
        .stat-card .stat-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .bg-red { background: var(--cin-primary-soft); color: var(--cin-primary); }
        .bg-gold { background: rgba(245,197,24,0.15); color: #B8860B; }
        .stat-card .stat-num { font-size: 1.5rem; font-weight: 800; line-height: 1; color: var(--cin-text); }
        .stat-card .stat-lbl { font-size: 0.74rem; color: var(--cin-muted); margin-top: 3px; }
        .section-title { display: flex; align-items: center; gap: 8px; font-size: 0.98rem; font-weight: 700; color: var(--cin-text); margin: 0 0 12px; }
        .section-title i { color: var(--cin-primary); }
        .section-title::after { content: ''; flex: 1; height: 1px; background: var(--cin-border); }
        .quick-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 22px; }
        .quick-card { background: var(--cin-card); border: 1px solid var(--cin-border); border-radius: 12px; padding: 18px; text-decoration: none; color: inherit; transition: all 0.2s; display: flex; flex-direction: column; gap: 8px; }
        .quick-card:hover { transform: translateY(-2px); border-color: rgba(200,16,46,0.30); box-shadow: 0 10px 22px rgba(200,16,46,0.10); }
        .quick-card .q-icon { width: 42px; height: 42px; border-radius: 10px; background: var(--cin-primary-soft); color: var(--cin-primary); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .quick-card h3 { font-size: 0.9rem; font-weight: 700; margin: 0; color: var(--cin-text); }
        .quick-card p { font-size: 0.74rem; color: var(--cin-muted); margin: 0; }
        .exam-card { background: var(--cin-card); border: 1px solid var(--cin-border); border-radius: 12px; padding: 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .exam-card:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(200,16,46,0.08); }
        .exam-info h4 { font-size: 0.96rem; font-weight: 700; margin: 0 0 4px; color: var(--cin-text); }
        .exam-info p { font-size: 0.8rem; color: var(--cin-muted); margin: 0; }
        .exam-meta { display: flex; gap: 8px; font-size: 0.72rem; color: var(--cin-muted); margin-top: 6px; }
        .exam-meta span { background: var(--cin-primary-soft); padding: 3px 8px; border-radius: 6px; color: var(--cin-primary); }
        .btn-take { background: linear-gradient(135deg, var(--cin-primary) 0%, var(--cin-primary-dark) 100%); color: #fff; border: none; padding: 10px 18px; border-radius: 8px; font-size: 0.84rem; font-weight: 600; text-decoration: none; box-shadow: 0 6px 14px rgba(200,16,46,0.22); transition: all 0.2s; cursor: pointer; }
        .btn-take:hover { transform: translateY(-1px); color: #fff; box-shadow: 0 10px 20px rgba(200,16,46,0.32); }
        .btn-take.disabled, .btn-take:disabled { background: #adb5bd; box-shadow: none; cursor: not-allowed; }
        .empty { background: var(--cin-card); border: 1px dashed var(--cin-border); border-radius: 12px; padding: 26px; text-align: center; color: var(--cin-muted); }
        .empty i { font-size: 1.8rem; color: var(--cin-border); margin-bottom: 8px; }
        .result-card { background: var(--cin-card); border: 1px solid var(--cin-border); border-radius: 12px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .result-score { font-size: 1.3rem; font-weight: 800; color: var(--cin-primary); }
    </style>
</head>
<body>
<nav class="top-nav">
    <div class="nav-container">
        <a class="navbar-brand" href="estudiante_dashboard.php">
            <img src="assets/img/escudo.jpg" alt="Escudo" class="brand-escudo" onerror="this.style.display='none'">
            <div class="brand-info"><span class="brand-name">CIN</span><span class="brand-sub"><?php echo $user_name; ?></span></div>
        </a>
        <ul class="nav">
            <li class="nav-item"><a class="nav-link active" href="estudiante_dashboard.php"><i class="fas fa-home"></i> Inicio</a></li>
            <li class="nav-item"><a class="nav-link" href="estudiante/tomar_examen.php"><i class="fas fa-play-circle"></i> Tomar Examen</a></li>
            <li class="nav-item"><a class="nav-link" href="estudiante/mis_resultados.php"><i class="fas fa-chart-bar"></i> Mis Resultados</a></li>
        </ul>
        <div class="user-zone">
        <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </div>
</nav>

<div class="main-wrap">
    <div class="welcome-card">
        <div>
            <h2>Hola, <?php echo htmlspecialchars(($estudiante['primer_nombre'] ?? '').' '.($estudiante['primer_apellido'] ?? '')); ?> 👋</h2>
            <p>Bienvenido al sistema CIN · ExamView</p>
        </div>
        <div class="info-pills">
            <span class="pill"><i class="fas fa-id-card me-1"></i> <?php echo htmlspecialchars($estudiante['codigo_estudiante'] ?? 'N/A'); ?></span>
            <span class="pill"><i class="fas fa-layer-group me-1"></i> <?php echo htmlspecialchars($estudiante['grado_nombre'] ?? 'No asignado'); ?></span>
            <span class="pill"><i class="fas fa-users me-1"></i> <?php echo htmlspecialchars($estudiante['grupo_nombre'] ?? 'No asignado'); ?></span>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-icon bg-red"><i class="fas fa-calendar-day"></i></div><div><div class="stat-num"><?php echo $examenes_count; ?></div><div class="stat-lbl">Exámenes próximos</div></div></div>
        <div class="stat-card"><div class="stat-icon bg-gold"><i class="fas fa-check-circle"></i></div><div><div class="stat-num"><?php echo $resultados_count; ?></div><div class="stat-lbl">Resultados recientes</div></div></div>
    </div>

    <div class="section-title"><i class="fas fa-bolt"></i> Accesos Rápidos</div>
    <div class="quick-grid">
        <a href="estudiante/tomar_examen.php" class="quick-card"><div class="q-icon"><i class="fas fa-play-circle"></i></div><h3>Tomar Examen</h3><p>Accede a los exámenes programados.</p></a>
        <a href="estudiante/mis_resultados.php" class="quick-card"><div class="q-icon"><i class="fas fa-chart-bar"></i></div><h3>Mis Resultados</h3><p>Revisa tus calificaciones.</p></a>
    </div>

    <div class="section-title"><i class="fas fa-calendar-day"></i> Próximos Exámenes</div>
    <?php if (empty($examenes_proximos)): ?>
        <div class="empty"><i class="fas fa-calendar-times"></i><h4 style="color:var(--cin-text);font-weight:600;">No tienes exámenes programados</h4><p>Cuando se programe un examen, aparecerá aquí.</p></div>
    <?php else: ?>
        <?php foreach ($examenes_proximos as $ex): ?>
            <div class="exam-card">
                <div class="exam-info">
                    <h4><?php echo htmlspecialchars($ex['titulo'] ?? 'Examen'); ?></h4>
                    <p><?php echo htmlspecialchars($ex['area_nombre'] ?? ''); ?></p>
                    <div class="exam-meta">
                        <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($ex['fecha_programada'])); ?></span>
                        <span><i class="fas fa-clock"></i> <?php echo (int)($ex['duracion_minutos'] ?? 0); ?> min</span>
                        <span><i class="fas fa-question-circle"></i> <?php echo (int)($ex['numero_preguntas'] ?? 0); ?> preg.</span>
                    </div>
                </div>
                <?php $modalidad = $ex['modalidad'] ?? 'En Línea'; ?>
                <?php if ($modalidad === 'En Línea' || $modalidad === 'Red Local'): ?>
                    <a href="estudiante/tomar_examen.php?programacion_id=<?php echo (int)$ex['id']; ?>" class="btn-take"><i class="fas fa-play-circle me-1"></i>Presentar</a>
                <?php else: ?>
                    <span class="btn-take disabled"><i class="fas fa-hourglass-half me-1"></i>En papel</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="section-title" style="margin-top:24px;"><i class="fas fa-history"></i> Resultados Recientes</div>
    <?php if (empty($resultados_recientes)): ?>
        <div class="empty"><i class="fas fa-folder-open"></i><h4 style="color:var(--cin-text);font-weight:600;">Aún no tienes resultados</h4><p>Tus resultados aparecerán aquí una vez presentes un examen.</p></div>
    <?php else: ?>
        <?php foreach ($resultados_recientes as $r): ?>
            <div class="result-card">
                <div>
                    <div style="font-weight:700;color:var(--cin-text);"><?php echo htmlspecialchars($r['titulo'] ?? 'Examen'); ?></div>
                    <small style="color:var(--cin-muted);"><?php echo htmlspecialchars($r['area_nombre'] ?? ''); ?> · <?php echo date('d/m/Y', strtotime($r['created_at'])); ?></small>
                </div>
                <div class="result-score"><?php echo number_format((float)($r['puntaje_obtenido'] ?? 0), 1); ?> / <?php echo number_format((float)($r['puntaje_total'] ?? 0), 0); ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
