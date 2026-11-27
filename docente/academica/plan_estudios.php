<?php
// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/php_errors.log');

// Definir constante para la raíz del proyecto
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

// Incluir bootstrap
try {
    require_once ROOT_PATH . '/bootstrap.php';
} catch (Throwable $e) {
    error_log("Error al incluir bootstrap.php: " . $e->getMessage());
    die('<h1>Error del Sistema</h1><p>No se pudo cargar el archivo de configuración.</p>');
}

// Verificar si la clase Database está definida
if (!class_exists('Database')) {
    try {
        require_once ROOT_PATH . '/config/database.php';
    } catch (Throwable $e) {
        error_log("Error al incluir database.php: " . $e->getMessage());
        die('<h1>Error del Sistema</h1><p>No se pudo conectar a la base de datos.</p>');
    }
}

// Verificar autenticación y rol
if (!function_exists('is_logged_in') || !is_logged_in()) {
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php');
    exit();
}

if (!function_exists('require_role')) {
    header('location: ' . ROOT_PATH . '/unauthorized.php');
    exit();
}

try {
    require_role('Admin');
} catch (Exception $e) {
    header('location: ' . ROOT_PATH . '/unauthorized.php');
    exit();
}

// Variables
 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $user_id = $_SESSION['user_id'];
 $user_role = strtolower($_SESSION['user_role'] ?? '');
 $page_title = "Plan de Estudios";

// Conexión a base de datos
try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    // Determinar la vista actual
    $vista = $_GET['vista'] ?? 'listar';
    
    // Obtener datos para los selects
    $stmt = $db->query("SELECT * FROM nivel ORDER BY orden");
    $niveles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT g.*, n.nombre as nombre_nivel FROM grados g LEFT JOIN nivel n ON g.nivel_id = n.id ORDER BY n.orden, g.nombre");
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM areas ORDER BY nombre");
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $niveles = [];
    $grados = [];
    $areas = [];
    error_log("Error obteniendo datos iniciales: " . $e->getMessage());
}

// --- PROCESAMIENTO DE FORMULARIOS ---

// Guardar plan (crear o editar de forma masiva y eficiente)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_plan_masivo') {
    try {
        $nivel_id = $_POST['nivel_id'];
        $grado_id = $_POST['grado_id'];
        $areas_seleccionadas = $_POST['areas'] ?? [];
        $intensidades = $_POST['intensidades'] ?? [];
        
        $db->beginTransaction();
        
        // Preparar la consulta de "upsert" (inserta o actualiza si ya existe)
        $stmt = $db->prepare("
            INSERT INTO plan_estudios (nivel_id, grado_id, area_id, intensidad_horaria) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            intensidad_horaria = VALUES(intensidad_horaria)
        ");

        // Ejecutar la consulta para cada área seleccionada
        foreach ($areas_seleccionadas as $area_id) {
            if (isset($intensidades[$area_id]) && is_numeric($intensidades[$area_id]) && $intensidades[$area_id] > 0) {
                $stmt->execute([$nivel_id, $grado_id, $area_id, $intensidades[$area_id]]);
            }
        }
        
        // Eliminar áreas que fueron desmarcadas (si es que hay alguna seleccionada)
        if (!empty($areas_seleccionadas)) {
            $placeholders = implode(',', array_fill(0, count($areas_seleccionadas), '?'));
            $stmt_delete = $db->prepare("
                DELETE FROM plan_estudios 
                WHERE nivel_id = ? AND grado_id = ? AND area_id NOT IN ($placeholders)
            ");
            $stmt_delete->execute(array_merge([$nivel_id, $grado_id], $areas_seleccionadas));
        } else {
            // Si no se seleccionó ninguna área, borrar todo el plan para ese grado
            $stmt_delete = $db->prepare("DELETE FROM plan_estudios WHERE nivel_id = ? AND grado_id = ?");
            $stmt_delete->execute([$nivel_id, $grado_id]);
        }

        $db->commit();
        
        $_SESSION['success_message'] = "Plan de estudios guardado correctamente";
        header("Location: plan_estudios.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $db->rollBack();
        $error_message = "Error al guardar: " . $e->getMessage();
        error_log("Error detallado al guardar: " . $e->getMessage());
    }
}

// Eliminar plan de forma masiva (para un grado específico)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_plan_masivo') {
    try {
        if ($user_role !== 'admin') {
            $_SESSION['error_message'] = "No tiene permisos para eliminar este plan de estudios";
            header("Location: plan_estudios.php?vista=listar");
            exit();
        }
        
        $nivel_id = $_POST['nivel_id'];
        $grado_id = $_POST['grado_id'];

        // Verificar si hay clases asignadas antes de eliminar
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM clase WHERE grado_id = ?");
        $stmt->execute([$grado_id]);
        $clases_asignadas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        if ($clases_asignadas > 0) {
            $_SESSION['error_message'] = "No se puede eliminar el plan porque hay clases asignadas a este grado. Elimine las clases primero.";
        } else {
            $stmt = $db->prepare("DELETE FROM plan_estudios WHERE nivel_id = ? AND grado_id = ?");
            $stmt->execute([$nivel_id, $grado_id]);
            $_SESSION['success_message'] = "Plan de estudios eliminado correctamente";
        }
        
        header("Location: plan_estudios.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al eliminar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-dashboard { position: fixed; bottom: 20px; right: 20px; z-index: 1000; }
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-label { font-weight: 600; color: #495057; }
        .required-field::after { content: " *"; color: #dc3545; }
        .info-message { background-color: #d1ecf1; border-left: 4px solid #17a2b8; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .area-item { padding: 15px; border: 1px solid #e9ecef; border-radius: 8px; margin-bottom: 10px; background-color: #fff; transition: background-color 0.2s; }
        .area-item:hover { background-color: #f8f9fa; }
        .area-item.selected { background-color: #e7f3ff; border-color: #b8daff; }
        .totalizador { position: sticky; bottom: 0; background-color: #f8f9fa; padding: 15px; border-top: 2px solid #dee2e6; margin-top: 20px; border-radius: 8px 8px 0 0; }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-book me-2"></i><strong>COLEGIO INTEGRAL DEL NORTE</strong>
            </a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3"><i class="fas fa-user me-1"></i><?php echo $user_name; ?> (<?php echo ucfirst($user_role); ?>)</span>
                <a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Vista Listar -->
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4><i class="fas fa-list me-2"></i>Planes de Estudio por Grado</h4>
                        <div>
                            <a href="plan_estudios.php?vista=crear" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Crear Nuevo Plan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filtro por Nivel -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label for="filtroNivel" class="form-label">Filtrar por Nivel</label>
                            <select class="form-select" id="filtroNivel">
                                <option value="">Todos los Niveles</option>
                                <?php foreach ($niveles as $nivel): ?>
                                    <option value="<?php echo $nivel['id']; ?>">
                                        <?php echo htmlspecialchars($nivel['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                             <button type="button" class="btn btn-secondary" id="limpiarFiltroBtn">
                                <i class="fas fa-eraser me-1"></i> Limpiar Filtro
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabla de Planes de Estudio -->
            <div class="card">
                <div class="card-body">
                    <?php 
                    // Obtener datos resumidos para la tabla
                    $stmt = $db->query("
                        SELECT
                            n.id AS nivel_id,
                            n.nombre AS nivel_nombre,
                            g.id AS grado_id,
                            g.nombre AS grado_nombre,
                            SUM(pe.intensidad_horaria) AS total_horas
                        FROM
                            plan_estudios pe
                        JOIN grados g ON pe.grado_id = g.id
                        JOIN nivel n ON pe.nivel_id = n.id
                        GROUP BY
                            n.id, n.nombre, g.id, g.nombre
                        ORDER BY
                            n.orden, g.nombre
                    ");
                    $planes_resumidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <?php if (empty($planes_resumidos)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            No hay planes de estudio registrados. <a href="plan_estudios.php?vista=crear" class="alert-link">Crea el primero</a>.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Nivel</th>
                                        <th>Grado</th>
                                        <th>Total de Intensidad Horaria</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($planes_resumidos as $plan): ?>
                                        <tr data-nivel-id="<?php echo $plan['nivel_id']; ?>">
                                            <td><?php echo htmlspecialchars($plan['nivel_nombre']); ?></td>
                                            <td><?php echo htmlspecialchars($plan['grado_nombre']); ?></td>
                                            <td>
                                                <span class="badge bg-success fs-6 p-2">
                                                    <?php echo $plan['total_horas']; ?> Horas
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <!-- Formulario de Eliminación -->
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('¿Está seguro de que desea eliminar todo el plan de estudios para este grado?');">
                                                    <input type="hidden" name="accion" value="eliminar_plan_masivo">
                                                    <input type="hidden" name="nivel_id" value="<?php echo $plan['nivel_id']; ?>">
                                                    <input type="hidden" name="grado_id" value="<?php echo $plan['grado_id']; ?>">
                                                    
                                                    <!-- Botón de Editar -->
                                                    <a href="plan_estudios.php?vista=editar&nivel_id=<?php echo $plan['nivel_id']; ?>&grado_id=<?php echo $plan['grado_id']; ?>" class="btn btn-sm btn-warning" title="Editar Plan">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <!-- Botón de Eliminar -->
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Eliminar Plan">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Vista Crear/Editar -->
        <?php if ($vista === 'crear' || ($vista === 'editar' && isset($_GET['nivel_id']) && isset($_GET['grado_id']))): ?>
            <?php 
            $plan_editar = null;
            $areas_seleccionadas = [];
            $intensidades = [];
            $nivel_id_editar = null;
            $grado_id_editar = null;
            
            if ($vista === 'editar' && isset($_GET['nivel_id']) && isset($_GET['grado_id'])) {
                $nivel_id_editar = $_GET['nivel_id'];
                $grado_id_editar = $_GET['grado_id'];
                
                $stmt = $db->prepare("SELECT * FROM plan_estudios WHERE nivel_id = ? AND grado_id = ?");
                $stmt->execute([$nivel_id_editar, $grado_id_editar]);
                $planes_editar = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($planes_editar as $plan) {
                    $areas_seleccionadas[] = $plan['area_id'];
                    $intensidades[$plan['area_id']] = $plan['intensidad_horaria'];
                }
            }
            ?>
            
            <div class="row mb-4">
                <div class="col-12">
                    <h4><i class="fas fa-<?php echo $vista === 'crear' ? 'plus' : 'edit'; ?> me-2"></i><?php echo $vista === 'crear' ? 'Crear Nuevo' : 'Editar'; ?> Plan de Estudios</h4>
                </div>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="" id="planForm">
                        <input type="hidden" name="accion" value="guardar_plan_masivo">
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="nivel_id" class="form-label required-field">Nivel Educativo</label>
                                <select class="form-select" id="nivel_id" name="nivel_id" required <?php echo $vista === 'editar' ? 'disabled' : ''; ?>>
                                    <option value="">Seleccionar nivel...</option>
                                    <?php foreach ($niveles as $nivel): ?>
                                        <option value="<?php echo $nivel['id']; ?>" <?php echo ($nivel_id_editar == $nivel['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($nivel['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($vista === 'editar'): ?>
                                    <input type="hidden" name="nivel_id" value="<?php echo $nivel_id_editar; ?>">
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="grado_id" class="form-label required-field">Grado</label>
                                <select class="form-select" id="grado_id" name="grado_id" required <?php echo $vista === 'editar' ? 'disabled' : ''; ?>>
                                    <option value="">Seleccionar grado...</option>
                                    <?php foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['id']; ?>" data-nivel="<?php echo $grado['nivel_id']; ?>" <?php echo ($grado_id_editar == $grado['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($grado['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($vista === 'editar'): ?>
                                    <input type="hidden" name="grado_id" value="<?php echo $grado_id_editar; ?>">
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="info-message">
                            <i class="fas fa-info-circle me-2"></i>
                            Seleccione las áreas que desea asignar a este grado y especifique la intensidad horaria semanal para cada una.
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-12 d-flex justify-content-between align-items-center">
                                <h5><i class="fas fa-book me-2"></i>Áreas Disponibles</h5>
                                <div>
                                    <button type="button" class="btn btn-sm btn-secondary" id="selectAllBtn">Seleccionar Todas</button>
                                    <button type="button" class="btn btn-sm btn-secondary" id="deselectAllBtn">Deseleccionar Todas</button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row" id="areasContainer">
                            <?php foreach ($areas as $area): ?>
                                <div class="col-12 mb-2 area-item <?php echo in_array($area['id'], $areas_seleccionadas) ? 'selected' : ''; ?>" data-area-id="<?php echo $area['id']; ?>">
                                    <div class="row align-items-center">
                                        <div class="col-auto">
                                            <input type="checkbox" class="form-check-input area-checkbox" id="area_<?php echo $area['id']; ?>" name="areas[]" value="<?php echo $area['id']; ?>" <?php echo in_array($area['id'], $areas_seleccionadas) ? 'checked' : ''; ?>>
                                        </div>
                                        <div class="col">
                                            <label class="form-check-label w-100" for="area_<?php echo $area['id']; ?>">
                                                <?php echo htmlspecialchars($area['nombre']); ?>
                                            </label>
                                        </div>
                                        <div class="col-auto">
                                            <div class="input-group input-group-sm area-intensidad-container">
                                                <input type="number" class="form-control text-end area-intensidad" name="intensidades[<?php echo $area['id']; ?>]" value="<?php echo $intensidades[$area['id']] ?? ''; ?>" min="1" max="40" placeholder="Horas">
                                                <span class="input-group-text">h</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="totalizador">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-calculator me-2"></i>
                                        <span class="fw-bold">Total de horas asignadas:</span>
                                        <span id="totalHoras" class="badge bg-primary ms-2 fs-6">0</span>
                                    </div>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i> <?php echo $vista === 'crear' ? 'Guardar' : 'Actualizar'; ?> Plan
                                    </button>
                                    <a href="plan_estudios.php?vista=listar" class="btn btn-secondary">
                                        <i class="fas fa-times me-1"></i> Cancelar
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Botón flotante para volver al dashboard -->
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle">
        <i class="fas fa-home"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const nivelSelect = document.getElementById('nivel_id');
        const gradoSelect = document.getElementById('grado_id');
        const areasContainer = document.getElementById('areasContainer');
        const totalHorasSpan = document.getElementById('totalHoras');
        const selectAllBtn = document.getElementById('selectAllBtn');
        const deselectAllBtn = document.getElementById('deselectAllBtn');
        
        // --- Lógica para la vista de Crear/Editar ---
        function filtrarGradosPorNivel() {
            if (!nivelSelect || !gradoSelect) return;
            const nivelId = nivelSelect.value;
            const options = gradoSelect.querySelectorAll('option');
            gradoSelect.value = '';
            
            options.forEach(option => {
                if (option.value === '') {
                    option.style.display = 'block';
                } else {
                    const optionNivelId = option.getAttribute('data-nivel');
                    option.style.display = (optionNivelId === nivelId) ? 'block' : 'none';
                }
            });
        }
        
        function calcularTotalHoras() {
            if (!totalHorasSpan) return;
            let total = 0;
            const checkboxes = document.querySelectorAll('.area-checkbox:checked');
            
            checkboxes.forEach(checkbox => {
                const areaId = checkbox.value;
                const intensidadInput = document.querySelector(`input[name="intensidades[${areaId}]"]`);
                if (intensidadInput && intensidadInput.value) {
                    total += parseInt(intensidadInput.value, 10);
                }
            });
            
            totalHorasSpan.textContent = total;
        }
        
        function updateAreaVisualState(checkbox) {
            const areaItem = checkbox.closest('.area-item');
            const intensidadContainer = areaItem.querySelector('.area-intensidad-container');
            if (checkbox.checked) {
                areaItem.classList.add('selected');
                intensidadContainer.style.display = 'flex';
            } else {
                areaItem.classList.remove('selected');
                intensidadContainer.style.display = 'none';
            }
        }
        
        if (nivelSelect) nivelSelect.addEventListener('change', filtrarGradosPorNivel);
        
        if (areasContainer) {
            areasContainer.addEventListener('change', function(e) {
                if (e.target.classList.contains('area-checkbox')) {
                    updateAreaVisualState(e.target);
                    calcularTotalHoras();
                }
                if (e.target.classList.contains('area-intensidad')) {
                    calcularTotalHoras();
                }
            });
        }
        
        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function() {
                document.querySelectorAll('.area-checkbox').forEach(cb => {
                    cb.checked = true;
                    updateAreaVisualState(cb);
                });
                calcularTotalHoras();
            });
        }
        
        if (deselectAllBtn) {
            deselectAllBtn.addEventListener('click', function() {
                document.querySelectorAll('.area-checkbox').forEach(cb => {
                    cb.checked = false;
                    updateAreaVisualState(cb);
                });
                calcularTotalHoras();
            });
        }
        
        // Inicializar estados visuales si estamos en modo editar
        document.querySelectorAll('.area-checkbox:checked').forEach(checkbox => {
            updateAreaVisualState(checkbox);
        });
        
        // --- Lógica para la vista de Listar ---
        const filtroNivel = document.getElementById('filtroNivel');
        const limpiarFiltroBtn = document.getElementById('limpiarFiltroBtn');
        const tablaPlanes = document.querySelector('table tbody');

        function filtrarTabla() {
            if (!filtroNivel || !tablaPlanes) return;
            const nivelSeleccionado = filtroNivel.value;
            const filas = tablaPlanes.querySelectorAll('tr');

            filas.forEach(fila => {
                const nivelFila = fila.getAttribute('data-nivel-id');
                if (nivelSeleccionado === '' || nivelFila === nivelSeleccionado) {
                    fila.style.display = '';
                } else {
                    fila.style.display = 'none';
                }
            });
        }
        
        if (filtroNivel) {
            filtroNivel.addEventListener('change', filtrarTabla);
        }

        if (limpiarFiltroBtn) {
            limpiarFiltroBtn.addEventListener('click', function() {
                filtroNivel.value = '';
                filtrarTabla();
            });
        }
    });
    </script>
</body>
</html>