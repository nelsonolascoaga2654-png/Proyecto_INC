<?php
// Cargar bootstrap y BD
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

// Verificar autenticación
if (!is_logged_in()) {
    header('Location: ../../login.php');
    exit();
}

// Solo Estudiante (Admin también puede para pruebas)
if (!has_role('Estudiante', 'Admin')) {
    header('HTTP/1.0 403 Forbidden');
    include __DIR__ . '/../../403.php';
    exit;
}

// CSRF y validación de entrada
$programacion_id = isset($_GET['programacion_id']) ? int_input($_GET['programacion_id']) : 0;
if ($programacion_id <= 0) {
    die('ID de programación inválido.');
}

$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Estudiante');
$estudiante_id = (int)($_SESSION['estudiante_id'] ?? 0);

try {
    $database = Database::getInstance();
    $db = $database->getConnection();

    // Cargar datos del examen
    $stmt = $db->prepare("SELECT p.*, e.titulo, e.descripcion, e.duracion_minutos, e.modalidad,
                                 e.numero_preguntas, e.puntaje_total, e.aleatorio_preguntas,
                                 e.aleatorio_opciones, e.permitir_retroceso, e.mostrar_resultados,
                                 e.codigo_examen, a.nombre as area_nombre, g.nombre as grado_nombre
                          FROM examview_programacion p
                          JOIN examview_examen e ON p.examen_id = e.id
                          LEFT JOIN areas a ON e.area_id = a.id
                          LEFT JOIN grados g ON e.grado_id = g.id
                          WHERE p.id = ? AND p.activo = 1");
    $stmt->execute([$programacion_id]);
    $examen = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$examen) {
        die('El examen no existe o no está disponible.');
    }

    // Verificar modalidad (solo Online y Red Local son tomables desde aquí)
    $modalidad = strtolower($examen['modalidad']);
    if (!in_array($modalidad, ['online', 'red local', 'redlocal'])) {
        die('Este examen no se puede tomar en línea. Modalidad: ' . htmlspecialchars($examen['modalidad']));
    }

    // Verificar si ya hay una sesión en progreso o finalizada
    $stmt = $db->prepare("SELECT * FROM examview_sesion
                          WHERE programacion_id = ? AND estudiante_id = ?
                          ORDER BY id DESC LIMIT 1");
    $stmt->execute([$programacion_id, $estudiante_id]);
    $sesion = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificar intentos previos
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM examview_resultado_examen
                          WHERE examen_id = ? AND estudiante_id = ?");
    $stmt->execute([$examen['examen_id'] ?? $examen['id'], $estudiante_id]);
    $intentos_previos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

} catch (Exception $e) {
    error_log("Error tomar_examen: " . $e->getMessage());
    die('Error al cargar el examen. Por favor intenta más tarde.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($examen['titulo']); ?> - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --menu-color: rgba(247, 12, 25, 0.78);
            --menu-color-solid: rgba(247, 12, 25, 1);
            --crema-nacar: #FFFEF7;
            --blanco-puro: #FFFFFF;
        }
        body { background: var(--crema-nacar); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; min-height: 100vh; }
        .top-nav { background: var(--menu-color-solid); color: white; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; }
        .top-nav .brand { display: flex; align-items: center; gap: 12px; font-weight: 700; font-size: 1.2rem; }
        .top-nav a { color: white; text-decoration: none; }
        .container-main { max-width: 900px; margin: 24px auto; padding: 0 20px; }
        .exam-card { background: var(--blanco-puro); border-radius: 14px; padding: 36px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); border: 1px solid rgba(234, 226, 183, 0.3); }
        .exam-card h1 { font-size: 1.7rem; color: #222; margin-bottom: 12px; font-weight: 700; }
        .exam-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 24px; margin: 20px 0; padding: 20px; background: #fafafa; border-radius: 10px; }
        .exam-meta .item .label { font-size: 0.78rem; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; }
        .exam-meta .item .value { font-size: 1rem; font-weight: 600; color: #222; margin-top: 2px; }
        .exam-description { color: #555; line-height: 1.6; margin-bottom: 20px; }
        .rules { background: #fff8e1; border-left: 4px solid #ffc107; padding: 16px 20px; border-radius: 6px; margin: 20px 0; }
        .rules h3 { font-size: 1rem; margin: 0 0 8px; color: #856404; }
        .rules ul { margin: 0; padding-left: 20px; color: #555; }
        .rules li { font-size: 0.9rem; margin-bottom: 4px; }
        .btn-start { background: var(--menu-color-solid); color: white; border: none; padding: 14px 36px; font-size: 1.1rem; font-weight: 600; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
        .btn-start:hover { background: rgba(200, 8, 18, 1); transform: translateY(-2px); box-shadow: 0 8px 16px rgba(247,12,25,0.3); }
        .btn-secondary-custom { background: #6c757d; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; }
        .alert-warning-custom { background: #fff3cd; color: #856404; padding: 14px 18px; border-radius: 8px; margin: 16px 0; }
        footer { text-align: center; padding: 20px; color: #6c757d; font-size: 0.85rem; }
    </style>
</head>
<body>
    <nav class="top-nav">
        <div class="brand"><i class="fas fa-file-signature"></i> <span>Examen - CIN</span></div>
        <a href="../estudiante_dashboard.php"><i class="fas fa-arrow-left me-1"></i>Volver al panel</a>
    </nav>

    <div class="container-main">
        <div class="exam-card">
            <div class="mb-2">
                <span class="badge" style="background: rgba(247,12,25,0.12); color: var(--menu-color-solid); padding: 6px 12px; border-radius: 6px; font-size: 0.78rem;">
                    <?php echo htmlspecialchars(strtoupper($examen['modalidad'])); ?>
                </span>
                <span class="badge" style="background: #e9ecef; color: #495057; padding: 6px 12px; border-radius: 6px; font-size: 0.78rem;">
                    Código: <?php echo htmlspecialchars($examen['codigo_examen']); ?>
                </span>
            </div>

            <h1><?php echo htmlspecialchars($examen['titulo']); ?></h1>

            <div class="exam-description"><?php echo nl2br(htmlspecialchars($examen['descripcion'] ?? '')); ?></div>

            <div class="exam-meta">
                <div class="item"><div class="label">Área</div><div class="value"><?php echo htmlspecialchars($examen['area_nombre'] ?? 'N/A'); ?></div></div>
                <div class="item"><div class="label">Grado</div><div class="value"><?php echo htmlspecialchars($examen['grado_nombre'] ?? 'N/A'); ?></div></div>
                <div class="item"><div class="label">Número de preguntas</div><div class="value"><?php echo (int)$examen['numero_preguntas']; ?></div></div>
                <div class="item"><div class="label">Duración</div><div class="value"><?php echo (int)$examen['duracion_minutos']; ?> minutos</div></div>
                <div class="item"><div class="label">Puntaje total</div><div class="value"><?php echo htmlspecialchars($examen['puntaje_total']); ?> pts</div></div>
                <div class="item"><div class="label">Fecha programada</div><div class="value"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($examen['fecha_programada']))); ?></div></div>
            </div>

            <?php if ($examen['modalidad'] === 'Red Local' || strtolower($examen['modalidad']) === 'red local'): ?>
                <div class="alert-warning-custom">
                    <i class="fas fa-network-wired me-2"></i>
                    Este examen es de <strong>modalidad Red Local</strong>. Debes estar conectado a la red local del colegio (servidor local) para presentarlo. No requiere conexión a Internet.
                </div>
            <?php endif; ?>

            <div class="rules">
                <h3><i class="fas fa-info-circle me-1"></i>Reglas importantes</h3>
                <ul>
                    <li>Una vez iniciado, el cronómetro no se puede pausar.</li>
                    <li>Tienes <?php echo (int)$examen['duracion_minutos']; ?> minutos para responder.</li>
                    <li>Al terminar el tiempo, el examen se enviará automáticamente.</li>
                    <?php if (!$examen['permitir_retroceso']): ?>
                        <li>No se puede volver a preguntas anteriores.</li>
                    <?php else: ?>
                        <li>Puedes navegar entre preguntas y revisar tus respuestas.</li>
                    <?php endif; ?>
                    <li>No cierres el navegador ni recargues la página durante el examen.</li>
                    <?php if ($examen['mostrar_resultados']): ?>
                        <li>Verás tu resultado inmediatamente al finalizar.</li>
                    <?php endif; ?>
                </ul>
            </div>

            <?php if ($sesion && $sesion['estado'] === 'Finalizado'): ?>
                <div class="alert-warning-custom">
                    <i class="fas fa-check-circle me-2"></i>
                    Ya has presentado este examen. Revisa tus resultados en el panel.
                </div>
                <a href="mis_resultados.php" class="btn btn-secondary-custom"><i class="fas fa-poll me-1"></i>Ver mis resultados</a>
            <?php elseif ($sesion && $sesion['estado'] === 'En Progreso'): ?>
                <a href="examen_en_linea.php?sesion_id=<?php echo (int)$sesion['id']; ?>" class="btn btn-start">
                    <i class="fas fa-play me-2"></i>Continuar examen
                </a>
            <?php else: ?>
                <form method="POST" action="examen_en_linea.php">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="programacion_id" value="<?php echo (int)$programacion_id; ?>">
                    <input type="hidden" name="examen_id" value="<?php echo (int)($examen['examen_id'] ?? $examen['id']); ?>">
                    <button type="submit" class="btn btn-start">
                        <i class="fas fa-play me-2"></i>Iniciar examen
                    </button>
                </form>
            <?php endif; ?>

            <div class="mt-3">
                <a href="../estudiante_dashboard.php" class="text-muted" style="font-size: 0.9rem; text-decoration: none;">
                    <i class="fas fa-arrow-left me-1"></i>Volver al panel sin iniciar
                </a>
            </div>
        </div>
    </div>

    <footer>CIN &copy; <?php echo date('Y'); ?></footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
