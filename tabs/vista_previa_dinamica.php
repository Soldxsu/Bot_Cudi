<?php
require_once __DIR__ . '/../CudiBot.php';
require_once __DIR__ . '/../conexion.php';

// Función para previsualizar respuestas dinámicas
function previsualizar_respuesta_dinamica($consulta_texto) {
    global $conn;
    
    if (empty($consulta_texto)) {
        return [
            'error' => true,
            'mensaje' => 'Por favor, ingresa una consulta para previsualizar.'
        ];
    }
    
    try {
        // Crear instancia del bot
        $bot = new CudiBot();
        
        // Buscar mensaje usando la lógica del bot
        $mensaje_encontrado = $bot->buscarMensajePorPalabrasClavePublic($consulta_texto);
        
        if (!$mensaje_encontrado) {
            return [
                'error' => false,
                'mensaje_encontrado' => false,
                'consulta' => $consulta_texto,
                'respuesta' => 'No se encontró ningún mensaje que coincida con las palabras clave de la consulta.'
            ];
        }
        
        // Aplicar reemplazo de variables
        $respuesta_final = $bot->replaceVariablesInMessagePublic($mensaje_encontrado, $consulta_texto);
        
        // Obtener palabras clave encontradas
        $palabras_encontradas = $bot->getPalabrasClaveEncontradasPublic($consulta_texto, $mensaje_encontrado['id']);
        
        return [
            'error' => false,
            'mensaje_encontrado' => true,
            'consulta' => $consulta_texto,
            'mensaje_titulo' => $mensaje_encontrado['titulo'],
            'mensaje_tipo' => $mensaje_encontrado['tipo_mensaje_id'],
            'contenido_original' => $mensaje_encontrado['contenido'],
            'respuesta' => $respuesta_final,
            'palabras_clave' => $palabras_encontradas,
            'score' => $mensaje_encontrado['score'] ?? 0
        ];
        
    } catch (Exception $e) {
        return [
            'error' => true,
            'mensaje' => 'Error al procesar la consulta: ' . $e->getMessage()
        ];
    }
}

?>

<div class="card mt-4">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-eye me-2"></i>
            Vista Previa de Respuestas Dinámicas
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-12">
                <label for="consulta_preview" class="form-label">
                    <i class="bi bi-chat-text me-1"></i>
                    Simular consulta de usuario:
                </label>
                <div class="input-group mb-3">
                    <textarea class="form-control" id="consulta_preview" rows="3" 
                              placeholder="Ej: Hola, quiero información sobre inscripciones para CBC UBA..."></textarea>
                    <button class="btn btn-primary" type="button" onclick="previewResponseDynamic()">
                        <i class="bi bi-search me-1"></i>
                        Previsualizar
                    </button>
                </div>
            </div>
        </div>
        
        <div id="previewResultDynamic" style="display: none;">
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="bi bi-chat-left-text me-2"></i>Consulta Ingresada:</h6>
                    <div class="alert alert-info" id="consultaIngresada"></div>
                    
                    <h6><i class="bi bi-key me-2"></i>Palabras Clave Detectadas:</h6>
                    <div id="palabrasClaveDetectadas" class="mb-3"></div>
                    
                    <h6><i class="bi bi-file-text me-2"></i>Mensaje Seleccionado:</h6>
                    <div class="alert alert-secondary" id="mensajeSeleccionado"></div>
                </div>
                <div class="col-md-6">
                    <h6><i class="bi bi-robot me-2"></i>Respuesta del Bot:</h6>
                    <div class="alert alert-success" id="respuestaBot"></div>
                    
                    <h6><i class="bi bi-info-circle me-2"></i>Detalles Técnicos:</h6>
                    <div id="detallesTecnicos"></div>
                </div>
            </div>
        </div>
        
        <div id="previewError" class="alert alert-danger" style="display: none;"></div>
    </div>
</div>

<script>
function previewResponseDynamic() {
    const consulta = document.getElementById('consulta_preview').value.trim();
    
    if (!consulta) {
        alert('Por favor, ingresa una consulta para previsualizar.');
        return;
    }
    
    // Mostrar loading
    const previewResult = document.getElementById('previewResultDynamic');
    const previewError = document.getElementById('previewError');
    previewResult.style.display = 'none';
    previewError.style.display = 'none';
    
    // Realizar petición AJAX
    const formData = new FormData();
    formData.append('consulta', consulta);
    
    fetch('preview_simple.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }
        return response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Respuesta no válida:', text);
                throw new Error('Respuesta no es JSON válido');
            }
        });
    })
    .then(data => {
        if (data.error) {
            previewError.textContent = data.mensaje;
            previewError.style.display = 'block';
            return;
        }
        
        // Mostrar consulta
        document.getElementById('consultaIngresada').textContent = data.consulta;
        
        if (!data.mensaje_encontrado) {
            // No se encontró mensaje
            document.getElementById('mensajeSeleccionado').innerHTML = '<em>Ningún mensaje coincide</em>';
            document.getElementById('respuestaBot').textContent = data.respuesta || 'Sin respuesta';
            document.getElementById('palabrasClaveDetectadas').innerHTML = '<span class="badge bg-warning">Ninguna palabra clave detectada</span>';
            document.getElementById('detallesTecnicos').innerHTML = '<small class="text-muted">Score: 0 | Tipo: N/A</small>';
        } else {
            // Se encontró mensaje
            const contenidoOriginal = data.contenido_original || 'Sin contenido';
            const mensajeTitulo = data.mensaje_titulo || 'Sin título';
            
            document.getElementById('mensajeSeleccionado').innerHTML = 
                '<strong>' + mensajeTitulo + '</strong><br>' +
                '<small class="text-muted">Contenido original:</small><br>' +
                '<code>' + contenidoOriginal.substring(0, 200) + (contenidoOriginal.length > 200 ? '...' : '') + '</code>';
            
            const respuesta = data.respuesta || 'Sin respuesta';
            document.getElementById('respuestaBot').innerHTML = respuesta.replace(/\n/g, '<br>');
            
            // Mostrar palabras clave
            let palabrasHtml = '';
            if (data.palabras_clave && data.palabras_clave.length > 0) {
                data.palabras_clave.forEach(palabra => {
                    palabrasHtml += '<span class="badge bg-primary me-1">' + palabra + '</span>';
                });
            } else {
                palabrasHtml = '<span class="badge bg-warning">Ninguna</span>';
            }
            document.getElementById('palabrasClaveDetectadas').innerHTML = palabrasHtml;
            
            // Detalles técnicos
            const tipoTexto = data.mensaje_tipo == 1 ? 'Estático' : (data.mensaje_tipo == 2 ? 'Dinámico' : 'Cambio Semanal');
            document.getElementById('detallesTecnicos').innerHTML = 
                '<small class="text-muted">Score: ' + (data.score || 0) + ' | Tipo: ' + tipoTexto + '</small>';
        }
        
        previewResult.style.display = 'block';
    })
    .catch(error => {
        previewError.textContent = 'Error de conexión: ' + error.message;
        previewError.style.display = 'block';
    });
}

// Permitir previsualizar con Enter
document.getElementById('consulta_preview').addEventListener('keypress', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        previewResponseDynamic();
    }
});
</script>
