// Funciones específicas para el módulo ExamView

document.addEventListener('DOMContentLoaded', function() {
    initExamViewDashboard();
    setupExamViewEventListeners();
    
    // Inicializar componentes según la página
    if (document.getElementById('aplicacionExamen')) {
        initAplicacionExamen();
    }
    
    if (document.getElementById('editorPreguntas')) {
        initEditorPreguntas();
    }
    
    if (document.getElementById('visorResultados')) {
        initVisorResultados();
    }
});

function initExamViewDashboard() {
    // Inicializar gráficos del dashboard
    initExamViewCharts();
    
    // Cargar datos para modales rápidos
    cargarGradosAreas();
}

function initExamViewCharts() {
    // Gráfico de resultados de exámenes
    const resultadosCtx = document.getElementById('resultadosChart');
    if (resultadosCtx) {
        new Chart(resultadosCtx, {
            type: 'line',
            data: {
                labels: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'],
                datasets: [{
                    label: 'Promedio General',
                    data: [75, 78, 82, 80, 85, 83],
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Mi Promedio',
                    data: [72, 80, 85, 78, 88, 86],
                    borderColor: '#27ae60',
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
}

// Gestión de Exámenes
function crearExamenRapido() {
    const modal = new bootstrap.Modal(document.getElementById('crearExamenModal'));
    modal.show();
}

function cargarGradosAreas() {
    // Cargar grados
    NexusEdu.API.get('/api/examview/grados')
        .then(data => {
            const select = document.getElementById('grado_id');
            if (select && data.grados) {
                select.innerHTML = '<option value="">Seleccionar grado...</option>' +
                    data.grados.map(grado => 
                        `<option value="${grado.id}">${grado.nombre}</option>`
                    ).join('');
            }
        })
        .catch(error => {
            console.error('Error loading grades:', error);
        });

    // Cargar áreas
    NexusEdu.API.get('/api/examview/areas')
        .then(data => {
            const select = document.getElementById('area_id');
            if (select && data.areas) {
                select.innerHTML = '<option value="">Seleccionar área...</option>' +
                    data.areas.map(area => 
                        `<option value="${area.id}">${area.nombre}</option>`
                    ).join('');
            }
        })
        .catch(error => {
            console.error('Error loading areas:', error);
        });
}

function guardarExamenRapido() {
    const form = document.getElementById('formExamenRapido');
    const formData = new FormData(form);
    
    if (!formData.get('titulo') || !formData.get('grado_id') || !formData.get('area_id')) {
        NexusEdu.showNotification('Por favor completa todos los campos', 'warning');
        return;
    }

    const loader = NexusEdu.showLoading(form);
    
    NexusEdu.API.post('/api/examview/examenes/crear-rapido', formData)
        .then(data => {
            NexusEdu.showNotification('Examen creado exitosamente', 'success');
            bootstrap.Modal.getInstance(document.getElementById('crearExamenModal')).hide();
            
            // Redirigir al editor del examen
            setTimeout(() => {
                window.location.href = `examenes/editar.php?id=${data.examen_id}`;
            }, 1000);
        })
        .catch(error => {
            console.error('Error creating exam:', error);
            NexusEdu.showNotification('Error al crear el examen', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function crearPreguntaRapida() {
    // Redirigir al creador de preguntas
    window.location.href = 'banco_preguntas/crear.php';
}

// Aplicación de Exámenes
function initAplicacionExamen() {
    const aplicacion = document.getElementById('aplicacionExamen');
    if (!aplicacion) return;

    // Inicializar temporizador
    iniciarTemporizador();
    
    // Inicializar navegación de preguntas
    inicializarNavegacion();
    
    // Configurar auto-guardado
    configurarAutoGuardado();
}

function iniciarTemporizador() {
    const temporizador = document.getElementById('temporizador');
    if (!temporizador) return;

    const tiempoTotal = parseInt(temporizador.dataset.tiempoTotal) * 60; // Convertir a segundos
    let tiempoRestante = tiempoTotal;

    const actualizarTemporizador = () => {
        const minutos = Math.floor(tiempoRestante / 60);
        const segundos = tiempoRestante % 60;
        
        temporizador.textContent = `${minutos.toString().padStart(2, '0')}:${segundos.toString().padStart(2, '0')}`;
        
        // Cambiar color cuando quede poco tiempo
        if (tiempoRestante <= 300) { // 5 minutos
            temporizador.classList.add('temporizador-urgente');
        }
        
        if (tiempoRestante <= 0) {
            clearInterval(intervalo);
            finalizarExamenAutomaticamente();
        }
        
        tiempoRestante--;
    };

    // Actualizar inmediatamente y luego cada segundo
    actualizarTemporizador();
    const intervalo = setInterval(actualizarTemporizador, 1000);
}

function inicializarNavegacion() {
    const preguntas = document.querySelectorAll('.pregunta-item');
    const barraProgreso = document.querySelector('.barra-progreso-examen .progreso-fill');
    
    if (preguntas.length === 0) return;

    // Actualizar barra de progreso
    const preguntasContestadas = document.querySelectorAll('.pregunta-item.contestada').length;
    const progreso = (preguntasContestadas / preguntas.length) * 100;
    
    if (barraProgreso) {
        barraProgreso.style.width = `${progreso}%`;
    }

    // Configurar eventos de navegación
    document.addEventListener('click', function(e) {
        if (e.target.matches('.btn-siguiente')) {
            navegarPregunta(1);
        } else if (e.target.matches('.btn-anterior')) {
            navegarPregunta(-1);
        } else if (e.target.matches('.btn-pregunta')) {
            const preguntaId = parseInt(e.target.dataset.pregunta);
            irAPregunta(preguntaId);
        }
    });
}

function navegarPregunta(direccion) {
    const preguntas = document.querySelectorAll('.pregunta-item');
    const preguntaActual = document.querySelector('.pregunta-item.actual');
    const indiceActual = Array.from(preguntas).indexOf(preguntaActual);
    const nuevoIndice = indiceActual + direccion;
    
    if (nuevoIndice >= 0 && nuevoIndice < preguntas.length) {
        // Ocultar pregunta actual
        preguntaActual.classList.remove('actual');
        
        // Mostrar nueva pregunta
        preguntas[nuevoIndice].classList.add('actual');
        
        // Actualizar navegación
        actualizarNavegacionVisual(nuevoIndice);
        
        // Auto-guardar respuesta
        guardarRespuestaActual();
    }
}

function irAPregunta(indice) {
    const preguntas = document.querySelectorAll('.pregunta-item');
    const preguntaActual = document.querySelector('.pregunta-item.actual');
    
    if (preguntaActual) {
        preguntaActual.classList.remove('actual');
        guardarRespuestaActual();
    }
    
    preguntas[indice].classList.add('actual');
    actualizarNavegacionVisual(indice);
}

function actualizarNavegacionVisual(indiceActual) {
    // Actualizar botones de navegación
    const botonesPregunta = document.querySelectorAll('.btn-pregunta');
    botonesPregunta.forEach((btn, index) => {
        btn.classList.remove('actual');
        if (index === indiceActual) {
            btn.classList.add('actual');
        }
    });
    
    // Actualizar estado de botones anterior/siguiente
    const btnAnterior = document.querySelector('.btn-anterior');
    const btnSiguiente = document.querySelector('.btn-siguiente');
    
    if (btnAnterior) {
        btnAnterior.disabled = indiceActual === 0;
    }
    
    if (btnSiguiente) {
        btnSiguiente.disabled = indiceActual === botonesPregunta.length - 1;
    }
}

function configurarAutoGuardado() {
    // Guardar automáticamente cuando se cambia una respuesta
    document.addEventListener('change', function(e) {
        if (e.target.matches('input[type="radio"][name^="pregunta_"]')) {
            guardarRespuestaActual();
            marcarPreguntaContestada();
        }
    });
}

function guardarRespuestaActual() {
    const preguntaActual = document.querySelector('.pregunta-item.actual');
    if (!preguntaActual) return;

    const preguntaId = preguntaActual.dataset.preguntaId;
    const respuestaSeleccionada = preguntaActual.querySelector('input[type="radio"]:checked');
    
    if (!respuestaSeleccionada) return;

    const datos = {
        pregunta_id: preguntaId,
        respuesta: respuestaSeleccionada.value,
        tiempo: Math.floor(Date.now() / 1000) // Timestamp actual
    };

    // Guardar localmente primero
    guardarRespuestaLocal(datos);
    
    // Intentar guardar en el servidor
    NexusEdu.API.post('/api/examview/guardar-respuesta', datos)
        .catch(error => {
            console.error('Error saving answer:', error);
            // La respuesta ya está guardada localmente
        });
}

function guardarRespuestaLocal(datos) {
    let respuestas = JSON.parse(localStorage.getItem('exam_responses') || '{}');
    respuestas[datos.pregunta_id] = datos;
    localStorage.setItem('exam_responses', JSON.stringify(respuestas));
}

function marcarPreguntaContestada() {
    const preguntaActual = document.querySelector('.pregunta-item.actual');
    const botonPregunta = document.querySelector(`.btn-pregunta[data-pregunta="${Array.from(document.querySelectorAll('.pregunta-item')).indexOf(preguntaActual)}"]`);
    
    if (preguntaActual && botonPregunta) {
        preguntaActual.classList.add('contestada');
        botonPregunta.classList.add('contestada');
        
        // Actualizar barra de progreso
        actualizarBarraProgreso();
    }
}

function actualizarBarraProgreso() {
    const preguntas = document.querySelectorAll('.pregunta-item');
    const preguntasContestadas = document.querySelectorAll('.pregunta-item.contestada').length;
    const barraProgreso = document.querySelector('.barra-progreso-examen .progreso-fill');
    
    if (barraProgreso && preguntas.length > 0) {
        const progreso = (preguntasContestadas / preguntas.length) * 100;
        barraProgreso.style.width = `${progreso}%`;
    }
}

function finalizarExamenAutomaticamente() {
    NexusEdu.showNotification('¡Tiempo agotado! El examen se enviará automáticamente.', 'warning');
    setTimeout(finalizarExamen, 2000);
}

function finalizarExamen() {
    const confirmacion = confirm('¿Estás seguro de que quieres finalizar el examen? No podrás modificarlo después.');
    
    if (confirmacion) {
        const loader = NexusEdu.showLoading('#aplicacionExamen');
        
        // Enviar todas las respuestas guardadas localmente
        const respuestas = JSON.parse(localStorage.getItem('exam_responses') || '{}');
        const examenId = document.getElementById('aplicacionExamen').dataset.examenId;
        
        NexusEdu.API.post('/api/examview/finalizar-examen', {
            examen_id: examenId,
            respuestas: respuestas
        })
        .then(data => {
            NexusEdu.showNotification('Examen enviado correctamente', 'success');
            localStorage.removeItem('exam_responses'); // Limpiar respuestas locales
            
            // Redirigir a resultados
            setTimeout(() => {
                window.location.href = `resultados/detalle_examen.php?id=${examenId}`;
            }, 1500);
        })
        .catch(error => {
            console.error('Error finishing exam:', error);
            NexusEdu.showNotification('Error al enviar el examen', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
    }
}

// Editor de Preguntas
function initEditorPreguntas() {
    // Configurar editor de texto enriquecido
    inicializarEditoresTexto();
    
    // Configurar gestión de opciones
    configurarGestionOpciones();
    
    // Configurar previsualización
    configurarPrevisualizacion();
}

function inicializarEditoresTexto() {
    // Inicializar editores para enunciado y opciones
    const editores = document.querySelectorAll('.editor-pregunta');
    editores.forEach(editor => {
        // Configurar editor básico (en una implementación real usarías un editor como TinyMCE o CKEditor)
        editor.addEventListener('input', function() {
            actualizarPrevisualizacion();
        });
    });
}

function configurarGestionOpciones() {
    // Agregar nueva opción
    document.getElementById('agregarOpcion')?.addEventListener('click', function() {
        agregarOpcionPregunta();
    });
    
    // Marcar opción como correcta
    document.addEventListener('click', function(e) {
        if (e.target.matches('.marcar-correcta')) {
            marcarOpcionCorrecta(e.target);
        }
        
        if (e.target.matches('.eliminar-opcion')) {
            eliminarOpcionPregunta(e.target);
        }
    });
}

function agregarOpcionPregunta() {
    const contenedorOpciones = document.getElementById('contenedorOpciones');
    const opciones = contenedorOpciones.querySelectorAll('.opcion-pregunta');
    const siguienteLetra = String.fromCharCode(65 + opciones.length); // A, B, C, ...
    
    const nuevaOpcion = document.createElement('div');
    nuevaOpcion.className = 'opcion-pregunta';
    nuevaOpcion.innerHTML = `
        <div class="letra-opcion">${siguienteLetra}</div>
        <div class="flex-grow-1">
            <textarea class="form-control editor-pregunta" placeholder="Texto de la opción ${siguienteLetra}" rows="2"></textarea>
        </div>
        <div class="ms-2">
            <button type="button" class="btn btn-sm btn-success marcar-correcta" title="Marcar como correcta">
                <i class="fas fa-check"></i>
            </button>
            <button type="button" class="btn btn-sm btn-danger eliminar-opcion" title="Eliminar opción">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    contenedorOpciones.appendChild(nuevaOpcion);
    actualizarPrevisualizacion();
}

function marcarOpcionCorrecta(boton) {
    const opciones = document.querySelectorAll('.opcion-pregunta');
    
    // Quitar marca de correcta de todas las opciones
    opciones.forEach(opcion => {
        opcion.classList.remove('correcta');
        opcion.querySelector('.letra-opcion').classList.remove('correcta');
    });
    
    // Marcar la opción seleccionada como correcta
    const opcionSeleccionada = boton.closest('.opcion-pregunta');
    opcionSeleccionada.classList.add('correcta');
    opcionSeleccionada.querySelector('.letra-opcion').classList.add('correcta');
    
    // Actualizar campo hidden de respuesta correcta
    const indiceCorrecto = Array.from(opciones).indexOf(opcionSeleccionada);
    document.getElementById('respuesta_correcta').value = String.fromCharCode(65 + indiceCorrecto);
    
    actualizarPrevisualizacion();
}

function eliminarOpcionPregunta(boton) {
    const opcion = boton.closest('.opcion-pregunta');
    const opciones = document.querySelectorAll('.opcion-pregunta');
    
    if (opciones.length <= 2) {
        NexusEdu.showNotification('Debe haber al menos 2 opciones', 'warning');
        return;
    }
    
    opcion.remove();
    
    // Reorganizar letras de las opciones restantes
    const opcionesRestantes = document.querySelectorAll('.opcion-pregunta');
    opcionesRestantes.forEach((opcion, index) => {
        const letra = String.fromCharCode(65 + index);
        opcion.querySelector('.letra-opcion').textContent = letra;
        opcion.querySelector('textarea').placeholder = `Texto de la opción ${letra}`;
    });
    
    actualizarPrevisualizacion();
}

function configurarPrevisualizacion() {
    // La previsualización se actualiza automáticamente con los eventos de input
}

function actualizarPrevisualizacion() {
    const previsualizacion = document.getElementById('previsualizacionPregunta');
    if (!previsualizacion) return;

    const enunciado = document.getElementById('enunciado_pregunta')?.value || '';
    const opciones = Array.from(document.querySelectorAll('.opcion-pregunta'));
    
    let html = `
        <div class="pregunta-actual">
            <h5>Previsualización</h5>
            <div class="enunciado-preview">${enunciado || '<em>Enunciado de la pregunta...</em>'}</div>
            <div class="opciones-preview mt-3">
    `;
    
    opciones.forEach((opcion, index) => {
        const letra = String.fromCharCode(65 + index);
        const texto = opcion.querySelector('textarea').value;
        const esCorrecta = opcion.classList.contains('correcta');
        
        html += `
            <div class="form-check ${esCorrecta ? 'correcta-preview' : ''}">
                <input class="form-check-input" type="radio" disabled>
                <label class="form-check-label">
                    <strong>${letra}.</strong> ${texto || `<em>Opción ${letra}...</em>`}
                    ${esCorrecta ? ' <span class="badge bg-success">Correcta</span>' : ''}
                </label>
            </div>
        `;
    });
    
    html += `
            </div>
        </div>
    `;
    
    previsualizacion.innerHTML = html;
}

// Visor de Resultados
function initVisorResultados() {
    // Inicializar gráficos de resultados
    inicializarGraficosResultados();
    
    // Configurar filtros
    configurarFiltrosResultados();
}

function inicializarGraficosResultados() {
    // Gráfico de distribución de puntajes
    const distribucionCtx = document.getElementById('distribucionPuntajesChart');
    if (distribucionCtx) {
        new Chart(distribucionCtx, {
            type: 'bar',
            data: {
                labels: ['0-59', '60-69', '70-79', '80-89', '90-100'],
                datasets: [{
                    label: 'Estudiantes',
                    data: [5, 12, 18, 22, 8],
                    backgroundColor: [
                        '#e74c3c', '#f39c12', '#f1c40f', '#3498db', '#27ae60'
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

    // Gráfico de rendimiento por competencia
    const competenciasCtx = document.getElementById('rendimientoCompetenciasChart');
    if (competenciasCtx) {
        new Chart(competenciasCtx, {
            type: 'radar',
            data: {
                labels: ['Comprensión', 'Análisis', 'Aplicación', 'Síntesis', 'Evaluación'],
                datasets: [{
                    label: 'Rendimiento',
                    data: [85, 78, 82, 75, 80],
                    backgroundColor: 'rgba(52, 152, 219, 0.2)',
                    borderColor: '#3498db',
                    pointBackgroundColor: '#3498db'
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

function configurarFiltrosResultados() {
    const filtros = document.querySelectorAll('.filtro-resultados');
    filtros.forEach(filtro => {
        filtro.addEventListener('change', function() {
            aplicarFiltrosResultados();
        });
    });
}

function aplicarFiltrosResultados() {
    const filtros = {
        grado: document.getElementById('filtroGrado')?.value,
        area: document.getElementById('filtroArea')?.value,
        fecha_desde: document.getElementById('filtroFechaDesde')?.value,
        fecha_hasta: document.getElementById('filtroFechaHasta')?.value
    };

    const loader = NexusEdu.showLoading('#resultadosContainer');
    
    NexusEdu.API.post('/api/examview/resultados/filtrar', filtros)
        .then(data => {
            actualizarResultados(data.resultados);
        })
        .catch(error => {
            console.error('Error filtering results:', error);
            NexusEdu.showNotification('Error al aplicar filtros', 'error');
        })
        .finally(() => {
            NexusEdu.hideLoading(loader);
        });
}

function actualizarResultados(resultados) {
    const container = document.getElementById('resultadosContainer');
    if (!container) return;

    // Implementar actualización de la interfaz con los nuevos resultados
    container.innerHTML = `
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Resultados Filtrados</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Puntaje</th>
                                <th>Porcentaje</th>
                                <th>Tiempo</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${resultados.map(resultado => `
                                <tr>
                                    <td>${resultado.estudiante_nombre}</td>
                                    <td>${resultado.puntaje_total}</td>
                                    <td>${resultado.porcentaje}%</td>
                                    <td>${resultado.tiempo_empleado} min</td>
                                    <td>${NexusEdu.formatDate(resultado.fecha_finalizacion)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

// Utilidades de ExamView
function exportarResultados(examenId, formato = 'pdf') {
    const loader = NexusEdu.showNotification('Generando reporte...', 'info');
    
    NexusEdu.API.get(`/api/examview/resultados/exportar/${examenId}?formato=${formato}`)
        .then(data => {
            // Descargar el archivo
            const link = document.createElement('a');
            link.href = data.url_descarga;
            link.download = `resultados_examen_${examenId}.${formato}`;
            link.click();
            
            NexusEdu.showNotification('Reporte exportado correctamente', 'success');
        })
        .catch(error => {
            console.error('Error exporting results:', error);
            NexusEdu.showNotification('Error al exportar el reporte', 'error');
        });
}

function generarFormatoEscaner(examenId) {
    window.location.href = `examenes/formato_escaner.php?id=${examenId}`;
}

// Event Listeners de ExamView
function setupExamViewEventListeners() {
    // Validación de formularios de examen
    const formsExamen = document.querySelectorAll('.examview-form');
    formsExamen.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validarFormularioExamen(this)) {
                e.preventDefault();
            }
        });
    });

    // Confirmación para acciones destructivas
    document.addEventListener('click', function(e) {
        if (e.target.matches('.eliminar-examen')) {
            e.preventDefault();
            const examenId = e.target.dataset.examenId;
            confirmarEliminarExamen(examenId);
        }
    });
}

function validarFormularioExamen(form) {
    const opciones = form.querySelectorAll('.opcion-pregunta');
    const tieneCorrecta = Array.from(opciones).some(opcion => opcion.classList.contains('correcta'));
    
    if (!tieneCorrecta) {
        NexusEdu.showNotification('Debe marcar al menos una opción como correcta', 'warning');
        return false;
    }
    
    if (opciones.length < 2) {
        NexusEdu.showNotification('Debe haber al menos 2 opciones', 'warning');
        return false;
    }
    
    return true;
}

function confirmarEliminarExamen(examenId) {
    const confirmacion = confirm('¿Estás seguro de que quieres eliminar este examen? Esta acción no se puede deshacer.');
    
    if (confirmacion) {
        NexusEdu.API.delete(`/api/examview/examenes/${examenId}`)
            .then(data => {
                NexusEdu.showNotification('Examen eliminado correctamente', 'success');
                // Recargar la página o eliminar la fila de la tabla
                setTimeout(() => window.location.reload(), 1000);
            })
            .catch(error => {
                console.error('Error deleting exam:', error);
                NexusEdu.showNotification('Error al eliminar el examen', 'error');
            });
    }
}