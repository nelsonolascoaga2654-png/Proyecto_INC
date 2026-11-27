<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Iniciar sesión
// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit();
}

// Verificar rol
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin' && $user_role !== 'docente') {
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Procesar importación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo'])) {
    $formato = $_POST['formato'] ?? '';
    $archivo = $_FILES['archivo'];
    
    // Validar archivo
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'mensaje' => 'Error al subir el archivo: ' . $archivo['error']]);
        exit();
    }
    
    // Leer contenido del archivo
    $contenido = file_get_contents($archivo['tmp_name']);
    if (!$contenido) {
        echo json_encode(['success' => false, 'mensaje' => 'No se pudo leer el contenido del archivo']);
        exit();
    }
    
    $preguntas = [];
    $errores = [];
    
    try {
        switch ($formato) {
            case 'json':
                $preguntas = procesarJSON($contenido);
                break;
            case 'csv':
                $preguntas = procesarCSV($contenido);
                break;
            case 'xml':
                $preguntas = procesarXML($contenido);
                break;
            case 'excel':
            case 'xlsx':
                $preguntas = procesarExcel($archivo['tmp_name']);
                break;
            default:
                throw new Exception('Formato no soportado');
        }
        
        // Validar preguntas
        $preguntas_validas = [];
        foreach ($preguntas as $index => $pregunta) {
            $validacion = validarPregunta($pregunta, $index + 1);
            if ($validacion['valido']) {
                $preguntas_validas[] = $validacion['datos'];
            } else {
                $errores[] = $validacion['error'];
            }
        }
        
        // Insertar preguntas válidas en la base de datos
        $importadas = 0;
        $con_errores = 0;
        
        if (!empty($preguntas_validas)) {
            $db->beginTransaction();
            
            try {
                foreach ($preguntas_validas as $pregunta) {
                    $query = "INSERT INTO examview_banco_preguntas 
                              (area_id, competencia_id, componente_id, grado_id, enunciado, opcion_a, opcion_b, opcion_c, opcion_d, 
                               respuesta_correcta, dificultad, tipo_pregunta, justificacion, estado, creado_por) 
                              VALUES 
                              (:area_id, :competencia_id, :componente_id, :grado_id, :enunciado, :opcion_a, :opcion_b, :opcion_c, :opcion_d, 
                               :respuesta_correcta, :dificultad, :tipo_pregunta, :justificacion, :estado, :creado_por)";
                    
                    $stmt = $db->prepare($query);
                    
                    $stmt->bindParam(':area_id', $pregunta['area_id']);
                    $stmt->bindParam(':competencia_id', $pregunta['competencia_id']);
                    $stmt->bindParam(':componente_id', $pregunta['componente_id']);
                    $stmt->bindParam(':grado_id', $pregunta['grado_id']);
                    $stmt->bindParam(':enunciado', $pregunta['enunciado']);
                    $stmt->bindParam(':opcion_a', $pregunta['opcion_a']);
                    $stmt->bindParam(':opcion_b', $pregunta['opcion_b']);
                    $stmt->bindParam(':opcion_c', $pregunta['opcion_c']);
                    $stmt->bindParam(':opcion_d', $pregunta['opcion_d']);
                    $stmt->bindParam(':respuesta_correcta', $pregunta['respuesta_correcta']);
                    $stmt->bindParam(':dificultad', $pregunta['dificultad']);
                    $stmt->bindParam(':tipo_pregunta', $pregunta['tipo_pregunta']);
                    $stmt->bindParam(':justificacion', $pregunta['justificacion']);
                    $stmt->bindParam(':estado', $pregunta['estado']);
                    $stmt->bindParam(':creado_por', $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $importadas++;
                    } else {
                        $con_errores++;
                    }
                }
                
                $db->commit();
            } catch (Exception $e) {
                $db->rollBack();
                throw new Exception('Error al insertar preguntas: ' . $e->getMessage());
            }
        }
        
        echo json_encode([
            'success' => true,
            'mensaje' => 'Importación procesada correctamente',
            'importadas' => $importadas,
            'con_errores' => $con_errores,
            'errores' => $errores
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'mensaje' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'mensaje' => 'No se recibió ningún archivo']);
}

// Función para procesar JSON
function procesarJSON($contenido) {
    $datos = json_decode($contenido, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Error al procesar JSON: ' . json_last_error_msg());
    }
    
    if (!is_array($datos)) {
        throw new Exception('El archivo JSON debe contener un array de preguntas');
    }
    
    return $datos;
}

// Función para procesar CSV
function procesarCSV($contenido) {
    $lineas = explode("\n", $contenido);
    if (empty($lineas)) {
        throw new Exception('El archivo CSV está vacío');
    }
    
    // Obtener cabeceras
    $cabeceras = str_getcsv($lineas[0]);
    $preguntas = [];
    
    // Procesar cada línea (excepto la primera que son las cabeceras)
    for ($i = 1; $i < count($lineas); $i++) {
        if (empty(trim($lineas[$i]))) continue;
        
        $valores = str_getcsv($lineas[$i]);
        if (count($valores) !== count($cabeceras)) {
            throw new Exception("Error en la línea {$i}: número de columnas incorrecto");
        }
        
        $pregunta = [];
        foreach ($cabeceras as $index => $cabecera) {
            $pregunta[$cabecera] = $valores[$index] ?? '';
        }
        
        $preguntas[] = $pregunta;
    }
    
    return $preguntas;
}

// Función para procesar XML
function procesarXML($contenido) {
    $xml = simplexml_load_string($contenido);
    
    if (!$xml) {
        throw new Exception('Error al procesar XML: formato inválido');
    }
    
    $preguntas = [];
    
    foreach ($xml->pregunta as $pregunta_xml) {
        $pregunta = [];
        
        foreach ($pregunta_xml->children() as $campo => $valor) {
            $pregunta[$campo] = (string)$valor;
        }
        
        $preguntas[] = $pregunta;
    }
    
    return $preguntas;
}

// Función para validar una pregunta
function validarPregunta($pregunta, $numero_fila) {
    // Campos obligatorios
    $campos_obligatorios = ['area_id', 'competencia_id', 'componente_id', 'grado_id', 'enunciado', 'opcion_a', 'opcion_b', 'respuesta_correcta'];
    
    foreach ($campos_obligatorios as $campo) {
        if (empty($pregunta[$campo])) {
            return [
                'valido' => false,
                'error' => "Fila {$numero_fila}: El campo '{$campo}' es obligatorio"
            ];
        }
    }
    
    // Validar que respuesta_correcta sea A, B, C o D
    if (!in_array($pregunta['respuesta_correcta'], ['A', 'B', 'C', 'D'])) {
        return [
            'valido' => false,
            'error' => "Fila {$numero_fila}: La respuesta correcta debe ser A, B, C o D"
        ];
    }
    
    // Validar dificultad
    if (!empty($pregunta['dificultad']) && !in_array($pregunta['dificultad'], ['Baja', 'Media', 'Alta'])) {
        return [
            'valido' => false,
            'error' => "Fila {$numero_fila}: La dificultad debe ser Baja, Media o Alta"
        ];
    }
    
    // Validar tipo_pregunta
    if (!empty($pregunta['tipo_pregunta']) && !in_array($pregunta['tipo_pregunta'], ['Selección Múltiple', 'Falso/Verdadero', 'Completar', 'Emparejamiento'])) {
        return [
            'valido' => false,
            'error' => "Fila {$numero_fila}: El tipo de pregunta debe ser Selección Múltiple, Falso/Verdadero, Completar o Emparejamiento"
        ];
    }
    
    // Validar estado
    if (!empty($pregunta['estado']) && !in_array($pregunta['estado'], ['Activa', 'Inactiva', 'Revisión'])) {
        return [
            'valido' => false,
            'error' => "Fila {$numero_fila}: El estado debe ser Activa, Inactiva o Revisión"
        ];
    }
    
    // Establecer valores por defecto
    $pregunta['opcion_c'] = $pregunta['opcion_c'] ?? '';
    $pregunta['opcion_d'] = $pregunta['opcion_d'] ?? '';
    $pregunta['dificultad'] = $pregunta['dificultad'] ?? 'Media';
    $pregunta['tipo_pregunta'] = $pregunta['tipo_pregunta'] ?? 'Selección Múltiple';
    $pregunta['justificacion'] = $pregunta['justificacion'] ?? '';
    $pregunta['estado'] = $pregunta['estado'] ?? 'Activa';
    
    return [
        'valido' => true,
        'datos' => $pregunta
    ];
}

// Función para procesar Excel (.xlsx) — usa PhpSpreadsheet si está disponible
function procesarExcel($ruta_archivo) {
    // Intentar con PhpSpreadsheet (recomendado)
    if (class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory') || file_exists(__DIR__ . '/../../vendor/autoload.php')) {
        @include_once __DIR__ . '/../../vendor/autoload.php';
        if (class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory')) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($ruta_archivo);
            // Buscar la hoja "Banco de Preguntas" o usar la activa
            $sheet = null;
            foreach ($spreadsheet->getAllNames() as $name) {
                if (stripos($name, 'banco') !== false) {
                    $sheet = $spreadsheet->getSheetByName($name);
                    break;
                }
            }
            if (!$sheet) $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
            return rowsToPreguntas($rows);
        }
    }
    // Fallback: si el archivo es Excel pero no hay PhpSpreadsheet, dar mensaje claro
    $ext = strtolower(pathinfo($ruta_archivo, PATHINFO_EXTENSION));
    if ($ext === 'xlsx' || $ext === 'xls') {
        throw new Exception('Para importar archivos Excel (.xlsx) se requiere la librería PhpSpreadsheet. Si tu hosting no la tiene, usa el formato CSV (también generado desde Excel: Guardar como > CSV).');
    }
    // Si llegamos aquí, probablemente es CSV mal clasificado
    $contenido = file_get_contents($ruta_archivo);
    return procesarCSV($contenido);
}

// Función auxiliar: convertir filas (incluyendo cabecera) en array de preguntas
function rowsToPreguntas($rows) {
    if (empty($rows)) return [];
    $cabeceras = $rows[0];
    $preguntas = [];
    for ($i = 1; $i < count($rows); $i++) {
        if (empty(array_filter($rows[$i]))) continue; // saltar filas vacías
        $pregunta = [];
        foreach ($cabeceras as $index => $cabecera) {
            $cabecera_limpia = trim(strtolower($cabecera));
            $pregunta[$cabecera_limpia] = $rows[$i][$index] ?? '';
        }
        $preguntas[] = $pregunta;
    }
    return $preguntas;
}
?>