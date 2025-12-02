<?php
require_once 'conexion.php';

echo "<h2>Debug: Alimentos Career Detection</h2>";

// Check if alimentos career exists and its ID
$sql_carrera = "SELECT id, nombre FROM carreras WHERE nombre LIKE '%alimentos%'";
$result_carrera = mysqli_query($conn, $sql_carrera);

echo "<h3>1. Carrera Alimentos:</h3>";
if ($result_carrera && $carrera = mysqli_fetch_assoc($result_carrera)) {
    echo "<strong>ID:</strong> {$carrera['id']}<br>";
    echo "<strong>Nombre:</strong> {$carrera['nombre']}<br>";
    
    // Check inscription status
    $sql_inscripcion = "SELECT estado, fecha_inicio, fecha_fin FROM inscripciones WHERE carrera_id = {$carrera['id']}";
    $result_inscripcion = mysqli_query($conn, $sql_inscripcion);
    
    if ($result_inscripcion && $inscripcion = mysqli_fetch_assoc($result_inscripcion)) {
        echo "<strong>Estado inscripción:</strong> {$inscripcion['estado']}<br>";
        echo "<strong>Fecha inicio:</strong> {$inscripcion['fecha_inicio']}<br>";
        echo "<strong>Fecha fin:</strong> {$inscripcion['fecha_fin']}<br>";
    }
} else {
    echo "No se encontró carrera de alimentos<br>";
}

// Check what messages exist for alimentos
echo "<h3>2. Mensajes para Alimentos:</h3>";
$sql_mensajes = "SELECT id, titulo FROM mensajes WHERE titulo LIKE '%ALIMENTOS%' OR titulo LIKE '%alimentos%'";
$result_mensajes = mysqli_query($conn, $sql_mensajes);

if ($result_mensajes) {
    while ($msg = mysqli_fetch_assoc($result_mensajes)) {
        echo "ID: {$msg['id']} - Título: {$msg['titulo']}<br>";
    }
} else {
    echo "No se encontraron mensajes específicos para alimentos<br>";
}

// Test the search pattern that the code uses
echo "<h3>3. Test Search Pattern:</h3>";
$carrera_normalizada_titulo = strtoupper(str_replace(' ', '_', 'Tecnicatura Universitaria en Tecnología de los Alimentos'));
echo "<strong>Pattern buscado:</strong> %INSCRIPCIONES_ABIERTAS_{$carrera_normalizada_titulo}%<br>";
echo "<strong>Pattern alternativo:</strong> %INSCRIPCIONES_{$carrera_normalizada_titulo}%<br>";

$sql_test = "SELECT id, titulo FROM mensajes WHERE (titulo LIKE '%INSCRIPCIONES_ABIERTAS_{$carrera_normalizada_titulo}%' OR titulo LIKE '%INSCRIPCIONES_{$carrera_normalizada_titulo}%') AND activo = 1";
echo "<strong>SQL:</strong> " . htmlspecialchars($sql_test) . "<br>";

$result_test = mysqli_query($conn, $sql_test);
if ($result_test && mysqli_num_rows($result_test) > 0) {
    while ($test_msg = mysqli_fetch_assoc($result_test)) {
        echo "<strong>Mensaje encontrado:</strong> ID {$test_msg['id']} - {$test_msg['titulo']}<br>";
    }
} else {
    echo "<strong>No se encontró mensaje específico, usará fallback (ID 5)</strong><br>";
}

mysqli_close($conn);
?>
