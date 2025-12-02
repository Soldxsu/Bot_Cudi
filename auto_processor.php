<?php
// Configurar zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

/**
 * Procesador Automático del Bot CUDI
 * Este script se ejecuta automáticamente cada cierto tiempo
 * No requiere cron jobs externos
 */

// Prevenir ejecución múltiple
$lock_file = 'auto_processor.lock';
if (file_exists($lock_file)) {
    $lock_time = filemtime($lock_file);
    $current_time = time();
    
    // Si el lock tiene más de 5 minutos, eliminarlo (proceso colgado)
    if ($current_time - $lock_time > 300) {
        unlink($lock_file);
    } else {
        exit(0); // Ya hay un proceso ejecutándose
    }
}

// Crear lock file
file_put_contents($lock_file, date('Y-m-d H:i:s'));

try {
    // Incluir archivos necesarios
    require_once 'conexion.php';
    require_once 'CudiBot.php';
    require_once 'auto_functions.php';
    
    // Archivo de configuración de automatización
    $auto_config_file = 'auto_config.json';
    
    // Obtener configuración
    $auto_config = getAutoConfig($auto_config_file);
    
    // Verificar si la automatización está habilitada
    if (!$auto_config['enabled']) {
        registrar_log_auto('Auto Processor', 'Automatización deshabilitada');
        unlink($lock_file);
        exit(0);
    }
    
    // Verificar si es momento de ejecutar
    $current_time = time();
    $last_run = $auto_config['last_run'] ? strtotime($auto_config['last_run']) : 0;
    $interval_seconds = $auto_config['interval_minutes'] * 60;
    
    if ($current_time - $last_run < $interval_seconds) {
        registrar_log_auto('Auto Processor', 'Aún no es momento de ejecutar');
        unlink($lock_file);
        exit(0);
    }
    
    // Verificar estado del bot
    $bot_status_file = 'bot_status.json';
    if (file_exists($bot_status_file)) {
        $bot_status = json_decode(file_get_contents($bot_status_file), true);
        if (!$bot_status['running']) {
            registrar_log_auto('Auto Processor', 'Bot inactivo, no se procesarán correos');
            unlink($lock_file);
            exit(0);
        }
    } else {
        registrar_log_auto('Auto Processor', 'Archivo de estado del bot no encontrado');
        unlink($lock_file);
        exit(0);
    }
    
    // Actualizar última ejecución
    $auto_config['last_run'] = date('Y-m-d H:i:s');
    updateAutoConfig($auto_config_file, $auto_config);
    
    registrar_log_auto('Auto Processor', 'Iniciando procesamiento automático');
    
    // Incluir configuración
    $keywords = [];
    include_once('config.php');
    
    // Crear instancia del bot
    $bot = new CudiBot($keywords);
    
    // Procesar correos
    $bot->processEmails();
    
    registrar_log_auto('Auto Processor', 'Procesamiento automático completado exitosamente');
    
} catch (Exception $e) {
    $error_msg = "Error en procesamiento automático: " . $e->getMessage();
    registrar_log_auto('Error', $error_msg);
} finally {
    // Eliminar lock file
    if (file_exists($lock_file)) {
        unlink($lock_file);
    }
}

// Si se ejecuta desde web, mostrar resultado
if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Procesamiento automático completado',
        'timestamp' => date('Y-m-d H:i:s'),
        'next_run' => date('Y-m-d H:i:s', time() + ($auto_config['interval_minutes'] * 60))
    ]);
}
?> 