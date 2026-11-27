// Funciones específicas para el panel del estudiante

document.addEventListener('DOMContentLoaded', function() {
    initEstudianteDashboard();
    setupEstudianteEventListeners();
});

function initEstudianteDashboard() {
    // Inicializar componentes del dashboard estudiante
    initEstudianteCharts();
    initProximasActividades();
    initCalificacionesWidget();
}

function initEstudianteCharts() {
    // Gráfico de progreso académico
    const progresoCtx = document.getElementById('progresoChart');
    if (progresoCtx) {
        new Chart(progresoCtx, {
            type: 'line',
            data: {
                labels: ['Periodo 1', 'Periodo 2', 'Periodo 3', 'Periodo 4'],
                datasets: [{
                    label: 'Mi Promedio',
                    data: [75, 82, 78, 85],
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Promedio Grupo',
                    data: [72, 78, 75, 80],
                    borderColor: '#95a5a6',
                    borderDash: [5, 5],
                    tension: 0.4,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        min: 0,
                        max: 100
                    }
                }
            }
        });
    }

    // Gráfico de distribución por áreas
    const areasCtx = document.getElementById('areasChart');
    if (areasCtx) {
        new Chart(areasCtx, {
            type: 'radar',
            data: {
                labels: ['Matemáticas', 'Lenguaje', 'Ciencias', 'Sociales', 'Inglés', 'Artística'],
                datasets: [{
                    label: 'Mi Rendimiento',
                    data: [85, 78, 82, 75, 80, 70],
                    backgroundColor: 'rgba(52, 152, 219, 0.2)',
                    borderColor: '#3498db',
                    pointBackgroundColor: '#3498db'
                }, {
                    label: 'Promedio Grupo',
                    data: [80, 75, 78, 72, 75, 68],
                    backgroundColor: 'rgba(149, 165, 166, 0.2)',
                    borderColor: '#95a5a6',
                    pointBackgroundColor: '#95a5a6'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    r: {
                        angleLines: {
                            display: true
                        },
                        suggestedMin: 0,
                        suggestedMax: 100
                    }
                }
            }
        });
    }
}

function initProximasActividades() {
    // Cargar actividades próximas
    cargarProximasActividades();
    
    // Configurar recordatorios
    configurarRecordatorios();
}

function cargarProximasActividades() {
    NexusEdu.API.get('/api/estudiante/proximas-actividades')
        .then(data => {
            actualizarListaActividades(data.actividades);
        })
        .catch(error => {
            console.error('Error loading actividades:', error);
        });
}

function actualizarListaActividades(actividades) {
    const container = document.getElementById('listaActividades');
    if (!container) return;

    if (actividades.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-calendar-check fa-3x text-success mb-3"></i>
                <p class="text-muted">No hay actividades próximas</p>
            </div>
        `;
        return;
    }

    container.innerHTML = actividades.map(actividad => `
        <div class="actividad-pendiente ${actividad.urgente ? 'urgente' : ''}">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <h6 class="mb-1">${actividad.titulo}</h6>
                    <p class="mb-1 small">${actividad.area_nombre} - ${actividad.docente_nombre}</p>
                    <small class="text-muted">
                        <i class="fas fa-clock me-1"></i>
                        ${NexusEdu.getTimeAgo(actividad.fecha)}
                    </small>
                </div>
                <span class="badge bg-${actividad.urgente ? 'danger' : 'primary'}">
                    ${NexusEdu.formatDate(actividad.fecha)}
                </span>
            </div>
            ${actividad.descripcion ? `<p class="mt-2 mb-0 small">${actividad.descripcion}</p>` : ''}
        </div>
    `).join('');
}

function configurarRecordatorios() {
    // Configurar recordatorios para actividades próximas
    // (En una implementación real, usaría notificaciones del navegador)
    console.log('Recordatorios configurados');
}

function initCalificacionesWidget() {
    // Cargar calificaciones recientes
    cargarCalificacionesRecientes();
}

function cargarCalificacionesRecientes() {
    NexusEdu.API.get('/api/estudiante/calificaciones-recientes')
        .then(data => {
            actualizarWidgetCalificaciones(data.calificaciones);
        })
        .catch(error => {
            console.error('Error loading calificaciones:', error);
        });
}

function actualizarWidgetCalificaciones(calificaciones) {
    const container = document.getElementById('widgetCalificaciones');
    if (!container) return;

    if (calificaciones.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                <p class="text-muted">No hay calificaciones recientes</p>
            </div>
        `;
        return;
    }

    // Mostrar las calificaciones más recientes
    const ultimasCalificaciones = calificaciones.slice(0, 6);
    
    container.innerHTML = ultimasCalificaciones.map(calif => {
        const nota = parseFloat(calif.valor_numeric);
        let colorClase = 'text-success';
        let icono = 'fa-check-circle';
        
        if (nota < 60) {
            colorClase = 'text-danger';
            icono = 'fa-exclamation-circle';
        } else if (nota < 80) {
            colorClase = 'text-warning';
            icono = 'fa-info-circle';
        }
        
        return `
            <div class="col-md-4 mb-3">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <i class="fas ${icono} fa-2x ${colorClase} mb-2"></i>
                        <h5 class="card-title ${colorClase}">${nota.toFixed(1)}</h5>
                        <h6 class="card-subtitle mb-2 text-muted">${calif.area_nombre}</h6>
                        <p class="card-text small">${calif.actividad || 'Evaluación'}</p>
                        <small class="text-muted">${calif.periodo_nombre}</small>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

// Gestión del horario
function cargarHorario() {
    const loader = NexusEdu.showLoading('#horarioContainer');
    
    NexusEdu.API.get('/api/estudiante/horario')
        .then(data => {
            mostrarHorario(data.horario);
        })
        .catch(error => {
            console.error('Error loading horario:', error);
            NexusEdu.showNotification('Error al cargar el horario', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function mostrarHorario(horario) {
    const container = document.getElementById('horarioContainer');
    if (!container) return;

    const dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    
    container.innerHTML = `
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Mi Horario Semanal</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Hora</th>
                                ${dias.map(dia => `<th>${dia}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>
                            ${generarFilasHorario(horario, dias)}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

function generarFilasHorario(horario, dias) {
    // Agrupar horarios por hora
    const horariosPorHora = {};
    
    horario.forEach(h => {
        const horaKey = `${h.hora_inicio} - ${h.hora_fin}`;
        if (!horariosPorHora[horaKey]) {
            horariosPorHora[horaKey] = {};
        }
        horariosPorHora[horaKey][h.dia_semana] = h;
    });
    
    return Object.entries(horariosPorHora).map(([hora, horariosDia]) => {
        return `
            <tr>
                <td class="fw-bold">${hora}</td>
                ${dias.map(dia => {
                    const clase = horariosDia[dia];
                    if (clase) {
                        return `
                            <td class="bg-primary text-white">
                                <strong>${clase.area_nombre}</strong><br>
                                <small>${clase.docente_nombre}</small><br>
                                <small>${clase.salon}</small>
                            </td>
                        `;
                    } else {
                        return '<td class="bg-light"></td>';
                    }
                }).join('')}
            </tr>
        `;
    }).join('');
}

// Gestión de tareas
function cargarTareasPendientes() {
    NexusEdu.API.get('/api/estudiante/tareas-pendientes')
        .then(data => {
            actualizarListaTareas(data.tareas);
        })
        .catch(error => {
            console.error('Error loading tareas:', error);
        });
}

function actualizarListaTareas(tareas) {
    const container = document.getElementById('listaTareas');
    if (!container) return;

    if (tareas.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <p class="text-muted">No hay tareas pendientes</p>
            </div>
        `;
        return;
    }

    container.innerHTML = tareas.map(tarea => `
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <h6 class="card-title">${tarea.titulo}</h6>
                        <p class="card-text">${tarea.descripcion}</p>
                        <div class="d-flex gap-2">
                            <span class="badge bg-primary">${tarea.area_nombre}</span>
                            <span class="badge bg-secondary">${tarea.docente_nombre}</span>
                            <span class="badge bg-${tarea.urgente ? 'danger' : 'warning'}">
                                Vence: ${NexusEdu.formatDate(tarea.fecha_entrega)}
                            </span>
                        </div>
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-success" onclick="marcarTareaCompletada(${tarea.id})">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-info" onclick="verDetallesTarea(${tarea.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

function marcarTareaCompletada(tareaId) {
    NexusEdu.API.post(`/api/tareas/${tareaId}/completar`)
        .then(data => {
            NexusEdu.showNotification('Tarea marcada como completada', 'success');
            cargarTareasPendientes(); // Recargar la lista
        })
        .catch(error => {
            console.error('Error completing task:', error);
            NexusEdu.showNotification('Error al marcar la tarea', 'error');
        });
}

function verDetallesTarea(tareaId) {
    // Implementar visualización de detalles de tarea
    NexusEdu.showNotification('Mostrando detalles de la tarea...', 'info');
}

// Gestión de exámenes
function cargarExamenesPendientes() {
    NexusEdu.API.get('/api/estudiante/examenes-pendientes')
        .then(data => {
            actualizarListaExamenes(data.examenes);
        })
        .catch(error => {
            console.error('Error loading exams:', error);
        });
}

function actualizarListaExamenes(examenes) {
    const container = document.getElementById('listaExamenes');
    if (!container) return;

    if (examenes.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-file-alt fa-3x text-success mb-3"></i>
                <p class="text-muted">No hay exámenes pendientes</p>
            </div>
        `;
        return;
    }

    container.innerHTML = examenes.map(examen => `
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <h6 class="card-title">${examen.titulo}</h6>
                        <p class="card-text small">${examen.descripcion}</p>
                        <div class="d-flex gap-2 flex-wrap">
                            <span class="badge bg-primary">${examen.area_nombre}</span>
                            <span class="badge bg-info">${examen.duracion_minutos} min</span>
                            <span class="badge bg-warning">
                                ${NexusEdu.formatDate(examen.fecha_aplicacion)}
                            </span>
                            <span class="badge bg-secondary">${examen.numero_preguntas} preguntas</span>
                        </div>
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-primary" onclick="iniciarExamen(${examen.id})">
                            <i class="fas fa-play me-1"></i>Iniciar
                        </button>
                        <button class="btn btn-sm btn-outline-info" onclick="verInstrucciones(${examen.id})">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

function iniciarExamen(examenId) {
    const confirmacion = confirm('¿Estás listo para comenzar el examen? Una vez iniciado, el tiempo comenzará a correr.');
    
    if (confirmacion) {
        window.location.href = `examview/examenes/aplicar.php?id=${examenId}`;
    }
}

function verInstrucciones(examenId) {
    NexusEdu.API.get(`/api/examenes/${examenId}/instrucciones`)
        .then(data => {
            mostrarModalInstrucciones(data.instrucciones);
        })
        .catch(error => {
            console.error('Error loading instructions:', error);
        });
}

function mostrarModalInstrucciones(instrucciones) {
    const modalHTML = `
        <div class="modal fade" id="instruccionesModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Instrucciones del Examen</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Por favor lee cuidadosamente las siguientes instrucciones antes de comenzar.
                        </div>
                        <div class="instrucciones-content">
                            ${instrucciones.replace(/\n/g, '<br>')}
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modal = new bootstrap.Modal(document.getElementById('instruccionesModal'));
    modal.show();
    
    // Limpiar el modal después de cerrar
    document.getElementById('instruccionesModal').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
}

// Perfil del estudiante
function cargarPerfilEstudiante() {
    NexusEdu.API.get('/api/estudiante/perfil')
        .then(data => {
            actualizarPerfil(data.perfil);
        })
        .catch(error => {
            console.error('Error loading profile:', error);
        });
}

function actualizarPerfil(perfil) {
    // Actualizar la interfaz con los datos del perfil
    const elementos = {
        'nombreCompleto': `${perfil.primer_nombre} ${perfil.segundo_nombre || ''} ${perfil.primer_apellido} ${perfil.segundo_apellido || ''}`,
        'codigoEstudiante': perfil.codigo_estudiante,
        'gradoGrupo': `${perfil.grado_nombre} - ${perfil.grupo_nombre}`,
        'jornada': perfil.jornada_nombre,
        'sede': perfil.sede_nombre,
        'email': perfil.email_institucional,
        'telefono': perfil.telefono || 'No registrado',
        'direccion': perfil.direccion || 'No registrada'
    };
    
    Object.entries(elementos).forEach(([key, value]) => {
        const elemento = document.getElementById(key);
        if (elemento) {
            elemento.textContent = value;
        }
    });
    
    // Actualizar foto de perfil si existe
    if (perfil.foto_url) {
        const fotoElement = document.getElementById('fotoPerfil');
        if (fotoElement) {
            fotoElement.src = perfil.foto_url;
        }
    }
}

// Event listeners del estudiante
function setupEstudianteEventListeners() {
    // Auto-cargar horario al hacer clic en la pestaña
    document.addEventListener('click', function(e) {
        if (e.target.matches('[data-bs-toggle="tab"]')) {
            const target = e.target.getAttribute('data-bs-target');
            if (target === '#horario') {
                setTimeout(cargarHorario, 100);
            } else if (target === '#tareas') {
                setTimeout(cargarTareasPendientes, 100);
            } else if (target === '#examenes') {
                setTimeout(cargarExamenesPendientes, 100);
            } else if (target === '#perfil') {
                setTimeout(cargarPerfilEstudiante, 100);
            }
        }
    });
    
    // Recordatorios automáticos
    setInterval(() => {
        verificarRecordatorios();
    }, 300000); // Cada 5 minutos
}

function verificarRecordatorios() {
    // Verificar si hay actividades próximas que requieran recordatorio
    NexusEdu.API.get('/api/estudiante/recordatorios')
        .then(data => {
            if (data.recordatorios.length > 0) {
                mostrarRecordatorios(data.recordatorios);
            }
        })
        .catch(error => {
            console.error('Error checking reminders:', error);
        });
}

function mostrarRecordatorios(recordatorios) {
    recordatorios.forEach(recordatorio => {
        NexusEdu.showNotification(
            `Recordatorio: ${recordatorio.titulo} - Vence ${NexusEdu.getTimeAgo(recordatorio.fecha_limite)}`,
            'warning'
        );
    });
}

// Utilidades específicas del estudiante
function calcularPromedioGeneral() {
    NexusEdu.API.get('/api/estudiante/promedio-general')
        .then(data => {
            actualizarPromedioGeneral(data.promedio);
        })
        .catch(error => {
            console.error('Error calculating average:', error);
        });
}

function actualizarPromedioGeneral(promedio) {
    const elementos = document.querySelectorAll('.promedio-general');
    elementos.forEach(elemento => {
        elemento.textContent = promedio.toFixed(1);
        
        // Actualizar color según el promedio
        elemento.className = 'promedio-general badge ' + 
            (promedio >= 80 ? 'bg-success' : 
             promedio >= 60 ? 'bg-warning' : 'bg-danger');
    });
}

// Funciones de descarga
function descargarBoletin(periodoId) {
    const loader = NexusEdu.showLoading('#boletinContainer');
    
    NexusEdu.API.get(`/api/boletines/${periodoId}/descargar`)
        .then(data => {
            // Simular descarga
            const enlace = document.createElement('a');
            enlace.href = data.url_descarga;
            enlace.download = `boletin_${periodoId}.pdf`;
            enlace.click();
            
            NexusEdu.showNotification('Boletín descargado correctamente', 'success');
        })
        .catch(error => {
            console.error('Error downloading boletin:', error);
            NexusEdu.showNotification('Error al descargar el boletín', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function exportarHorario() {
    NexusEdu.showNotification('Exportando horario...', 'info');
    // Implementar exportación del horario
}