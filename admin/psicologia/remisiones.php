<?php
error_reporting(E_ALL); ini_set('display_errors',1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';

if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
require_role('Admin');

 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $page_title = "Remisiones Psicológicas";

try {
    $database = Database::getInstance(); $db = $database->getConnection();
    $vista = $_GET['vista'] ?? 'listar'; $id = $_GET['id'] ?? null;

    $sql = "SELECT r.*, 
            e.primer_nombre, e.primer_apellido, e.identificacion as est_id,
            CONCAT(u.nombre, ' ', u.apellido) as docente_nombre,
            CONCAT(u2.nombre, ' ', u2.apellido) as psicologo_nombre,
            hc.id as historia_id
            FROM psicologia_remisiones r
            JOIN estudiantes e ON r.estudiante_id = e.id
            JOIN usuarios u ON r.docente_remitente_id = u.id
            LEFT JOIN usuarios u2 ON r.psicologo_asignado_id = u2.id
            LEFT JOIN psicologia_historia_clinica hc ON r.estudiante_id = hc.estudiante_id"; // Intenta buscar si ya tiene historia
    $stmt = $db->query($sql);
    $remisiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $estudiantes = $db->query("SELECT id, CONCAT(primer_nombre, ' ', primer_apellido) as nombre FROM estudiantes WHERE estado = 'Matriculado'")->fetchAll();
    $docentes = $db->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre FROM usuarios WHERE rol_id = 2 AND status='Activo'")->fetchAll();
    $psicologos = $db->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre FROM usuarios WHERE rol_id = 4 AND status='Activo'")->fetchAll();

    $remision = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM psicologia_remisiones WHERE id = ?");
        $stmt->execute([$id]); $remision = $stmt->fetch(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) { $remisiones = []; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $sql = "INSERT INTO psicologia_remisiones (estudiante_id, docente_remitente_id, psicologo_asignado_id, motivo_remision, fecha_remision, estado) VALUES (?, ?, ?, ?, ?, ?)";
            $db->prepare($sql)->execute([
                $_POST['estudiante_id'], $_POST['docente_remitente_id'], 
                $_POST['psicologo_asignado_id'], $_POST['motivo_remision'], $_POST['fecha_remision'], 
                $_POST['estado']
            ]);
            $_SESSION['success_message'] = "Remisión creada";
            // Opcional: Si se crea una remisión y no hay historia, podríamos crear una automáticamente o redirigir.
        } elseif ($vista === 'editar' && $id) {
            $sql = "UPDATE psicologia_remisiones SET estudiante_id=?, docente_remitente_id=?, psicologo_asignado_id=?, motivo_remision=?, estado=? WHERE id=?";
            $db->prepare($sql)->execute([$_POST['estudiante_id'], $_POST['docente_remitente_id'], $_POST['psicologo_asignado_id'], $_POST['motivo_remision'], $_POST['estado'], $id]);
            $_SESSION['success_message'] = "Remisión actualizada";
        }
        header("Location: remisiones.php?vista=listar"); exit();
    } catch (Exception $e) { $error = $e->getMessage(); }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title><?php echo $page_title; ?> - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>body{background:#f8f9fa}.card{border:none;border-radius:15px;box-shadow:0 4px 6px rgba(0,0,0,0.1)}.nav-tabs .nav-link.active{color:#F70C19;font-weight:bold;border-top:3px solid #F70C19}</style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php"><i class="fas fa-brain me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong></a>
            <div class="d-flex align-items-center"><span class="text-light me-3"><?php echo $user_name; ?></span><a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a></div>
        </div>
    </nav>
    <div class="container-fluid py-4">
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4"><div class="col-12"><div class="d-flex justify-content-between"><h4><i class="fas fa-list me-2"></i>Remisiones</h4><a href="remisiones.php?vista=crear" class="btn btn-primary"><i class="fas fa-plus"></i> Nueva</a></div></div></div>
            <div class="card"><div class="card-body"><table class="table table-hover">
                <thead><tr><th>Fecha</th><th>Estudiante</th><th>Docente</th><th>Psicólogo</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach ($remisiones as $r): ?>
                    <tr>
                        <td><?php echo $r['fecha_remision']; ?></td>
                        <td><?php echo htmlspecialchars($r['primer_nombre'].' '.$r['primer_apellido']); ?></td>
                        <td><?php echo $r['docente_nombre']; ?></td>
                        <td><?php echo $r['psicologo_nombre'] ?? 'Sin asignar'; ?></td>
                        <td><?php echo htmlspecialchars($r['motivo_remision']); ?></td>
                        <td><span class="badge bg-<?php echo $r['estado']=='Atendido'?'success':'warning'; ?>"><?php echo $r['estado']; ?></span></td>
                        <td>
                            <a href="remisiones.php?vista=editar&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                            <a href="seguimiento.php?remision_id=<?php echo $r['id']; ?>" class="btn btn-sm btn-success" title="Ver Seguimiento"><i class="fas fa-chart-line"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div></div>
        <?php elseif ($vista === 'crear' || $vista === 'editar'): ?>
            <div class="row mb-3"><div class="col-12"><h4><?php echo $vista==='crear'?'Nueva':'Editar'; ?> Remisión</h4></div></div>
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-4 mb-3"><label>Estudiante</label><select class="form-select" name="estudiante_id" required><option value="">Seleccione...</option><?php foreach($estudiantes as $e): ?><option value="<?php echo $e['id']; ?>" <?php echo ($remision['estudiante_id']??'')==$e['id']?'selected':''; ?>><?php echo $e['nombre']; ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 mb-3"><label>Docente Remitente</label><select class="form-select" name="docente_remitente_id" required><option value="">Seleccione...</option><?php foreach($docentes as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo ($remision['docente_remitente_id']??'')==$d['id']?'selected':''; ?>><?php echo $d['nombre']; ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 mb-3"><label>Psicólogo Asignado</label><select class="form-select" name="psicologo_asignado_id" required><option value="">Seleccione...</option><?php foreach($psicologos as $p): ?><option value="<?php echo $p['id']; ?>" <?php echo ($remision['psicologo_asignado_id']??'')==$p['id']?'selected':''; ?>><?php echo $p['nombre']; ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-4 mb-3"><label>Motivo</label><textarea class="form-control" name="motivo_remision" required><?php echo $remision['motivo_remision']??''; ?></textarea></div>
                            <div class="col-md-2 mb-3"><label>Fecha Remisión</label><input type="date" class="form-control" name="fecha_remision" value="<?php echo $remision['fecha_remision']??''; ?>"></div>
                            <div class="col-md-2 mb-3"><label>Estado</label><select class="form-select" name="estado"><option value="Pendiente" <?php echo ($remision['estado']??'')=='Pendiente'?'selected':''; ?>>Pendiente</option><option value="En Proceso" <?php echo ($remision['estado']??'')=='En Proceso'?'selected':''; ?>>En Proceso</option><option value="Atendido" <?php echo ($remision['estado']??'')=='Atendido'?'selected':''; ?>>Atendido</option></select></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Guardar</button> <a href="remisiones.php" class="btn btn-secondary">Cancelar</a>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard"><i class="fas fa-home"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>