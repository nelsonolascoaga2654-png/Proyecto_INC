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
 $page_title = "Carga Académica";

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    $sql = "SELECT c.*, 
            CONCAT(u.nombre, ' ', u.apellido) as docente_nombre,
            g.nombre as grado_nombre, 
            a.nombre as area_nombre,
            gr.nombre as grupo_nombre,
            s.nombre as sede_nombre
            FROM carga c 
            JOIN usuarios u ON c.usuario_id = u.id 
            LEFT JOIN grados g ON c.grado_id = g.id 
            LEFT JOIN areas a ON c.area_id = a.id 
            LEFT JOIN grupos gr ON c.grupo_id = gr.id
            LEFT JOIN sede s ON c.sede_id = s.id";
    $stmt = $db->query($sql);
    $cargas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Datos para selects
    $stmt = $db->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre_completo FROM usuarios WHERE rol_id = 2 AND status = 'Activo'");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM grados");
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM areas");
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM grupos");
    $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $db->query("SELECT * FROM sede");
    $sedes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $carga = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM carga WHERE id = ?");
        $stmt->execute([$id]);
        $carga = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $cargas = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO carga (usuario_id, grado_id, area_id, grupo_id, sede_id, jornada_id, intensidad_horaria, anio_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['usuario_id'], $_POST['grado_id'], $_POST['area_id'], $_POST['grupo_id'],
                $_POST['sede_id'], $_POST['jornada_id'], $_POST['intensidad_horaria'], $_POST['anio_id']
            ]);
            $_SESSION['success_message'] = "Carga creada correctamente";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE carga SET usuario_id=?, grado_id=?, area_id=?, grupo_id=?, sede_id=?, jornada_id=?, intensidad_horaria=?, anio_id=? WHERE id=?");
            $stmt->execute([
                $_POST['usuario_id'], $_POST['grado_id'], $_POST['area_id'], $_POST['grupo_id'],
                $_POST['sede_id'], $_POST['jornada_id'], $_POST['intensidad_horaria'], $_POST['anio_id'], $id
            ]);
            $_SESSION['success_message'] = "Carga actualizada correctamente";
        }
        header("Location: carga_academica.php?vista=listar"); exit();
    } catch (Exception $e) { $error_message = $e->getMessage(); }
}

if ($vista === 'eliminar' && $id) {
    try {
        $db->prepare("DELETE FROM carga WHERE id=?")->execute([$id]);
        $_SESSION['success_message'] = "Carga eliminada";
        header("Location: carga_academica.php?vista=listar"); exit();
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
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php"><i class="fas fa-book me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong></a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3"><?php echo $user_name; ?></span>
                <a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>
    </nav>
    <div class="container-fluid py-4">
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4"><div class="col-12"><div class="d-flex justify-content-between align-items-center"><h4><i class="fas fa-list me-2"></i>Carga Académica</h4><a href="carga_academica.php?vista=crear" class="btn btn-primary"><i class="fas fa-plus"></i> Nueva Asignación</a></div></div></div>
            <?php if(isset($_SESSION['success_message'])): ?><div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><table class="table table-striped"><thead><tr><th>Docente</th><th>Grado/Grupo</th><th>Área</th><th>Sede</th><th>Intensidad</th><th>Acciones</th></tr></thead><tbody>
                <?php foreach ($cargas as $c): ?>
                <tr><td><?php echo htmlspecialchars($c['docente_nombre']); ?></td><td><?php echo htmlspecialchars($c['grado_nombre']) . ' ' . htmlspecialchars($c['grupo_nombre'] ?? ''); ?></td><td><?php echo htmlspecialchars($c['area_nombre']); ?></td><td><?php echo htmlspecialchars($c['sede_nombre']); ?></td><td><?php echo $c['intensidad_horaria']; ?>h</td><td>
                    <a href="carga_academica.php?vista=editar&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    <a href="carga_academica.php?vista=eliminar&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar?')"><i class="fas fa-trash"></i></a>
                </td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        <?php elseif ($vista === 'crear' || $vista === 'editar'): ?>
            <h4><?php echo $vista === 'crear' ? 'Nueva' : 'Editar'; ?> Asignación</h4>
            <div class="card"><div class="card-body"><form method="POST">
                <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Docente</label><select class="form-select" name="usuario_id" required>
                    <option value="">Seleccione...</option><?php foreach($usuarios as $u): ?><option value="<?php echo $u['id']; ?>" <?php echo ($carga['usuario_id']??'')==$u['id']?'selected':''; ?>><?php echo htmlspecialchars($u['nombre_completo']); ?></option><?php endforeach; ?>
                </select></div><div class="col-md-6 mb-3"><label class="form-label">Área</label><select class="form-select" name="area_id" required>
                    <option value="">Seleccione...</option><?php foreach($areas as $a): ?><option value="<?php echo $a['id']; ?>" <?php echo ($carga['area_id']??'')==$a['id']?'selected':''; ?>><?php echo htmlspecialchars($a['nombre']); ?></option><?php endforeach; ?>
                </select></div></div>
                <div class="row"><div class="col-md-3 mb-3"><label class="form-label">Grado</label><select class="form-select" name="grado_id" required><option value="">...</option><?php foreach($grados as $g): ?><option value="<?php echo $g['id']; ?>" <?php echo ($carga['grado_id']??'')==$g['id']?'selected':''; ?>><?php echo $g['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Grupo</label><select class="form-select" name="grupo_id"><option value="">...</option><?php foreach($grupos as $g): ?><option value="<?php echo $g['id']; ?>" <?php echo ($carga['grupo_id']??'')==$g['id']?'selected':''; ?>><?php echo $g['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Sede</label><select class="form-select" name="sede_id"><option value="">...</option><?php foreach($sedes as $s): ?><option value="<?php echo $s['id']; ?>" <?php echo ($carga['sede_id']??'')==$s['id']?'selected':''; ?>><?php echo $s['nombre']; ?></option><?php endforeach; ?></select></div>
                <div class="col-md-3 mb-3"><label class="form-label">Intensidad Horaria</label><input type="number" class="form-control" name="intensidad_horaria" value="<?php echo $carga['intensidad_horaria']??''; ?>"></div>
                </div>
                <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Año ID</label><input type="number" class="form-control" name="anio_id" value="<?php echo $carga['anio_id']??'1'; ?>"></div>
                <div class="col-md-6 mb-3"><label class="form-label">Jornada ID</label><input type="number" class="form-control" name="jornada_id" value="<?php echo $carga['jornada_id']??'1'; ?>"></div></div>
                <button type="submit" class="btn btn-primary">Guardar</button> <a href="carga_academica.php?vista=listar" class="btn btn-secondary">Cancelar</a>
            </form></div></div>
        <?php endif; ?>
    </div>
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle"><i class="fas fa-home"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>