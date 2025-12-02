<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-mortarboard me-2"></i>
            Gestión de Carreras
        </h5>
    </div>
    <div class="card-body">
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_carrera" value="agregar">
            <div class="col-md-5">
                <label for="nueva_carrera" class="form-label">Nueva carrera:</label>
                <input type="text" class="form-control" id="nueva_carrera" name="nueva_carrera" placeholder="Ej: Enfermería Universitaria" required>
            </div>
            <div class="col-md-5">
                <label for="universidad_carrera" class="form-label">Universidad:</label>
                <select class="form-select" id="universidad_carrera" name="universidad_carrera" required>
                    <option value="">Seleccionar universidad...</option>
                    <?php foreach ($universidades as $uni): ?>
                        <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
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
                    <input type="text" class="form-control" id="buscadorCarreras" placeholder="Buscar carreras...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped" id="tablaCarreras">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Universidad</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($carreras as $carrera): ?>
                        <tr>
                            <td><?= $carrera['id'] ?></td>
                            <td><?= htmlspecialchars($carrera['nombre']) ?></td>
                            <td>
                                <?php 
                                foreach ($universidades as $uni) {
                                    if ($uni['id'] == $carrera['universidad_id']) {
                                        echo htmlspecialchars($uni['nombre']);
                                        break;
                                    }
                                }
                                ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditarCarrera"
                                            data-id="<?= $carrera['id'] ?>"
                                            data-nombre="<?= htmlspecialchars($carrera['nombre']) ?>"
                                            data-universidad="<?= $carrera['universidad_id'] ?>"
                                            onclick="cargarDatosCarrera(this)"
                                            title="Editar carrera">
                                        <i class="bi bi-pencil"></i>
                                        Editar
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEliminarCarreraUnico"
                                            data-id="<?= $carrera['id'] ?>"
                                            data-nombre="<?= htmlspecialchars($carrera['nombre']) ?>"
                                            onclick="prepararModalEliminarCarrera(this)"
                                            title="Eliminar carrera">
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

<!-- Modal para editar carrera -->
<div class="modal fade" id="modalEditarCarrera" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>
                    Editar Carrera
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" id="formEditarCarrera">
                <div class="modal-body">
                    <input type="hidden" name="accion_carrera" value="editar">
                    <input type="hidden" name="carrera_id" id="edit_carrera_id">
                    
                    <div class="mb-3">
                        <label for="edit_nombre_carrera" class="form-label">
                            <i class="bi bi-mortarboard me-1"></i>
                            Nombre de la carrera:
                        </label>
                        <input type="text" class="form-control" id="edit_nombre_carrera" 
                               name="nombre_carrera" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_universidad_carrera" class="form-label">
                            <i class="bi bi-building me-1"></i>
                            Universidad:
                        </label>
                        <select class="form-select" id="edit_universidad_carrera" name="universidad_carrera" required>
                            <option value="">Seleccionar universidad...</option>
                            <?php foreach ($universidades as $uni): ?>
                                <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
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

<!-- Modal único de confirmación para eliminar carrera (estático, fuera de cualquier formulario) -->
<div class="modal fade" id="modalEliminarCarreraUnico" tabindex="-1">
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
                ¿Estás seguro de que deseas eliminar la carrera <strong id="eliminarCarreraNombre"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>
                    Cancelar
                </button>
                <form method="post" class="d-inline" id="formEliminarCarrera">
                    <input type="hidden" name="accion_carrera" value="eliminar">
                    <input type="hidden" name="carrera_eliminar" id="eliminarCarreraId">
                    <button type="submit" class="btn btn-danger" id="btnConfirmarEliminarCarrera" tabindex="0">
                        <i class="bi bi-trash me-1"></i>
                        Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
function cargarDatosCarrera(button) {
    const id = button.getAttribute('data-id');
    const nombre = button.getAttribute('data-nombre');
    const universidad = button.getAttribute('data-universidad');
    
    document.getElementById('edit_carrera_id').value = id;
    document.getElementById('edit_nombre_carrera').value = nombre;
    document.getElementById('edit_universidad_carrera').value = universidad;
}

function prepararModalEliminarCarrera(button) {
    var id = button.getAttribute('data-id');
    var nombre = button.getAttribute('data-nombre');
    document.getElementById('eliminarCarreraId').value = id;
    document.getElementById('eliminarCarreraNombre').textContent = nombre;
}

// Buscador para carreras
document.getElementById('buscadorCarreras').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const table = document.getElementById('tablaCarreras');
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
</script> 