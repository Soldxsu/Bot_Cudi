<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-calendar-event me-2"></i>
            Gestión de Inicio de Clases
        </h5>
    </div>
    <div class="card-body">
        <!-- Formulario para agregar/editar inicio de clases -->
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_inicio_clases" value="agregar">
            <div class="col-lg-4 col-md-6">
                <label for="carrera_id_clases" class="form-label">
                    <i class="bi bi-mortarboard me-1"></i>
                    Carrera:
                </label>
                <select class="form-select" id="carrera_id_clases" name="carrera_id" required>
                    <option value="">Seleccione una carrera</option>
                    <?php foreach ($carreras as $carrera): ?>
                        <option value="<?= $carrera['id'] ?>"><?= htmlspecialchars($carrera['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="fecha_confirmada" class="form-label">
                    <i class="bi bi-calendar-check me-1"></i>
                    Fecha Confirmada:
                </label>
                <input type="date" class="form-control" id="fecha_confirmada" name="fecha_confirmada">
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="fecha_materias" class="form-label">
                    <i class="bi bi-calendar me-1"></i>
                    Fecha Materias:
                </label>
                <input type="date" class="form-control" id="fecha_materias" name="fecha_materias">
            </div>
            <div class="col-lg-2 col-md-12 d-flex align-items-end">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="confirmada" name="confirmada" value="1">
                    <label class="form-check-label" for="confirmada">Confirmada</label>
                </div>
            </div>
            <div class="col-lg-2 col-md-12">
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-plus-circle me-1"></i>
                    Agregar
                </button>
            </div>
        </form>

        <!-- Tabla de inicio de clases -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Carrera</th>
                        <th>Fecha Confirmada</th>
                        <th>Fecha Materias</th>
                        <th>Confirmada</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Lógica para obtener datos de inicio_clases desde la base de datos
                    // Asumiendo que $conn está disponible de admin_panel.php
                    $inicio_clases_data = [];
                    $query_inicio_clases = "SELECT ic.*, c.nombre AS carrera_nombre FROM inicio_clases ic JOIN carreras c ON ic.carrera_id = c.id ORDER BY ic.id ASC";
                    $result_inicio_clases = mysqli_query($conn, $query_inicio_clases);
                    if ($result_inicio_clases) {
                        while ($row = mysqli_fetch_assoc($result_inicio_clases)) {
                            $inicio_clases_data[] = $row;
                        }
                    }
                    ?>
                    <?php foreach ($inicio_clases_data as $clase): ?>
                        <tr>
                            <td><?= $clase['id'] ?></td>
                            <td><?= htmlspecialchars($clase['carrera_nombre']) ?></td>
                            <td><?= $clase['fecha_confirmada'] ?: 'N/A' ?></td>
                            <td><?= $clase['fecha_materias'] ?: 'N/A' ?></td>
                            <td>
                                <?php if ($clase['confirmada']): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Sí</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> No</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditarInicioClases"
                                            data-id="<?= $clase['id'] ?>"
                                            data-carrera_id="<?= $clase['carrera_id'] ?>"
                                            data-fecha_confirmada="<?= $clase['fecha_confirmada'] ?>"
                                            data-fecha_materias="<?= $clase['fecha_materias'] ?>"
                                            data-confirmada="<?= $clase['confirmada'] ?>"
                                            onclick="cargarDatosEditarInicioClases(this)"
                                            title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="accion_inicio_clases" value="eliminar">
                                        <input type="hidden" name="id_inicio_clases" value="<?= $clase['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Eliminar"
                                                onclick="return confirm('¿Estás seguro de que deseas eliminar este registro de inicio de clases?');">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal para editar Inicio de Clases -->
<div class="modal fade" id="modalEditarInicioClases" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>
                    Editar Inicio de Clases
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" id="formEditarInicioClases">
                <div class="modal-body">
                    <input type="hidden" name="accion_inicio_clases" value="editar">
                    <input type="hidden" name="id_inicio_clases" id="edit_id_inicio_clases">
                    <div class="mb-3">
                        <label for="edit_carrera_id_clases" class="form-label">
                            <i class="bi bi-mortarboard me-1"></i>
                            Carrera:
                        </label>
                        <select class="form-select" id="edit_carrera_id_clases" name="carrera_id" required>
                            <option value="">Seleccione una carrera</option>
                            <?php foreach ($carreras as $carrera): ?>
                                <option value="<?= $carrera['id'] ?>"><?= htmlspecialchars($carrera['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_fecha_confirmada" class="form-label">
                            <i class="bi bi-calendar-check me-1"></i>
                            Fecha Confirmada:
                        </label>
                        <input type="date" class="form-control" id="edit_fecha_confirmada" name="fecha_confirmada">
                    </div>
                    <div class="mb-3">
                        <label for="edit_fecha_materias" class="form-label">
                            <i class="bi bi-calendar me-1"></i>
                            Fecha Materias:
                        </label>
                        <input type="date" class="form-control" id="edit_fecha_materias" name="fecha_materias">
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="edit_confirmada" name="confirmada" value="1">
                            <label class="form-check-label" for="edit_confirmada">Confirmada</label>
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

<script>
function cargarDatosEditarInicioClases(button) {
    const id = button.getAttribute('data-id');
    const carrera_id = button.getAttribute('data-carrera_id');
    const fecha_confirmada = button.getAttribute('data-fecha_confirmada');
    const fecha_materias = button.getAttribute('data-fecha_materias');
    const confirmada = button.getAttribute('data-confirmada');

    document.getElementById('edit_id_inicio_clases').value = id;
    document.getElementById('edit_carrera_id_clases').value = carrera_id;
    document.getElementById('edit_fecha_confirmada').value = fecha_confirmada;
    document.getElementById('edit_fecha_materias').value = fecha_materias;
    document.getElementById('edit_confirmada').checked = (confirmada === '1');
}
</script> 