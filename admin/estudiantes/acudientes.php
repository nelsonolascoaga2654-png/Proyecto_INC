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
 $page_title = "Gestión de Acudientes";

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    $stmt = $db->query("SELECT * FROM acudientes ORDER BY primer_apellido, primer_nombre");
    $acudientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $acudiente = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM acudientes WHERE id = ?");
        $stmt->execute([$id]);
        $acudiente = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) { $acudientes = []; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $campos = ['tipo_identificacion','identificacion','primer_apellido','segundo_apellido','primer_nombre','segundo_nombre','parentesco','direccion_personal','telefono_personal','celular','email','empresa_labora','direccion_laboral','telefono_laboral'];
        $valores = [];
        $sql_set = [];
        foreach($campos as $c){ $valores[] = $_POST[$c] ?? null; $sql_set[] = "$c = ?"; }
        
        if($vista==='crear'){
            $stmt=$db->prepare("INSERT INTO acudientes (".implode(',',$campos).") VALUES (".str_repeat('?,',count($campos)-1)."?)");
            $stmt->execute($valores);
            $_SESSION['success_message']="Acudiente creado";
        }elseif($vista==='editar'&&$id){
            array_push($valores,$id);
            $stmt=$db->prepare("UPDATE acudientes SET ".implode(',',$sql_set)." WHERE id=?");
            $stmt->execute($valores);
            $_SESSION['success_message']="Acudiente actualizado";
        }
        header("Location: acudientes.php?vista=listar"); exit();
    } catch (Exception $e) { $error_message = $e->getMessage(); }
}

if ($vista === 'eliminar' && $id) {
    try { $db->prepare("DELETE FROM acudientes WHERE id=?")->execute([$id]); $_SESSION['success_message']="Eliminado"; header("Location: acudientes.php?vista=listar"); exit(); } catch (Exception $e) {}
}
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
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php"><i class="fas fa-user-friends me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong></a>
            <div class="d-flex align-items-center"><span class="text-light me-3"><?php echo $user_name; ?></span><a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a></div>
        </div>
    </nav>
    <div class="container-fluid py-4">
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4"><div class="col-12"><div class="d-flex justify-content-between align-items-center"><h4><i class="fas fa-list me-2"></i>Acudientes</h4><a href="acudientes.php?vista=crear" class="btn btn-primary"><i class="fas fa-plus"></i> Nuevo Acudiente</a></div></div></div>
            <?php if(isset($_SESSION['success_message'])): ?><div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><table class="table table-striped"><thead><tr><th>Nombre</th><th>Parentesco</th><th>Identificación</th><th>Teléfono</th><th>Acciones</th></tr></thead><tbody>
                <?php foreach ($acudientes as $a): ?>
                <tr><td><?php echo htmlspecialchars($a['primer_nombre'].' '.$a['primer_apellido']); ?></td><td><?php echo htmlspecialchars($a['parentesco']); ?></td><td><?php echo htmlspecialchars($a['tipo_identificacion'].' '.$a['identificacion']); ?></td><td><?php echo htmlspecialchars($a['celular']); ?></td><td>
                    <a href="acudientes.php?vista=editar&id=<?php echo $a['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    <a href="acudientes.php?vista=eliminar&id=<?php echo $a['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar?')"><i class="fas fa-trash"></i></a>
                </td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        <?php elseif ($vista === 'crear' || $vista === 'editar'): ?>
            <h4><?php echo $vista==='crear'?'Nuevo':'Editar'; ?> Acudiente</h4>
            <div class="card"><div class="card-body"><form method="POST">
                <div class="row"><div class="col-md-2 mb-3"><label class="form-label">Tipo ID</label><select class="form-select" name="tipo_identificacion"><option value="CC" <?php echo ($acudiente['tipo_identificacion']??'')=='CC'?'selected':''; ?>>CC</option><option value="CE" <?php echo ($acudiente['tipo_identificacion']??'')=='CE'?'selected':''; ?>>CE</option></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Identificación</label><input type="text" class="form-control" name="identificacion" value="<?php echo htmlspecialchars($acudiente['identificacion']??''); ?>" required></div>
                <div class="col-md-3 mb-3"><label class="form-label">1er Nombre</label><input type="text" class="form-control" name="primer_nombre" value="<?php echo htmlspecialchars($acudiente['primer_nombre']??''); ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label">1er Apellido</label><input type="text" class="form-control" name="primer_apellido" value="<?php echo htmlspecialchars($acudiente['primer_apellido']??''); ?>" required></div>
                <div class="col-md-3 mb-3"><label class="form-label">2do Nombre</label><input type="text" class="form-control" name="segundo_nombre" value="<?php echo htmlspecialchars($acudiente['segundo_nombre']??''); ?>"></div>
                <div class="col-md-3 mb-3"><label class="form-label">2do Apellido</label><input type="text" class="form-control" name="segundo_apellido" value="<?php echo htmlspecialchars($acudiente['segundo_apellido']??''); ?>"></div>
                <div class="col-md-3 mb-3"><label class="form-label">Parentesco</label><input type="text" class="form-control" name="parentesco" value="<?php echo htmlspecialchars($acudiente['parentesco']??''); ?>"></div>
                <div class="col-md-3 mb-3"><label class="form-label">Celular</label><input type="text" class="form-control" name="celular" value="<?php echo htmlspecialchars($acudiente['celular']??''); ?>"></div>
                <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($acudiente['email']??''); ?>"></div>
                <div class="col-md-6 mb-3"><label class="form-label">Dirección</label><input type="text" class="form-control" name="direccion_personal" value="<?php echo htmlspecialchars($acudiente['direccion_personal']??''); ?>"></div>
                </div>
                <button type="submit" class="btn btn-primary">Guardar</button> <a href="acudientes.php?vista=listar" class="btn btn-secondary">Cancelar</a>
            </form></div></div>
        <?php endif; ?>
    </div>
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle"><i class="fas fa-home"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>