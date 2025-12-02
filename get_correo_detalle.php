<?php
// Configurar zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

// Configurar para NO mostrar errores en la salida (solo JSON)
error_reporting(0);
ini_set('display_errors', 0);

// Incluir conexión a la base de datos
require_once 'conexion.php';

// Verificar que se haya enviado un ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'ID de correo no válido']);
    exit;
}

$correo_id = (int)$_GET['id'];

// Consultar detalles del correo
$sql = "SELECT hc.*, m.titulo as mensaje_titulo, m.contenido as mensaje_contenido
        FROM historial_correos hc 
        LEFT JOIN mensajes m ON hc.mensaje_id = m.id 
        WHERE hc.id = ?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error en la consulta SQL: ' . mysqli_error($conn)]);
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $correo_id);
if (!mysqli_stmt_execute($stmt)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error al ejecutar la consulta: ' . mysqli_stmt_error($stmt)]);
    exit;
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error al obtener resultados: ' . mysqli_error($conn)]);
    exit;
}

if ($correo = mysqli_fetch_assoc($result)) {
    // Formatear la respuesta
    $response = [
        'success' => true,
        'correo' => [
            'id' => $correo['id'],
            'destinatario' => $correo['destinatario'] ?? '',
            'asunto' => $correo['asunto'] ?? '',
            'mensaje_enviado' => $correo['mensaje'] ?? '',
            'mensaje_recibido' => $correo['mensaje_original'] ? $correo['mensaje_original'] : 'No disponible (correo procesado antes de implementar captura de contenido)',
            'fecha_envio' => date('d/m/Y H:i:s', strtotime($correo['fecha_envio'])),
            'estado' => $correo['estado'] ?? '',
            'mensaje_id' => $correo['mensaje_id'] ?? null,
            'mensaje_titulo' => $correo['mensaje_titulo'] ?? '',
            'mensaje_contenido' => $correo['mensaje_contenido'] ?? '',
            'palabras_clave_encontradas' => $correo['palabras_clave_encontradas'] ?? '',
            'error_mensaje' => $correo['error_mensaje'] ?? '',
            'ip_origen' => $correo['ip_origen'] ?? '',
            'user_agent' => $correo['user_agent'] ?? ''
        ]
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Correo no encontrado']);
}

mysqli_close($conn);
?> 