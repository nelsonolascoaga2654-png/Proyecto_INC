// Funciones específicas para el panel docente

document.addEventListener('DOMContentLoaded', function() {
    initDocenteDashboard();
    setupDocenteEventListeners();
});

function initDocenteDashboard() {
    // Inicializar componentes del dashboard docente
    initDocenteCharts();
    initActividadesWidget();
    initCalificacionesRapidas();
}

function initDocenteCharts() {
    // Gráfico de rendimiento del grupo
    const grupoPerformanceCtx = document.getElementById('grupoPerformanceChart');
    if (grupoPerformanceCtx) {
        new Chart(grupoPerformanceCtx, {
            type: 'line',
            data: {
                labels: ['Periodo 1', 'Periodo 2', 'Periodo 3', 'Periodo 4'],
                datasets: [{
                    label: 'Promedio del Grupo',
                    data: [78, 82, 85, 80],
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        min: 0,
                        max: 100
                    }
                }
            }
        });
    }

    // Gráfico de distribución de notas
    const notasDistributionCtx = document.getElementById('notasDistributionChart');
    if (notasDistributionCtx) {
        new Chart(notasDistributionCtx, {
            type: 'bar',
            data: {
                labels: ['0-59', '60-69', '70-79', '80-89', '90-100'],
                datasets: [{
                    label: 'Estudiantes',
                    data: [2, 5, 8, 12, 3],
                    backgroundColor: [
                        '#e74c3c', '#f39c12', '#f1c40f', '#2ecc71', '#27ae60'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
}

function initActividadesWidget() {
    // Widget de actividades pendientes
    const actividadesContainer = document.getElementById('actividadesWidget');
    if (!actividadesContainer) return;

    // Simular carga de actividades
    setTimeout(() => {
        loadActividadesPendientes();
    }, 1000);
}

function loadActividadesPendientes() {
    NexusEdu.API.get('/api/docente/actividades-pendientes')
        .then(data => {
            updateActividadesWidget(data.actividades);
        })
        .catch(error => {
            console.error('Error loading actividades:', error);
        });
}

function updateActividadesWidget(actividades) {
    const container = document.getElementById('actividadesList');
    if (!container) return;

    if (actividades.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <p class="text-muted">No hay actividades pendientes</p>
            </div>
        `;
        return;
    }

    container.innerHTML = actividades.map(actividad => `
        <div class="actividad-item ${actividad.urgente ? 'urgente' : ''}" 
             onclick="openActividad(${actividad.id})">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <h6 class="mb-1">${actividad.titulo}</h6>
                    <p class="mb-1 small text-muted">${actividad.grupo_nombre} - ${actividad.area_nombre}</p>
                    <small class="text-muted">Vence: ${NexusEdu.formatDate(actividad.fecha_limite)}</small>
                </div>
                <span class="badge bg-${actividad.urgente ? 'danger' : 'warning'}">
                    ${actividad.porcentaje}%
                </span>
            </div>
        </div>
    `).join('');
}

// Gestión de calificaciones
function initCalificacionesRapidas() {
    // Inicializar interfaz de calificación rápida
    const calificacionForms = document.querySelectorAll('.calificacion-rapida-form');
    
    calificacionForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            guardarCalificacionRapida(this);
        });
    });
}

function guardarCalificacionRapida(form) {
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/calificaciones/rapida', formData)
        .then(data => {
            NexusEdu.showNotification('Calificación guardada correctamente', 'success');
            form.reset();
            actualizarPromedioEstudiante(data.estudiante_id, data.nuevo_promedio);
        })
        .catch(error => {
            console.error('Error saving calificación:', error);
            NexusEdu.showNotification('Error al guardar la calificación', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function actualizarPromedioEstudiante(estudianteId, nuevoPromedio) {
    const elemento = document.querySelector(`[data-estudiante="${estudianteId}"] .promedio-actual`);
    if (elemento) {
        elemento.textContent = nuevoPromedio.toFixed(1);
        
        // Actualizar color según el promedio
        elemento.className = 'promedio-actual badge ' + 
            (nuevoPromedio >= 80 ? 'bg-success' : 
             nuevoPromedio >= 60 ? 'bg-warning' : 'bg-danger');
    }
}

// Gestión de actividades evaluativas
function crearActividadRapida() {
    const modal = new bootstrap.Modal(document.getElementById('crearActividadModal'));
    modal.show();
}

function guardarActividadRapida(form) {
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/actividades/crear-rapida', formData)
        .then(data => {
            NexusEdu.showNotification('Actividad creada correctamente', 'success');
            bootstrap.Modal.getInstance(document.getElementById('crearActividadModal')).hide();
            form.reset();
            // Recargar la lista de actividades
            loadActividadesPendientes();
        })
        .catch(error => {
            console.error('Error creating actividad:', error);
            NexusEdu.showNotification('Error al crear la actividad', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

// Diario de campo
function agregarEntradaDiario() {
    const modal = new bootstrap.Modal(document.getElementById('diarioModal'));
    // Configurar fecha actual
    document.getElementById('diarioFecha').valueAsDate = new Date();
    modal.show();
}

function guardarEntradaDiario(form) {
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/diario/guardar', formData)
        .then(data => {
            NexusEdu.showNotification('Entrada guardada en el diario', 'success');
            bootstrap.Modal.getInstance(document.getElementById('diarioModal')).hide();
            form.reset();
            agregarEntradaALista(data.entrada);
        })
        .catch(error => {
            console.error('Error saving diario entry:', error);
            NexusEdu.showNotification('Error al guardar la entrada', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function agregarEntradaALista(entrada) {
    const lista = document.getElementById('listaDiario');
    if (!lista) return;

    const nuevaEntrada = `
        <div class="diario-entry">
            <div class="diario-fecha">
                <i class="fas fa-calendar me-1"></i>
                ${NexusEdu.formatDate(entrada.fecha_registro)}
            </div>
            <div class="diario-contenido">
                <strong>${entrada.tema}</strong>
                <p class="mb-1">${entrada.tarea}</p>
                <small class="text-muted">
                    ${entrada.es_visible_estudiante ? 'Visible para estudiantes' : 'Solo docente'}
                </small>
            </div>
        </div>
    `;
    
    lista.insertAdjacentHTML('afterbegin', nuevaEntrada);
}

// Parcelador académico
function generarParcelador() {
    const form = document.getElementById('parceladorForm');
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading('#parceladorContainer');
    
    NexusEdu.API.post('/api/parcelador/generar', formData)
        .then(data => {
            mostrarParcelador(data.parcelador);
        })
        .catch(error => {
            console.error('Error generating parcelador:', error);
            NexusEdu.showNotification('Error al generar el parcelador', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function mostrarParcelador(parcelador) {
    const container = document.getElementById('parceladorContainer');
    if (!container) return;

    container.innerHTML = `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Parcelador Generado</h5>
                <div>
                    <button class="btn btn-sm btn-outline-primary" onclick="exportarParcelador()">
                        <i class="fas fa-download me-1"></i>Exportar
                    </button>
                    <button class="btn btn-sm btn-success" onclick="guardarParcelador()">
                        <i class="fas fa-save me-1"></i>Guardar
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Semana</th>
                                <th>Tema</th>
                                <th>Actividades</th>
                                <th>Recursos</th>
                                <th>Evaluación</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${parcelador.semanas.map(semana => `
                                <tr>
                                    <td>${semana.numero}</td>
                                    <td>${semana.tema}</td>
                                    <td>${semana.actividades}</td>
                                    <td>${semana.recursos}</td>
                                    <td>${semana.evaluacion}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

function exportarParcelador() {
    // Implementar exportación del parcelador
    NexusEdu.showNotification('Exportando parcelador...', 'info');
}

function guardarParcelador() {
    const parceladorData = {
        // Recopilar datos del parcelador mostrado
        contenido: document.getElementById('parceladorContainer').innerHTML
    };
    
    NexusEdu.API.post('/api/parcelador/guardar', parceladorData)
        .then(data => {
            NexusEdu.showNotification('Parcelador guardado correctamente', 'success');
        })
        .catch(error => {
            console.error('Error saving parcelador:', error);
            NexusEdu.showNotification('Error al guardar el parcelador', 'error');
        });
}

// Remisiones a psicología
function crearRemisionPsicologia(estudianteId) {
    const modal = new bootstrap.Modal(document.getElementById('remisionModal'));
    
    // Si se proporciona un estudiante, pre-cargar datos
    if (estudianteId) {
        document.getElementById('remisionEstudianteId').value = estudianteId;
        cargarDatosEstudiante(estudianteId);
    }
    
    modal.show();
}

function cargarDatosEstudiante(estudianteId) {
    NexusEdu.API.get(`/api/estudiantes/${estudianteId}`)
        .then(data => {
            document.getElementById('remisionEstudianteInfo').textContent = 
                `${data.estudiante.nombre} - ${data.estudiante.grupo}`;
        })
        .catch(error => {
            console.error('Error loading student data:', error);
        });
}

function enviarRemision(form) {
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/remisiones/crear', formData)
        .then(data => {
            NexusEdu.showNotification('Remisión enviada correctamente', 'success');
            bootstrap.Modal.getInstance(document.getElementById('remisionModal')).hide();
            form.reset();
        })
        .catch(error => {
            console.error('Error sending remision:', error);
            NexusEdu.showNotification('Error al enviar la remisión', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

// Utilidades específicas del docente
function calcularPromedioGrupo() {
    const notas = Array.from(document.querySelectorAll('.nota-estudiante'))
        .map(el => parseFloat(el.value) || 0)
        .filter(nota => nota > 0);
    
    if (notas.length === 0) return 0;
    
    const promedio = notas.reduce((a, b) => a + b, 0) / notas.length;
    document.getElementById('promedioGrupo').textContent = promedio.toFixed(1);
    
    return promedio;
}

function distribuirNotaUniforme(nota) {
    const confirmacion = confirm(`¿Asignar ${nota} a todos los estudiantes?`);
    if (!confirmacion) return;
    
    const inputs = document.querySelectorAll('.nota-estudiante');
    inputs.forEach(input => {
        input.value = nota;
    });
    
    calcularPromedioGrupo();
}

// Event listeners del docente
function setupDocenteEventListeners() {
    // Cálculo automático de promedios
    document.addEventListener('input', function(e) {
        if (e.target.matches('.nota-estudiante')) {
            calcularPromedioGrupo();
        }
    });
    
    // Quick actions
    document.addEventListener('click', function(e) {
        if (e.target.matches('.quick-calificar')) {
            const grupoId = e.target.getAttribute('data-grupo');
            const areaId = e.target.getAttribute('data-area');
            abrirCalificacionRapida(grupoId, areaId);
        }
        
        if (e.target.matches('.quick-actividad')) {
            const grupoId = e.target.getAttribute('data-grupo');
            const areaId = e.target.getAttribute('data-area');
            abrirActividadRapida(grupoId, areaId);
        }
    });
}

function abrirCalificacionRapida(grupoId, areaId) {
    // Implementar apertura de modal de calificación rápida
    NexusEdu.showNotification('Abriendo calificación rápida...', 'info');
}

function abrirActividadRapida(grupoId, areaId) {
    // Implementar apertura de modal de actividad rápida
    NexusEdu.showNotification('Abriendo actividad rápida...', 'info');
}

// Funciones de reportes docentes
function generarReporteGrupo(grupoId, periodoId) {
    const loader = NexusEdu.showLoading('#reporteContainer');
    
    NexusEdu.API.get(`/api/reportes/grupo/${grupoId}?periodo=${periodoId}`)
        .then(data => {
            mostrarReporteGrupo(data.reporte);
        })
        .catch(error => {
            console.error('Error generating report:', error);
            NexusEdu.showNotification('Error al generar el reporte', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function mostrarReporteGrupo(reporte) {
    const container = document.getElementById('reporteContainer');
    if (!container) return;
    
    // Implementar visualización del reporte del grupo
    container.innerHTML = `
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">${reporte.titulo}</h5>
            </div>
            <div class="card-body">
                <!-- Contenido del reporte -->
            </div>
        </div>
    `;
}