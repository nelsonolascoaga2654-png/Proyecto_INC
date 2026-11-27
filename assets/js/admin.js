// Funciones específicas para el panel de administración

document.addEventListener('DOMContentLoaded', function() {
    initAdminDashboard();
    setupAdminEventListeners();
});

function initAdminDashboard() {
    // Inicializar gráficos del dashboard
    initDashboardCharts();
    
    // Inicializar tablas de datos
    initDataTables();
    
    // Configurar filtros avanzados
    initAdvancedFilters();
}

function initDashboardCharts() {
    // Gráfico de estudiantes por grado
    const studentsByGradeCtx = document.getElementById('studentsByGradeChart');
    if (studentsByGradeCtx) {
        new Chart(studentsByGradeCtx, {
            type: 'bar',
            data: {
                labels: ['6°', '7°', '8°', '9°', '10°', '11°'],
                datasets: [{
                    label: 'Estudiantes',
                    data: [45, 52, 48, 55, 50, 47],
                    backgroundColor: 'rgba(54, 162, 235, 0.8)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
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
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // Gráfico de rendimiento académico
    const performanceCtx = document.getElementById('performanceChart');
    if (performanceCtx) {
        new Chart(performanceCtx, {
            type: 'doughnut',
            data: {
                labels: ['Excelente', 'Bueno', 'Regular', 'Bajo'],
                datasets: [{
                    data: [25, 45, 20, 10],
                    backgroundColor: [
                        '#28a745',
                        '#17a2b8',
                        '#ffc107',
                        '#dc3545'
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
}

function initDataTables() {
    // Inicializar tablas con funcionalidad adicional
    const tables = document.querySelectorAll('.admin-table');
    
    tables.forEach(table => {
        // Agregar funcionalidad de ordenamiento
        const headers = table.querySelectorAll('th[data-sortable]');
        headers.forEach((header, index) => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                const isNumeric = header.getAttribute('data-type') === 'numeric';
                sortTable(table.id, index, isNumeric);
                
                // Actualizar indicadores de ordenamiento
                headers.forEach(h => h.classList.remove('sort-asc', 'sort-desc'));
                header.classList.add('sort-asc');
            });
        });
    });
}

function initAdvancedFilters() {
    // Filtros para tablas de administración
    const filterForms = document.querySelectorAll('.admin-filter-form');
    
    filterForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            applyAdvancedFilters(this);
        });
        
        form.addEventListener('reset', function() {
            setTimeout(() => applyAdvancedFilters(this), 100);
        });
    });
}

function applyAdvancedFilters(form) {
    const tableId = form.getAttribute('data-table');
    const table = document.getElementById(tableId);
    if (!table) return;

    const formData = new FormData(form);
    const filters = {};
    
    for (let [key, value] of formData.entries()) {
        if (value) filters[key] = value.toLowerCase();
    }

    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        let shouldShow = true;
        
        for (const [key, value] of Object.entries(filters)) {
            const cell = row.querySelector(`[data-filter="${key}"]`);
            if (cell && !cell.textContent.toLowerCase().includes(value)) {
                shouldShow = false;
                break;
            }
        }
        
        row.style.display = shouldShow ? '' : 'none';
    });
}

// Gestión de usuarios
function toggleUserStatus(userId, currentStatus) {
    const newStatus = currentStatus === 'Activo' ? 'Inactivo' : 'Activo';
    const confirmation = confirm(`¿Estás seguro de cambiar el estado del usuario a ${newStatus}?`);
    
    if (confirmation) {
        const loader = showLoading(`#user-${userId}`);
        
        NexusEdu.API.put(`/api/users/${userId}/status`, { status: newStatus })
            .then(data => {
                updateUserRow(userId, data.user);
                NexusEdu.showNotification(`Estado actualizado correctamente`, 'success');
            })
            .catch(error => {
                console.error('Error updating user status:', error);
                NexusEdu.showNotification('Error al actualizar el estado', 'error');
            })
            .finally(() => {
                hideLoading(loader);
            });
    }
}

function updateUserRow(userId, userData) {
    const row = document.getElementById(`user-${userId}`);
    if (!row) return;

    // Actualizar estado
    const statusCell = row.querySelector('.user-status');
    if (statusCell) {
        statusCell.textContent = userData.status;
        statusCell.className = `user-status badge bg-${userData.status === 'Activo' ? 'success' : 'secondary'}`;
    }

    // Actualizar botones
    const toggleBtn = row.querySelector('.toggle-status-btn');
    if (toggleBtn) {
        toggleBtn.textContent = userData.status === 'Activo' ? 'Desactivar' : 'Activar';
        toggleBtn.className = `toggle-status-btn btn btn-${userData.status === 'Activo' ? 'warning' : 'success'} btn-sm`;
        toggleBtn.setAttribute('onclick', `toggleUserStatus(${userId}, '${userData.status}')`);
    }
}

// Gestión de estudiantes
function quickStudentActions(studentId, action) {
    switch (action) {
        case 'view':
            window.location.href = `admin/estudiantes/ver.php?id=${studentId}`;
            break;
        case 'edit':
            window.location.href = `admin/estudiantes/editar.php?id=${studentId}`;
            break;
        case 'grades':
            window.location.href = `admin/estudiantes/calificaciones.php?id=${studentId}`;
            break;
        case 'piar':
            window.location.href = `psicologia/piar/crear.php?estudiante_id=${studentId}`;
            break;
    }
}

// Gestión masiva de elementos
function selectAllItems(containerId) {
    const container = document.getElementById(containerId);
    const checkboxes = container.querySelectorAll('input[type="checkbox"][name="selected_items"]');
    const selectAll = container.querySelector('#selectAll');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
    
    updateBulkActions(containerId);
}

function updateBulkActions(containerId) {
    const container = document.getElementById(containerId);
    const checkboxes = container.querySelectorAll('input[type="checkbox"][name="selected_items"]:checked');
    const bulkActions = container.querySelector('.bulk-actions');
    
    if (bulkActions) {
        if (checkboxes.length > 0) {
            bulkActions.style.display = 'block';
            bulkActions.querySelector('.selected-count').textContent = checkboxes.length;
        } else {
            bulkActions.style.display = 'none';
        }
    }
}

function performBulkAction(containerId, action) {
    const container = document.getElementById(containerId);
    const checkboxes = container.querySelectorAll('input[type="checkbox"][name="selected_items"]:checked');
    const selectedIds = Array.from(checkboxes).map(cb => cb.value);
    
    if (selectedIds.length === 0) {
        NexusEdu.showNotification('Selecciona al menos un elemento', 'warning');
        return;
    }
    
    const confirmation = confirm(`¿Estás seguro de realizar esta acción en ${selectedIds.length} elementos?`);
    
    if (confirmation) {
        const loader = showLoading(container);
        
        NexusEdu.API.post(`/api/bulk/${action}`, { ids: selectedIds })
            .then(data => {
                NexusEdu.showNotification(`Acción completada en ${selectedIds.length} elementos`, 'success');
                // Recargar la página o actualizar la tabla
                setTimeout(() => window.location.reload(), 1000);
            })
            .catch(error => {
                console.error('Bulk action error:', error);
                NexusEdu.showNotification('Error al realizar la acción', 'error');
            })
            .finally(() => {
                hideLoading(loader);
            });
    }
}

// Configuración del sistema
function saveSystemSettings(form) {
    const formData = new FormData(form);
    const loader = showLoading(form);
    
    NexusEdu.API.post('/api/system/settings', formData)
        .then(data => {
            NexusEdu.showNotification('Configuración guardada correctamente', 'success');
        })
        .catch(error => {
            console.error('Error saving settings:', error);
            NexusEdu.showNotification('Error al guardar la configuración', 'error');
        })
        .finally(() => {
            hideLoading(loader);
        });
}

// Reportes y estadísticas
function generateReport(reportType, parameters = {}) {
    const loader = showLoading('#report-container');
    
    NexusEdu.API.post(`/api/reports/${reportType}`, parameters)
        .then(data => {
            displayReport(data.report);
        })
        .catch(error => {
            console.error('Error generating report:', error);
            NexusEdu.showNotification('Error al generar el reporte', 'error');
        })
        .finally(() => {
            hideLoading(loader);
        });
}

function displayReport(reportData) {
    const container = document.getElementById('report-container');
    if (!container) return;
    
    // Implementar visualización del reporte según el tipo
    container.innerHTML = `
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">${reportData.title}</h5>
                <button class="btn btn-sm btn-outline-primary" onclick="exportReport('${reportData.type}')">
                    <i class="fas fa-download me-1"></i>Exportar
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                ${reportData.headers.map(header => `<th>${header}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>
                            ${reportData.rows.map(row => `
                                <tr>
                                    ${row.map(cell => `<td>${cell}</td>`).join('')}
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
}

function exportReport(reportType) {
    // Implementar exportación según el tipo de reporte
    NexusEdu.showNotification('Funcionalidad de exportación en desarrollo', 'info');
}

// Utilidades de administración
function showQuickEditModal(elementId, currentValue, fieldName) {
    const modal = new bootstrap.Modal(document.getElementById('quickEditModal'));
    const form = document.getElementById('quickEditForm');
    
    form.querySelector('#editFieldName').value = fieldName;
    form.querySelector('#editElementId').value = elementId;
    form.querySelector('#editCurrentValue').value = currentValue;
    form.querySelector('#editNewValue').value = currentValue;
    
    modal.show();
}

function submitQuickEdit(form) {
    const formData = new FormData(form);
    const loader = showLoading(form);
    
    NexusEdu.API.post('/api/quick-edit', formData)
        .then(data => {
            NexusEdu.showNotification('Cambio guardado correctamente', 'success');
            bootstrap.Modal.getInstance(document.getElementById('quickEditModal')).hide();
            // Actualizar la interfaz
            updateElementValue(data.elementId, data.newValue);
        })
        .catch(error => {
            console.error('Quick edit error:', error);
            NexusEdu.showNotification('Error al guardar el cambio', 'error');
        })
        .finally(() => {
            hideLoading(loader);
        });
}

function updateElementValue(elementId, newValue) {
    const element = document.querySelector(`[data-element-id="${elementId}"]`);
    if (element) {
        element.textContent = newValue;
    }
}

// Event listeners específicos de administración
function setupAdminEventListeners() {
    // Filtros en tiempo real
    const realTimeFilters = document.querySelectorAll('.real-time-filter');
    realTimeFilters.forEach(filter => {
        filter.addEventListener('input', debounce(function() {
            const tableId = this.getAttribute('data-table');
            const searchTerm = this.value;
            filterTable(tableId, searchTerm);
        }, 300));
    });
    
    // Modal de confirmación para acciones críticas
    document.addEventListener('click', function(e) {
        if (e.target.matches('.critical-action')) {
            e.preventDefault();
            showCriticalActionModal(e.target);
        }
    });
}

function showCriticalActionModal(button) {
    const action = button.getAttribute('data-action');
    const title = button.getAttribute('data-title') || 'Confirmar acción';
    const message = button.getAttribute('data-message') || '¿Estás seguro de realizar esta acción?';
    
    const modal = `
        <div class="modal fade" id="criticalActionModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">${title}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>${message}</p>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="confirmAction">
                            <label class="form-check-label" for="confirmAction">
                                Entiendo las consecuencias de esta acción
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-warning" id="executeAction" disabled>
                            Ejecutar Acción
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modal);
    
    const criticalModal = new bootstrap.Modal(document.getElementById('criticalActionModal'));
    const confirmCheckbox = document.getElementById('confirmAction');
    const executeBtn = document.getElementById('executeAction');
    
    confirmCheckbox.addEventListener('change', function() {
        executeBtn.disabled = !this.checked;
    });
    
    executeBtn.addEventListener('click', function() {
        // Ejecutar la acción original
        if (button.getAttribute('href')) {
            window.location.href = button.getAttribute('href');
        } else if (button.getAttribute('onclick')) {
            eval(button.getAttribute('onclick'));
        }
        criticalModal.hide();
    });
    
    criticalModal.show();
    
    // Limpiar el modal después de cerrar
    document.getElementById('criticalActionModal').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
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