<?php
require_once 'conexion.php';
// Cargar mensajes activos para selector de "inscripciones abiertas"
$mensajes_activos = [];
$res_msgs = mysqli_query($conn, "SELECT id, titulo FROM mensajes WHERE activo = 1 ORDER BY titulo ASC");
while ($res_msgs && $rowm = mysqli_fetch_assoc($res_msgs)) { $mensajes_activos[] = $rowm; }
// Mensajes configurables
function getMensaje($titulo, $conn) {
    $titulo = mysqli_real_escape_string($conn, $titulo);
    $sql = "SELECT contenido FROM mensajes WHERE titulo = '$titulo' AND activo = 1 LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    return $row ? $row['contenido'] : '';
}
$mensaje_preinscripcion = getMensaje('PREINSCRIPCIONES', $conn);
$mensaje_reinscripcion = getMensaje('REINSCRIPCIONES', $conn);
$mensaje_recursar = getMensaje('RECURSAR CBC', $conn);
?>
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-file-earmark-text me-2"></i>
            Gestión de Inscripciones
        </h5>
    </div>
    <div class="card-body">
        <form method="post" class="row g-3 mb-4">
            <input type="hidden" name="accion_inscripcion" value="agregar">
            <div class="col-md-3">
                <label for="carrera_inscripcion" class="form-label">Carrera:</label>
                <select class="form-select" id="carrera_inscripcion" name="carrera_inscripcion" required>
                    <option value="">Seleccionar carrera...</option>
                    <?php foreach ($carreras as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="estado_inscripcion" class="form-label">Estado:</label>
                <select class="form-select" id="estado_inscripcion" name="estado_inscripcion" required>
                    <option value="abierta">Abierta</option>
                    <option value="cerrada">Cerrada</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="fecha_inicio" class="form-label">Fecha inicio:</label>
                <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio">
            </div>
            <div class="col-md-2">
                <label for="fecha_fin" class="form-label">Fecha fin:</label>
                <input type="date" class="form-control" id="fecha_fin" name="fecha_fin">
            </div>
            <div class="col-md-3">
                <label for="mensaje_abiertas_id" class="form-label">Mensaje (Inscripciones abiertas)</label>
                <select class="form-select" id="mensaje_abiertas_id" name="mensaje_abiertas_id">
                    <option value="">Sin asignar</option>
                    <?php foreach ($mensajes_activos as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['titulo'] ?: ('ID ' . $m['id'])) ?></option>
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
                    <input type="text" class="form-control" id="buscadorInscripciones" placeholder="Buscar inscripciones...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped" id="tablaInscripciones">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Carrera</th>
                        <th>Estado</th>
                        <th>Fechas</th>
                        <th>Mensaje abiertas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inscripciones as $insc): ?>
                        <tr>
                            <td><?= $insc['id'] ?></td>
                            <td><?= htmlspecialchars($insc['carrera']) ?></td>
                            <td>
                                <span class="badge <?= $insc['estado'] == 'abierta' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= ucfirst($insc['estado']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($insc['fecha_inicio'] && $insc['fecha_fin']): ?>
                                    <?= date('d-m-Y', strtotime($insc['fecha_inicio'])) ?> - <?= date('d-m-Y', strtotime($insc['fecha_fin'])) ?>
                                <?php else: ?>
                                    <span class="text-muted">No especificadas</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($insc['mensaje_abiertas_titulo'])): ?>
                                    <?= htmlspecialchars($insc['mensaje_abiertas_titulo']) ?>
                                <?php else: ?>
                                    <span class="text-muted">Sin asignar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#modalEditarInscripcion"
                                            data-id="<?= $insc['id'] ?>"
                                            data-carrera="<?= $insc['carrera_id'] ?>"
                                            data-estado="<?= htmlspecialchars($insc['estado']) ?>"
                                            data-fecha-inicio="<?= htmlspecialchars($insc['fecha_inicio'] ?? '') ?>"
                                            data-fecha-fin="<?= htmlspecialchars($insc['fecha_fin'] ?? '') ?>"
                                            data-mensaje-abiertas="<?= htmlspecialchars($insc['mensaje_abiertas_id'] ?? '') ?>"
                                            onclick="cargarDatosInscripcion(this)"
                                            title="Editar inscripción">
                                        <i class="bi bi-pencil"></i>
                                        Editar
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#modalEliminarInscripcionUnico"
                                            data-id="<?= $insc['id'] ?>"
                                            data-carrera="<?= htmlspecialchars($insc['carrera']) ?>"
                                            onclick="prepararModalEliminarInscripcion(this)"
                                            title="Eliminar inscripción">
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

<!-- Modal para editar inscripción -->
<div class="modal fade" id="modalEditarInscripcion" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>
                    Editar Inscripción
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" id="formEditarInscripcion">
                <div class="modal-body">
                    <input type="hidden" name="accion_inscripcion" value="editar">
                    <input type="hidden" name="inscripcion_id" id="edit_id_inscripcion">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_carrera_inscripcion" class="form-label">
                                    <i class="bi bi-mortarboard me-1"></i>
                                    Carrera:
                                </label>
                                <select class="form-select" id="edit_carrera_inscripcion" name="carrera_inscripcion" required>
                                    <option value="">Seleccionar carrera...</option>
                                    <?php foreach ($carreras as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_estado_inscripcion" class="form-label">
                                    <i class="bi bi-toggle-on me-1"></i>
                                    Estado:
                                </label>
                                <select class="form-select" id="edit_estado_inscripcion" name="estado_inscripcion" required>
                                    <option value="abierta">Abierta</option>
                                    <option value="cerrada">Cerrada</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_fecha_inicio" class="form-label">
                                    <i class="bi bi-calendar-event me-1"></i>
                                    Fecha inicio:
                                </label>
                                <input type="date" class="form-control" id="edit_fecha_inicio" name="fecha_inicio">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_fecha_fin" class="form-label">
                                    <i class="bi bi-calendar-x me-1"></i>
                                    Fecha fin:
                                </label>
                                <input type="date" class="form-control" id="edit_fecha_fin" name="fecha_fin">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="edit_mensaje_abiertas_id" class="form-label">
                                    <i class="bi bi-chat-text me-1"></i>
                                    Mensaje (Inscripciones abiertas)
                                </label>
                                <select class="form-select" id="edit_mensaje_abiertas_id" name="mensaje_abiertas_id">
                                    <option value="">Sin asignar</option>
                                    <?php foreach ($mensajes_activos as $m): ?>
                                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['titulo'] ?: ('ID ' . $m['id'])) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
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

<!-- Modal único de confirmación para eliminar inscripción (estático, fuera de cualquier formulario) -->
<div class="modal fade" id="modalEliminarInscripcionUnico" tabindex="-1">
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
                ¿Estás seguro de que deseas eliminar la inscripción de <strong id="eliminarInscripcionCarrera"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>
                    Cancelar
                </button>
                <form method="post" class="d-inline" id="formEliminarInscripcion">
                    <input type="hidden" name="accion_inscripcion" value="eliminar">
                    <input type="hidden" name="inscripcion_eliminar" id="eliminarInscripcionId">
                    <button type="submit" class="btn btn-danger" id="btnConfirmarEliminarInscripcion" tabindex="0">
                        <i class="bi bi-trash me-1"></i>
                        Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
function cargarDatosInscripcion(button) {
    const id = button.getAttribute('data-id');
    const carrera = button.getAttribute('data-carrera');
    const estado = button.getAttribute('data-estado');
    const fechaInicio = button.getAttribute('data-fecha-inicio');
    const fechaFin = button.getAttribute('data-fecha-fin');
    const mensajeAbiertas = button.getAttribute('data-mensaje-abiertas');
    
    document.getElementById('edit_id_inscripcion').value = id;
    document.getElementById('edit_carrera_inscripcion').value = carrera;
    document.getElementById('edit_estado_inscripcion').value = estado;
    document.getElementById('edit_fecha_inicio').value = fechaInicio;
    document.getElementById('edit_fecha_fin').value = fechaFin;
    const selMsgAbiertas = document.getElementById('edit_mensaje_abiertas_id');
    if (selMsgAbiertas) selMsgAbiertas.value = mensajeAbiertas || '';
}

function prepararModalEliminarInscripcion(button) {
    var id = button.getAttribute('data-id');
    var carrera = button.getAttribute('data-carrera');
    document.getElementById('eliminarInscripcionId').value = id;
    document.getElementById('eliminarInscripcionCarrera').textContent = carrera;
}

// Buscador para inscripciones
document.getElementById('buscadorInscripciones').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const table = document.getElementById('tablaInscripciones');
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

// Prevenir submit accidental por Enter en la tabla
const tabla = document.getElementById('tablaInscripciones');
if (tabla) {
    tabla.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });
}
</script> 