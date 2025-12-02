<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración de Base de Datos - CUDI Bot</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .step {
            margin: 20px 0;
            padding: 15px;
            border-left: 4px solid #007bff;
            background-color: #f8f9fa;
        }
        .success { border-left-color: #28a745; background-color: #d4edda; }
        .warning { border-left-color: #ffc107; background-color: #fff3cd; }
        .error { border-left-color: #dc3545; background-color: #f8d7da; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px;
        }
        .btn:hover {
            background-color: #0056b3;
        }
        .btn-success { background-color: #28a745; }
        .btn-success:hover { background-color: #1e7e34; }
        .btn-warning { background-color: #ffc107; color: #212529; }
        .btn-warning:hover { background-color: #e0a800; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Configuración de Base de Datos - CUDI Bot</h1>
        
        <div class="step">
            <h2>Problema Identificado</h2>
            <p>El error "Usuario o contraseña incorrectos" se debe a que la contraseña del usuario admin en la base de datos no está hasheada correctamente.</p>
            <p>En el archivo SQL, la contraseña está almacenada como texto plano ('azul') en lugar de un hash seguro.</p>
        </div>

        <div class="step">
            <h2>Pasos para Solucionar</h2>
            <p>Sigue estos pasos en orden para resolver el problema:</p>
        </div>

        <div class="step">
            <h3>Paso 1: Verificar Estado de la Base de Datos</h3>
            <p>Primero, vamos a verificar si la base de datos existe y está configurada correctamente.</p>
            <a href="check_database.php" class="btn">🔍 Verificar Base de Datos</a>
        </div>

        <div class="step">
            <h3>Paso 2: Importar Base de Datos (si es necesario)</h3>
            <p>Si la base de datos no existe o está vacía, necesitas importar el archivo SQL.</p>
            <a href="import_database.php" class="btn btn-warning">📥 Importar Base de Datos</a>
        </div>

        <div class="step">
            <h3>Paso 3: Arreglar Contraseñas de Usuario</h3>
            <p>Una vez que la base de datos esté configurada, arregla las contraseñas de los usuarios admin.</p>
            <a href="fix_admin_password.php" class="btn btn-success">🔐 Arreglar Contraseñas</a>
        </div>

        <div class="step">
            <h3>Paso 4: Acceder al Panel de Administración</h3>
            <p>Finalmente, intenta acceder al panel de administración con las credenciales corregidas.</p>
            <a href="admin_panel.php" class="btn">🚀 Ir al Panel de Administración</a>
        </div>

        <div class="step success">
            <h3>Credenciales por Defecto</h3>
            <p><strong>Usuario:</strong> admin</p>
            <p><strong>Contraseña:</strong> admin123</p>
            <p><em>Estas credenciales se configurarán automáticamente al ejecutar el script de arreglo de contraseñas.</em></p>
        </div>

        <div class="step warning">
            <h3>⚠️ Nota Importante</h3>
            <p>Asegúrate de que:</p>
            <ul>
                <li>XAMPP esté ejecutándose (Apache y MySQL)</li>
                <li>El servidor MySQL esté activo</li>
                <li>No haya contraseña configurada para el usuario 'root' de MySQL</li>
            </ul>
        </div>

        <div class="step">
            <h3>Configuración de Conexión</h3>
            <p>Tu configuración actual en <code>conexion.php</code> y <code>db.php</code>:</p>
            <ul>
                <li><strong>Host:</strong> localhost</li>
                <li><strong>Usuario:</strong> root</li>
                <li><strong>Contraseña:</strong> (vacía)</li>
                <li><strong>Base de datos:</strong> bot_cudi</li>
            </ul>
        </div>
    </div>
</body>
</html> 