# Manual de Programador - CudiBot

## 1. Introducción

### 1.1 Propósito del Documento
Este manual proporciona información técnica completa para desarrolladores que trabajen con el sistema CudiBot. Incluye arquitectura, estructura de código, APIs, base de datos y guías de desarrollo.

### 1.2 Descripción del Sistema
**CudiBot** es un sistema automatizado de atención por correo electrónico desarrollado en PHP que:
- Procesa correos entrantes vía IMAP
- Analiza el contenido usando un sistema inteligente de palabras clave
- Responde automáticamente con mensajes predefinidos
- Gestiona información sobre universidades, carreras, inscripciones y coordinadores
- Incluye un panel de administración web completo

### 1.3 Tecnologías Utilizadas
- **Lenguaje:** PHP 7.4+
- **Base de Datos:** MySQL/MariaDB
- **Librerías:**
  - PHPMailer 6.8+ (envío de correos)
  - Bootstrap 5.3.2 (interfaz web)
  - Bootstrap Icons 1.11.3
- **Protocolos:** IMAP, SMTP
- **Servidor Web:** Apache/Nginx con PHP

---

## 2. Arquitectura del Sistema

### 2.1 Estructura de Directorios

```
bot/
├── admin_panel.php          # Panel principal de administración
├── admin_panel.css          # Estilos del panel
├── bot.php                  # Script principal de ejecución
├── CudiBot.php              # Clase principal del bot
├── config.php               # Configuración del sistema
├── conexion.php             # Conexión a base de datos
├── db.php                   # Conexión alternativa
├── composer.json            # Dependencias PHP
├── vendor/                  # Librerías de Composer
├── tabs/                    # Módulos del panel admin
│   ├── general.php
│   ├── universidades.php
│   ├── carreras.php
│   ├── inscripciones.php
│   ├── coordinadores.php
│   ├── respuestas.php
│   ├── palabras_clave.php
│   ├── historial_correos.php
│   ├── control_bot.php
│   ├── revision_correos.php
│   ├── inicio_clases.php
│   ├── preadmisiones.php
│   └── vista_previa_dinamica.php
├── bot_cudi.sql            # Esquema de base de datos
└── documentacion/          # Documentación del proyecto
```

### 2.2 Flujo de Procesamiento

```
1. bot.php se ejecuta (cron job o manual)
   ↓
2. CudiBot::__construct() inicializa conexiones
   ↓
3. CudiBot::processEmails() busca correos nuevos
   ↓
4. Para cada correo:
   a. Extrae asunto y cuerpo
   b. Verifica filtros anti-spam
   c. CudiBot::findBestResponseWithInfo() analiza contenido
   d. Busca mensaje por palabras clave
   e. Reemplaza variables dinámicas
   f. Envía respuesta vía SMTP
   g. Registra en historial
```

### 2.3 Componentes Principales

#### 2.3.1 CudiBot (CudiBot.php)
Clase principal que contiene toda la lógica del bot:
- Conexión IMAP/SMTP
- Procesamiento de correos
- Búsqueda de respuestas
- Envío de respuestas
- Filtrado anti-spam

#### 2.3.2 Panel de Administración (admin_panel.php)
Interfaz web para gestionar:
- Universidades y carreras
- Inscripciones y preadmisiones
- Coordinadores
- Mensajes automáticos
- Palabras clave
- Historial de correos

#### 2.3.3 Configuración (config.php)
Define constantes del sistema:
- Credenciales IMAP/SMTP
- Palabras clave básicas
- Configuración de correo

---

## 3. Base de Datos

### 3.1 Esquema Principal

#### Tabla: `universidades`
```sql
- id (INT, PK)
- nombre (VARCHAR 150)
- estado (VARCHAR 50)
```

#### Tabla: `carreras`
```sql
- id (INT, PK)
- nombre (VARCHAR 150)
- clave (VARCHAR 100, nullable)
- universidad_id (INT, FK -> universidades)
```

#### Tabla: `inscripciones`
```sql
- id (INT, PK)
- carrera_id (INT, FK -> carreras)
- estado (ENUM: 'abierta', 'cerrada')
- fecha_inicio (DATE, nullable)
- fecha_fin (DATE, nullable)
- mensaje_abiertas_id (INT, FK -> mensajes, nullable)
```

#### Tabla: `coordinadores`
```sql
- id (INT, PK)
- clave (VARCHAR 50)
- email (VARCHAR 150)
- universidad_id (INT, FK -> universidades)
- carrera_id (INT, FK -> carreras)
```

#### Tabla: `mensajes`
```sql
- id (INT, PK)
- titulo (VARCHAR 255)
- contenido (TEXT)
- tipo_mensaje_id (INT, FK -> tipo_mensaje)
- activo (TINYINT, default 1)
- clave (VARCHAR 100, nullable)
```

#### Tabla: `palabras_clave`
```sql
- id (INT, PK)
- mensaje_id (INT, FK -> mensajes)
- palabra (VARCHAR 255)
- es_absoluta (TINYINT)  -- 1 = palabra clave absoluta
- prioridad (INT)        -- 1 = mayor prioridad
- activo (TINYINT, default 1)
```

#### Tabla: `historial_correos`
```sql
- id (INT, PK)
- destinatario (VARCHAR 255)
- asunto (VARCHAR 500)
- mensaje (TEXT)
- mensaje_original (TEXT, nullable)
- mensaje_id (INT, FK -> mensajes, nullable)
- palabras_clave_encontradas (TEXT, nullable)
- estado (ENUM: 'enviado', 'error')
- error_mensaje (TEXT, nullable)
- fecha_envio (DATETIME)
- ip_origen (VARCHAR 45, nullable)
- user_agent (TEXT, nullable)
```

#### Tabla: `correos_pendientes_revision`
```sql
- id (INT, PK)
- destinatario (VARCHAR 255)
- asunto (VARCHAR 500)
- mensaje_original (TEXT)
- palabras_clave_encontradas (TEXT, nullable)
- puntuacion_coherencia (DECIMAL 3,2)
- razon_rechazo (ENUM: 'sin_palabras_clave', 'baja_coherencia', 'spam', 'otro')
- fecha_recepcion (DATETIME)
- estado (ENUM: 'pendiente', 'aprobado', 'rechazado', 'respondido')
- revisado_por (VARCHAR 100, nullable)
- fecha_revision (DATETIME, nullable)
- comentario_admin (TEXT, nullable)
- respuesta_enviada (TEXT, nullable)
```

#### Tabla: `inicio_clases`
```sql
- id (INT, PK)
- carrera_id (INT, FK -> carreras)
- fecha_confirmada (DATE, nullable)
- fecha_materias (DATE, nullable)
- confirmada (TINYINT, default 0)
```

#### Tabla: `preadmisiones`
```sql
- id (INT, PK)
- universidad_id (INT, FK -> universidades)
- nombre (VARCHAR 255)
- estado (ENUM: 'abierta', 'cerrada')
- fecha_inicio (DATE)
- fecha_fin (DATE)
```

#### Tabla: `tipo_mensaje`
```sql
- id (INT, PK)
- nombre (VARCHAR 100)
```

### 3.2 Relaciones entre Tablas

```
universidades (1) ──< (N) carreras
carreras (1) ──< (N) inscripciones
carreras (1) ──< (N) coordinadores
universidades (1) ──< (N) coordinadores
mensajes (1) ──< (N) palabras_clave
mensajes (1) ──< (N) historial_correos
carreras (1) ──< (N) inicio_clases
universidades (1) ──< (N) preadmisiones
tipo_mensaje (1) ──< (N) mensajes
```

---

## 4. API y Métodos Principales

### 4.1 Clase CudiBot

#### Constructor
```php
public function __construct($keywords)
```
Inicializa conexiones a base de datos e IMAP.

#### Procesamiento de Correos
```php
public function processEmails()
```
Busca correos nuevos no leídos, los procesa y envía respuestas.

#### Búsqueda de Respuestas
```php
public function findBestResponseWithInfo($subject, $body)
```
Analiza el asunto y cuerpo del correo, devuelve:
```php
[
    'response' => string,              // Respuesta a enviar
    'mensaje_id' => int|null,          // ID del mensaje usado
    'palabras_clave_encontradas' => string,  // Palabras encontradas
    'necesita_revision' => bool,       // Si requiere revisión manual
    'razon_rechazo' => string,         // Razón si fue rechazado
    'puntuacion_coherencia' => float   // Puntuación 0.0-1.0
]
```

#### Búsqueda por Palabras Clave
```php
public function buscarMensajePorPalabrasClave($text)
```
Busca el mejor mensaje basado en palabras clave encontradas. Retorna array con información del mensaje o null.

#### Normalización de Texto
```php
public function normalizar($str)
```
Normaliza texto: convierte a mayúsculas, elimina acentos y caracteres especiales.

#### Reemplazo de Variables
```php
private function replaceVariablesInMessage($mensaje_encontrado, $text = '')
```
Reemplaza variables dinámicas en mensajes:
- `{CARRERA}` - Detecta carrera automáticamente
- `{FECHA}` - Busca fechas relacionadas
- `{EMAIL_COORDINADOR}` - Email del coordinador
- `{REQUISITOS}` - Requisitos de la carrera
- `{COSTO}` - Costo de la carrera
- `{UNIVERSIDAD}` - Nombre de universidad
- `{LISTADO_TITULOS}` - Lista de temas disponibles
- `{FECHA_MATERIAS}` - Fecha inicio de materias
- `{FECHA_CONFIRMADA}` - Fecha confirmada

### 4.2 Sistema de Palabras Clave

#### Priorización
El sistema usa un algoritmo de puntuación:
- **Palabras absolutas:** +10 puntos
- **Palabras secundarias:** +5 puntos
- **Prioridad:** Bonus según nivel (1 = +3, 2 = +2, etc.)

#### Orden de Evaluación
1. Palabras absolutas primero
2. Luego por prioridad (menor número = mayor prioridad)
3. Finalmente por orden alfabético

### 4.3 Filtros Anti-Spam

#### Detección de Spam
```php
private function esPosibleSpam($text)
```
Detecta patrones comunes de spam:
- Palabras clave de spam (viagra, casino, etc.)
- URLs y dominios
- Emails incrustados
- IPs
- Keywords de marketing excesivo

#### Remitentes No Deseados
```php
private function esRemitenteNoDeseado($email)
```
Filtra:
- no-reply, noreply, mailer-daemon
- Dominios de redes sociales (instagram, facebook, etc.)
- TLDs de alto riesgo con patrones sospechosos

#### Cálculo de Coherencia
```php
private function calcularCoherencia($text)
```
Calcula puntuación 0.0-1.0 basada en:
- Longitud del texto
- Presencia de palabras comunes del español
- Signos de puntuación
- Patrones repetitivos
- Solo números

---

## 5. Configuración

### 5.1 Archivo config.php

```php
// IMAP Configuration
IMAP_SERVER = '{imap.gmail.com:993/imap/ssl}INBOX'
IMAP_USERNAME = 'tu-email@gmail.com'
IMAP_PASSWORD = 'tu-contraseña-app'

// SMTP Configuration
SMTP_HOST = 'smtp.gmail.com'
SMTP_USERNAME = 'tu-email@gmail.com'
SMTP_PASSWORD = 'tu-contraseña-app'
SMTP_PORT = 587

// Email Settings
FROM_EMAIL = 'tu-email@gmail.com'
FROM_NAME = 'CUDI Bot'
```

### 5.2 Base de Datos (conexion.php)

```php
DB_HOST = 'localhost'
DB_USER = 'root'
DB_PASS = ''
DB_NAME = 'bot_cudi'
```

### 5.3 Autenticación del Panel

El panel usa autenticación HTTP Basic. La contraseña se almacena hasheada en `admin_pass.php`:
- Usuario por defecto: `admin`
- Contraseña por defecto: `cudi2024` (cambiar en producción)

---

## 6. Instalación y Despliegue

### 6.1 Requisitos del Sistema

- PHP 7.4 o superior
- MySQL 5.7+ o MariaDB 10.2+
- Extensión PHP IMAP habilitada
- Extensión PHP mysqli habilitada
- Composer (para dependencias)
- Servidor web (Apache/Nginx)

### 6.2 Pasos de Instalación

1. **Clonar/Descargar el proyecto**
```bash
cd /ruta/del/proyecto
```

2. **Instalar dependencias**
```bash
composer install
```

3. **Configurar base de datos**
```bash
mysql -u root -p < bot_cudi.sql
```

4. **Configurar archivos**
- Editar `config.php` con credenciales de correo
- Editar `conexion.php` con datos de base de datos
- Cambiar contraseña en `admin_pass.php`

5. **Configurar permisos**
```bash
chmod 755 bot.php
chmod 644 config.php
```

6. **Configurar cron job** (opcional, para ejecución automática)
```cron
*/5 * * * * /usr/bin/php /ruta/completa/bot.php >> /ruta/logs/bot.log 2>&1
```

### 6.3 Verificación

1. Acceder al panel: `http://localhost/bot/admin_panel.php`
2. Ejecutar manualmente: `php bot.php`
3. Verificar logs en `logs_admin.txt` y `logs_auto.txt`

---

## 7. Desarrollo y Extensión

### 7.1 Agregar Nuevos Tipos de Mensajes

1. Crear mensaje en tabla `mensajes`
2. Agregar palabras clave en `palabras_clave`
3. Si requiere lógica especial, modificar `findBestResponse()` en `CudiBot.php`

### 7.2 Agregar Nuevas Variables Dinámicas

1. En `CudiBot.php`, método `replaceVariablesInMessage()`:
```php
if (mb_strpos($response_content, '{NUEVA_VARIABLE}') !== false) {
    $vars['NUEVA_VARIABLE'] = $this->obtenerValorVariable();
}
```

2. Agregar método privado para obtener el valor:
```php
private function obtenerValorVariable() {
    // Lógica para obtener el valor
    return $valor;
}
```

### 7.3 Agregar Nuevos Filtros

En `CudiBot.php`, método `esPosibleSpam()`:
```php
$patrones_spam[] = '/patron_regex_aqui/i';
```

### 7.4 Agregar Nuevas Pestañas al Panel

1. Crear archivo en `tabs/nueva_pestana.php`
2. Agregar entrada en menú de `admin_panel.php`:
```php
case 'nueva_pestana':
    include 'tabs/nueva_pestana.php';
    break;
```

---

## 8. Seguridad

### 8.1 Mejores Prácticas

1. **Credenciales:**
   - Nunca commitear credenciales en Git
   - Usar variables de entorno o archivos fuera del webroot
   - Cambiar contraseñas por defecto

2. **SQL Injection:**
   - Siempre usar `mysqli_real_escape_string()` o prepared statements
   - Validar y sanitizar inputs

3. **XSS:**
   - Usar `htmlspecialchars()` al mostrar datos del usuario
   - Validar inputs del panel de administración

4. **Autenticación:**
   - Cambiar contraseña por defecto del panel
   - Considerar implementar sesiones más robustas
   - Limitar intentos de login

5. **Archivos:**
   - Restringir acceso a archivos de configuración
   - No exponer archivos sensibles en webroot

### 8.2 Recomendaciones de Producción

- Usar HTTPS para el panel de administración
- Implementar rate limiting
- Configurar firewall
- Hacer backups regulares de la base de datos
- Monitorear logs de errores
- Actualizar dependencias regularmente

---

## 9. Debugging y Logging

### 9.1 Logs del Sistema

- **logs_admin.txt:** Acciones del panel de administración
- **logs_auto.txt:** Ejecuciones automáticas del bot
- **Error log de PHP:** Errores del sistema

### 9.2 Debugging

#### Modo Debug en CudiBot
Agregar al inicio de `bot.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

#### Ver Respuestas sin Enviar
Usar la pestaña "Vista Previa" en el panel de administración.

#### Probar Búsqueda de Mensajes
```php
$bot = new CudiBot($keywords);
$resultado = $bot->buscarMensajePorPalabrasClavePublic("texto de prueba");
var_dump($resultado);
```

---

## 10. Mantenimiento

### 10.1 Tareas Regulares

1. **Diarias:**
   - Revisar correos pendientes de revisión
   - Verificar que el bot esté ejecutándose

2. **Semanales:**
   - Revisar historial de correos
   - Verificar logs de errores
   - Actualizar información de inscripciones

3. **Mensuales:**
   - Revisar y actualizar palabras clave
   - Limpiar correos antiguos del historial
   - Revisar estadísticas de uso

### 10.2 Backup

#### Base de Datos
```bash
mysqldump -u root -p bot_cudi > backup_$(date +%Y%m%d).sql
```

#### Archivos de Configuración
- `config.php`
- `admin_pass.php`
- Mensajes importantes de la base de datos

---

## 11. Troubleshooting

### 11.1 Problemas Comunes

#### El bot no procesa correos
- Verificar conexión IMAP en `config.php`
- Verificar que la extensión IMAP esté habilitada
- Revisar logs de errores

#### No se envían respuestas
- Verificar configuración SMTP
- Verificar credenciales de correo
- Revisar logs de PHPMailer

#### Mensajes incorrectos
- Revisar palabras clave asociadas
- Verificar prioridades de palabras clave
- Revisar lógica en `findBestResponse()`

#### Panel no carga
- Verificar permisos de archivos
- Verificar conexión a base de datos
- Revisar error_log de PHP

### 11.2 Comandos Útiles

```bash
# Verificar extensión IMAP
php -m | grep imap

# Probar conexión a base de datos
php -r "mysqli_connect('localhost', 'root', '', 'bot_cudi');"

# Ejecutar bot manualmente
php bot.php

# Ver últimos logs
tail -f logs_admin.txt
```

---

## 12. Referencias y Recursos

### 12.1 Documentación Externa
- [PHP Manual](https://www.php.net/manual/)
- [PHPMailer Documentation](https://github.com/PHPMailer/PHPMailer)
- [Bootstrap 5 Documentation](https://getbootstrap.com/docs/5.3/)
- [MySQL Documentation](https://dev.mysql.com/doc/)

### 12.2 Archivos Importantes del Proyecto
- `CudiBot.php` - Lógica principal
- `admin_panel.php` - Panel de administración
- `bot_cudi.sql` - Esquema de base de datos
- `config.php` - Configuración del sistema

---

## 13. Versión y Changelog

**Versión Actual:** 1.0  
**Última Actualización:** Enero 2025

### Historial de Cambios
- v1.0 (Enero 2025): Versión inicial del manual

---

**Mantenido por:** Equipo de Desarrollo CUDI  
**Contacto:** cudiinfo@gmail.com



