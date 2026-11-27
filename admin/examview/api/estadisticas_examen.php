<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $accion = isset($_GET['accion']) ? $_GET['accion'] : '';
    $examen_id = isset($_GET['examen_id']) ? $_GET['examen_id'] : 0;
    
    switch ($accion) {
        case 'estadisticas_generales':
            echo json_encode(obtenerEstadisticasGenerales($db, $examen_id));
            break;
            
        case 'analisis_competencias':
            echo json_encode(obtenerAnalisisCompetencias($db, $examen_id));
            break;
            
        case 'distribucion_notas':
            echo json_encode(obtenerDistribucionNotas($db, $examen_id));
            break;
            
        case 'tendencia_temporal':
            echo json_encode(obtenerTendenciaTemporal($db, $examen_id));
            break;
            
        case 'comparacion_grupos':
            $grado_id = isset($_GET['grado_id']) ? $_GET['grado_id'] : 0;
            echo json_encode(obtenerComparacionGrupos($db, $examen_id, $grado_id));
            break;
            
        default:
            echo json_encode(['error' => 'Acción no válida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

function obtenerEstadisticasGenerales($db, $examen_id) {
    $query = "SELECT 
                     COUNT(*) as total_estudiantes,
                     AVG(porcentaje) as promedio_grupo,
                     STDDEV(porcentaje) as desviacion_estandar,
                     MAX(porcentaje) as nota_maxima,
                     MIN(porcentaje) as nota_minima,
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
    
    // Calcular percentiles
    $query = "SELECT porcentaje FROM examview_resultado_examen WHERE examen_id = :examen_id ORDER BY porcentaje";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    $notas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $estadisticas['percentil_25'] = calcularPercentil($notas, 25);
    $estadisticas['percentil_50'] = calcularPercentil($notas, 50);
    $estadisticas['percentil_75'] = calcularPercentil($notas, 75);
    
    return $estadisticas;
}

function obtenerAnalisisCompetencias($db, $examen_id) {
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
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerDistribucionNotas($db, $examen_id) {
    $query = "SELECT 
                     CASE 
                         WHEN porcentaje >= 90 THEN 'Excelente'
                         WHEN porcentaje >= 70 THEN 'Satisfactorio'
                         WHEN porcentaje >= 50 THEN 'Básico'
                         ELSE 'Insuficiente'
                     END as categoria,
                     COUNT(*) as cantidad
              FROM examview_resultado_examen 
              WHERE examen_id = :examen_id
              GROUP BY categoria
              ORDER BY MIN(porcentaje) DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Asegurar que todas las categorías estén presentes
    $categorias = ['Excelente', 'Satisfactorio', 'Básico', 'Insuficiente'];
    $distribucion = [];
    
    foreach ($categorias as $cat) {
        $encontrado = false;
        foreach ($resultados as $res) {
            if ($res['categoria'] === $cat) {
                $distribucion[] = $res;
                $encontrado = true;
                break;
            }
        }
        if (!$encontrado) {
            $distribucion[] = ['categoria' => $cat, 'cantidad' => 0];
        }
    }
    
    return $distribucion;
}

function obtenerTendenciaTemporal($db, $examen_id) {
    $query = "SELECT DATE(fecha_finalizacion) as fecha, 
                     AVG(porcentaje) as promedio_diario,
                     COUNT(*) as estudiantes_dia
              FROM examview_resultado_examen 
              WHERE examen_id = :examen_id 
              AND fecha_finalizacion IS NOT NULL
              GROUP BY DATE(fecha_finalizacion)
              ORDER BY fecha";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerComparacionGrupos($db, $examen_id, $grado_id) {
    $query = "SELECT g.nombre as grupo_nombre,
                     AVG(re.porcentaje) as promedio_grupo,
                     COUNT(re.estudiante_id) as total_estudiantes,
                     STDDEV(re.porcentaje) as desviacion_grupo
              FROM examview_resultado_examen re
              JOIN estudiantes e ON re.estudiante_id = e.id
              JOIN grupos g ON e.grupo_id = g.id
              WHERE re.examen_id = :examen_id AND e.grado_id = :grado_id
              GROUP BY g.id
              ORDER BY promedio_grupo DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':examen_id', $examen_id);
    $stmt->bindParam(':grado_id', $grado_id);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function calcularPercentil($array, $percentil) {
    sort($array);
    $index = ($percentil / 100) * (count($array) - 1);
    return $array[ceil($index) - 1];
}
?>