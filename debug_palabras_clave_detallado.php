<?php
// Script de debug detallado para palabras clave
require_once 'conexion.php';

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

echo "Texto original: '$texto_prueba'\n";
echo "Texto normalizado: '$texto_normalizado'\n\n";

// Buscar palabras clave del mensaje ID 31
echo "=== PALABRAS CLAVE DEL MENSAJE ID 31 ===\n";
$sql = "SELECT palabra, es_absoluta, prioridad, activo 
        FROM palabras_clave 
        WHERE mensaje_id = 31";
$result = mysqli_query($conn, $sql);

$palabras_clave_mensaje = [];
while ($row = mysqli_fetch_assoc($result)) {
    $palabras_clave_mensaje[] = $row;
    echo "- " . $row['palabra'] . " (Absoluta: " . ($row['es_absoluta'] ? 'Sí' : 'No') . 
         ", Prioridad: " . $row['prioridad'] . ", Activa: " . ($row['activo'] ? 'Sí' : 'No') . ")\n";
}

echo "\n=== VERIFICANDO COINCIDENCIAS ===\n";
foreach ($palabras_clave_mensaje as $pc) {
    $palabra_normalizada = normalizar($pc['palabra']);
    echo "Palabra: '" . $pc['palabra'] . "' -> Normalizada: '" . $palabra_normalizada . "'\n";
    
    if (mb_strpos($texto_normalizado, $palabra_normalizada) !== false) {
        echo "  ✓ COINCIDE\n";
    } else {
        echo "  ✗ NO COINCIDE\n";
    }
}

echo "\n=== SIMULANDO getPalabrasClaveEncontradas ===\n";
$palabras_encontradas = [];
foreach ($palabras_clave_mensaje as $pc) {
    $palabra_normalizada = normalizar($pc['palabra']);
    $text_normalizado = normalizar($texto_prueba);
    
    if (mb_strpos($text_normalizado, $palabra_normalizada) !== false) {
        $palabras_encontradas[] = $pc['palabra'];
        echo "Encontrada: " . $pc['palabra'] . "\n";
    }
}

echo "\nPalabras encontradas: " . implode(', ', $palabras_encontradas) . "\n";
echo "Total encontradas: " . count($palabras_encontradas) . "\n";
?> 