<?php
header('Content-Type: application/json');

if ($_POST['consulta'] ?? false) {
    echo json_encode([
        'error' => false,
        'mensaje_encontrado' => true,
        'consulta' => $_POST['consulta'],
        'mensaje_titulo' => 'Mensaje de Prueba',
        'contenido_original' => 'Este es el contenido original del mensaje de prueba que se está mostrando para verificar que el sistema funciona correctamente.',
        'respuesta' => 'Respuesta de prueba para: ' . $_POST['consulta'],
        'palabras_clave' => ['prueba', 'test'],
        'score' => 100,
        'mensaje_tipo' => 2
    ]);
} else {
    echo json_encode([
        'error' => true,
        'mensaje' => 'No se recibió consulta'
    ]);
}
?>
