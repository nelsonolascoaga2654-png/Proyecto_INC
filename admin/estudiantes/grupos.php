<?php
error_reporting(E_ALL); ini_set('display_errors', 1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));
require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
require_role('Admin');

 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $page_title = "Grupos y Cursos";

try {
    $database = Database::getInstance(); $db = $database->getConnection();
    $vista = $_GET['vista'] ?? 'listar'; $id = $_GET['id'] ?? null;
    $sql = "SELECT g.*, s.nombre as sede_nombre, j.nombre as jornada_nombre, gr.nombre as grado_nombre 
            FROM grupos g 
            LEFT JOIN sede s ON g.sede_id = s.id 
            LEFT JOIN jornada j ON g.jornada_id = j.id 
            LEFT JOIN grados gr ON g.grado_id = gr.id";
    $stmt = $db->query($sql); $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $sedes = $db->query("SELECT * FROM sede")->fetchAll();
    $jornadas = $db->query("SELECT * FROM jornada")->fetchAll();
    $grados = $db->query("SELECT * FROM grados")->fetchAll();

    $grupo = null; if($vista==='editar'&&$id){ $stmt=$db->prepare("SELECT * FROM grupos WHERE id=?"); $stmt->execute([$id]); $grupo=$stmt->fetch(PDO::FETCH_ASSOC); }
} catch (Exception $e) { $grupos = []; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if($vista==='crear'){
            $stmt=$db->prepare("INSERT INTO grupos (nombre, sede_id, jornada_id, grado_id, capacidad) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['nombre'], $_POST['sede_id'], $_POST['jornada_id'], $_POST['grado_id'], $_POST['capacidad']]);
            $_SESSION['success_message']="Grupo creado";
        }elseif($vista==='editar'&&$id){
            $stmt=$db->prepare("UPDATE grupos SET nombre=?, sede_id=?, jornada_id=?, grado_id=?, capacidad=? WHERE id=?");
            $stmt->execute([$_POST['nombre'], $_POST['sede_id'], $_POST['jornada_id'], $_POST['grado_id'], $_POST['capacidad'], $id]);
            $_SESSION['success_message']="Grupo actualizado";
        }
        header("Location: grupos.php?vista=listar"); exit();
    } catch (Exception $e) { $error_message = $e->getMessage(); }
}
if ($vista === 'eliminar' && $id) { try { $db->prepare("DELETE FROM grupos WHERE id=?")->execute([$id]); $_SESSION['success_message']="Eliminado"; header("Location: grupos.php?vista=listar"); exit(); } catch (Exception $e) {} }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><title><?php echo $page_title; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>body{background-color:#f8f9fa}.card{border:none;border-radius:15px;box-shadow:0 4px 6px rgba(0,0,0,0.1)}.btn-dashboard{position:fixed;bottom:20px;right:20px;z-index:1000}.navbar{box-shadow:0 2px 4px rgba(0,0,0,0.1)}.form-label{font-weight:600;color:#495057}</style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php"><i class="fas fa-users me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong></a>
            <div class="d-flex align-items-center"><span class="text-light me-3"><?php echo $user_name; ?></span><a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a></div>
        </div>
    </nav>
    <div class="container-fluid py-4">
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4"><div class="col-12"><div class="d-flex justify-content-between align-items-center"><h4><i class="fas fa-list me-2"></i>Grupos</h4><a href="grupos.php?vista=crear" class="btn btn-primary"><i class="fas fa-plus"></i> Nuevo Grupo</a></div></div></div>
            <div class="card"><div class="card-body"><table class="table table-striped"><thead><tr><th>Nombre</th><th>Grado</th><th>Sede/Jornada</th><th>Capacidad</th><th>Acciones</th></tr></thead><tbody>
                <?php foreach ($grupos as $g): ?>
                <tr><td><?php echo htmlspecialchars($g['nombre']); ?></td><td><?php echo htmlspecialchars($g['grado_nombre']); ?></td><td><?php echo htmlspecialchars($g['sede_nombre']).' / '.htmlspecialchars($g['jornada_nombre']); ?></td><td><?php echo $g['capacidad']; ?></td><td>
                    <a href="grupos.php?vista=editar&id=<?php echo $g['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    <a href="grupos.php?vista=eliminar&id=<?php echo $g['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar?')"><i class="fas fa-trash"></i></a>
                </td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        <?php elseif ($vista === 'crear' || $vista === 'editar'): ?>
            <h4><?php echo $vista==='crear'?'Nuevo':'Editar'; ?> Grupo</h4>
            <div class="card"><div class="card-body"><form method="POST">
                <div class="row"><div class="col-md-3 mb-3"><label class="form-label">Nombre Grupo</label><input type="text" class="form-control" name="nombre" value="<?php echo htmlspecialchars($grupo['nombre']??''); ?>" required placeholder="Ej: 6-01"></div>
                <div class="col-md-3 mb-3"><label class="form-label">Grado</label><select class="form-select" name="grado_id" required><option value="">Seleccione...</option><?php foreach($grados as $gr): ?><option value="<?php echo $gr['id']; ?>" <?php echo ($grupo['grado_id']??'')==$gr['id']?'selected':''; ?>><?php echo $gr['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Sede</label><select class="form-select" name="sede_id" required><option value="">Seleccione...</option><?php foreach($sedes as $s): ?><option value="<?php echo $s['id']; ?>" <?php echo ($grupo['sede_id']??'')==$s['id']?'selected':''; ?>><?php echo $s['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Jornada</label><select class="form-select" name="jornada_id" required><option value="">Seleccione...</option><?php foreach($jornadas as $j): ?><option value="<?php echo $j['id']; ?>" <?php echo ($grupo['jornada_id']??'')==$j['id']?'selected':''; ?>><?php echo $j['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2 mb-3"><label class="form-label">Capacidad</label><input type="number" class="form-control" name="capacidad" value="<?php echo $grupo['capacidad']??30; ?>"></div>
                </div>
                <button type="submit" class="btn btn-primary">Guardar</button> <a href="grupos.php?vista=listar" class="btn btn-secondary">Cancelar</a>
            </form></div></div>
        <?php endif; ?>
    </div>
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle"><i class="fas fa-home"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>