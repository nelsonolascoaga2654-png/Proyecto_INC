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
                        $stmt = $db->prepare("DELETE FROM usuarios WHERE id = :id");
                        $stmt->bindParam(':id', $id);
                        $stmt->execute();
                        $mensaje = "Usuario eliminado correctamente";
                    } catch (PDOException $e) {
                        $error = "Error al eliminar usuario: " . $e->getMessage();
                    }
                }
                break;
                
            case 'cambiar_estado':
                $id = $_POST['id'] ?? 0;
                $estado = $_POST['estado'] ?? 'Inactivo';
                if ($id > 0) {
                    try {
                        $stmt = $db->prepare("UPDATE usuarios SET status = :status WHERE id = :id");
                        $stmt->bindParam(':status', $estado);
                        $stmt->bindParam(':id', $id);
                        $stmt->execute();
                        $mensaje = "Estado del usuario actualizado correctamente";
                    } catch (PDOException $e) {
                        $error = "Error al actualizar estado: " . $e->getMessage();
                    }
                }
                break;
        }
    }
}

// Obtener lista de usuarios
try {
    $stmt = $db->query("SELECT u.*, r.nombre as rol_nombre FROM usuarios u LEFT JOIN rol r ON u.rol_id = r.id ORDER BY u.nombre");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error al obtener usuarios: " . $e->getMessage();
    $usuarios = [];
}

// Obtener roles para el formulario
try {
    $stmt = $db->query("SELECT * FROM rol ORDER BY nombre");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $roles = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table-responsive { border-radius: 10px; overflow: hidden; }
        .btn-action { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .modal-content { border-radius: 15px; }
        .modal-header { border-bottom: 1px solid rgba(0,0,0,.1); }
        .modal-footer { border-top: 1px solid rgba(0,0,0,.1); }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users me-2"></i>Gestión de Usuarios</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#usuarioModal">
                <i class="fas fa-plus me-2"></i>Nuevo Usuario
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
                                <th>Usuario</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario): ?>
                                <tr>
                                    <td><?php echo $usuario['id']; ?></td>
                                    <td><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></td>
                                    <td><?php echo htmlspecialchars($usuario['usuario']); ?></td>
                                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                    <td><?php echo htmlspecialchars($usuario['rol_nombre'] ?? 'Sin rol'); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $usuario['status'] === 'Activo' ? 'success' : 'danger'; ?>">
                                            <?php echo $usuario['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-info btn-action" onclick="verUsuario(<?php echo $usuario['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-warning btn-action" onclick="editarUsuario(<?php echo $usuario['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-<?php echo $usuario['status'] === 'Activo' ? 'secondary' : 'success'; ?> btn-action" 
                                                onclick="cambiarEstado(<?php echo $usuario['id']; ?>, '<?php echo $usuario['status'] === 'Activo' ? 'Inactivo' : 'Activo'; ?>')">
                                            <i class="fas fa-<?php echo $usuario['status'] === 'Activo' ? 'ban' : 'check'; ?>"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger btn-action" onclick="eliminarUsuario(<?php echo $usuario['id']; ?>)">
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

    <!-- Modal para crear/editar usuario -->
    <div class="modal fade" id="usuarioModal" tabindex="-1" aria-labelledby="usuarioModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="usuarioModalLabel">Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="usuarioForm">
                        <input type="hidden" id="usuarioId" name="id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label">Nombre</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apellido" class="form-label">Apellido</label>
                                <input type="text" class="form-control" id="apellido" name="apellido">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="usuario" class="form-label">Usuario</label>
                                <input type="text" class="form-control" id="usuario" name="usuario" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" id="password" name="password">
                                <div class="form-text">Dejar en blanco para mantener la contraseña actual</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="rol_id" class="form-label">Rol</label>
                                <select class="form-select" id="rol_id" name="rol_id" required>
                                    <option value="">Seleccionar rol</option>
                                    <?php foreach ($roles as $rol): ?>
                                        <option value="<?php echo $rol['id']; ?>"><?php echo htmlspecialchars($rol['nombre']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="celular" class="form-label">Celular</label>
                                <input type="text" class="form-control" id="celular" name="celular">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Estado</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="Activo">Activo</option>
                                    <option value="Inactivo">Inactivo</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarUsuario()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver detalles del usuario -->
    <div class="modal fade" id="verUsuarioModal" tabindex="-1" aria-labelledby="verUsuarioModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verUsuarioModalLabel">Detalles del Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="usuarioDetalles"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para ver detalles de un usuario
        function verUsuario(id) {
            fetch('usuarios_detalle.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    let detalles = `
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>ID:</strong> ${data.id}
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Usuario:</strong> ${data.usuario}
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Nombre:</strong> ${data.nombre} ${data.apellido || ''}
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Email:</strong> ${data.email || 'No especificado'}
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Celular:</strong> ${data.celular || 'No especificado'}
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Rol:</strong> ${data.rol_nombre || 'Sin rol'}
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Estado:</strong> <span class="badge bg-${data.status === 'Activo' ? 'success' : 'danger'}">${data.status}</span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Fecha de creación:</strong> ${new Date(data.created_at).toLocaleString()}
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Última actualización:</strong> ${new Date(data.updated_at).toLocaleString()}
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Último login:</strong> ${data.last_login ? new Date(data.last_login).toLocaleString() : 'Nunca'}
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('usuarioDetalles').innerHTML = detalles;
                    new bootstrap.Modal(document.getElementById('verUsuarioModal')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles del usuario');
                });
        }

        // Función para editar un usuario
        function editarUsuario(id) {
            fetch('usuarios_detalle.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('usuarioId').value = data.id;
                    document.getElementById('nombre').value = data.nombre;
                    document.getElementById('apellido').value = data.apellido || '';
                    document.getElementById('usuario').value = data.usuario;
                    document.getElementById('email').value = data.email || '';
                    document.getElementById('password').value = '';
                    document.getElementById('rol_id').value = data.rol_id || '';
                    document.getElementById('celular').value = data.celular || '';
                    document.getElementById('status').value = data.status;
                    
                    document.getElementById('usuarioModalLabel').textContent = 'Editar Usuario';
                    new bootstrap.Modal(document.getElementById('usuarioModal')).show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos del usuario');
                });
        }

        // Función para guardar un usuario
        function guardarUsuario() {
            const form = document.getElementById('usuarioForm');
            const formData = new FormData(form);
            
            // Si no se proporciona contraseña, eliminarla del formData
            if (!formData.get('password')) {
                formData.delete('password');
            }
            
            fetch('usuarios_guardar.php', {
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
                alert('Error al guardar el usuario');
            });
        }

        // Función para cambiar el estado de un usuario
        function cambiarEstado(id, estado) {
            if (confirm(`¿Está seguro de cambiar el estado del usuario a ${estado}?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="cambiar_estado">
                    <input type="hidden" name="id" value="${id}">
                    <input type="hidden" name="estado" value="${estado}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Función para eliminar un usuario
        function eliminarUsuario(id) {
            if (confirm('¿Está seguro de eliminar este usuario? Esta acción no se puede deshacer.')) {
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
        document.getElementById('usuarioModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('usuarioForm').reset();
            document.getElementById('usuarioId').value = '';
            document.getElementById('usuarioModalLabel').textContent = 'Nuevo Usuario';
        });
    </script>
</body>
</html>