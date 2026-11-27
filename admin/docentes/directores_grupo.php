<?php
// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';

if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
require_role('Admin');

 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $page_title = "Directores de Grupo";

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    $sql = "SELECT dg.*, 
            CONCAT(u.nombre, ' ', u.apellido) as docente_nombre,
            g.nombre as grado_nombre,
            gr.nombre as grupo_nombre,
            s.nombre as sede_nombre,
            j.nombre as jornada_nombre
            FROM directores_grupo dg
            JOIN usuarios u ON dg.usuario_id = u.id
            JOIN grados g ON dg.grado_id = g.id
            JOIN grupos gr ON dg.grupo_id = gr.id
            JOIN sede s ON dg.sede_id = s.id
            JOIN jornada j ON dg.jornada_id = j.id";
    $stmt = $db->query($sql);
    $directores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Datos selects
    $stmt = $db->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre_completo FROM usuarios WHERE rol_id = 2 AND status = 'Activo'");
    $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM sede");
    $sedes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM jornada");
    $jornadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM grados");
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM grupos");
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $director = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM directores_grupo WHERE id = ?");
        $stmt->execute([$id]);
        $director = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $directores = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO directores_grupo (sede_id, jornada_id, grado_id, grupo_id, usuario_id, anio_academico) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['sede_id'], $_POST['jornada_id'], $_POST['grado_id'], $_POST['grupo_id'], $_POST['usuario_id'], $_POST['anio_academico']]);
            $_SESSION['success_message'] = "Director asignado";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE directores_grupo SET sede_id=?, jornada_id=?, grado_id=?, grupo_id=?, usuario_id=?, anio_academico=? WHERE id=?");
            $stmt->execute([$_POST['sede_id'], $_POST['jornada_id'], $_POST['grado_id'], $_POST['grupo_id'], $_POST['usuario_id'], $_POST['anio_academico'], $id]);
            $_SESSION['success_message'] = "Director actualizado";
        }
        header("Location: directores_grupo.php?vista=listar"); exit();
    } catch (Exception $e) { $error_message = $e->getMessage(); }
}

if ($vista === 'eliminar' && $id) {
    try {
        $db->prepare("DELETE FROM directores_grupo WHERE id=?")->execute([$id]);
        $_SESSION['success_message'] = "Asignación eliminada";
        header("Location: directores_grupo.php?vista=listar"); exit();
    } catch (Exception $e) { $error_message = $e->getMessage(); }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>body{background-color:#f8f9fa}.card{border:none;border-radius:15px;box-shadow:0 4px 6px rgba(0,0,0,0.1)}.btn-dashboard{position:fixed;bottom:20px;right:20px;z-index:1000}.navbar{box-shadow:0 2px 4px rgba(0,0,0,0.1)}.form-label{font-weight:600;color:#495057}</style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php"><i class="fas fa-user-tie me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong></a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3"><?php echo $user_name; ?></span>
                <a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>
    </nav>
    <div class="container-fluid py-4">
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4"><div class="col-12"><div class="d-flex justify-content-between align-items-center"><h4><i class="fas fa-list me-2"></i>Directores de Grupo</h4><a href="directores_grupo.php?vista=crear" class="btn btn-primary"><i class="fas fa-plus"></i> Asignar Director</a></div></div></div>
            <?php if(isset($_SESSION['success_message'])): ?><div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><table class="table table-striped"><thead><tr><th>Año</th><th>Director</th><th>Grado</th><th>Grupo</th><th>Sede/Jornada</th><th>Acciones</th></tr></thead><tbody>
                <?php foreach ($directores as $d): ?>
                <tr><td><?php echo htmlspecialchars($d['anio_academico']); ?></td><td><?php echo htmlspecialchars($d['docente_nombre']); ?></td><td><?php echo htmlspecialchars($d['grado_nombre']); ?></td><td><?php echo htmlspecialchars($d['grupo_nombre']); ?></td><td><?php echo htmlspecialchars($d['sede_nombre']) . ' / ' . htmlspecialchars($d['jornada_nombre']); ?></td><td>
                    <a href="directores_grupo.php?vista=editar&id=<?php echo $d['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    <a href="directores_grupo.php?vista=eliminar&id=<?php echo $d['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar?')"><i class="fas fa-trash"></i></a>
                </td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        <?php elseif ($vista === 'crear' || $vista === 'editar'): ?>
            <h4><?php echo $vista === 'crear' ? 'Asignar' : 'Editar'; ?> Director de Grupo</h4>
            <div class="card"><div class="card-body"><form method="POST">
                <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Año Académico</label><input type="text" class="form-control" name="anio_academico" value="<?php echo $director['anio_academico']??date('Y'); ?>" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Docente</label><select class="form-select" name="usuario_id" required>
                    <option value="">Seleccione...</option><?php foreach($docentes as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo ($director['usuario_id']??'')==$d['id']?'selected':''; ?>><?php echo htmlspecialchars($d['nombre_completo']); ?></option><?php endforeach; ?>
                </select></div></div>
                <div class="row"><div class="col-md-3 mb-3"><label class="form-label">Sede</label><select class="form-select" name="sede_id" required><option value="">...</option><?php foreach($sedes as $s): ?><option value="<?php echo $s['id']; ?>" <?php echo ($director['sede_id']??'')==$s['id']?'selected':''; ?>><?php echo $s['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Jornada</label><select class="form-select" name="jornada_id" required><option value="">...</option><?php foreach($jornadas as $j): ?><option value="<?php echo $j['id']; ?>" <?php echo ($director['jornada_id']??'')==$j['id']?'selected':''; ?>><?php echo $j['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Grado</label><select class="form-select" name="grado_id" required><option value="">...</option><?php foreach($grados as $g): ?><option value="<?php echo $g['id']; ?>" <?php echo ($director['grado_id']??'')==$g['id']?'selected':''; ?>><?php echo $g['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Grupo</label><select class="form-select" name="grupo_id" required><option value="">...</option><?php foreach($grupos as $g): ?><option value="<?php echo $g['id']; ?>" <?php echo ($director['grupo_id']??'')==$g['id']?'selected':''; ?>><?php echo $g['nombre']; ?></option><?php endforeach; ?></select></div>
                </div>
                <button type="submit" class="btn btn-primary">Guardar</button> <a href="directores_grupo.php?vista=listar" class="btn btn-secondary">Cancelar</a>
            </form></div></div>
        <?php endif; ?>
    </div>
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle"><i class="fas fa-home"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>