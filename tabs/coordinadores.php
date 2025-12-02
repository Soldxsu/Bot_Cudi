<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-people me-2"></i>
            Gestión de Coordinadores
        </h5>
    </div>
    <div class="card-body">
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_coordinador" value="agregar">
            <div class="col-md-2">
                <label for="clave_coordinador" class="form-label">Clave:</label>
                <input type="text" class="form-control" id="clave_coordinador" name="clave_coordinador" placeholder="Ej: enfermeria" required>
            </div>
            <div class="col-md-3">
                <label for="email_coordinador" class="form-label">Email:</label>
                <input type="email" class="form-control" id="email_coordinador" name="email_coordinador" placeholder="coordinador@universidad.edu.ar" required>
            </div>
            <div class="col-md-2">
                <label for="universidad_coordinador" class="form-label">Universidad:</label>
                <select class="form-select" id="universidad_coordinador" name="universidad_coordinador" required>
                    <option value="">Seleccionar universidad...</option>
                    <?php foreach ($universidades as $uni): ?>
                        <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="carrera_coordinador" class="form-label">Carrera:</label>
                <select class="form-select" id="carrera_coordinador" name="carrera_coordinador" required>
                    <option value="">Seleccionar carrera...</option>
                    <?php foreach ($carreras as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-plus-circle me-1"></i>
                    Agregar
                </button>
            </div>
        </form>

        <!-- Buscador -->
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" class="form-control" id="buscadorCoordinadores" placeholder="Buscar coordinadores...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped" id="tablaCoordinadores">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Clave</th>
                        <th>Email</th>
                        <th>Universidad</th>
                        <th>Carrera</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coordinadores as $coord): ?>
                        <tr>
                            <td><?= $coord['id'] ?></td>
                            <td><code><?= htmlspecialchars($coord['clave']) ?></code></td>
                            <td><?= htmlspecialchars($coord['email']) ?></td>
                            <td><?= htmlspecialchars($coord['universidad']) ?></td>
                            <td><?= htmlspecialchars($coord['carrera']) ?></td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditarCoord"
                                            data-id="<?= $coord['id'] ?>"
                                            data-clave="<?= htmlspecialchars($coord['clave']) ?>"
                                            data-email="<?= htmlspecialchars($coord['email']) ?>"
                                            data-universidad="<?= $coord['universidad_id'] ?>"
                                            data-carrera="<?= $coord['carrera_id'] ?>"
                                            onclick="cargarDatosCoord(this)"
                                            title="Editar coordinador" data-bs-tooltip="true">
                                        <i class="bi bi-pencil"></i>
                                        Editar
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEliminarCoordUnico"
                                            data-id="<?= $coord['id'] ?>"
                                            data-clave="<?= htmlspecialchars($coord['clave']) ?>"
                                            onclick="prepararModalEliminarCoord(this)"
                                            title="Eliminar coordinador" data-bs-tooltip="true">
                                        <i class="bi bi-trash"></i>
                                        Eliminar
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

<!-- Modal para editar coordinador -->
<div class="modal fade" id="modalEditarCoord" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>
                    Editar Coordinador
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" id="formEditarCoord">
                <div class="modal-body">
                    <input type="hidden" name="accion_coordinador" value="editar">
                    <input type="hidden" name="coordinador_id" id="edit_coord_id">
                    
                    <div class="mb-3">
                        <label for="edit_clave_coordinador" class="form-label">
                            <i class="bi bi-key me-1"></i>
                            Clave:
                        </label>
                        <input type="text" class="form-control" id="edit_clave_coordinador" name="clave_coordinador" placeholder="Ej: enfermeria" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_email_coordinador" class="form-label">
                            <i class="bi bi-envelope me-1"></i>
                            Email:
                        </label>
                        <input type="email" class="form-control" id="edit_email_coordinador" name="email_coordinador" placeholder="coordinador@universidad.edu.ar" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_universidad_coordinador" class="form-label">
                            <i class="bi bi-building me-1"></i>
                            Universidad:
                        </label>
                        <select class="form-select" id="edit_universidad_coordinador" name="universidad_coordinador" required>
                            <option value="">Seleccionar universidad...</option>
                            <?php foreach ($universidades as $uni): ?>
                                <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_carrera_coordinador" class="form-label">
                            <i class="bi bi-mortarboard me-1"></i>
                            Carrera:
                        </label>
                        <select class="form-select" id="edit_carrera_coordinador" name="carrera_coordinador" required>
                            <option value="">Seleccionar carrera...</option>
                            <?php foreach ($carreras as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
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

<!-- Modal único de confirmación para eliminar coordinador (estático, fuera de cualquier formulario) -->
<div class="modal fade" id="modalEliminarCoordUnico" tabindex="-1">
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
                ¿Estás seguro de que deseas eliminar el coordinador <strong id="eliminarCoordClave"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>
                    Cancelar
                </button>
                <form method="post" class="d-inline" id="formEliminarCoord">
                    <input type="hidden" name="accion_coordinador" value="eliminar">
                    <input type="hidden" name="coordinador_eliminar" id="eliminarCoordIdInput">
                    <button type="submit" class="btn btn-danger" id="btnConfirmarEliminarCoord" tabindex="0">
                        <i class="bi bi-trash me-1"></i>
                        Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
function cargarDatosCoord(button) {
    const id = button.getAttribute('data-id');
    const clave = button.getAttribute('data-clave');
    const email = button.getAttribute('data-email');
    const universidad = button.getAttribute('data-universidad');
    const carrera = button.getAttribute('data-carrera');
    
    document.getElementById('edit_coord_id').value = id;
    document.getElementById('edit_clave_coordinador').value = clave;
    document.getElementById('edit_email_coordinador').value = email;
    document.getElementById('edit_universidad_coordinador').value = universidad;
    document.getElementById('edit_carrera_coordinador').value = carrera;
}

function prepararModalEliminarCoord(button) {
    var clave = button.getAttribute('data-clave');
    var id = button.getAttribute('data-id');
    document.getElementById('eliminarCoordIdInput').value = id;
    document.getElementById('eliminarCoordClave').textContent = clave;
}

// Buscador para coordinadores
document.getElementById('buscadorCoordinadores').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const table = document.getElementById('tablaCoordinadores');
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

// Inicializar tooltips si Bootstrap está cargado
if (window.bootstrap && typeof bootstrap.Tooltip === 'function') {
    document.querySelectorAll('[data-bs-tooltip="true"]').forEach(function(el){
        new bootstrap.Tooltip(el);
    });
}
</script>