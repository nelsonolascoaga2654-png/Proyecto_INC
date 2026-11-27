<?php
/**
 * Funciones auxiliares del sistema CIN
 */

/**
 * Verifica si el usuario ha iniciado sesión. Si no, lo redirige al login.
 */
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../index.php');
        exit();
    }
}

/**
 * Verifica si el usuario tiene uno de los roles permitidos. Si no, lo redirige.
 * @param array $allowed_roles Array con los nombres de los roles permitidos.
 */
function requireRole($allowed_roles) {
    if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], $allowed_roles)) {
        header('Location: unauthorized.php');
        exit();
    }
}

/**
 * Obtiene el nombre completo del usuario desde la sesión.
 */
function getCurrentUserName() {
    return $_SESSION['user_name'] ?? 'Usuario';
}

/**
 * Formatea una fecha a un formato legible (día/mes/año).
 */
function formatDate($date) {
    if (!$date) return 'N/A';
    return date('d/m/Y', strtotime($date));
}

/**
 * Limpia los datos de entrada para prevenir inyección de código (XSS).
 */
function cleanInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Convierte un valor numérico a categoría según el SIEE
 */
function convertirANacional($valor, $siee_id = 1) {
    // Implementar lógica de conversión según el SIEE
    if ($valor >= 95) return 'SUPERIOR';
    if ($valor >= 80) return 'ALTO';
    if ($valor >= 60) return 'BASICO';
    return 'BAJO';
}

/**
 * Registra una actividad en el log
 */
function logActivity($message, $user_id = null) {
    $user_id = $user_id ?? ($_SESSION['user_id'] ?? 'Sistema');
    error_log("Activity [User:$user_id]: " . $message);
}
?>