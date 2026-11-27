<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// ===================================================================
// VERSIÓN INDEPENDIENTE - NO REQUIERE init.php NI header.php
// ===================================================================

// 1. INICIAR SESIÓN
// 2. CONEXIÓN A LA BASE DE DATOS (CONFIGURA TUS DATOS)
$servidor = "localhost";
$usuario = "root"; // Tu usuario de DB
$password = ""; // Tu contraseña de DB
$basededatos = "cin"; // El nombre de tu base de datos

// Crear conexión
$conn = new mysqli($servidor, $usuario, $password, $basededatos);

// Verificar conexión
if ($conn->connect_error) {
die("Error de conexión: " . $conn->connect_error);
}

// 3. VERIFICACIÓN DE PERMISOS (SIMPLIFICADA)
// La función original 'hasAnyRole' ha sido reemplazada por una comprobación simple.
// Si no tienes un sistema de roles, puedes comentar este bloque para permitir el acceso a cualquiera.
/*
if (!isset($_SESSION['rol_id']) || !in_array($_SESSION['rol_id'], [1, 2])) { // 1=Admin, 2=Coordinador (ajusta los IDs)
$_SESSION['mensaje_tipo'] = 'danger';
$_SESSION['mensaje'] = 'No tienes permisos para acceder a esta sección.';
// Redirige a una página de inicio o login. Ajusta la URL si es necesario.
header('Location: /cin/index.php');
exit;
}
*/

// 4. LÓGICA PRINCIPAL DEL SCRIPT (Sin cambios)

// Procesar filtros de fecha si se enviaron
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-t');

// Obtener estadísticas generales de remisiones
$total_remisiones_query = "SELECT COUNT(*) as total FROM psicologia_remisiones
WHERE fecha_remision BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$total_remisiones_result = $conn->query($total_remisiones_query);
$total_remisiones = $total_remisiones_result->fetch_assoc()['total'];

$remisiones_atendidas_query = "SELECT COUNT(*) as total FROM psicologia_remisiones
WHERE estado IN ('Atendida', 'Cerrada')
AND fecha_remision BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$remisiones_atendidas_result = $conn->query($remisiones_atendidas_query);
$remisiones_atendidas = $remisiones_atendidas_result->fetch_assoc()['total'];

$remisiones_pendientes = $total_remisiones - $remisiones_atendidas;

// Obtener estadísticas de citas agendadas
$citas_agendadas_query = "SELECT COUNT(*) as total FROM psicologia_agenda
WHERE fecha_cita BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$citas_agendadas_result = $conn->query($citas_agendadas_query);
$citas_agendadas = $citas_agendadas_result->fetch_assoc()['total'];

$citas_realizadas_query = "SELECT COUNT(*) as total FROM psicologia_agenda
WHERE estado = 'Realizada'
AND fecha_cita BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$citas_realizadas_result = $conn->query($citas_realizadas_query);
$citas_realizadas = $citas_realizadas_result->fetch_assoc()['total'];

$citas_pendientes = $citas_agendadas - $citas_realizadas;

// Obtener estadísticas por psicólogo
$estadisticas_psicologo = $conn->query("
SELECT
CONCAT_WS(' ', u.nombre, u.apellido) AS psicologo_nombre,
COUNT(r.id) as total_remisiones,
SUM(CASE WHEN r.estado IN ('Atendida', 'Cerrada') THEN 1 ELSE 0 END) as remisiones_atendidas,
COUNT(a.id) as total_citas,
SUM(CASE WHEN a.estado = 'Realizada' THEN 1 ELSE 0 END) as citas_realizadas
FROM usuarios u
LEFT JOIN psicologia_remisiones r ON u.id = r.psicologo_asignado_id
AND r.fecha_remision BETWEEN '$fecha_inicio' AND '$fecha_fin'
LEFT JOIN psicologia_agenda a ON u.id = a.psicologo_id
AND a.fecha_cita BETWEEN '$fecha_inicio' AND '$fecha_fin'
WHERE u.rol_id = 6 -- Rol de psicólogo
GROUP BY u.id, psicologo_nombre
ORDER BY remisiones_atendidas DESC
");

// Obtener estadísticas por mes
$estadisticas_mensuales = $conn->query("
SELECT DATE_FORMAT(fecha_remision, '%Y-%m') as mes,
COUNT(*) as total_remisiones,
SUM(CASE WHEN estado IN ('Atendida', 'Cerrada') THEN 1 ELSE 0 END) as remisiones_atendidas
FROM psicologia_remisiones
WHERE fecha_remision BETWEEN '$fecha_inicio' AND '$fecha_fin'
GROUP BY DATE_FORMAT(fecha_remision, '%Y-%m')
ORDER BY mes DESC
LIMIT 12
");

// Obtener estadísticas por motivo de remisión
$estadisticas_motivo = $conn->query("
SELECT motivo_remision,
COUNT(*) as total,
SUM(CASE WHEN estado IN ('Atendida', 'Cerrada') THEN 1 ELSE 0 END) as atendidas
FROM psicologia_remisiones
WHERE fecha_remision BETWEEN '$fecha_inicio' AND '$fecha_fin'
GROUP BY motivo_remision
ORDER BY total DESC
");

$pageTitle = 'Estadísticas de Psicología';
$conn->close(); // Cerrar la conexión cuando ya no se necesita
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $pageTitle; ?></title>
<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
@media print {
.no-print { display: none; }
.card { border: 1px solid #dee2e6; }
}
</style>
</head>
<body>

<div class="container-fluid">
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom no-print">
<h1 class="h2">
<i class="fas fa-chart-line me-2 text-primary"></i>
<?php echo $pageTitle; ?>
</h1>
<div class="btn-toolbar mb-2 mb-md-0">
<div class="btn-group me-2">
<button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
<i class="fas fa-print me-1"></i>Imprimir
</button>
<button type="button" class="btn btn-sm btn-outline-primary" onclick="exportToExcel()">
<i class="fas fa-file-excel me-1"></i>Exportar
</button>
</div>
</div>
</div>

<!-- Filtros de fecha -->
<div class="card mb-4 no-print">
<div class="card-header">
<h5 class="card-title mb-0">Filtros</h5>
</div>
<div class="card-body">
<form method="GET" action="">
<div class="row">
<div class="col-md-4">
<label for="fecha_inicio" class="form-label">Fecha Inicio</label>
<input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
</div>
<div class="col-md-4">
<label for="fecha_fin" class="form-label">Fecha Fin</label>
<input type="date" class="form-control" id="fecha_fin" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
</div>
<div class="col-md-4 d-flex align-items-end">
<button type="submit" class="btn btn-primary">
<i class="fas fa-filter me-1"></i>Aplicar Filtros
</button>
</div>
</div>
</form>
</div>
</div>

<!-- Tarjetas de estadísticas generales -->
<div class="row mb-4">
<div class="col-md-3">
<div class="card text-white bg-primary">
<div class="card-body">
<h5 class="card-title">Total de Remisiones</h5>
<p class="card-text display-4"><?php echo $total_remisiones; ?></p>
<div class="progress" style="height: 5px;">
<div class="progress-bar" style="width: 100%"></div>
</div>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card text-white bg-success">
<div class="card-body">
<h5 class="card-title">Remisiones Atendidas</h5>
<p class="card-text display-4"><?php echo $remisiones_atendidas; ?></p>
<div class="progress" style="height: 5px;">
<div class="progress-bar" style="width: <?php echo $total_remisiones > 0 ? ($remisiones_atendidas / $total_remisiones * 100) : 0; ?>%"></div>
</div>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card text-white bg-warning">
<div class="card-body">
<h5 class="card-title">Citas Agendadas</h5>
<p class="card-text display-4"><?php echo $citas_agendadas; ?></p>
<div class="progress" style="height: 5px;">
<div class="progress-bar" style="width: 100%"></div>
</div>
</div>
</div>
</div>
<div class="col-md-3">
<div class="card text-white bg-info">
<div class="card-body">
<h5 class="card-title">Citas Realizadas</h5>
<p class="card-text display-4"><?php echo $citas_realizadas; ?></p>
<div class="progress" style="height: 5px;">
<div class="progress-bar" style="width: <?php echo $citas_agendadas > 0 ? ($citas_realizadas / $citas_agendadas * 100) : 0; ?>%"></div>
</div>
</div>
</div>
</div>
</div>

<!-- Gráficos y tablas -->
<div class="row mb-4">
<div class="col-md-6">
<div class="card">
<div class="card-header">
<h5>Porcentaje de Remisiones Atendidas</h5>
</div>
<div class="card-body">
<div class="progress mb-3" style="height: 30px;">
<div class="progress-bar bg-success" role="progressbar"
style="width: <?php echo $total_remisiones > 0 ? ($remisiones_atendidas / $total_remisiones * 100) : 0; ?>%;"
aria-valuenow="<?php echo $total_remisiones > 0 ? ($remisiones_atendidas / $total_remisiones * 100) : 0; ?>"
aria-valuemin="0" aria-valuemax="100">
<?php echo $total_remisiones > 0 ? round($remisiones_atendidas / $total_remisiones * 100, 1) : 0; ?>%
</div>
</div>
<p class="text-center">
<small class="text-muted">De <?php echo $total_remisiones; ?> remisiones, <?php echo $remisiones_atendidas; ?> han sido atendidas.</small>
</p>

<div class="progress mb-3" style="height: 30px;">
<div class="progress-bar bg-info" role="progressbar"
style="width: <?php echo $citas_agendadas > 0 ? ($citas_realizadas / $citas_agendadas * 100) : 0; ?>%;"
aria-valuenow="<?php echo $citas_agendadas > 0 ? ($citas_realizadas / $citas_agendadas * 100) : 0; ?>"
aria-valuemin="0" aria-valuemax="100">
<?php echo $citas_agendadas > 0 ? round($citas_realizadas / $citas_agendadas * 100, 1) : 0; ?>%
</div>
</div>
<p class="text-center">
<small class="text-muted">De <?php echo $citas_agendadas; ?> citas agendadas, <?php echo $citas_realizadas; ?> han sido realizadas.</small>
</p>
</div>
</div>
</div>

<div class="col-md-6">
<div class="card">
<div class="card-header">
<h5>Estadísticas por Psicólogo</h5>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-sm">
<thead>
<tr>
<th>Psicólogo</th>
<th>Remisiones</th>
<th>Atendidas</th>
<th>%</th>
<th>Citas</th>
<th>Realizadas</th>
</tr>
</thead>
<tbody>
<?php if ($estadisticas_psicologo->num_rows > 0): ?>
<?php while ($row = $estadisticas_psicologo->fetch_assoc()): ?>
<tr>
<td><?php echo htmlspecialchars($row['psicologo_nombre']); ?></td>
<td><?php echo $row['total_remisiones']; ?></td>
<td><?php echo $row['remisiones_atendidas']; ?></td>
<td>
<div class="progress" style="height: 20px;">
<div class="progress-bar" role="progressbar"
style="width: <?php echo $row['total_remisiones'] > 0 ? ($row['remisiones_atendidas'] / $row['total_remisiones'] * 100) : 0; ?>%;"
aria-valuenow="<?php echo $row['total_remisiones'] > 0 ? ($row['remisiones_atendidas'] / $row['total_remisiones'] * 100) : 0; ?>"
aria-valuemin="0" aria-valuemax="100">
<?php echo $row['total_remisiones'] > 0 ? round($row['remisiones_atendidas'] / $row['total_remisiones'] * 100, 1) : 0; ?>%
</div>
</div>
</td>
<td><?php echo $row['total_citas']; ?></td>
<td><?php echo $row['citas_realizadas']; ?></td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="6" class="text-center">No hay datos para mostrar en el rango seleccionado.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>

<div class="row mb-4">
<div class="col-md-6">
<div class="card">
<div class="card-header">
<h5>Estadísticas Mensuales</h5>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table">
<thead>
<tr>
<th>Mes</th>
<th>Total Remisiones</th>
<th>Atendidas</th>
<th>Pendientes</th>
<th>% Atendidas</th>
</tr>
</thead>
<tbody>
<?php if ($estadisticas_mensuales->num_rows > 0): ?>
<?php while ($row = $estadisticas_mensuales->fetch_assoc()): ?>
<tr>
<td><?php echo strftime('%B %Y', strtotime($row['mes'] . '-01')); ?></td>
<td><?php echo $row['total_remisiones']; ?></td>
<td><?php echo $row['remisiones_atendidas']; ?></td>
<td><?php echo $row['total_remisiones'] - $row['remisiones_atendidas']; ?></td>
<td>
<div class="progress" style="height: 20px;">
<div class="progress-bar" role="progressbar"
style="width: <?php echo $row['total_remisiones'] > 0 ? ($row['remisiones_atendidas'] / $row['total_remisiones'] * 100) : 0; ?>%;"
aria-valuenow="<?php echo $row['total_remisiones'] > 0 ? ($row['remisiones_atendidas'] / $row['total_remisiones'] * 100) : 0; ?>"
aria-valuemin="0" aria-valuemax="100">
<?php echo $row['total_remisiones'] > 0 ? round($row['remisiones_atendidas'] / $row['total_remisiones'] * 100, 1) : 0; ?>%
</div>
</div>
</td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="5" class="text-center">No hay datos para mostrar en el rango seleccionado.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>

<div class="col-md-6">
<div class="card">
<div class="card-header">
<h5>Remisiones por Motivo</h5>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table">
<thead>
<tr>
<th>Motivo</th>
<th>Total</th>
<th>Atendidas</th>
<th>% Atendidas</th>
</tr>
</thead>
<tbody>
<?php if ($estadisticas_motivo->num_rows > 0): ?>
<?php while ($row = $estadisticas_motivo->fetch_assoc()): ?>
<tr>
<td><?php echo htmlspecialchars($row['motivo_remision']); ?></td>
<td><?php echo $row['total']; ?></td>
<td><?php echo $row['atendidas']; ?></td>
<td>
<div class="progress" style="height: 20px;">
<div class="progress-bar" role="progressbar"
style="width: <?php echo $row['total'] > 0 ? ($row['atendidas'] / $row['total'] * 100) : 0; ?>%;"
aria-valuenow="<?php echo $row['total'] > 0 ? ($row['atendidas'] / $row['total'] * 100) : 0; ?>"
aria-valuemin="0" aria-valuemax="100">
<?php echo $row['total'] > 0 ? round($row['atendidas'] / $row['total'] * 100, 1) : 0; ?>%
</div>
</div>
</td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="4" class="text-center">No hay datos para mostrar en el rango seleccionado.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function exportToExcel() {
// Función para exportar a Excel (requiere implementación adicional)
alert('Función de exportación a Excel en desarrollo');
}
</script>

</body>
</html>