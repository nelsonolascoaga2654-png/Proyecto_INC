<?php
require_once 'bootstrap.php';
require_once 'config/database.php';

if (is_logged_in()) {
    $role = strtolower($_SESSION['user_role']);
    $dashboardMap = [
        'admin' => 'admin_dashboard.php',
        'docente' => 'docente_dashboard.php',
        'psicologo' => 'psicologo_dashboard.php',
        'psicólogo' => 'psicologo_dashboard.php',
        'coordinador' => 'coordinador_dashboard.php',
        'estudiante' => 'estudiante_dashboard.php'
    ];
    header('Location: ' . ($dashboardMap[$role] ?? 'login.php'));
    exit();
}

$page_title = "CIN · Colegio Integral del Norte";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars(cin_asset_url('/favicon.ico')); ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo htmlspecialchars(cin_asset_url('/assets/img/cin-favicon.png')); ?>">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --cin-primary: #C8102E;
            --cin-primary-dark: #8E0A1E;
            --cin-primary-soft: rgba(200,16,46,0.08);
            --cin-gold: #F5C518;
            --cin-blue: #00338D;
            --cin-cream: #FFFDF5;
            --cin-bg: #FAF8F2;
            --cin-text: #1A1A1A;
            --cin-muted: #6B7280;
            --cin-border: #E5E0D5;
            --cin-card: #FFFFFF;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: var(--cin-bg);
            color: var(--cin-text); line-height: 1.6;
            overflow-x: hidden;
        }
        .hero {
            min-height: 100vh; position: relative;
            background: linear-gradient(135deg, var(--cin-primary) 0%, var(--cin-primary-dark) 100%);
            color: #fff; display: flex; align-items: center;
            padding: 80px 24px; overflow: hidden;
        }
        .hero::before {
            content: ''; position: absolute; inset: 0;
            background:
                radial-gradient(circle at 15% 20%, rgba(245,197,24,0.18) 0%, transparent 40%),
                radial-gradient(circle at 85% 80%, rgba(0,51,141,0.20) 0%, transparent 40%);
            pointer-events: none;
        }
        .hero::after {
            content: ''; position: absolute; inset: 0;
            background-image: radial-gradient(rgba(255,255,255,0.06) 1px, transparent 1px);
            background-size: 28px 28px; pointer-events: none;
        }
        .hero-inner { position: relative; z-index: 1; max-width: 1200px; margin: 0 auto; width: 100%; }
        .nav-bar {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 60px;
        }
        .brand { display: flex; align-items: center; gap: 14px; }
        .brand img.brand-escudo {
            width: 50px; height: 50px; object-fit: contain;
            background: #fff;
            border-radius: 50%;
            padding: 4px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
        }
        .brand-name { font-size: 1.3rem; font-weight: 800; letter-spacing: 0.5px; }
        .brand-sub { font-size: 0.74rem; opacity: 0.85; }
        .nav-actions { display: flex; gap: 12px; align-items: center; }
        .btn-ghost {
            background: rgba(255,255,255,0.12); color: #fff; border: 1px solid rgba(255,255,255,0.22);
            padding: 10px 22px; border-radius: 999px; font-size: 0.92rem; font-weight: 500;
            text-decoration: none; transition: all 0.2s;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.22); color: #fff; }
        .btn-solid {
            background: #fff; color: var(--cin-primary); border: none;
            padding: 11px 24px; border-radius: 999px; font-size: 0.95rem; font-weight: 600;
            text-decoration: none; transition: all 0.2s; box-shadow: 0 6px 16px rgba(0,0,0,0.18);
        }
        .btn-solid:hover { transform: translateY(-1px); color: var(--cin-primary-dark); }
        .hero-grid {
            display: grid; grid-template-columns: 1.2fr 1fr; gap: 60px; align-items: center;
        }
        .hero-escudo-big {
            width: 220px; height: 220px;
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.22);
            border-radius: 50%; padding: 24px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 32px;
            box-shadow: 0 14px 36px rgba(0,0,0,0.20);
        }
        .hero-escudo-big img {
            width: 100%; height: 100%; object-fit: contain;
            background: #fff;
            border-radius: 50%;
            padding: 12px;
        }
        .hero-title {
            font-size: 3rem; font-weight: 800; line-height: 1.1; letter-spacing: -1px;
            margin-bottom: 22px;
        }
        .hero-title .accent { color: var(--cin-gold); }
        .hero-desc { font-size: 1.1rem; opacity: 0.95; margin-bottom: 30px; max-width: 540px; }
        .hero-cta { display: flex; gap: 14px; flex-wrap: wrap; }
        .hero-card {
            background: rgba(255,255,255,0.10); backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 18px; padding: 28px;
            box-shadow: 0 12px 32px rgba(0,0,0,0.20);
        }
        .hero-card h3 { font-size: 1.05rem; margin-bottom: 16px; font-weight: 600; opacity: 0.92; }
        .stat-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
        .stat {
            background: rgba(255,255,255,0.12); border-radius: 12px; padding: 16px;
            border: 1px solid rgba(255,255,255,0.15);
        }
        .stat .num { font-size: 1.6rem; font-weight: 800; color: var(--cin-gold); }
        .stat .lbl { font-size: 0.82rem; opacity: 0.85; }

        .features { padding: 100px 24px; }
        .features-inner { max-width: 1200px; margin: 0 auto; }
        .section-head { text-align: center; margin-bottom: 60px; }
        .section-head .eyebrow {
            display: inline-block; color: var(--cin-primary); font-weight: 600;
            font-size: 0.88rem; letter-spacing: 1px; text-transform: uppercase;
            background: var(--cin-primary-soft); padding: 5px 14px; border-radius: 999px;
            margin-bottom: 14px;
        }
        .section-head h2 { font-size: 2.4rem; font-weight: 800; color: var(--cin-text); margin-bottom: 12px; }
        .section-head p { color: var(--cin-muted); font-size: 1.05rem; max-width: 640px; margin: 0 auto; }
        .features-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;
        }
        .feat-card {
            background: var(--cin-card); border: 1px solid var(--cin-border);
            border-radius: 16px; padding: 30px; transition: all 0.25s;
        }
        .feat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 36px rgba(200,16,46,0.10);
            border-color: rgba(200,16,46,0.30);
        }
        .feat-icon {
            width: 54px; height: 54px; border-radius: 14px;
            background: linear-gradient(135deg, var(--cin-primary-soft) 0%, rgba(245,197,24,0.18) 100%);
            color: var(--cin-primary);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; margin-bottom: 18px;
        }
        .feat-card h3 { font-size: 1.15rem; font-weight: 700; margin-bottom: 8px; color: var(--cin-text); }
        .feat-card p { color: var(--cin-muted); font-size: 0.93rem; }

        .cta {
            padding: 80px 24px; text-align: center;
            background: linear-gradient(135deg, var(--cin-primary-dark) 0%, var(--cin-primary) 100%);
            color: #fff;
        }
        .cta-inner { max-width: 720px; margin: 0 auto; }
        .cta h2 { font-size: 2.2rem; font-weight: 800; margin-bottom: 14px; }
        .cta p { opacity: 0.92; font-size: 1.05rem; margin-bottom: 28px; }
        .btn-cta {
            display: inline-block; background: #fff; color: var(--cin-primary);
            padding: 14px 32px; border-radius: 999px; font-size: 1rem; font-weight: 700;
            text-decoration: none; transition: all 0.2s; box-shadow: 0 10px 24px rgba(0,0,0,0.18);
        }
        .btn-cta:hover { transform: translateY(-2px); color: var(--cin-primary-dark); }

        footer {
            padding: 36px 24px; text-align: center; color: var(--cin-muted);
            font-size: 0.85rem; background: var(--cin-cream);
            border-top: 1px solid var(--cin-border);
        }
        footer strong { color: var(--cin-primary); }

        @media (max-width: 900px) {
            .hero-grid { grid-template-columns: 1fr; gap: 32px; }
            .hero-title { font-size: 2.2rem; }
            .nav-bar { margin-bottom: 48px; }
            .hero-escudo-big { width: 160px; height: 160px; }
        }
    </style>
</head>
<body>
    <section class="hero">
        <div class="hero-inner">
            <nav class="nav-bar">
                <div class="brand">
                    <img src="assets/img/escudo.jpg" alt="Escudo" class="brand-escudo" onerror="this.style.display='none'">
                    <div>
                        <div class="brand-name">CIN</div>
                        <div class="brand-sub">Colegio Integral del Norte</div>
                    </div>
                </div>
                <div class="nav-actions">
                    <a href="#features" class="btn-ghost">Características</a>
                    <a href="login.php" class="btn-solid">Iniciar Sesión</a>
                </div>
            </nav>
            <div class="hero-grid">
                <div>
                    <div class="hero-escudo-big">
                        <img src="assets/img/escudo.jpg" alt="Escudo CIN" onerror="this.parentElement.style.display='none'">
                    </div>
                    <h1 class="hero-title">Coordinación educativa <span class="accent">moderna</span>, inclusiva y ordenada</h1>
                    <p class="hero-desc">Plataforma integral para la planeación pedagógica, gestión de inclusión con PIAR, citaciones a padres de familia y acompañamiento docente — alineada con los lineamientos del Ministerio de Educación Nacional de Colombia.</p>
                    <div class="hero-cta">
                        <a href="login.php" class="btn-solid"><i class="fas fa-sign-in-alt me-2"></i>Acceder al sistema</a>
                        <a href="#features" class="btn-ghost">Conocer más</a>
                    </div>
                </div>
                <div class="hero-card">
                    <h3><i class="fas fa-chart-line me-2"></i>Estado institucional</h3>
                    <div class="stat-row">
                        <div class="stat">
                            <div class="num">5</div>
                            <div class="lbl">Roles de usuario</div>
                        </div>
                        <div class="stat">
                            <div class="num">8</div>
                            <div class="lbl">Módulos principales</div>
                        </div>
                        <div class="stat">
                            <div class="num">100%</div>
                            <div class="lbl">Alineado al MEN</div>
                        </div>
                        <div class="stat">
                            <div class="num">24/7</div>
                            <div class="lbl">Disponible</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="features" id="features">
        <div class="features-inner">
            <div class="section-head">
                <span class="eyebrow">Plataforma integral</span>
                <h2>Todo lo que la coordinación educativa necesita</h2>
                <p>Una sola herramienta para planeación, inclusión, acompañamiento, citaciones y evaluación con ExamView.</p>
            </div>
            <div class="features-grid">
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-calendar-check"></i></div>
                    <h3>Parcelador Docente</h3>
                    <p>Planeación por docente, área, grado, asignatura y período. Con estados de entrega, observaciones de coordinación e historial completo.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-users-cog"></i></div>
                    <h3>Citaciones a Padres</h3>
                    <p>Citaciones por motivos académicos, disciplinarios o convivenciales. Actas de compromisos, seguimiento y alertas de pendientes.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-people-arrows"></i></div>
                    <h3>Planes de Mejoramiento</h3>
                    <p>Identificación de dificultades por estudiante, área o competencia. Actividades, responsables, plazos y evidencias — sin manejo de notas.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-clipboard-check"></i></div>
                    <h3>Actas de Visita y Acompañamiento</h3>
                    <p>Registro de visitas a clases y revisión de planeaciones. Fortalezas, oportunidades de mejora, compromisos y seguimiento histórico.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-tachometer-alt"></i></div>
                    <h3>Panel de Coordinación</h3>
                    <p>Visión consolidada de docentes al día, parceladores pendientes, citaciones sin atender y compromisos vencidos. Exportable a Excel y PDF.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-universal-access"></i></div>
                    <h3>Inclusión y PIAR</h3>
                    <p>Formularios de los Anexos 1, 2 y 3 del Decreto 1421 de 2017. Ajustes razonables, compromisos con la familia y seguimiento.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-vault"></i></div>
                    <h3>ExamView</h3>
                    <p>Banco institucional de preguntas, exámenes en línea, en red local y en papel con escáner de marcas. Analítica por competencia.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-icon"><i class="fas fa-user-graduate"></i></div>
                    <h3>Gestión de Estudiantes</h3>
                    <p>Crear estudiante con su acudiente y generar automáticamente el usuario con rol estudiante. Listados por sede, grado o curso.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="cta-inner">
            <h2>¿Listo para acceder?</h2>
            <p>Ingresa con tus credenciales institucionales para comenzar a usar la plataforma.</p>
            <a href="login.php" class="btn-cta"><i class="fas fa-sign-in-alt me-2"></i>Ir al inicio de sesión</a>
        </div>
    </section>

    <footer>
        <img src="assets/img/escudo.jpg" alt="Escudo" style="width:40px;height:40px;vertical-align:middle;margin-right:10px;background:#fff;border-radius:50%;padding:3px;" onerror="this.style.display='none'">
        <strong>Colegio Integral del Norte</strong> · Sistema Integral de Coordinación Educativa · <?php echo date('Y'); ?><br>
        Compatible con los lineamientos del Ministerio de Educación Nacional de Colombia.
    </footer>
</body>
</html>
