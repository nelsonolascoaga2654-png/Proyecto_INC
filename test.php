<?php
// Archivo de prueba minimal - NO requiere sesión, NO requiere BD
// Solo verifica que PHP está funcionando
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Test CIN</title>
<style>
body { font-family: Arial, sans-serif; padding: 40px; background: #faf8f2; }
.ok { color: green; font-weight: bold; }
.fail { color: red; font-weight: bold; }
.box { background: white; padding: 20px; border-radius: 8px; max-width: 800px; margin: 10px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-size: 13px; }
h2 { color: #C8102E; }
</style>
</head>
<body>
<h1>🧪 Test mínimo CIN</h1>

<div class="box">
<h2>1. PHP</h2>
<p class="ok">✅ PHP está funcionando. Versión: <?php echo PHP_VERSION; ?></p>
<p>Si puedes ver esta página, PHP está OK. El problema NO es de PHP en sí.</p>
</div>

<div class="box">
<h2>2. Sesión</h2>
<?php
try {
    session_start();
    echo '<p class="ok">✅ Sesión iniciada correctamente</p>';
    echo '<p>Session ID: ' . session_id() . '</p>';
} catch (Throwable $e) {
    echo '<p class="fail">❌ Error de sesión: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>
</div>

<div class="box">
<h2>3. Sesión actual</h2>
<?php
if (isset($_SESSION['user_id'])) {
    echo '<p class="ok">✅ Estás logueado como: ' . htmlspecialchars($_SESSION['user_name'] ?? 'usuario') . '</p>';
    echo '<p>Rol: ' . htmlspecialchars($_SESSION['user_role'] ?? '?') . '</p>';
    echo '<p>User ID: ' . htmlspecialchars($_SESSION['user_id']) . '</p>';
} else {
    echo '<p class="fail">⚠️ NO estás logueado. Tu cookie de sesión NO existe o NO coincide.</p>';
    echo '<p><strong>Si habías entrado antes con la versión NexusEdu, tu cookie se llama <code>nexusedu_session</code> pero ahora se llama <code>cin_session</code>.</strong></p>';
    echo '<p>Cierra el navegador completamente o borra cookies de localhost, y vuelve a entrar.</p>';
}
?>
</div>

<div class="box">
<h2>4. Cargar bootstrap.php</h2>
<?php
// Como ya se inició sesión arriba, no podemos volver a iniciarla
// pero podemos cargar el resto del bootstrap
try {
    // Cargar variables de entorno manualmente
    if (file_exists(__DIR__ . '/.env')) {
        $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (empty(trim($line)) || strpos(trim($line), '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim(trim($value), '"\'');
        }
        echo '<p class="ok">✅ .env cargado</p>';
    } else {
        echo '<p class="fail">❌ .env NO existe</p>';
    }
} catch (Throwable $e) {
    echo '<p class="fail">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>
</div>

<div class="box">
<h2>5. Conexión a BD</h2>
<?php
try {
    if (!class_exists('Database')) {
        require_once __DIR__ . '/config/database.php';
    }
    $database = Database::getInstance();
    $db = $database->getConnection();
    echo '<p class="ok">✅ BD conectada: ' . htmlspecialchars($_ENV['DB_NAME'] ?? '?') . '</p>';
    $stmt = $db->query("SELECT COUNT(*) as c FROM piar_principal");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['c'];
    echo '<p>PIARs en la BD: ' . $count . '</p>';
} catch (Throwable $e) {
    echo '<p class="fail">❌ Error BD: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>
</div>

<div class="box">
<h2>6. Verificación de versiones de archivos críticos</h2>
<p>Compara estos tamaños con los del ZIP que descargaste:</p>
<table border="1" cellpadding="8" style="border-collapse: collapse;">
<tr><th>Archivo</th><th>Tamaño actual</th><th>Esperado</th></tr>
<?php
$archivos = [
    'bootstrap.php' => 15700,
    'psicologo/piar_listar.php' => 11200,
    'admin/psicologia/piar/piar_anexo1.php' => 27400,
    'admin/psicologia/piar/gestion_piar.php' => 35400,
    'admin/psicologia/piar/seguimiento.php' => 13700,
    'docente/piar/listar.php' => 10100,
    'admin/coordinacion/parcelador_doc.php' => 20500,
    'admin/coordinacion/panel_control.php' => 15600,
];
foreach ($archivos as $f => $esperado) {
    $full = __DIR__ . '/' . $f;
    if (file_exists($full)) {
        $actual = filesize($full);
        $class = ($actual >= $esperado * 0.9 && $actual <= $esperado * 1.1) ? 'ok' : 'fail';
        echo "<tr><td>$f</td><td class='$class'>$actual bytes</td><td>~$esperado bytes</td></tr>";
    } else {
        echo "<tr><td>$f</td><td class='fail'>FALTA</td><td>~$esperado bytes</td></tr>";
    }
}
?>
</table>
<p>Si ves <span class="fail">FAIL</span> en alguno, es porque NO has reemplazado ese archivo con la versión nueva.</p>
</div>

<div class="box">
<h2>7. ¿Tienes sesión activa?</h2>
<p>Si en la sección 3 viste "Estás logueado como..." entonces tu sesión funciona.</p>
<p>Si viste "NO estás logueado", el problema es la cookie. Solución:</p>
<ol>
<li>Cierra TODAS las pestañas del navegador</li>
<li>Abre una ventana en modo incógnito</li>
<li>Ve a <code>http://localhost/cin/login.php</code></li>
<li>Ingresa: usuario <code>admin</code>, contraseña <code>admin123</code>, rol <code>Administrador</code></li>
<li>Intenta navegar a PIAR > Lista PIAR</li>
</ol>
</div>

<div class="box">
<h2>8. Si el error persiste</h2>
<p>Ahora, con el handler global de errores, en lugar de "Internal Server Error" de Apache verás una página HTML con el mensaje exacto. Si SIGUES viendo el error 500 de Apache, significa:</p>
<ul>
<li><strong>Opción A:</strong> No has descomprimido el ZIP nuevo sobre tu carpeta cin/</li>
<li><strong>Opción B:</strong> Hay un error de sintaxis en algún PHP. Revisa el log de Apache en: <code>C:\xampp\apache\logs\error.log</code></li>
<li><strong>Opción C:</strong> Apache está en caché. Reinicia Apache desde el panel de XAMPP</li>
</ul>
<p>Para reiniciar Apache: abre XAMPP Control Panel → click "Stop" en Apache → esperar 5 segundos → click "Start".</p>
</div>

</body>
</html>
