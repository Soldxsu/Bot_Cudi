<?php
// Incluir el archivo de conexión a la base de datos
require_once 'conexion.php';

// Cargar mensajes para el selector
$mensajes = [];
$query = "SELECT id, titulo FROM mensajes WHERE activo = 1 ORDER BY titulo";
$result = mysqli_query($conn, $query);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $mensajes[] = $row;
    }
}

// Cargar palabras clave existentes
$palabras_clave = [];
$query = "SELECT pc.*, m.titulo as mensaje_titulo 
          FROM palabras_clave pc 
          JOIN mensajes m ON pc.mensaje_id = m.id 
          ORDER BY pc.mensaje_id, pc.prioridad, pc.palabra";
$result = mysqli_query($conn, $query);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $palabras_clave[] = $row;
    }
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-keyboard me-2"></i>
            Gestión de Palabras Clave
        </h5>
    </div>
    <div class="card-body">
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>
            <strong>Sistema de Palabras Clave Mejorado:</strong><br>
            • <strong>Palabras Absolutas:</strong> Actúan como categorías principales (ej: "inscripciones", "equivalencias")<br>
            • <strong>Palabras Secundarias:</strong> Refinan la búsqueda dentro de una categoría (ej: "alimentos", "cerradas")<br>
            • <strong>Prioridad:</strong> Determina el orden de búsqueda (1 = más alta, 2 = más baja)
        </div>

        <!-- Formulario para agregar/editar palabras clave -->
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_palabra_clave" value="agregar">
            <div class="col-lg-3 col-md-6">
                <label for="mensaje_id" class="form-label">
                    <i class="bi bi-chat-dots me-1"></i>
                    Mensaje:
                </label>
                <select class="form-select" id="mensaje_id" name="mensaje_id" required>
                    <option value="">Seleccione un mensaje</option>
                    <?php foreach ($mensajes as $mensaje): ?>
                        <option value="<?= $mensaje['id'] ?>">
                            <?= htmlspecialchars($mensaje['titulo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="palabra" class="form-label">
                    <i class="bi bi-key me-1"></i>
                    Palabra Clave:
                </label>
                <input type="text" class="form-control" id="palabra" name="palabra" placeholder="Ej: inscripciones, alimentos" required>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="es_absoluta" class="form-label">
                    <i class="bi bi-star me-1"></i>
                    Tipo:
                </label>
                <select class="form-select" id="es_absoluta" name="es_absoluta" required>
                    <option value="1">Absoluta</option>
                    <option value="0">Secundaria</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="prioridad" class="form-label">
                    <i class="bi bi-sort-numeric-up me-1"></i>
                    Prioridad:
                </label>
                <select class="form-select" id="prioridad" name="prioridad" required>
                    <option value="1">Alta (1)</option>
                    <option value="2">Media (2)</option>
                    <option value="3">Baja (3)</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-12">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-plus-circle me-1"></i>
                    Agregar
                </button>
            </div>
        </form>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h4><?= count($palabras_clave) ?></h4>
                        <p class="mb-0">Total Palabras Clave</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <h4><?= count(array_filter($palabras_clave, function($pc) { return $pc['es_absoluta']; })) ?></h4>
                        <p class="mb-0">Palabras Absolutas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h4><?= count(array_filter($palabras_clave, function($pc) { return !$pc['es_absoluta']; })) ?></h4>
                        <p class="mb-0">Palabras Secundarias</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= count(array_filter($palabras_clave, function($pc) { return $pc['activo']; })) ?></h4>
                        <p class="mb-0">Palabras Activas</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros de búsqueda -->
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="buscadorPalabrasClave" 
                           placeholder="Buscar palabras clave..." onkeyup="filtrarPalabrasClave()">
                </div>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="filtroTipo" onchange="filtrarPalabrasClave()">
                    <option value="">Todos los tipos</option>
                    <option value="absoluta">Absolutas</option>
                    <option value="secundaria">Secundarias</option>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="filtroEstado" onchange="filtrarPalabrasClave()">
                    <option value="">Todos los estados</option>
                    <option value="activa">Activas</option>
                    <option value="inactiva">Inactivas</option>
                </select>
            </div>
        </div>

        <!-- Tabla de palabras clave -->
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="tablaPalabrasClave">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Mensaje</th>
                        <th>Palabra Clave</th>
                        <th>Tipo</th>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($palabras_clave as $pc): ?>
                        <tr>
                            <td><?= $pc['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($pc['mensaje_titulo']) ?></strong>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?= htmlspecialchars($pc['palabra']) ?></span>
                            </td>
                            <td>
                                <?php if ($pc['es_absoluta']): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-star-fill me-1"></i>Absoluta
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-info">
                                        <i class="bi bi-star me-1"></i>Secundaria
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?= $pc['prioridad'] ?></span>
                            </td>
                            <td>
                                <?php if ($pc['activo']): ?>
                                    <span class="badge bg-success">Activa</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactiva</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            onclick="editarPalabraClave(<?= $pc['id'] ?>, '<?= htmlspecialchars($pc['palabra']) ?>', <?= $pc['es_absoluta'] ?>, <?= $pc['prioridad'] ?>, <?= $pc['mensaje_id'] ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ($pc['activo']): ?>
                                        <button type="button" class="btn btn-outline-secondary" 
                                                onclick="cambiarEstadoPalabraClave(<?= $pc['id'] ?>, 0)"
                                                title="Desactivar palabra clave">
                                            <i class="bi bi-pause-fill"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-outline-success" 
                                                onclick="cambiarEstadoPalabraClave(<?= $pc['id'] ?>, 1)"
                                                title="Activar palabra clave">
                                            <i class="bi bi-play-fill"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-outline-danger" 
                                            onclick="eliminarPalabraClave(<?= $pc['id'] ?>)" 
                                            title="Eliminar palabra clave">
                                        <i class="bi bi-trash"></i>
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

<!-- Modal para editar palabra clave -->
<div class="modal fade" id="editarPalabraClaveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Palabra Clave</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="accion_palabra_clave" value="editar">
                    <input type="hidden" name="palabra_clave_id" id="edit_palabra_clave_id">
                    <div class="mb-3">
                        <label for="edit_mensaje_id" class="form-label">Mensaje:</label>
                        <select class="form-select" id="edit_mensaje_id" name="mensaje_id" required>
                            <?php foreach ($mensajes as $mensaje): ?>
                                <option value="<?= $mensaje['id'] ?>">
                                    <?= htmlspecialchars($mensaje['titulo']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_palabra" class="form-label">Palabra Clave:</label>
                        <input type="text" class="form-control" id="edit_palabra" name="palabra" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_es_absoluta" class="form-label">Tipo:</label>
                        <select class="form-select" id="edit_es_absoluta" name="es_absoluta" required>
                            <option value="1">Absoluta</option>
                            <option value="0">Secundaria</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_prioridad" class="form-label">Prioridad:</label>
                        <select class="form-select" id="edit_prioridad" name="prioridad" required>
                            <option value="1">Alta (1)</option>
                            <option value="2">Media (2)</option>
                            <option value="3">Baja (3)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editarPalabraClave(id, palabra, esAbsoluta, prioridad, mensajeId) {
    document.getElementById('edit_palabra_clave_id').value = id;
    document.getElementById('edit_palabra').value = palabra;
    document.getElementById('edit_es_absoluta').value = esAbsoluta;
    document.getElementById('edit_prioridad').value = prioridad;
    document.getElementById('edit_mensaje_id').value = mensajeId;
    
    new bootstrap.Modal(document.getElementById('editarPalabraClaveModal')).show();
}

function cambiarEstadoPalabraClave(id, estado) {
    console.log('Cambiando estado de palabra clave ID:', id, 'a estado:', estado);
    
    // Crear modal de confirmación con Bootstrap
    const accion = estado == 1 ? 'activar' : 'desactivar';
    const modalHtml = `
        <div class="modal fade" id="confirmarCambioEstadoModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmar Cambio de Estado</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>¿Está seguro de ${accion} esta palabra clave?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="confirmarCambioEstado(${id}, ${estado})" data-bs-dismiss="modal">Confirmar</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remover modal existente si existe
    const existingModal = document.getElementById('confirmarCambioEstadoModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Agregar modal al body
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('confirmarCambioEstadoModal'));
    modal.show();
}

function confirmarCambioEstado(id, estado) {
    console.log('Usuario confirmó cambio de estado ID:', id, 'a estado:', estado);
    const form = document.createElement('form');
    form.method = 'post';
    form.innerHTML = `
        <input type="hidden" name="accion_palabra_clave" value="cambiar_estado">
        <input type="hidden" name="palabra_clave_id" value="${id}">
        <input type="hidden" name="nuevo_estado" value="${estado}">
    `;
    document.body.appendChild(form);
    console.log('Enviando formulario de cambio de estado...');
    form.submit();
}

function eliminarPalabraClave(id) {
    console.log('Intentando eliminar palabra clave ID:', id);
    
    // Crear modal de confirmación con Bootstrap
    const modalHtml = `
        <div class="modal fade" id="confirmarEliminarModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirmar Eliminación</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>¿Está seguro de eliminar esta palabra clave?</p>
                        <p class="text-danger"><strong>Esta acción no se puede deshacer.</strong></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-danger" onclick="confirmarEliminacion(${id})" data-bs-dismiss="modal">Eliminar</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remover modal existente si existe
    const existingModal = document.getElementById('confirmarEliminarModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Agregar modal al body
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('confirmarEliminarModal'));
    modal.show();
}

function confirmarEliminacion(id) {
    console.log('Usuario confirmó eliminación de ID:', id);
    const form = document.createElement('form');
    form.method = 'post';
    form.innerHTML = `
        <input type="hidden" name="accion_palabra_clave" value="eliminar">
        <input type="hidden" name="palabra_clave_id" value="${id}">
    `;
    document.body.appendChild(form);
    console.log('Enviando formulario...');
    form.submit();
}

// Función de búsqueda y filtrado
function filtrarPalabrasClave() {
    const searchTerm = document.getElementById('buscadorPalabrasClave').value.toLowerCase();
    const filtroTipo = document.getElementById('filtroTipo').value;
    const filtroEstado = document.getElementById('filtroEstado').value;
    const table = document.getElementById('tablaPalabrasClave');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let mostrar = true;
        
        // Filtro de búsqueda por texto
        if (searchTerm) {
            let encontrado = false;
            for (let j = 0; j < cells.length; j++) {
                const cellText = cells[j].textContent.toLowerCase();
                if (cellText.includes(searchTerm)) {
                    encontrado = true;
                    break;
                }
            }
            if (!encontrado) mostrar = false;
        }
        
        // Filtro por tipo
        if (filtroTipo && mostrar) {
            const tipoCell = cells[3]; // Columna "Tipo"
            const tipoText = tipoCell.textContent.toLowerCase();
            if (filtroTipo === 'absoluta' && !tipoText.includes('absoluta')) {
                mostrar = false;
            } else if (filtroTipo === 'secundaria' && !tipoText.includes('secundaria')) {
                mostrar = false;
            }
        }
        
        // Filtro por estado
        if (filtroEstado && mostrar) {
            const estadoCell = cells[5]; // Columna "Estado"
            const estadoText = estadoCell.textContent.toLowerCase();
            if (filtroEstado === 'activa' && !estadoText.includes('activa')) {
                mostrar = false;
            } else if (filtroEstado === 'inactiva' && !estadoText.includes('inactiva')) {
                mostrar = false;
            }
        }
        
        row.style.display = mostrar ? '' : 'none';
    }
}

// Event listener para búsqueda en tiempo real
document.getElementById('buscadorPalabrasClave').addEventListener('keyup', filtrarPalabrasClave);
</script> 