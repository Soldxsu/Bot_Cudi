<?php
// Script para importar la base de datos automáticamente
echo "<h2>Importación de Base de Datos</h2>";

// Verificar si existe el archivo SQL
if (!file_exists('bot_cudi.sql')) {
    echo "<p style='color: red;'>❌ El archivo bot_cudi.sql no existe</p>";
    exit;
}

echo "<p style='color: green;'>✅ Archivo bot_cudi.sql encontrado</p>";

// Leer el archivo SQL
$sql_content = file_get_contents('bot_cudi.sql');
if (!$sql_content) {
    echo "<p style='color: red;'>❌ No se pudo leer el archivo SQL</p>";
    exit;
}

echo "<p>Archivo SQL leído correctamente (" . strlen($sql_content) . " bytes)</p>";

// Conectar a MySQL sin especificar base de datos
$host = 'localhost';
$user = 'root';
$pass = '';

$conn = mysqli_connect($host, $user, $pass);
if (!$conn) {
    echo "<p style='color: red;'>❌ Error de conexión: " . mysqli_connect_error() . "</p>";
    exit;
}

echo "<p style='color: green;'>✅ Conexión a MySQL exitosa</p>";

// Crear base de datos si no existe
$result = mysqli_query($conn, "SHOW DATABASES LIKE 'bot_cudi'");
if (mysqli_num_rows($result) == 0) {
    echo "<p>Creando base de datos 'bot_cudi'...</p>";
    if (mysqli_query($conn, "CREATE DATABASE bot_cudi")) {
        echo "<p style='color: green;'>✅ Base de datos creada</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creando base de datos: " . mysqli_error($conn) . "</p>";
        exit;
    }
} else {
    echo "<p style='color: orange;'>⚠️ La base de datos 'bot_cudi' ya existe</p>";
}

// Seleccionar la base de datos
if (!mysqli_select_db($conn, 'bot_cudi')) {
    echo "<p style='color: red;'>❌ Error seleccionando base de datos: " . mysqli_error($conn) . "</p>";
    exit;
}

echo "<p style='color: green;'>✅ Base de datos 'bot_cudi' seleccionada</p>";

// Dividir el SQL en consultas individuales
$queries = explode(';', $sql_content);
$success_count = 0;
$error_count = 0;

echo "<p>Ejecutando consultas SQL...</p>";

foreach ($queries as $query) {
    $query = trim($query);
    if (empty($query) || strpos($query, '--') === 0) {
        continue; // Saltar comentarios y líneas vacías
    }
    
    if (mysqli_query($conn, $query)) {
        $success_count++;
    } else {
        $error_count++;
        echo "<p style='color: red;'>❌ Error en consulta: " . mysqli_error($conn) . "</p>";
        echo "<p>Consulta: " . substr($query, 0, 100) . "...</p>";
    }
}

echo "<h3>Resultado de la importación:</h3>";
echo "<p style='color: green;'>✅ Consultas exitosas: $success_count</p>";
if ($error_count > 0) {
    echo "<p style='color: red;'>❌ Consultas con error: $error_count</p>";
} else {
    echo "<p style='color: green;'>✅ Todas las consultas ejecutadas correctamente</p>";
}

// Verificar tablas creadas
echo "<h3>Tablas creadas:</h3>";
$result = mysqli_query($conn, "SHOW TABLES");
if (mysqli_num_rows($result) > 0) {
    echo "<ul>";
    while ($row = mysqli_fetch_array($result)) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️ No se encontraron tablas</p>";
}

mysqli_close($conn);

echo "<h3>Próximos pasos:</h3>";
echo "<ol>";
echo "<li><a href='fix_admin_password.php'>Ejecutar fix_admin_password.php</a> para arreglar las contraseñas</li>";
echo "<li><a href='admin_panel.php'>Acceder al panel de administración</a></li>";
echo "</ol>";
?> 