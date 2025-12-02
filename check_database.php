<?php
// Script para verificar el estado de la base de datos
echo "<h2>Verificación de Base de Datos</h2>";

// Verificar configuración de conexión
echo "<h3>1. Configuración de conexión:</h3>";
echo "Host: localhost<br>";
echo "Usuario: root<br>";
echo "Contraseña: (vacía)<br>";
echo "Base de datos: bot_cudi<br>";

// Intentar conexión sin especificar base de datos
$host = 'localhost';
$user = 'root';
$pass = '';

$conn_basic = mysqli_connect($host, $user, $pass);
if (!$conn_basic) {
    echo "<p style='color: red;'>❌ Error de conexión básica: " . mysqli_connect_error() . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Conexión básica exitosa</p>";
}

// Verificar si la base de datos existe
echo "<h3>2. Verificando base de datos 'bot_cudi':</h3>";
$result = mysqli_query($conn_basic, "SHOW DATABASES LIKE 'bot_cudi'");
if (mysqli_num_rows($result) == 0) {
    echo "<p style='color: red;'>❌ La base de datos 'bot_cudi' no existe</p>";
    echo "<p>Creando base de datos...</p>";
    
    if (mysqli_query($conn_basic, "CREATE DATABASE bot_cudi")) {
        echo "<p style='color: green;'>✅ Base de datos 'bot_cudi' creada exitosamente</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creando base de datos: " . mysqli_error($conn_basic) . "</p>";
        exit;
    }
} else {
    echo "<p style='color: green;'>✅ La base de datos 'bot_cudi' existe</p>";
}

// Intentar conexión a la base de datos específica
echo "<h3>3. Conectando a la base de datos 'bot_cudi':</h3>";
$conn = mysqli_connect($host, $user, $pass, 'bot_cudi');
if (!$conn) {
    echo "<p style='color: red;'>❌ Error conectando a 'bot_cudi': " . mysqli_connect_error() . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Conexión a 'bot_cudi' exitosa</p>";
}

// Verificar tablas existentes
echo "<h3>4. Tablas existentes:</h3>";
$result = mysqli_query($conn, "SHOW TABLES");
if (mysqli_num_rows($result) == 0) {
    echo "<p style='color: orange;'>⚠️ No hay tablas en la base de datos</p>";
    echo "<p>Necesitas importar el archivo bot_cudi.sql</p>";
} else {
    echo "<ul>";
    while ($row = mysqli_fetch_array($result)) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
}

// Verificar tabla usuarios_admin específicamente
echo "<h3>5. Verificando tabla usuarios_admin:</h3>";
$result = mysqli_query($conn, "SHOW TABLES LIKE 'usuarios_admin'");
if (mysqli_num_rows($result) == 0) {
    echo "<p style='color: red;'>❌ La tabla 'usuarios_admin' no existe</p>";
} else {
    echo "<p style='color: green;'>✅ La tabla 'usuarios_admin' existe</p>";
    
    // Verificar contenido de la tabla
    $result = mysqli_query($conn, "SELECT * FROM usuarios_admin");
    if (mysqli_num_rows($result) == 0) {
        echo "<p style='color: orange;'>⚠️ La tabla está vacía</p>";
    } else {
        echo "<p>Usuarios en la tabla:</p>";
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<li>ID: " . $row['id'] . ", Usuario: " . $row['usuario'] . ", Hash: " . substr($row['password_hash'], 0, 20) . "...</li>";
        }
        echo "</ul>";
    }
}

mysqli_close($conn);
mysqli_close($conn_basic);

echo "<h3>6. Próximos pasos:</h3>";
echo "<ol>";
echo "<li>Si la base de datos no existe o está vacía, importa el archivo bot_cudi.sql</li>";
echo "<li>Ejecuta fix_admin_password.php para arreglar las contraseñas</li>";
echo "<li>Intenta acceder al panel de administración</li>";
echo "</ol>";
?> 