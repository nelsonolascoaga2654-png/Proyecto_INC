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

$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Estudiante');
$estudiante_id = (int)($_SESSION['estudiante_id'] ?? 0);

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
} catch (Exception $e) {
    die('Error de conexión a la base de datos.');
}

// ============================================================================
// CASO 1: POST = crear sesión nueva y mostrar examen
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['programacion_id'])) {
    // Verificar CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Token de seguridad inválido. Cierra esta ventana y vuelve a intentar.');
    }

    $programacion_id = int_input($_POST['programacion_id']);
    $examen_id = int_input($_POST['examen_id']);

    // Cargar el examen
    $stmt = $db->prepare("SELECT * FROM examview_examen WHERE id = ? AND activo = 1");
    $stmt->execute([$examen_id]);
    $examen = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$examen) die('Examen no disponible.');

    // Cargar preguntas
    $stmt = $db->prepare("SELECT ep.orden, ep.puntaje, p.*
                          FROM examview_examen_preguntas ep
                          JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id
                          WHERE ep.examen_id = ?
                          ORDER BY " . ($examen['aleatorio_preguntas'] ? 'RAND()' : 'ep.orden'));
    $stmt->execute([$examen_id]);
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Crear sesión
    $stmt = $db->prepare("INSERT INTO examview_sesion (programacion_id, estudiante_id, fecha_inicio, estado, ip_address, user_agent, numero_intento)
                          VALUES (?, ?, NOW(), 'En Progreso', ?, ?, 1)");
    $stmt->execute([
        $programacion_id,
        $estudiante_id,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
    ]);
    $sesion_id = (int)$db->lastInsertId();

    // Guardar las preguntas seleccionadas en la sesión (en orden) - usaremos una variable de sesión
    $_SESSION['examen_preguntas'] = array_map(function($p) { return (int)$p['id']; }, $preguntas);

    // Renderizar vista
    render_exam_view($examen, $preguntas, $sesion_id, $programacion_id);
    exit;
}

// ============================================================================
// CASO 2: POST = enviar respuestas (form action=responder)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_examen'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Token de seguridad inválido.');
    }

    $sesion_id = int_input($_POST['sesion_id']);
    $examen_id = int_input($_POST['examen_id']);
    $programacion_id = int_input($_POST['programacion_id']);

    // Cargar el examen
    $stmt = $db->prepare("SELECT * FROM examview_examen WHERE id = ?");
    $stmt->execute([$examen_id]);
    $examen = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$examen) die('Examen no encontrado.');

    // Recuperar preguntas de la sesión
    $preguntas_ids = $_SESSION['examen_preguntas'] ?? [];
    if (empty($preguntas_ids)) {
        // Si no están en sesión, recargar de la BD
        $stmt = $db->prepare("SELECT p.* FROM examview_examen_preguntas ep
                              JOIN examview_banco_preguntas p ON ep.pregunta_id = p.id
                              WHERE ep.examen_id = ?");
        $stmt->execute([$examen_id]);
        $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $placeholders = implode(',', array_fill(0, count($preguntas_ids), '?'));
        $stmt = $db->prepare("SELECT * FROM examview_banco_preguntas WHERE id IN ($placeholders)");
        $stmt->execute($preguntas_ids);
        $preguntas_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Reordenar según el orden de la sesión
        $preguntas = [];
        foreach ($preguntas_ids as $pid) {
            foreach ($preguntas_raw as $p) {
                if ((int)$p['id'] === (int)$pid) {
                    $preguntas[] = $p;
                    break;
                }
            }
        }
    }

    // Procesar respuestas
    $respuestas = $_POST['respuesta'] ?? [];
    $correctas = 0;
    $incorrectas = 0;
    $sin_responder = 0;
    $puntaje_total = 0;

    foreach ($preguntas as $i => $p) {
        $respuesta_seleccionada = $respuestas[$i] ?? null;
        $es_correcta = 0;
        if ($respuesta_seleccionada !== null && $respuesta_seleccionada !== '') {
            if (strtoupper($respuesta_seleccionada) === $p['respuesta_correcta']) {
                $es_correcta = 1;
                $correctas++;
                $puntaje_total += 1;
            } else {
                $incorrectas++;
            }
        } else {
            $sin_responder++;
        }

        // Guardar respuesta del estudiante
        $stmt = $db->prepare("INSERT INTO examview_respuesta_estudiante
                              (examen_id, estudiante_id, pregunta_id, respuesta_seleccionada, es_correcta, puntaje_obtenido, fecha_respuesta)
                              VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $examen_id,
            $estudiante_id,
            $p['id'],
            $respuesta_seleccionada !== null && $respuesta_seleccionada !== '' ? strtoupper($respuesta_seleccionada) : null,
            $es_correcta,
            $es_correcta ? 1 : 0
        ]);
    }

    // Calcular porcentaje
    $total_preguntas = count($preguntas);
    $porcentaje = $total_preguntas > 0 ? ($correctas / $total_preguntas) * 100 : 0;
    $puntaje_escalado = $total_preguntas > 0 ? ($correctas / $total_preguntas) * (float)$examen['puntaje_total'] : 0;
    $nivel = $porcentaje >= 90 ? 'Excelente' : ($porcentaje >= 60 ? 'Satisfactorio' : 'Insuficiente');

    // Guardar resultado
    $stmt = $db->prepare("INSERT INTO examview_resultado_examen
                          (examen_id, programacion_id, sesion_id, estudiante_id, puntaje_total, porcentaje,
                           preguntas_correctas, preguntas_incorrectas, preguntas_sin_responder,
                           tiempo_empleado, fecha_finalizacion, nivel_desempeno, numero_intento)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, 1)");
    $tiempo_empleado = (int)($_POST['tiempo_empleado'] ?? 0);
    $stmt->execute([
        $examen_id,
        $programacion_id,
        $sesion_id,
        $estudiante_id,
        $puntaje_escalado,
        $porcentaje,
        $correctas,
        $incorrectas,
        $sin_responder,
        $tiempo_empleado,
        $nivel
    ]);
    $resultado_id = (int)$db->lastInsertId();

    // Actualizar sesión como finalizada
    $stmt = $db->prepare("UPDATE examview_sesion SET estado = 'Finalizado', fecha_fin = NOW(), tiempo_empleado = ? WHERE id = ?");
    $stmt->execute([$tiempo_empleado, $sesion_id]);

    // Limpiar sesión
    unset($_SESSION['examen_preguntas']);

    // Mostrar página de resultados
    render_result_page($examen, $correctas, $incorrectas, $sin_responder, $porcentaje, $puntaje_escalado, $nivel, $resultado_id, $programacion_id, $preguntas, $respuestas);
    exit;
}

// ============================================================================
// CASO 3: GET con sesion_id = continuar examen en progreso (versión simplificada)
// ============================================================================
if (isset($_GET['sesion_id'])) {
    $sesion_id = int_input($_GET['sesion_id']);
    die('La función de continuar examen en progreso estará disponible en una próxima versión. Por favor contacta a tu coordinador.');
}

die('Acceso no válido.');

// ============================================================================
// FUNCIONES DE RENDERIZADO
// ============================================================================

function render_exam_view($examen, $preguntas, $sesion_id, $programacion_id) {
    $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Estudiante');
    $duracion_segundos = (int)$examen['duracion_minutos'] * 60;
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
        :root { --menu-color-solid: rgba(247, 12, 25, 1); --crema-nacar: #FFFEF7; }
        body { background: var(--crema-nacar); font-family: 'Segoe UI', sans-serif; margin: 0; }
        .top-bar { background: var(--menu-color-solid); color: white; padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,0.15); }
        .timer { font-size: 1.5rem; font-weight: 700; font-family: monospace; padding: 6px 14px; background: rgba(255,255,255,0.2); border-radius: 8px; }
        .timer.warning { background: rgba(255,193,7,0.6); animation: pulse 1s infinite; }
        .timer.danger { background: rgba(220,53,69,0.9); }
        @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: 0.7; } }
        .container-exam { max-width: 900px; margin: 24px auto; padding: 0 20px 80px; }
        .question-card { background: white; border-radius: 12px; padding: 28px; margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.07); border: 1px solid #eee; }
        .question-num { display: inline-block; background: var(--menu-color-solid); color: white; padding: 4px 12px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; margin-bottom: 14px; }
        .question-text { font-size: 1.15rem; color: #222; line-height: 1.5; margin-bottom: 20px; }
        .option-label { display: flex; align-items: center; padding: 12px 14px; border: 2px solid #e9ecef; border-radius: 8px; cursor: pointer; transition: all 0.15s; margin-bottom: 8px; }
        .option-label:hover { border-color: var(--menu-color-solid); background: rgba(247,12,25,0.03); }
        .option-label input[type=radio] { margin-right: 12px; transform: scale(1.3); }
        .option-label.selected { border-color: var(--menu-color-solid); background: rgba(247,12,25,0.06); }
        .option-text { font-size: 1rem; color: #333; }
        .submit-bar { position: fixed; bottom: 0; left: 0; right: 0; background: white; padding: 14px 24px; box-shadow: 0 -4px 12px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; z-index: 100; }
        .btn-submit { background: #28a745; color: white; border: none; padding: 12px 30px; border-radius: 8px; font-size: 1.05rem; font-weight: 600; cursor: pointer; }
        .btn-submit:hover { background: #218838; }
        .answered-count { color: #6c757d; font-size: 0.95rem; }
        .answered-count strong { color: var(--menu-color-solid); }
    </style>
</head>
<body>
    <div class="top-bar">
        <div>
            <strong><i class="fas fa-file-signature me-2"></i><?php echo htmlspecialchars($examen['titulo']); ?></strong>
        </div>
        <div class="timer" id="timer"><?php echo gmdate('H:i:s', $duracion_segundos); ?></div>
    </div>

    <div class="container-exam">
        <form method="POST" action="examen_en_linea.php" id="examForm">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="enviar_examen" value="1">
            <input type="hidden" name="sesion_id" value="<?php echo (int)$sesion_id; ?>">
            <input type="hidden" name="examen_id" value="<?php echo (int)$examen['id']; ?>">
            <input type="hidden" name="programacion_id" value="<?php echo (int)$programacion_id; ?>">
            <input type="hidden" name="tiempo_empleado" id="tiempo_empleado" value="0">

            <?php foreach ($preguntas as $i => $p): ?>
                <div class="question-card">
                    <div class="question-num">Pregunta <?php echo $i + 1; ?> de <?php echo count($preguntas); ?></div>
                    <div class="question-text"><?php echo nl2br(htmlspecialchars($p['enunciado'])); ?></div>

                    <?php
                    $opciones = [
                        'A' => $p['opcion_a'],
                        'B' => $p['opcion_b'],
                        'C' => $p['opcion_c'],
                        'D' => $p['opcion_d'],
                    ];
                    if (!empty($p['opcion_c']) === false && !empty($p['opcion_d']) === false) {
                        // Solo A y B (Falso/Verdadero)
                    }
                    foreach ($opciones as $letra => $texto):
                        if (empty($texto)) continue;
                    ?>
                        <label class="option-label">
                            <input type="radio" name="respuesta[<?php echo $i; ?>]" value="<?php echo $letra; ?>" data-question="<?php echo $i; ?>">
                            <span class="option-text"><strong><?php echo $letra; ?>.</strong> <?php echo htmlspecialchars($texto); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </form>
    </div>

    <div class="submit-bar">
        <div class="answered-count">Respondidas: <strong id="answeredCount">0</strong> / <?php echo count($preguntas); ?></div>
        <button type="submit" form="examForm" class="btn-submit" id="submitBtn">
            <i class="fas fa-paper-plane me-2"></i>Enviar examen
        </button>
    </div>

    <script>
        // Cronómetro
        let totalSeconds = <?php echo $duracion_segundos; ?>;
        let elapsedSeconds = 0;
        const timerEl = document.getElementById('timer');
        const tiempoEmpledoEl = document.getElementById('tiempo_empleado');

        function updateTimer() {
            elapsedSeconds++;
            const remaining = totalSeconds - elapsedSeconds;
            tiempoEmpledoEl.value = elapsedSeconds;

            if (remaining <= 0) {
                clearInterval(interval);
                alert('Se acabó el tiempo. El examen se enviará automáticamente.');
                document.getElementById('examForm').submit();
                return;
            }

            const h = Math.floor(remaining / 3600);
            const m = Math.floor((remaining % 3600) / 60);
            const s = remaining % 60;
            timerEl.textContent = (h > 0 ? String(h).padStart(2,'0') + ':' : '') + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');

            if (remaining <= 60) {
                timerEl.classList.add('danger');
            } else if (remaining <= 300) {
                timerEl.classList.add('warning');
            }
        }
        const interval = setInterval(updateTimer, 1000);

        // Conteo de respondidas
        const radios = document.querySelectorAll('input[type=radio]');
        radios.forEach(r => {
            r.addEventListener('change', () => {
                const answered = new Set();
                document.querySelectorAll('input[type=radio]:checked').forEach(c => {
                    answered.add(c.dataset.question);
                });
                document.getElementById('answeredCount').textContent = answered.size;
                // Resaltar la opción seleccionada
                document.querySelectorAll('.option-label').forEach(l => l.classList.remove('selected'));
                document.querySelectorAll('input[type=radio]:checked').forEach(c => c.closest('.option-label').classList.add('selected'));
            });
        });

        // Confirmación antes de enviar
        document.getElementById('submitBtn').addEventListener('click', (e) => {
            const answered = new Set();
            document.querySelectorAll('input[type=radio]:checked').forEach(c => answered.add(c.dataset.question));
            const total = <?php echo count($preguntas); ?>;
            if (answered.size < total) {
                if (!confirm('Te faltan ' + (total - answered.size) + ' preguntas por responder. ¿Seguro que quieres enviar el examen?')) {
                    e.preventDefault();
                }
            }
        });

        // Protección contra cierre accidental
        window.addEventListener('beforeunload', (e) => {
            e.preventDefault();
            e.returnValue = '';
        });
    </script>
</body>
</html>
    <?php
}

function render_result_page($examen, $correctas, $incorrectas, $sin_responder, $porcentaje, $puntaje, $nivel, $resultado_id, $programacion_id, $preguntas, $respuestas) {
    $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Estudiante');
    $mostrar_detalle = (bool)$examen['mostrar_resultados'];
    $color = $porcentaje >= 70 ? '#28a745' : ($porcentaje >= 50 ? '#ffc107' : '#dc3545');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado del examen - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { --menu-color-solid: rgba(247, 12, 25, 1); --crema-nacar: #FFFEF7; }
        body { background: var(--crema-nacar); font-family: 'Segoe UI', sans-serif; margin: 0; min-height: 100vh; }
        .top-bar { background: var(--menu-color-solid); color: white; padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; }
        .container-result { max-width: 800px; margin: 24px auto; padding: 0 20px; }
        .result-card { background: white; border-radius: 14px; padding: 36px; box-shadow: 0 6px 18px rgba(0,0,0,0.07); text-align: center; }
        .big-score { font-size: 4rem; font-weight: 700; color: <?php echo $color; ?>; margin: 12px 0; }
        .badge-level { padding: 8px 18px; border-radius: 20px; color: white; font-weight: 600; font-size: 0.95rem; background: <?php echo $color; ?>; display: inline-block; }
        .stats-row { display: flex; justify-content: space-around; margin: 24px 0; flex-wrap: wrap; gap: 12px; }
        .stat { text-align: center; }
        .stat .num { font-size: 1.6rem; font-weight: 700; }
        .stat .lbl { color: #6c757d; font-size: 0.85rem; }
        .stat .num.correct { color: #28a745; }
        .stat .num.incorrect { color: #dc3545; }
        .stat .num.unanswered { color: #6c757d; }
        .question-review { background: #f8f9fa; border-radius: 10px; padding: 18px 22px; margin-top: 20px; text-align: left; }
        .question-review h3 { font-size: 1rem; margin-bottom: 12px; }
        .review-item { padding: 12px 0; border-bottom: 1px solid #eee; }
        .review-item:last-child { border-bottom: none; }
        .review-item .q-text { font-size: 0.95rem; margin-bottom: 6px; }
        .review-item .your-answer, .review-item .correct-answer { font-size: 0.85rem; }
        .review-item .your-answer.wrong { color: #dc3545; }
        .review-item .your-answer.right { color: #28a745; }
        .review-item .correct-answer { color: #28a745; }
        .btn-back { background: var(--menu-color-solid); color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-block; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="top-bar">
        <strong><i class="fas fa-check-circle me-2"></i>Examen finalizado</strong>
        <span>CIN</span>
    </div>

    <div class="container-result">
        <div class="result-card">
            <h1 style="font-size: 1.5rem; color: #222;"><?php echo htmlspecialchars($examen['titulo']); ?></h1>
            <div class="big-score"><?php echo number_format($porcentaje, 1); ?>%</div>
            <span class="badge-level"><?php echo htmlspecialchars($nivel); ?></span>

            <div class="stats-row">
                <div class="stat"><div class="num correct"><?php echo (int)$correctas; ?></div><div class="lbl">Correctas</div></div>
                <div class="stat"><div class="num incorrect"><?php echo (int)$incorrectas; ?></div><div class="lbl">Incorrectas</div></div>
                <div class="stat"><div class="num unanswered"><?php echo (int)$sin_responder; ?></div><div class="lbl">Sin responder</div></div>
                <div class="stat"><div class="num" style="color:#222;"><?php echo number_format($puntaje, 1); ?></div><div class="lbl">Puntaje / <?php echo htmlspecialchars($examen['puntaje_total']); ?></div></div>
            </div>

            <?php if ($mostrar_detalle && !empty($preguntas)): ?>
                <div class="question-review">
                    <h3>Revisión de respuestas</h3>
                    <?php foreach ($preguntas as $i => $p):
                        $r = $respuestas[$i] ?? null;
                        $es_correcta = ($r !== null && strtoupper($r) === $p['respuesta_correcta']);
                    ?>
                        <div class="review-item">
                            <div class="q-text"><strong>P<?php echo $i+1; ?>:</strong> <?php echo htmlspecialchars(substr($p['enunciado'], 0, 150)); ?><?php echo strlen($p['enunciado']) > 150 ? '...' : ''; ?></div>
                            <div class="your-answer <?php echo $es_correcta ? 'right' : 'wrong'; ?>">
                                Tu respuesta: <?php echo $r ? strtoupper(htmlspecialchars($r)) : 'Sin responder'; ?> <?php echo $es_correcta ? '<i class="fas fa-check"></i>' : '<i class="fas fa-times"></i>'; ?>
                            </div>
                            <?php if (!$es_correcta): ?>
                                <div class="correct-answer">Respuesta correcta: <?php echo htmlspecialchars($p['respuesta_correcta']); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color: #6c757d;">La revisión detallada no está disponible para este examen.</p>
            <?php endif; ?>

            <a href="../estudiante_dashboard.php" class="btn-back"><i class="fas fa-arrow-left me-2"></i>Volver a mi panel</a>
        </div>
    </div>
</body>
</html>
    <?php
}
?>
