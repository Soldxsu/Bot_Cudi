<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">
                    <i class="bi bi-search me-2"></i>
                    Vista Previa de Respuesta del Bot
                </h5>
            </div>
            <div class="card-body">
                <div id="previewForm" class="row g-3">
                    <div class="col-12">
                        <label for="consulta_preview" class="form-label">
                            <i class="bi bi-chat-quote me-1"></i>
                            Consulta de prueba:
                        </label>
                        <div class="input-group">
                            <input type="text" class="form-control form-control-lg" id="consulta_preview" 
                                   placeholder="Escribe una consulta para ver la respuesta que generaría el bot..."
                                   onkeydown="if(event.key === 'Enter') { event.preventDefault(); generarVistaPrevia(); }">
                            <button type="button" class="btn btn-primary btn-lg" onclick="generarVistaPrevia()">
                                <i class="bi bi-lightning me-1"></i>
                                Generar Vista Previa
                            </button>
                        </div>
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>
                            Presiona Enter o haz clic en el botón para generar la respuesta
                        </div>
                    </div>
                </div>
                
                <div id="previewResult" class="mt-4" style="display: none;">
                    <div class="d-flex align-items-center mb-3">
                        <i class="bi bi-check-circle-fill me-2 text-success"></i>
                        <h6 class="mb-0">Respuesta generada:</h6>
                    </div>
                    <div class="alert alert-info border-start border-4 border-info">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-robot me-2 mt-1 flex-shrink-0"></i>
                            <div class="flex-grow-1">
                                <pre id="previewContent" class="mb-0" style="white-space: pre-wrap; font-family: inherit; background: transparent; border: none; padding: 0;"></pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h6 class="card-title mb-0">
                    <i class="bi bi-lightbulb me-2"></i>
                    Ejemplos de Consultas
                </h6>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <button type="button" class="list-group-item list-group-item-action d-flex align-items-center" 
                            onclick="cargarEjemplo('¿Cuándo abren las inscripciones para Enfermería?')">
                        <i class="bi bi-calendar-event me-2 text-primary"></i>
                        Inscripciones Enfermería
                    </button>
                    <button type="button" class="list-group-item list-group-item-action d-flex align-items-center" 
                            onclick="cargarEjemplo('¿Cuál es el coordinador de Programación?')">
                        <i class="bi bi-person-badge me-2 text-success"></i>
                        Coordinador Programación
                    </button>
                    <button type="button" class="list-group-item list-group-item-action d-flex align-items-center" 
                            onclick="cargarEjemplo('¿Qué requisitos necesito para Biotecnología?')">
                        <i class="bi bi-clipboard-check me-2 text-warning"></i>
                        Requisitos Biotecnología
                    </button>
                    <button type="button" class="list-group-item list-group-item-action d-flex align-items-center" 
                            onclick="cargarEjemplo('¿Cuánto cuesta la inscripción al CBC?')">
                        <i class="bi bi-currency-dollar me-2 text-danger"></i>
                        Costo CBC
                    </button>
                    <button type="button" class="list-group-item list-group-item-action d-flex align-items-center" 
                            onclick="cargarEjemplo('¿Cómo me inscribo si soy mayor de 25?')">
                        <i class="bi bi-question-circle me-2 text-info"></i>
                        Mayores de 25 años
                    </button>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header bg-secondary text-white">
                <h6 class="card-title mb-0">
                    <i class="bi bi-gear me-2"></i>
                    Configuración
                </h6>
            </div>
            <div class="card-body">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="autoPreview" checked>
                    <label class="form-check-label" for="autoPreview">
                        Vista previa automática
                    </label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="showKeywords" checked>
                    <label class="form-check-label" for="showKeywords">
                        Mostrar palabras clave detectadas
                    </label>
                </div>
                <hr>
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Esta herramienta te permite probar las respuestas del bot antes de que los usuarios las vean.
                </small>
            </div>
        </div>
    </div>
</div>

<script>
function generarVistaPrevia() {
    const consulta = document.getElementById('consulta_preview').value;
    if (!consulta.trim()) {
        mostrarAlerta('Por favor, ingresa una consulta para generar la vista previa.', 'warning');
        return;
    }
    // Mostrar loading
    const previewContent = document.getElementById('previewContent');
    const previewResult = document.getElementById('previewResult');
    previewContent.innerHTML = '<div class="text-center"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Generando respuesta...</div>';
    previewResult.style.display = 'block';
    // AJAX para obtener la respuesta real
    fetch('tabs/vista-previa-backend.php?consulta=' + encodeURIComponent(consulta))
        .then(response => response.text())
        .then(respuesta => {
            previewContent.innerHTML = respuesta;
            // Mostrar palabras clave si está habilitado
            if (document.getElementById('showKeywords').checked) {
                const consulta = document.getElementById('consulta_preview').value;
                const keywords = detectarPalabrasClave(consulta);
                if (keywords.length > 0) {
                    const keywordsHtml = keywords.map(k => `<span class="badge bg-light text-dark me-1">${k}</span>`).join('');
                    previewContent.innerHTML += `<hr><small class="text-muted">Palabras clave detectadas: ${keywordsHtml}</small>`;
                }
            }
        });
}

function cargarEjemplo(texto) {
    document.getElementById('consulta_preview').value = texto;
    if (document.getElementById('autoPreview').checked) {
        generarVistaPrevia();
    }
}

function detectarPalabrasClave(consulta) {
    const palabrasClave = [
        'inscripción', 'inscripciones', 'enfermería', 'enfermeria', 'coordinador', 'coordinadora',
        'requisitos', 'costo', 'precio', 'mayor', '25', 'cbc', 'programación', 'programacion',
        'biotecnología', 'biotecnologia', 'carrera', 'universidad'
    ];
    
    const consultaLower = consulta.toLowerCase();
    return palabrasClave.filter(palabra => consultaLower.includes(palabra));
}

function mostrarAlerta(mensaje, tipo) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${tipo} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${mensaje}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('.card-body');
    container.insertBefore(alertDiv, container.firstChild);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}
</script> 