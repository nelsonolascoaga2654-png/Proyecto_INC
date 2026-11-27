<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../../bootstrap.php';
// Verificar autenticación y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? '') !== 'docente') {
    header('Location: ../../index.php');
    exit();
}

 $page_title = "Catálogo de Clases";
 $user_name = $_SESSION['user_name'] ?? 'Docente';

// Conexión a base de datos
try {
    $db = Database::getInstance()->getConnection();
    
    $docente_id = $_SESSION['user_id'];

    // Obtener las clases que son relevantes para el docente según su carga
    $stmt = $db->prepare("
        SELECT c.*, g.nombre as grado_nombre, a.nombre as area_nombre, a.codigo as area_codigo
        FROM clase c 
        LEFT JOIN grados g ON c.grado_id = g.id 
        LEFT JOIN areas a ON c.area_id = a.id
        WHERE c.grado_id IN (SELECT DISTINCT grado_id FROM carga WHERE usuario_id = ?)
           OR c.area_id IN (SELECT DISTINCT area_id FROM carga WHERE usuario_id = ?)
        ORDER BY g.nombre, a.nombre, c.nombre_clase
    ");
    $stmt->execute([$docente_id, $docente_id]);
    $clases = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener todos los grados y áreas para los filtros/selects
    $stmt = $db->query("SELECT * FROM grados ORDER BY nombre");
    $grados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $db->query("SELECT * FROM areas ORDER BY nombre");
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error_message = "Error de conexión: " . $e->getMessage();
    $clases = [];
    $grados = [];
    $areas = [];
}

// Nota: La funcionalidad de importación y eliminación suele ser tarea de administradores.
// Se incluye aquí si se le concede este permiso al docente.
// Procesar descarga de modelo Excel
if (isset($_GET['action']) && $_GET['action'] === 'descargar_modelo') {
    $filename = "modelo_clases.csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF"); // BOM para Excel
    
    // Escribir comentarios con referencias
    fwrite($output, "# REFERENCIAS DE CÓDIGOS PARA IMPORTACIÓN DE CLASES\n");
    fwrite($output, "# GRADOS (grado_id)\n");
    foreach ($grados as $grado) {
        fwrite($output, "# {$grado['id']} = {$grado['nombre']}\n");
    }
    fwrite($output, "# ÁREAS (area_id)\n");
    foreach ($areas as $area) {
        fwrite($output, "# {$area['id']} = {$area['nombre']} ({$area['codigo']})\n");
    }
    fwrite($output, "# INSTRUCCIONES: Elimine las líneas con # y complete los datos.\n");

    $headers = ['grado_id', 'area_id', 'nombre_clase', 'estandar', 'contenidos_generales', 'contenidos_especificos', 'dba', 'ods', 'aprendizajes', 'evidencias_aprendizaje'];
    fputcsv($output, $headers);
    
    $data = [['1', '1', 'Ejemplo de clase', 'Ejemplo de estándar', '...', '...', '...', '...', '...', '...']];
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

// Procesar importación (si se permite)
if (isset($_POST['action']) && $_POST['action'] === 'importar') {
    // ... (código de importación similar al del admin) ...
    // Es importante validar aquí si el docente tiene permiso para crear clases.
    // Por ahora, se asume que no lo tiene y se muestra un mensaje.
    $_SESSION['error_message'] = "No tienes permisos para importar clases. Contacta al administrador.";
    header("Location: clases.php");
    exit();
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
            <h3><i class="fas fa-chalkboard me-2"></i>Catálogo de Clases</h3>
            <div>
                <!-- El botón de importar podría estar deshabilitado o no mostrarse para el docente -->
                <a href="clases.php?action=descargar_modelo" class="btn btn-outline-success me-2">
                    <i class="fas fa-download me-1"></i> Descargar Modelo
                </a>
                <!-- <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#importarModal">
                    <i class="fas fa-upload me-1"></i> Importar Clases
                </button> -->
            </div>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="busquedaClase" placeholder="Buscar por nombre de clase...">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filtroGrado">
                            <option value="">Todos los grados</option>
                            <?php foreach ($grados as $grado): ?>
                                <option value="<?php echo $grado['id']; ?>"><?php echo htmlspecialchars($grado['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filtroArea">
                            <option value="">Todas las áreas</option>
                            <?php foreach ($areas as $area): ?>
                                <option value="<?php echo $area['id']; ?>"><?php echo htmlspecialchars($area['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-secondary w-100" onclick="limpiarFiltros()">
                            <i class="fas fa-eraser me-1"></i> Limpiar
                        </button>
                    </div>
                </div>

                <?php if (empty($clases)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No hay clases registradas que correspondan a tu carga académica.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle" id="tablaClases">
                            <thead class="table-dark">
                                <tr>
                                    <th>Nombre de la Clase</th>
                                    <th>Grado</th>
                                    <th>Área</th>
                                    <th>Estándar</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clases as $clase): ?>
                                <tr data-grado="<?php echo $clase['grado_id']; ?>" data-area="<?php echo $clase['area_id']; ?>">
                                    <td><?php echo htmlspecialchars($clase['nombre_clase']); ?></td>
                                    <td><?php echo htmlspecialchars($clase['grado_nombre'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($clase['area_nombre'] ?? 'N/A'); ?></td>
                                    <td>
                                        <div class="content-preview" style="max-height: 50px; overflow: hidden;">
                                            <?php echo htmlspecialchars($clase['estandar'] ?? 'N/A'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" onclick="verDetalles(<?php echo $clase['id']; ?>)" title="Ver Detalles">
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
                    <h5 class="modal-title">Detalles de la Clase</h5>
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
        const clasesData = <?php echo json_encode($clases); ?>;

        function verDetalles(claseId) {
            const clase = clasesData.find(c => c.id == claseId);
            if (!clase) return;

            const contenido = `
                <p><strong>Nombre:</strong> ${clase.nombre_clase}</p>
                <p><strong>Grado:</strong> ${clase.grado_nombre}</p>
                <p><strong>Área:</strong> ${clase.area_nombre}</p>
                <hr>
                <p><strong>Estándar:</strong><br>${clase.estandar ?? 'N/A'}</p>
                <p><strong>Contenidos Generales:</strong><br>${clase.contenidos_generales ?? 'N/A'}</p>
                <p><strong>Contenidos Específicos:</strong><br>${clase.contenidos_especificos ?? 'N/A'}</p>
                <p><strong>DBA:</strong><br>${clase.dba ?? 'N/A'}</p>
                <p><strong>ODS:</strong><br>${clase.ods ?? 'N/A'}</p>
                <p><strong>Aprendizajes:</strong><br>${clase.aprendizajes ?? 'N/A'}</p>
                <p><strong>Evidencias de Aprendizaje:</strong><br>${clase.evidencias_aprendizaje ?? 'N/A'}</p>
            `;
            document.getElementById('detallesContenido').innerHTML = contenido;
            new bootstrap.Modal(document.getElementById('detallesModal')).show();
        }

        document.getElementById('busquedaClase').addEventListener('input', filtrarTabla);
        document.getElementById('filtroGrado').addEventListener('change', filtrarTabla);
        document.getElementById('filtroArea').addEventListener('change', filtrarTabla);

        function filtrarTabla() {
            const busqueda = document.getElementById('busquedaClase').value.toLowerCase();
            const filtroGrado = document.getElementById('filtroGrado').value;
            const filtroArea = document.getElementById('filtroArea').value;
            const filas = document.querySelectorAll('#tablaClases tbody tr');

            filas.forEach(fila => {
                const nombre = fila.querySelector('td:nth-child(1)').textContent.toLowerCase();
                const gradoId = fila.dataset.grado;
                const areaId = fila.dataset.area;

                const coincideBusqueda = nombre.includes(busqueda);
                const coincideGrado = !filtroGrado || gradoId === filtroGrado;
                const coincideArea = !filtroArea || areaId === filtroArea;

                fila.style.display = coincideBusqueda && coincideGrado && coincideArea ? '' : 'none';
            });
        }

        function limpiarFiltros() {
            document.getElementById('busquedaClase').value = '';
            document.getElementById('filtroGrado').value = '';
            document.getElementById('filtroArea').value = '';
            filtrarTabla();
        }
    </script>
</body>
</html>