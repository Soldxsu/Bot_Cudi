<?php
// Incluir el archivo de conexión a la base de datos
require_once 'conexion.php';

// Parámetros de paginación
$por_pagina = 20;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina - 1) * $por_pagina;

// Filtros
$filtro_destinatario = isset($_GET['filtro_destinatario']) ? trim($_GET['filtro_destinatario']) : '';
$filtro_estado = isset($_GET['filtro_estado']) ? $_GET['filtro_estado'] : '';
$filtro_fecha_desde = isset($_GET['filtro_fecha_desde']) ? $_GET['filtro_fecha_desde'] : '';
$filtro_fecha_hasta = isset($_GET['filtro_fecha_hasta']) ? $_GET['filtro_fecha_hasta'] : '';

// Construir consulta con filtros
$where_conditions = [];
$params = [];

if (!empty($filtro_destinatario)) {
    $where_conditions[] = "hc.destinatario LIKE ?";
    $params[] = "%$filtro_destinatario%";
}

if (!empty($filtro_estado)) {
    $where_conditions[] = "hc.estado = ?";
    $params[] = $filtro_estado;
}

if (!empty($filtro_fecha_desde)) {
    $where_conditions[] = "DATE(hc.fecha_envio) >= ?";
    $params[] = $filtro_fecha_desde;
}

if (!empty($filtro_fecha_hasta)) {
    $where_conditions[] = "DATE(hc.fecha_envio) <= ?";
    $params[] = $filtro_fecha_hasta;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Consulta para contar total de registros
$count_sql = "SELECT COUNT(*) as total FROM historial_correos hc $where_clause";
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
$sql = "SELECT hc.*, m.titulo as mensaje_titulo 
        FROM historial_correos hc 
        LEFT JOIN mensajes m ON hc.mensaje_id = m.id 
        $where_clause 
        ORDER BY hc.fecha_envio DESC 
        LIMIT $offset, $por_pagina";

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
    COUNT(CASE WHEN estado = 'enviado' THEN 1 END) as enviados,
    COUNT(CASE WHEN estado = 'error' THEN 1 END) as errores,
    COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
    COUNT(DISTINCT destinatario) as destinatarios_unicos,
    COUNT(DISTINCT DATE(fecha_envio)) as dias_activos
FROM historial_correos";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-envelope-history me-2"></i>
            Historial de Correos Enviados
        </h5>
    </div>
    <div class="card-body">
        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['total_correos']) ?></h4>
                        <p class="mb-0">Total Correos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['enviados']) ?></h4>
                        <p class="mb-0">Enviados</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['errores']) ?></h4>
                        <p class="mb-0">Errores</p>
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
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['destinatarios_unicos']) ?></h4>
                        <p class="mb-0">Destinatarios</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-secondary text-white">
                    <div class="card-body text-center">
                        <h4><?= number_format($stats['dias_activos']) ?></h4>
                        <p class="mb-0">Días Activos</p>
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
                    <input type="hidden" name="tab" value="historial_correos">
                    <div class="col-md-3">
                        <label for="filtro_destinatario" class="form-label">Destinatario:</label>
                        <input type="text" class="form-control" id="filtro_destinatario" name="filtro_destinatario" 
                               value="<?= htmlspecialchars($filtro_destinatario) ?>" placeholder="Buscar por email...">
                    </div>
                    <div class="col-md-2">
                        <label for="filtro_estado" class="form-label">Estado:</label>
                        <select class="form-select" id="filtro_estado" name="filtro_estado">
                            <option value="">Todos</option>
                            <option value="enviado" <?= $filtro_estado === 'enviado' ? 'selected' : '' ?>>Enviado</option>
                            <option value="error" <?= $filtro_estado === 'error' ? 'selected' : '' ?>>Error</option>
                            <option value="pendiente" <?= $filtro_estado === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filtro_fecha_desde" class="form-label">Desde:</label>
                        <input type="date" class="form-control" id="filtro_fecha_desde" name="filtro_fecha_desde" 
                               value="<?= htmlspecialchars($filtro_fecha_desde) ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="filtro_fecha_hasta" class="form-label">Hasta:</label>
                        <input type="date" class="form-control" id="filtro_fecha_hasta" name="filtro_fecha_hasta" 
                               value="<?= htmlspecialchars($filtro_fecha_hasta) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i>Filtrar
                            </button>
                            <a href="?tab=historial_correos" class="btn btn-secondary">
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
                                <div class="text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($correo['asunto']) ?>">
                                    <?= htmlspecialchars($correo['asunto']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 300px;" title="<?= htmlspecialchars($correo['mensaje']) ?>">
                                    <?= htmlspecialchars(substr($correo['mensaje'], 0, 100)) ?>
                                    <?= strlen($correo['mensaje']) > 100 ? '...' : '' ?>
                                </div>
                                <?php if ($correo['mensaje_titulo']): ?>
                                    <br><small class="text-info">
                                        <i class="bi bi-chat-dots me-1"></i>
                                        <?= htmlspecialchars($correo['mensaje_titulo']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($correo['palabras_clave_encontradas']): ?>
                                    <div class="text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($correo['palabras_clave_encontradas']) ?>">
                                        <?= htmlspecialchars($correo['palabras_clave_encontradas']) ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= date('d/m/Y', strtotime($correo['fecha_envio'])) ?></div>
                                <small class="text-muted"><?= date('H:i:s', strtotime($correo['fecha_envio'])) ?></small>
                            </td>
                            <td>
                                <?php
                                $estado_class = [
                                    'enviado' => 'bg-success',
                                    'error' => 'bg-danger',
                                    'pendiente' => 'bg-warning'
                                ];
                                $estado_text = [
                                    'enviado' => 'Enviado',
                                    'error' => 'Error',
                                    'pendiente' => 'Pendiente'
                                ];
                                ?>
                                <span class="badge <?= $estado_class[$correo['estado']] ?>">
                                    <?= $estado_text[$correo['estado']] ?>
                                </span>
                                <?php if ($correo['error_mensaje']): ?>
                                    <br><small class="text-danger"><?= htmlspecialchars(substr($correo['error_mensaje'], 0, 50)) ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary" 
                                            onclick="verDetalleCorreo(<?= $correo['id'] ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-info" 
                                            onclick="reenviarCorreo(<?= $correo['id'] ?>)">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" 
                                            onclick="eliminarCorreo(<?= $correo['id'] ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginación de correos">
                <ul class="pagination justify-content-center">
                    <?php if ($pagina > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?tab=historial_correos&pagina=<?= $pagina - 1 ?><?= !empty($filtro_destinatario) ? '&filtro_destinatario=' . urlencode($filtro_destinatario) : '' ?><?= !empty($filtro_estado) ? '&filtro_estado=' . urlencode($filtro_estado) : '' ?><?= !empty($filtro_fecha_desde) ? '&filtro_fecha_desde=' . urlencode($filtro_fecha_desde) : '' ?><?= !empty($filtro_fecha_hasta) ? '&filtro_fecha_hasta=' . urlencode($filtro_fecha_hasta) : '' ?>">
                                Anterior
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                        <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                            <a class="page-link" href="?tab=historial_correos&pagina=<?= $i ?><?= !empty($filtro_destinatario) ? '&filtro_destinatario=' . urlencode($filtro_destinatario) : '' ?><?= !empty($filtro_estado) ? '&filtro_estado=' . urlencode($filtro_estado) : '' ?><?= !empty($filtro_fecha_desde) ? '&filtro_fecha_desde=' . urlencode($filtro_fecha_desde) : '' ?><?= !empty($filtro_fecha_hasta) ? '&filtro_fecha_hasta=' . urlencode($filtro_fecha_hasta) : '' ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $total_paginas): ?>
                        <li class="page-item">
                            <a class="page-link" href="?tab=historial_correos&pagina=<?= $pagina + 1 ?><?= !empty($filtro_destinatario) ? '&filtro_destinatario=' . urlencode($filtro_destinatario) : '' ?><?= !empty($filtro_estado) ? '&filtro_estado=' . urlencode($filtro_estado) : '' ?><?= !empty($filtro_fecha_desde) ? '&filtro_fecha_desde=' . urlencode($filtro_fecha_desde) : '' ?><?= !empty($filtro_fecha_hasta) ? '&filtro_fecha_hasta=' . urlencode($filtro_fecha_hasta) : '' ?>">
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
function verDetalleCorreo(id) {
    // Mostrar mensaje de carga
    document.getElementById('detalleCorreoContent').innerHTML = `
        <div class="text-center">
            <i class="bi bi-hourglass-split fs-1 text-muted"></i>
            <p class="mt-3">Cargando detalles del correo ID: ${id}...</p>
        </div>
    `;
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('detalleCorreoModal'));
    modal.show();
    
    // Hacer petición AJAX para obtener detalles
    fetch(`get_correo_detalle.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const correo = data.correo;
                document.getElementById('detalleCorreoContent').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="bi bi-envelope me-2"></i>Información del Correo</h6>
                            <table class="table table-sm">
                                <tr><td><strong>ID:</strong></td><td>${correo.id}</td></tr>
                                <tr><td><strong>Destinatario:</strong></td><td>${correo.destinatario}</td></tr>
                                <tr><td><strong>Asunto:</strong></td><td>${correo.asunto}</td></tr>
                                <tr><td><strong>Fecha:</strong></td><td>${correo.fecha_envio}</td></tr>
                                <tr><td><strong>Estado:</strong></td><td>
                                    <span class="badge ${correo.estado === 'enviado' ? 'bg-success' : correo.estado === 'error' ? 'bg-danger' : 'bg-warning'}">
                                        ${correo.estado}
                                    </span>
                                </td></tr>
                                <tr><td><strong>IP Origen:</strong></td><td>${correo.ip_origen || 'N/A'}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="bi bi-chat-text me-2"></i>Información del Mensaje</h6>
                            <table class="table table-sm">
                                <tr><td><strong>Mensaje ID:</strong></td><td>${correo.mensaje_id || 'N/A'}</td></tr>
                                <tr><td><strong>Título:</strong></td><td>${correo.mensaje_titulo || 'N/A'}</td></tr>
                                <tr><td><strong>Palabras Clave:</strong></td><td>${correo.palabras_clave_encontradas || 'N/A'}</td></tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <h6><i class="bi bi-envelope-open me-2"></i>Mensaje Enviado</h6>
                            <div class="bg-light p-3 rounded" style="max-height: 200px; overflow-y: auto;">
                                <pre style="white-space: pre-wrap; font-size: 0.9em;">${correo.mensaje_enviado || 'No disponible'}</pre>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="bi bi-envelope me-2"></i>Mensaje Recibido</h6>
                            <div class="bg-light p-3 rounded" style="max-height: 200px; overflow-y: auto;">
                                <pre style="white-space: pre-wrap; font-size: 0.9em;">${correo.mensaje_recibido || 'No disponible'}</pre>
                            </div>
                        </div>
                    </div>
                    
                    ${correo.error_mensaje ? `
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Error</h6>
                            <div class="bg-danger bg-opacity-10 p-3 rounded">
                                <pre style="white-space: pre-wrap; font-size: 0.9em;">${correo.error_mensaje}</pre>
                            </div>
                        </div>
                    </div>
                    ` : ''}
                    
                    ${correo.user_agent ? `
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6><i class="bi bi-info-circle me-2"></i>User Agent</h6>
                            <div class="bg-light p-2 rounded">
                                <small class="text-muted">${correo.user_agent}</small>
                            </div>
                        </div>
                    </div>
                    ` : ''}
                `;
            } else {
                document.getElementById('detalleCorreoContent').innerHTML = `
                    <div class="text-center text-danger">
                        <i class="bi bi-exclamation-triangle fs-1"></i>
                        <p class="mt-3">Error: ${data.error}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            document.getElementById('detalleCorreoContent').innerHTML = `
                <div class="text-center text-danger">
                    <i class="bi bi-exclamation-triangle fs-1"></i>
                    <p class="mt-3">Error al cargar los detalles: ${error.message}</p>
                </div>
            `;
        });
}

function reenviarCorreo(id) {
    if (confirm('¿Está seguro de que desea reenviar este correo?')) {
        // Aquí se implementaría la lógica de reenvío
        alert('Función de reenvío en desarrollo...');
    }
}

function eliminarCorreo(id) {
    if (confirm('¿Está seguro de que desea eliminar este registro de correo? Esta acción no se puede deshacer.')) {
        // Aquí se implementaría la lógica de eliminación
        alert('Función de eliminación en desarrollo...');
    }
}
</script> 