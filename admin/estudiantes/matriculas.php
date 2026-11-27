<?php
// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
define('ROOT_PATH', dirname(dirname(dirname(__FILE__))));

require_once ROOT_PATH . '/bootstrap.php';
require_once ROOT_PATH . '/config/database.php';

if (!is_logged_in()) { 
    header('Location: ' . dirname($_SERVER['SCRIPT_NAME'], 2) . '/index.php'); 
    exit(); 
}
require_role('Admin');

 $user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Administrador');
 $page_title = "Gestión de Matrículas";

try {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $vista = $_GET['vista'] ?? 'listar';
    $id = $_GET['id'] ?? null;
    
    // Consulta principal: Trae estudiantes con sus datos académicos
    // Se filtra por estudiantes 'Matriculado' o sin estado definido (por defecto)
    $sql = "SELECT e.*, 
                   g.nombre as grado_nombre, 
                   gr.nombre as grupo_nombre, 
                   s.nombre as sede_nombre, 
                   j.nombre as jornada_nombre
            FROM estudiantes e 
            LEFT JOIN grados g ON e.grado_id = g.id 
            LEFT JOIN grupos gr ON e.grupo_id = gr.id 
            LEFT JOIN sede s ON e.sede_id = s.id 
            LEFT JOIN jornada j ON e.jornada_id = j.id 
            WHERE e.estado = 'Matriculado' OR e.estado IS NULL
            ORDER BY e.grado_id, gr.nombre, e.primer_apellido, e.primer_nombre";
            
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Datos para los selects (Grados, Sedes, Jornadas, Grupos)
    $stmt = $db->query("SELECT * FROM grados ORDER BY nombre");
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM sede");
    $sedes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM jornada");
    $jornadas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Cargar datos del estudiante si estamos editando
    $estudiante = null;
    if ($vista === 'editar' && $id) {
        $stmt = $db->prepare("SELECT * FROM estudiantes WHERE id = ?");
        $stmt->execute([$id]);
        $estudiante = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Cargar grupos dinámicamente según selección (usado en JS, pero necesitamos todos por ahora)
    $stmt = $db->query("SELECT * FROM grupos");
    $todos_los_grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log("Error en matriculas.php: " . $e->getMessage());
    $estudiantes = [];
}

// Procesar Retiro (Acción rápida desde la lista)
if ($vista === 'retirar' && $id) {
    try {
        $stmt = $db->prepare("UPDATE estudiantes SET estado = 'Retirado' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success_message'] = "Estudiante retirado correctamente";
        header("Location: matriculas.php?vista=listar");
        exit();
    } catch (Exception $e) {
        $error_message = "Error al retirar: " . $e->getMessage();
    }
}

// Procesar Guardar (Matricular / Reasignar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($vista === 'editar' && $id) {
            $sql = "UPDATE estudiantes SET 
                        grado_id = ?, 
                        grupo_id = ?, 
                        sede_id = ?, 
                        jornada_id = ?, 
                        fecha_matricula = ?, 
                        tipo_matricula = ?, 
                        estado = ?, 
                        colegio_origen = ?, 
                        naturaleza_colegio_origen = ? 
                    WHERE id = ?";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $_POST['grado_id'],
                $_POST['grupo_id'],
                $_POST['sede_id'],
                $_POST['jornada_id'],
                $_POST['fecha_matricula'],
                $_POST['tipo_matricula'],
                $_POST['estado'],
                $_POST['colegio_origen'],
                $_POST['naturaleza_colegio_origen'],
                $id
            ]);
            
            $_SESSION['success_message'] = "Información de matrícula actualizada correctamente";
            header("Location: matriculas.php?vista=listar");
            exit();
        }
    } catch (Exception $e) {
        $error_message = "Error al guardar: " . $e->getMessage();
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
        
        /* Estilo para tarjetas de estudiantes en lista */
        .student-card {
            border-left: 5px solid #28a745; /* Verde para Matriculado */
            transition: transform 0.2s;
        }
        .student-card:hover {
            transform: translateX(5px);
            background-color: #f1f8ff;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo ROOT_PATH; ?>/admin_dashboard.php">
                <i class="fas fa-file-signature me-2"></i>
                <strong>COLEGIO INTEGRAL DEL NORTE</strong>
            </a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3">
                    <i class="fas fa-user me-1"></i><?php echo $user_name; ?>
                </span>
                <a href="<?php echo ROOT_PATH; ?>/logout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        
        <!-- Vista LISTAR -->
        <?php if ($vista === 'listar'): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4><i class="fas fa-users me-2"></i>Matrículas Vigentes</h4>
                            <p class="text-muted mb-0">Estudiantes activos en el año académico actual.</p>
                        </div>
                        <!-- Opcional: Botón para buscar estudiantes inactivos o nuevos -->
                        <button onclick="location.href='listar.php?vista=crear'" class="btn btn-outline-secondary">
                            <i class="fas fa-user-plus me-1"></i> Crear Nuevo Estudiante
                        </button>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <?php if (empty($estudiantes)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle fa-2x mb-3"></i>
                            <h5>No hay matrículas registradas</h5>
                            <p>Los estudiantes aparecerán aquí cuando sean creados y asignados a un estado 'Matriculado'.</p>
                            <a href="listar.php?vista=crear" class="btn btn-primary">Ir a Crear Estudiante</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Estudiante</th>
                                        <th>Identificación</th>
                                        <th>Grado / Grupo</th>
                                        <th>Sede / Jornada</th>
                                        <th>Tipo Matrícula</th>
                                        <th>Estado</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($estudiantes as $e): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($e['primer_nombre'] . ' ' . $e['segundo_nombre'] . ' ' . $e['primer_apellido'] . ' ' . $e['segundo_apellido']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($e['email_institucional'] ?? ''); ?></small>
                                        <?php if(!empty($e['colegio_origen'])): ?>
                                            <div><span class="badge bg-light text-dark border">Origen: <?php echo htmlspecialchars($e['colegio_origen']); ?></span></div>
                                        <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($e['tipo_identificacion'] ?? '') . ' ' . htmlspecialchars($e['identificacion']); ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary"><?php echo htmlspecialchars($e['grado_nombre'] ?? 'Sin Grado'); ?></div>
                                            <span class="badge bg-info text-dark"><?php echo htmlspecialchars($e['grupo_nombre'] ?? 'Sin Grupo'); ?></span>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($e['sede_nombre'] ?? ''); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($e['jornada_nombre'] ?? ''); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($e['tipo_matricula'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo ($e['estado'] === 'Matriculado') ? 'success' : 'danger'; ?>">
                                                <?php echo htmlspecialchars($e['estado'] ?? 'Desconocido'); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="matriculas.php?vista=editar&id=<?php echo $e['id']; ?>" 
                                                   class="btn btn-sm btn-primary" title="Editar Matrícula / Asignar Grupo">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="matriculas.php?vista=retirar&id=<?php echo $e['id']; ?>" 
                                                   class="btn btn-sm btn-danger" title="Retirar Estudiante" 
                                                   onclick="return confirm('¿Está seguro de RETIRAR a este estudiante? Pasará a estado inactivo.')">
                                                    <i class="fas fa-user-times"></i>
                                                </a>
                                            </div>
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

        <!-- Vista EDITAR (Matricular / Reasignar) -->
        <?php if ($vista === 'editar' && $id): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <a href="matriculas.php?vista=listar" class="btn btn-outline-secondary mb-2">
                        <i class="fas fa-arrow-left"></i> Volver a la Lista
                    </a>
                    <h4 class="d-inline-block">
                        <i class="fas fa-school me-2"></i>
                        Gestión de Matrícula
                    </h4>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Información de Ubicación Académica</h5>
                        </div>
                        <div class="card-body">
                            <?php if (isset($error_message)): ?>
                                <div class="alert alert-danger"><?php echo $error_message; ?></div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <input type="hidden" name="estudiante_id" value="<?php echo $estudiante['id']; ?>">
                                
                                <!-- Datos del estudiante (Solo lectura) -->
                                <div class="alert alert-light border d-flex align-items-center mb-4">
                                    <i class="fas fa-user-circle fa-2x me-3 text-secondary"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($estudiante['primer_nombre'] . ' ' . $estudiante['primer_apellido']); ?></div>
                                        <div class="small text-muted">ID: <?php echo htmlspecialchars($estudiante['identificacion']); ?></div>
                                    </div>
                                </div>

                                <!-- Selección Académica -->
                                <h6 class="text-primary border-bottom pb-2 mb-3">Asignación de Grupo</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="grado_id" class="form-label required-field">Grado</label>
                                        <select class="form-select" id="grado_id" name="grado_id" required onchange="cargarGrupos()">
                                            <option value="">Seleccione Grado...</option>
                                            <?php foreach ($grados as $g): ?>
                                                <option value="<?php echo $g['id']; ?>" 
                                                        data-nivel="<?php echo $g['nivel_id']; ?>"
                                                        <?php echo ($estudiante['grado_id'] ?? '') == $g['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($g['nombre']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="grupo_id" class="form-label required-field">Grupo</label>
                                        <select class="form-select" id="grupo_id" name="grupo_id" required>
                                            <option value="">Seleccione primero el Grado...</option>
                                            <?php 
                                            // Filtrar grupos por el grado actual seleccionado en el form o por defecto
                                            $grado_actual = $estudiante['grado_id'] ?? null;
                                            foreach ($todos_los_grupos as $gr): 
                                                // Si el estudiante ya tiene un grupo, mostrar ese y otros del mismo grado
                                                // Si no, solo mostrar los del grado seleccionado dinamicamente
                                                if ($grado_actual && $gr['grado_id'] != $grado_actual) continue;
                                                if (!$grado_actual && !isset($_POST['grado_id'])) continue; // Lógica simple para JS
                                            ?>
                                                <option value="<?php echo $gr['id']; ?>" 
                                                        data-grado="<?php echo $gr['grado_id']; ?>"
                                                        <?php echo ($estudiante['grupo_id'] ?? '') == $gr['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($gr['nombre']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted text-truncate d-block">Sede: <span id="grupo-sede-preview">---</span></small>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="jornada_id" class="form-label required-field">Jornada</label>
                                        <select class="form-select" id="jornada_id" name="jornada_id" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($jornadas as $j): ?>
                                                <option value="<?php echo $j['id']; ?>" 
                                                        <?php echo ($estudiante['jornada_id'] ?? '') == $j['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($j['nombre']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <h6 class="text-primary border-bottom pb-2 mb-3 mt-4">Detalles de Matrícula</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="fecha_matricula" class="form-label">Fecha de Matrícula</label>
                                        <input type="date" class="form-control" id="fecha_matricula" name="fecha_matricula" 
                                               value="<?php echo $estudiante['fecha_matricula'] ?? date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="tipo_matricula" class="form-label">Tipo de Matrícula</label>
                                        <select class="form-select" id="tipo_matricula" name="tipo_matricula" required>
                                            <option value="Nuevo" <?php echo ($estudiante['tipo_matricula'] ?? '') == 'Nuevo' ? 'selected' : ''; ?>>Nuevo Ingreso</option>
                                            <option value="Antiguo" <?php echo ($estudiante['tipo_matricula'] ?? '') == 'Antiguo' ? 'selected' : ''; ?>>Antiguo (Promovido)</option>
                                            <option value="Repitente" <?php echo ($estudiante['tipo_matricula'] ?? '') == 'Repitente' ? 'selected' : ''; ?>>Repitente</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="estado" class="form-label">Estado</label>
                                        <select class="form-select" id="estado" name="estado" required>
                                            <option value="Matriculado" <?php echo ($estudiante['estado'] ?? '') == 'Matriculado' ? 'selected' : ''; ?>>Matriculado (Activo)</option>
                                            <option value="Retirado" <?php echo ($estudiante['estado'] ?? '') == 'Retirado' ? 'selected' : ''; ?>>Retirado</option>
                                            <option value="Graduado" <?php echo ($estudiante['estado'] ?? '') == 'Graduado' ? 'selected' : ''; ?>>Graduado</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="colegio_origen" class="form-label">Colegio de Procedencia</label>
                                        <input type="text" class="form-control" id="colegio_origen" name="colegio_origen" 
                                               value="<?php echo htmlspecialchars($estudiante['colegio_origen'] ?? ''); ?>" placeholder="Ej: Institución Educativa X">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="naturaleza_colegio_origen" class="form-label">Naturaleza Origen</label>
                                        <select class="form-select" id="naturaleza_colegio_origen" name="naturaleza_colegio_origen">
                                            <option value="">Seleccione...</option>
                                            <option value="Oficial" <?php echo ($estudiante['naturaleza_colegio_origen'] ?? '') == 'Oficial' ? 'selected' : ''; ?>>Oficial</option>
                                            <option value="Privado" <?php echo ($estudiante['naturaleza_colegio_origen'] ?? '') == 'Privado' ? 'selected' : ''; ?>>Privado</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-save me-2"></i>Guardar Cambios de Matrícula
                                        </button>
                                        <a href="matriculas.php?vista=listar" class="btn btn-secondary btn-lg">Cancelar</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Información lateral (Resumen) -->
                <div class="col-lg-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="fw-bold"><i class="fas fa-info-circle me-2"></i>Ayuda Contextual</h6>
                            <ul class="list-unstyled small text-muted">
                                <li class="mb-2"><i class="fas fa-check text-success me-1"></i> <strong>Grado:</strong> Define el nivel académico (ej: 6, 7, 8).</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-1"></i> <strong>Grupo:</strong> Define el salón específico (ej: 6-01, 6-02).</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-1"></i> <strong>Antiguo:</strong> Se usa cuando el estudiante fue promovido del año anterior.</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-1"></i> <strong>Repitente:</strong> El estudiante cursa el mismo grado nuevamente.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Botón flotante para volver al dashboard -->
    <button onclick="window.location.href='<?php echo ROOT_PATH; ?>/admin_dashboard.php'" class="btn btn-primary btn-dashboard btn-lg rounded-circle" title="Ir al Dashboard">
        <i class="fas fa-home"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Datos de grupos para filtrado dinámico (simulado con JS simple)
        const gruposData = <?php echo json_encode($todos_los_grupos); ?>;
        const sedesData = <?php echo json_encode($sedes); ?>;

        function cargarGrupos() {
            const gradoId = document.getElementById('grado_id').value;
            const grupoSelect = document.getElementById('grupo_id');
            const selectedGroupId = "<?php echo $estudiante['grupo_id'] ?? ''; ?>";
            
            // Limpiar opciones
            grupoSelect.innerHTML = '<option value="">Seleccione Grupo...</option>';

            if (gradoId) {
                // Filtrar grupos que pertenecen al grado seleccionado
                const gruposFiltrados = gruposData.filter(g => g.grado_id == gradoId);
                
                gruposFiltrados.forEach(g => {
                    const option = document.createElement('option');
                    option.value = g.id;
                    option.textContent = g.nombre;
                    option.dataset.sedeId = g.sede_id;
                    if(g.id == selectedGroupId) option.selected = true;
                    grupoSelect.appendChild(option);
                });
                
                // Disparar evento change para actualizar info de sede
                grupoSelect.dispatchEvent(new Event('change'));
            }
        }

        // Actualizar la vista previa de la sede al cambiar el grupo
        document.getElementById('grupo_id').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const sedeId = selectedOption.dataset.sedeId;
            const sedeInfo = sedesData.find(s => s.id == sedeId);
            const previewDiv = document.getElementById('grupo-sede-preview');
            
            if (sedeInfo) {
                previewDiv.textContent = sedeInfo.nombre;
                previewDiv.style.fontWeight = "bold";
            } else {
                previewDiv.textContent = "---";
            }
        });

        // Inicializar al cargar
        window.onload = function() {
            cargarGrupos();
        };
    </script>
</body>
</html>