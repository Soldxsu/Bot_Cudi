<?php
header('Content-Type: application/json');
error_reporting(0);

try {
    // Verificar que se recibió la consulta
    if (!isset($_POST['consulta']) || empty($_POST['consulta'])) {
        echo json_encode(['error' => true, 'mensaje' => 'No se recibió consulta']);
        exit;
    }
    
    $consulta = $_POST['consulta'];
    
    // Incluir conexión
    if (!file_exists('conexion.php')) {
        echo json_encode(['error' => true, 'mensaje' => 'Archivo conexion.php no encontrado']);
        exit;
    }
    
    include 'conexion.php';
    
    if (!isset($conn)) {
        echo json_encode(['error' => true, 'mensaje' => 'Error de conexión a base de datos']);
        exit;
    }
    
    // Normalizar texto de consulta
    function normalizar($str) {
        $str = mb_strtolower($str, 'UTF-8');
        $str = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $str);
        return $str;
    }
    
    $consulta_normalizada = normalizar($consulta);

/**
 * Función para reemplazar variables dinámicas según el contexto detectado
 */
function reemplazarVariablesDinamicas($contenido, $carrera_detectada, $conn) {
    $contenido_procesado = $contenido;
    
    // Obtener información de la carrera si está disponible
    $carrera_id = null;
    $carrera_nombre = null;
    $universidad_id = null;
    
    if ($carrera_detectada && is_array($carrera_detectada)) {
        $carrera_id = $carrera_detectada['id'];
        $carrera_nombre = $carrera_detectada['nombre'];
        
        // Obtener universidad_id de la carrera
        $sql_univ = "SELECT universidad_id FROM carreras WHERE id = $carrera_id";
        $result_univ = mysqli_query($conn, $sql_univ);
        if ($result_univ && $univ_row = mysqli_fetch_assoc($result_univ)) {
            $universidad_id = $univ_row['universidad_id'];
        }
    }
    
    // Reemplazar {CARRERA}
    if (strpos($contenido_procesado, '{CARRERA}') !== false) {
        $contenido_procesado = str_replace('{CARRERA}', $carrera_nombre ?: 'la carrera consultada', $contenido_procesado);
    }
    
    // Reemplazar {FECHA} - Fechas de inscripciones
    if (strpos($contenido_procesado, '{FECHA}') !== false) {
        $fecha_reemplazo = 'Próximamente';
        
        if ($carrera_id) {
            $sql_fecha = "SELECT fecha_inicio, fecha_fin FROM inscripciones WHERE carrera_id = $carrera_id ORDER BY fecha_inicio DESC LIMIT 1";
            $result_fecha = mysqli_query($conn, $sql_fecha);
            
            if ($result_fecha && $fecha_row = mysqli_fetch_assoc($result_fecha)) {
                if (!empty($fecha_row['fecha_inicio']) && !empty($fecha_row['fecha_fin'])) {
                    $fecha_reemplazo = date('d/m/Y', strtotime($fecha_row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($fecha_row['fecha_fin']));
                }
            }
        }
        
        $contenido_procesado = str_replace('{FECHA}', $fecha_reemplazo, $contenido_procesado);
    }
    
    // Reemplazar {EMAIL_COORDINADOR}
    if (strpos($contenido_procesado, '{EMAIL_COORDINADOR}') !== false) {
        $email_coordinador = 'cudiinfo@gmail.com';
        
        if ($carrera_id) {
            $sql_coord = "SELECT email FROM coordinadores WHERE carrera_id = $carrera_id LIMIT 1";
            $result_coord = mysqli_query($conn, $sql_coord);
            
            if ($result_coord && $coord_row = mysqli_fetch_assoc($result_coord)) {
                $email_coordinador = $coord_row['email'];
            }
        }
        
        $contenido_procesado = str_replace('{EMAIL_COORDINADOR}', $email_coordinador, $contenido_procesado);
    }
    
    // Reemplazar {UNIVERSIDAD}
    if (strpos($contenido_procesado, '{UNIVERSIDAD}') !== false) {
        $universidad_nombre = 'CUDI';
        
        if ($universidad_id) {
            $sql_univ_nombre = "SELECT nombre FROM universidades WHERE id = $universidad_id";
            $result_univ_nombre = mysqli_query($conn, $sql_univ_nombre);
            
            if ($result_univ_nombre && $univ_nombre_row = mysqli_fetch_assoc($result_univ_nombre)) {
                $universidad_nombre = $univ_nombre_row['nombre'];
            }
        }
        
        $contenido_procesado = str_replace('{UNIVERSIDAD}', $universidad_nombre, $contenido_procesado);
    }
    
    // Reemplazar {FECHA_MATERIAS} - Para fechas de inicio de clases
    if (strpos($contenido_procesado, '{FECHA_MATERIAS}') !== false) {
        $fecha_materias = 'Por confirmar';
        
        if ($carrera_id) {
            // Buscar en una tabla de fechas de materias (si existe) o usar lógica específica
            $sql_materias = "SELECT fecha_inicio_clases FROM carreras WHERE id = $carrera_id";
            $result_materias = mysqli_query($conn, $sql_materias);
            
            if ($result_materias && $materias_row = mysqli_fetch_assoc($result_materias)) {
                if (!empty($materias_row['fecha_inicio_clases'])) {
                    $fecha_materias = date('d/m/Y', strtotime($materias_row['fecha_inicio_clases']));
                }
            }
        }
        
        $contenido_procesado = str_replace('{FECHA_MATERIAS}', $fecha_materias, $contenido_procesado);
    }
    
    // Reemplazar {FECHA_CONFIRMADA} - Para fechas confirmadas
    if (strpos($contenido_procesado, '{FECHA_CONFIRMADA}') !== false) {
        $fecha_confirmada = 'A confirmar';
        
        if ($carrera_id) {
            // Buscar fecha confirmada específica
            $sql_confirmada = "SELECT fecha_confirmada FROM inscripciones WHERE carrera_id = $carrera_id AND fecha_confirmada IS NOT NULL ORDER BY fecha_confirmada DESC LIMIT 1";
            $result_confirmada = mysqli_query($conn, $sql_confirmada);
            
            if ($result_confirmada && $confirmada_row = mysqli_fetch_assoc($result_confirmada)) {
                $fecha_confirmada = date('d/m/Y', strtotime($confirmada_row['fecha_confirmada']));
            }
        }
        
        $contenido_procesado = str_replace('{FECHA_CONFIRMADA}', $fecha_confirmada, $contenido_procesado);
    }
    
    return $contenido_procesado;
}
    
    // Buscar mensajes excluyendo palabras cortas cuando hay palabras largas que las contienen
    $palabras_encontradas_temp = [];
    $sql_temp = "SELECT pc.palabra, pc.mensaje_id, pc.es_absoluta, CHAR_LENGTH(pc.palabra) as longitud
                FROM palabras_clave pc 
                WHERE pc.activo = 1 
                AND '$consulta_normalizada' LIKE CONCAT('%', LOWER(pc.palabra), '%')
                ORDER BY CHAR_LENGTH(pc.palabra) DESC";
    
    $result_temp = mysqli_query($conn, $sql_temp);
    $palabras_validas = [];
    
    while ($temp_row = mysqli_fetch_assoc($result_temp)) {
        $palabra_actual = strtolower($temp_row['palabra']);
        $es_subcadena = false;
        
        // Verificar si esta palabra es subcadena de alguna palabra ya encontrada
        foreach ($palabras_validas as $palabra_valida) {
            if ($palabra_actual != $palabra_valida && strpos($palabra_valida, $palabra_actual) !== false) {
                $es_subcadena = true;
                break;
            }
        }
        
        if (!$es_subcadena) {
            $palabras_validas[] = $palabra_actual;
            $palabras_encontradas_temp[] = $temp_row;
        }
    }
    
    // Detectar si es consulta sobre inscripciones y determinar estado
    $es_consulta_inscripciones = false;
    $carrera_detectada = null;
    // Tokens de intención detectados directamente del texto (no depender de palabras_clave)
    $tokens_intencion_detectados = [];
    $tokens_intencion = ['inscripciones','inscripcion','preinscripciones','cbc'];
    foreach ($tokens_intencion as $tk) {
        if (strpos($consulta_normalizada, $tk) !== false) {
            $tokens_intencion_detectados[] = $tk;
        }
    }
    if (!empty($tokens_intencion_detectados)) {
        $es_consulta_inscripciones = true;
    } else {
        // Fallback: si la tabla de palabras clave lo detectó
        foreach ($palabras_encontradas_temp as $palabra_data) {
            $palabra_lower = strtolower($palabra_data['palabra']);
            if (in_array($palabra_lower, $tokens_intencion, true)) {
                $tokens_intencion_detectados[] = $palabra_lower;
                $es_consulta_inscripciones = true;
                break;
            }
        }
    }
    
    // Si es consulta de inscripciones, detectar carrera y verificar estado
    if ($es_consulta_inscripciones) {
        // 1) Derivar tokens de la consulta (aplicar normalización y stemming básico español)
        $tokens_consulta = preg_split('/\s+/', $consulta_normalizada);
        $tokens_consulta = array_values(array_filter($tokens_consulta));
        $tokens_norm = [];
        foreach ($tokens_consulta as $tk0) {
            $t = $tk0;
            // stemming simple: quitar sufijos plurales comunes 'es' o 's'
            if (strlen($t) > 5 && substr($t, -2) === 'es') {
                $t = substr($t, 0, -2);
            } elseif (strlen($t) > 4 && substr($t, -1) === 's') {
                $t = substr($t, 0, -1);
            }
            $tokens_norm[] = $t;
        }
        $tokens_genericos = ['inscripciones','inscripcion','preinscripciones','preinscripcion','cbc'];
        $tokens_carrera = array_values(array_filter($tokens_norm, function($t) use ($tokens_genericos){ return $t !== '' && !in_array($t, $tokens_genericos, true); }));

        // 2) Intentar detectar carrera por clave de coordinador (tokens específicos)
        if (!$carrera_detectada && !empty($tokens_carrera)) {
            $tokens_esc = [];
            foreach ($tokens_carrera as $tk) { $tokens_esc[] = "'" . mysqli_real_escape_string($conn, $tk) . "'"; }
            $in_list = implode(',', $tokens_esc);
            $sql_coord = "SELECT c.carrera_id FROM coordinadores c WHERE c.clave IN ($in_list) LIMIT 1";
            if ($res_coord = mysqli_query($conn, $sql_coord)) {
                if ($rowc = mysqli_fetch_assoc($res_coord)) {
                    $cid = (int)$rowc['carrera_id'];
                    $res_car = mysqli_query($conn, "SELECT id, nombre FROM carreras WHERE id=$cid");
                    if ($res_car && ($crow = mysqli_fetch_assoc($res_car))) { $carrera_detectada = $crow; }
                }
            }
        }

        // 3) Intentar detectar carrera por coincidencia parcial en nombre
        if (!$carrera_detectada) {
            $sql_carreras = "SELECT id, nombre FROM carreras";
            $result_carreras = mysqli_query($conn, $sql_carreras);
            while ($carrera_row = mysqli_fetch_assoc($result_carreras)) {
                $carr_norm = normalizar($carrera_row['nombre']);
                foreach (($tokens_carrera ?: $tokens_consulta) as $tk) {
                    if ($tk && strlen($tk) > 3 && strpos($carr_norm, $tk) !== false) {
                        $carrera_detectada = $carrera_row;
                        break 2;
                    }
                }
            }
        }

        // Verificar estado de inscripciones para esa carrera
        $inscripciones_abiertas = false;
        $mensaje_mapeado_id = null;
        $cols_map_disponibles = false;
        if ($carrera_detectada) {
            $sql_inscripciones = "SELECT estado FROM inscripciones WHERE carrera_id = {$carrera_detectada['id']} AND estado = 'abierta'";
            $result_inscripciones = mysqli_query($conn, $sql_inscripciones);
            $inscripciones_abiertas = mysqli_num_rows($result_inscripciones) > 0;
            
            // Debug: agregar información para verificar
            error_log("Carrera detectada: " . $carrera_detectada['nombre'] . " (ID: " . $carrera_detectada['id'] . ")");
            error_log("Inscripciones abiertas: " . ($inscripciones_abiertas ? "SÍ" : "NO"));

            // Debug adicional para fechas
            $sql_debug_fecha = "SELECT fecha_inicio, fecha_fin FROM inscripciones WHERE carrera_id = {$carrera_detectada['id']}";
            $result_debug = mysqli_query($conn, $sql_debug_fecha);
            if ($result_debug && $debug_row = mysqli_fetch_assoc($result_debug)) {
                error_log("Fechas en BD - Inicio: " . $debug_row['fecha_inicio'] . ", Fin: " . $debug_row['fecha_fin']);
            }

            // Intentar usar mapeo explícito a mensajes si existen las columnas en la tabla
            if ($res_col1 = mysqli_query($conn, "SHOW COLUMNS FROM inscripciones LIKE 'mensaje_abiertas_id'")) {
                $cols_map_disponibles = mysqli_num_rows($res_col1) > 0;
                if ($cols_map_disponibles) {
                    $res_col2 = mysqli_query($conn, "SHOW COLUMNS FROM inscripciones LIKE 'mensaje_cerradas_id'");
                    $cols_map_disponibles = $cols_map_disponibles && $res_col2 && mysqli_num_rows($res_col2) > 0;
                }
            }
            if ($cols_map_disponibles) {
                $res_map = mysqli_query($conn, "SELECT mensaje_abiertas_id, mensaje_cerradas_id FROM inscripciones WHERE carrera_id = {$carrera_detectada['id']} ORDER BY id DESC LIMIT 1");
                if ($res_map && ($row_map = mysqli_fetch_assoc($res_map))) {
                    if ($inscripciones_abiertas && !empty($row_map['mensaje_abiertas_id'])) {
                        $mensaje_mapeado_id = (int)$row_map['mensaje_abiertas_id'];
                    } elseif (!$inscripciones_abiertas && !empty($row_map['mensaje_cerradas_id'])) {
                        $mensaje_mapeado_id = (int)$row_map['mensaje_cerradas_id'];
                    }
                }
            }
        }
        
        // Seleccionar mensaje según estado: PRIMERO por palabras clave asociadas, luego patrón
        // Si hay mapeo explícito, usarlo primero
        if ($mensaje_mapeado_id) {
            $mejor_mensaje = $mensaje_mapeado_id;
        } elseif ($inscripciones_abiertas) {
            $mejor_mensaje = null;
            // A) Priorizar mensajes vinculados a palabras_clave específicas de carrera
            if ($carrera_detectada && !empty($tokens_carrera)) {
                $tokens_esc = [];
                foreach ($tokens_carrera as $tk) { $tokens_esc[] = "'" . mysqli_real_escape_string($conn, $tk) . "'"; }
                $in_list = implode(',', $tokens_esc);
                $filtro_carrera = '';
                if ($carrera_detectada) {
                    $carr_tit = strtoupper(str_replace(' ', '_', $carrera_detectada['nombre']));
                    $filtro_carrera = " AND UPPER(m.titulo) LIKE '%$carr_tit%'";
                }
                $sql_msg_kw = "SELECT m.id FROM mensajes m JOIN palabras_clave p ON p.mensaje_id=m.id WHERE m.activo=1 AND p.activo=1 AND p.palabra IN ($in_list) AND UPPER(m.titulo) LIKE '%INSCRIPCIONES%' AND UPPER(m.titulo) LIKE '%ABIERTAS%' $filtro_carrera ORDER BY p.prioridad ASC, m.id ASC LIMIT 1";
                if ($res_kw = mysqli_query($conn, $sql_msg_kw)) { if ($rkw = mysqli_fetch_assoc($res_kw)) { $mejor_mensaje = $rkw['id']; } }
            }
            // 1) Intentar específico por carrera
            if (!$mejor_mensaje && $carrera_detectada) {
                $carrera_normalizada_titulo = strtoupper(str_replace(' ', '_', $carrera_detectada['nombre']));
                $sql_mensaje_carrera = "SELECT id FROM mensajes WHERE activo=1 AND UPPER(titulo) LIKE '%INSCRIPCIONES%' AND UPPER(titulo) LIKE '%ABIERTAS%' AND UPPER(titulo) LIKE '%{$carrera_normalizada_titulo}%' ORDER BY id ASC LIMIT 1";
                if ($result_mensaje = mysqli_query($conn, $sql_mensaje_carrera)) {
                    if ($mensaje_row = mysqli_fetch_assoc($result_mensaje)) {
                        $mejor_mensaje = $mensaje_row['id'];
                    }
                }
            }
            // 2) Fallback genérico ABIERTAS
            if (!$mejor_mensaje && $carrera_detectada) {
                $sql_mensaje_abiertas = "SELECT id FROM mensajes WHERE activo=1 AND UPPER(titulo) LIKE '%INSCRIPCIONES%' AND UPPER(titulo) LIKE '%ABIERTAS%' ORDER BY id ASC LIMIT 1";
                if ($result_mensaje2 = mysqli_query($conn, $sql_mensaje_abiertas)) {
                    if ($mensaje_row2 = mysqli_fetch_assoc($result_mensaje2)) {
                        $mejor_mensaje = $mensaje_row2['id'];
                    }
                }
            }
            // 3) Si no existe ninguno, mantener null (se manejará más abajo)
        } else {
            $mejor_mensaje = null;
            // A) Priorizar mensajes por palabras clave específicas
            if ($carrera_detectada && !empty($tokens_carrera)) {
                $tokens_esc = [];
                foreach ($tokens_carrera as $tk) { $tokens_esc[] = "'" . mysqli_real_escape_string($conn, $tk) . "'"; }
                $in_list = implode(',', $tokens_esc);
                $filtro_carrera = '';
                if ($carrera_detectada) {
                    $carr_tit = strtoupper(str_replace(' ', '_', $carrera_detectada['nombre']));
                    $filtro_carrera = " AND UPPER(m.titulo) LIKE '%$carr_tit%'";
                }
                $sql_msg_kw = "SELECT m.id FROM mensajes m JOIN palabras_clave p ON p.mensaje_id=m.id WHERE m.activo=1 AND p.activo=1 AND p.palabra IN ($in_list) AND UPPER(m.titulo) LIKE '%INSCRIPCIONES%' AND UPPER(m.titulo) LIKE '%CERRADAS%' $filtro_carrera ORDER BY p.prioridad ASC, m.id ASC LIMIT 1";
                if ($res_kw = mysqli_query($conn, $sql_msg_kw)) { if ($rkw = mysqli_fetch_assoc($res_kw)) { $mejor_mensaje = $rkw['id']; } }
            }
            // Buscar por patrón CERRADAS
            if ($carrera_detectada) {
                $sql_mensaje_cerradas = "SELECT id FROM mensajes WHERE activo=1 AND UPPER(titulo) LIKE '%INSCRIPCIONES%' AND UPPER(titulo) LIKE '%CERRADAS%' ORDER BY id ASC LIMIT 1";
                if ($result_mensaje3 = mysqli_query($conn, $sql_mensaje_cerradas)) {
                    if ($mensaje_row3 = mysqli_fetch_assoc($result_mensaje3)) {
                        $mejor_mensaje = $mensaje_row3['id'];
                    }
                }
            }
            // Fallback último al ID 4 si existe
            if (!$mejor_mensaje && $carrera_detectada) {
                $mejor_mensaje = 4;
            }
        }
        $mejor_score = 1000; // Score alto para inscripciones

        // Si no se encontró mensaje en la base, generar respuesta dinámica automática
        if (!$mejor_mensaje && $carrera_detectada) {
            // Construir contenido dinámico sin depender de 'mensajes'
            $contenido_base = '';
            if ($inscripciones_abiertas) {
                $contenido_base = "Estimado/a:\n\nLas inscripciones para la carrera de {CARRERA} están abiertas del {FECHA}. Ante dudas, puede escribir al coordinador: {EMAIL_COORDINADOR}.\n\nSaludos cordiales,\nGestión estudiantil CUDI.";
                $titulo_auto = 'INSCRIPCIONES ABIERTAS - ' . $carrera_detectada['nombre'];
            } else {
                $contenido_base = "Estimado/a:\n\nLas inscripciones para la carrera de {CARRERA} estuvieron vigentes hasta el {FECHA}. Deberá aguardar a la próxima instancia de inscripciones. Le recomendamos consultar www.cudi.ar o Instagram https://www.instagram.com/cudi.oficial/.\n\nSaludos cordiales,\nGestión estudiantil CUDI.";
                $titulo_auto = 'INSCRIPCIONES CERRADAS - ' . $carrera_detectada['nombre'];
            }

            // Reemplazo de variables dinámicas
            $respuesta_auto = reemplazarVariablesDinamicas($contenido_base, $carrera_detectada, $conn);

            // Palabras clave a mostrar: tokens intención + token de carrera
            $palabras_encontradas = $tokens_intencion_detectados;
            // Agregar token por carrera (ej. 'programacion', 'alimentos', etc.) si aparece en el nombre de la carrera
            $tokens_relevantes = ['enfermeria','alimentos','biotecnologia','programacion','videojuegos','obstetricia','diseno','industrial','cbc','cpu','ciu'];
            $carrera_norm = normalizar($carrera_detectada['nombre']);
            foreach ($tokens_relevantes as $tk) {
                if (strpos($carrera_norm, $tk) !== false && !in_array($tk, $palabras_encontradas, true)) {
                    $palabras_encontradas[] = $tk;
                }
            }

            echo json_encode([
                'error' => false,
                'mensaje_encontrado' => true,
                'consulta' => $consulta,
                'mensaje_titulo' => $titulo_auto,
                'contenido_original' => $contenido_base,
                'respuesta' => $respuesta_auto,
                'palabras_clave' => $palabras_encontradas,
                'score' => $mejor_score,
                'mensaje_tipo' => 2
            ]);
            exit;
        }
    } else {
        // Lógica original para otros mensajes
        $mensajes_candidatos = [];
        foreach ($palabras_encontradas_temp as $palabra_data) {
            $mensaje_id = $palabra_data['mensaje_id'];
            if (!isset($mensajes_candidatos[$mensaje_id])) {
                $mensajes_candidatos[$mensaje_id] = [
                    'absolutas' => 0,
                    'secundarias' => 0,
                    'max_longitud' => 0
                ];
            }
            
            if ($palabra_data['es_absoluta'] == 1) {
                $mensajes_candidatos[$mensaje_id]['absolutas']++;
            } else {
                $mensajes_candidatos[$mensaje_id]['secundarias']++;
            }
            
            $mensajes_candidatos[$mensaje_id]['max_longitud'] = max(
                $mensajes_candidatos[$mensaje_id]['max_longitud'], 
                $palabra_data['longitud']
            );
        }
        
        // Encontrar el mejor mensaje
        $mejor_mensaje = null;
        $mejor_score = -1;
        foreach ($mensajes_candidatos as $mensaje_id => $stats) {
            $score = ($stats['absolutas'] * 100) + ($stats['max_longitud'] * 10) + ($stats['secundarias'] * 5);
            if ($score > $mejor_score) {
                $mejor_score = $score;
                $mejor_mensaje = $mensaje_id;
            }
        }
    }
    
    if ($mejor_mensaje) {
        $sql = "SELECT m.id, m.titulo, m.contenido, m.tipo_mensaje_id 
                FROM mensajes m 
                WHERE m.id = $mejor_mensaje AND m.activo = 1";
    } else {
        // Si llegamos aquí sin mejor_mensaje (p.ej. no se detectó carrera) devolver 'no encontrado' controlado
        echo json_encode([
            'error' => false,
            'mensaje_encontrado' => false,
            'consulta' => $consulta,
            'respuesta' => 'No se encontró ningún mensaje que coincida con las palabras clave de la consulta.'
        ]);
        exit;
    }
    
    $result = mysqli_query($conn, $sql);
    if ($result && $row = mysqli_fetch_assoc($result)) {
        // Usar las palabras válidas ya filtradas + tokens de intención detectados
        $palabras_encontradas = [];
        foreach ($palabras_encontradas_temp as $palabra_data) {
            if ($row['id'] && $palabra_data['mensaje_id'] == $row['id']) {
                $palabras_encontradas[] = $palabra_data['palabra'];
            }
        }
        // Añadir tokens de intención detectados si no están
        foreach ($tokens_intencion_detectados as $tkd) {
            if (!in_array($tkd, $palabras_encontradas, true)) {
                $palabras_encontradas[] = $tkd;
            }
        }
        
        // Calcular score basado en el mejor mensaje encontrado
        $score = $mejor_score;
        
        // Reemplazar variables en el contenido
        $respuesta_final = $row['contenido'];
        
        // La carrera ya fue detectada anteriormente con ID completo, no redefinir
        
        // Sistema de reemplazo de variables dinámicas
        $respuesta_final = reemplazarVariablesDinamicas($respuesta_final, $carrera_detectada, $conn);
        
        // Los mensajes específicos ya tienen los datos reales, solo mantener {FECHA}
        
        echo json_encode([
            'error' => false,
            'mensaje_encontrado' => true,
            'consulta' => $consulta,
            'mensaje_titulo' => $row['titulo'],
            'contenido_original' => $row['contenido'],
            'respuesta' => $respuesta_final,
            'palabras_clave' => $palabras_encontradas,
            'score' => $score,
            'mensaje_tipo' => $row['tipo_mensaje_id']
        ]);
        exit;
    }
    
    // Si no encuentra mensaje específico
    echo json_encode([
        'error' => false,
        'mensaje_encontrado' => false,
        'consulta' => $consulta,
        'respuesta' => 'No se encontró ningún mensaje que coincida con las palabras clave de la consulta.'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => true, 'mensaje' => 'Error: ' . $e->getMessage()]);
}
?>
