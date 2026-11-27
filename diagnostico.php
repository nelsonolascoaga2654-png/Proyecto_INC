<?php
// Script de diagnóstico - muestra errores reales
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php_errors.log');

// Crear carpeta logs si no existe
if (!file_exists(__DIR__ . '/logs')) {
    @mkdir(__DIR__ . '/logs', 0755, true);
}

echo "<h1>Diagnóstico CIN</h1>";
echo "<h2>1. PHP Info básica</h2>";
echo "<ul>";
echo "<li>Versión PHP: " . PHP_VERSION . "</li>";
echo "<li>Sistema operativo: " . PHP_OS . "</li>";
echo "<li>Servidor: " . php_sapi_name() . "</li>";
echo "<li>Memory limit: " . ini_get('memory_limit') . "</li>";
echo "<li>Max execution time: " . ini_get('max_execution_time') . "</li>";
echo "<li>Display errors: " . ini_get('display_errors') . "</li>";
echo "<li>Error log: " . ini_get('error_log') . "</li>";
echo "<li> Carpeta actual: " . __DIR__ . "</li>";
echo "</ul>";

echo "<h2>2. Extensiones requeridas</h2>";
$required = ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'session', 'fileinfo'];
echo "<ul>";
foreach ($required as $ext) {
    $status = extension_loaded($ext) ? '✅' : '❌';
    echo "<li>$ext: $status</li>";
}
echo "</ul>";

echo "<h2>3. Variables de entorno (.env)</h2>";
echo "<ul>";
if (file_exists(__DIR__ . '/.env')) {
    echo "<li>.env existe: ✅</li>";
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, 'PASS') !== false) {
            $parts = explode('=', $line, 2);
            echo "<li>" . htmlspecialchars($parts[0]) . " = ********</li>";
        } else {
            echo "<li>" . htmlspecialchars($line) . "</li>";
        }
    }
} else {
    echo "<li>.env NO existe: ❌ (copia .env.example a .env y configura los datos de tu BD)</li>";
}
echo "</ul>";

echo "<h2>4. Conexión a Base de Datos</h2>";
try {
    if (!class_exists('Database')) {
        require_once __DIR__ . '/config/database.php';
    }
    $database = Database::getInstance();
    $db = $database->getConnection();
    echo "<p style='color:green;'>✅ Conexión a BD exitosa</p>";

    // Listar algunas tablas
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Tablas en la BD (" . count($tables) . " total):</p>";
    echo "<ul>";
    foreach ($tables as $t) {
        echo "<li>" . htmlspecialchars($t) . "</li>";
    }
    echo "</ul>";

    // Verificar tablas PIAR
    echo "<h2>5. Verificación de tablas PIAR</h2>";
    $piar_tables = ['piar_principal', 'piar_anexo1', 'piar_anexo2', 'piar_anexo3', 'piar_seguimiento', 'piar_docentes', 'piar_firmas'];
    echo "<ul>";
    foreach ($piar_tables as $t) {
        if (in_array($t, $tables)) {
            try {
                $stmt = $db->query("SELECT COUNT(*) as c FROM $t");
                $count = $stmt->fetch(PDO::FETCH_ASSOC)['c'];
                echo "<li>✅ $t ($count registros)</li>";
            } catch (Throwable $e) {
                echo "<li>⚠️ $t existe pero falló al consultar: " . $e->getMessage() . "</li>";
            }
        } else {
            echo "<li>❌ $t NO EXISTE en la BD</li>";
        }
    }
    echo "</ul>";

    // Verificar tablas de coordinación nuevas
    echo "<h2>6. Verificación de tablas nuevas</h2>";
    $new_tables = ['parcelador_doc', 'citaciones_padres', 'actas_compromisos', 'planes_mejoramiento', 'actas_visita'];
    echo "<ul>";
    foreach ($new_tables as $t) {
        if (in_array($t, $tables)) {
            try {
                $stmt = $db->query("SELECT COUNT(*) as c FROM $t");
                $count = $stmt->fetch(PDO::FETCH_ASSOC)['c'];
                echo "<li>✅ $t ($count registros)</li>";
            } catch (Throwable $e) {
                echo "<li>⚠️ $t existe pero falló: " . $e->getMessage() . "</li>";
            }
        } else {
            echo "<li>❌ $t NO EXISTE - reimporta cin.sql</li>";
        }
    }
    echo "</ul>";

    // Verificar tabla 'auditoria' (referenciada en log_action)
    echo "<h2>7. Tabla 'auditoria' (referenciada por log_action)</h2>";
    if (in_array('auditoria', $tables)) {
        echo "<p style='color:green;'>✅ Tabla 'auditoria' existe</p>";
    } else {
        echo "<p style='color:red;'>❌ Tabla 'auditoria' NO existe - pero log_action tiene try/catch así que no debería romper páginas. Aun así créala así:</p>";
        echo "<pre>CREATE TABLE auditoria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  accion VARCHAR(100) NOT NULL,
  detalles TEXT NULL,
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);</pre>";
    }
} catch (Throwable $e) {
    echo "<p style='color:red;'>❌ Error de conexión: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Posibles causas:</strong></p>";
    echo "<ul>";
    echo "<li>La BD 'cin' no existe - impórtala desde phpMyAdmin cargando cin.sql</li>";
    echo "<li>Las credenciales en .env son incorrectas</li>";
    echo "<li>MySQL no está corriendo</li>";
    echo "</ul>";
}

echo "<h2>8. Test de carga de archivos críticos</h2>";
$critical_files = [
    'bootstrap.php' => 'Inicialización',
    'config/database.php' => 'Clase Database',
    'admin/psicologia/piar/gestion_piar.php' => 'Gestión PIAR (principal)',
    'admin/psicologia/piar/piar_anexo1.php' => 'Anexo 1',
    'admin/psicologia/piar/seguimiento.php' => 'Seguimiento',
    'psicologo/piar_listar.php' => 'Lista PIAR psicólogo',
    'docente/piar/listar.php' => 'Lista PIAR docente',
];
echo "<ul>";
foreach ($critical_files as $f => $desc) {
    if (file_exists(__DIR__ . '/' . $f)) {
        $size = filesize(__DIR__ . '/' . $f);
        echo "<li>✅ $f ($desc) - $size bytes</li>";
    } else {
        echo "<li>❌ $f NO existe ($desc)</li>";
    }
}
echo "</ul>";

echo "<h2>9. Sintaxis PHP de archivos críticos</h2>";
echo "<p>Para verificar sintaxis PHP correctamente, ejecuta en consola (CMD de Windows):</p>";
echo "<pre>cd C:\\xampp\\htdocs\\cin
php -l bootstrap.php
php -l admin/psicologia/piar/gestion_piar.php
php -l admin/psicologia/piar/piar_anexo1.php
php -l admin/psicologia/piar/seguimiento.php
php -l psicologo/piar_listar.php
php -l docente/piar/listar.php</pre>";
echo "<p>Si te dice \"No Parse errors detected\" está bien. Si te muestra un error, ese es el problema.</p>";

echo "<h2>9b. Verificación de handler global de errores en bootstrap.php</h2>";
$bs_content = file_get_contents(__DIR__ . '/bootstrap.php');
if (strpos($bs_content, 'cin_fatal_handler') !== false && strpos($bs_content, 'register_shutdown_function') !== false) {
    echo "<p style='color:green;'>✅ bootstrap.php tiene el handler global de errores (debería mostrar errores detallados en vez de 500 genérico)</p>";
} else {
    echo "<p style='color:red;'>❌ bootstrap.php NO tiene el handler global. Reemplaza bootstrap.php con la versión nueva del ZIP.</p>";
}

echo "<h2>10. Últimos errores registrados</h2>";
$log_file = __DIR__ . '/logs/php_errors.log';
if (file_exists($log_file)) {
    $lines = file($log_file);
    $last = array_slice($lines, -30);
    echo "<pre style='background:#f4f4f4; padding:12px; overflow-x:auto; font-size:11px;'>";
    foreach ($last as $line) {
        echo htmlspecialchars($line);
    }
    echo "</pre>";
} else {
    echo "<p>No hay archivo de log aún. Si hubo errores 500, deberían aparecer aquí después de recargar las páginas con error.</p>";
}

echo "<h2>📋 Cómo usar este diagnóstico</h2>";
echo "<ol>";
echo "<li>Abre este archivo en el navegador: <code>http://localhost/cin/diagnostico.php</code></li>";
echo "<li>Revisa cada sección. Cualquier ❌ indica un problema.</li>";
echo "<li>Si la sección 7 muestra que falta la tabla 'auditoria', créala con el SQL mostrado.</li>";
echo "<li>Si la sección 4 falla, no hay conexión a BD - revisa .env y que MySQL esté corriendo.</li>";
echo "<li>Si la sección 5 muestra tablas PIAR faltantes, reimporta cin.sql.</li>";
echo "<li>Si la sección 10 muestra errores, compártelos.</li>";
echo "</ol>";
?>
