<?php
require_once 'conexion.php';

// Test query for inscripciones
echo "<h2>Debug: Fecha Replacement Issue</h2>";

// Test 1: Check inscripciones data
echo "<h3>1. Inscripciones Data:</h3>";
$sql = "SELECT i.id, i.carrera_id, i.estado, i.fecha_inicio, i.fecha_fin, c.nombre as carrera_nombre 
        FROM inscripciones i 
        JOIN carreras c ON i.carrera_id = c.id 
        ORDER BY i.carrera_id";
$result = mysqli_query($conn, $sql);

if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Carrera ID</th><th>Carrera</th><th>Estado</th><th>Fecha Inicio</th><th>Fecha Fin</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['carrera_id']}</td>";
        echo "<td>{$row['carrera_nombre']}</td>";
        echo "<td>{$row['estado']}</td>";
        echo "<td>{$row['fecha_inicio']}</td>";
        echo "<td>{$row['fecha_fin']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test 2: Check messages with {FECHA}
echo "<h3>2. Messages with {FECHA}:</h3>";
$sql_mensajes = "SELECT id, titulo, contenido FROM mensajes WHERE contenido LIKE '%{FECHA}%' AND activo = 1";
$result_mensajes = mysqli_query($conn, $sql_mensajes);

if ($result_mensajes) {
    while ($msg = mysqli_fetch_assoc($result_mensajes)) {
        echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
        echo "<strong>ID:</strong> {$msg['id']}<br>";
        echo "<strong>Título:</strong> {$msg['titulo']}<br>";
        echo "<strong>Contenido:</strong> " . htmlspecialchars($msg['contenido']) . "<br>";
        echo "</div>";
    }
}

// Test 3: Simulate career detection and date replacement
echo "<h3>3. Simulate Date Replacement for Enfermería:</h3>";

// Find enfermería career
$sql_carrera = "SELECT id, nombre FROM carreras WHERE nombre LIKE '%enfermeria%' OR nombre LIKE '%enfermería%'";
$result_carrera = mysqli_query($conn, $sql_carrera);

if ($result_carrera && $carrera = mysqli_fetch_assoc($result_carrera)) {
    echo "<strong>Carrera encontrada:</strong> {$carrera['nombre']} (ID: {$carrera['id']})<br>";
    
    // Get inscription dates
    $sql_fecha = "SELECT fecha_inicio, fecha_fin FROM inscripciones WHERE carrera_id = {$carrera['id']} ORDER BY fecha_inicio DESC LIMIT 1";
    echo "<strong>SQL Query:</strong> $sql_fecha<br>";
    
    $result_fecha = mysqli_query($conn, $sql_fecha);
    
    if ($result_fecha && $fecha_row = mysqli_fetch_assoc($result_fecha)) {
        echo "<strong>Fechas encontradas:</strong><br>";
        echo "- Fecha inicio: {$fecha_row['fecha_inicio']}<br>";
        echo "- Fecha fin: {$fecha_row['fecha_fin']}<br>";
        
        if (!empty($fecha_row['fecha_inicio']) && !empty($fecha_row['fecha_fin'])) {
            $fecha_reemplazo = date('d/m/Y', strtotime($fecha_row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($fecha_row['fecha_fin']));
            echo "<strong>Fecha formateada:</strong> $fecha_reemplazo<br>";
            
            // Test replacement
            $test_message = "Las inscripciones están disponibles desde {FECHA}";
            $replaced_message = str_replace('{FECHA}', $fecha_reemplazo, $test_message);
            echo "<strong>Mensaje original:</strong> $test_message<br>";
            echo "<strong>Mensaje reemplazado:</strong> $replaced_message<br>";
        } else {
            echo "<strong>Error:</strong> Fechas vacías en la BD<br>";
        }
    } else {
        echo "<strong>Error:</strong> No se encontraron fechas para esta carrera<br>";
    }
} else {
    echo "<strong>Error:</strong> No se encontró la carrera de enfermería<br>";
}

mysqli_close($conn);
?>
