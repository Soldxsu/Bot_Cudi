<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-building me-2"></i>
            Gestión de Universidades
        </h5>
    </div>
    <div class="card-body">
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_universidad" value="agregar">
            <div class="col-md-8">
                <label for="nueva_universidad" class="form-label">Nueva universidad:</label>
                <input type="text" class="form-control" id="nueva_universidad" name="nueva_universidad" placeholder="Ej: Universidad de Buenos Aires" required>
            </div>
            <div class="col-md-2">
                <label for="estado_universidad" class="form-label">Estado:</label>
                <select class="form-select" id="estado_universidad" name="estado_universidad" required>
                    <option value="activa">Activa</option>
                    <option value="inactiva">Inactiva</option>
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
                    <input type="text" class="form-control" id="buscadorUniversidades" placeholder="Buscar universidades...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped" id="tablaUniversidades">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Estado</th>
                        <th>Carreras Asociadas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($universidades as $universidad): ?>
                        <tr>
                            <td><?= $universidad['id'] ?></td>
                            <td><?= htmlspecialchars($universidad['nombre']) ?></td>
                            <td>
                                <?php 
                                $estado = isset($universidad['estado']) ? $universidad['estado'] : 'activa';
                                $badge_class = $estado == 'activa' ? 'bg-success' : 'bg-secondary';
                                ?>
                                <span class="badge <?= $badge_class ?>">
                                    <?= ucfirst($estado) ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                $carreras_count = 0;
                                foreach ($carreras as $carrera) {
                                    if ($carrera['universidad_id'] == $universidad['id']) {
                                        $carreras_count++;
                                    }
                                }
                                echo $carreras_count . ' carrera' . ($carreras_count != 1 ? 's' : '');
                                ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditarUniversidad"
                                            data-id="<?= $universidad['id'] ?>"
                                            data-nombre="<?= htmlspecialchars($universidad['nombre']) ?>"
                                            data-estado="<?= htmlspecialchars(isset($universidad['estado']) ? $universidad['estado'] : 'activa') ?>"
                                            onclick="cargarDatosUniversidad(this)"
                                            title="Editar universidad">
                                        <i class="bi bi-pencil"></i>
                                        Editar
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEliminarUniversidadUnico"
                                            data-id="<?= $universidad['id'] ?>"
                                            data-nombre="<?= htmlspecialchars($universidad['nombre']) ?>"
                                            data-carreras="<?= $carreras_count ?>"
                                            onclick="prepararModalEliminarUniversidad(this)"
                                            title="Eliminar universidad">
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

<!-- Modal para editar universidad -->
<div class="modal fade" id="modalEditarUniversidad" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>
                    Editar Universidad
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" id="formEditarUniversidad">
                <div class="modal-body">
                    <input type="hidden" name="accion_universidad" value="editar">
                    <input type="hidden" name="universidad_id" id="edit_universidad_id">
                    
                    <div class="mb-3">
                        <label for="edit_nombre_universidad" class="form-label">
                            <i class="bi bi-building me-1"></i>
                            Nombre de la universidad:
                        </label>
                        <input type="text" class="form-control" id="edit_nombre_universidad" 
                               name="nombre_universidad" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_estado_universidad" class="form-label">
                            <i class="bi bi-toggle-on me-1"></i>
                            Estado:
                        </label>
                        <select class="form-select" id="edit_estado_universidad" name="estado_universidad" required>
                            <option value="activa">Activa</option>
                            <option value="inactiva">Inactiva</option>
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

<!-- Modal único de confirmación para eliminar universidad (estático, fuera de cualquier formulario) -->
<div class="modal fade" id="modalEliminarUniversidadUnico" tabindex="-1">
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
                <div id="alertaCarrerasAsociadas" style="display:none;"></div>
                ¿Estás seguro de que deseas eliminar la universidad <strong id="eliminarUniversidadNombre"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>
                    Cancelar
                </button>
                <form method="post" class="d-inline" id="formEliminarUniversidad">
                    <input type="hidden" name="accion_universidad" value="eliminar">
                    <input type="hidden" name="universidad_eliminar" id="eliminarUniversidadId">
                    <button type="submit" class="btn btn-danger" id="btnConfirmarEliminarUniversidad" tabindex="0">
                        <i class="bi bi-trash me-1"></i>
                        Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
function cargarDatosUniversidad(button) {
    const id = button.getAttribute('data-id');
    const nombre = button.getAttribute('data-nombre');
    const estado = button.getAttribute('data-estado');
    
    document.getElementById('edit_universidad_id').value = id;
    document.getElementById('edit_nombre_universidad').value = nombre;
    document.getElementById('edit_estado_universidad').value = estado;
}

function prepararModalEliminarUniversidad(button) {
    var id = button.getAttribute('data-id');
    var nombre = button.getAttribute('data-nombre');
    var carreras = parseInt(button.getAttribute('data-carreras'));
    document.getElementById('eliminarUniversidadId').value = id;
    document.getElementById('eliminarUniversidadNombre').textContent = nombre;
    var alerta = document.getElementById('alertaCarrerasAsociadas');
    if (carreras > 0) {
        alerta.style.display = '';
        alerta.className = 'alert alert-warning';
        alerta.innerHTML = '<i class="bi bi-exclamation-triangle me-2"></i><strong>Advertencia:</strong> Esta universidad tiene ' + carreras + ' carrera' + (carreras != 1 ? 's' : '') + ' asociada' + (carreras != 1 ? 's' : '') + '. Al eliminarla, también se eliminarán todas las carreras asociadas.';
    } else {
        alerta.style.display = 'none';
        alerta.innerHTML = '';
    }
}

// Buscador para universidades
document.getElementById('buscadorUniversidades').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const table = document.getElementById('tablaUniversidades');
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