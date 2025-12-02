<?php
session_start();
require_once 'conexion.php';
require_once 'db.php';
// --- Autenticación con base de datos ---
if (isset($_POST['usuario'], $_POST['password'])) {
    $usuario = mysqli_real_escape_string($conn, $_POST['usuario']);
    $sql = "SELECT password_hash FROM usuarios_admin WHERE usuario = '$usuario' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    if ($row && password_verify($_POST['password'], $row['password_hash'])) {
        $_SESSION['admin'] = $usuario;
        header('Location: admin_panel.php');
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos";
    }
}
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_panel.php');
    exit;
}
if (!isset($_SESSION['admin'])) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <title>Login Panel CUDI</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h3 class="mb-4 text-center">Panel CUDI - Login</h3>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        <form method="post">
                            <div class="mb-3">
                                <label for="usuario" class="form-label">Usuario</label>
                                <input type="text" class="form-control" id="usuario" name="usuario" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Ingresar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit;
}

// --- Utilidades para leer y guardar archivos PHP de configuración ---
function guardar_php_array($archivo, $array) {
    $contenido = "<?php\nreturn " . var_export($array, true) . ";\n";
    file_put_contents($archivo, $contenido);
}

// --- Función para registrar logs ---
function registrar_log($accion, $detalle) {
    $usuario = isset($_SERVER['PHP_AUTH_USER']) ? $_SERVER['PHP_AUTH_USER'] : 'desconocido';
    $fecha = date('Y-m-d H:i:s');
    $linea = "$fecha | $usuario | $accion | $detalle\n";
    file_put_contents('logs_admin.txt', $linea, FILE_APPEND);
}

// --- Gestión de contraseña segura ---
$passfile = 'admin_pass.php';
$usuario = 'admin';
if (!file_exists($passfile)) {
    // Primera vez: crear archivo con contraseña por defecto 'cudi2024'
    file_put_contents($passfile, "<?php\nreturn '" . password_hash('cudi2024', PASSWORD_DEFAULT) . "';\n");
}
$hash_guardado = include($passfile);
// Autenticación
if (!isset($_SERVER['PHP_AUTH_USER']) ||
    $_SERVER['PHP_AUTH_USER'] !== $usuario ||
    !password_verify($_SERVER['PHP_AUTH_PW'], $hash_guardado)) {
    header('WWW-Authenticate: Basic realm="Panel de Administración CUDI"');
    header('HTTP/1.0 401 Unauthorized');
    echo 'Acceso denegado';
    exit;
}
// Cambiar contraseña
$mensaje_pass = '';
if (isset($_POST['cambiar_pass'])) {
    $actual = $_POST['pass_actual'] ?? '';
    $nueva = $_POST['pass_nueva'] ?? '';
    $nueva2 = $_POST['pass_nueva2'] ?? '';
    if (!password_verify($actual, $hash_guardado)) {
        $mensaje_pass = 'Contraseña actual incorrecta.';
    } elseif (strlen($nueva) < 6) {
        $mensaje_pass = 'La nueva contraseña debe tener al menos 6 caracteres.';
    } elseif ($nueva !== $nueva2) {
        $mensaje_pass = 'Las contraseñas nuevas no coinciden.';
    } else {
        $nuevo_hash = password_hash($nueva, PASSWORD_DEFAULT);
        file_put_contents($passfile, "<?php\nreturn '" . $nuevo_hash . "';\n");
        $mensaje_pass = 'Contraseña cambiada correctamente.';
        registrar_log('Cambio de contraseña', 'Usuario: ' . $usuario);
    }
}

// --- Cargar datos actuales usando mysqli ---
// Carga segura de diplomaturas_info.php (autocreación si falta)
$__diplo_file = __DIR__ . '/diplomaturas_info.php';
if (!file_exists($__diplo_file)) {
    file_put_contents($__diplo_file, "<?php\nreturn [];\n");
}
$diplomaturas = include($__diplo_file);

// Helper: verificar si existe una columna en la tabla (para cambios opcionales de schema)
function column_exists($conn, $table, $column) {
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $res && mysqli_num_rows($res) > 0;
}

// Función para reorganizar IDs secuencialmente
function reorganizarIDs($conn, $tabla) {
    $result = mysqli_query($conn, "SELECT * FROM $tabla ORDER BY id");
    $registros = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $registros[] = $row;
    }
    
    // Crear tabla temporal con nuevos IDs
    $temp_table = $tabla . '_temp';
    mysqli_query($conn, "CREATE TABLE $temp_table LIKE $tabla");
    
    $nuevo_id = 1;
    foreach ($registros as $registro) {
        $campos = array_keys($registro);
        $campos_sql = implode(', ', $campos);
        $valores = array_map(function($valor) use ($conn) {
            return "'" . mysqli_real_escape_string($conn, $valor) . "'";
        }, $registro);
        $valores_sql = implode(', ', $valores);
        
        // Reemplazar el ID con el nuevo número secuencial
        $valores_sql = preg_replace("/'{$registro['id']}'/", $nuevo_id, $valores_sql);
        
        mysqli_query($conn, "INSERT INTO $temp_table ($campos_sql) VALUES ($valores_sql)");
        $nuevo_id++;
    }
    
    // Reemplazar tabla original
    mysqli_query($conn, "DROP TABLE $tabla");
    mysqli_query($conn, "RENAME TABLE $temp_table TO $tabla");
    
    // Actualizar auto_increment
    mysqli_query($conn, "ALTER TABLE $tabla AUTO_INCREMENT = $nuevo_id");
}

// Reorganizar IDs si se solicita
if (isset($_GET['reorganizar_ids'])) {
    reorganizarIDs($conn, 'universidades');
    reorganizarIDs($conn, 'carreras');
    reorganizarIDs($conn, 'inscripciones');
    reorganizarIDs($conn, 'coordinadores');
    reorganizarIDs($conn, 'mensajes');
    header('Location: admin_panel.php?tab=' . ($_GET['tab'] ?? 'general')); 
    exit;
}

// Universidades
$universidades = [];
$result = mysqli_query($conn, 'SELECT * FROM universidades ORDER BY id ASC');
while ($row = mysqli_fetch_assoc($result)) {
    $universidades[] = $row;
}

// Carreras
$carreras = [];
$result = mysqli_query($conn, 'SELECT * FROM carreras ORDER BY id ASC');
while ($row = mysqli_fetch_assoc($result)) {
    $carreras[] = $row;
}

// Inscripciones
$inscripciones = [];
if (column_exists($conn, 'inscripciones', 'mensaje_abiertas_id')) {
    $sql_insc = 'SELECT i.*, ca.nombre AS carrera, m.titulo AS mensaje_abiertas_titulo
                 FROM inscripciones i
                 JOIN carreras ca ON i.carrera_id = ca.id
                 LEFT JOIN mensajes m ON i.mensaje_abiertas_id = m.id
                 ORDER BY i.id ASC';
} else {
    $sql_insc = 'SELECT i.*, ca.nombre AS carrera
                 FROM inscripciones i
                 JOIN carreras ca ON i.carrera_id = ca.id
                 ORDER BY i.id ASC';
}
$result = mysqli_query($conn, $sql_insc);
while ($row = mysqli_fetch_assoc($result)) {
    $inscripciones[] = $row;
}

// Coordinadores
$coordinadores = [];
$result = mysqli_query($conn, 'SELECT c.*, u.nombre AS universidad, ca.nombre AS carrera FROM coordinadores c JOIN universidades u ON c.universidad_id = u.id JOIN carreras ca ON c.carrera_id = ca.id ORDER BY c.id ASC');
while ($row = mysqli_fetch_assoc($result)) {
    $coordinadores[] = $row;
}

// Mensajes automáticos
$mensajes = [];
$query_mensajes = "SELECT m.*, tm.nombre FROM mensajes m JOIN tipo_mensaje tm ON m.tipo_mensaje_id = tm.id ORDER BY m.id ASC";
$result = mysqli_query($conn, $query_mensajes);
while ($row = mysqli_fetch_assoc($result)) {
    $mensajes[] = $row;
}

// --- Procesar formularios con logs ---
// Carreras
if (isset($_POST['accion_carrera'])) {
    if ($_POST['accion_carrera'] === 'agregar' && !empty($_POST['nueva_carrera']) && !empty($_POST['universidad_carrera'])) {
        $nombre = mysqli_real_escape_string($conn, trim($_POST['nueva_carrera']));
        $universidad_id = (int)$_POST['universidad_carrera'];
        $sql = "INSERT INTO carreras (nombre, universidad_id) VALUES ('$nombre', $universidad_id)";
        mysqli_query($conn, $sql);
        registrar_log('Agregar carrera', $nombre);
    }
    if ($_POST['accion_carrera'] === 'editar' && !empty($_POST['carrera_id']) && !empty($_POST['nombre_carrera']) && !empty($_POST['universidad_carrera'])) {
        $id = (int)$_POST['carrera_id'];
        $nombre = mysqli_real_escape_string($conn, trim($_POST['nombre_carrera']));
        $universidad_id = (int)$_POST['universidad_carrera'];
        $sql = "UPDATE carreras SET nombre='$nombre', universidad_id=$universidad_id WHERE id=$id";
        mysqli_query($conn, $sql);
        registrar_log('Editar carrera', "ID: $id, Nombre: $nombre");
    }
    if ($_POST['accion_carrera'] === 'eliminar' && isset($_POST['carrera_eliminar'])) {
        $id = (int)$_POST['carrera_eliminar'];
        $sql = "DELETE FROM carreras WHERE id = $id";
        mysqli_query($conn, $sql);
        registrar_log('Eliminar carrera', "ID: $id");
    }
    header('Location: admin_panel.php?tab=carreras'); exit;
}

// Universidades
if (isset($_POST['accion_universidad'])) {
    if ($_POST['accion_universidad'] === 'agregar' && !empty($_POST['nueva_universidad'])) {
        $nombre = mysqli_real_escape_string($conn, trim($_POST['nueva_universidad']));
        $estado = mysqli_real_escape_string($conn, trim($_POST['estado_universidad']));
        $sql = "INSERT INTO universidades (nombre, estado) VALUES ('$nombre', '$estado')";
        mysqli_query($conn, $sql);
        registrar_log('Agregar universidad', $nombre);
    }
    if ($_POST['accion_universidad'] === 'editar' && !empty($_POST['universidad_id']) && !empty($_POST['nombre_universidad'])) {
        $id = (int)$_POST['universidad_id'];
        $nombre = mysqli_real_escape_string($conn, trim($_POST['nombre_universidad']));
        $estado = mysqli_real_escape_string($conn, trim($_POST['estado_universidad']));
        $sql = "UPDATE universidades SET nombre='$nombre', estado='$estado' WHERE id=$id";
        mysqli_query($conn, $sql);
        registrar_log('Editar universidad', "ID: $id, Nombre: $nombre");
    }
    if ($_POST['accion_universidad'] === 'eliminar' && isset($_POST['universidad_eliminar'])) {
        $id = (int)$_POST['universidad_eliminar'];
        
        // Primero eliminar las carreras asociadas
        $sql = "DELETE FROM carreras WHERE universidad_id = $id";
        mysqli_query($conn, $sql);
        
        // Luego eliminar la universidad
        $sql = "DELETE FROM universidades WHERE id = $id";
        mysqli_query($conn, $sql);
        registrar_log('Eliminar universidad', "ID: $id");
    }
    header('Location: admin_panel.php?tab=universidades'); exit;
}

// Diplomaturas
if (isset($_POST['accion_diplomatura'])) {
    if ($_POST['accion_diplomatura'] === 'agregar' && !empty($_POST['nombre_diplomatura']) && !empty($_POST['duracion_diplomatura'])) {
        $nombre = trim($_POST['nombre_diplomatura']);
        $duracion = trim($_POST['duracion_diplomatura']);
        $estado = trim($_POST['estado_diplomatura']);
        $diplomaturas[$nombre] = [
            'nombre' => $nombre,
            'duracion' => $duracion,
            'estado' => $estado
        ];
        guardar_php_array('diplomaturas_info.php', $diplomaturas);
        registrar_log('Agregar diplomatura', $nombre . ' (' . $duracion . ', ' . $estado . ')');
    }
    if ($_POST['accion_diplomatura'] === 'editar' && !empty($_POST['diplomatura_clave']) && !empty($_POST['nombre_diplomatura']) && !empty($_POST['duracion_diplomatura'])) {
        $clave_original = trim($_POST['diplomatura_clave']);
        $nombre = trim($_POST['nombre_diplomatura']);
        $duracion = trim($_POST['duracion_diplomatura']);
        $estado = trim($_POST['estado_diplomatura']);
        
        // Si cambió el nombre, eliminar la entrada anterior y crear una nueva
        if ($clave_original !== $nombre) {
            unset($diplomaturas[$clave_original]);
        }
        
        $diplomaturas[$nombre] = [
            'nombre' => $nombre,
            'duracion' => $duracion,
            'estado' => $estado
        ];
        guardar_php_array('diplomaturas_info.php', $diplomaturas);
        registrar_log('Editar diplomatura', "$clave_original -> $nombre ($duracion)");
    }
    if ($_POST['accion_diplomatura'] === 'eliminar' && isset($_POST['diplomatura_eliminar'])) {
        registrar_log('Eliminar diplomatura', $_POST['diplomatura_eliminar']);
        unset($diplomaturas[$_POST['diplomatura_eliminar']]);
        guardar_php_array('diplomaturas_info.php', $diplomaturas);
    }
    header('Location: admin_panel.php?tab=diplomaturas'); exit;
}

// Inscripciones
if (isset($_POST['accion_inscripcion'])) {
    $texto_mayores_25 = "Si usted es mayor de 25 años y no tiene el secundario completo deberá tramitar la inscripción, en una fecha específica, directamente en la universidad de origen que corresponda a la carrera elegida.";
    if ($_POST['accion_inscripcion'] === 'agregar' && !empty($_POST['carrera_inscripcion']) && !empty($_POST['estado_inscripcion'])) {
        $carrera_id = (int)$_POST['carrera_inscripcion'];
        $estado = mysqli_real_escape_string($conn, $_POST['estado_inscripcion']);
        $fecha_inicio = $_POST['fecha_inicio'] ? "'" . mysqli_real_escape_string($conn, $_POST['fecha_inicio']) . "'" : "NULL";
        $fecha_fin = $_POST['fecha_fin'] ? "'" . mysqli_real_escape_string($conn, $_POST['fecha_fin']) . "'" : "NULL";
        $mensaje_abiertas_id = isset($_POST['mensaje_abiertas_id']) && $_POST['mensaje_abiertas_id'] !== '' ? (int)$_POST['mensaje_abiertas_id'] : 'NULL';
        if (column_exists($conn, 'inscripciones', 'mensaje_abiertas_id')) {
            $sql = "INSERT INTO inscripciones (carrera_id, estado, fecha_inicio, fecha_fin, mensaje_abiertas_id) VALUES ($carrera_id, '$estado', $fecha_inicio, $fecha_fin, $mensaje_abiertas_id)";
        } else {
            $sql = "INSERT INTO inscripciones (carrera_id, estado, fecha_inicio, fecha_fin) VALUES ($carrera_id, '$estado', $fecha_inicio, $fecha_fin)";
        }
        mysqli_query($conn, $sql);
    }
    if ($_POST['accion_inscripcion'] === 'editar' && !empty($_POST['inscripcion_id'])) {
        $id = (int)$_POST['inscripcion_id'];
        $carrera_id = (int)$_POST['carrera_inscripcion'];
        $estado = mysqli_real_escape_string($conn, $_POST['estado_inscripcion']);
        $fecha_inicio = $_POST['fecha_inicio'] ? "'" . mysqli_real_escape_string($conn, $_POST['fecha_inicio']) . "'" : "NULL";
        $fecha_fin = $_POST['fecha_fin'] ? "'" . mysqli_real_escape_string($conn, $_POST['fecha_fin']) . "'" : "NULL";
        $mensaje_abiertas_id = isset($_POST['mensaje_abiertas_id']) && $_POST['mensaje_abiertas_id'] !== '' ? (int)$_POST['mensaje_abiertas_id'] : 'NULL';
        if (column_exists($conn, 'inscripciones', 'mensaje_abiertas_id')) {
            $sql = "UPDATE inscripciones SET carrera_id=$carrera_id, estado='$estado', fecha_inicio=$fecha_inicio, fecha_fin=$fecha_fin, mensaje_abiertas_id=$mensaje_abiertas_id WHERE id=$id";
        } else {
            $sql = "UPDATE inscripciones SET carrera_id=$carrera_id, estado='$estado', fecha_inicio=$fecha_inicio, fecha_fin=$fecha_fin WHERE id=$id";
        }
        mysqli_query($conn, $sql);
    }
    if ($_POST['accion_inscripcion'] === 'eliminar' && !empty($_POST['inscripcion_eliminar'])) {
        $id = (int)$_POST['inscripcion_eliminar'];
        $sql = "DELETE FROM inscripciones WHERE id=$id";
        mysqli_query($conn, $sql);
    }
    header('Location: admin_panel.php?tab=inscripciones'); exit;
}

// Coordinadores
if (isset($_POST['accion_coordinador'])) {
    if ($_POST['accion_coordinador'] === 'agregar' && !empty($_POST['clave_coordinador']) && !empty($_POST['email_coordinador']) && !empty($_POST['universidad_coordinador']) && !empty($_POST['carrera_coordinador'])) {
        $clave = mysqli_real_escape_string($conn, trim($_POST['clave_coordinador']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email_coordinador']));
        $universidad_id = (int)$_POST['universidad_coordinador'];
        $carrera_id = (int)$_POST['carrera_coordinador'];
        
        $sql = "INSERT INTO coordinadores (clave, email, universidad_id, carrera_id) VALUES ('$clave', '$email', $universidad_id, $carrera_id)";
        mysqli_query($conn, $sql);
        registrar_log('Agregar coordinador', $clave);
    }
    if ($_POST['accion_coordinador'] === 'editar' && !empty($_POST['coord_id']) && !empty($_POST['clave_coordinador'])) {
        $id = (int)$_POST['coord_id'];
        $clave = mysqli_real_escape_string($conn, trim($_POST['clave_coordinador']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email_coordinador']));
        $universidad_id = (int)$_POST['universidad_coordinador'];
        $carrera_id = (int)$_POST['carrera_coordinador'];
        
        $sql = "UPDATE coordinadores SET clave='$clave', email='$email', universidad_id=$universidad_id, carrera_id=$carrera_id WHERE id=$id";
        mysqli_query($conn, $sql);
        registrar_log('Editar coordinador', "ID: $id, Clave: $clave");
    }
    if ($_POST['accion_coordinador'] === 'eliminar' && !empty($_POST['clave_coordinador'])) {
        $clave = mysqli_real_escape_string($conn, trim($_POST['clave_coordinador']));
        $sql = "DELETE FROM coordinadores WHERE clave='$clave'";
        mysqli_query($conn, $sql);
        registrar_log('Eliminar coordinador', $clave);
    }
    header('Location: admin_panel.php?tab=coordinadores'); exit;
}

// Mensajes automáticos
if (isset($_POST['accion_mensaje'])) {
    if ($_POST['accion_mensaje'] === 'agregar') {
        $titulo = mysqli_real_escape_string($conn, trim($_POST['titulo_mensaje']));
        $contenido = mysqli_real_escape_string($conn, trim($_POST['contenido_mensaje']));
        $tipo_id = isset($_POST['tipo_mensaje_id']) ? (int)$_POST['tipo_mensaje_id'] : 0;
        
        $sql = "INSERT INTO mensajes (titulo, contenido, tipo_mensaje_id) VALUES ('$titulo', '$contenido', $tipo_id)";
        $ok = mysqli_query($conn, $sql);
        $redir = $ok ? 'ok' : 'error';
        header('Location: admin_panel.php?tab=respuestas&msg=' . $redir); exit;
    } elseif ($_POST['accion_mensaje'] === 'editar') {
        $id = (int)$_POST['id_mensaje'];
        $titulo = mysqli_real_escape_string($conn, trim($_POST['titulo_mensaje']));
        $contenido = mysqli_real_escape_string($conn, trim($_POST['contenido_mensaje']));
        $tipo_id = isset($_POST['tipo_mensaje_id']) ? (int)$_POST['tipo_mensaje_id'] : 0;
        
        $sql = "UPDATE mensajes SET titulo='$titulo', contenido='$contenido', tipo_mensaje_id=$tipo_id WHERE id=$id";
        $ok = mysqli_query($conn, $sql);
        $redir = $ok ? 'ok' : 'error';
        header('Location: admin_panel.php?tab=respuestas&msg=' . $redir); exit;
    } elseif ($_POST['accion_mensaje'] === 'eliminar') {
        $id = (int)$_POST['id_mensaje'];
        $sql = "DELETE FROM mensajes WHERE id=$id";
        $ok = mysqli_query($conn, $sql);
        $redir = $ok ? 'ok' : 'error';
        header('Location: admin_panel.php?tab=respuestas&msg=' . $redir); exit;
    } elseif ($_POST['accion_mensaje'] === 'activar') {
        $id = (int)$_POST['id_mensaje'];
        $ok = mysqli_query($conn, "UPDATE mensajes SET activo=1 WHERE id=$id");
        $redir = $ok ? 'ok' : 'error';
        header('Location: admin_panel.php?tab=respuestas&msg=' . $redir); exit;
    } elseif ($_POST['accion_mensaje'] === 'desactivar') {
        $id = (int)$_POST['id_mensaje'];
        $ok = mysqli_query($conn, "UPDATE mensajes SET activo=0 WHERE id=$id");
        $redir = $ok ? 'ok' : 'error';
        header('Location: admin_panel.php?tab=respuestas&msg=' . $redir); exit;
    }
    header('Location: admin_panel.php?tab=respuestas'); exit;
}

// --- Vista previa de respuesta del bot ---
function normalizar($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $str = strtr($str, [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
        'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ñ'=>'n'
    ]);
    return mb_strtoupper($str, 'UTF-8');
}

function vista_previa_respuesta($consulta) {
    global $conn;
    
    $keywords = [];
    include('config.php');
    
    // Cargar datos desde la base de datos
    $inscripciones = [];
    $result = mysqli_query($conn, 'SELECT * FROM inscripciones');
    while ($row = mysqli_fetch_assoc($result)) {
        $inscripciones[] = $row;
    }
    
    $diplomaturas = include('diplomaturas_info.php');
    
    $coordinadores = [];
    $result = mysqli_query($conn, 'SELECT * FROM coordinadores');
    while ($row = mysqli_fetch_assoc($result)) {
        $coordinadores[] = $row;
    }
    
    $carreras = [];
    $result = mysqli_query($conn, 'SELECT * FROM carreras');
    while ($row = mysqli_fetch_assoc($result)) {
        $carreras[] = $row;
    }

    $sinonimos = [
        'enfermeria' => ['enfermeria', 'enfermería', 'enfermeria universitaria', 'enfermería universitaria', 'uba enfermeria', 'enfermeria uba'],
        'CBC' => ['cbc'],
        'alimentos' => ['alimentos', 'tecnologia de los alimentos', 'tecnología de los alimentos'],
        'diseno_industrial' => ['diseño industrial', 'diseno industrial'],
        'obstetricia' => ['obstetricia', 'licenciatura en obstetricia'],
        'biotecnologia' => ['biotecnologia', 'biotecnología'],
        'programacion' => ['programacion', 'programación'],
        'videojuegos' => ['videojuegos', 'producción de videojuegos', 'produccion de videojuegos']
    ];

    $respuestas_txt = file_get_contents('respuestas.txt');
    $sections = preg_split('/=== ([^=]+) ===/', $respuestas_txt, -1, PREG_SPLIT_DELIM_CAPTURE);
    $responses = [];
    for ($i = 1; $i < count($sections); $i += 2) {
        if (isset($sections[$i]) && isset($sections[$i + 1])) {
            $title = trim($sections[$i]);
            $content = trim($sections[$i + 1]);
            $responses[$title] = trim($content);
        }
    }
    
    $mayores25Info = '';
    if (isset($responses['INFO MAYORES DE 25 SIN SECUNDARIO'])) {
        $mayores25Info = $responses['INFO MAYORES DE 25 SIN SECUNDARIO'];
    }
    
    $replaceVariables = function($text, $vars = []) {
        foreach ($vars as $key => $value) {
            $text = str_replace('{' . strtoupper($key) . '}', $value, $text);
        }
        return $text;
    };
    
    $text = normalizar(trim($consulta));
    
    // Buscar consultas sobre coordinadores (prioridad alta)
    if (mb_strpos($text, normalizar('COORDINADOR')) !== false || 
        mb_strpos($text, normalizar('COORDINADORA')) !== false) {
        // Buscar carrera o diplomatura en el texto (con sinónimos)
        $carrera_info = null;
        foreach ($carreras as $carrera) {
            $nombre_norm = normalizar($carrera['nombre']);
            if (mb_strpos($text, $nombre_norm) !== false) {
                $carrera_info = ['tipo' => 'carrera', 'id' => $carrera['id'], 'nombre' => $carrera['nombre']];
                break;
        }
    }

    if ($carrera_info) {
            // Buscar coordinador para esta carrera
            foreach ($coordinadores as $coord) {
                if ($coord['carrera_id'] == $carrera_info['id']) {
                    $respuesta = $responses['CONSULTA COORDINADOR'] ?? 'Estimado/a:\n\nGracias por comunicarse con nosotros. Le informamos que las consultas con respecto a su carrera debe dirigirlas al coordinador al siguiente mail: {EMAIL_COORDINADOR}\n\nSaludos cordiales,\nGestión estudiantil CUDI';
                    return $replaceVariables($respuesta, ['email_coordinador' => $coord['email']]);
                }
            }
        }
    }
    
    // Resto de la lógica de búsqueda...
    // (Aquí puedes agregar más lógica de búsqueda según necesites)
    
    return "No se encontró una respuesta específica para su consulta. Por favor, contacte directamente a cudiinfo@gmail.com";
}

// --- HTML del panel ---
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración CUDI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="admin_panel.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=general">
                                <i class="bi bi-graph-up me-2"></i>
                                General
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=universidades">
                                <i class="bi bi-building me-2"></i>
                                Universidades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=carreras">
                                <i class="bi bi-mortarboard me-2"></i>
                                Carreras
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=inscripciones">
                                <i class="bi bi-file-earmark-text me-2"></i>
                                Inscripciones
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=coordinadores">
                                <i class="bi bi-people me-2"></i>
                                Coordinadores
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=respuestas">
                                <i class="bi bi-chat-dots me-2"></i>
                                Respuestas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=vista-previa">
                                <i class="bi bi-search me-2"></i>
                                Vista Previa
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="?tab=diplomaturas">
                                <i class="bi bi-award me-2"></i>
                                Diplomaturas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="#" data-bs-toggle="modal" data-bs-target="#modalCerrarSesion">
                                <i class="bi bi-box-arrow-right me-2"></i>
                                Cerrar Sesión
                            </a>
                        </li>
    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Panel de Administración CUDI</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle d-flex align-items-center" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="user-avatar me-2">
                                    <i class="bi bi-person-circle fs-5"></i>
                </div>
                                <div class="user-info text-start">
                                    <div class="user-name fw-bold"><?= htmlspecialchars($_SESSION['admin']) ?></div>
                                    <div class="user-role small text-muted">Administrador</div>
                                </div>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userDropdown">
                                <li><h6 class="dropdown-header">
                                    <i class="bi bi-person me-2"></i>Perfil de Usuario
                                </h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="?tab=general">
                                    <i class="bi bi-gear me-2"></i>Configuración
                                </a></li>
                                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalCerrarSesion">
                                    <i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión
                                </a></li>
                            </ul>
                        </div>
                    </div>
            </div>

                        <?php
                $tab = $_GET['tab'] ?? 'general';
                
                switch ($tab) {
                    case 'general':
                        include 'tabs/general.php';
                        break;
                    case 'universidades':
                        include 'tabs/universidades.php';
                        break;
                    case 'carreras':
                        include 'tabs/carreras.php';
                        break;
                    case 'inscripciones':
                        include 'tabs/inscripciones.php';
                        break;
                    case 'coordinadores':
                        include 'tabs/coordinadores.php';
                        break;
                    case 'respuestas':
                        include 'tabs/respuestas.php';
                        break;
                    case 'vista-previa':
                        include 'tabs/vista-previa.php';
                        break;
                    case 'diplomaturas':
                        include 'tabs/diplomaturas.php';
                        break;
                    default:
                        include 'tabs/general.php';
                }
                ?>
            </main>
        </div>
                </div>

    <!-- Modal de confirmación para cerrar sesión -->
    <div class="modal fade" id="modalCerrarSesion" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        ¿Cerrar sesión?
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    ¿Estás seguro de que deseas cerrar sesión?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>
                        Cancelar
                    </button>
                    <a href="?logout=1" class="btn btn-warning">
                        <i class="bi bi-box-arrow-right me-1"></i>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 