<?php
require_once 'bootstrap.php';
require_once 'config/database.php';

if (!is_logged_in()) { header('Location: index.php'); exit(); }
require_role('Coordinador');

log_action($_SESSION['user_id'], 'Acceso al dashboard del coordinador', "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

$page_title = "Panel del Coordinador";
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Coordinador');

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    $stats = ['parceladores_pendientes' => 0, 'citaciones_sin_atender' => 0, 'compromisos_vencidos' => 0, 'planes_mejoramiento_pend' => 0];
    foreach ($stats as $k => $_) {
        $sql_map = [
            'parceladores_pendientes' => "SELECT COUNT(*) as total FROM parcelador_doc WHERE estado IN ('Pendiente','Requiere Ajustes')",
            'citaciones_sin_atender' => "SELECT COUNT(*) as total FROM citaciones_padres WHERE asistio = 'Pendiente'",
            'compromisos_vencidos' => "SELECT COUNT(*) as total FROM citaciones_padres WHERE fecha_seguimiento < CURDATE() AND estado_seguimiento = 'Pendiente'",
            'planes_mejoramiento_pend' => "SELECT COUNT(*) as total FROM planes_mejoramiento WHERE estado IN ('Formulado','En Ejecución','Requiere Seguimiento')",
        ];
        try { $stmt = $db->prepare($sql_map[$k]); $stmt->execute(); $stats[$k] = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total']; } catch (Exception $e) {}
    }
    try {
        $estudiantes_count = (int)$db->query("SELECT COUNT(*) FROM estudiantes WHERE estado='Matriculado'")->fetchColumn();
        $docentes_count = (int)$db->query("SELECT COUNT(*) FROM usuarios WHERE rol_id=2 AND status='Activo'")->fetchColumn();
    } catch (Exception $e) { $estudiantes_count = 0; $docentes_count = 0; }
} catch (Exception $e) {
    $stats = ['parceladores_pendientes' => 0, 'citaciones_sin_atender' => 0, 'compromisos_vencidos' => 0, 'planes_mejoramiento_pend' => 0];
    $estudiantes_count = 0; $docentes_count = 0;
}
extract($stats);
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
            --cin-gold: #F5C518; --cin-blue: #00338D; --cin-cream: #FFFDF5; --cin-bg: #FAF8F2;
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
        .top-nav .nav-link { color: #fff !important; padding: 18px 9px; display: flex; align-items: center; text-decoration: none; font-weight: 500; font-size: 0.74rem; border: none !important; white-space: nowrap; cursor: pointer; background: transparent; transition: background 0.15s; border-bottom: 3px solid transparent; }
        .top-nav .nav-link:hover, .top-nav .nav-link.active { background: rgba(255,255,255,0.12); border-bottom-color: var(--cin-gold); }
        .top-nav .nav-link i { margin-right: 6px; font-size: 0.82rem; }
        .top-nav .dropdown-menu { background: #fff; border: 1px solid var(--cin-border); border-radius: 10px; box-shadow: 0 14px 36px rgba(0,0,0,0.14); margin-top: 0; min-width: 240px; padding: 6px 0; display: none; position: absolute; top: 100%; left: 0; z-index: 1050; }
        .top-nav .dropdown-menu.show { display: block !important; }
        .top-nav .dropdown-item { color: var(--cin-text) !important; padding: 8px 14px; font-weight: 400; font-size: 0.82rem; display: flex; align-items: center; text-decoration: none; border: none; background: transparent; width: 100%; text-align: left; cursor: pointer; transition: all 0.12s; }
        .top-nav .dropdown-item:hover { background: var(--cin-primary-soft); color: var(--cin-primary) !important; }
        .top-nav .dropdown-item i { width: 20px; margin-right: 8px; text-align: center; color: var(--cin-primary); font-size: 0.78rem; }
        .top-nav .dropdown-divider { border-color: var(--cin-border); margin: 4px 0; }
        .top-nav .dropdown-header { color: var(--cin-muted); font-weight: 700; padding: 6px 14px; font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; background: var(--cin-cream); margin: 2px 0; }
        .top-nav .user-zone { margin-left: auto; display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
        .top-nav .user-chip { display: flex; align-items: center; gap: 8px; padding: 4px 12px; background: rgba(255,255,255,0.14); border-radius: 999px; font-size: 0.82rem; }
        .top-nav .user-chip .avatar { width: 26px; height: 26px; border-radius: 50%; background: #fff; color: var(--cin-primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.76rem; }
        .top-nav .user-chip .uname { font-size: 0.76rem; font-weight: 600; }
        .top-nav .btn-logout { background: rgba(255,255,255,0.16); color: #fff; border: 1px solid rgba(255,255,255,0.22); padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 0.78rem; font-weight: 500; }
        .top-nav .btn-logout:hover { background: rgba(255,255,255,0.28); color: #fff; }
        .main-wrap { padding: 22px 22px; max-width: 1500px; margin: 0 auto; }
        .welcome-card { background: linear-gradient(135deg, var(--cin-primary) 0%, var(--cin-primary-dark) 100%); color: #fff; border-radius: 16px; padding: 22px 26px; margin-bottom: 22px; box-shadow: 0 12px 28px rgba(200,16,46,0.20); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; position: relative; overflow: hidden; }
        .welcome-card::before { content: ''; position: absolute; top: -30px; right: -30px; width: 160px; height: 160px; background: radial-gradient(circle, var(--cin-gold) 0%, transparent 70%); opacity: 0.22; border-radius: 50%; }
        .welcome-card h2 { font-size: 1.35rem; font-weight: 700; margin: 0 0 4px; position: relative; }
        .welcome-card p { font-size: 0.9rem; opacity: 0.92; margin: 0; position: relative; }
        .welcome-card .badge-num { background: rgba(255,255,255,0.18); padding: 8px 14px; border-radius: 10px; font-size: 0.8rem; position: relative; border: 1px solid rgba(255,255,255,0.22); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 22px; }
        .stat-card { background: var(--cin-card); border-radius: 12px; padding: 18px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid var(--cin-border); display: flex; align-items: center; gap: 12px; transition: all 0.2s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(200,16,46,0.08); }
        .stat-card .stat-icon { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .bg-red { background: var(--cin-primary-soft); color: var(--cin-primary); }
        .bg-gold { background: rgba(245,197,24,0.15); color: #B8860B; }
        .bg-blue { background: rgba(0,51,141,0.10); color: var(--cin-blue); }
        .bg-green { background: rgba(34,197,94,0.12); color: #15803d; }
        .stat-card .stat-num { font-size: 1.5rem; font-weight: 800; line-height: 1; color: var(--cin-text); }
        .stat-card .stat-lbl { font-size: 0.74rem; color: var(--cin-muted); margin-top: 3px; }
        .section-title { display: flex; align-items: center; gap: 8px; font-size: 0.98rem; font-weight: 700; color: var(--cin-text); margin: 0 0 12px; }
        .section-title i { color: var(--cin-primary); }
        .section-title::after { content: ''; flex: 1; height: 1px; background: var(--cin-border); }
        .module-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; }
        .module-card { background: var(--cin-card); border: 1px solid var(--cin-border); border-radius: 11px; padding: 16px; text-decoration: none; color: inherit; transition: all 0.2s; display: flex; flex-direction: column; gap: 8px; }
        .module-card:hover { transform: translateY(-2px); border-color: rgba(200,16,46,0.30); box-shadow: 0 10px 22px rgba(200,16,46,0.10); }
        .module-card .module-icon { width: 38px; height: 38px; border-radius: 9px; background: var(--cin-primary-soft); color: var(--cin-primary); display: flex; align-items: center; justify-content: center; font-size: 1rem; }
        .module-card h3 { font-size: 0.86rem; font-weight: 700; margin: 0; color: var(--cin-text); }
        .module-card p { font-size: 0.74rem; color: var(--cin-muted); margin: 0; }
        .content-wrap { background: #fff; border: 1px solid var(--cin-border); border-radius: 12px; overflow: hidden; min-height: calc(100vh - 180px); }
        .content-frame { width: 100%; height: calc(100vh - 180px); border: none; background: #fff; }
        .loading-overlay { position: fixed; inset: 0; background: rgba(255,255,255,0.85); display: none; align-items: center; justify-content: center; z-index: 2000; }
        .loading-overlay .spinner { border: 4px solid var(--cin-border); border-top-color: var(--cin-primary); border-radius: 50%; width: 44px; height: 44px; animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        @media (max-width: 1100px) { .top-nav .nav-link { padding: 16px 8px; font-size: 0.72rem; } .top-nav .nav-link i { display: none; } .navbar-brand .brand-info { display: none; } }
    </style>
</head>
<body>
<nav class="top-nav">
    <div class="nav-container">
        <a class="navbar-brand" href="coordinador_dashboard.php" onclick="showDashboard(); return false;">
            <img src="assets/img/escudo.jpg" alt="Escudo" class="brand-escudo" onerror="this.style.display='none'">
            <div class="brand-info"><span class="brand-name">CIN</span><span class="brand-sub"><?php echo $user_name; ?></span></div>
        </a>
        <ul class="nav">
            <li class="nav-item"><a class="nav-link active" href="#" onclick="showDashboard(); return false;"><i class="fas fa-home"></i> Inicio</a></li>
            <li class="nav-item"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false"><i class="fas fa-chalkboard-teacher"></i> Académica</a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/academica/parcelador.php'); return false;"><i class="fas fa-circle"></i> Parcelador</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/academica/clases.php'); return false;"><i class="fas fa-circle"></i> Clases</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/academica/diario.php'); return false;"><i class="fas fa-circle"></i> Diario de Clases</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/academica/plan_estudios.php'); return false;"><i class="fas fa-circle"></i> Plan de Estudios</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/academica/horarios.php'); return false;"><i class="fas fa-circle"></i> Horarios Académicos</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false"><i class="fas fa-clipboard-check"></i> Coordinación</a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/coordinacion/parcelador_doc.php'); return false;"><i class="fas fa-circle"></i> Parcelador Docente</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/coordinacion/citaciones_padres.php'); return false;"><i class="fas fa-circle"></i> Citaciones a Padres</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/coordinacion/actas_compromisos.php'); return false;"><i class="fas fa-circle"></i> Actas de Compromisos</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/coordinacion/planes_mejoramiento.php'); return false;"><i class="fas fa-circle"></i> Planes de Mejoramiento</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/coordinacion/actas_visita.php'); return false;"><i class="fas fa-circle"></i> Actas de Visita</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/coordinacion/panel_control.php'); return false;"><i class="fas fa-circle"></i> Panel de Control</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false"><i class="fas fa-user-graduate"></i> Estudiantes</a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/estudiantes/listar.php'); return false;"><i class="fas fa-circle"></i> Lista de Estudiantes</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/estudiantes/acudientes.php'); return false;"><i class="fas fa-circle"></i> Acudientes</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/estudiantes/matriculas.php'); return false;"><i class="fas fa-circle"></i> Matrículas</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/estudiantes/grupos.php'); return false;"><i class="fas fa-circle"></i> Grupos y Cursos</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/estudiantes/estudiante_acudiente.php'); return false;"><i class="fas fa-circle"></i> Relación Est-Acudiente</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false"><i class="fas fa-chalkboard"></i> Docentes</a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/docentes/listar.php'); return false;"><i class="fas fa-circle"></i> Lista de Docentes</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/docentes/carga_academica.php'); return false;"><i class="fas fa-circle"></i> Carga Académica</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/docentes/horarios.php'); return false;"><i class="fas fa-circle"></i> Horarios</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/docentes/directores_grupo.php'); return false;"><i class="fas fa-circle"></i> Directores de Grupo</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false"><i class="fas fa-universal-access"></i> PIAR</a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/psicologia/piar/gestion_piar.php?vista=listar'); return false;"><i class="fas fa-circle"></i> Lista PIAR</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/psicologia/piar/gestion_piar.php?vista=nuevo'); return false;"><i class="fas fa-circle"></i> Nuevo PIAR</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/psicologia/piar/piar_anexo1.php?piar_id=1'); return false;"><i class="fas fa-circle"></i> Anexo 1</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/psicologia/piar/seguimiento.php?piar_id=1'); return false;"><i class="fas fa-circle"></i> Seguimiento</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false"><i class="fas fa-vault"></i> ExamView</a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/examview/dashboard_principal.php'); return false;"><i class="fas fa-circle"></i> Dashboard</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/examview/banco_preguntas.php'); return false;"><i class="fas fa-circle"></i> Banco de Preguntas</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/examview/importar_preguntas.php'); return false;"><i class="fas fa-circle"></i> Importar Preguntas</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/examview/crear_examen.php'); return false;"><i class="fas fa-circle"></i> Crear Examen</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/examview/examenes.php'); return false;"><i class="fas fa-circle"></i> Exámenes</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/examview/resultados.php'); return false;"><i class="fas fa-circle"></i> Resultados</a></li>
                    <li><a class="dropdown-item" href="#" onclick="loadPage('admin/examview/programar_examen.php'); return false;"><i class="fas fa-circle"></i> Programar</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link" href="#" onclick="loadPage('admin/informes/estadisticas_psicologia.php'); return false;"><i class="fas fa-chart-bar"></i> Informes</a></li>
        </ul>
        <div class="user-zone">
        <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Salir</a>
        </div>
    </div>
</nav>

<div class="main-wrap">
    <div id="dashboardContent">
        <div class="welcome-card">
            <div>
                <h2>Bienvenido, <?php echo $user_name; ?> 👋</h2>
                <p>Panel de Coordinación Académica · CIN</p>
            </div>
            <div class="badge-num"><i class="fas fa-calendar me-1"></i> <?php echo date('d/m/Y'); ?></div>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon bg-red"><i class="fas fa-calendar-check"></i></div><div><div class="stat-num"><?php echo $parceladores_pendientes; ?></div><div class="stat-lbl">Parceladores pendientes</div></div></div>
            <div class="stat-card"><div class="stat-icon bg-gold"><i class="fas fa-user-friends"></i></div><div><div class="stat-num"><?php echo $citaciones_sin_atender; ?></div><div class="stat-lbl">Citaciones sin atender</div></div></div>
            <div class="stat-card"><div class="stat-icon bg-blue"><i class="fas fa-file-contract"></i></div><div><div class="stat-num"><?php echo $compromisos_vencidos; ?></div><div class="stat-lbl">Compromisos vencidos</div></div></div>
            <div class="stat-card"><div class="stat-icon bg-green"><i class="fas fa-people-arrows"></i></div><div><div class="stat-num"><?php echo $planes_mejoramiento_pend; ?></div><div class="stat-lbl">Planes activos</div></div></div>
            <div class="stat-card"><div class="stat-icon bg-red"><i class="fas fa-user-graduate"></i></div><div><div class="stat-num"><?php echo $estudiantes_count; ?></div><div class="stat-lbl">Estudiantes</div></div></div>
            <div class="stat-card"><div class="stat-icon bg-blue"><i class="fas fa-chalkboard"></i></div><div><div class="stat-num"><?php echo $docentes_count; ?></div><div class="stat-lbl">Docentes</div></div></div>
        </div>

        <div class="section-title"><i class="fas fa-th-large"></i> Módulos de Coordinación</div>
        <div class="module-grid">
            <a href="#" onclick="loadPage('admin/coordinacion/panel_control.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-tachometer-alt"></i></div><h3>Panel de Control</h3><p>Visión consolidada.</p></a>
            <a href="#" onclick="loadPage('admin/coordinacion/parcelador_doc.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-calendar-check"></i></div><h3>Parcelador Docente</h3><p>Planeación por docente.</p></a>
            <a href="#" onclick="loadPage('admin/coordinacion/citaciones_padres.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-user-friends"></i></div><h3>Citaciones</h3><p>A padres y acudientes.</p></a>
            <a href="#" onclick="loadPage('admin/coordinacion/actas_compromisos.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-file-contract"></i></div><h3>Actas de Compromisos</h3><p>Plazos y firmas.</p></a>
            <a href="#" onclick="loadPage('admin/coordinacion/planes_mejoramiento.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-people-arrows"></i></div><h3>Planes de Mejoramiento</h3><p>Dificultades y seguimiento.</p></a>
            <a href="#" onclick="loadPage('admin/coordinacion/actas_visita.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-clipboard-check"></i></div><h3>Actas de Visita</h3><p>Visitas y acompañamiento.</p></a>
            <a href="#" onclick="loadPage('admin/estudiantes/listar.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-user-graduate"></i></div><h3>Estudiantes</h3><p>Crear con acudiente.</p></a>
            <a href="#" onclick="loadPage('admin/docentes/listar.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-chalkboard"></i></div><h3>Docentes</h3><p>Lista y carga académica.</p></a>
            <a href="#" onclick="loadPage('admin/examview/dashboard_principal.php'); return false;" class="module-card"><div class="module-icon"><i class="fas fa-vault"></i></div><h3>ExamView</h3><p>Banco de preguntas.</p></a>
        </div>
    </div>
    <div id="contentWrap" class="content-wrap" style="display:none;">
        <iframe name="contentFrame" id="contentFrame" class="content-frame"></iframe>
    </div>
</div>

<div class="loading-overlay" id="loadingOverlay"><div class="spinner"></div></div>
<script>
function showDashboard() {
    document.getElementById('dashboardContent').style.display = 'block';
    document.getElementById('contentWrap').style.display = 'none';
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
}
function loadPage(url) {
    if (!url || url === '#') return;
    document.getElementById('loadingOverlay').style.display = 'flex';
    const iframe = document.getElementById('contentFrame');
    iframe.onload = function() { document.getElementById('loadingOverlay').style.display = 'none'; };
    iframe.src = url;
    document.getElementById('dashboardContent').style.display = 'none';
    document.getElementById('contentWrap').style.display = 'block';
    return false;
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
