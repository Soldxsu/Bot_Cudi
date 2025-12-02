<?php
// Incluir el archivo de conexión a la base de datos
$root_path = dirname(__DIR__);
require_once $root_path . '/conexion.php';

// Procesar acciones de revisión
$mensaje = '';
$tipo_mensaje = '';

if (isset($_POST['accion_revision'])) {
    $correo_id = (int)$_POST['correo_id'];
    
    switch ($_POST['accion_revision']) {
        case 'aprobar':
            $respuesta = $_POST['respuesta_personalizada'] ?? '';
            $comentario = $_POST['comentario_admin'] ?? '';
            
            // Actualizar estado
            $sql = "UPDATE correos_pendientes_revision SET 
                    estado = 'aprobado', 
                    revisado_por = ?, 
                    fecha_revision = NOW(), 
                    comentario_admin = ?,
                    respuesta_enviada = ?
                    WHERE id = ?";
            
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sssi', $_SESSION['admin'], $comentario, $respuesta, $correo_id);
            
            if (mysqli_stmt_execute($stmt)) {
                // Si hay respuesta personalizada, enviarla
                if (!empty($respuesta)) {
                    try {
                        $root_path = dirname(__DIR__);
                        include_once $root_path . '/CudiBot.php';
                        $keywords = [];
                        include($root_path . '/config.php');
                        $bot = new CudiBot($keywords);
                        
                        // Obtener información del correo
                        $correo_sql = "SELECT destinatario, asunto FROM correos_pendientes_revision WHERE id = ?";
                        $correo_stmt = mysqli_prepare($conn, $correo_sql);
                        mysqli_stmt_bind_param($correo_stmt, 'i', $correo_id);
                        mysqli_stmt_execute($correo_stmt);
                        $correo_result = mysqli_stmt_get_result($correo_stmt);
                        $correo = mysqli_fetch_assoc($correo_result);
                        
                        // Enviar respuesta personalizada
                        $bot->sendResponse($correo['destinatario'], $correo['asunto'], $respuesta);
                        
                        // Actualizar estado a respondido
                        mysqli_query($conn, "UPDATE correos_pendientes_revision SET estado = 'respondido' WHERE id = $correo_id");
                        
                        $mensaje = "✅ Correo aprobado y respuesta enviada exitosamente";
                    } catch (Exception $e) {
                        $mensaje = "⚠️ Correo aprobado pero error enviando respuesta: " . $e->getMessage();
                    }
                } else {
                    $mensaje = "✅ Correo aprobado (sin respuesta)";
                }
                $tipo_mensaje = 'success';
            } else {
                $mensaje = "❌ Error aprobando correo";
                $tipo_mensaje = 'danger';
            }
            break;
            
        case 'rechazar':
            $comentario = $_POST['comentario_admin'] ?? '';
            
            $sql = "UPDATE correos_pendientes_revision SET 
                    estado = 'rechazado', 
                    revisado_por = ?, 
                    fecha_revision = NOW(), 
                    comentario_admin = ?
                    WHERE id = ?";
            
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'ssi', $_SESSION['admin'], $comentario, $correo_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $mensaje = "✅ Correo rechazado correctamente";
                $tipo_mensaje = 'warning';
            } else {
                $mensaje = "❌ Error rechazando correo";
                $tipo_mensaje = 'danger';
            }
            break;
    }
}

// Parámetros de paginación
$por_pagina = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina - 1) * $por_pagina;

// Filtros
$filtro_estado = isset($_GET['filtro_estado']) ? $_GET['filtro_estado'] : '';
$filtro_razon = isset($_GET['filtro_razon']) ? $_GET['filtro_razon'] : '';

// Construir consulta con filtros
$where_conditions = [];
$params = [];

if (!empty($filtro_estado)) {
    $where_conditions[] = "estado = ?";
    $params[] = $filtro_estado;
}

if (!empty($filtro_razon)) {
    $where_conditions[] = "razon_rechazo = ?";
    $params[] = $filtro_razon;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Consulta para contar total de registros
$count_sql = "SELECT COUNT(*) as total FROM correos_pendientes_revision $where_clause";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$total_result = mysqli_stmt_get_result($stmt);
$total_registros = mysqli_fetch_assoc($total_result)['total'];
$total_paginas = ceil($total_registros / $por_pagina);

// Consulta principal
$sql = "SELECT * FROM correos_pendientes_revision $where_clause ORDER BY fecha_recepcion DESC LIMIT $offset, $por_pagina";
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$correos = [];
while ($row = mysqli_fetch_assoc($result)) {
    $correos[] = $row;
}

// Estadísticas
$stats_sql = "SELECT 
    COUNT(*) as total_correos,
    COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
    COUNT(CASE WHEN estado = 'aprobado' THEN 1 END) as aprobados,
    COUNT(CASE WHEN estado = 'rechazado' THEN 1 END) as rechazados,
    COUNT(CASE WHEN estado = 'respondido' THEN 1 END) as respondidos,
    COUNT(CASE WHEN razon_rechazo = 'sin_palabras_clave' THEN 1 END) as sin_palabras_clave,
    COUNT(CASE WHEN razon_rechazo = 'baja_coherencia' THEN 1 END) as baja_coherencia,
    COUNT(CASE WHEN razon_rechazo = 'spam' THEN 1 END) as spam
FROM correos_pendientes_revision";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-shield-check me-2"></i>
            Revisión de Correos Pendientes
        </h5>
    </div>
    <div class="card-body">
        <?php if ($mensaje): ?>
            <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['total_correos']) ?></h4>
                        <p class="mb-0">Total</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['pendientes']) ?></h4>
                        <p class="mb-0">Pendientes</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['aprobados']) ?></h4>
                        <p class="mb-0">Aprobados</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['rechazados']) ?></h4>
                        <p class="mb-0">Rechazados</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['respondidos']) ?></h4>
                        <p class="mb-0">Respondidos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-secondary text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['spam']) ?></h4>
                        <p class="mb-0">Spam</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-funnel me-2"></i>
                    Filtros
                </h6>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
                    <input type="hidden" name="tab" value="revision_correos">
                    <div class="col-md-4">
                        <label for="filtro_estado" class="form-label">Estado:</label>
                        <select class="form-select" id="filtro_estado" name="filtro_estado">
                            <option value="">Todos</option>
                            <option value="pendiente" <?= $filtro_estado === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                            <option value="aprobado" <?= $filtro_estado === 'aprobado' ? 'selected' : '' ?>>Aprobado</option>
                            <option value="rechazado" <?= $filtro_estado === 'rechazado' ? 'selected' : '' ?>>Rechazado</option>
                            <option value="respondido" <?= $filtro_estado === 'respondido' ? 'selected' : '' ?>>Respondido</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="filtro_razon" class="form-label">Razón:</label>
                        <select class="form-select" id="filtro_razon" name="filtro_razon">
                            <option value="">Todas</option>
                            <option value="sin_palabras_clave" <?= $filtro_razon === 'sin_palabras_clave' ? 'selected' : '' ?>>Sin Palabras Clave</option>
                            <option value="baja_coherencia" <?= $filtro_razon === 'baja_coherencia' ? 'selected' : '' ?>>Baja Coherencia</option>
                            <option value="spam" <?= $filtro_razon === 'spam' ? 'selected' : '' ?>>Spam</option>
                            <option value="otro" <?= $filtro_razon === 'otro' ? 'selected' : '' ?>>Otro</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i>Filtrar
                            </button>
                            <a href="?tab=revision_correos" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise me-1"></i>Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de correos -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Destinatario</th>
                        <th>Asunto</th>
                        <th>Mensaje</th>
                        <th>Palabras Clave</th>
                        <th>Coherencia</th>
                        <th>Razón</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($correos as $correo): ?>
                        <tr>
                            <td><?= $correo['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($correo['destinatario']) ?></strong>
                                <?php if ($correo['ip_origen']): ?>
                                    <br><small class="text-muted">IP: <?= htmlspecialchars($correo['ip_origen']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($correo['asunto']) ?>">
                                    <?= htmlspecialchars($correo['asunto']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($correo['mensaje_original']) ?>">
                                    <?= htmlspecialchars(substr($correo['mensaje_original'], 0, 100)) ?>
                                    <?= strlen($correo['mensaje_original']) > 100 ? '...' : '' ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($correo['palabras_clave_encontradas']): ?>
                                    <div class="text-truncate" style="max-width: 120px;" title="<?= htmlspecialchars($correo['palabras_clave_encontradas']) ?>">
                                        <?= htmlspecialchars($correo['palabras_clave_encontradas']) ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $coherencia = $correo['puntuacion_coherencia'];
                                $coherencia_class = $coherencia >= 0.7 ? 'success' : ($coherencia >= 0.4 ? 'warning' : 'danger');
                                ?>
                                <span class="badge bg-<?= $coherencia_class ?>">
                                    <?= number_format($coherencia, 2) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $razon_text = [
                                    'sin_palabras_clave' => 'Sin Palabras Clave',
                                    'baja_coherencia' => 'Baja Coherencia',
                                    'spam' => 'Spam',
                                    'otro' => 'Otro'
                                ];
                                $razon_class = [
                                    'sin_palabras_clave' => 'warning',
                                    'baja_coherencia' => 'danger',
                                    'spam' => 'secondary',
                                    'otro' => 'info'
                                ];
                                ?>
                                <span class="badge bg-<?= $razon_class[$correo['razon_rechazo']] ?>">
                                    <?= $razon_text[$correo['razon_rechazo']] ?>
                                </span>
                            </td>
                            <td>
                                <div><?= date('d/m/Y', strtotime($correo['fecha_recepcion'])) ?></div>
                                <small class="text-muted"><?= date('H:i:s', strtotime($correo['fecha_recepcion'])) ?></small>
                            </td>
                            <td>
                                <?php
                                $estado_class = [
                                    'pendiente' => 'warning',
                                    'aprobado' => 'success',
                                    'rechazado' => 'danger',
                                    'respondido' => 'info'
                                ];
                                $estado_text = [
                                    'pendiente' => 'Pendiente',
                                    'aprobado' => 'Aprobado',
                                    'rechazado' => 'Rechazado',
                                    'respondido' => 'Respondido'
                                ];
                                ?>
                                <span class="badge bg-<?= $estado_class[$correo['estado']] ?>">
                                    <?= $estado_text[$correo['estado']] ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($correo['estado'] === 'pendiente'): ?>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-success" 
                                                onclick="aprobarCorreo(<?= $correo['id'] ?>, '<?= htmlspecialchars($correo['destinatario']) ?>', '<?= htmlspecialchars($correo['asunto']) ?>')">
                                            <i class="bi bi-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" 
                                                onclick="rechazarCorreo(<?= $correo['id'] ?>)">
                                            <i class="bi bi-x"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-info" 
                                                onclick="verDetalleCorreo(<?= $correo['id'] ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-info btn-sm" 
                                            onclick="verDetalleCorreo(<?= $correo['id'] ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginación de correos pendientes">
                <ul class="pagination justify-content-center">
                    <?php if ($pagina > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?tab=revision_correos&pagina=<?= $pagina - 1 ?><?= !empty($filtro_estado) ? '&filtro_estado=' . urlencode($filtro_estado) : '' ?><?= !empty($filtro_razon) ? '&filtro_razon=' . urlencode($filtro_razon) : '' ?>">
                                Anterior
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                        <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                            <a class="page-link" href="?tab=revision_correos&pagina=<?= $i ?><?= !empty($filtro_estado) ? '&filtro_estado=' . urlencode($filtro_estado) : '' ?><?= !empty($filtro_razon) ? '&filtro_razon=' . urlencode($filtro_razon) : '' ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_paginas): ?>
                        <li class="page-item">
                            <a class="page-link" href="?tab=revision_correos&pagina=<?= $pagina + 1 ?><?= !empty($filtro_estado) ? '&filtro_estado=' . urlencode($filtro_estado) : '' ?><?= !empty($filtro_razon) ? '&filtro_razon=' . urlencode($filtro_razon) : '' ?>">
                                Siguiente
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <div class="text-center text-muted mt-3">
            Mostrando <?= $offset + 1 ?> a <?= min($offset + $por_pagina, $total_registros) ?> de <?= number_format($total_registros) ?> correos
        </div>
    </div>
</div>

<!-- Modal para aprobar correo -->
<div class="modal fade" id="aprobarCorreoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="bi bi-check-circle me-2"></i>
                    Aprobar Correo
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="accion_revision" value="aprobar">
                    <input type="hidden" name="correo_id" id="correo_id_aprobar">
                    
                    <div class="mb-3">
                        <label class="form-label">Destinatario:</label>
                        <input type="text" class="form-control" id="destinatario_aprobar" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Asunto:</label>
                        <input type="text" class="form-control" id="asunto_aprobar" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label for="respuesta_personalizada" class="form-label">Respuesta Personalizada (opcional):</label>
                        <textarea class="form-control" id="respuesta_personalizada" name="respuesta_personalizada" rows="5" 
                                  placeholder="Escribe una respuesta personalizada o déjalo vacío para aprobar sin enviar respuesta..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="comentario_admin" class="form-label">Comentario Administrativo:</label>
                        <textarea class="form-control" id="comentario_admin" name="comentario_admin" rows="3" 
                                  placeholder="Comentario interno sobre la aprobación..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>
                        Aprobar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para rechazar correo -->
<div class="modal fade" id="rechazarCorreoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="bi bi-x-circle me-2"></i>
                    Rechazar Correo
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="accion_revision" value="rechazar">
                    <input type="hidden" name="correo_id" id="correo_id_rechazar">
                    
                    <div class="mb-3">
                        <label for="comentario_admin_rechazar" class="form-label">Comentario Administrativo:</label>
                        <textarea class="form-control" id="comentario_admin_rechazar" name="comentario_admin" rows="3" 
                                  placeholder="Razón del rechazo..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle me-1"></i>
                        Rechazar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para ver detalle del correo -->
<div class="modal fade" id="detalleCorreoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalle del Correo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detalleCorreoContent">
                <!-- Contenido se carga dinámicamente -->
            </div>
        </div>
    </div>
</div>

<script>
function aprobarCorreo(id, destinatario, asunto) {
    document.getElementById('correo_id_aprobar').value = id;
    document.getElementById('destinatario_aprobar').value = destinatario;
    document.getElementById('asunto_aprobar').value = asunto;
    new bootstrap.Modal(document.getElementById('aprobarCorreoModal')).show();
}

function rechazarCorreo(id) {
    document.getElementById('correo_id_rechazar').value = id;
    new bootstrap.Modal(document.getElementById('rechazarCorreoModal')).show();
}

function verDetalleCorreo(id) {
    // Aquí se cargaría el detalle del correo via AJAX
    document.getElementById('detalleCorreoContent').innerHTML = `
        <div class="text-center">
            <i class="bi bi-hourglass-split fs-1 text-muted"></i>
            <p class="mt-3">Cargando detalles del correo ID: ${id}...</p>
        </div>
    `;
    new bootstrap.Modal(document.getElementById('detalleCorreoModal')).show();
}
</script> 