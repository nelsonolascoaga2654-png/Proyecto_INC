<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../config/database.php';

if (!is_logged_in()) {
    header('Location: ../../login.php');
    exit();
}

if (!has_role('Estudiante', 'Admin')) {
    header('HTTP/1.0 403 Forbidden');
    include __DIR__ . '/../../403.php';
    exit;
}

$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Estudiante');
$estudiante_id = (int)($_SESSION['estudiante_id'] ?? 0);

try {
    $database = Database::getInstance();
    $db = $database->getConnection();

    $stmt = $db->prepare("SELECT r.*, e.titulo, e.puntaje_total, a.nombre as area_nombre, g.nombre as grado_nombre,
                                 p.fecha_programada
                          FROM examview_resultado_examen r
                          JOIN examview_examen e ON r.examen_id = e.id
                          LEFT JOIN areas a ON e.area_id = a.id
                          LEFT JOIN grados g ON e.grado_id = g.id
                          LEFT JOIN examview_programacion p ON r.programacion_id = p.id
                          WHERE r.estudiante_id = ?
                          ORDER BY r.created_at DESC");
    $stmt->execute([$estudiante_id]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Error mis_resultados: " . $e->getMessage());
    $resultados = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis resultados - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { --menu-color-solid: rgba(247, 12, 25, 1); --crema-nacar: #FFFEF7; }
        body { background: var(--crema-nacar); font-family: 'Segoe UI', sans-serif; margin: 0; min-height: 100vh; }
        .top-nav { background: var(--menu-color-solid); color: white; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; }
        .top-nav .brand { display: flex; align-items: center; gap: 12px; font-weight: 700; font-size: 1.2rem; }
        .top-nav a { color: white; text-decoration: none; }
        .container-main { max-width: 1000px; margin: 24px auto; padding: 0 20px; }
        .section-card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .section-card h1 { font-size: 1.5rem; color: #222; border-bottom: 2px solid var(--menu-color-solid); padding-bottom: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; background: rgba(247,12,25,0.06); color: #222; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #f1f1f1; font-size: 0.95rem; color: #333; }
        .pct-cell { font-weight: 700; font-size: 1.1rem; }
        .pct-good { color: #28a745; }
        .pct-medium { color: #ffc107; }
        .pct-bad { color: #dc3545; }
        .badge { padding: 4px 10px; border-radius: 4px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .empty { text-align: center; padding: 40px; color: #adb5bd; }
        .empty i { font-size: 2.5rem; margin-bottom: 12px; }
        .btn-back { color: var(--menu-color-solid); text-decoration: none; font-size: 0.9rem; margin-bottom: 12px; display: inline-block; }
    </style>
</head>
<body>
    <nav class="top-nav">
        <div class="brand"><i class="fas fa-poll"></i> <span>Mis Resultados</span></div>
        <a href="../estudiante_dashboard.php"><i class="fas fa-arrow-left me-1"></i>Volver al panel</a>
    </nav>
    <div class="container-main">
        <a href="../estudiante_dashboard.php" class="btn-back"><i class="fas fa-arrow-left me-1"></i>Volver</a>
        <div class="section-card">
            <h1><i class="fas fa-chart-bar me-2" style="color: var(--menu-color-solid);"></i>Resultados de mis exámenes</h1>
            <?php if (empty($resultados)): ?>
                <div class="empty">
                    <i class="fas fa-inbox"></i>
                    <p>Aún no has presentado ningún examen.<br>Cuando completes uno, lo verás aquí con tu puntaje y nivel de desempeño.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Examen</th>
                                <th>Área</th>
                                <th>Fecha</th>
                                <th>Correctas</th>
                                <th>Incorrectas</th>
                                <th>En blanco</th>
                                <th>Puntaje</th>
                                <th>Porcentaje</th>
                                <th>Nivel</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resultados as $r):
                                $pct = (float)$r['porcentaje'];
                                $pct_class = $pct >= 70 ? 'pct-good' : ($pct >= 50 ? 'pct-medium' : 'pct-bad');
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r['titulo']); ?></td>
                                    <td><?php echo htmlspecialchars($r['area_nombre'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($r['created_at']))); ?></td>
                                    <td><?php echo (int)$r['preguntas_correctas']; ?></td>
                                    <td><?php echo (int)$r['preguntas_incorrectas']; ?></td>
                                    <td><?php echo (int)$r['preguntas_sin_responder']; ?></td>
                                    <td><?php echo htmlspecialchars($r['puntaje_total']); ?> / <?php echo htmlspecialchars($r['puntaje_total'] ?? 100); ?></td>
                                    <td class="pct-cell <?php echo $pct_class; ?>"><?php echo number_format($pct, 1); ?>%</td>
                                    <td><span class="badge" style="background: <?php echo $pct >= 70 ? '#d4edda' : ($pct >= 50 ? '#fff3cd' : '#f8d7da'); ?>; color: <?php echo $pct >= 70 ? '#155724' : ($pct >= 50 ? '#856404' : '#721c24'); ?>;"><?php echo htmlspecialchars($r['nivel_desempeno']); ?></span></td>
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
