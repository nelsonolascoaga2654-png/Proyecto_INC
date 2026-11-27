<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Iniciar sesión
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

// Verificar permisos (solo Admin y Psicólogo)
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin' && $user_role !== 'psicologo') {
    header('Location: ../../unauthorized.php');
    exit();
}

// Conexión a la base de datos y sistema de auditoría
require_once 'auditoria_psicologia.php';  // Esta línea es la que necesitas agregar
 $database = Database::getInstance();
 $db = $database->getConnection();

// Procesar formulario de agregar/editar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $query = "INSERT INTO psicologia_historia_clinica (estudiante_id, psicologo_asignado_id, fecha_apertura, motivo_consulta_principal, resumen_historial, evolucion_clinica, diagnosticos_principales, planes_tratamiento) 
                      VALUES (:estudiante_id, :psicologo_asignado_id, :fecha_apertura, :motivo_consulta_principal, :resumen_historial, :evolucion_clinica, :diagnosticos_principales, :planes_tratamiento)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
            $stmt->bindParam(':psicologo_asignado_id', $_POST['psicologo_asignado_id']);
            $stmt->bindParam(':fecha_apertura', $_POST['fecha_apertura']);
            $stmt->bindParam(':motivo_consulta_principal', $_POST['motivo_consulta_principal']);
            $stmt->bindParam(':resumen_historial', $_POST['resumen_historial']);
            $stmt->bindParam(':evolucion_clinica', $_POST['evolucion_clinica']);
            $stmt->bindParam(':diagnosticos_principales', $_POST['diagnosticos_principales']);
            $stmt->bindParam(':planes_tratamiento', $_POST['planes_tratamiento']);
            $stmt->execute();
            header('Location: historia_clinica.php?success=1');
            exit();
        } elseif ($_POST['action'] === 'edit') {
            $query = "UPDATE psicologia_historia_clinica 
                      SET estudiante_id = :estudiante_id, psicologo_asignado_id = :psicologo_asignado_id, fecha_apertura = :fecha_apertura, 
                          motivo_consulta_principal = :motivo_consulta_principal, resumen_historial = :resumen_historial, 
                          evolucion_clinica = :evolucion_clinica, diagnosticos_principales = :diagnosticos_principales, 
                          planes_tratamiento = :planes_tratamiento, fecha_cierre = :fecha_cierre, estado = :estado
                      WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $_POST['id']);
            $stmt->bindParam(':estudiante_id', $_POST['estudiante_id']);
            $stmt->bindParam(':psicologo_asignado_id', $_POST['psicologo_asignado_id']);
            $stmt->bindParam(':fecha_apertura', $_POST['fecha_apertura']);
            $stmt->bindParam(':motivo_consulta_principal', $_POST['motivo_consulta_principal']);
            $stmt->bindParam(':resumen_historial', $_POST['resumen_historial']);
            $stmt->bindParam(':evolucion_clinica', $_POST['evolucion_clinica']);
            $stmt->bindParam(':diagnosticos_principales', $_POST['diagnosticos_principales']);
            $stmt->bindParam(':planes_tratamiento', $_POST['planes_tratamiento']);
            $stmt->bindParam(':fecha_cierre', empty($_POST['fecha_cierre']) ? null : $_POST['fecha_cierre']);
            $stmt->bindParam(':estado', $_POST['estado']);
            $stmt->execute();
            header('Location: historia_clinica.php?success=2');
            exit();
        } elseif ($_POST['action'] === 'delete') {
            $query = "DELETE FROM psicologia_historia_clinica WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $_POST['id']);
            $stmt->execute();
            header('Location: historia_clinica.php?success=3');
            exit();
        }
    }
}

// Obtener lista de historias clínicas
 $query = "SELECT hc.*, e.primer_nombre, e.primer_apellido, e.segundo_apellido, u.nombre as psicologo_nombre
          FROM psicologia_historia_clinica hc
          LEFT JOIN estudiantes e ON hc.estudiante_id = e.id
          LEFT JOIN usuarios u ON hc.psicologo_asignado_id = u.id
          ORDER BY hc.fecha_apertura DESC";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $historias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de estudiantes
 $query = "SELECT id, primer_nombre, primer_apellido, segundo_apellido FROM estudiantes WHERE estado = 'Matriculado' ORDER BY primer_apellido, primer_nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de psicólogos
 $query = "SELECT id, nombre FROM usuarios WHERE rol_id = 6 AND status = 'Activo' ORDER BY nombre";
 $stmt = $db->prepare($query);
 $stmt->execute();
 $psicologos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener historia para editar
 $historia_editar = null;
if (isset($_GET['edit'])) {
    $query = "SELECT * FROM psicologia_historia_clinica WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['edit']);
    $stmt->execute();
    $historia_editar = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Obtener historia para ver
 $historia_ver = null;
if (isset($_GET['view'])) {
    $query = "SELECT * FROM psicologia_historia_clinica WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_GET['view']);
    $stmt->execute();
    $historia_ver = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Registrar acceso a información confidencial
    if ($historia_ver) {
        registrarAccesoConfidencial($_SESSION['user_id'], $historia_ver['id'], 'ver', 'Acceso desde historia clínica');
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historia Clínica - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
        }
        
        .navbar-dark { background: var(--primary-color) !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn-primary { background-color: var(--primary-color); border-color: var(--primary-color); }
        .btn-primary:hover { background-color: var(--secondary-color); border-color: var(--secondary-color); }
        .table-responsive { border-radius: 10px; overflow: hidden; }
        .modal-content { border-radius: 15px; }
        .estado-activa { background-color: #d4edda; }
        .estado-inactiva { background-color: #f8d7da; }
        .estado-cerrada { background-color: #e2e3e5; }
        .confidential-notice {
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../admin_dashboard.php">
                <i class="fas fa-graduation-cap me-2"></i>
                <strong>COLEGIO INTEGRAL DEL NORTE 2025</strong>
            </a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3">
                    <i class="fas fa-user me-1"></i>
                    <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>
                <a href="../../logout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container-fluid py-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
            <h1 class="h2">
                <i class="fas fa-notes-medical me-2 text-primary"></i>
                Historia Clínica
            </h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="fas fa-plus me-1"></i>Nueva Historia
                    </button>
                    <a href="../../admin_dashboard.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Volver
                    </a>
                </div>
            </div>
        </div>

        <!-- Aviso de confidencialidad -->
        <div class="confidential-notice">
            <div class="d-flex align-items-center">
                <i class="fas fa-lock fa-2x text-warning me-3"></i>
                <div>
                    <h5 class="mb-1">Información Confidencial</h5>
                    <p class="mb-0">Esta sección contiene información médica confidencial protegida por la ley. Solo el personal autorizado puede acceder a estos datos.</p>
                </div>
            </div>
        </div>

        <!-- Mensajes de éxito -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php 
            if ($_GET['success'] == 1) echo "Historia clínica agregada correctamente.";
            elseif ($_GET['success'] == 2) echo "Historia clínica actualizada correctamente.";
            elseif ($_GET['success'] == 3) echo "Historia clínica eliminada correctamente.";
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <!-- Tabla de historias clínicas -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Lista de Historias Clínicas</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Fecha Apertura</th>
                                <th>Estudiante</th>
                                <th>Psicólogo Asignado</th>
                                <th>Estado</th>
                                <th>Fecha Cierre</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historias as $historia): 
                                $clase_estado = '';
                                if ($historia['estado'] == 'Activa') $clase_estado = 'estado-activa';
                                elseif ($historia['estado'] == 'Inactiva') $clase_estado = 'estado-inactiva';
                                elseif ($historia['estado'] == 'Cerrada') $clase_estado = 'estado-cerrada';
                            ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($historia['fecha_apertura'])); ?></td>
                                <td>
                                    <?php 
                                    if ($historia['estudiante_id']) {
                                        echo htmlspecialchars($historia['primer_apellido'] . ' ' . 
                                              ($historia['segundo_apellido'] ? $historia['segundo_apellido'] . ' ' : '') . 
                                              $historia['primer_nombre']);
                                    } else {
                                        echo '<span class="text-muted">Sin estudiante asignado</span>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($historia['psicologo_nombre']); ?></td>
                                <td><span class="badge <?php echo $clase_estado; ?>"><?php echo htmlspecialchars($historia['estado']); ?></span></td>
                                <td><?php echo $historia['fecha_cierre'] ? date('d/m/Y', strtotime($historia['fecha_cierre'])) : '-'; ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $historia['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $historia['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $historia['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Agregar -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addModalLabel">Nueva Historia Clínica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="historia_clinica.php" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante_id" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante_id" name="estudiante_id" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                    <option value="<?php echo $estudiante['id']; ?>">
                                        <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . 
                                              ($estudiante['segundo_apellido'] ? $estudiante['segundo_apellido'] . ' ' : '') . 
                                              $estudiante['primer_nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="psicologo_asignado_id" class="form-label">Psicólogo Asignado</label>
                                <select class="form-select" id="psicologo_asignado_id" name="psicologo_asignado_id" required>
                                    <option value="">Seleccione un psicólogo</option>
                                    <?php foreach ($psicologos as $psicologo): ?>
                                    <option value="<?php echo $psicologo['id']; ?>">
                                        <?php echo htmlspecialchars($psicologo['nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_apertura" class="form-label">Fecha de Apertura</label>
                                <input type="date" class="form-control" id="fecha_apertura" name="fecha_apertura" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">Estado</label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="Activa" selected>Activa</option>
                                    <option value="Inactiva">Inactiva</option>
                                    <option value="Cerrada">Cerrada</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="motivo_consulta_principal" class="form-label">Motivo de Consulta Principal</label>
                            <textarea class="form-control" id="motivo_consulta_principal" name="motivo_consulta_principal" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="resumen_historial" class="form-label">Resumen del Historial</label>
                            <textarea class="form-control" id="resumen_historial" name="resumen_historial" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="evolucion_clinica" class="form-label">Evolución Clínica</label>
                            <textarea class="form-control" id="evolucion_clinica" name="evolucion_clinica" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="diagnosticos_principales" class="form-label">Diagnósticos Principales</label>
                            <textarea class="form-control" id="diagnosticos_principales" name="diagnosticos_principales" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="planes_tratamiento" class="form-label">Planes de Tratamiento</label>
                            <textarea class="form-control" id="planes_tratamiento" name="planes_tratamiento" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modales para cada historia (Ver, Editar, Eliminar) -->
    <?php foreach ($historias as $historia): ?>
    <!-- Modal Ver -->
    <div class="modal fade" id="viewModal<?php echo $historia['id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo $historia['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel<?php echo $historia['id']; ?>">Detalles de la Historia Clínica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Fecha de Apertura:</strong>
                            <p><?php echo date('d/m/Y', strtotime($historia['fecha_apertura'])); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Estado:</strong>
                            <p><span class="badge <?php echo $clase_estado; ?>"><?php echo htmlspecialchars($historia['estado']); ?></span></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Estudiante:</strong>
                            <p>
                                <?php 
                                if ($historia['estudiante_id']) {
                                    echo htmlspecialchars($historia['primer_apellido'] . ' ' . 
                                          ($historia['segundo_apellido'] ? $historia['segundo_apellido'] . ' ' : '') . 
                                          $historia['primer_nombre']);
                                } else {
                                    echo '<span class="text-muted">Sin estudiante asignado</span>';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Psicólogo Asignado:</strong>
                            <p><?php echo htmlspecialchars($historia['psicologo_nombre']); ?></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Fecha de Cierre:</strong>
                            <p><?php echo $historia['fecha_cierre'] ? date('d/m/Y', strtotime($historia['fecha_cierre'])) : '-'; ?></p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <strong>Motivo de Consulta Principal:</strong>
                        <p><?php echo nl2br(htmlspecialchars($historia['motivo_consulta_principal'])); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Resumen del Historial:</strong>
                        <p><?php echo nl2br(htmlspecialchars($historia['resumen_historial'] ?? 'Sin resumen')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Evolución Clínica:</strong>
                        <p><?php echo nl2br(htmlspecialchars($historia['evolucion_clinica'] ?? 'Sin evolución registrada')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Diagnósticos Principales:</strong>
                        <p><?php echo nl2br(htmlspecialchars($historia['diagnosticos_principales'] ?? 'Sin diagnósticos registrados')); ?></p>
                    </div>
                    <div class="mb-3">
                        <strong>Planes de Tratamiento:</strong>
                        <p><?php echo nl2br(htmlspecialchars($historia['planes_tratamiento'] ?? 'Sin planes registrados')); ?></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar -->
    <div class="modal fade" id="editModal<?php echo $historia['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $historia['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel<?php echo $historia['id']; ?>">Editar Historia Clínica</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="historia_clinica.php" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?php echo $historia['id']; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante_id_edit<?php echo $historia['id']; ?>" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante_id_edit<?php echo $historia['id']; ?>" name="estudiante_id" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                    <option value="<?php echo $estudiante['id']; ?>" <?php echo $historia['estudiante_id'] == $estudiante['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . 
                                              ($estudiante['segundo_apellido'] ? $estudiante['segundo_apellido'] . ' ' : '') . 
                                              $estudiante['primer_nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="psicologo_asignado_id_edit<?php echo $historia['id']; ?>" class="form-label">Psicólogo Asignado</label>
                                <select class="form-select" id="psicologo_asignado_id_edit<?php echo $historia['id']; ?>" name="psicologo_asignado_id" required>
                                    <option value="">Seleccione un psicólogo</option>
                                    <?php foreach ($psicologos as $psicologo): ?>
                                    <option value="<?php echo $psicologo['id']; ?>" <?php echo $historia['psicologo_asignado_id'] == $psicologo['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($psicologo['nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_apertura_edit<?php echo $historia['id']; ?>" class="form-label">Fecha de Apertura</label>
                                <input type="date" class="form-control" id="fecha_apertura_edit<?php echo $historia['id']; ?>" name="fecha_apertura" 
                                       value="<?php echo date('Y-m-d', strtotime($historia['fecha_apertura'])); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="estado_edit<?php echo $historia['id']; ?>" class="form-label">Estado</label>
                                <select class="form-select" id="estado_edit<?php echo $historia['id']; ?>" name="estado" required>
                                    <option value="Activa" <?php echo $historia['estado'] == 'Activa' ? 'selected' : ''; ?>>Activa</option>
                                    <option value="Inactiva" <?php echo $historia['estado'] == 'Inactiva' ? 'selected' : ''; ?>>Inactiva</option>
                                    <option value="Cerrada" <?php echo $historia['estado'] == 'Cerrada' ? 'selected' : ''; ?>>Cerrada</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_cierre_edit<?php echo $historia['id']; ?>" class="form-label">Fecha de Cierre</label>
                                <input type="date" class="form-control" id="fecha_cierre_edit<?php echo $historia['id']; ?>" name="fecha_cierre" 
                                       value="<?php echo $historia['fecha_cierre'] ? date('Y-m-d', strtotime($historia['fecha_cierre'])) : ''; ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="motivo_consulta_principal_edit<?php echo $historia['id']; ?>" class="form-label">Motivo de Consulta Principal</label>
                            <textarea class="form-control" id="motivo_consulta_principal_edit<?php echo $historia['id']; ?>" name="motivo_consulta_principal" rows="4" required><?php echo htmlspecialchars($historia['motivo_consulta_principal']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="resumen_historial_edit<?php echo $historia['id']; ?>" class="form-label">Resumen del Historial</label>
                            <textarea class="form-control" id="resumen_historial_edit<?php echo $historia['id']; ?>" name="resumen_historial" rows="4"><?php echo htmlspecialchars($historia['resumen_historial'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="evolucion_clinica_edit<?php echo $historia['id']; ?>" class="form-label">Evolución Clínica</label>
                            <textarea class="form-control" id="evolucion_clinica_edit<?php echo $historia['id']; ?>" name="evolucion_clinica" rows="4"><?php echo htmlspecialchars($historia['evolucion_clinica'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="diagnosticos_principales_edit<?php echo $historia['id']; ?>" class="form-label">Diagnósticos Principales</label>
                            <textarea class="form-control" id="diagnosticos_principales_edit<?php echo $historia['id']; ?>" name="diagnosticos_principales" rows="4"><?php echo htmlspecialchars($historia['diagnosticos_principales'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="planes_tratamiento_edit<?php echo $historia['id']; ?>" class="form-label">Planes de Tratamiento</label>
                            <textarea class="form-control" id="planes_tratamiento_edit<?php echo $historia['id']; ?>" name="planes_tratamiento" rows="4"><?php echo htmlspecialchars($historia['planes_tratamiento'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Eliminar -->
    <div class="modal fade" id="deleteModal<?php echo $historia['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $historia['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel<?php echo $historia['id']; ?>">Confirmar Eliminación</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Está seguro de que desea eliminar esta historia clínica?</p>
                    <p><strong>Fecha de Apertura:</strong> <?php echo date('d/m/Y', strtotime($historia['fecha_apertura'])); ?></p>
                    <p><strong>Estudiante:</strong> 
                        <?php 
                        if ($historia['estudiante_id']) {
                            echo htmlspecialchars($historia['primer_apellido'] . ' ' . 
                                  ($historia['segundo_apellido'] ? $historia['segundo_apellido'] . ' ' : '') . 
                                  $historia['primer_nombre']);
                        } else {
                            echo '<span class="text-muted">Sin estudiante asignado</span>';
                        }
                        ?>
                    </p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Advertencia:</strong> Esta acción es irreversible y eliminará permanentemente toda la información clínica asociada.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form action="historia_clinica.php" method="post" style="display: inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $historia['id']; ?>">
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para registrar acceso a información confidencial
        function logAccess(id) {
            // Aquí se podría implementar un registro de auditoría
            console.log('Acceso a información confidencial ID: ' + id + ' por usuario: <?php echo $_SESSION['user_id']; ?>');
        }
        
        // Registrar acceso cuando se abre un modal de visualización
        document.addEventListener('DOMContentLoaded', function() {
            <?php foreach ($historias as $historia): ?>
            document.getElementById('viewModal<?php echo $historia['id']; ?>').addEventListener('show.bs.modal', function () {
                logAccess(<?php echo $historia['id']; ?>);
            });
            <?php endforeach; ?>
        });
    </script>
</body>
</html>