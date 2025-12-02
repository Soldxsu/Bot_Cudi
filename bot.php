<?php
require_once 'config.php';
require_once 'CudiBot.php';

try {
    $bot = new CudiBot($keywords);
    $bot->processEmails();
    echo "Proceso completado exitosamente.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    // Aquí podrías agregar un sistema de logging más robusto
    error_log("Error en CudiBot: " . $e->getMessage());
}
?> 