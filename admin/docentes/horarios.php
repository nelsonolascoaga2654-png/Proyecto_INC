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
 $page_title = "Horarios Académicos";

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    $sql = "SELECT h.*, c.*, 
            CONCAT(u.nombre, ' ', u.apellido) as docente_nombre,
            a.nombre as area_nombre,
            g.nombre as grado_nombre
            FROM horarios h
            JOIN carga c ON h.carga_id = c.id
            JOIN usuarios u ON c.usuario_id = u.id
            JOIN areas a ON c.area_id = a.id
            LEFT JOIN grados g ON c.grado_id = g.id";
    $stmt = $db->query($sql);
    $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido, ' - ', a.nombre) as descripcion 
                        FROM carga c 
                        JOIN usuarios u ON c.usuario_id = u.id 
                        JOIN areas a ON c.area_id = a.id");
    $cargas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $horario = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM horarios WHERE id = ?");
        $stmt->execute([$id]);
        $horario = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $horarios = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'crear') {
            $stmt = $db->prepare("INSERT INTO horarios (carga_id, dia_semana, hora_inicio, hora_fin, salon_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_POST['carga_id'], $_POST['dia_semana'], $_POST['hora_inicio'], $_POST['hora_fin'], $_POST['salon_id']]);
            $_SESSION['success_message'] = "Horario creado";
        } elseif ($vista === 'editar' && $id) {
            $stmt = $db->prepare("UPDATE horarios SET carga_id=?, dia_semana=?, hora_inicio=?, hora_fin=?, salon_id=? WHERE id=?");
            $stmt->execute([$_POST['carga_id'], $_POST['dia_semana'], $_POST['hora_inicio'], $_POST['hora_fin'], $_POST['salon_id'], $id]);
            $_SESSION['success_message'] = "Horario actualizado";
        }
        header("Location: horarios.php?vista=listar"); exit();
    } catch (Exception $e) { $error_message = $e->getMessage(); }
}

if ($vista === 'eliminar' && $id) {
    try {
        $db->prepare("DELETE FROM horarios WHERE id=?")->execute([$id]);
        $_SESSION['success_message'] = "Horario eliminado";
        header("Location: horarios.php?vista=listar"); exit();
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
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php"><i class="fas fa-clock me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong></a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3"><?php echo $user_name; ?></span>
                <a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>
    </nav>
    <div class="container-fluid py-4">
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4"><div class="col-12"><div class="d-flex justify-content-between align-items-center"><h4><i class="fas fa-list me-2"></i>Horarios</h4><a href="horarios.php?vista=crear" class="btn btn-primary"><i class="fas fa-plus"></i> Nuevo Horario</a></div></div></div>
            <?php if(isset($_SESSION['success_message'])): ?><div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><table class="table table-striped"><thead><tr><th>Día</th><th>Docente - Área</th><th>Hora Inicio</th><th>Hora Fin</th><th>Acciones</th></tr></thead><tbody>
                <?php foreach ($horarios as $h): ?>
                <tr><td><?php echo htmlspecialchars($h['dia_semana']); ?></td><td><?php echo htmlspecialchars($h['docente_nombre']) . ' (' . htmlspecialchars($h['area_nombre']) . ')'; ?></td><td><?php echo $h['hora_inicio']; ?></td><td><?php echo $h['hora_fin']; ?></td><td>
                    <a href="horarios.php?vista=editar&id=<?php echo $h['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    <a href="horarios.php?vista=eliminar&id=<?php echo $h['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar?')"><i class="fas fa-trash"></i></a>
                </td></tr><?php endforeach; ?>
            </tbody></table></div></div>
        <?php elseif ($vista === 'crear' || $vista === 'editar'): ?>
            <h4><?php echo $vista === 'crear' ? 'Nuevo' : 'Editar'; ?> Horario</h4>
            <div class="card"><div class="card-body"><form method="POST">
                <div class="mb-3"><label class="form-label">Carga (Materia y Docente)</label><select class="form-select" name="carga_id" required>
                    <option value="">Seleccione...</option><?php foreach($cargas as $c): ?><option value="<?php echo $c['id']; ?>" <?php echo ($horario['carga_id']??'')==$c['id']?'selected':''; ?>><?php echo htmlspecialchars($c['descripcion']); ?></option><?php endforeach; ?>
                </select></div>
                <div class="mb-3"><label class="form-label">Día</label><select class="form-select" name="dia_semana" required>
                    <option value="Lunes" <?php echo ($horario['dia_semana']??'')=='Lunes'?'selected':''; ?>>Lunes</option>
                    <option value="Martes" <?php echo ($horario['dia_semana']??'')=='Martes'?'selected':''; ?>>Martes</option>
                    <option value="Miércoles" <?php echo ($horario['dia_semana']??'')=='Miércoles'?'selected':''; ?>>Miércoles</option>
                    <option value="Jueves" <?php echo ($horario['dia_semana']??'')=='Jueves'?'selected':''; ?>>Jueves</option>
                    <option value="Viernes" <?php echo ($horario['dia_semana']??'')=='Viernes'?'selected':''; ?>>Viernes</option>
                    <option value="Sábado" <?php echo ($horario['dia_semana']??'')=='Sábado'?'selected':''; ?>>Sábado</option>
                </select></div>
                <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Hora Inicio</label><input type="time" class="form-control" name="hora_inicio" value="<?php echo $horario['hora_inicio']??''; ?>" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Hora Fin</label><input type="time" class="form-control" name="hora_fin" value="<?php echo $horario['hora_fin']??''; ?>" required></div></div>
                <div class="mb-3"><label class="form-label">ID Salón (Referencia)</label><input type="number" class="form-control" name="salon_id" value="<?php echo $horario['salon_id']??''; ?>"></div>
                <button type="submit" class="btn btn-primary">Guardar</button> <a href="horarios.php?vista=listar" class="btn btn-secondary">Cancelar</a>
            </form></div></div>
        <?php endif; ?>
    </div>
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle"><i class="fas fa-home"></i></button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>