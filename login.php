<?php
require_once 'bootstrap.php';
require_once 'config/database.php';

// Redirigir si ya está logueado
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
    header('Location: ' . ($dashboardMap[$role] ?? 'index.php'));
    exit();
}

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $mensaje = 'Solicitud inválida. Por favor recargue la página e intente nuevamente.';
    } else {
        $usuario = cleanInput($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';
        $rol_seleccionado = cleanInput($_POST['rol'] ?? '');

        if (empty($usuario) || empty($password) || empty($rol_seleccionado)) {
            $mensaje = 'Todos los campos son obligatorios.';
        } else {
            if (!check_login_attempts($usuario)) {
                $mensaje = 'Demasiados intentos fallidos. Por favor espere ' . (($_ENV['LOGIN_ATTEMPT_TIMEOUT'] ?? 900) / 60) . ' minutos.';
            } else {
                try {
                    $database = Database::getInstance();
                    $db = $database->getConnection();

                    $sql = "SELECT u.*, r.nombre as rol_nombre
                            FROM usuarios u
                            JOIN rol r ON u.rol_id = r.id
                            WHERE u.usuario = :usuario AND u.status = 'Activo'";

                    $stmt = $db->prepare($sql);
                    $stmt->execute([':usuario' => $usuario]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, $user['password'])) {
                        $user_rol = strtolower($user['rol_nombre']);
                        $selected_rol = strtolower($rol_seleccionado);

                        if ($selected_rol === 'psicologo' && ($user_rol === 'psicologo' || $user_rol === 'psicólogo')) {
                            $rol_coincide = true;
                        } else {
                            $rol_coincide = ($user_rol === $selected_rol);
                        }

                        if ($rol_coincide) {
                            reset_login_attempts();
                            session_regenerate_id(true);

                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['nombre'] . ' ' . ($user['apellido'] ?? '');
                            $_SESSION['user_role'] = $user['rol_nombre'];
                            if (!empty($user['estudiante_id'])) {
                                $_SESSION['estudiante_id'] = (int)$user['estudiante_id'];
                            }

                            $updateSql = "UPDATE usuarios SET last_login = NOW() WHERE id = :id";
                            $updateStmt = $db->prepare($updateSql);
                            $updateStmt->execute([':id' => $user['id']]);

                            $ip_addr = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                            $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
                            log_action($user['id'], 'Inicio de sesión', "Login exitoso desde IP: {$ip_addr} | UA: {$user_agent}");

                            $role = strtolower($user['rol_nombre']);
                            $dashboardMap = [
                                'admin' => 'admin_dashboard.php',
                                'docente' => 'docente_dashboard.php',
                                'psicologo' => 'psicologo_dashboard.php',
                                'psicólogo' => 'psicologo_dashboard.php',
                                'coordinador' => 'coordinador_dashboard.php',
                                'estudiante' => 'estudiante_dashboard.php'
                            ];
                            header('Location: ' . ($dashboardMap[$role] ?? 'index.php'));
                            exit;
                        } else {
                            register_failed_attempt();
                            $mensaje = 'El rol seleccionado no coincide con el usuario.';
                        }
                    } else {
                        register_failed_attempt();
                        $mensaje = 'Usuario o contraseña incorrectos.';
                    }
                } catch (Exception $e) {
                    error_log("Error en login: " . $e->getMessage());
                    $mensaje = 'Error interno. Intente más tarde.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars(cin_asset_url('/favicon.ico')); ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo htmlspecialchars(cin_asset_url('/assets/img/cin-favicon.png')); ?>">
    <title>CIN · Iniciar Sesión</title>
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
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', Tahoma, sans-serif;
            background: var(--cin-bg);
            display: flex; align-items: center; justify-content: center;
            padding: 24px;
            position: relative; overflow-x: hidden;
        }
        /* Patrón decorativo de fondo */
        body::before {
            content: ''; position: fixed; inset: 0;
            background:
                radial-gradient(circle at 12% 18%, rgba(200,16,46,0.05) 0%, transparent 35%),
                radial-gradient(circle at 88% 82%, rgba(0,51,141,0.06) 0%, transparent 35%),
                radial-gradient(circle at 50% 50%, rgba(245,197,24,0.04) 0%, transparent 50%);
            pointer-events: none; z-index: 0;
        }
        .login-wrap {
            position: relative; z-index: 1;
            display: grid; grid-template-columns: 1.05fr 1fr;
            background: var(--cin-card);
            border-radius: 24px; overflow: hidden;
            box-shadow: 0 30px 60px -20px rgba(0,0,0,0.18), 0 8px 24px rgba(200,16,46,0.06);
            max-width: 980px; width: 100%; min-height: 580px;
            border: 1px solid rgba(0,0,0,0.04);
        }
        /* Panel izquierdo - branding */
        .brand-panel {
            background: linear-gradient(135deg, var(--cin-primary) 0%, var(--cin-primary-dark) 100%);
            color: #fff; padding: 48px 40px;
            display: flex; flex-direction: column; justify-content: space-between;
            position: relative; overflow: hidden;
        }
        .brand-panel::before {
            content: ''; position: absolute;
            top: -60px; right: -60px;
            width: 240px; height: 240px;
            background: radial-gradient(circle, var(--cin-gold) 0%, transparent 70%);
            opacity: 0.18; border-radius: 50%;
        }
        .brand-panel::after {
            content: ''; position: absolute;
            bottom: -80px; left: -40px;
            width: 200px; height: 200px;
            background: radial-gradient(circle, #fff 0%, transparent 70%);
            opacity: 0.08; border-radius: 50%;
        }
        .escudo-wrap {
            text-align: center;
            position: relative; z-index: 1;
            margin-bottom: 22px;
        }
        .escudo-wrap img {
            width: 140px; height: 140px; object-fit: contain;
            background: #fff;
            border-radius: 50%;
            padding: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.18);
            border: 3px solid rgba(255,255,255,0.4);
        }
        .escudo-wrap .institution-name {
            margin-top: 14px;
            font-size: 1.1rem; font-weight: 700;
            letter-spacing: 0.5px;
        }
        .escudo-wrap .institution-tag {
            font-size: 0.82rem; opacity: 0.9; margin-top: 4px;
        }
        .brand-hero { position: relative; z-index: 1; }
        .brand-hero h1 {
            font-size: 2rem; font-weight: 800; line-height: 1.15;
            margin: 0 0 14px; letter-spacing: -0.5px;
        }
        .brand-hero p {
            font-size: 0.98rem; line-height: 1.55;
            opacity: 0.92; margin: 0 0 22px; max-width: 360px;
        }
        .brand-badges {
            display: flex; gap: 8px; flex-wrap: wrap;
            position: relative; z-index: 1;
        }
        .brand-badge {
            background: rgba(255,255,255,0.16);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.22);
            border-radius: 999px;
            padding: 7px 14px; font-size: 0.76rem; font-weight: 500;
        }
        .brand-footer {
            position: relative; z-index: 1;
            font-size: 0.76rem; opacity: 0.8;
        }
        /* Panel derecho - formulario */
        .form-panel {
            padding: 56px 56px; display: flex; flex-direction: column; justify-content: center;
        }
        .form-panel h2 {
            font-size: 1.7rem; font-weight: 700; color: var(--cin-text);
            margin: 0 0 6px; letter-spacing: -0.3px;
        }
        .form-panel .sub {
            color: var(--cin-muted); font-size: 0.95rem; margin: 0 0 28px;
        }
        .form-label {
            font-size: 0.85rem; font-weight: 500; color: var(--cin-text);
            margin-bottom: 6px;
        }
        .input-group { margin-bottom: 18px; }
        .input-group-text {
            background: var(--cin-cream); border: 1px solid var(--cin-border);
            border-right: none; color: var(--cin-muted); border-radius: 10px 0 0 10px;
            padding: 0 14px;
        }
        .form-control, .form-select {
            border: 1px solid var(--cin-border); border-left: none;
            border-radius: 0 10px 10px 0; padding: 12px 14px;
            font-size: 0.95rem; height: 44px; color: var(--cin-text);
            background-color: #fff; transition: all 0.18s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--cin-primary); box-shadow: 0 0 0 3px var(--cin-primary-soft);
            outline: none;
        }
        .form-select { border-left: 1px solid var(--cin-border); border-radius: 10px; }
        .btn-login {
            background: linear-gradient(135deg, var(--cin-primary) 0%, var(--cin-primary-dark) 100%);
            color: #fff; border: none; border-radius: 10px;
            padding: 14px 24px; font-size: 1rem; font-weight: 600;
            cursor: pointer; transition: all 0.2s ease;
            box-shadow: 0 8px 20px rgba(200,16,46,0.22);
            margin-top: 8px;
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 26px rgba(200,16,46,0.32);
            background: linear-gradient(135deg, var(--cin-primary-dark) 0%, var(--cin-primary) 100%);
        }
        .alert {
            border-radius: 10px; border: 1px solid var(--cin-border);
            background: #FFF5F5; border-left: 3px solid var(--cin-primary);
            padding: 12px 14px; font-size: 0.88rem; margin-bottom: 18px;
            color: var(--cin-primary-dark);
        }
        .login-foot {
            margin-top: 26px; padding-top: 18px;
            border-top: 1px solid var(--cin-border);
            font-size: 0.8rem; color: var(--cin-muted); text-align: center;
        }
        .login-foot a { color: var(--cin-primary); text-decoration: none; font-weight: 500; }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .login-wrap { animation: fadeInUp 0.55s ease-out; }

        @media (max-width: 900px) {
            .login-wrap { grid-template-columns: 1fr; max-width: 460px; }
            .brand-panel { padding: 36px 28px; }
            .brand-hero h1 { font-size: 1.6rem; }
            .escudo-wrap img { width: 100px; height: 100px; }
            .form-panel { padding: 36px 28px; }
        }
    </style>
</head>
<body>
    <div class="login-wrap">
        <!-- Panel branding con escudo -->
        <div class="brand-panel">
            <div class="escudo-wrap">
                <img src="assets/img/escudo.jpg" alt="Escudo Colegio Integral del Norte" onerror="this.style.display='none'">
                <div class="institution-name">COLEGIO INTEGRAL DEL NORTE</div>
                <div class="institution-tag">Educación con calidad humana</div>
            </div>
            <div class="brand-hero">
                <h1>Sistema Integral de Coordinación Educativa</h1>
                <p>Planeación pedagógica, inclusión, citaciones a padres y acompañamiento docente — en una sola plataforma.</p>
                <div class="brand-badges">
                    <span class="brand-badge"><i class="fas fa-graduation-cap me-1"></i> Planeación Pedagógica</span>
                    <span class="brand-badge"><i class="fas fa-users me-1"></i> Inclusión PIAR</span>
                    <span class="brand-badge"><i class="fas fa-clipboard-check me-1"></i> Coordinación</span>
                    <span class="brand-badge"><i class="fas fa-vault me-1"></i> ExamView</span>
                </div>
            </div>
            <div class="brand-footer">
                Compatible con los lineamientos del Ministerio de Educación Nacional de Colombia.
            </div>
        </div>
        <!-- Panel formulario -->
        <div class="form-panel">
            <h2>Bienvenido</h2>
            <p class="sub">Ingresa tus credenciales para acceder al sistema.</p>

            <?php if ($mensaje): ?>
                <div class="alert"><?php echo htmlspecialchars($mensaje); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <div class="form-label">Usuario</div>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="usuario" name="usuario" required autocomplete="username">
                </div>
                <div class="form-label">Contraseña</div>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                </div>
                <div class="form-label">Rol</div>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user-tag"></i></span>
                    <select class="form-select" id="rol" name="rol" required>
                        <option value="">Seleccione su rol...</option>
                        <option value="Admin">Administrador</option>
                        <option value="Coordinador">Coordinador</option>
                        <option value="Docente">Docente</option>
                        <option value="Psicologo">Psicólogo</option>
                        <option value="Estudiante">Estudiante</option>
                    </select>
                </div>
                <button type="submit" class="btn-login w-100">
                    <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                </button>
            </form>
            <div class="login-foot">
                <strong>CIN</strong> · <?php echo date('Y'); ?> · Acceso restringido a personal autorizado.
            </div>
        </div>
    </div>
</body>
</html>
