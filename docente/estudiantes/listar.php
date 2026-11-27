<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Lista de Estudiantes";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    // Obtener los estudiantes asignados al docente según su carga académica
    $stmt = $db->prepare("
        SELECT DISTINCT
            e.id, e.identificacion, e.primer_nombre, e.segundo_nombre, e.primer_apellido, e.segundo_apellido,
            e.email_personal, e.celular, e.fecha_nacimiento, e.genero,
            g.nombre as grado_nombre, gr.nombre as grupo_nombre, a.nombre as area_nombre
        FROM estudiantes e
        JOIN carga c ON e.grado_id = c.grado_id AND e.grupo_id = c.grupo_id
        JOIN grados g ON e.grado_id = g.id
        JOIN grupos gr ON e.grupo_id = gr.id
        JOIN areas a ON c.area_id = a.id
        WHERE c.usuario_id = ? AND e.estado = 'Matriculado'
        ORDER BY g.nombre, gr.nombre, e.primer_apellido, e.primer_nombre
    ");
    $stmt->execute([$docente_id]);
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener grados y grupos únicos para los filtros
    $stmt = $db->prepare("
        SELECT DISTINCT g.id, g.nombre, gr.id as grupo_id, gr.nombre as grupo_nombre
        FROM carga c
        JOIN grados g ON c.grado_id = g.id
        JOIN grupos gr ON c.grupo_id = gr.id
        WHERE c.usuario_id = ?
        ORDER BY g.nombre, gr.nombre
    ");
    $stmt->execute([$docente_id]);
    $grupos_grados = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $estudiantes = [];
    $grupos_grados = [];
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
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fas fa-list me-2"></i>Lista de Estudiantes</h3>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <!-- Filtros -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="busquedaEstudiante" placeholder="Buscar por nombre o identificación...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filtroGrado">
                            <option value="">Todos los grados</option>
                            <?php 
                            $grados_unicos = [];
                            foreach ($grupos_grados as $gg) {
                                if (!in_array($gg['id'], $grados_unicos)) {
                                    $grados_unicos[] = $gg['id'];
                                    echo "<option value='{$gg['id']}'>{$gg['nombre']}</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filtroGrupo">
                            <option value="">Todos los grupos</option>
                            <!-- Opciones de grupo se cargarán con JS -->
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-secondary w-100" onclick="limpiarFiltros()">
                            <i class="fas fa-eraser me-1"></i> Limpiar
                        </button>
                    </div>
                </div>

                <?php if (empty($estudiantes)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No tienes estudiantes asignados a tu carga académica.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" id="tablaEstudiantes">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre Completo</th>
                                    <th>Identificación</th>
                                    <th>Grado / Grupo</th>
                                    <th>Contacto</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($estudiantes as $estudiante): ?>
                                <tr data-grado="<?php echo $estudiante['grado_id']; ?>" data-grupo="<?php echo $estudiante['grupo_id']; ?>">
                                    <td><?php echo $estudiante['id']; ?></td>
                                    <td><?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . $estudiante['segundo_apellido'] . ' ' . $estudiante['primer_nombre'] . ' ' . $estudiante['segundo_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($estudiante['identificacion']); ?></td>
                                    <td><?php echo htmlspecialchars($estudiante['grado_nombre'] . ' ' . $estudiante['grupo_nombre']); ?></td>
                                    <td>
                                        <small>
                                            <?php if ($estudiante['email_personal']): ?>
                                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($estudiante['email_personal']); ?><br>
                                            <?php endif; ?>
                                            <?php if ($estudiante['celular']): ?>
                                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($estudiante['celular']); ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" onclick="verDetalles(<?php echo htmlspecialchars(json_encode($estudiante)); ?>)" title="Ver Detalles">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal para ver detalles -->
    <div class="modal fade" id="detallesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Estudiante</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detallesContenido">
                    <!-- Los detalles se cargarán aquí con JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const gruposPorGrado = <?php echo json_encode($grupos_grados); ?>;
        
        function verDetalles(estudiante) {
            const contenido = `
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>ID:</strong> ${estudiante.id}</p>
                        <p><strong>Nombre Completo:</strong> ${estudiante.primer_apellido} ${estudiante.segundo_apellido} ${estudiante.primer_nombre} ${estudiante.segundo_nombre}</p>
                        <p><strong>Identificación:</strong> ${estudiante.identificacion}</p>
                        <p><strong>Fecha de Nacimiento:</strong> ${new Date(estudiante.fecha_nacimiento).toLocaleDateString('es-CO')}</p>
                        <p><strong>Género:</strong> ${estudiante.genero}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Grado:</strong> ${estudiante.grado_nombre}</p>
                        <p><strong>Grupo:</strong> ${estudiante.grupo_nombre}</p>
                        <p><strong>Email Personal:</strong> ${estudiante.email_personal || 'N/A'}</p>
                        <p><strong>Celular:</strong> ${estudiante.celular || 'N/A'}</p>
                    </div>
                </div>
            `;
            document.getElementById('detallesContenido').innerHTML = contenido;
            new bootstrap.Modal(document.getElementById('detallesModal')).show();
        }

        document.getElementById('busquedaEstudiante').addEventListener('input', filtrarTabla);
        document.getElementById('filtroGrado').addEventListener('change', function() {
            actualizarGrupos(this.value);
            filtrarTabla();
        });
        document.getElementById('filtroGrupo').addEventListener('change', filtrarTabla);

        function actualizarGrupos(gradoId) {
            const grupoSelect = document.getElementById('filtroGrupo');
            grupoSelect.innerHTML = '<option value="">Todos los grupos</option>';

            if (gradoId) {
                const grupos = gruposPorGrado.filter(gg => gg.id == gradoId);
                grupos.forEach(g => {
                    grupoSelect.innerHTML += `<option value="${g.grupo_id}">${g.grupo_nombre}</option>`;
                });
            }
        }

        function filtrarTabla() {
            const busqueda = document.getElementById('busquedaEstudiante').value.toLowerCase();
            const filtroGrado = document.getElementById('filtroGrado').value;
            const filtroGrupo = document.getElementById('filtroGrupo').value;
            const filas = document.querySelectorAll('#tablaEstudiantes tbody tr');

            filas.forEach(fila => {
                const nombre = fila.querySelector('td:nth-child(2)').textContent.toLowerCase();
                const identificacion = fila.querySelector('td:nth-child(3)').textContent.toLowerCase();
                const gradoId = fila.dataset.grado;
                const grupoId = fila.dataset.grupo;

                const coincideBusqueda = nombre.includes(busqueda) || identificacion.includes(busqueda);
                const coincideGrado = !filtroGrado || gradoId === filtroGrado;
                const coincideGrupo = !filtroGrupo || grupoId === filtroGrupo;

                fila.style.display = coincideBusqueda && coincideGrado && coincideGrupo ? '' : 'none';
            });
        }

        function limpiarFiltros() {
            document.getElementById('busquedaEstudiante').value = '';
            document.getElementById('filtroGrado').value = '';
            document.getElementById('filtroGrupo').innerHTML = '<option value="">Todos los grupos</option>';
            filtrarTabla();
        }
    </script>
</body>
</html>