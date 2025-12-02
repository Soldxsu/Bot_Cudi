<?php
// Configurar zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

/**
 * Funciones compartidas para el sistema de automatización del Bot CUDI
 */

// Función para obtener configuración de automatización
function getAutoConfig($config_file) {
    if (file_exists($config_file)) {
        $config = json_decode(file_get_contents($config_file), true);
        return $config ?: [
            'enabled' => false,
            'interval_minutes' => 10,
            'last_run' => null,
            'max_runtime_minutes' => 5
        ];
    }
    return [
        'enabled' => false,
        'interval_minutes' => 10,
        'last_run' => null,
        'max_runtime_minutes' => 5
    ];
}

// Función para actualizar configuración
function updateAutoConfig($config_file, $config) {
    file_put_contents($config_file, json_encode($config));
}

// Función para registrar logs
function registrar_log_auto($accion, $detalle) {
    $log_file = 'logs_auto.txt';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $accion: $detalle\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}
?> 