<?php
// Configurar zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

/**
 * Activador Automático del Bot CUDI
 * Este script se ejecuta automáticamente cuando se accede al sitio web
 * y activa el procesamiento si es necesario
 */

// Incluir archivos necesarios
require_once 'conexion.php';
require_once 'auto_functions.php';

// Archivo de configuración de automatización
$auto_config_file = 'auto_config.json';

// Obtener configuración
$auto_config = getAutoConfig($auto_config_file);

// Verificar si la automatización está habilitada
if (!$auto_config['enabled']) {
    return; // Salir silenciosamente si no está habilitada
}

// Verificar si es momento de ejecutar
$current_time = time();
$last_run = $auto_config['last_run'] ? strtotime($auto_config['last_run']) : 0;
$interval_seconds = $auto_config['interval_minutes'] * 60;

if ($current_time - $last_run >= $interval_seconds) {
    // Ejecutar procesamiento automático en segundo plano
    $auto_processor_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
                          "://$_SERVER[HTTP_HOST]" . 
                          dirname($_SERVER['REQUEST_URI']) . 
                          "/auto_processor.php";
    
    // Ejecutar en segundo plano usando cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $auto_processor_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 1); // Timeout muy corto para no bloquear
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
    curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
    
    // Ejecutar de forma asíncrona
    curl_exec($ch);
    curl_close($ch);
    
    registrar_log_auto('Auto Trigger', 'Activado procesamiento automático desde web');
}
?> 