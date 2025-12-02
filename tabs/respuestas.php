<?php
// Incluir el archivo de conexión a la base de datos
require_once 'conexion.php'; // [[memory:3255704]]

// Cargar tipos de mensajes
$tipos_mensaje = [];
// Asegúrate de que $conn esté disponible globalmente o pásala como argumento si conexion.php devuelve la conexión.
// Asumiendo que conexion.php establece una variable $conn global o similar.

if (isset($conn)) {
    $query = "SELECT id, nombre FROM tipo_mensaje ORDER BY nombre";
    $result = mysqli_query($conn, $query);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $tipos_mensaje[] = $row;
        }
        mysqli_free_result($result);
    } else {
        echo "<div class=\"alert alert-danger\">Error al cargar tipos de mensaje: " . mysqli_error($conn) . "</div>";
    }
} else {
    echo "<div class=\"alert alert-danger\">Error: La conexión a la base de datos no está disponible.</div>";
}

?>
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-chat-dots me-2"></i>
            Gestión de Mensajes Automáticos
        </h5>
    </div>
    <div class="card-body">
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_mensaje" value="agregar">
            <div class="col-lg-4 col-md-6">
                <label for="titulo_mensaje" class="form-label">
                    <i class="bi bi-type me-1"></i>
                    Título:
                </label>
                <input type="text" class="form-control" id="titulo_mensaje" name="titulo_mensaje" placeholder="Título del mensaje" required>
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="tipo_mensaje" class="form-label">
                    <i class="bi bi-tag me-1"></i>
                    Tipo de Mensaje:
                </label>
                <select class="form-select" id="tipo_mensaje" name="tipo_mensaje_id" required>
                    <option value="">Seleccione un tipo</option>
                    <?php foreach ($tipos_mensaje as $tipo): ?>
                        <option value="<?= $tipo['id'] ?>"><?= htmlspecialchars($tipo['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-4 col-md-12">
                <label for="contenido_mensaje" class="form-label">
                    <i class="bi bi-file-text me-1"></i>
                    Contenido:
                </label>
                <textarea class="form-control" id="contenido_mensaje" name="contenido_mensaje" rows="3" placeholder="Contenido del mensaje automático..." required></textarea>
                <div class="form-text">
                    <strong>Variables disponibles:</strong> 
                    <code>{FECHA}</code>, <code>{CARRERA}</code>, <code>{EMAIL_COORDINADOR}</code>, 
                    <code>{REQUISITOS}</code>, <code>{COSTO}</code>, <code>{UNIVERSIDAD}</code>, 
                    <code>{LISTADO_TITULOS}</code>, <code>{FECHA_MATERIAS}</code>, <code>{FECHA_CONFIRMADA}</code>
                </div>
            </div>
            <div class="col-lg-1 col-md-12">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-plus-circle me-1"></i>
                    Agregar
                </button>
            </div>
        </form>

        <!-- Buscador y Filtro -->
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="form-control" id="buscadorRespuestas" placeholder="Buscar respuestas...">
                </div>
            </div>
            <div class="col-md-6">
                <form method="get" class="w-100">
                    <input type="hidden" name="tab" value="respuestas">
                    <div class="input-group">
                        <label class="input-group-text" for="filtroTipoMensaje"><i class="bi bi-filter me-2"></i>Filtrar por Tipo:</label>
                        <select class="form-select" id="filtroTipoMensaje" onchange="this.form.submit()" name="filtro_tipo_mensaje_id">
                            <option value="">Todos los tipos</option>
                            <?php foreach ($tipos_mensaje as $tipo): ?>
                                <option value="<?= $tipo['id'] ?>" <?= (isset($_GET['filtro_tipo_mensaje_id']) && $_GET['filtro_tipo_mensaje_id'] == $tipo['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tipo['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover" id="tablaRespuestas">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Contenido</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mensajes as $msg): ?>
                        <tr class="<?= !empty($msg['activo']) ? '' : 'table-secondary opacity-75' ?>">
                            <td><span class="badge bg-secondary"><?= $msg['id'] ?></span></td>
                            <td><?= htmlspecialchars($msg['titulo'] ?: 'Sin título') ?></td>
                            <td>
                                <div class="text-truncate" style="max-width: 300px;" title=<?= '"' . htmlspecialchars($msg['contenido']) . '"' ?> >
                                    <?= htmlspecialchars(substr($msg['contenido'], 0, 100)) ?>
                                    <?= strlen($msg['contenido']) > 100 ? '...' : '' ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($msg['nombre'] ?: 'Sin tipo') ?></td>
                            <td>
                                <?php if (!empty($msg['activo'])): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-pause-circle me-1"></i>Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditarMensaje"
                                            data-id="<?= $msg['id'] ?>"
                                            data-titulo="<?= htmlspecialchars($msg['titulo']) ?>"
                                            data-contenido="<?= htmlspecialchars($msg['contenido']) ?>"
                                            data-tipo_mensaje_id="<?= htmlspecialchars($msg['tipo_mensaje_id']) ?>"
                                            onclick="cargarDatosEditar(this)"
                                            title="Editar mensaje" data-bs-tooltip="true">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEliminarMensajeUnico"
                                            data-id="<?= $msg['id'] ?>"
                                            onclick="prepararModalEliminarMensaje(this)"
                                            title="Eliminar mensaje" data-bs-tooltip="true">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <?php if ($msg['activo']): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="accion_mensaje" value="desactivar">
                                            <input type="hidden" name="id_mensaje" value="<?= $msg['id'] ?>">
                                            <button type="submit" class="btn btn-outline-warning" title="Desactivar mensaje" data-bs-tooltip="true">
                                                <i class="bi bi-eye-slash"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="accion_mensaje" value="activar">
                                            <input type="hidden" name="id_mensaje" value="<?= $msg['id'] ?>">
                                            <button type="submit" class="btn btn-outline-success" title="Activar mensaje" data-bs-tooltip="true">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal para editar mensaje -->
<div class="modal fade" id="modalEditarMensaje" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>
                    Editar Mensaje
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" id="formEditarMensaje">
                <div class="modal-body">
                    <input type="hidden" name="accion_mensaje" value="editar">
                    <input type="hidden" name="id_mensaje" id="edit_id_mensaje">
                    <div class="mb-3">
                        <label for="edit_titulo_mensaje" class="form-label">
                            <i class="bi bi-type me-1"></i>
                            Título:
                        </label>
                        <input type="text" class="form-control" id="edit_titulo_mensaje" 
                               name="titulo_mensaje" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_tipo_mensaje" class="form-label">
                            <i class="bi bi-tag me-1"></i>
                            Tipo de Mensaje:
                        </label>
                        <select class="form-select" id="edit_tipo_mensaje" name="tipo_mensaje_id" required>
                            <?php foreach ($tipos_mensaje as $tipo): ?>
                                <option value="<?= $tipo['id'] ?>"><?= htmlspecialchars($tipo['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_contenido_mensaje" class="form-label">
                            <i class="bi bi-file-text me-1"></i>
                            Contenido:
                        </label>
                        <textarea class="form-control" id="edit_contenido_mensaje" 
                                  name="contenido_mensaje" rows="10" required></textarea>
                        <div class="form-text">
                            <strong>Variables disponibles:</strong> 
                            <code>{FECHA}</code>, <code>{CARRERA}</code>, <code>{EMAIL_COORDINADOR}</code>, 
                            <code>{REQUISITOS}</code>, <code>{COSTO}</code>, <code>{UNIVERSIDAD}</code>, 
                            <code>{LISTADO_TITULOS}</code>, <code>{FECHA_MATERIAS}</code>, <code>{FECHA_CONFIRMADA}</code>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal único de confirmación para eliminar mensaje automático (estático, fuera de cualquier formulario) -->
<div class="modal fade" id="modalEliminarMensajeUnico" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Confirmar eliminación
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                ¿Estás seguro de que deseas eliminar el mensaje <strong id="eliminarMensajeTitulo"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>
                    Cancelar
                </button>
                <form method="post" class="d-inline" id="formEliminarMensaje">
                    <input type="hidden" name="accion_mensaje" value="eliminar">
                    <input type="hidden" name="id_mensaje" id="eliminarMensajeIdInput">
                    <button type="submit" class="btn btn-danger" id="btnConfirmarEliminarMensaje" tabindex="0">
                        <i class="bi bi-trash me-1"></i>
                        Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
function cargarDatosEditar(button) {
    // Obtener los datos del botón
    const id = button.getAttribute('data-id');
    const titulo = button.getAttribute('data-titulo');
    const contenido = button.getAttribute('data-contenido');
    const tipoMensajeId = button.getAttribute('data-tipo_mensaje_id');
    
    // Llenar los campos del modal
    document.getElementById('edit_id_mensaje').value = id;
    document.getElementById('edit_titulo_mensaje').value = titulo;
    document.getElementById('edit_contenido_mensaje').value = contenido;
    document.getElementById('edit_tipo_mensaje').value = tipoMensajeId;
}

function previewResponse() {
    const consulta = document.getElementById('consulta_preview').value;
    if (!consulta.trim()) {
        alert('Por favor, ingresa una consulta para previsualizar.');
        return;
    }
    
    // Simular la respuesta del bot
    const previewContent = document.getElementById('previewContent');
    const previewResult = document.getElementById('previewResult');
    
    // Aquí puedes agregar la lógica real de tu bot
    previewContent.innerHTML = `<strong>Consulta:</strong> ${consulta}<br><br><strong>Respuesta:</strong> Esta es una respuesta de ejemplo para la consulta ingresada.`;
    previewResult.style.display = 'block';
}

// Prevenir envío de formulario si no hay cambios
document.getElementById('formEditarMensaje').addEventListener('submit', function(e) {
    const titulo = document.getElementById('edit_titulo_mensaje').value.trim();
    const contenido = document.getElementById('edit_contenido_mensaje').value.trim();
    
    if (!titulo || !contenido) {
        e.preventDefault();
        alert('Por favor, completa todos los campos requeridos.');
        return false;
    }
});

// Buscador para respuestas
document.getElementById('buscadorRespuestas').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const table = document.getElementById('tablaRespuestas');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;
        
        for (let j = 0; j < cells.length; j++) {
            const cellText = cells[j].textContent.toLowerCase();
            if (cellText.includes(searchTerm)) {
                found = true;
                break;
            }
        }
        
        row.style.display = found ? '' : 'none';
    }
});

function prepararModalEliminarMensaje(button) {
    var id = button.getAttribute('data-id');
    var titulo = button.closest('tr').querySelector('td:nth-child(2)').textContent.trim();
    document.getElementById('eliminarMensajeIdInput').value = id;
    document.getElementById('eliminarMensajeTitulo').textContent = titulo;
}

// Mostrar alertas de éxito/error si existen en la URL
window.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const msg = params.get('msg');
    if (msg) {
        let tipo = 'info', texto = '';
        if (msg === 'ok') { tipo = 'success'; texto = '¡Cambios guardados con éxito!'; }
        else if (msg === 'error') { tipo = 'danger'; texto = 'Ocurrió un error al guardar los cambios.'; }
        else { tipo = 'info'; texto = msg; }
        const alerta = document.createElement('div');
        alerta.className = `alert alert-${tipo} alert-dismissible fade show mt-3`;
        alerta.role = 'alert';
        alerta.innerHTML = `<i class='bi bi-info-circle me-2'></i>${texto}<button type='button' class='btn-close' data-bs-dismiss='alert'></button>`;
        document.querySelector('.card-body').prepend(alerta);
    }

    // Inicializar tooltips de Bootstrap (usamos data-bs-tooltip para no interferir con modales)
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-tooltip="true"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script> 