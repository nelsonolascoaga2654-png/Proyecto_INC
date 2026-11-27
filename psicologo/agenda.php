<?php

// Parche de seguridad: cargar bootstrap (sesión segura + headers + CSRF + BD)
require_once __DIR__ . '/../bootstrap.php';
// Verificar sesión y rol
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role']) !== 'psicologo') {
    header('Location: ../index.php');
    exit();
}

// Conexión a base de datos
 $database = Database::getInstance();
 $db = $database->getConnection();

// Obtener datos de la agenda
 $query = "SELECT a.*, e.primer_nombre, e.primer_apellido, e.identificacion 
          FROM psicologia_agenda a 
          JOIN estudiantes e ON a.estudiante_id = e.id 
          WHERE a.psicologo_id = :psicologo_id 
          ORDER BY a.fecha_cita";
 $stmt = $db->prepare($query);
 $stmt->bindParam(':psicologo_id', $_SESSION['user_id']);
 $stmt->execute();
 $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener estudiantes para el formulario
 $query = "SELECT id, primer_nombre, primer_apellido, identificacion FROM estudiantes ORDER BY primer_apellido, primer_nombre";
 $stmt = $db->query($query);
 $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda - CIN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table th { background-color: #f8f9fa; }
        .badge { font-size: 0.8em; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; }
        .calendar-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        .calendar-day {
            flex: 1;
            min-width: 300px;
            max-width: 400px;
        }
        .cita-card {
            margin-bottom: 10px;
            cursor: pointer;
        }
        .cita-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Agenda</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevaCitaModal">
                <i class="fas fa-plus me-1"></i>Nueva Cita
            </button>
        </div>

        <!-- Vista de Calendario -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Vista de Calendario</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <button class="btn btn-sm btn-outline-secondary" id="prevWeek">
                        <i class="fas fa-chevron-left"></i> Semana Anterior
                    </button>
                    <h5 id="currentWeek">Semana Actual</h5>
                    <button class="btn btn-sm btn-outline-secondary" id="nextWeek">
                        Semana Siguiente <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <div class="calendar-container" id="calendarContainer">
                    <!-- Los días de la semana se cargarán dinámicamente -->
                </div>
            </div>
        </div>

        <!-- Vista de Lista -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Lista de Citas</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Estudiante</th>
                                <th>Identificación</th>
                                <th>Fecha y Hora</th>
                                <th>Tipo de Actividad</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas as $cita): ?>
                            <tr>
                                <td><?php echo $cita['id']; ?></td>
                                <td><?php echo $cita['primer_nombre'] . ' ' . $cita['primer_apellido']; ?></td>
                                <td><?php echo $cita['identificacion']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($cita['fecha_cita'])); ?></td>
                                <td><?php echo $cita['tipo_actividad']; ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $cita['estado'] == 'Programada' ? 'primary' : 
                                             ($cita['estado'] == 'Realizada' ? 'success' : 
                                             ($cita['estado'] == 'Cancelada' ? 'danger' : 'warning')); 
                                    ?>">
                                        <?php echo $cita['estado']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="verCita(<?php echo $cita['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success" onclick="realizarCita(<?php echo $cita['id']; ?>)">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="reprogramarCita(<?php echo $cita['id']; ?>)">
                                            <i class="fas fa-calendar-alt"></i>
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
    </div>

    <!-- Modal Nueva Cita -->
    <div class="modal fade" id="nuevaCitaModal" tabindex="-1" aria-labelledby="nuevaCitaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="nuevaCitaModalLabel">Nueva Cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="nuevaCitaForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="estudiante" class="form-label">Estudiante</label>
                                <select class="form-select" id="estudiante" required>
                                    <option value="">Seleccione un estudiante</option>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                        <option value="<?php echo $estudiante['id']; ?>">
                                            <?php echo $estudiante['primer_apellido'] . ' ' . $estudiante['primer_nombre'] . ' - ' . $estudiante['identificacion']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="fecha_cita" class="form-label">Fecha y Hora</label>
                                <input type="datetime-local" class="form-control" id="fecha_cita" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="tipo_actividad" class="form-label">Tipo de Actividad</label>
                            <select class="form-select" id="tipo_actividad" required>
                                <option value="">Seleccione un tipo</option>
                                <option value="Sesión Individual">Sesión Individual</option>
                                <option value="Sesión Grupal">Sesión Grupal</option>
                                <option value="Entrevista Familiar">Entrevista Familiar</option>
                                <option value="Reunión Docentes">Reunión Docentes</option>
                                <option value="Otra Actividad">Otra Actividad</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="observaciones" class="form-label">Observaciones</label>
                            <textarea class="form-control" id="observaciones" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarCita()">Guardar Cita</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Cita -->
    <div class="modal fade" id="verCitaModal" tabindex="-1" aria-labelledby="verCitaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verCitaModalLabel">Detalles de Cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detallesCita">
                    <!-- Los detalles se cargarán dinámicamente -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" id="btnRealizarCita">Realizar Cita</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables para el calendario
        let currentWeekStart = new Date();
        currentWeekStart.setDate(currentWeekStart.getDate() - currentWeekStart.getDay()); // Inicio de la semana actual (domingo)
        
        // Función para cargar el calendario
        function loadCalendar() {
            const calendarContainer = document.getElementById('calendarContainer');
            const currentWeekElement = document.getElementById('currentWeek');
            
            // Formatear la semana actual
            const weekEnd = new Date(currentWeekStart);
            weekEnd.setDate(currentWeekStart.getDate() + 6);
            
            currentWeekElement.textContent = `${formatDate(currentWeekStart)} - ${formatDate(weekEnd)}`;
            
            // Limpiar el contenedor
            calendarContainer.innerHTML = '';
            
            // Crear los días de la semana
            const daysOfWeek = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
            
            for (let i = 0; i < 7; i++) {
                const dayDate = new Date(currentWeekStart);
                dayDate.setDate(currentWeekStart.getDate() + i);
                
                const dayElement = document.createElement('div');
                dayElement.className = 'calendar-day';
                
                const dayHeader = document.createElement('div');
                dayHeader.className = 'card-header bg-primary text-white';
                dayHeader.innerHTML = `<h6>${daysOfWeek[i]} - ${formatDate(dayDate)}</h6>`;
                
                const dayBody = document.createElement('div');
                dayBody.className = 'card-body p-2';
                dayBody.id = `day-${formatDateForId(dayDate)}`;
                
                dayElement.appendChild(dayHeader);
                dayElement.appendChild(dayBody);
                
                calendarContainer.appendChild(dayElement);
            }
            
            // Cargar las citas para la semana
            loadCitasForWeek();
        }
        
        // Función para cargar las citas de la semana
        function loadCitasForWeek() {
            const weekEnd = new Date(currentWeekStart);
            weekEnd.setDate(currentWeekStart.getDate() + 6);
            
            const startDate = formatDateForAPI(currentWeekStart);
            const endDate = formatDateForAPI(weekEnd);
            
            fetch(`../api/psicologia_agenda.php?psicologo_id=<?php echo $_SESSION['user_id']; ?>&start_date=${startDate}&end_date=${endDate}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const citas = data.citas;
                        
                        // Agrupar citas por día
                        const citasPorDia = {};
                        
                        citas.forEach(cita => {
                            const citaDate = new Date(cita.fecha_cita);
                            const dayKey = formatDateForId(citaDate);
                            
                            if (!citasPorDia[dayKey]) {
                                citasPorDia[dayKey] = [];
                            }
                            
                            citasPorDia[dayKey].push(cita);
                        });
                        
                        // Renderizar las citas en el calendario
                        Object.keys(citasPorDia).forEach(dayKey => {
                            const dayContainer = document.getElementById(`day-${dayKey}`);
                            
                            if (dayContainer) {
                                dayContainer.innerHTML = '';
                                
                                citasPorDia[dayKey].forEach(cita => {
                                    const citaCard = document.createElement('div');
                                    citaCard.className = `card cita-card border-left-${getCitaColor(cita.estado)}`;
                                    citaCard.innerHTML = `
                                        <div class="card-body p-2">
                                            <h6 class="card-title">${formatTime(cita.fecha_cita)} - ${cita.tipo_actividad}</h6>
                                            <p class="card-text small mb-0">${cita.primer_nombre} ${cita.primer_apellido}</p>
                                        </div>
                                    `;
                                    
                                    citaCard.onclick = function() {
                                        verCita(cita.id);
                                    };
                                    
                                    dayContainer.appendChild(citaCard);
                                });
                            }
                        });
                    } else {
                        console.error('Error al cargar las citas:', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }
        
        // Función para obtener el color de la cita según su estado
        function getCitaColor(estado) {
            switch (estado) {
                case 'Programada': return 'primary';
                case 'Realizada': return 'success';
                case 'Cancelada': return 'danger';
                case 'Reprogramada': return 'warning';
                default: return 'secondary';
            }
        }
        
        // Función para formatear fecha
        function formatDate(date) {
            return date.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' });
        }
        
        // Función para formatear fecha para ID
        function formatDateForId(date) {
            return date.toISOString().split('T')[0];
        }
        
        // Función para formatear fecha para API
        function formatDateForAPI(date) {
            return date.toISOString().split('T')[0];
        }
        
        // Función para formatear hora
        function formatTime(datetime) {
            const date = new Date(datetime);
            return date.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
        }
        
        // Eventos de navegación del calendario
        document.getElementById('prevWeek').addEventListener('click', function() {
            currentWeekStart.setDate(currentWeekStart.getDate() - 7);
            loadCalendar();
        });
        
        document.getElementById('nextWeek').addEventListener('click', function() {
            currentWeekStart.setDate(currentWeekStart.getDate() + 7);
            loadCalendar();
        });
        
        // Función para ver detalles de una cita
        function verCita(id) {
            fetch(`../api/psicologia_agenda.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cita = data.cita;
                        let html = `
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>ID Cita:</strong> ${cita.id}<br>
                                    <strong>Estudiante:</strong> ${cita.primer_nombre} ${cita.primer_apellido}<br>
                                    <strong>Identificación:</strong> ${cita.identificacion}<br>
                                    <strong>Fecha y Hora:</strong> ${new Date(cita.fecha_cita).toLocaleString()}
                                </div>
                                <div class="col-md-6">
                                    <strong>Tipo de Actividad:</strong> ${cita.tipo_actividad}<br>
                                    <strong>Estado:</strong> <span class="badge bg-${getCitaColor(cita.estado)}">${cita.estado}</span>
                                </div>
                            </div>
                            <div class="mb-3">
                                <strong>Descripción:</strong><br>
                                <p>${cita.descripcion || 'N/A'}</p>
                            </div>
                            <div class="mb-3">
                                <strong>Observaciones:</strong><br>
                                <p>${cita.observaciones || 'N/A'}</p>
                            </div>
                        `;
                        
                        document.getElementById('detallesCita').innerHTML = html;
                        document.getElementById('btnRealizarCita').onclick = function() {
                            realizarCita(cita.id);
                        };
                        
                        const modal = new bootstrap.Modal(document.getElementById('verCitaModal'));
                        modal.show();
                    } else {
                        alert('Error al cargar los detalles de la cita');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los detalles de la cita');
                });
        }
        
        // Función para realizar una cita
        function realizarCita(id) {
            if (confirm('¿Está seguro de marcar esta cita como "Realizada"?')) {
                fetch(`../api/psicologia_agenda.php`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: id,
                        estado: 'Realizada'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Cita actualizada correctamente');
                        location.reload();
                    } else {
                        alert('Error al actualizar la cita');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al actualizar la cita');
                });
            }
        }
        
        // Función para reprogramar una cita
        function reprogramarCita(id) {
            // Aquí podrías abrir un modal para seleccionar una nueva fecha y hora
            const nuevaFecha = prompt('Ingrese la nueva fecha y hora (YYYY-MM-DD HH:MM:SS):');
            
            if (nuevaFecha) {
                fetch(`../api/psicologia_agenda.php`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: id,
                        fecha_cita: nuevaFecha,
                        estado: 'Reprogramada'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Cita reprogramada correctamente');
                        location.reload();
                    } else {
                        alert('Error al reprogramar la cita');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al reprogramar la cita');
                });
            }
        }
        
        // Función para guardar una nueva cita
        function guardarCita() {
            const form = document.getElementById('nuevaCitaForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const cita = {
                estudiante_id: document.getElementById('estudiante').value,
                fecha_cita: document.getElementById('fecha_cita').value,
                tipo_actividad: document.getElementById('tipo_actividad').value,
                descripcion: document.getElementById('descripcion').value,
                observaciones: document.getElementById('observaciones').value,
                psicologo_id: <?php echo $_SESSION['user_id']; ?>
            };

            fetch('../api/psicologia_agenda.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(cita)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Cita guardada correctamente');
                    location.reload();
                } else {
                    alert('Error al guardar la cita');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar la cita');
            });
        }
        
        // Cargar el calendario al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            loadCalendar();
            
            // Establecer fecha y hora actual por defecto
            const now = new Date();
            now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
            document.getElementById('fecha_cita').value = now.toISOString().slice(0, 16);
        });
    </script>
</body>
</html>