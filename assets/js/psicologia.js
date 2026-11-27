// Funciones específicas para el módulo de Psicología

document.addEventListener('DOMContentLoaded', function() {
    initPsicologiaDashboard();
    setupPsicologiaEventListeners();
});

function initPsicologiaDashboard() {
    // Inicializar gráficos del dashboard de psicología
    initPsicologiaCharts();
    
    // Cargar datos iniciales
    cargarEstudiantesPIAR();
    cargarPeriodosAcademicos();
}

function initPsicologiaCharts() {
    // Gráfico de distribución de PIARs por estado
    const piarEstadoCtx = document.getElementById('piarEstadoChart');
    if (piarEstadoCtx) {
        new Chart(piarEstadoCtx, {
            type: 'doughnut',
            data: {
                labels: ['Activos', 'En Proceso', 'Finalizados', 'Suspendidos'],
                datasets: [{
                    data: [12, 8, 15, 3],
                    backgroundColor: [
                        '#4caf50',
                        '#ff9800',
                        '#2196f3',
                        '#f44336'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Gráfico de motivos de remisión
    const motivosRemisionCtx = document.getElementById('motivosRemisionChart');
    if (motivosRemisionCtx) {
        new Chart(motivosRemisionCtx, {
            type: 'bar',
            data: {
                labels: ['Conducta', 'Aprendizaje', 'Emocional', 'Familiar', 'Social', 'Otro'],
                datasets: [{
                    label: 'Remisiones',
                    data: [25, 18, 32, 15, 20, 8],
                    backgroundColor: 'rgba(233, 30, 99, 0.8)'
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

// Gestión de PIAR
function crearPIARRapido() {
    const modal = new bootstrap.Modal(document.getElementById('crearPIARModal'));
    modal.show();
}

function cargarEstudiantesPIAR() {
    NexusEdu.API.get('/api/psicologia/estudiantes-sin-piar')
        .then(data => {
            const select = document.getElementById('estudiante_id');
            if (select && data.estudiantes) {
                select.innerHTML = '<option value="">Seleccionar estudiante...</option>' +
                    data.estudiantes.map(est => 
                        `<option value="${est.id}">${est.nombre_completo} - ${est.grupo}</option>`
                    ).join('');
            }
        })
        .catch(error => {
            console.error('Error loading students:', error);
        });
}

function cargarPeriodosAcademicos() {
    NexusEdu.API.get('/api/periodos/activos')
        .then(data => {
            const select = document.getElementById('periodo_academico_id');
            if (select && data.periodos) {
                select.innerHTML = '<option value="">Seleccionar periodo...</option>' +
                    data.periodos.map(periodo => 
                        `<option value="${periodo.id}">${periodo.nombre}</option>`
                    ).join('');
            }
        })
        .catch(error => {
            console.error('Error loading periods:', error);
        });
}

function guardarPIARRapido() {
    const form = document.getElementById('formPIARRapido');
    const formData = new FormData(form);
    
    if (!formData.get('estudiante_id') || !formData.get('periodo_academico_id')) {
        NexusEdu.showNotification('Por favor completa todos los campos', 'warning');
        return;
    }

    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/piar/crear-rapido', formData)
        .then(data => {
            NexusEdu.showNotification('PIAR creado exitosamente', 'success');
            bootstrap.Modal.getInstance(document.getElementById('crearPIARModal')).hide();
            form.reset();
            // Redirigir al PIAR creado
            setTimeout(() => {
                window.location.href = `psicologia/piar/anexo1.php?id=${data.piar_id}`;
            }, 1000);
        })
        .catch(error => {
            console.error('Error creating PIAR:', error);
            NexusEdu.showNotification('Error al crear el PIAR', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

// Gestión de Anexos PIAR
function guardarAnexo1(form) {
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/piar/guardar-anexo1', formData)
        .then(data => {
            NexusEdu.showNotification('Anexo 1 guardado correctamente', 'success');
            actualizarProgresoPIAR(data.piar_id, 25);
        })
        .catch(error => {
            console.error('Error saving anexo1:', error);
            NexusEdu.showNotification('Error al guardar el Anexo 1', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function guardarAnexo2(form) {
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/piar/guardar-anexo2', formData)
        .then(data => {
            NexusEdu.showNotification('Anexo 2 guardado correctamente', 'success');
            actualizarProgresoPIAR(data.piar_id, 50);
            
            // Si todas las firmas están completas, marcar como activo
            if (data.firmas_completas) {
                actualizarEstadoPIAR(data.piar_id, 'Activo');
            }
        })
        .catch(error => {
            console.error('Error saving anexo2:', error);
            NexusEdu.showNotification('Error al guardar el Anexo 2', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function actualizarProgresoPIAR(piarId, progreso) {
    const barra = document.querySelector(`[data-piar="${piarId}"] .progreso-piar`);
    const texto = document.querySelector(`[data-piar="${piarId}"] .progreso-texto`);
    
    if (barra) {
        barra.style.width = `${progreso}%`;
        barra.setAttribute('aria-valuenow', progreso);
    }
    
    if (texto) {
        texto.textContent = `${progreso}% Completado`;
    }
}

function actualizarEstadoPIAR(piarId, nuevoEstado) {
    const elemento = document.querySelector(`[data-piar="${piarId}"] .piar-estado`);
    if (elemento) {
        elemento.textContent = nuevoEstado;
        elemento.className = `piar-estado ${nuevoEstado.toLowerCase().replace(' ', '-')}`;
    }
}

// Gestión de Remisiones
function cambiarEstadoRemision(remisionId, nuevoEstado) {
    const confirmacion = confirm(`¿Cambiar el estado de la remisión a "${nuevoEstado}"?`);
    
    if (confirmacion) {
        NexusEdu.API.put(`/api/remisiones/${remisionId}/estado`, { estado: nuevoEstado })
            .then(data => {
                NexusEdu.showNotification('Estado de remisión actualizado', 'success');
                actualizarFilaRemision(remisionId, data.remision);
            })
            .catch(error => {
                console.error('Error updating remision:', error);
                NexusEdu.showNotification('Error al actualizar la remisión', 'error');
            });
    }
}

function actualizarFilaRemision(remisionId, remisionData) {
    const fila = document.querySelector(`[data-remision="${remisionId}"]`);
    if (!fila) return;

    // Actualizar estado
    const estadoCell = fila.querySelector('.remision-estado');
    if (estadoCell) {
        estadoCell.innerHTML = `
            <span class="badge bg-${remisionData.estado === 'Pendiente' ? 'warning' : 
                                   remisionData.estado === 'En Proceso' ? 'info' : 
                                   remisionData.estado === 'Atendida' ? 'success' : 'secondary'}">
                ${remisionData.estado}
            </span>
        `;
    }

    // Actualizar botones de acción
    const accionesCell = fila.querySelector('.remision-acciones');
    if (accionesCell && remisionData.estado === 'Pendiente') {
        accionesCell.innerHTML = `
            <button class="btn btn-sm btn-success" onclick="cambiarEstadoRemision(${remisionId}, 'En Proceso')">
                <i class="fas fa-play"></i> Iniciar
            </button>
        `;
    }
}

// Gestión de Sesiones
function crearSesionRapida() {
    // Implementar creación rápida de sesión
    window.location.href = 'psicologia/seguimiento/crear_sesion.php';
}

function guardarSesion(form) {
    const formData = new FormData(form);
    const loader = NexusEdu.showLoading(form);
    
    // Agregar documentos si existen
    const documentosInput = form.querySelector('input[type="file"]');
    if (documentosInput && documentosInput.files.length > 0) {
        for (let file of documentosInput.files) {
            formData.append('documentos[]', file);
        }
    }
    
    NexusEdu.API.post('/api/sesiones/guardar', formData)
        .then(data => {
            NexusEdu.showNotification('Sesión guardada correctamente', 'success');
            
            if (form.dataset.redirect) {
                window.location.href = form.dataset.redirect;
            } else {
                form.reset();
            }
        })
        .catch(error => {
            console.error('Error saving session:', error);
            NexusEdu.showNotification('Error al guardar la sesión', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function programarProximaSesion(estudianteId, sesionId) {
    const fechaInput = prompt('Ingresa la fecha para la próxima sesión (YYYY-MM-DD):');
    if (!fechaInput) return;

    NexusEdu.API.post(`/api/sesiones/${sesionId}/programar-proxima`, {
        estudiante_id: estudianteId,
        proxima_sesion: fechaInput
    })
    .then(data => {
        NexusEdu.showNotification('Próxima sesión programada', 'success');
    })
    .catch(error => {
        console.error('Error scheduling session:', error);
        NexusEdu.showNotification('Error al programar la sesión', 'error');
    });
}

// Reportes de Psicología
function generarReportePIAR(tipoReporte, parametros = {}) {
    const loader = NexusEdu.showLoading('#reporteContainer');
    
    NexusEdu.API.post(`/api/reportes/piar/${tipoReporte}`, parametros)
        .then(data => {
            mostrarReportePIAR(data.reporte);
        })
        .catch(error => {
            console.error('Error generating PIAR report:', error);
            NexusEdu.showNotification('Error al generar el reporte', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function mostrarReportePIAR(reporte) {
    const container = document.getElementById('reporteContainer');
    if (!container) return;

    container.innerHTML = `
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">${reporte.titulo}</h5>
                <div>
                    <button class="btn btn-sm btn-outline-primary" onclick="exportarReportePIAR('${reporte.tipo}')">
                        <i class="fas fa-download me-1"></i>Exportar PDF
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                ${reporte.columnas.map(col => `<th>${col}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>
                            ${reporte.datos.map(fila => `
                                <tr>
                                    ${fila.map(celda => `<td>${celda}</td>`).join('')}
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
                
                ${reporte.resumen ? `
                <div class="mt-4 p-3 bg-light rounded">
                    <h6>Resumen</h6>
                    <p>${reporte.resumen}</p>
                </div>
                ` : ''}
            </div>
        </div>
    `;
}

function exportarReportePIAR(tipoReporte) {
    NexusEdu.showNotification('Generando reporte PDF...', 'info');
    // En una implementación real, redirigiría a un endpoint de generación de PDF
}

// Utilidades de Psicología
function calcularEdadMental(fechaNacimiento) {
    const nacimiento = new Date(fechaNacimiento);
    const hoy = new Date();
    let edad = hoy.getFullYear() - nacimiento.getFullYear();
    const mes = hoy.getMonth() - nacimiento.getMonth();
    
    if (mes < 0 || (mes === 0 && hoy.getDate() < nacimiento.getDate())) {
        edad--;
    }
    
    return edad;
}

function evaluarRiesgoPsicosocial(datos) {
    let puntaje = 0;
    
    // Factores de riesgo (ejemplo simplificado)
    if (datos.problemas_familiares) puntaje += 2;
    if (datos.dificultades_academicas) puntaje += 1;
    if (datos.problemas_sociales) puntaje += 2;
    if (datos.salud_mental_familiar) puntaje += 3;
    if (datos.eventos_traumaticos) puntaje += 3;
    
    if (puntaje >= 8) return { nivel: 'Alto', color: 'danger' };
    if (puntaje >= 5) return { nivel: 'Medio', color: 'warning' };
    return { nivel: 'Bajo', color: 'success' };
}

// Agenda y Calendario
function inicializarAgendaPsicologia() {
    const contenedorAgenda = document.getElementById('agendaPsicologia');
    if (!contenedorAgenda) return;

    // Cargar eventos de la agenda
    cargarEventosAgenda();
}

function cargarEventosAgenda() {
    NexusEdu.API.get('/api/psicologia/agenda')
        .then(data => {
            renderizarAgenda(data.eventos);
        })
        .catch(error => {
            console.error('Error loading agenda:', error);
        });
}

function renderizarAgenda(eventos) {
    const contenedor = document.getElementById('agendaPsicologia');
    if (!contenedor) return;

    const hoy = new Date();
    const eventosHoy = eventos.filter(evento => 
        new Date(evento.fecha).toDateString() === hoy.toDateString()
    );

    const eventosProximos = eventos.filter(evento => 
        new Date(evento.fecha) > hoy && 
        new Date(evento.fecha) <= new Date(hoy.getTime() + 7 * 24 * 60 * 60 * 1000)
    );

    contenedor.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <h6>Hoy</h6>
                ${eventosHoy.length > 0 ? 
                    eventosHoy.map(evento => `
                        <div class="card mb-2">
                            <div class="card-body py-2">
                                <small><strong>${evento.titulo}</strong></small><br>
                                <small class="text-muted">${evento.hora} - ${evento.estudiante}</small>
                            </div>
                        </div>
                    `).join('') : 
                    '<p class="text-muted">No hay eventos para hoy</p>'
                }
            </div>
            <div class="col-md-6">
                <h6>Próximos 7 días</h6>
                ${eventosProximos.length > 0 ? 
                    eventosProximos.slice(0, 5).map(evento => `
                        <div class="card mb-2">
                            <div class="card-body py-2">
                                <small><strong>${evento.titulo}</strong></small><br>
                                <small class="text-muted">${NexusEdu.formatDate(evento.fecha)} - ${evento.estudiante}</small>
                            </div>
                        </div>
                    `).join('') : 
                    '<p class="text-muted">No hay eventos próximos</p>'
                }
            </div>
        </div>
    `;
}

// Event Listeners de Psicología
function setupPsicologiaEventListeners() {
    // Auto-guardado de formularios largos
    const formsLargos = document.querySelectorAll('.form-autosave');
    formsLargos.forEach(form => {
        form.addEventListener('input', debounce(() => {
            guardarBorrador(form);
        }, 2000));
    });

    // Validación de fechas en sesiones
    const fechaInputs = document.querySelectorAll('input[type="date"]');
    fechaInputs.forEach(input => {
        input.addEventListener('change', function() {
            const fecha = new Date(this.value);
            const hoy = new Date();
            
            if (fecha > hoy) {
                this.classList.add('is-valid');
                this.classList.remove('is-invalid');
            } else {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
            }
        });
    });
}

function guardarBorrador(form) {
    const formData = new FormData(form);
    
    NexusEdu.API.post('/api/psicologia/guardar-borrador', formData)
        .then(data => {
            mostrarMensajeBorrador('Borrador guardado automáticamente');
        })
        .catch(error => {
            console.error('Error saving draft:', error);
        });
}

function mostrarMensajeBorrador(mensaje) {
    const existingMsg = document.getElementById('mensaje-borrador');
    if (existingMsg) {
        existingMsg.remove();
    }

    const msg = document.createElement('div');
    msg.id = 'mensaje-borrador';
    msg.className = 'alert alert-info alert-dismissible fade show';
    msg.innerHTML = `
        ${mensaje}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.querySelector('main').insertBefore(msg, document.querySelector('main').firstChild);
    
    setTimeout(() => {
        if (msg.parentNode) {
            msg.remove();
        }
    }, 3000);
}

// Debounce para optimización
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}