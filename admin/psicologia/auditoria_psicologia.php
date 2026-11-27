<?php
/**
 * Sistema de auditoría para el módulo de psicología
 * Registra todos los accesos a información confidencial
 */

require_once '../../config/database.php';
require_once 'configuracion_uploads.php';

/**
 * Función para registrar acceso a información confidencial
 * @param int $usuario_id ID del usuario que accede
 * @param int $info_id ID de la información confidencial
 * @param string $accion Acción realizada (ver, editar, eliminar)
 * @param string $detalles Detalles adicionales
 * @return bool True si se registró correctamente
 */
function registrarAccesoConfidencial($usuario_id, $info_id, $accion, $detalles = '') {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    try {
        $query = "INSERT INTO auditoria_psicologia (usuario_id, info_confidencial_id, accion, detalles, fecha_acceso, ip_address) 
                  VALUES (:usuario_id, :info_confidencial_id, :accion, :detalles, NOW(), :ip_address)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->bindParam(':info_confidencial_id', $info_id);
        $stmt->bindParam(':accion', $accion);
        $stmt->bindParam(':detalles', $detalles);
        $stmt->bindValue(':ip_address', $_SERVER['REMOTE_ADDR']);
        
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Error al registrar acceso confidencial: " . $e->getMessage());
        return false;
    }
}

/**
 * Función para obtener el historial de acceso a información confidencial
 * @param int $info_id ID de la información confidencial
 * @return array Array con el historial de accesos
 */
function obtenerHistorialAccesoConfidencial($info_id) {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    try {
        $query = "SELECT a.*, u.nombre as usuario_nombre 
                  FROM auditoria_psicologia a
                  LEFT JOIN usuarios u ON a.usuario_id = u.id
                  WHERE a.info_confidencial_id = :info_id
                  ORDER BY a.fecha_acceso DESC";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':info_confidencial_id', $info_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error al obtener historial de acceso: " . $e->getMessage());
        return [];
    }
}

/**
 * Función para generar reporte de auditoría
 * @param int $info_id ID de la información confidencial
 * @return string HTML del reporte
 */
function generarReporteAuditoria($info_id) {
    $historial = obtenerHistorialAccesoConfidencial($info_id);
    
    if (empty($historial)) {
        return '<p>No hay registros de auditoría para esta información.</p>';
    }
    
    $html = '<div class="table-responsive">';
    $html .= '<table class="table table-striped">';
    $html .= '<thead>';
    $html .= '<tr>';
    $html .= '<th>Fecha y Hora</th>';
    $html .= '<th>Usuario</th>';
    $html .= '<th>Acción</th>';
    $html .= '<th>Dirección IP</th>';
    $html .= '<th>Detalles</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';
    
    foreach ($historial as $registro) {
        $html .= '<tr>';
        $html .= '<td>' . date('d/m/Y H:i:s', strtotime($registro['fecha_acceso'])) . '</td>';
        $html .= '<td>' . htmlspecialchars($registro['usuario_nombre']) . '</td>';
        $html .= '<td><span class="badge bg-info">' . htmlspecialchars($registro['accion']) . '</span></td>';
        $html .= '<td>' . htmlspecialchars($registro['ip_address']) . '</td>';
        $html .= '<td>' . htmlspecialchars($registro['detalles'] ?? '-') . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</tbody>';
    $html .= '</table>';
    $html .= '</div>';
    
    return $html;
}
?>