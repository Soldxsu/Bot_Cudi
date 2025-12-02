<?php
// Script de debug para verificar palabras clave
require_once 'conexion.php';

// Buscar el mensaje INFO CPU UTN
$sql = "SELECT id, titulo FROM mensajes WHERE titulo = 'INFO CPU UTN'";
$result = mysqli_query($conn, $sql);
$mensaje = mysqli_fetch_assoc($result);

if ($mensaje) {
    echo "Mensaje encontrado:\n";
    echo "ID: " . $mensaje['id'] . "\n";
    echo "Título: " . $mensaje['titulo'] . "\n\n";
    
    // Buscar palabras clave asociadas
    $sql = "SELECT palabra, es_absoluta, prioridad, activo 
            FROM palabras_clave 
            WHERE mensaje_id = " . $mensaje['id'];
    $result = mysqli_query($conn, $sql);
    
    echo "Palabras clave asociadas:\n";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "- " . $row['palabra'] . " (Absoluta: " . ($row['es_absoluta'] ? 'Sí' : 'No') . 
             ", Prioridad: " . $row['prioridad'] . ", Activa: " . ($row['activo'] ? 'Sí' : 'No') . ")\n";
    }
} else {
    echo "Mensaje INFO CPU UTN no encontrado\n";
}

// Probar búsqueda con texto "info cpu utn"
echo "\n\nProbando búsqueda con texto 'info cpu utn':\n";

function normalizar($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $str = strtr($str, [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
        'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ñ'=>'n'
    ]);
    return mb_strtoupper($str, 'UTF-8');
}

$texto_prueba = "info cpu utn";
$texto_normalizado = normalizar($texto_prueba);
echo "Texto normalizado: " . $texto_normalizado . "\n";

// Buscar todas las palabras clave activas
$sql = "SELECT pc.*, m.titulo 
        FROM palabras_clave pc 
        JOIN mensajes m ON pc.mensaje_id = m.id 
        WHERE pc.activo = 1 AND m.activo = 1 
        ORDER BY pc.es_absoluta DESC, pc.prioridad ASC, pc.palabra ASC";
$result = mysqli_query($conn, $sql);

echo "\nPalabras clave que coinciden:\n";
while ($row = mysqli_fetch_assoc($result)) {
    $palabra_normalizada = normalizar($row['palabra']);
    if (mb_strpos($texto_normalizado, $palabra_normalizada) !== false) {
        echo "- " . $row['palabra'] . " (Mensaje: " . $row['titulo'] . ")\n";
    }
}
?> 