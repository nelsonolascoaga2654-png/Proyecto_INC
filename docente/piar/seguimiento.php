<?php
// docente/piar/seguimiento.php - Wrapper para el seguimiento (gestionado en admin)
require_once __DIR__ . '/../../bootstrap.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$piar_id = (int)($_GET['piar_id'] ?? 0);
if (!$piar_id) { header('Location: listar.php'); exit(); }
header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/admin/psicologia/piar/seguimiento.php?piar_id=' . $piar_id);
exit;
