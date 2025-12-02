<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-person-check me-2"></i>
            Gestión de Cursos de ingreso
        </h5>
    </div>
    <div class="card-body">
        <!-- Formulario para agregar/editar cursos de ingreso -->
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_preadmisiones" value="agregar">
            <div class="col-lg-4 col-md-6">
                <label for="universidad_id_preadmision" class="form-label">
                    <i class="bi bi-building me-1"></i>
                    Universidad:
                </label>
                <select class="form-select" id="universidad_id_preadmision" name="universidad_id" required>
                    <option value="">Seleccione una universidad</option>
                    <?php foreach ($universidades as $uni): ?>
                        <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-4 col-md-6">
                <label for="nombre_preadmision" class="form-label">
                    <i class="bi bi-file-text me-1"></i>
                    Nombre del curso de ingreso:
                </label>
                <input type="text" class="form-control" id="nombre_preadmision" name="nombre" placeholder="Ej: Ciclo Básico Común (CBC)" required>
            </div>
            <div class="col-lg-2 col-md-6">
                <label for="estado_preadmision" class="form-label">
                    <i class="bi bi-toggle-on me-1"></i>
                    Estado:
                </label>
                <select class="form-select" id="estado_preadmision" name="estado" required>
                    <option value="abierta">Abierta</option>
                    <option value="cerrada">Cerrada</option>
                </select>
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="fecha_inicio_preadmision" class="form-label">
                    <i class="bi bi-calendar-check me-1"></i>
                    Fecha Inicio:
                </label>
                <input type="date" class="form-control" id="fecha_inicio_preadmision" name="fecha_inicio" required>
            </div>
            <div class="col-lg-3 col-md-6">
                <label for="fecha_fin_preadmision" class="form-label">
                    <i class="bi bi-calendar-x me-1"></i>
                    Fecha Fin:
                </label>
                <input type="date" class="form-control" id="fecha_fin_preadmision" name="fecha_fin" required>
            </div>
            <div class="col-lg-2 col-md-12">
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-plus-circle me-1"></i>
                    Agregar
                </button>
            </div>
        </form>

        <!-- Tabla de cursos de ingreso -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Universidad</th>
                        <th>Nombre del curso</th>
                        <th>Estado</th>
                        <th>Fecha Inicio</th>
                        <th>Fecha Fin</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Lógica para obtener datos de preadmisiones desde la base de datos
                    // Asumiendo que $conn está disponible de admin_panel.php
                    $preadmisiones_data = [];
                    $query_preadmisiones = "SELECT p.*, u.nombre AS universidad_nombre FROM preadmisiones p JOIN universidades u ON p.universidad_id = u.id ORDER BY p.id ASC";
                    $result_preadmisiones = mysqli_query($conn, $query_preadmisiones);
                    if ($result_preadmisiones) {
                        while ($row = mysqli_fetch_assoc($result_preadmisiones)) {
                            $preadmisiones_data[] = $row;
                        }
                    }
                    ?>
                    <?php foreach ($preadmisiones_data as $pre): ?>
                        <tr>
                            <td><?= $pre['id'] ?></td>
                            <td><?= htmlspecialchars($pre['universidad_nombre']) ?></td>
                            <td><?= htmlspecialchars($pre['nombre']) ?></td>
                            <td>
                                <?php if ($pre['estado'] === 'abierta'): ?>
                                    <span class="badge bg-success">Abierta</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Cerrada</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $pre['fecha_inicio'] ?></td>
                            <td><?= $pre['fecha_fin'] ?></td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditarPreadmision"
                                            data-id="<?= $pre['id'] ?>"
                                            data-universidad_id="<?= $pre['universidad_id'] ?>"
                                            data-nombre="<?= htmlspecialchars($pre['nombre']) ?>"
                                            data-estado="<?= $pre['estado'] ?>"
                                            data-fecha_inicio="<?= $pre['fecha_inicio'] ?>"
                                            data-fecha_fin="<?= $pre['fecha_fin'] ?>"
                                            onclick="cargarDatosEditarPreadmision(this)"
                                            title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="accion_preadmisiones" value="eliminar">
                                        <input type="hidden" name="id_preadmisiones" value="<?= $pre['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Eliminar"
                                                onclick="return confirm('¿Estás seguro de que deseas eliminar este curso de ingreso?');">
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

<!-- Modal para editar curso de ingreso -->
<div class="modal fade" id="modalEditarPreadmision" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>
                    Editar curso de ingreso
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" id="formEditarPreadmision">
                <div class="modal-body">
                    <input type="hidden" name="accion_preadmisiones" value="editar">
                    <input type="hidden" name="id_preadmisiones" id="edit_id_preadmisiones">
                    <div class="mb-3">
                        <label for="edit_universidad_id_preadmision" class="form-label">
                            <i class="bi bi-building me-1"></i>
                            Universidad:
                        </label>
                        <select class="form-select" id="edit_universidad_id_preadmision" name="universidad_id" required>
                            <option value="">Seleccione una universidad</option>
                            <?php foreach ($universidades as $uni): ?>
                                <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_nombre_preadmision" class="form-label">
                            <i class="bi bi-file-text me-1"></i>
                            Nombre del curso de ingreso:
                        </label>
                        <input type="text" class="form-control" id="edit_nombre_preadmision" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_estado_preadmision" class="form-label">
                            <i class="bi bi-toggle-on me-1"></i>
                            Estado:
                        </label>
                        <select class="form-select" id="edit_estado_preadmision" name="estado" required>
                            <option value="abierta">Abierta</option>
                            <option value="cerrada">Cerrada</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_fecha_inicio_preadmision" class="form-label">
                            <i class="bi bi-calendar-check me-1"></i>
                            Fecha Inicio:
                        </label>
                        <input type="date" class="form-control" id="edit_fecha_inicio_preadmision" name="fecha_inicio" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_fecha_fin_preadmision" class="form-label">
                            <i class="bi bi-calendar-x me-1"></i>
                            Fecha Fin:
                        </label>
                        <input type="date" class="form-control" id="edit_fecha_fin_preadmision" name="fecha_fin" required>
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
function cargarDatosEditarPreadmision(button) {
    const id = button.getAttribute('data-id');
    const universidad_id = button.getAttribute('data-universidad_id');
    const nombre = button.getAttribute('data-nombre');
    const estado = button.getAttribute('data-estado');
    const fecha_inicio = button.getAttribute('data-fecha_inicio');
    const fecha_fin = button.getAttribute('data-fecha_fin');

    document.getElementById('edit_id_preadmisiones').value = id;
    document.getElementById('edit_universidad_id_preadmision').value = universidad_id;
    document.getElementById('edit_nombre_preadmision').value = nombre;
    document.getElementById('edit_estado_preadmision').value = estado;
    document.getElementById('edit_fecha_inicio_preadmision').value = fecha_inicio;
    document.getElementById('edit_fecha_fin_preadmision').value = fecha_fin;
}
</script> 