<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

// Verificar rol
 $user_role = strtolower($_SESSION['user_role'] ?? '');
if ($user_role !== 'admin') {
    header('Location: ../../unauthorized.php');
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'eliminar':
                $id = $_POST['id'] ?? 0;
                if ($id > 0) {
                    try {
                        $stmt = $db->prepare("DELETE FROM rol WHERE id = :id");
                        $stmt->bindParam(':id', $id);
                        $stmt->execute();
                        $mensaje = "Rol eliminado correctamente";
                    } catch (PDOException $e) {
                        $error = "Error al eliminar rol: " . $e->getMessage();
                    }
                }
                break;
        }
    }
}

// Obtener lista de roles
try {
    $stmt = $db->query("SELECT * FROM rol ORDER BY nombre");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error al obtener roles: " . $e->getMessage();
    $roles = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Roles - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table-responsive { border-radius: 10px; overflow: hidden; }
        .btn-action { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .modal-content { border-radius: 15px; }
        .modal-header { border-bottom: 1px solid rgba(0,0,0,.1); }
        .modal-footer { border-top: 1px solid rgba(0,0,0,.1); }
        .permisos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 10px; }
        .permiso-item { padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user-shield me-2"></i>Gestión de Roles</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#rolModal">
                <i class="fas fa-plus me-2"></i>Nuevo Rol
            </button>
        </div>

        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Permisos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($roles as $rol): ?>
                                <tr>
                                    <td><?php echo $rol['id']; ?></td>
                                    <td><?php echo htmlspecialchars($rol['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($rol['descripcion'] ?? ''); ?></td>
                                    <td>
                                        <?php 
                                        $permisos = json_decode($rol['permisos'] ?? '{}', true);
                                        $count = is_array($permisos) ? count(array_filter($permisos)) : 0;
                                        echo $count . ' permisos';
                                        ?>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-info btn-action" onclick="verRol(<?php echo $rol['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning btn-action" onclick="editarRol(<?php echo $rol['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger btn-action" onclick="eliminarRol(<?php echo $rol['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para crear/editar rol -->
    <div class="modal fade" id="rolModal" tabindex="-1" aria-labelledby="rolModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rolModalLabel">Nuevo Rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="rolForm">
                        <input type="hidden" id="rolId" name="id">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Permisos</label>
                            <div class="permisos-grid">
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="piar_ver" name="permisos[piar_ver]">
                                        <label class="form-check-label" for="piar_ver">Ver PIAR</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="piar_editar" name="permisos[piar_editar]">
                                        <label class="form-check-label" for="piar_editar">Editar PIAR</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="psicologia_ver" name="permisos[psicologia_ver]">
                                        <label class="form-check-label" for="psicologia_ver">Ver Psicología</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="psicologia_editar" name="permisos[psicologia_editar]">
                                        <label class="form-check-label" for="psicologia_editar">Editar Psicología</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="parcelador_ver" name="permisos[parcelador_ver]">
                                        <label class="form-check-label" for="parcelador_ver">Ver Parcelador</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="parcelador_editar" name="permisos[parcelador_editar]">
                                        <label class="form-check-label" for="parcelador_editar">Editar Parcelador</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="examview_ver" name="permisos[examview_ver]">
                                        <label class="form-check-label" for="examview_ver">Ver ExamView</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="examview_editar" name="permisos[examview_editar]">
                                        <label class="form-check-label" for="examview_editar">Editar ExamView</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="evaluacion_ver" name="permisos[evaluacion_ver]">
                                        <label class="form-check-label" for="evaluacion_ver">Ver Evaluación</label>
                                    </div>
                                </div>
                                <div class="permiso-item">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="evaluacion_editar" name="permisos[evaluacion_editar]">
                                        <label class="form-check-label" for="evaluacion_editar">Editar Evaluación</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarRol()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver detalles del rol -->
    <div class="modal fade" id="verRolModal" tabindex="-1" aria-labelledby="verRolModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verRolModalLabel">Detalles del Rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="rolDetalles"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para ver detalles de un rol
        function verRol(id) {
            fetch('roles_detalle.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    let permisosHtml = '';
                    const permisos = data.permisos ? JSON.parse(data.permisos) : {};
                    
                    for (const [key, value] of Object.entries(permisos)) {
                        const nombrePermiso = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                        permisosHtml += `
                            <div class="col-md-6 mb-2">
                                <i class="fas fa-${value ? 'check text-success' : 'times text-danger'} me-2"></i>
                                ${nombrePermiso}
                            </div>
                        `;
                    }
                    
                    let detalles = `
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>ID:</strong> ${data.id}
                            </div>
                            <div class="col-md-6">
                                <strong>Nombre:</strong> ${data.nombre}
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <strong>Descripción:</strong> ${data.descripcion || 'Sin descripción'}
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <strong>Permisos:</strong>
                                <div class="row mt-2">
                                    ${permisosHtml}
                                </div>
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('rolDetalles').innerHTML = detalles;
                    new bootstrap.Modal(document.getElementById('verRolModal')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles del rol');
                });
        }

        // Función para editar un rol
        function editarRol(id) {
            fetch('roles_detalle.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('rolId').value = data.id;
                    document.getElementById('nombre').value = data.nombre;
                    document.getElementById('descripcion').value = data.descripcion || '';
                    
                    // Limpiar checkboxes
                    document.querySelectorAll('input[name^="permisos"]').forEach(checkbox => {
                        checkbox.checked = false;
                    });
                    
                    // Marcar permisos existentes
                    if (data.permisos) {
                        const permisos = JSON.parse(data.permisos);
                        for (const [key, value] of Object.entries(permisos)) {
                            const checkbox = document.getElementById(key);
                            if (checkbox) {
                                checkbox.checked = value;
                            }
                        }
                    }
                    
                    document.getElementById('rolModalLabel').textContent = 'Editar Rol';
                    new bootstrap.Modal(document.getElementById('rolModal')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos del rol');
                });
        }

        // Función para guardar un rol
        function guardarRol() {
            const form = document.getElementById('rolForm');
            const formData = new FormData(form);
            
            // Procesar permisos
            const permisos = {};
            document.querySelectorAll('input[name^="permisos"]').forEach(checkbox => {
                const key = checkbox.name.replace('permisos[', '').replace(']', '');
                permisos[key] = checkbox.checked;
            });
            
            formData.append('permisos', JSON.stringify(permisos));
            
            fetch('roles_guardar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar el rol');
            });
        }

        // Función para eliminar un rol
        function eliminarRol(id) {
            if (confirm('¿Está seguro de eliminar este rol? Esta acción no se puede deshacer.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Resetear formulario al cerrar modal
        document.getElementById('rolModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('rolForm').reset();
            document.getElementById('rolId').value = '';
            document.getElementById('rolModalLabel').textContent = 'Nuevo Rol';
        });
    </script>
</body>
</html>