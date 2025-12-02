<?php
// Configurar zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

// Incluir el archivo de conexión a la base de datos
$root_path = dirname(__DIR__);
require_once $root_path . '/conexion.php';
require_once $root_path . '/auto_functions.php';

// Archivo para almacenar el estado del bot
$bot_status_file = 'bot_status.json';

// Archivo de configuración de automatización
$auto_config_file = 'auto_config.json';

// Función para obtener el estado actual del bot
function getBotStatus($status_file) {
    if (file_exists($status_file)) {
        $status = json_decode(file_get_contents($status_file), true);
        return $status ?: ['running' => false, 'started_at' => null, 'last_check' => null];
    }
    return ['running' => false, 'started_at' => null, 'last_check' => null];
}

// Función para actualizar el estado del bot
function updateBotStatus($status_file, $running, $started_at = null) {
    $status = [
        'running' => $running,
        'started_at' => $started_at ?: (getBotStatus($status_file)['started_at'] ?? null),
        'last_check' => date('Y-m-d H:i:s')
    ];
    file_put_contents($status_file, json_encode($status));
    return $status;
}

// Procesar acciones del bot
$mensaje = '';
$tipo_mensaje = '';

if (isset($_POST['accion_bot'])) {
    switch ($_POST['accion_bot']) {
        case 'iniciar':
            $status = updateBotStatus($bot_status_file, true, date('Y-m-d H:i:s'));
            $mensaje = "✅ Bot iniciado correctamente a las " . date('H:i:s');
            $tipo_mensaje = 'success';
            
            // Registrar en logs
            registrar_log('Bot iniciado', 'Usuario: ' . ($_SESSION['admin'] ?? 'admin'));
            break;
            
        case 'detener':
            $status = updateBotStatus($bot_status_file, false);
            $mensaje = "⏹️ Bot detenido correctamente a las " . date('H:i:s');
            $tipo_mensaje = 'warning';
            
            // Registrar en logs
            registrar_log('Bot detenido', 'Usuario: ' . ($_SESSION['admin'] ?? 'admin'));
            break;
            
        case 'procesar_ahora':
            // Procesar correos inmediatamente
            try {
                // Obtener la ruta del directorio raíz
                $root_path = dirname(__DIR__);
                include_once $root_path . '/CudiBot.php';
                $keywords = [];
                include($root_path . '/config.php');
                $bot = new CudiBot($keywords);
                $bot->processEmails();
                $mensaje = "🔄 Correos procesados correctamente a las " . date('H:i:s');
                $tipo_mensaje = 'success';
                
                // Registrar en logs
                registrar_log('Procesamiento manual', 'Usuario: ' . ($_SESSION['admin'] ?? 'admin'));
            } catch (Exception $e) {
                $mensaje = "❌ Error procesando correos: " . $e->getMessage();
                $tipo_mensaje = 'danger';
            }
            break;
    }
}

// Procesar acciones de automatización
if (isset($_POST['accion_auto'])) {
    switch ($_POST['accion_auto']) {
        case 'enable_auto':
            $config = getAutoConfig($auto_config_file);
            $config['enabled'] = true;
            $config['interval_minutes'] = intval($_POST['interval_minutes']);
            updateAutoConfig($auto_config_file, $config);
            $mensaje = '✅ Automatización habilitada correctamente';
            $tipo_mensaje = 'success';
            break;
            
        case 'disable_auto':
            $config = getAutoConfig($auto_config_file);
            $config['enabled'] = false;
            updateAutoConfig($auto_config_file, $config);
            $mensaje = '❌ Automatización deshabilitada correctamente';
            $tipo_mensaje = 'warning';
            break;
            
        case 'update_interval':
            $config = getAutoConfig($auto_config_file);
            $config['interval_minutes'] = intval($_POST['interval_minutes']);
            updateAutoConfig($auto_config_file, $config);
            $mensaje = '⚙️ Intervalo actualizado correctamente';
            $tipo_mensaje = 'info';
            break;
            
        case 'test_auto':
            // Ejecutar procesamiento automático de prueba
            $auto_processor_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
                                  "://$_SERVER[HTTP_HOST]" . 
                                  dirname($_SERVER['REQUEST_URI']) . 
                                  "/auto_processor.php";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $auto_processor_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            $result = curl_exec($ch);
            curl_close($ch);
            
            $mensaje = '🧪 Prueba de automatización ejecutada';
            $tipo_mensaje = 'info';
            break;
    }
}

// Obtener estado actual
$bot_status = getBotStatus($bot_status_file);

// Obtener configuración de automatización
$auto_config = getAutoConfig($auto_config_file);

// Obtener estadísticas del historial
$stats_sql = "SELECT 
    COUNT(*) as total_correos,
    COUNT(CASE WHEN estado = 'enviado' THEN 1 END) as enviados,
    COUNT(CASE WHEN estado = 'error' THEN 1 END) as errores,
    COUNT(CASE WHEN DATE(fecha_envio) = CURDATE() THEN 1 END) as hoy,
    COUNT(CASE WHEN DATE(fecha_envio) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) THEN 1 END) as ayer
FROM historial_correos";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);

// Obtener últimos correos procesados
$ultimos_correos_sql = "SELECT destinatario, asunto, fecha_envio, estado 
                        FROM historial_correos 
                        ORDER BY fecha_envio DESC 
                        LIMIT 5";
$ultimos_result = mysqli_query($conn, $ultimos_correos_sql);
$ultimos_correos = [];
while ($row = mysqli_fetch_assoc($ultimos_result)) {
    $ultimos_correos[] = $row;
}

// Calcular próxima ejecución automática
$next_run = 'N/A';
if ($auto_config['enabled'] && $auto_config['last_run']) {
    $last_run_time = strtotime($auto_config['last_run']);
    $next_run_time = $last_run_time + ($auto_config['interval_minutes'] * 60);
    $next_run = date('d/m/Y H:i:s', $next_run_time);
}

// Obtener logs recientes de automatización
$log_file = 'logs_auto.txt';
$recent_logs = [];
if (file_exists($log_file)) {
    $log_content = file_get_contents($log_file);
    $log_lines = array_filter(explode("\n", $log_content));
    $recent_logs = array_slice(array_reverse($log_lines), 0, 10);
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-robot me-2"></i>
            Control del Bot CUDI
        </h5>
    </div>
    <div class="card-body">
        <?php if ($mensaje): ?>
            <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Estado Actual del Bot -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card <?= $bot_status['running'] ? 'border-success' : 'border-danger' ?>">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <?php if ($bot_status['running']): ?>
                                <i class="bi bi-play-circle-fill text-success" style="font-size: 3rem;"></i>
                            <?php else: ?>
                                <i class="bi bi-stop-circle-fill text-danger" style="font-size: 3rem;"></i>
                            <?php endif; ?>
                        </div>
                        <h4 class="card-title">
                            <?= $bot_status['running'] ? 'Bot Activo' : 'Bot Inactivo' ?>
                        </h4>
                        <p class="card-text">
                            <?php if ($bot_status['running'] && $bot_status['started_at']): ?>
                                <strong>Iniciado:</strong> <?= date('d/m/Y H:i:s', strtotime($bot_status['started_at'])) ?>
                            <?php else: ?>
                                <strong>Última verificación:</strong> <?= $bot_status['last_check'] ? date('d/m/Y H:i:s', strtotime($bot_status['last_check'])) : 'Nunca' ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card border-primary">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="bi bi-envelope-check text-primary" style="font-size: 3rem;"></i>
                        </div>
                        <h4 class="card-title">Estadísticas Rápidas</h4>
                        <div class="row text-center">
                            <div class="col-6">
                                <h5 class="text-success"><?= number_format($stats['hoy']) ?></h5>
                                <small>Hoy</small>
                            </div>
                            <div class="col-6">
                                <h5 class="text-info"><?= number_format($stats['ayer']) ?></h5>
                                <small>Ayer</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Controles del Bot -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-gear me-2"></i>
                    Controles del Bot
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <form method="post" class="d-inline">
                            <input type="hidden" name="accion_bot" value="iniciar">
                            <button type="submit" class="btn btn-success btn-lg w-100" <?= $bot_status['running'] ? 'disabled' : '' ?>>
                                <i class="bi bi-play-fill me-2"></i>
                                Iniciar Bot
                            </button>
                        </form>
                    </div>
                    
                    <div class="col-md-4">
                        <form method="post" class="d-inline">
                            <input type="hidden" name="accion_bot" value="detener">
                            <button type="submit" class="btn btn-danger btn-lg w-100" <?= !$bot_status['running'] ? 'disabled' : '' ?>>
                                <i class="bi bi-stop-fill me-2"></i>
                                Detener Bot
                            </button>
                        </form>
                    </div>
                    
                    <div class="col-md-4">
                        <form method="post" class="d-inline">
                            <input type="hidden" name="accion_bot" value="procesar_ahora">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="bi bi-arrow-clockwise me-2"></i>
                                Procesar Ahora
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="mt-3">
                    <div class="alert alert-info">
                        <h6><i class="bi bi-info-circle me-2"></i>Información:</h6>
                        <ul class="mb-0">
                            <li><strong>Iniciar Bot:</strong> Activa el procesamiento automático de correos</li>
                            <li><strong>Detener Bot:</strong> Pausa el procesamiento automático</li>
                            <li><strong>Procesar Ahora:</strong> Ejecuta una verificación manual inmediata</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Automatización -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-clock me-2"></i>
                    Automatización
                </h6>
            </div>
            <div class="card-body">
                <!-- Estado de Automatización -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="card <?= $auto_config['enabled'] ? 'border-success' : 'border-secondary' ?>">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <?php if ($auto_config['enabled']): ?>
                                        <i class="bi bi-clock-fill text-success" style="font-size: 2rem;"></i>
                                    <?php else: ?>
                                        <i class="bi bi-clock text-secondary" style="font-size: 2rem;"></i>
                                    <?php endif; ?>
                                </div>
                                <h5 class="card-title">
                                    <?= $auto_config['enabled'] ? 'Automatización Activa' : 'Automatización Inactiva' ?>
                                </h5>
                                <p class="card-text">
                                    <?php if ($auto_config['enabled']): ?>
                                        <strong>Intervalo:</strong> <?= $auto_config['interval_minutes'] ?> minutos<br>
                                        <strong>Última ejecución:</strong> <?= $auto_config['last_run'] ? date('d/m/Y H:i:s', strtotime($auto_config['last_run'])) : 'Nunca' ?><br>
                                        <strong>Próxima ejecución:</strong> <?= $next_run ?>
                                    <?php else: ?>
                                        <strong>Estado:</strong> Deshabilitada
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-info">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-gear me-2"></i>
                                    Configuración
                                </h6>
                                
                                <?php if ($auto_config['enabled']): ?>
                                    <form method="post" class="mb-2">
                                        <input type="hidden" name="accion_auto" value="update_interval">
                                        <div class="input-group">
                                            <select name="interval_minutes" class="form-select">
                                                <option value="5" <?= $auto_config['interval_minutes'] == 5 ? 'selected' : '' ?>>5 minutos</option>
                                                <option value="10" <?= $auto_config['interval_minutes'] == 10 ? 'selected' : '' ?>>10 minutos</option>
                                                <option value="15" <?= $auto_config['interval_minutes'] == 15 ? 'selected' : '' ?>>15 minutos</option>
                                                <option value="30" <?= $auto_config['interval_minutes'] == 30 ? 'selected' : '' ?>>30 minutos</option>
                                                <option value="60" <?= $auto_config['interval_minutes'] == 60 ? 'selected' : '' ?>>1 hora</option>
                                            </select>
                                            <button type="submit" class="btn btn-outline-primary">
                                                <i class="bi bi-check me-1"></i>
                                                Actualizar
                                            </button>
                                        </div>
                                    </form>
                                    
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="accion_auto" value="disable_auto">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-pause me-1"></i>
                                            Deshabilitar
                                        </button>
                                    </form>
                                    
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="accion_auto" value="test_auto">
                                        <button type="submit" class="btn btn-outline-info btn-sm">
                                            <i class="bi bi-play me-1"></i>
                                            Probar
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post">
                                        <input type="hidden" name="accion_auto" value="enable_auto">
                                        <div class="input-group mb-2">
                                            <select name="interval_minutes" class="form-select">
                                                <option value="5">5 minutos</option>
                                                <option value="10" selected>10 minutos</option>
                                                <option value="15">15 minutos</option>
                                                <option value="30">30 minutos</option>
                                                <option value="60">1 hora</option>
                                            </select>
                                            <button type="submit" class="btn btn-success">
                                                <i class="bi bi-play me-1"></i>
                                                Habilitar
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Logs Recientes -->
                <?php if (!empty($recent_logs)): ?>
                <div class="mt-3">
                    <h6><i class="bi bi-list-ul me-2"></i>Logs Recientes:</h6>
                    <div class="bg-light p-3 rounded" style="max-height: 200px; overflow-y: auto;">
                        <?php foreach ($recent_logs as $log): ?>
                            <div class="small text-muted"><?= htmlspecialchars($log) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Estadísticas Detalladas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h3><?= number_format($stats['total_correos']) ?></h3>
                        <p class="mb-0">Total Correos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h3><?= number_format($stats['enviados']) ?></h3>
                        <p class="mb-0">Enviados</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h3><?= number_format($stats['errores']) ?></h3>
                        <p class="mb-0">Errores</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <h3><?= number_format($stats['hoy']) ?></h3>
                        <p class="mb-0">Hoy</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Últimos Correos Procesados -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>
                    Últimos Correos Procesados
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($ultimos_correos)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                        <p class="mt-2">No hay correos procesados aún</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Destinatario</th>
                                    <th>Asunto</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimos_correos as $correo): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($correo['destinatario']) ?></td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($correo['asunto']) ?>">
                                                <?= htmlspecialchars($correo['asunto']) ?>
                                            </div>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($correo['fecha_envio'])) ?></td>
                                        <td>
                                            <?php
                                            $estado_class = [
                                                'enviado' => 'badge bg-success',
                                                'error' => 'badge bg-danger',
                                                'pendiente' => 'badge bg-warning'
                                            ];
                                            ?>
                                            <span class="<?= $estado_class[$correo['estado']] ?>">
                                                <?= ucfirst($correo['estado']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Información del Sistema -->
        <div class="card mt-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-cpu me-2"></i>
                    Información del Sistema
                </h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Estado del Bot:</h6>
                        <ul class="list-unstyled">
                            <li><strong>Estado actual:</strong> 
                                <span class="badge <?= $bot_status['running'] ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $bot_status['running'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </li>
                            <li><strong>Última verificación:</strong> <?= $bot_status['last_check'] ? date('d/m/Y H:i:s', strtotime($bot_status['last_check'])) : 'Nunca' ?></li>
                            <li><strong>Archivo de estado:</strong> <?= file_exists($bot_status_file) ? '✅ Existe' : '❌ No existe' ?></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Estadísticas del Sistema:</h6>
                        <ul class="list-unstyled">
                            <li><strong>Total correos procesados:</strong> <?= number_format($stats['total_correos']) ?></li>
                            <li><strong>Correos exitosos:</strong> <?= number_format($stats['enviados']) ?></li>
                            <li><strong>Errores:</strong> <?= number_format($stats['errores']) ?></li>
                            <li><strong>Correos hoy:</strong> <?= number_format($stats['hoy']) ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh cada 30 segundos si el bot está activo
<?php if ($bot_status['running']): ?>
setInterval(function() {
    location.reload();
}, 30000); // 30 segundos
<?php endif; ?>

// Confirmar antes de detener el bot
document.querySelector('form[action*="detener"]').addEventListener('submit', function(e) {
    if (!confirm('¿Está seguro de que desea detener el bot? Esto pausará el procesamiento automático de correos.')) {
        e.preventDefault();
    }
});

// Confirmar antes de iniciar el bot
document.querySelector('form[action*="iniciar"]').addEventListener('submit', function(e) {
    if (!confirm('¿Está seguro de que desea iniciar el bot? Esto activará el procesamiento automático de correos.')) {
        e.preventDefault();
    }
});
</script> 