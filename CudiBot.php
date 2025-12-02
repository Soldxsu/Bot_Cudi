<?php
require_once 'config.php';
require_once 'conexion.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class CudiBot {
    private $imap;
    private $keywords;
    private $conn;

    public function __construct($keywords) {
        $this->keywords = $keywords;
        $this->conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$this->conn) {
            throw new Exception('Error al conectar con la base de datos: ' . mysqli_connect_error());
        }
        mysqli_set_charset($this->conn, 'utf8');
        $this->connect();
    }

    public function normalizar($str) {
        $str = mb_strtolower($str, 'UTF-8');
        $str = strtr($str, [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
            'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ñ'=>'n'
        ]);
        return mb_strtoupper($str, 'UTF-8');
    }

    private function connect() {
        $this->imap = imap_open(IMAP_SERVER, IMAP_USERNAME, IMAP_PASSWORD);
        if (!$this->imap) {
            throw new Exception('Error al conectar con el servidor de correo: ' . imap_last_error());
        }
    }

    private function getMensaje($id) {
        $id = (int)$id;
        $sql = "SELECT contenido FROM mensajes WHERE id = $id AND activo = 1";
        $result = mysqli_query($this->conn, $sql);
        $row = mysqli_fetch_assoc($result);
        return $row ? $row['contenido'] : null;
    }

    private function getAllActiveMessagesForKeywordMatching() {
        $sql = "SELECT m.id, m.titulo, m.contenido, m.tipo_mensaje_id 
                FROM mensajes m 
                JOIN palabras_clave pc ON m.id = pc.mensaje_id 
                WHERE m.activo = 1 AND pc.activo = 1 
                GROUP BY m.id 
                ORDER BY m.id ASC";
        $result = mysqli_query($this->conn, $sql);
        $messages = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $messages[] = $row;
        }
        return $messages;
    }

    private function getPalabrasClavePorMensaje($mensaje_id) {
        $mensaje_id = (int)$mensaje_id;
        $sql = "SELECT palabra, es_absoluta, prioridad FROM palabras_clave 
                WHERE mensaje_id = $mensaje_id AND activo = 1 
                ORDER BY es_absoluta DESC, prioridad ASC, palabra ASC";
        $result = mysqli_query($this->conn, $sql);
        $palabras = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $palabras[] = $row;
        }
        return $palabras;
    }

    public function buscarMensajePorPalabrasClave($text) {
        // Obtener todas las palabras clave activas
        $sql = "SELECT pc.*, m.id as mensaje_id, m.titulo, m.contenido, m.tipo_mensaje_id 
                FROM palabras_clave pc 
                JOIN mensajes m ON pc.mensaje_id = m.id 
                WHERE pc.activo = 1 AND m.activo = 1 
                ORDER BY pc.es_absoluta DESC, pc.prioridad ASC, pc.palabra ASC";
        $result = mysqli_query($this->conn, $sql);
        
        $mensajes_candidatos = [];
        $text_normalizado = $this->normalizar($text);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $palabra_normalizada = $this->normalizar($row['palabra']);
            
            // Verificar si la palabra clave está en el texto
            if (mb_strpos($text_normalizado, $palabra_normalizada) !== false) {
                $mensaje_id = $row['mensaje_id'];
                
                if (!isset($mensajes_candidatos[$mensaje_id])) {
                    $mensajes_candidatos[$mensaje_id] = [
                        'mensaje' => $row,
                        'palabras_encontradas' => [],
                        'puntuacion' => 0,
                        'palabras_absolutas' => 0,
                        'palabras_secundarias' => 0
                    ];
                }
                
                $mensajes_candidatos[$mensaje_id]['palabras_encontradas'][] = $row['palabra'];
                
                // Calcular puntuación
                if ($row['es_absoluta']) {
                    $mensajes_candidatos[$mensaje_id]['palabras_absolutas']++;
                    $mensajes_candidatos[$mensaje_id]['puntuacion'] += 10; // Palabras absolutas tienen más peso
                } else {
                    $mensajes_candidatos[$mensaje_id]['palabras_secundarias']++;
                    $mensajes_candidatos[$mensaje_id]['puntuacion'] += 5; // Palabras secundarias
                }
                
                // Bonus por prioridad
                $mensajes_candidatos[$mensaje_id]['puntuacion'] += (4 - $row['prioridad']); // Prioridad 1 = +3, Prioridad 2 = +2, etc.
            }
        }
        
        // Ordenar por puntuación (mayor a menor)
        uasort($mensajes_candidatos, function($a, $b) {
            if ($a['puntuacion'] !== $b['puntuacion']) {
                return $b['puntuacion'] - $a['puntuacion'];
            }
            // Si tienen la misma puntuación, priorizar los que tienen palabras absolutas
            if ($a['palabras_absolutas'] !== $b['palabras_absolutas']) {
                return $b['palabras_absolutas'] - $a['palabras_absolutas'];
            }
            // Si tienen las mismas palabras absolutas, priorizar los que tienen más palabras secundarias
            return $b['palabras_secundarias'] - $a['palabras_secundarias'];
        });
        
        // Devolver el mejor candidato
        if (!empty($mensajes_candidatos)) {
            $mejor_candidato = reset($mensajes_candidatos);
            return $mejor_candidato['mensaje'];
        }
        
        return null;
    }

    private function getCoordinadorPorCarrera($carrera_nombre) {
        $carrera_nombre = mysqli_real_escape_string($this->conn, $carrera_nombre);
        $sql = "SELECT c.email FROM coordinadores c JOIN carreras ca ON c.carrera_id = ca.id WHERE ca.nombre = '$carrera_nombre' LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        $row = mysqli_fetch_assoc($result);
        return $row ? $row['email'] : null;
    }

    private function getCoordinadorPorClave($clave) {
        if (!$clave) return null;
        $clave = mysqli_real_escape_string($this->conn, $clave);
        $sql = "SELECT email FROM coordinadores WHERE UPPER(clave) = '" . mysqli_real_escape_string($this->conn, strtoupper($clave)) . "' LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        $row = mysqli_fetch_assoc($result);
        return $row ? $row['email'] : null;
    }

    private function findCoordinadorClaveInText($text_normalizado) {
        // text_normalizado ya debe estar pasado por normalizar()
        $sql = "SELECT clave FROM coordinadores";
        $result = mysqli_query($this->conn, $sql);
        while ($row = mysqli_fetch_assoc($result)) {
            $clave_norm = $this->normalizar($row['clave']);
            if ($clave_norm && mb_strpos($text_normalizado, $clave_norm) !== false) {
                return $row['clave'];
            }
        }
        return null;
    }

    private function getInscripcionPorCarrera($carrera_nombre) {
        $carrera_nombre = mysqli_real_escape_string($this->conn, $carrera_nombre);
        // Solo columnas existentes en inscripciones. Alias NULL para compatibilidad en capas superiores
        $sql = "SELECT i.estado, i.fecha_inicio, i.fecha_fin, NULL AS requisitos, NULL AS costo, NULL AS info_mayores_25
                FROM inscripciones i JOIN carreras ca ON i.carrera_id = ca.id
                WHERE ca.nombre = '$carrera_nombre' LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        return mysqli_fetch_assoc($result);
    }

    private function getPreadmisiones() {
        $sql = "SELECT p.nombre AS preadmision_nombre, u.nombre AS universidad_nombre, p.estado, p.fecha_inicio, p.fecha_fin FROM preadmisiones p JOIN universidades u ON p.universidad_id = u.id WHERE p.estado = 'abierta' ORDER BY p.fecha_inicio ASC";
        $result = mysqli_query($this->conn, $sql);
        $preadmisiones = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $preadmisiones[] = $row;
        }
        return $preadmisiones;
    }

    private function replaceVariables($text, $vars = []) {
        foreach ($vars as $key => $value) {
            $text = str_replace('{' . strtoupper($key) . '}', $value, $text);
        }
        return $text;
    }

    private function replaceVariablesInMessage($mensaje_encontrado, $text = '') {
        $response_content = $mensaje_encontrado['contenido'];
        
        // Si no hay variables para reemplazar, devolver el contenido original
        if (mb_strpos($response_content, '{') === false) {
            return $response_content;
        }
        
        $vars = [];
        $titulo = $mensaje_encontrado['titulo'];
        $text_normalizado = $this->normalizar($text);
        
        // SISTEMA AUTOMÁTICO DE VARIABLES - Detecta automáticamente qué variables necesita
        
        // Variable {FECHA} - Busca fechas inteligentemente
        if (mb_strpos($response_content, '{FECHA}') !== false) {
            $fecha_encontrada = $this->buscarFechaPorTitulo($titulo);
            if (!$fecha_encontrada) {
                // Si no encuentra por título, buscar por carrera detectada en el texto
                $carrera_detectada = $this->findCarreraInText($text_normalizado);
                if ($carrera_detectada) {
                    $fecha_encontrada = $this->buscarFechaPorCarrera($carrera_detectada);
                }
            }
            $vars['FECHA'] = $fecha_encontrada ?: 'Próximamente';
        }
        
        // Variable {CARRERA} - Detecta carrera automáticamente
        if (mb_strpos($response_content, '{CARRERA}') !== false) {
            $carrera_nombre = $this->findCarreraInText($text_normalizado);
            if ($carrera_nombre) {
                $vars['CARRERA'] = $carrera_nombre;
            } else {
                // Si no detecta carrera en el texto, buscar por palabras clave del título
                $carrera_nombre = $this->findCarreraInText($this->normalizar($titulo));
                $vars['CARRERA'] = $carrera_nombre ?: 'la carrera consultada';
            }
        }
        
        // Variable {EMAIL_COORDINADOR} - Busca coordinador automáticamente (primero por clave, luego por carrera)
        if (mb_strpos($response_content, '{EMAIL_COORDINADOR}') !== false) {
            // Intentar por clave de coordinador presente en el texto
            $clave_coord = $this->findCoordinadorClaveInText($text_normalizado);
            $email = $clave_coord ? $this->getCoordinadorPorClave($clave_coord) : null;
            if (!$email) {
                // Fallback: detectar por carrera
                $carrera_nombre = $this->findCarreraInText($text_normalizado) ?: $this->findCarreraInText($this->normalizar($titulo));
                $email = $carrera_nombre ? $this->getCoordinadorPorCarrera($carrera_nombre) : null;
            }
            $vars['EMAIL_COORDINADOR'] = $email ?: 'cudiinfo@gmail.com';
        }
        
        // Variable {REQUISITOS} - Busca requisitos por carrera
        if (mb_strpos($response_content, '{REQUISITOS}') !== false) {
            $carrera_nombre = $this->findCarreraInText($text_normalizado) ?: $this->findCarreraInText($this->normalizar($titulo));
            $requisitos = $carrera_nombre ? $this->getRequisitosPorCarrera($carrera_nombre) : null;
            $vars['REQUISITOS'] = $requisitos ?: 'Consultar en www.cudi.ar';
        }
        
        // Variable {COSTO} - Busca costo por carrera
        if (mb_strpos($response_content, '{COSTO}') !== false) {
            $carrera_nombre = $this->findCarreraInText($text_normalizado) ?: $this->findCarreraInText($this->normalizar($titulo));
            $costo = $carrera_nombre ? $this->getCostoPorCarrera($carrera_nombre) : null;
            $vars['COSTO'] = $costo ?: 'Gratuita';
        }
        
        // Variable {UNIVERSIDAD} - Detecta universidad automáticamente
        if (mb_strpos($response_content, '{UNIVERSIDAD}') !== false) {
            $universidad = $this->findUniversidadInText($text_normalizado) ?: $this->findUniversidadInText($this->normalizar($titulo));
            $vars['UNIVERSIDAD'] = $universidad ?: 'la universidad correspondiente';
        }
        
        // Variable {LISTADO_TITULOS} - Lista todos los títulos disponibles
        if (mb_strpos($response_content, '{LISTADO_TITULOS}') !== false) {
            $vars['LISTADO_TITULOS'] = $this->getTitulosMensajesActivos();
        }
        
        // Variables de fechas específicas para inicio de clases
        if (mb_strpos($response_content, '{FECHA_MATERIAS}') !== false || mb_strpos($response_content, '{FECHA_CONFIRMADA}') !== false) {
            $carrera_nombre = $this->findCarreraInText($text_normalizado) ?: $this->findCarreraInText($this->normalizar($titulo));
            if ($carrera_nombre) {
                $inicio_clases = $this->getInicioClasesPorCarrera($carrera_nombre);
                if ($inicio_clases) {
                    $vars['FECHA_MATERIAS'] = $inicio_clases['fecha_materias'] ? date('d/m/Y', strtotime($inicio_clases['fecha_materias'])) : 'A confirmar';
                    $vars['FECHA_CONFIRMADA'] = $inicio_clases['fecha_confirmada'] ? date('d/m/Y', strtotime($inicio_clases['fecha_confirmada'])) : 'A confirmar';
                }
            }
        }
        
        return $this->replaceVariables($response_content, $vars);
    }
    
    private function buscarFechaPorTitulo($titulo) {
        $titulo_normalizado = $this->normalizar($titulo);
        
        // MAPEO AUTOMÁTICO INTELIGENTE - No requiere hardcodear títulos
        
        // 1. Buscar directamente por coincidencia de palabras clave del título con preadmisiones
        $palabras_titulo = explode(' ', $titulo_normalizado);
        foreach ($palabras_titulo as $palabra) {
            if (strlen($palabra) >= 3) { // Solo palabras significativas
                $sql = "SELECT fecha_inicio, fecha_fin FROM preadmisiones WHERE UPPER(nombre) LIKE '%" . mysqli_real_escape_string($this->conn, strtoupper($palabra)) . "%' AND estado = 'abierta' ORDER BY fecha_inicio ASC LIMIT 1";
                $result = mysqli_query($this->conn, $sql);
                if ($result && $row = mysqli_fetch_assoc($result)) {
                    if ($row['fecha_inicio'] && $row['fecha_fin']) {
                        return date('d/m/Y', strtotime($row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($row['fecha_fin']));
                    } elseif ($row['fecha_inicio']) {
                        return date('d/m/Y', strtotime($row['fecha_inicio']));
                    }
                }
            }
        }
        
        // 2. Buscar por universidad mencionada en el título
        $sql_universidades = "SELECT nombre FROM universidades";
        $result_unis = mysqli_query($this->conn, $sql_universidades);
        while ($uni = mysqli_fetch_assoc($result_unis)) {
            $uni_normalizada = $this->normalizar($uni['nombre']);
            if (mb_strpos($titulo_normalizado, $uni_normalizada) !== false) {
                // Buscar preadmisiones de esta universidad
                $sql = "SELECT p.fecha_inicio, p.fecha_fin FROM preadmisiones p 
                        JOIN universidades u ON p.universidad_id = u.id 
                        WHERE UPPER(u.nombre) = '" . mysqli_real_escape_string($this->conn, strtoupper($uni['nombre'])) . "' 
                        AND p.estado = 'abierta' ORDER BY p.fecha_inicio ASC LIMIT 1";
                $result = mysqli_query($this->conn, $sql);
                if ($result && $row = mysqli_fetch_assoc($result)) {
                    if ($row['fecha_inicio'] && $row['fecha_fin']) {
                        return date('d/m/Y', strtotime($row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($row['fecha_fin']));
                    }
                }
            }
        }
        
        // 3. Si es sobre inscripciones/preinscripciones, buscar por carrera detectada
        if (mb_strpos($titulo_normalizado, $this->normalizar('PREINSCRIPCIONES')) !== false ||
            mb_strpos($titulo_normalizado, $this->normalizar('INSCRIPCIONES')) !== false) {
            
            // Buscar carrera mencionada en el título
            $sql_carreras = "SELECT nombre FROM carreras";
            $result_carreras = mysqli_query($this->conn, $sql_carreras);
            while ($carrera = mysqli_fetch_assoc($result_carreras)) {
                $carrera_normalizada = $this->normalizar($carrera['nombre']);
                if (mb_strpos($titulo_normalizado, $carrera_normalizada) !== false) {
                    // Buscar inscripción de esta carrera
                    $sql = "SELECT i.fecha_inicio, i.fecha_fin FROM inscripciones i 
                            JOIN carreras c ON i.carrera_id = c.id 
                            WHERE UPPER(c.nombre) = '" . mysqli_real_escape_string($this->conn, strtoupper($carrera['nombre'])) . "' 
                            AND i.estado = 'abierta' ORDER BY i.fecha_inicio ASC LIMIT 1";
                    $result = mysqli_query($this->conn, $sql);
                    if ($result && $row = mysqli_fetch_assoc($result)) {
                        if ($row['fecha_inicio'] && $row['fecha_fin']) {
                            return date('d/m/Y', strtotime($row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($row['fecha_fin']));
                        }
                    }
                }
            }
            
            // Si no encuentra carrera específica, buscar cualquier inscripción abierta
            $sql = "SELECT i.fecha_inicio, i.fecha_fin FROM inscripciones i WHERE i.estado = 'abierta' ORDER BY i.fecha_inicio ASC LIMIT 1";
            $result = mysqli_query($this->conn, $sql);
            if ($result && $row = mysqli_fetch_assoc($result)) {
                if ($row['fecha_inicio'] && $row['fecha_fin']) {
                    return date('d/m/Y', strtotime($row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($row['fecha_fin']));
                }
            }
        }
        
        return null;
    }
    
    private function getPalabrasClaveEncontradas($text, $mensaje_id) {
        $palabras_encontradas = [];
        $text_normalizado = $this->normalizar($text);
        
        $sql = "SELECT palabra FROM palabras_clave WHERE mensaje_id = $mensaje_id AND activo = 1";
        $result = mysqli_query($this->conn, $sql);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $palabra_normalizada = $this->normalizar($row['palabra']);
            if (mb_strpos($text_normalizado, $palabra_normalizada) !== false) {
                $palabras_encontradas[] = $row['palabra'];
            }
        }
        
        return $palabras_encontradas;
    }

    private function findCarreraInText($text) {
        $sql = "SELECT nombre FROM carreras";
        $result = mysqli_query($this->conn, $sql);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $carrera_normalizada = $this->normalizar($row['nombre']);
            if (mb_strpos($text, $carrera_normalizada) !== false) {
                return $row['nombre'];
            }
        }
        
        return null;
    }
    
    private function findUniversidadInText($text) {
        $sql = "SELECT nombre FROM universidades";
        $result = mysqli_query($this->conn, $sql);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $universidad_normalizada = $this->normalizar($row['nombre']);
            if (mb_strpos($text, $universidad_normalizada) !== false) {
                return $row['nombre'];
            }
        }
        
        return null;
    }
    
    private function buscarFechaPorCarrera($carrera_nombre) {
        // Buscar inscripciones abiertas para esta carrera
        $sql = "SELECT i.fecha_inicio, i.fecha_fin FROM inscripciones i 
                JOIN carreras c ON i.carrera_id = c.id 
                WHERE UPPER(c.nombre) = '" . mysqli_real_escape_string($this->conn, strtoupper($carrera_nombre)) . "' 
                AND i.estado = 'abierta' ORDER BY i.fecha_inicio ASC LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        if ($result && $row = mysqli_fetch_assoc($result)) {
            if ($row['fecha_inicio'] && $row['fecha_fin']) {
                return date('d/m/Y', strtotime($row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($row['fecha_fin']));
            }
        }
        
        // Si no encuentra inscripciones, buscar preadmisiones relacionadas
        $sql = "SELECT p.fecha_inicio, p.fecha_fin FROM preadmisiones p 
                JOIN carreras c ON p.carrera_id = c.id 
                WHERE UPPER(c.nombre) = '" . mysqli_real_escape_string($this->conn, strtoupper($carrera_nombre)) . "' 
                AND p.estado = 'abierta' ORDER BY p.fecha_inicio ASC LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        if ($result && $row = mysqli_fetch_assoc($result)) {
            if ($row['fecha_inicio'] && $row['fecha_fin']) {
                return date('d/m/Y', strtotime($row['fecha_inicio'])) . ' al ' . date('d/m/Y', strtotime($row['fecha_fin']));
            }
        }
        
        return null;
    }
    
    private function getRequisitosPorCarrera($carrera_nombre) {
        $sql = "SELECT requisitos FROM carreras WHERE UPPER(nombre) = '" . mysqli_real_escape_string($this->conn, strtoupper($carrera_nombre)) . "'";
        $result = mysqli_query($this->conn, $sql);
        if ($result && $row = mysqli_fetch_assoc($result)) {
            return $row['requisitos'];
        }
        return null;
    }
    
    private function getCostoPorCarrera($carrera_nombre) {
        $sql = "SELECT costo FROM carreras WHERE UPPER(nombre) = '" . mysqli_real_escape_string($this->conn, strtoupper($carrera_nombre)) . "'";
        $result = mysqli_query($this->conn, $sql);
        if ($result && $row = mysqli_fetch_assoc($result)) {
            return $row['costo'];
        }
        return null;
    }
    
    private function getInicioClasesPorCarrera($carrera_nombre) {
        $carrera_nombre = mysqli_real_escape_string($this->conn, $carrera_nombre);
        
        // Primero buscar en tabla inicio_clases
        $sql = "SELECT ic.fecha_confirmada, ic.fecha_materias, ic.confirmada FROM inicio_clases ic JOIN carreras c ON ic.carrera_id = c.id WHERE c.nombre = '$carrera_nombre' LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        $row = mysqli_fetch_assoc($result);
        
        if ($row) {
            return [
                'fecha_materias' => $row['fecha_materias'],
                'fecha_confirmada' => $row['fecha_confirmada'],
                'confirmada' => $row['confirmada']
            ];
        }
        
        // Si no existe en inicio_clases, buscar en carreras
        $sql = "SELECT fecha_inicio_materias, fecha_inicio_confirmada FROM carreras WHERE UPPER(nombre) = '" . mysqli_real_escape_string($this->conn, strtoupper($carrera_nombre)) . "'";
        $result = mysqli_query($this->conn, $sql);
        if ($result && $row = mysqli_fetch_assoc($result)) {
            return [
                'fecha_materias' => $row['fecha_inicio_materias'],
                'fecha_confirmada' => $row['fecha_inicio_confirmada'],
                'confirmada' => false
            ];
        }
        
        return null;
    }

    private function getTitulosMensajesActivos() {
        $sql = "SELECT titulo FROM mensajes WHERE activo = 1 AND id != 15 AND titulo IS NOT NULL AND titulo != '' ORDER BY titulo ASC";
        $result = mysqli_query($this->conn, $sql);
        $titulos = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $titulos[] = '- ' . $row['titulo'];
        }
        return implode("\n\n", $titulos);
    }

    private function findBestResponse($subject, $body) {
        $text = $this->normalizar(trim($subject . ' ' . $body));
        $carrera_nombre = $this->findCarreraInText($text);

        // Detectar si hay una edad mayor a 25 en el texto
        $hay_mayor_25 = false;
        if (preg_match_all('/(\d{2})/', $text, $matches)) {
            foreach ($matches[1] as $num) {
                if (intval($num) > 25 && intval($num) < 100) {
                    $hay_mayor_25 = true;
                    break;
                }
            }
        }

        // PRIORIDAD ALTA: Mensajes específicos que requieren lógica compleja o datos de otras tablas

        // Coordinador
        if (mb_strpos($text, $this->normalizar('coordinador')) !== false) {
            // Intentar detectar por clave de coordinador en el texto (p.ej. "enfermeria", "psicologia", etc.)
            $clave_coord = $this->findCoordinadorClaveInText($text);
            $email = $clave_coord ? $this->getCoordinadorPorClave($clave_coord) : null;
            if (!$email) {
                // Fallback por carrera
                $email = $carrera_nombre ? $this->getCoordinadorPorCarrera($carrera_nombre) : null;
            }
            $vars = ['EMAIL_COORDINADOR' => $email ?: 'cudiinfo@gmail.com'];
            $tpl = $this->getMensajePorTitulo('CONSULTA COORDINADOR');
            if ($tpl) {
                return $this->replaceVariables($tpl, $vars);
            }
        }

        // Inscripción
        if ($carrera_nombre) {
            $insc = $this->getInscripcionPorCarrera($carrera_nombre);
            if ($insc) {
                if ($insc['estado'] === 'abierta') {
                    $vars = [
                        'CARRERA' => $carrera_nombre,
                        'FECHA' => $insc['fecha_inicio'] . ' al ' . $insc['fecha_fin'],
                        'REQUISITOS' => $insc['requisitos'],
                        'COSTO' => $insc['costo']
                    ];
                    $resp = $this->replaceVariables($this->getMensajePorTitulo('PREINSCRIPCIONES'), $vars);
                } else {
                    $vars = [
                        'CARRERA' => $carrera_nombre,
                        'FECHA' => $insc['fecha_inicio'] . ' al ' . $insc['fecha_fin']
                    ];
                    $resp = $this->replaceVariables($this->getMensajePorTitulo('INSCRIPCIONES CERRADAS CARRERAS'), $vars);
                }
                if (!empty($insc['info_mayores_25']) || $hay_mayor_25) {
                    $resp .= "\n\n" . $this->getMensajePorTitulo('INFO MAYORES DE 25 SIN SECUNDARIO');
                }
                return $resp;
            }
        }

        // Si detecta edad mayor a 25 aunque no haya carrera
        if ($hay_mayor_25) {
            $msg = $this->getMensajePorTitulo('INFO MAYORES DE 25 SIN SECUNDARIO');
            if ($msg) return $msg;
        }

        // Inicio de Clases
        if (mb_strpos($text, $this->normalizar('inicio clases')) !== false || mb_strpos($text, $this->normalizar('comienzo clases')) !== false || mb_strpos($text, $this->normalizar('cuando empiezan')) !== false) {
            if ($carrera_nombre) {
                $inicio_clases_info = $this->getInicioClasesPorCarrera($carrera_nombre);
                if ($inicio_clases_info) {
                    if ($inicio_clases_info['confirmada']) {
                        $vars = [
                            'CARRERA' => $carrera_nombre,
                            'FECHA_MATERIAS' => $inicio_clases_info['fecha_materias'] ? date('d-m-Y', strtotime($inicio_clases_info['fecha_materias'])) : 'N/A',
                            'FECHA_CONFIRMADA' => $inicio_clases_info['fecha_confirmada'] ? date('d-m-Y', strtotime($inicio_clases_info['fecha_confirmada'])) : 'N/A'
                        ];
                        $msg = $this->replaceVariables($this->getMensajePorTitulo('INICIO DE CLASES CONFIRMADA'), $vars);
                    } else {
                        $msg = $this->getMensajePorTitulo('INICIO DE CLASES SIN CONFIRMAR');
                    }
                    if ($msg) return $msg;
                }
            }
            // Si se pregunta por inicio de clases pero no se encuentra carrera, o no hay info de inicio de clases para esa carrera
            $msg = $this->getMensajePorTitulo('INICIO DE CLASES SIN CONFIRMAR');
            if ($msg) return $msg;
        }

        // Preadmisiones: Lógica específica para INFO CI/CPU/CIU y luego el listado general
        $is_preadmision_query = (mb_strpos($text, $this->normalizar('preadmisiones')) !== false ||
                                 mb_strpos($text, $this->normalizar('pre inscripcion')) !== false ||
                                 mb_strpos($text, $this->normalizar('proceso admision')) !== false ||
                                 mb_strpos($text, $this->normalizar('cbc')) !== false ||
                                 mb_strpos($text, $this->normalizar('ci unqui')) !== false ||
                                 mb_strpos($text, $this->normalizar('ciu unpaz')) !== false ||
                                 mb_strpos($text, $this->normalizar('cpu unahur')) !== false ||
                                 mb_strpos($text, $this->normalizar('cpu utn')) !== false);

        if ($is_preadmision_query) {
            $all_active_messages = $this->getAllActiveMessagesForKeywordMatching();
            $specific_preadmision_response = null; // Variable para almacenar la respuesta específica

            // Primero, intentar encontrar un mensaje específico de información de preadmisión (ej. INFO CBC UBA)
            foreach ($all_active_messages as $message) {
                $normalized_clave = $this->normalizar($message['clave']);
                $normalized_titulo = $this->normalizar($message['titulo']);

                // Verificar si el mensaje es específicamente sobre info de CI/CPU/CIU/CBC
                if ((!empty($normalized_clave) &&
                     (mb_strpos($normalized_clave, $this->normalizar('info_ci')) !== false ||
                      mb_strpos($normalized_clave, $this->normalizar('info_cpu')) !== false ||
                      mb_strpos($normalized_clave, $this->normalizar('info_ciu')) !== false ||
                      mb_strpos($normalized_clave, $this->normalizar('info_cbc')) !== false)) ||
                    (!empty($normalized_titulo) &&
                     (mb_strpos($normalized_titulo, $this->normalizar('INFO CI')) !== false ||
                      mb_strpos($normalized_titulo, $this->normalizar('INFO CPU')) !== false ||
                      mb_strpos($normalized_titulo, $this->normalizar('INFO CIU')) !== false ||
                      mb_strpos($normalized_titulo, $this->normalizar('INFO CBC')) !== false))) {

                    // Ahora verificar si el texto del usuario coincide específicamente con la clave o título de este mensaje
                    if ((!empty($normalized_clave) && mb_strpos($text, $normalized_clave) !== false) ||
                        (!empty($normalized_titulo) && mb_strpos($text, $normalized_titulo) !== false && $normalized_titulo !== $normalized_clave)) {
                        $specific_preadmision_response = $message['contenido'];
                        break; // Se encontró, salir del bucle
                    }
                }
            }

            // Si se encontró un mensaje de información de preadmisión específico, devolverlo
            if ($specific_preadmision_response) {
                return $specific_preadmision_response;
            }

            // Si no se encontró un mensaje de información de preadmisión específico, entonces listar todas las preadmisiones
            $preadmisiones = $this->getPreadmisiones();
            if (!empty($preadmisiones)) {
                $response_text = "Las siguientes preadmisiones están disponibles:\n\n";
                foreach ($preadmisiones as $pa) {
                    $response_text .= "- " . htmlspecialchars($pa['preadmision_nombre']) . " (Universidad: " . htmlspecialchars($pa['universidad_nombre']) . ")\n";
                    $response_text .= "  Estado: " . ucfirst($pa['estado']) . ", Fechas: " . date('d-m-Y', strtotime($pa['fecha_inicio'])) . " al " . date('d-m-Y', strtotime($pa['fecha_fin'])) . "\n";
                    $response_text .= "\n";
                }
                return $response_text;
            } else {
                $msg = $this->getMensajePorTitulo('INFO_PREADMISIONES_NO_DISPONIBLES');
                if ($msg) return $msg;
            }
        }

        // Costos de la Inscripción
        if (mb_strpos($text, $this->normalizar('costos inscripcion')) !== false || mb_strpos($text, $this->normalizar('cuota')) !== false || mb_strpos($text, $this->normalizar('precio')) !== false) {
            $msg = $this->getMensajePorTitulo('COSTOS_INSCRIPCION');
            if ($msg) return $msg;
        }

        // Reinscripciones (ya se incluye 'recursar')
        if (mb_strpos($text, $this->normalizar('reinscripciones')) !== false || mb_strpos($text, $this->normalizar('reinscripcion')) !== false || mb_strpos($text, $this->normalizar('recursar')) !== false || mb_strpos($text, $this->normalizar('recursa')) !== false) {
            $msg = $this->getMensajePorTitulo('REINSCRIPCIONES');
            if ($msg) return $msg;
        }

        // LÓGICA GENERAL: Búsqueda de mensajes por palabras clave usando el nuevo sistema
        $mensaje_encontrado = $this->buscarMensajePorPalabrasClave($text);
        if ($mensaje_encontrado) {
            $response_content = $mensaje_encontrado['contenido'];
            // Manejo específico de variables para mensajes Dinámicos
            if ($mensaje_encontrado['tipo_mensaje_id'] == 2) {
                switch ($mensaje_encontrado['clave']) {
                        case 'certificados':
                            $carreras_certificadas = 'todas las diplomaturas anteriores'; // Valor predeterminado
                            $response_content = $this->replaceVariables($response_content, ['CARRERAS' => $carreras_certificadas]);
                            break;
                    // Añadir más casos aquí si otros mensajes dinámicos necesitan manejo especial de variables
                    }
                }
                return $response_content;
        }

        // Default: mensaje de no coincidencia con listado de títulos
        $msg_no = $this->getMensajePorTitulo('NO_COINCIDENCIA');
        if ($msg_no) {
            $listado = $this->getTitulosMensajesActivos();
            return str_replace('{LISTADO_TITULOS}', $listado, $msg_no);
        }
        return 'No se encontró respuesta específica para esta consulta.';
    }

    // Métodos públicos para el admin panel
    public function buscarMensajePorPalabrasClavePublic($text) {
        return $this->buscarMensajePorPalabrasClave($text);
    }
    
    public function replaceVariablesInMessagePublic($mensaje_encontrado, $text = '') {
        return $this->replaceVariablesInMessage($mensaje_encontrado, $text);
    }
    
    public function getPalabrasClaveEncontradasPublic($text, $mensaje_id) {
        return $this->getPalabrasClaveEncontradas($text, $mensaje_id);
    }

    public function processEmails() {
        $emails = imap_search($this->imap, 'UNSEEN');
        if (!$emails) {
            echo "No hay correos nuevos para procesar.\n";
            return;
        }
        foreach ($emails as $emailId) {
            try {
                $header = imap_headerinfo($this->imap, $emailId);
                $subject = isset($header->subject) ? imap_utf8($header->subject) : '';
                
                // Obtener el cuerpo del correo de manera más robusta
                $body = $this->getEmailBody($emailId);
                
                $from = $header->from[0]->mailbox . '@' . $header->from[0]->host;

                // Filtro anti-spam/auto-respuesta: si el remitente es no deseado o el contenido parece spam, no responder
                $text_full = $this->normalizar(trim(($subject ?: '') . ' ' . ($body ?: '')));
                if ($this->esRemitenteNoDeseado($from) || $this->esPosibleSpam($text_full)) {
                    $p_coherencia = $this->calcularCoherencia($text_full);
                    $razon = $this->esRemitenteNoDeseado($from) ? 'remitente_no_permitido' : 'spam';
                    $this->guardarCorreoPendienteRevision($from, $subject ?: '', $body ?: '', '', $p_coherencia, $razon);
                    imap_setflag_full($this->imap, $emailId, "\\Seen");
                    echo "Correo movido a revisión y sin respuesta automática: $from ($razon)\n";
                    continue;
                }
                
                // Obtener respuesta y información del mensaje encontrado
                $response_info = $this->findBestResponseWithInfo($subject, $body);
                
                // Verificar si necesita revisión (solo spam)
                if (isset($response_info['necesita_revision']) && $response_info['necesita_revision']) {
                    // Solo guardar en revisión si es spam
                    if ($response_info['razon_rechazo'] === 'spam') {
                        $this->guardarCorreoPendienteRevision(
                            $from, 
                            $subject, 
                            $body, 
                            $response_info['palabras_clave_encontradas'],
                            $response_info['puntuacion_coherencia'],
                            $response_info['razon_rechazo']
                        );
                        
                        // Marcar como leído pero no responder
                        imap_setflag_full($this->imap, $emailId, "\\Seen");
                        echo "Correo spam enviado a revisión manual: $from\n";
                        continue;
                    }
                }
                
                // Si no necesita revisión, procesar normalmente
                $response = $response_info['response'];
                $mensaje_id = $response_info['mensaje_id'];
                $palabras_clave_encontradas = $response_info['palabras_clave_encontradas'];
                
                $this->sendResponse($from, $subject, $response, $mensaje_id, $palabras_clave_encontradas, $body);
                imap_setflag_full($this->imap, $emailId, "\\Seen");
                echo "Correo procesado y respondido exitosamente a: $from\n";
            } catch (Exception $e) {
                echo "Error procesando correo: " . $e->getMessage() . "\n";
                continue;
            }
        }
    }

    public function findBestResponseWithInfo($subject, $body) {
        $text = $this->normalizar(trim($subject . ' ' . $body));
        $carrera_nombre = $this->findCarreraInText($text);
        $mensaje_id = null;
        $palabras_clave_encontradas = [];

        // Detectar si hay una edad mayor a 25 en el texto
        $hay_mayor_25 = false;
        if (preg_match_all('/(\d{2})/', $text, $matches)) {
            foreach ($matches[1] as $num) {
                if (intval($num) > 25 && intval($num) < 100) {
                    $hay_mayor_25 = true;
                    break;
                }
            }
        }

        // Calcular puntuación de coherencia
        $puntuacion_coherencia = $this->calcularCoherencia($text);

        // PRIORIDAD ALTA: Mensajes específicos que requieren lógica compleja o datos de otras tablas

        // Coordinador
        if (mb_strpos($text, $this->normalizar('coordinador')) !== false) {
            $email = $carrera_nombre ? $this->getCoordinadorPorCarrera($carrera_nombre) : null;
            $vars = ['EMAIL_COORDINADOR' => $email ?: 'cudiinfo@gmail.com'];
            $response = $this->replaceVariables($this->getMensajePorTitulo('CONSULTA COORDINADOR'), $vars);
            $mensaje_id = $this->getMensajeId('CONSULTA COORDINADOR');
            $palabras_clave_encontradas = ['coordinador'];
            return ['response' => $response, 'mensaje_id' => $mensaje_id, 'palabras_clave_encontradas' => implode(', ', $palabras_clave_encontradas)];
        }

        // Inscripción
        if ($carrera_nombre) {
            $insc = $this->getInscripcionPorCarrera($carrera_nombre);
            if ($insc) {
                if ($insc['estado'] === 'abierta') {
                    $vars = [
                        'CARRERA' => $carrera_nombre,
                        'FECHA' => $insc['fecha_inicio'] . ' al ' . $insc['fecha_fin'],
                        'REQUISITOS' => $insc['requisitos'],
                        'COSTO' => $insc['costo']
                    ];
                    $response = $this->replaceVariables($this->getMensajePorTitulo('PREINSCRIPCIONES'), $vars);
                    $mensaje_id = $this->getMensajeId('PREINSCRIPCIONES');
                    $palabras_clave_encontradas = ['inscripciones', 'abiertas', $carrera_nombre];
                } else {
                    $vars = [
                        'CARRERA' => $carrera_nombre,
                        'FECHA' => $insc['fecha_inicio'] . ' al ' . $insc['fecha_fin']
                    ];
                    $response = $this->replaceVariables($this->getMensajePorTitulo('INSCRIPCIONES CERRADAS CARRERAS'), $vars);
                    $mensaje_id = $this->getMensajeId('INSCRIPCIONES CERRADAS CARRERAS');
                    $palabras_clave_encontradas = ['inscripciones', 'cerradas', $carrera_nombre];
                }
                if (!empty($insc['info_mayores_25']) || $hay_mayor_25) {
                    $response .= "\n\n" . $this->getMensajePorTitulo('INFO MAYORES DE 25 SIN SECUNDARIO');
                    $palabras_clave_encontradas[] = 'mayores 25';
                }
                return ['response' => $response, 'mensaje_id' => $mensaje_id, 'palabras_clave_encontradas' => implode(', ', $palabras_clave_encontradas)];
            }
        }

        // Si detecta edad mayor a 25 aunque no haya carrera
        if ($hay_mayor_25) {
            $response = $this->getMensajePorTitulo('INFO MAYORES DE 25 SIN SECUNDARIO');
            $mensaje_id = $this->getMensajeId('INFO MAYORES DE 25 SIN SECUNDARIO');
            $palabras_clave_encontradas = ['mayores 25'];
            if ($response) return ['response' => $response, 'mensaje_id' => $mensaje_id, 'palabras_clave_encontradas' => implode(', ', $palabras_clave_encontradas)];
        }

        // Preadmisiones: Lógica específica para INFO CI/CPU/CIU
        $is_preadmision_query = (mb_strpos($text, $this->normalizar('preadmisiones')) !== false ||
                                 mb_strpos($text, $this->normalizar('pre inscripcion')) !== false ||
                                 mb_strpos($text, $this->normalizar('proceso admision')) !== false ||
                                 mb_strpos($text, $this->normalizar('cbc')) !== false ||
                                 mb_strpos($text, $this->normalizar('ci unqui')) !== false ||
                                 mb_strpos($text, $this->normalizar('ciu unpaz')) !== false ||
                                 mb_strpos($text, $this->normalizar('cpu unahur')) !== false ||
                                 mb_strpos($text, $this->normalizar('cpu utn')) !== false);

        if ($is_preadmision_query) {
            // Buscar mensaje específico de preadmisión
            $mensaje_encontrado = $this->buscarMensajePorPalabrasClave($text);
            if ($mensaje_encontrado) {
                $response_content = $this->replaceVariablesInMessage($mensaje_encontrado, $text);
                $mensaje_id = $mensaje_encontrado['id'];
                $palabras_clave_encontradas = $this->getPalabrasClaveEncontradas($text, $mensaje_id);
                
                return ['response' => $response_content, 'mensaje_id' => $mensaje_id, 'palabras_clave_encontradas' => implode(', ', $palabras_clave_encontradas)];
            }
        }

        // LÓGICA GENERAL: Búsqueda de mensajes por palabras clave usando el nuevo sistema
        $mensaje_encontrado = $this->buscarMensajePorPalabrasClave($text);
        if ($mensaje_encontrado) {
            $response_content = $this->replaceVariablesInMessage($mensaje_encontrado, $text);
            $mensaje_id = $mensaje_encontrado['id'];
            $palabras_clave_encontradas = $this->getPalabrasClaveEncontradas($text, $mensaje_id);
            
            // Manejo específico de variables para mensajes Dinámicos
            if ($mensaje_encontrado['tipo_mensaje_id'] == 2) {
                switch ($mensaje_encontrado['clave']) {
                    case 'certificados':
                        $carreras_certificadas = 'todas las diplomaturas anteriores'; // Valor predeterminado
                        $response_content = $this->replaceVariables($response_content, ['CARRERAS' => $carreras_certificadas]);
                        break;
                    // Añadir más casos aquí si otros mensajes dinámicos necesitan manejo especial de variables
                }
            }
            return ['response' => $response_content, 'mensaje_id' => $mensaje_id, 'palabras_clave_encontradas' => implode(', ', $palabras_clave_encontradas)];
        }

        // Default: mensaje de no coincidencia con listado de títulos
        $msg_no = $this->getMensajePorTitulo('NO_COINCIDENCIA');
        if ($msg_no) {
            $listado = $this->getTitulosMensajesActivos();
            $response = str_replace('{LISTADO_TITULOS}', $listado, $msg_no);
            $mensaje_id = $this->getMensajeId('NO_COINCIDENCIA');
            return ['response' => $response, 'mensaje_id' => $mensaje_id, 'palabras_clave_encontradas' => 'no coincidencia'];
        }
        // Si no se encontró respuesta, verificar si debe ir a revisión
        if ($this->debeIrARevision($text, $palabras_clave_encontradas, $puntuacion_coherencia)) {
            $razon = $this->determinarRazonRechazo($text, $palabras_clave_encontradas, $puntuacion_coherencia);
            
            // Solo ir a revisión si es spam, sino enviar mensaje default
            if ($razon === 'spam') {
                return [
                    'response' => null, 
                    'mensaje_id' => null, 
                    'palabras_clave_encontradas' => implode(', ', $palabras_clave_encontradas),
                    'necesita_revision' => true,
                    'razon_rechazo' => $razon,
                    'puntuacion_coherencia' => $puntuacion_coherencia
                ];
            } else {
                // Para casos de sin palabras clave o baja coherencia, enviar mensaje default
                return [
                    'response' => $this->getMensajeDefault(),
                    'mensaje_id' => 15, // ID del mensaje NO_COINCIDENCIA
                    'palabras_clave_encontradas' => implode(', ', $palabras_clave_encontradas),
                    'necesita_revision' => false,
                    'razon_rechazo' => $razon,
                    'puntuacion_coherencia' => $puntuacion_coherencia
                ];
            }
        }

        return ['response' => 'No se encontró respuesta específica para esta consulta.', 'mensaje_id' => null, 'palabras_clave_encontradas' => ''];
    }

    private function calcularCoherencia($text) {
        $puntuacion = 0.0;
        
        // Verificar longitud mínima
        if (strlen($text) < 10) {
            $puntuacion += 0.1;
        } elseif (strlen($text) < 50) {
            $puntuacion += 0.3;
        } else {
            $puntuacion += 0.5;
        }
        
        // Verificar presencia de palabras comunes del español
        $palabras_comunes = ['el', 'la', 'de', 'que', 'y', 'a', 'en', 'un', 'es', 'se', 'no', 'te', 'lo', 'le', 'da', 'su', 'por', 'son', 'con', 'para', 'al', 'del', 'los', 'las', 'una', 'como', 'pero', 'sus', 'me', 'hasta', 'hay', 'donde', 'han', 'quien', 'están', 'estado', 'desde', 'todo', 'nos', 'durante', 'todos', 'uno', 'les', 'ni', 'contra', 'otros', 'ese', 'eso', 'ante', 'ellos', 'e', 'esto', 'mí', 'antes', 'algunos', 'qué', 'unos', 'yo', 'otro', 'otras', 'otra', 'él', 'tanto', 'esa', 'estos', 'mucho', 'quienes', 'nada', 'muchos', 'cual', 'poco', 'ella', 'estar', 'estas', 'algunas', 'algo', 'nosotros'];
        $palabras_encontradas = 0;
        foreach ($palabras_comunes as $palabra) {
            if (mb_strpos($text, $palabra) !== false) {
                $palabras_encontradas++;
            }
        }
        $puntuacion += min(0.3, ($palabras_encontradas / count($palabras_comunes)) * 0.3);
        
        // Verificar presencia de signos de puntuación
        if (preg_match('/[.!?]/', $text)) {
            $puntuacion += 0.1;
        }
        
        // Verificar que no sea solo caracteres repetidos o spam
        if (preg_match('/(.)\1{5,}/', $text)) {
            $puntuacion -= 0.5;
        }
        
        // Verificar que no sea solo números
        if (preg_match('/^\d+$/', trim($text))) {
            $puntuacion -= 0.8;
        }
        
        return max(0.0, min(1.0, $puntuacion));
    }

    private function debeIrARevision($text, $palabras_clave_encontradas, $puntuacion_coherencia) {
        // Solo ir a revisión si es spam
        if ($this->esPosibleSpam($text)) {
            return true;
        }
        
        return false;
    }

    private function determinarRazonRechazo($text, $palabras_clave_encontradas, $puntuacion_coherencia) {
        if ($this->esPosibleSpam($text)) {
            return 'spam';
        }
        
        if (empty($palabras_clave_encontradas)) {
            return 'sin_palabras_clave';
        }
        
        if ($puntuacion_coherencia < 0.3) {
            return 'baja_coherencia';
        }
        
        return 'otro';
    }

    private function esPosibleSpam($text) {
        // Detectar patrones de spam
        $patrones_spam = [
            // Inglés genérico
            '/\b(viagra|cialis|casino|poker|loan|credit|debt|free|money|earn|income|profit|rich|wealth|million|billion)\b/i',
            '/\b(click here|buy now|limited time|act now|urgent|immediate|instant|guaranteed|100%|free trial)\b/i',
            // URLs y dominios
            '/\b(www\.|http|https|\.com|\.net|\.org|\.io|\.ru|\.cn)\b/i',
            // Cuentas de correo incrustadas
            '/\b([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\b/',
            // IPs
            '/\b(\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3})\b/',
            // Keywords de soporte/marketing excesivo
            '/\b(admin|support|help|info|contact|sales|marketing)\b/i',
            // Marcas y redes sociales usadas en spam
            '/\b(instagram|facebook|facebookmail|meta|tiktok|telegram|whatsapp|pinterest|snapchat|onlyfans|x\.com|twitter|linkedin)\b/i',
            // Cripto/finanzas
            '/\b(crypto|bitcoin|btc|usdt|forex|binance|coinbase|wallet|investment)\b/i',
            // SEO/linkbuilding
            '/\b(seo|guest post|backlink|link building|domain authority|DA\s*\d+)\b/i',
            // Adulto/juego en español
            '/\b(casino|apuestas|porno|pornografia|xxx|escort|viagra|ruleta|tragamonedas)\b/i'
        ];
        
        $coincidencias_spam = 0;
        foreach ($patrones_spam as $patron) {
            if (preg_match($patron, $text)) {
                $coincidencias_spam++;
            }
        }
        
        // Si hay más de 2 patrones de spam, considerar como spam
        return $coincidencias_spam >= 2;
    }

    private function esRemitenteNoDeseado($email) {
        if (!$email || strpos($email, '@') === false) return false;
        list($local, $domain) = explode('@', strtolower($email), 2);
        $domain = trim($domain);
        $local = trim($local);
        
        // Heurística: no responder a no-reply
        $noreply_keywords = ['no-reply', 'noreply', 'do-not-reply', 'donotreply', 'mailer-daemon', 'postmaster'];
        foreach ($noreply_keywords as $kw) {
            if (strpos($local, $kw) !== false) return true;
        }
        
        // Lista negra de dominios conocidos de notificaciones/redes sociales/spam frecuentes
        $blacklist = [
            'instagram.com','facebookmail.com','facebook.com','meta.com','tiktok.com','tiktokmail.com','telegram.org','whatsapp.com','pinterest.com','snapchat.com','onlyfans.com','x.com','twitter.com','linkedin.com','notify.twitter.com','email.instagram.com'
        ];
        foreach ($blacklist as $bad) {
            if ($domain === $bad || substr($domain, -strlen($bad)-1) === '.' . $bad) {
                return true;
            }
        }
        
        // Heurística de TLDs de alto riesgo combinada con local sospechoso
        $risky_tlds = ['.ru','.cn','.io'];
        foreach ($risky_tlds as $tld) {
            if (substr($domain, -strlen($tld)) === $tld && preg_match('/\d{3,}/', $local)) {
                return true;
            }
        }
        
        return false;
    }

    private function guardarCorreoPendienteRevision($destinatario, $asunto, $mensaje_original, $palabras_clave_encontradas, $puntuacion_coherencia, $razon_rechazo) {
        $destinatario = mysqli_real_escape_string($this->conn, $destinatario);
        $asunto = mysqli_real_escape_string($this->conn, $asunto);
        $mensaje_original = mysqli_real_escape_string($this->conn, $mensaje_original);
        $palabras_clave = mysqli_real_escape_string($this->conn, $palabras_clave_encontradas);
        $razon = mysqli_real_escape_string($this->conn, $razon_rechazo);
        $ip_origen = isset($_SERVER['REMOTE_ADDR']) ? "'" . mysqli_real_escape_string($this->conn, $_SERVER['REMOTE_ADDR']) . "'" : 'NULL';
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? "'" . mysqli_real_escape_string($this->conn, $_SERVER['HTTP_USER_AGENT']) . "'" : 'NULL';

        $sql = "INSERT INTO correos_pendientes_revision (destinatario, asunto, mensaje_original, palabras_clave_encontradas, puntuacion_coherencia, razon_rechazo, ip_origen, user_agent) 
                VALUES ('$destinatario', '$asunto', '$mensaje_original', '$palabras_clave', $puntuacion_coherencia, '$razon', $ip_origen, $user_agent)";
        
        mysqli_query($this->conn, $sql);
    }

    private function getMensajeId($titulo) {
        $titulo = mysqli_real_escape_string($this->conn, $titulo);
        $sql = "SELECT id FROM mensajes WHERE titulo = '$titulo' AND activo = 1 LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        $row = mysqli_fetch_assoc($result);
        return $row ? $row['id'] : null;
    }

    private function getMensajePorTitulo($titulo) {
        $id = $this->getMensajeId($titulo);
        return $id ? $this->getMensaje($id) : null;
    }

    public function getMensajeDefault() {
        $sql = "SELECT contenido FROM mensajes WHERE id = 15 AND activo = 1";
        $result = mysqli_query($this->conn, $sql);
        $row = mysqli_fetch_assoc($result);
        return $row ? $row['contenido'] : 'No se pudo contestar a su consulta. Si su consulta corresponde a alguno de los siguientes temas, por favor reformule su pregunta: inscripciones, carreras, horarios, fechas de examen, requisitos de admisión, información de contacto.';
    }

    public function getConnection() {
        return $this->conn;
    }

    private function getEmailBody($emailId) {
        // Obtener la estructura del correo
        $structure = imap_fetchstructure($this->imap, $emailId);
        
        if ($structure->type == 0) {
            // Texto simple
            $body = imap_fetchbody($this->imap, $emailId, 1);
            return $this->decodeEmailContent($body, $structure->encoding);
        } elseif ($structure->type == 1) {
            // Multipart
            $body = '';
            foreach ($structure->parts as $partNum => $part) {
                if ($part->type == 0 && strtolower($part->subtype) == 'plain') {
                    // Preferir texto plano
                    $body = imap_fetchbody($this->imap, $emailId, $partNum + 1);
                    return $this->decodeEmailContent($body, $part->encoding);
                }
            }
            
            // Si no hay texto plano, usar la primera parte
            if (isset($structure->parts[0])) {
                $body = imap_fetchbody($this->imap, $emailId, 1);
                return $this->decodeEmailContent($body, $structure->parts[0]->encoding);
            }
        }
        
        // Fallback: obtener el cuerpo completo
        $body = imap_fetchbody($this->imap, $emailId, 1);
        return $this->decodeEmailContent($body, 0);
    }

    private function decodeEmailContent($content, $encoding) {
        switch ($encoding) {
            case 0: // 7BIT
                return $content;
            case 1: // 8BIT
                return $content;
            case 2: // BINARY
                return $content;
            case 3: // BASE64
                return base64_decode($content);
            case 4: // QUOTED-PRINTABLE
                return quoted_printable_decode($content);
            case 5: // OTHER
                return $content;
            default:
                return $content;
        }
    }

    private function sendResponse($to, $subject, $response, $mensaje_id = null, $palabras_clave_encontradas = null, $mensaje_original = null) {
        $mail = new PHPMailer(true);
        $estado = 'enviado';
        $error_mensaje = null;
        
        try {
            // Configuración del servidor
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;

            // Remitente y destinatario
            $mail->setFrom(SMTP_USERNAME, 'CUDI Bot');
            $mail->addAddress($to);
            $mail->addReplyTo(SMTP_USERNAME, 'CUDI Bot');

            // Contenido del correo
            $mail->isHTML(false); // No HTML para respuestas simples del bot
            $mail->Subject = 'RE: ' . $subject;
            $mail->Body    = $response;
            $mail->CharSet = 'UTF-8';

            $mail->send();
        } catch (Exception $e) {
            $estado = 'error';
            $error_mensaje = $e->getMessage();
            throw new Exception('Error al enviar el correo: ' . $mail->ErrorInfo);
        } finally {
            // Registrar en el historial
            $this->registrarCorreoEnHistorial($to, 'RE: ' . $subject, $response, $mensaje_id, $palabras_clave_encontradas, $estado, $error_mensaje, $mensaje_original);
        }
    }

    private function registrarCorreoEnHistorial($destinatario, $asunto, $mensaje, $mensaje_id, $palabras_clave_encontradas, $estado, $error_mensaje = null, $mensaje_original = null) {
        $destinatario = mysqli_real_escape_string($this->conn, $destinatario);
        $asunto = mysqli_real_escape_string($this->conn, $asunto);
        $mensaje = mysqli_real_escape_string($this->conn, $mensaje);
        $mensaje_original = $mensaje_original ? "'" . mysqli_real_escape_string($this->conn, $mensaje_original) . "'" : 'NULL';
        $mensaje_id = $mensaje_id ? (int)$mensaje_id : 'NULL';
        $palabras_clave_encontradas = $palabras_clave_encontradas ? "'" . mysqli_real_escape_string($this->conn, $palabras_clave_encontradas) . "'" : 'NULL';
        $estado = mysqli_real_escape_string($this->conn, $estado);
        $error_mensaje = $error_mensaje ? "'" . mysqli_real_escape_string($this->conn, $error_mensaje) . "'" : 'NULL';
        $ip_origen = isset($_SERVER['REMOTE_ADDR']) ? "'" . mysqli_real_escape_string($this->conn, $_SERVER['REMOTE_ADDR']) . "'" : 'NULL';
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? "'" . mysqli_real_escape_string($this->conn, $_SERVER['HTTP_USER_AGENT']) . "'" : 'NULL';

        $sql = "INSERT INTO historial_correos (destinatario, asunto, mensaje, mensaje_original, mensaje_id, palabras_clave_encontradas, estado, error_mensaje, ip_origen, user_agent) 
                VALUES ('$destinatario', '$asunto', '$mensaje', $mensaje_original, $mensaje_id, $palabras_clave_encontradas, '$estado', $error_mensaje, $ip_origen, $user_agent)";
        
        mysqli_query($this->conn, $sql);
    }

    public function __destruct() {
        if ($this->imap) {
            imap_close($this->imap);
        }
        if ($this->conn) {
            mysqli_close($this->conn);
        }
    }
}

?>