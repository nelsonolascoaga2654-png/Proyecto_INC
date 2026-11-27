<?php
error_reporting(E_ALL); ini_set('display_errors', 1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));
require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';
if (!is_logged_in()) { header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); exit(); }
require_role('Admin');

 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $page_title = "Vincular Estudiante - Acudiente";

try {
    $database = Database::getInstance(); $db = $database->getConnection();
    $vista = $_GET['vista'] ?? 'listar'; $id = $_GET['id'] ?? null;
    
    $sql = "SELECT ea.*, 
            CONCAT(e.primer_nombre, ' ', e.primer_apellido) as estudiante_nombre,
            CONCAT(a.primer_nombre, ' ', a.primer_apellido) as acudiente_nombre
            FROM estudiante_acudiente ea
            JOIN estudiantes e ON ea.estudiante_id = e.id
            JOIN acudientes a ON ea.acudiente_id = a.id";
    $stmt = $db->query($sql); $vinculos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $estudiantes = $db->query("SELECT id, CONCAT(primer_nombre, ' ', primer_apellido) as nombre FROM estudiantes")->fetchAll();
    $acudientes = $db->query("SELECT id, CONCAT(primer_nombre, ' ', primer_apellido) as nombre FROM acudientes")->fetchAll();

    $vinculo = null; if($vista==='editar'&&$id){ $stmt=$db->prepare("SELECT * FROM estudiante_acudiente WHERE id=?"); $stmt->execute([$id]); $vinculo=$stmt->fetch(PDO::FETCH_ASSOC); }
} catch (Exception $e) { $vinculos = []; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $principal = isset($_POST['principal']) ? 1 : 0;
        if($vista==='crear'){
            $stmt=$db->prepare("INSERT INTO estudiante_acudiente (estudiante_id, acudiente_id, principal) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['estudiante_id'], $_POST['acudiente_id'], $principal]);
            $_SESSION['success_message']="Vínculo creado";
        }elseif($vista==='editar'&&$id){
            $stmt=$db->prepare("UPDATE estudiante_acudiente SET estudiante_id=?, acudiente_id=?, principal=? WHERE id=?");
            $stmt->execute([$_POST['estudiante_id'], $_POST['acudiente_id'], $principal, $id]);
            $_SESSION['success_message']="Vínculo actualizado";
        }
        header("Location: estudiante_acudiente.php?vista=listar"); exit();
    } catch (Exception $e) { $error_message = $e->getMessage(); }
}
if ($vista === 'eliminar' && $id) { try { $db->prepare("DELETE FROM estudiante_acudiente WHERE id=?")->execute([$id]); $_SESSION['success_message']="Eliminado"; header("Location: estudiante_acudiente.php?vista=listar"); exit(); } catch (Exception $e) {} }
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
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php"><i class="fas fa-link me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong></a>
            <div class="d-flex align-items-center"><span class="text-light me-3"><?php echo $user_name; ?></span><a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a></div>
        </div>
    </nav>
    <div class="container-fluid py-4">
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4"><div class="col-12"><div class="d-flex justify-content-between align-items-center"><h4><i class="fas fa-list me-2"></i>Vínculos Estudiante-Acudiente</h4><a href="estudiante_acudiente.php?vista=crear" class="btn btn-primary"><i class="fas fa-plus"></i> Nuevo Vínculo</a></div></div></div>
            <div class="card"><div class="card-body"><table class="table table-striped"><thead><tr><th>Estudiante</th><th>Acudiente</th><th>Principal</th><th>Acciones</th></tr></thead><tbody>
                <?php foreach ($vinculos as $v): ?>
                <tr><td><?php echo htmlspecialchars($v['estudiante_nombre']); ?></td><td><?php echo htmlspecialchars($v['acudiente_nombre']); ?></td><td><?php echo $v['principal']?'<i class="fas fa-check-circle text-success"></i> Sí':'<i class="fas fa-times-circle text-danger"></i>'; ?></td><td>
                    <a href="estudiante_acudiente.php?vista=editar&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    <a href="estudiante_acudiente.php?vista=eliminar&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar?')"><i class="fas fa-trash"></i></a>
                </td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        <?php elseif ($vista === 'crear' || $vista === 'editar'): ?>
            <h4><?php echo $vista==='crear'?'Nuevo':'Editar'; ?> Vínculo</h4>
            <div class="card"><div class="card-body"><form method="POST">
                <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Estudiante</label><select class="form-select" name="estudiante_id" required><option value="">Seleccione...</option><?php foreach($estudiantes as $e): ?><option value="<?php echo $e['id']; ?>" <?php echo ($vinculo['estudiante_id']??'')==$e['id']?'selected':''; ?>><?php echo htmlspecialchars($e['nombre']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6 mb-3"><label class="form-label">Acudiente</label><select class="form-select" name="acudiente_id" required><option value="">Seleccione...</option><?php foreach($acudientes as $a): ?><option value="<?php echo $a['id']; ?>" <?php echo ($vinculo['acudiente_id']??'')==$a['id']?'selected':''; ?>><?php echo htmlspecialchars($a['nombre']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-12 mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="principal" id="principal" <?php echo ($vinculo['principal']??'0')=='1'?'checked':''; ?>><label class="form-check-label" for="principal">Marcar como acudiente principal</label></div></div>
                </div>
                <button type="submit" class="btn btn-primary">Guardar</button> <a href="estudiante_acudiente.php?vista=listar" class="btn btn-secondary">Cancelar</a>
            </form></div></div>
        <?php endif; ?>
    </div>
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle"><i class="fas fa-home"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>