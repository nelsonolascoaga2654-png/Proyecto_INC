<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Iniciar sesión
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

// Verificar permisos
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin' && $user_role !== 'psicologo') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permisos insuficientes']);
    exit();
}

// Conexión a la base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Obtener ID del informe
 $informe_id = $_GET['id'] ?? 0;

if (empty($informe_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de informe no proporcionado']);
    exit();
}

// Obtener información del informe
 $query = "SELECT ie.*, e.primer_nombre, e.primer_apellido, e.segundo_apellido, 
                 u.nombre as psicologo_nombre
          FROM psicologia_informes_estudiante ie
          LEFT JOIN estudiantes e ON ie.estudiante_id = e.id
          LEFT JOIN usuarios u ON ie.psicologo_id = u.id
          WHERE ie.id = :informe_id";
 $stmt = $db->prepare($query);
 $stmt->bindParam(':informe_id', $informe_id);
 $stmt->execute();
 $informe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$informe) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Informe no encontrado']);
    exit();
}

// Generar HTML del informe
 $html = '
<div class="informe-preview">
    <div class="informe-header text-center">
        <h3>INFORME PSICOLÓGICO INTEGRAL</h3>
        <h4>' . htmlspecialchars($informe['tipo_informe']) . '</h4>
        <p>COLEGIO INTEGRAL DEL NORTE</p>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-6">
            <p><strong>Estudiante:</strong> ' . htmlspecialchars($informe['primer_apellido'] . ' ' . 
                  ($informe['segundo_apellido'] ? $informe['segundo_apellido'] . ' ' : '') . 
                  $informe['primer_nombre']) . '</p>
        </div>
        <div class="col-md-6">
            <p><strong>Fecha del Informe:</strong> ' . date('d/m/Y', strtotime($informe['fecha_informe'])) . '</p>
        </div>
    </div>
    
    <div class="row mb-4">
        <div class="col-md-6">
            <p><strong>Elaborado por:</strong> ' . htmlspecialchars($informe['psicologo_nombre']) . '</p>
        </div>
        <div class="col-md-6">
            <p><strong>Estado:</strong> <span class="badge bg-' . ($informe['estado'] == 'Finalizado' ? 'success' : 'secondary') . '">' . htmlspecialchars($informe['estado']) . '</span></p>
        </div>
    </div>
    
    <div class="informe-section">
        <h5>Resumen Ejecutivo</h5>
        <p>' . nl2br(htmlspecialchars($informe['resumen_ejecutivo'])) . '</p>
    </div>
    
    <div class="informe-section">
        <h5>Antecedentes Relevantes</h5>
        <p>' . nl2br(htmlspecialchars($informe['antecedentes_relevantes'] ?? 'No se registraron antecedentes relevantes')) . '</p>
    </div>
    
    <div class="informe-section">
        <h5>Evaluaciones Realizadas</h5>
        <p>' . nl2br(htmlspecialchars($informe['evaluaciones_realizadas'] ?? 'No se registraron evaluaciones')) . '</p>
    </div>
    
    <div class="informe-section">
        <h5>Diagnósticos</h5>
        <p>' . nl2br(htmlspecialchars($informe['diagnosticos'] ?? 'No se registraron diagnósticos')) . '</p>
    </div>
    
    <div class="informe-section">
        <h5>Plan de Intervención</h5>
        <p>' . nl2br(htmlspecialchars($informe['plan_intervencion'] ?? 'No se registró un plan de intervención')) . '</p>
    </div>
    
    <div class="informe-section">
        <h5>Recomendaciones</h5>
        <p>' . nl2br(htmlspecialchars($informe['recomendaciones'] ?? 'No se registraron recomendaciones')) . '</p>
    </div>';

// Agregar documentos adjuntos si existen
if ($informe['documentos_adjuntos']) {
    $documentos = json_decode($informe['documentos_adjuntos'], true);
    if (!empty($documentos)) {
        $html .= '
    <div class="informe-section">
        <h5>Documentos Adjuntos</h5>
        <ul>';
        foreach ($documentos as $documento) {
            $html .= '<li><a href="../../uploads/psicologia/informes/' . $documento['nombre_archivo'] . '" target="_blank">' . htmlspecialchars($documento['nombre_original']) . '</a></li>';
        }
        $html .= '</ul>
    </div>';
    }
}

 $html .= '
    <div class="informe-footer mt-5 text-center">
        <p>______________________________</p>
        <p>Firma del Psicólogo</p>
        <p>' . htmlspecialchars($informe['psicologo_nombre']) . '</p>
    </div>
</div>';

echo json_encode(['success' => true, 'html' => $html]);
?>