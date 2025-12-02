<?php
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../config.php';

if (!function_exists('normalizar')) {
function normalizar($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $str = strtr($str, [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
        'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ñ'=>'n'
    ]);
    return mb_strtoupper($str, 'UTF-8');
}}

if (!function_exists('getMensaje')) {
function getMensaje($conn, $titulo) {
    $titulo = mysqli_real_escape_string($conn, $titulo);
    $sql = "SELECT contenido FROM mensajes WHERE titulo = '$titulo' AND activo = 1";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    return $row ? $row['contenido'] : null;
}}

if (!function_exists('getAllActiveMessagesForKeywordMatching')) {
function getAllActiveMessagesForKeywordMatching($conn) {
    $sql = "SELECT titulo, contenido, tipo_mensaje_id FROM mensajes WHERE activo = 1 ORDER BY id ASC";
    $result = mysqli_query($conn, $sql);
    $messages = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $messages[] = $row;
    }
    return $messages;
}}

if (!function_exists('getCoordinadorPorCarrera')) {
function getCoordinadorPorCarrera($conn, $carrera_nombre) {
    $carrera_nombre = mysqli_real_escape_string($conn, $carrera_nombre);
    $sql = "SELECT c.email FROM coordinadores c JOIN carreras ca ON c.carrera_id = ca.id WHERE ca.nombre = '$carrera_nombre' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    return $row ? $row['email'] : null;
}}

if (!function_exists('getInscripcionPorCarrera')) {
function getInscripcionPorCarrera($conn, $carrera_nombre) {
    $carrera_nombre = mysqli_real_escape_string($conn, $carrera_nombre);
    $sql = "SELECT i.estado, i.fecha_inicio, i.fecha_fin, i.requisitos, i.costo, i.info_mayores_25 FROM inscripciones i JOIN carreras ca ON i.carrera_id = ca.id WHERE ca.nombre = '$carrera_nombre' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($result);
}}

if (!function_exists('getInicioClasesPorCarrera')) {
function getInicioClasesPorCarrera($conn, $carrera_nombre) {
    $carrera_nombre = mysqli_real_escape_string($conn, $carrera_nombre);
    $sql = "SELECT ic.fecha_confirmada, ic.fecha_materias, ic.confirmada FROM inicio_clases ic JOIN carreras c ON ic.carrera_id = c.id WHERE c.nombre = '$carrera_nombre' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($result);
}}

if (!function_exists('getPreadmisiones')) {
function getPreadmisiones($conn) {
    $sql = "SELECT p.nombre AS preadmision_nombre, u.nombre AS universidad_nombre, p.estado, p.fecha_inicio, p.fecha_fin FROM preadmisiones p JOIN universidades u ON p.universidad_id = u.id WHERE p.estado = 'abierta' ORDER BY p.fecha_inicio ASC";
    $result = mysqli_query($conn, $sql);
    $preadmisiones = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $preadmisiones[] = $row;
    }
    return $preadmisiones;
}}

if (!function_exists('findCarreraInText')) {
function findCarreraInText($conn, $text) {
    $sql = "SELECT nombre FROM carreras";
    $result = mysqli_query($conn, $sql);
    $text_norm = normalizar($text);
    $mejor_match = null;
    $mejor_longitud = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        $nombre = $row['nombre'];
        $nombre_norm = normalizar($nombre);
        // Coincidencia exacta
        if (mb_strpos($text_norm, $nombre_norm) !== false) {
            if (mb_strlen($nombre_norm) > $mejor_longitud) {
                $mejor_match = $nombre;
                $mejor_longitud = mb_strlen($nombre_norm);
            }
        } else {
            // Coincidencia parcial: si alguna palabra del nombre está en el texto
            $palabras = explode(' ', $nombre_norm);
            foreach ($palabras as $palabra) {
                if (mb_strlen($palabra) > 3 && mb_strpos($text_norm, $palabra) !== false) {
                    if (mb_strlen($palabra) > $mejor_longitud) {
                        $mejor_match = $nombre;
                        $mejor_longitud = mb_strlen($palabra);
                    }
                }
            }
        }
    }
    return $mejor_match;
}}

if (!function_exists('replaceVariables')) {
function replaceVariables($text, $vars = []) {
    foreach ($vars as $key => $value) {
        $text = str_replace('{' . strtoupper($key) . '}', $value, $text);
    }
    return $text;
}}

if (!function_exists('getTitulosMensajesActivos')) {
function getTitulosMensajesActivos($conn) {
    $sql = "SELECT titulo FROM mensajes WHERE activo = 1 AND id != 15 AND titulo IS NOT NULL AND titulo != '' ORDER BY titulo ASC";
    $result = mysqli_query($conn, $sql);
    $titulos = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $titulos[] = '- ' . $row['titulo'];
    }
    return implode("\n\n", $titulos);
}}


if (!function_exists('generarRespuestaEjemplo')) {
function generarRespuestaEjemplo($consulta) {
    global $conn;
    
    // Usar la misma lógica que el bot real
    $root_path = dirname(__DIR__);
    include_once $root_path . '/CudiBot.php';
    $keywords = [];
    include($root_path . '/config.php');
    $bot = new CudiBot($keywords);
    
    // Usar el método del bot real
    $resultado = $bot->findBestResponseWithInfo($consulta, '');
    
    // Si necesita revisión (solo spam), mostrar mensaje especial
    if (isset($resultado['necesita_revision']) && $resultado['necesita_revision']) {
        return "🚫 Este correo sería enviado a revisión manual (spam detectado).\n\nRazón: " . $resultado['razon_rechazo'] . "\nCoherencia: " . number_format($resultado['puntuacion_coherencia'], 2);
    }
    
    // Si no hay respuesta específica, usar mensaje default
    if (empty($resultado['response']) || $resultado['response'] === 'No se encontró respuesta específica para esta consulta.') {
        return $bot->getMensajeDefault();
    }
    
    return $resultado['response'];
}
}

if (isset($_GET['consulta'])) {
    echo nl2br(htmlspecialchars(generarRespuestaEjemplo($_GET['consulta'])));
    exit;
} 