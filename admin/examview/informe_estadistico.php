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

 $examen_id = isset($_GET['examen_id']) ? $_GET['examen_id'] : 0;
 $tipo_informe = isset($_GET['tipo']) ? $_GET['tipo'] : 'completo';

if ($examen_id <= 0) {
    header('Location: examenes.php');
    exit();
}

try {
    // Obtener información del examen
    $query = "SELECT e.*, a.nombre as area_nombre, g.nombre as grado_nombre,
                     COUNT(DISTINCT re.estudiante_id) as total_estudiantes
              FROM examview_examen e 
              JOIN areas a ON e.area_id = a.id 
              JOIN grados g ON e.grado_id = g.id 
              LEFT JOIN examview_resultado_examen re ON e.id = re.examen_id 
              WHERE e.id = :examen_id
              GROUP BY e.id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $examen = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Estadísticas generales
    $query = "SELECT 
                     AVG(porcentaje) as promedio_grupo,
                     STDDEV(porcentaje) as desviacion_estandar,
                     MAX(porcentaje) as nota_maxima,
                     MIN(porcentaje) as nota_minima,
                     COUNT(*) as total_estudiantes,
                     SUM(CASE WHEN porcentaje >= 90 THEN 1 ELSE 0 END) as excelentes,
                     SUM(CASE WHEN porcentaje >= 70 AND porcentaje < 90 THEN 1 ELSE 0 END) as satisfactorios,
                     SUM(CASE WHEN porcentaje >= 50 AND porcentaje < 70 THEN 1 ELSE 0 END) as basicos,
                     SUM(CASE WHEN porcentaje < 50 THEN 1 ELSE 0 END) as insuficientes
              FROM examview_resultado_examen 
              WHERE examen_id = :examen_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Análisis por competencia
    $query = "SELECT ac.*, ec.nombre as competencia_nombre, a.nombre as area_nombre,
                     COUNT(DISTINCT re.estudiante_id) as total_estudiantes
              FROM examview_analisis_competencia ac
              JOIN examview_competencia ec ON ac.competencia_id = ec.id
              JOIN areas a ON ec.area_id = a.id
              JOIN examview_resultado_examen re ON ac.resultado_examen_id = re.id
              WHERE re.examen_id = :examen_id
              GROUP BY ac.competencia_id
              ORDER BY a.nombre, ec.nombre";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $analisis_competencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Distribución por rangos
    $rangos = [
        ['min' => 0, 'max' => 49, 'label' => 'Insuficiente (0-49)', 'color' => '#dc3545'],
        ['min' => 50, 'max' => 69, 'label' => 'Básico (50-69)', 'color' => '#ffc107'],
        ['min' => 70, 'max' => 89, 'label' => 'Satisfactorio (70-89)', 'color' => '#17a2b8'],
        ['min' => 90, 'max' => 100, 'label' => 'Excelente (90-100)', 'color' => '#28a745']
    ];
    
    $distribucion = [];
    foreach ($rangos as $rango) {
        $query = "SELECT COUNT(*) as cantidad 
                  FROM examview_resultado_examen 
                  WHERE examen_id = :examen_id AND porcentaje BETWEEN :min AND :max";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':examen_id', $examen_id);
        $stmt->bindParam(':min', $rango['min']);
        $stmt->bindParam(':max', $rango['max']);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $distribucion[] = [
            'label' => $rango['label'],
            'cantidad' => $result['cantidad'],
            'porcentaje' => $estadisticas['total_estudiantes'] > 0 ? 
                            ($result['cantidad'] / $estadisticas['total_estudiantes']) * 100 : 0,
            'color' => $rango['color']
        ];
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe Estadístico - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        .informe-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 40px 0;
            text-align: center;
        }
        .informe-header h1 {
            font-size: 2.5rem;
            font-weight: 300;
            margin-bottom: 10px;
        }
        .informe-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        .informe-section {
            background: white;
            margin: 20px 0;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .metric-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        .metric-value {
            font-size: 3rem;
            font-weight: bold;
            line-height: 1;
        }
        .metric-label {
            font-size: 1rem;
            opacity: 0.9;
            margin-top: 10px;
        }
        .competencia-row {
            border-left: 4px solid #007bff;
            background: #f8f9fa;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 0 8px 8px 0;
        }
        .progress-icfes {
            height: 30px;
            border-radius: 15px;
            overflow: hidden;
            background: #e9ecef;
        }
        .progress-icfes .progress-bar {
            font-weight: bold;
            font-size: 0.9rem;
            line-height: 30px;
        }
        .table-icfes {
            border-collapse: collapse;
            width: 100%;
        }
        .table-icfes th {
            background: #34495e;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        .table-icfes td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
        }
        .table-icfes tr:nth-child(even) {
            background: #f8f9fa;
        }
        .chart-container {
            position: relative;
            height: 400px;
            margin: 20px 0;
        }
        @media print {
            body { background: white; }
            .no-print { display: none; }
            .informe-section { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <!-- Header del informe -->
    <div class="informe-header">
        <div class="container">
            <h1><i class="fas fa-chart-bar me-3"></i>INFORME ESTADÍSTICO DE RESULTADOS</h1>
            <p><?php echo htmlspecialchars($examen['codigo_examen'] . ' - ' . $examen['titulo']); ?></p>
            <p class="mb-0"><?php echo htmlspecialchars($examen['area_nombre'] . ' - Grado ' . $examen['grado_nombre']); ?></p>
            <p class="mb-0">Fecha: <?php echo date('d/m/Y'); ?></p>
        </div>
    </div>
    
    <div class="container">
        <!-- Botones de acción -->
        <div class="no-print text-end mb-3">
            <button type="button" class="btn btn-outline-primary me-2" onclick="window.print()">
                <i class="fas fa-print me-1"></i>Imprimir Informe
            </button>
            <button type="button" class="btn btn-outline-success me-2" onclick="exportarPDF()">
                <i class="fas fa-file-pdf me-1"></i>Exportar PDF
            </button>
            <button type="button" class="btn btn-outline-info" onclick="exportarExcel()">
                <i class="fas fa-file-excel me-1"></i>Exportar Excel
            </button>
            <a href="examenes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Volver
            </a>
        </div>
        
        <!-- Resumen Ejecutivo -->
        <div class="informe-section">
            <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i>RESUMEN EJECUTIVO</h2>
            
            <div class="row">
                <div class="col-md-3">
                    <div class="metric-card">
                        <div class="metric-value"><?php echo number_format($estadisticas['promedio_grupo'], 1); ?></div>
                        <div class="metric-label">PROMEDIO GRUPO</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card">
                        <div class="metric-value"><?php echo number_format($estadisticas['desviacion_estandar'], 1); ?></div>
                        <div class="metric-label">DESVIACIÓN ESTÁNDAR</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card">
                        <div class="metric-value"><?php echo $estadisticas['total_estudiantes']; ?></div>
                        <div class="metric-label">ESTUDIANTES</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-card">
                        <div class="metric-value"><?php echo number_format($estadisticas['nota_maxima'], 1); ?></div>
                        <div class="metric-label">NOTA MÁXIMA</div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <h5>Distribución de Desempeño</h5>
                    <div class="chart-container">
                        <canvas id="distribucionChart"></canvas>
                    </div>
                </div>
                <div class="col-md-6">
                    <h5>Rendimiento por Nivel</h5>
                    <div class="chart-container">
                        <canvas id="rendimientoChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Análisis por Competencias -->
        <div class="informe-section">
            <h2 class="mb-4"><i class="fas fa-microscope me-2"></i>ANÁLISIS POR COMPETENCIAS</h2>
            
            <div class="table-responsive mb-4">
                <table class="table-icfes">
                    <thead>
                        <tr>
                            <th>Área</th>
                            <th>Competencia</th>
                            <th>Promedio</th>
                            <th>Desviación</th>
                            <th>Máximo</th>
                            <th>Mínimo</th>
                            <th>% Superior</th>
                            <th>% Adecuado</th>
                            <th>% Básico</th>
                            <th>% Insuficiente</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analisis_competencias as $comp): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($comp['area_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($comp['competencia_nombre']); ?></td>
                            <td><?php echo number_format($comp['porcentaje_acierto'], 1); ?>%</td>
                            <td><?php echo number_format($comp['desviacion_estandar'] ?? 0, 1); ?></td>
                            <td><?php echo number_format($comp['nota_maxima'] ?? 0, 1); ?></td>
                            <td><?php echo number_format($comp['nota_minima'] ?? 0, 1); ?></td>
                            <td><?php echo number_format(($comp['porcentaje_superior'] ?? 0), 1); ?>%</td>
                            <td><?php echo number_format(($comp['porcentaje_adecuado'] ?? 0), 1); ?>%</td>
                            <td><?php echo number_format(($comp['porcentaje_basico'] ?? 0), 1); ?>%</td>
                            <td><?php echo number_format(($comp['porcentaje_insuficiente'] ?? 0), 1); ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <h5 class="mb-3">Desempeño Detallado por Competencia</h5>
            <?php foreach ($analisis_competencias as $comp): ?>
            <div class="competencia-row">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0"><?php echo htmlspecialchars($comp['competencia_nombre']); ?></h6>
                    <span class="badge bg-primary"><?php echo $comp['area_nombre']; ?></span>
                </div>
                <div class="progress-icfes mb-2">
                    <div class="progress-bar bg-<?php echo getCompetenciaColor($comp['porcentaje_acierto']); ?>" 
                         style="width: <?php echo $comp['porcentaje_acierto']; ?>%">
                        <?php echo number_format($comp['porcentaje_acierto'], 1); ?>%
                    </div>
                </div>
                <div class="row text-center">
                    <div class="col-3">
                        <small class="text-muted">Superior</small>
                        <div class="fw-bold text-success"><?php echo number_format(($comp['porcentaje_superior'] ?? 0), 1); ?>%</div>
                    </div>
                    <div class="col-3">
                        <small class="text-muted">Adecuado</small>
                        <div class="fw-bold text-info"><?php echo number_format(($comp['porcentaje_adecuado'] ?? 0), 1); ?>%</div>
                    </div>
                    <div class="col-3">
                        <small class="text-muted">Básico</small>
                        <div class="fw-bold text-warning"><?php echo number_format(($comp['porcentaje_basico'] ?? 0), 1); ?>%</div>
                    </div>
                    <div class="col-3">
                        <small class="text-muted">Insuficiente</small>
                        <div class="fw-bold text-danger"><?php echo number_format(($comp['porcentaje_insuficiente'] ?? 0), 1); ?>%</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Análisis Estadístico Detallado -->
        <div class="informe-section">
            <h2 class="mb-4"><i class="fas fa-calculator me-2"></i>ANÁLISIS ESTADÍSTICO DETALLADO</h2>
            
            <div class="row">
                <div class="col-md-6">
                    <h5>Medidas de Tendencia Central</h5>
                    <table class="table table-bordered">
                        <tr>
                            <th>Media Aritmética</th>
                            <td><?php echo number_format($estadisticas['promedio_grupo'], 2); ?></td>
                        </tr>
                        <tr>
                            <th>Mediana</th>
                            <td><?php echo number_format(calcularMediana($examen_id, $db), 2); ?></td>
                        </tr>
                        <tr>
                            <th>Moda</th>
                            <td><?php echo number_format(calcularModa($examen_id, $db), 2); ?></td>
                        </tr>
                    </table>
                </div>
                
                <div class="col-md-6">
                    <h5>Medidas de Dispersión</h5>
                    <table class="table table-bordered">
                        <tr>
                            <th>Desviación Estándar</th>
                            <td><?php echo number_format($estadisticas['desviacion_estandar'], 2); ?></td>
                        </tr>
                        <tr>
                            <th>Varianza</th>
                            <td><?php echo number_format(pow($estadisticas['desviacion_estandar'], 2), 2); ?></td>
                        </tr>
                        <tr>
                            <th>Rango</th>
                            <td><?php echo number_format($estadisticas['nota_maxima'] - $estadisticas['nota_minima'], 2); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-12">
                    <h5>Interpretación de Resultados</h5>
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle me-2"></i>Análisis del Desempeño del Grupo</h6>
                        <p class="mb-2">
                            <strong>Rendimiento General:</strong> 
                            <?php echo interpretarRendimiento($estadisticas['promedio_grupo']); ?>
                        </p>
                        <p class="mb-2">
                            <strong>Homogeneidad del Grupo:</strong> 
                            <?php echo interpretarDesviacion($estadisticas['desviacion_estandar']); ?>
                        </p>
                        <p class="mb-0">
                            <strong>Distribución de Notas:</strong> 
                            <?php echo interpretarDistribucion($distribucion); ?>
                        </p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-lightbulb me-2"></i>Recomendaciones Pedagógicas</h6>
                        <ul class="mb-0">
                            <?php echo generarRecomendaciones($estadisticas, $analisis_competencias); ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Resultados Individuales -->
        <div class="informe-section">
            <h2 class="mb-4"><i class="fas fa-users me-2"></i>RESULTADOS INDIVIDUALES</h2>
            
            <div class="table-responsive">
                <table class="table-icfes">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Estudiante</th>
                            <th>Puntaje</th>
                            <th>Porcentaje</th>
                            <th>Desempeño</th>
                            <th>Percentil</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT re.*, e.primer_nombre, e.primer_apellido, e.identificacion
                                  FROM examview_resultado_examen re 
                                  JOIN estudiantes e ON re.estudiante_id = e.id 
                                  WHERE re.examen_id = :examen_id 
                                  ORDER BY re.porcentaje DESC";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':examen_id', $examen_id);
                        $stmt->execute();
                        $resultados_individuales = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($resultados_individuales as $index => $resultado): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($resultado['primer_apellido'] . ' ' . $resultado['primer_nombre']); ?></td>
                            <td><?php echo number_format($resultado['puntaje_total'], 1); ?></td>
                            <td><?php echo number_format($resultado['porcentaje'], 1); ?>%</td>
                            <td><span class="badge bg-<?php echo getNivelBadgeColor($resultado['nivel_desempeno']); ?>"><?php echo $resultado['nivel_desempeno']; ?></span></td>
                            <td><?php echo calcularPercentil($resultado['porcentaje'], $resultados_individuales); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gráfico de distribución
        const distribucionCtx = document.getElementById('distribucionChart');
        if (distribucionCtx) {
            new Chart(distribucionCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_column($distribucion, 'label')); ?>,
                    datasets: [{
                        label: 'Cantidad de Estudiantes',
                        data: <?php echo json_encode(array_column($distribucion, 'cantidad')); ?>,
                        backgroundColor: <?php echo json_encode(array_column($distribucion, 'color')); ?>
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    }
                }
            });
        }
        
        // Gráfico de rendimiento
        const rendimientoCtx = document.getElementById('rendimientoChart');
        if (rendimientoCtx) {
            new Chart(rendimientoCtx, {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_column($distribucion, 'label')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($distribucion, 'cantidad')); ?>,
                        backgroundColor: <?php echo json_encode(array_column($distribucion, 'color')); ?>
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
        
        function exportarPDF() {
            window.print();
        }
        
        function exportarExcel() {
            // Implementar exportación a Excel
            alert('Función de exportación a Excel en desarrollo');
        }
    </script>
</body>
</html>

<?php
// Funciones auxiliares
function getCompetenciaColor($porcentaje) {
    if ($porcentaje >= 90) return 'success';
    if ($porcentaje >= 70) return 'info';
    if ($porcentaje >= 50) return 'warning';
    return 'danger';
}

function getNivelBadgeColor($nivel) {
    switch($nivel) {
        case 'Excelente': return 'success';
        case 'Satisfactorio': return 'info';
        default: return 'danger';
    }
}

function calcularMediana($examen_id, $db) {
    $query = "SELECT porcentaje FROM examview_resultado_examen WHERE examen_id = :examen_id ORDER BY porcentaje";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $notas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $count = count($notas);
    if ($count === 0) return 0;
    
    $middle = floor($count / 2);
    if ($count % 2 === 0) {
        return ($notas[$middle - 1] + $notas[$middle]) / 2;
    } else {
        return $notas[$middle];
    }
}

function calcularModa($examen_id, $db) {
    $query = "SELECT porcentaje, COUNT(*) as frecuencia 
              FROM examview_resultado_examen 
              WHERE examen_id = :examen_id 
              GROUP BY porcentaje 
              ORDER BY frecuencia DESC, porcentaje DESC 
              LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['porcentaje'] ?? 0;
}

function interpretarRendimiento($promedio) {
    if ($promedio >= 85) {
        return "El grupo muestra un rendimiento <strong>excelente</strong>, con un promedio de " . number_format($promedio, 1) . "%. Los estudiantes demuestran un dominio sólido de los contenidos evaluados.";
    } elseif ($promedio >= 70) {
        return "El grupo presenta un rendimiento <strong>satisfactorio</strong>, con un promedio de " . number_format($promedio, 1) . "%. La mayoría de los estudiantes han alcanzado los objetivos de aprendizaje.";
    } elseif ($promedio >= 50) {
        return "El grupo tiene un rendimiento <strong>básico</strong>, con un promedio de " . number_format($promedio, 1) . "%. Se requiere refuerzo en las áreas débiles.";
    } else {
        return "El grupo muestra un rendimiento <strong>insuficiente</strong>, con un promedio de " . number_format($promedio, 1) . "%. Es necesario implementar estrategias de recuperación.";
    }
}

function interpretarDesviacion($desviacion) {
    if ($desviacion < 10) {
        return "El grupo es <strong>muy homogéneo</strong>, con una desviación estándar de " . number_format($desviacion, 1) . "%. Los resultados son consistentes entre los estudiantes.";
    } elseif ($desviacion < 20) {
        return "El grupo es <strong>homogéneo</strong>, con una desviación estándar de " . number_format($desviacion, 1) . "%. Existe variabilidad moderada en los resultados.";
    } else {
        return "El grupo es <strong>heterogéneo</strong>, con una desviación estándar de " . number_format($desviacion, 1) . "%. Existe una gran variabilidad en el rendimiento.";
    }
}

function interpretarDistribucion($distribucion) {
    $mayoritario = 0;
    $indexMayoritario = -1;
    
    foreach ($distribucion as $index => $rango) {
        if ($rango['porcentaje'] > $mayoritario) {
            $mayoritario = $rango['porcentaje'];
            $indexMayoritario = $index;
        }
    }
    
    if ($indexMayoritario === 0) {
        return "La mayoría de los estudiantes se encuentran en el rango <strong>Insuficiente</strong>, lo que indica dificultades generalizadas en el aprendizaje.";
    } elseif ($indexMayoritario === 1) {
        return "La mayoría de los estudiantes se encuentran en el rango <strong>Básico</strong>, lo que sugiere que los estudiantes están logrando los aprendizajes mínimos.";
    } elseif ($indexMayoritario === 2) {
        return "La mayoría de los estudiantes se encuentran en el rango <strong>Satisfactorio</strong>, indicando un buen nivel general de logro.";
    } else {
        return "La mayoría de los estudiantes se encuentran en el rango <strong>Excelente</strong>, lo que demuestra un alto nivel de dominio de los contenidos.";
    }
}

function generarRecomendaciones($estadisticas, $competencias) {
    $recomendaciones = [];
    
    // Recomendaciones basadas en el promedio general
    if ($estadisticas['promedio_grupo'] < 50) {
        $recomendaciones[] = "<li>Implementar un plan de refuerzo general para todos los estudiantes.</li>";
        $recomendaciones[] = "<li>Revisar las estrategias de enseñanza utilizadas.</li>";
    } elseif ($estadisticas['promedio_grupo'] < 70) {
        $recomendaciones[] = "<li>Identificar las competencias con menor rendimiento y enfocar en ellas.</li>";
        $recomendaciones[] = "<li>Considerar actividades de recuperación para estudiantes con dificultades.</li>";
    }
    
    // Recomendaciones basadas en la desviación estándar
    if ($estadisticas['desviacion_estandar'] > 20) {
        $recomendaciones[] = "<li>Implementar estrategias de enseñanza diferenciadas para atender la diversidad del grupo.</li>";
        $recomendaciones[] = "<li>Considerar agrupamientos flexibles según el nivel de rendimiento.</li>";
    }
    
    // Recomendaciones específicas por competencia
    foreach ($competencias as $comp) {
        if ($comp['porcentaje_acierto'] < 50) {
            $recomendendaciones[] = "<li>Refuerzar la competencia <strong>" . htmlspecialchars($comp['competencia_nombre']) . "</strong>, que presenta un bajo nivel de dominio.</li>";
        }
    }
    
    if (empty($recomendaciones)) {
        return "<li>Mantener las estrategias actuales que están dando buenos resultados.</li>";
    }
    
    return implode('', $recomendaciones);
}

function calcularPercentil($valor, $array) {
    $count = count($array);
    if ($count === 0) return 0;
    
    $menor = 0;
    foreach ($array as $item) {
        if ($item['porcentaje'] < $valor) {
            $menor++;
        }
    }
    
    return round(($menor / $count) * 100);
}
?>