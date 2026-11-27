<?php
// docente/piar/anexo3.php - Wrapper para el Anexo 3 (gestionar en admin)
require_once __DIR__ . '/../../bootstrap.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
$piar_id = (int)($_GET['piar_id'] ?? 0);
if (!$piar_id) { header('Location: listar.php'); exit(); }
header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/admin/psicologia/piar/gestion_piar.php?vista=editar&id=' . $piar_id . '#anexo3');
exit;
