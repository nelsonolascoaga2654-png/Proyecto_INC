<?php
require_once 'bootstrap.php';

// Registrar acción de logout si el usuario está logueado
if (is_logged_in()) {
    log_action($_SESSION['user_id'], 'Cierre de sesión', "Logout desde IP: " . $_SERVER['REMOTE_ADDR']);
}

// Cerrar sesión de forma segura
secure_logout();

// Redirigir al login
header("Location: login.php");
exit();
?>