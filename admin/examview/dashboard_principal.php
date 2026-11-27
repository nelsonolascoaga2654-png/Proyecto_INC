<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin' && $user_role !== 'docente') {
    header('Location: ../../unauthorized.php');
    exit();
}
 $database = Database::getInstance();
 $db = $database->getConnection();

try {
    // Estadísticas generales del sistema
    $query = "SELECT 
                     COUNT(DISTINCT e.id) as total_examenes,
                     COUNT(DISTINCT p.id) as total_programaciones,
                     COUNT(DISTINCT re.estudiante_id) as total_estudiantes_evaluados,
                     AVG(re.porcentaje) as promedio_general,
                     COUNT(DISTINCT bp.id) as total_preguntas_banco
              FROM examview_examen e
              LEFT JOIN examview_programacion p ON e.id = p.examen_id
              LEFT JOIN examview_resultado_examen re ON e.id = re.examen_id
              LEFT JOIN examview_banco_preguntas bp ON 1=1";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $estadisticas_generales = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Exámenes recientes
    $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre,
                     COUNT(DISTINCT re.estudiante_id) as estudiantes_evaluados,
                     AVG(re.porcentaje) as promedio
              FROM examview_examen e
              JOIN areas a ON e.area_id = a.id
              JOIN grados g ON e.grado_id = g.id
              LEFT JOIN examview_resultado_examen re ON e.id = re.examen_id
              WHERE e.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              GROUP BY e.id
              ORDER BY e.created_at DESC
              LIMIT 10";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $examenes_recientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Programaciones de hoy
    $query = "SELECT p.*, e.codigo_examen, e.titulo, a.nombre as area_nombre,
                     g.nombre as grado_nombre, gr.nombre as grupo_nombre
              FROM examview_programacion p
              JOIN examview_examen e ON p.examen_id = e.id
              JOIN areas a ON e.area_id = a.id
              JOIN grados g ON e.grado_id = g.id
              LEFT JOIN grupos gr ON p.grupo_id = gr.id
              WHERE DATE(p.fecha_programada) = CURDATE()
              ORDER BY p.fecha_programada";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $programaciones_hoy = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Desempeño por área
    $query = "SELECT a.nombre as area_nombre,
                     AVG(re.porcentaje) as promedio_area,
                     COUNT(DISTINCT re.estudiante_id) as estudiantes_area,
                     COUNT(DISTINCT e.id) as examenes_area
              FROM examview_resultado_examen re
              JOIN examview_examen e ON re.examen_id = e.id
              JOIN areas a ON e.area_id = a.id
              GROUP BY a.id
              ORDER BY promedio_area DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $desempeno_areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tendencia semanal
    $query = "SELECT DATE(re.fecha_finalizacion) as fecha,
                     AVG(re.porcentaje) as promedio_diario,
                     COUNT(DISTINCT re.estudiante_id) as estudiantes_dia
              FROM examview_resultado_examen re
              WHERE re.fecha_finalizacion >= DATE_SUB(NOW(), INTERVAL 7 DAY)
              GROUP BY DATE(re.fecha_finalizacion)
              ORDER BY fecha";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $tendencia_semanal = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard ExamView - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            text-align: center;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.5rem;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .activity-item {
            border-left: 3px solid #e9ecef;
            padding-left: 20px;
            margin-bottom: 20px;
            position: relative;
        }
        .activity-item::before {
            content: '';
            position: absolute;
            left: -8px;
            top: 5px;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            background: #007bff;
        }
        .activity-item.examen::before { background: #28a745; }
        .activity-item.programacion::before { background: #ffc107; }
        .activity-item.resultado::before { background: #17a2b8; }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0"><i class="fas fa-chart-line me-3"></i>Dashboard ExamView</h1>
                    <p class="mb-0 opacity-75">Sistema Integral de Evaluación</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="d-inline-block text-end">
                        <div class="opacity-75">Última actualización</div>
                        <div class="fw-bold" id="ultimaActualizacion"><?php echo date('H:i:s'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <!-- Estadísticas principales -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon bg-primary text-white">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo $estadisticas_generales['total_examenes']; ?></div>
                    <div class="stat-label">Total Exámenes</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon bg-success text-white">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $estadisticas_generales['total_estudiantes_evaluados']; ?></div>
                    <div class="stat-label">Estudiantes Evaluados</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon bg-info text-white">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($estadisticas_generales['promedio_general'], 1); ?>%</div>
                    <div class="stat-label">Promedio General</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-card">
                    <div class="stat-icon bg-warning text-white">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($estadisticas_generales['total_preguntas_banco']); ?></div>
                    <div class="stat-label">Preguntas en Banco</div>
                </div>
            </div>
        </div>
        
        <!-- Gráficos -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="chart-container">
                    <h5 class="mb-3">Tendencia de Desempeño (Últimos 7 días)</h5>
                    <canvas id="tendenciaChart" height="300"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="chart-container">
                    <h5 class="mb-3">Desempeño por Área</h5>
                    <canvas id="areasChart" height="300"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Actividad reciente y programaciones -->
        <div class="row">
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5 class="mb-3">Exámenes Recientes</h5>
                    <div class="activity-list" style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($examenes_recientes as $examen): ?>
                        <div class="activity-item examen">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($examen['codigo_examen'] . ' - ' . $examen['titulo']); ?></h6>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($examen['area_nombre'] . ' - ' . $examen['grado_nombre']); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <small class="text-muted"><?php echo $examen['estudiantes_evaluados']; ?> estudiantes</small>
                                    <br><strong><?php echo number_format($examen['promedio'], 1); ?>%</strong>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5 class="mb-3">Programaciones de Hoy</h5>
                    <?php if (count($programaciones_hoy) > 0): ?>
                        <div class="list-group">
                            <?php foreach ($programaciones_hoy as $prog): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($prog['codigo_examen']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo date('H:i', strtotime($prog['fecha_programada'])); ?> - 
                                            <?php echo htmlspecialchars($prog['area_nombre'] . ' - ' . $prog['grado_nombre'] . ' ' . ($prog['grupo_nombre'] ?? '')); ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-info">Programado</span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-calendar-times fa-2x mb-2"></i>
                            <p>No hay programaciones para hoy</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Acciones rápidas -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="chart-container">
                    <h5 class="mb-3">Acciones Rápidas</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <a href="crear_examen.php" class="btn btn-primary w-100 mb-2">
                                <i class="fas fa-plus me-2"></i>Crear Examen
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="banco_preguntas.php" class="btn btn-success w-100 mb-2">
                                <i class="fas fa-database me-2"></i>Banco de Preguntas
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="resultados.php" class="btn btn-info w-100 mb-2">
                                <i class="fas fa-chart-bar me-2"></i>Ver Resultados
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="informe_estadistico.php" class="btn btn-warning w-100 mb-2">
                                <i class="fas fa-file-pdf me-2"></i>Generar Informes
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gráfico de tendencia
        const tendenciaCtx = document.getElementById('tendenciaChart');
        if (tendenciaCtx) {
            new Chart(tendenciaCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_map(fn($d) => date('d/m', strtotime($d['fecha'])), $tendencia_semanal)); ?>,
                    datasets: [{
                        label: 'Promedio Diario',
                        data: <?php echo json_encode(array_column($tendencia_semanal, 'promedio_diario')); ?>,
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        tension: 0.4
                    }, {
                        label: 'Estudiantes',
                        data: <?php echo json_encode(array_column($tendencia_semanal, 'estudiantes_dia')); ?>,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.4,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        },
                        y1: {
                            beginAtZero: true,
                            position: 'right',
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        }
        
        // Gráfico de áreas
        const areasCtx = document.getElementById('areasChart');
        if (areasCtx) {
            new Chart(areasCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_column($desempeno_areas, 'area_nombre')); ?>,
                    datasets: [{
                        label: 'Promedio por Área',
                        data: <?php echo json_encode(array_column($desempeno_areas, 'promedio_area')); ?>,
                        backgroundColor: [
                            '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', 
                            '#FFEAA7', '#DDA0DD', '#98d8c8', '#F7DC6F'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }
        
        // Actualizar hora cada minuto
        setInterval(() => {
            document.getElementById('ultimaActualizacion').textContent = new Date().toLocaleTimeString();
        }, 60000);
        
        // Auto-refrescar cada 5 minutos
        setTimeout(() => {
            location.reload();
        }, 300000);
    </script>
</body>
</html>