<?php
/**
 * Archivo de inicialización segura para CIN
 * Carga configuraciones, inicia sesión de forma segura y define funciones de seguridad
 */

// Función para cargar variables de entorno
function load_env($file) {
    if (!file_exists($file)) {
        return;
    }

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Ignorar comentarios y líneas vacías
        if (empty(trim($line)) || strpos(trim($line), '#') === 0) {
            continue;
        }

        // Solo procesar líneas que contengan '='
        if (strpos($line, '=') === false) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        // Remover comillas si existen
        $value = trim($value, '"\'');

        // Establecer variable de entorno
        $_ENV[$name] = $value;

        // También establecer en $_SERVER para compatibilidad
        $_SERVER[$name] = $value;
    }
}

// Cargar variables de entorno
load_env(__DIR__ . '/.env');

// ===== MANEJO GLOBAL DE ERRORES (evita HTTP 500 en pantalla blanca) =====
// En PHP 8+ los warnings son más estrictos; este handler captura TODO
function cin_error_handler($severity, $message, $file, $line) {
    // Si es @suppressed, no hacer nada
    if (!(error_reporting() & $severity)) return true;
    // Loguear al archivo
    error_log("PHP [$severity]: $message en $file:$line");
    return true; // No propagar
}
function cin_exception_handler($exception) {
    error_log("Excepción no capturada: " . $exception->getMessage() . "\n" . $exception->getTraceAsString());
    // Mostrar algo amigable en lugar de pantalla blanca
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Error</title>';
    echo '<style>body{font-family:Arial,sans-serif;background:#faf8f2;padding:40px;color:#1a1a1a;}';
    echo '.box{max-width:700px;margin:auto;background:#fff;padding:30px;border-radius:14px;border-left:5px solid #C8102E;box-shadow:0 4px 14px rgba(0,0,0,0.06);}';
    echo 'h1{color:#C8102E;margin-top:0;}pre{background:#f4f4f4;padding:12px;border-radius:8px;overflow-x:auto;}</style></head>';
    echo '<body><div class="box"><h1>⚠ Error en CIN</h1>';
    echo '<p><strong>Mensaje:</strong> ' . htmlspecialchars($exception->getMessage()) . '</p>';
    echo '<p><strong>Archivo:</strong> ' . htmlspecialchars($exception->getFile()) . ' (línea ' . $exception->getLine() . ')</p>';
    echo '<p>Revisa el log: <code>cin/logs/php_errors.log</code></p>';
    echo '<p>Puedes ejecutar <code>http://localhost/cin/diagnostico.php</code> para más información.</p>';
    echo '<p><a href="javascript:history.back()">Volver</a> · <a href="login.php">Ir al login</a></p>';
    echo '</div></body></html>';
    exit(1);
}
function cin_fatal_handler() {
    $last = error_get_last();
    if ($last && ($last['type'] === E_ERROR || $last['type'] === E_PARSE || $last['type'] === E_CORE_ERROR || $last['type'] === E_COMPILE_ERROR)) {
        error_log("FATAL ERROR: " . $last['message'] . " en " . $last['file'] . ":" . $last['line']);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Error Fatal</title>';
        echo '<style>body{font-family:Arial,sans-serif;background:#faf8f2;padding:40px;color:#1a1a1a;}';
        echo '.box{max-width:700px;margin:auto;background:#fff;padding:30px;border-radius:14px;border-left:5px solid #C8102E;}';
        echo 'h1{color:#C8102E;margin-top:0;}pre{background:#f4f4f4;padding:12px;border-radius:8px;overflow-x:auto;}</style></head>';
        echo '<body><div class="box"><h1>⚠ Error Fatal en CIN</h1>';
        echo '<p><strong>Tipo:</strong> ' . htmlspecialchars($last['type']) . '</p>';
        echo '<p><strong>Mensaje:</strong> ' . htmlspecialchars($last['message']) . '</p>';
        echo '<p><strong>Archivo:</strong> ' . htmlspecialchars($last['file']) . ' (línea ' . $last['line'] . ')</p>';
        echo '<p>Revisa el log: <code>cin/logs/php_errors.log</code></p>';
        echo '<p>Puedes ejecutar <a href="diagnostico.php"><code>http://localhost/cin/diagnostico.php</code></a> para diagnóstico completo.</p>';
        echo '</div></body></html>';
        exit(1);
    }
}
set_error_handler('cin_error_handler');
set_exception_handler('cin_exception_handler');
register_shutdown_function('cin_fatal_handler');

// Función para obtener variable de entorno con valor por defecto
function env($key, $default = null) {
    return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
}

// Construir rutas públicas correctas tanto en XAMPP como en un servidor PHP local.
function cin_asset_url($path) {
    $project_root = str_replace('\\', '/', realpath(__DIR__));
    $document_root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $web_base = '';

    if ($document_root && strpos($project_root, $document_root) === 0) {
        $web_base = substr($project_root, strlen($document_root));
    }

    return rtrim($web_base, '/') . '/' . ltrim($path, '/');
}

// ============================================================================
// HEADERS DE SEGURIDAD HTTP (se aplican a todas las respuestas)
// ============================================================================
header('Link: <' . cin_asset_url('/assets/img/cin-favicon.png') . '>; rel="icon"; type="image/png"');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: blob:; font-src 'self' https://cdnjs.cloudflare.com; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'");
// No almacenar páginas en caché (evita back después de logout)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Configuración de errores según entorno
 $app_env = env('APP_ENV', 'development');
if ($app_env === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
}

// Crear directorio de logs si no existe
if (!file_exists(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}

// Configuración segura de sesiones con valores por defecto
ini_set('session.cookie_httponly', filter_var(env('COOKIE_HTTPONLY', 'true'), FILTER_VALIDATE_BOOLEAN));
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', filter_var(env('COOKIE_SECURE', 'false'), FILTER_VALIDATE_BOOLEAN));
ini_set('session.cookie_samesite', env('COOKIE_SAMESITE', 'Strict'));
ini_set('session.gc_maxlifetime', env('SESSION_LIFETIME', '1800'));

// Iniciar sesión de forma segura
function secure_session_start() {
    $session_name = 'cin_session';
    $secure = filter_var(env('COOKIE_SECURE', 'false'), FILTER_VALIDATE_BOOLEAN);
    $httponly = filter_var(env('COOKIE_HTTPONLY', 'true'), FILTER_VALIDATE_BOOLEAN);
    
    // Forzar que las cookies solo usen HTTP
    ini_set('session.use_only_cookies', 1);
    
    // Obtener parámetros de cookie actuales
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params(
        $cookieParams["lifetime"],
        $cookieParams["path"],
        $cookieParams["domain"],
        $secure,
        $httponly
    );
    
    // Establecer nombre de sesión personalizado
    session_name($session_name);
    
    // Iniciar sesión PHP
    session_start();
    
    // Regenerar ID de sesión para evitar fijación de sesión
    if (!isset($_SESSION['initialized'])) {
        session_regenerate_id(true);
        $_SESSION['initialized'] = true;
    }
}

// Función para verificar sesión activa
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Función para verificar tiempo de actividad
function check_session_timeout() {
    $timeout_duration = env('SESSION_LIFETIME', '1800');
    
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout_duration)) {
        secure_logout();
        header("Location: login.php?timeout=1");
        exit;
    }
    
    $_SESSION['last_activity'] = time();
}

// Función para cerrar sesión de forma segura
function secure_logout() {
    $_SESSION = array();
    
    // Obtener parámetros de cookie
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
    
    // Destruir sesión
    session_destroy();
}

// Función para verificar rol
function require_role($required_role) {
    if (!isset($_SESSION['user_role'])) {
        header("HTTP/1.0 403 Forbidden");
        include __DIR__ . '/403.php';
        exit;
    }
    
    $user_role = strtolower($_SESSION['user_role']);
    $required_role = strtolower($required_role);
    
    // Manejar variaciones del rol psicólogo
    if ($required_role === 'psicologo' && ($user_role === 'psicologo' || $user_role === 'psicólogo')) {
        return true;
    }
    
    if ($user_role !== $required_role) {
        header("HTTP/1.0 403 Forbidden");
        include __DIR__ . '/403.php';
        exit;
    }
    
    return true;
}

// Función para verificar intentos de login
function check_login_attempts($username) {
    $max_attempts = env('MAX_LOGIN_ATTEMPTS', '5');
    $timeout = env('LOGIN_ATTEMPT_TIMEOUT', '900');

    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_login_attempt'] = 0;
        $_SESSION['locked_until'] = 0;
    }

    // Verificar si la cuenta está bloqueada
    if (time() < $_SESSION['locked_until']) {
        return false;
    }

    // Resetear intentos si ha pasado el tiempo de bloqueo
    if (time() - $_SESSION['last_login_attempt'] > $timeout) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['locked_until'] = 0;
    }

    return true;
}

// Función para registrar un intento fallido (debe llamarse cuando la contraseña es incorrecta)
function register_failed_attempt() {
    $max_attempts = env('MAX_LOGIN_ATTEMPTS', '5');
    $timeout = env('LOGIN_ATTEMPT_TIMEOUT', '900');

    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
    }

    $_SESSION['login_attempts']++;
    $_SESSION['last_login_attempt'] = time();

    // Bloquear si se alcanzó el máximo de intentos
    if ($_SESSION['login_attempts'] >= $max_attempts) {
        $_SESSION['locked_until'] = time() + $timeout;
    }
}

// Función para resetear intentos de login
function reset_login_attempts() {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_login_attempt'] = 0;
    $_SESSION['locked_until'] = 0;
}

// Función para sanitizar entrada
function cleanInput($data) {
    if (is_array($data)) {
        return array_map('cleanInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Alias corto para escapar salida HTML (anti-XSS)
function e($data) {
    if (is_array($data)) {
        return array_map('e', $data);
    }
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// Función para validar email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Función para validar entero de forma segura
function int_input($value, $default = 0) {
    $val = filter_var($value, FILTER_VALIDATE_INT);
    return ($val === false ? $default : $val);
}

// Función para requerir autenticación (debe llamarse al inicio de cada página protegida)
function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// Función para verificar si el usuario actual tiene uno de los roles dados
function has_role(...$roles) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    $user_role = strtolower($_SESSION['user_role']);
    foreach ($roles as $r) {
        $r = strtolower($r);
        // Manejar variaciones del rol psicólogo (con/sin tilde)
        if ($r === 'psicologo' && ($user_role === 'psicologo' || $user_role === 'psicólogo')) {
            return true;
        }
        if ($user_role === $r) {
            return true;
        }
    }
    return false;
}

// Función para generar token CSRF
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

// Función para verificar token CSRF
function verify_csrf_token($token) {
    $max_age = env('CSRF_TOKEN_LIFETIME', '3600');
    
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    
    if ($token !== $_SESSION['csrf_token']) {
        return false;
    }
    
    // Verificar que el token no sea demasiado antiguo
    if (time() - $_SESSION['csrf_token_time'] > $max_age) {
        unset($_SESSION['csrf_token']);
        unset($_SESSION['csrf_token_time']);
        return false;
    }
    
    return true;
}

// Función para generar campo oculto CSRF para formularios
function csrf_field() {
    $token = generate_csrf_token();
    return "<input type='hidden' name='csrf_token' value='{$token}'>";
}

// Función para registrar auditoría
function log_action($user_id, $action, $details = '') {
    try {
        // Cargar la clase Database solo si se necesita
        if (!class_exists('Database')) {
            require_once __DIR__ . '/config/database.php';
        }

        $database = Database::getInstance();
        $db = $database->getConnection();

        // Verificar si la tabla 'auditoria' existe; si no, no hacer nada (silencioso)
        try {
            $stmt = $db->prepare("INSERT INTO auditoria (usuario_id, accion, detalles, fecha) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$user_id, $action, $details]);
        } catch (Throwable $innerE) {
            // La tabla no existe o falló; simplemente loguear y continuar
            error_log("log_action: tabla 'auditoria' no disponible o error: " . $innerE->getMessage());
        }
    } catch (Throwable $e) {
        error_log("Error al registrar auditoría: " . $e->getMessage());
    }
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    secure_session_start();

    // Verificar tiempo de actividad si el usuario está logueado
    if (is_logged_in()) {
        check_session_timeout();
    }
}

// Cargar siempre la clase Database para que esté disponible en todas las páginas
require_once __DIR__ . '/config/database.php';
?>