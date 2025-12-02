<?php
// Evitar cualquier output antes de los headers
error_reporting(0);
ini_set('display_errors', 0);

// Configurar headers inmediatamente
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

// Incluir archivos necesarios
try {
    include_once 'conexion.php';
    include_once 'CudiBot.php';
} catch (Exception $e) {
    echo json_encode(['error' => true, 'mensaje' => 'Error cargando archivos: ' . $e->getMessage()]);
    exit;
}

// Función para previsualizar respuestas dinámicas
function previsualizar_respuesta_dinamica($consulta_texto) {
    global $conn;
    
    if (empty($consulta_texto)) {
        return [
            'error' => true,
            'mensaje' => 'Por favor, ingresa una consulta para previsualizar.'
        ];
    }
    
    try {
        // Crear instancia del bot
        $bot = new CudiBot();
        
        // Buscar mensaje usando la lógica del bot
        $mensaje_encontrado = $bot->buscarMensajePorPalabrasClavePublic($consulta_texto);
        
        if (!$mensaje_encontrado) {
            return [
                'error' => false,
                'mensaje_encontrado' => false,
                'consulta' => $consulta_texto,
                'respuesta' => 'No se encontró ningún mensaje que coincida con las palabras clave de la consulta.'
            ];
        }
        
        // Aplicar reemplazo de variables
        $respuesta_final = $bot->replaceVariablesInMessagePublic($mensaje_encontrado, $consulta_texto);
        
        // Obtener palabras clave encontradas
        $palabras_encontradas = $bot->getPalabrasClaveEncontradasPublic($consulta_texto, $mensaje_encontrado['id']);
        
        return [
            'error' => false,
            'mensaje_encontrado' => true,
            'consulta' => $consulta_texto,
            'mensaje_titulo' => $mensaje_encontrado['titulo'],
            'mensaje_tipo' => $mensaje_encontrado['tipo_mensaje_id'],
            'contenido_original' => $mensaje_encontrado['contenido'],
            'respuesta' => $respuesta_final,
            'palabras_clave' => $palabras_encontradas,
            'score' => $mensaje_encontrado['score'] ?? 0
        ];
        
    } catch (Exception $e) {
        return [
            'error' => true,
            'mensaje' => 'Error al procesar la consulta: ' . $e->getMessage()
        ];
    }
}

// Procesar solicitud
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $consulta = $_POST['consulta'] ?? '';
        $resultado = previsualizar_respuesta_dinamica($consulta);
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['error' => true, 'mensaje' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode([
        'error' => true, 
        'mensaje' => 'Error del servidor: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
