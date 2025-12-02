# CudiBot - Sistema Automatizado de Atención CUDI

Sistema automatizado de atención por correo electrónico para el Centro Universitario de Desarrollo e Innovación (CUDI). El bot procesa correos entrantes, analiza consultas mediante un sistema inteligente de palabras clave y responde automáticamente con información sobre carreras, inscripciones, coordinadores y más.

## 🚀 Características

- ✅ Procesamiento automático de correos electrónicos vía IMAP
- ✅ Sistema inteligente de búsqueda por palabras clave con priorización
- ✅ Respuestas automáticas con variables dinámicas
- ✅ Panel de administración web completo
- ✅ Gestión de universidades, carreras e inscripciones
- ✅ Sistema de coordinadores por carrera
- ✅ Filtros anti-spam integrados
- ✅ Historial completo de correos procesados
- ✅ Vista previa de respuestas antes de enviar
- ✅ Sistema de revisión manual para correos dudosos

## 📋 Requisitos

- PHP 8.0 o superior
- MySQL 5.7+ o MariaDB 10.2+
- Extensiones PHP: `mysqli`, `imap`, `mbstring`, `openssl`
- Composer (para dependencias)
- Servidor web (Apache/Nginx)
- Cuenta de correo con acceso IMAP/SMTP

## 📦 Instalación

1. **Clonar el repositorio:**
```bash
git clone https://github.com/tu-usuario/cudibot.git
cd cudibot
```

2. **Instalar dependencias:**
```bash
composer install
```

3. **Configurar la base de datos:**
```bash
mysql -u usuario -p nombre_base_datos < bot_cudi.sql
```

4. **Configurar archivos:**
   - Copia `config.php.example` a `config.php` y completa con tus credenciales
   - Copia `conexion.php.example` a `conexion.php` y completa con datos de BD
   - Configura `admin_pass.php` con tu contraseña hasheada

5. **Configurar permisos:**
```bash
chmod 644 config.php conexion.php
chmod 755 bot.php
chmod 666 logs_admin.txt
```

6. **Configurar cron job (opcional):**
```cron
*/5 * * * * /usr/bin/php /ruta/completa/bot.php >> /ruta/logs/bot.log 2>&1
```

## ⚙️ Configuración

### Configuración de Correo (config.php)

```php
// IMAP (recepción)
IMAP_SERVER = '{imap.gmail.com:993/imap/ssl}INBOX'
IMAP_USERNAME = 'tu-email@gmail.com'
IMAP_PASSWORD = 'tu-contraseña-app'

// SMTP (envío)
SMTP_HOST = 'smtp.gmail.com'
SMTP_USERNAME = 'tu-email@gmail.com'
SMTP_PASSWORD = 'tu-contraseña-app'
SMTP_PORT = 587
```

**Nota para Gmail:** Debes generar una "Contraseña de aplicación" desde tu cuenta de Google.

### Configuración de Base de Datos (conexion.php)

```php
DB_HOST = 'localhost'
DB_USER = 'tu_usuario'
DB_PASS = 'tu_contraseña'
DB_NAME = 'bot_cudi'
```

## 📖 Uso

### Acceso al Panel de Administración

1. Accede a `admin_panel.php` en tu navegador
2. Credenciales por defecto:
   - Usuario: `admin`
   - Contraseña: `cudi2024`
   - ⚠️ **Cambia la contraseña inmediatamente**

### Ejecutar el Bot

**Manualmente:**
```bash
php bot.php
```

**Desde el panel:**
- Ve a la pestaña "Control del Bot"
- Haz clic en "Ejecutar Bot"

**Automáticamente:**
- Configura un cron job para ejecutar `bot.php` periódicamente

## 📚 Documentación

- **[Manual de Usuario](documentacion/manual_de_usuario.md)** - Guía completa para administradores
- **[Manual de Programador](documentacion/manual_de_programador.md)** - Documentación técnica para desarrolladores

## 🏗️ Estructura del Proyecto

```
bot/
├── admin_panel.php          # Panel principal de administración
├── bot.php                  # Script principal de ejecución
├── CudiBot.php              # Clase principal del bot
├── config.php               # Configuración del sistema
├── conexion.php             # Conexión a base de datos
├── composer.json            # Dependencias PHP
├── bot_cudi.sql            # Esquema de base de datos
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
├── documentacion/           # Documentación del proyecto
│   ├── manual_de_usuario.md
│   └── manual_de_programador.md
└── vendor/                  # Librerías de Composer
```

## 🔧 Tecnologías Utilizadas

- **PHP 8.0+** - Lenguaje principal
- **MySQL/MariaDB** - Base de datos
- **PHPMailer 6.8+** - Envío de correos
- **Bootstrap 5.3.2** - Interfaz web
- **Bootstrap Icons** - Iconografía
- **IMAP/SMTP** - Protocolos de correo

## 🔒 Seguridad

- ⚠️ **NUNCA** subas archivos con credenciales a Git
- Usa variables de entorno o archivos de configuración locales
- Cambia todas las contraseñas por defecto
- Mantén las dependencias actualizadas
- Revisa los logs regularmente

## 📝 Variables Dinámicas

El bot soporta variables dinámicas en los mensajes:

- `{CARRERA}` - Nombre de la carrera
- `{FECHA}` - Fechas de inscripción
- `{EMAIL_COORDINADOR}` - Email del coordinador
- `{REQUISITOS}` - Requisitos de inscripción
- `{COSTO}` - Costo de la carrera
- `{UNIVERSIDAD}` - Nombre de la universidad
- `{LISTADO_TITULOS}` - Lista de temas disponibles
- `{FECHA_MATERIAS}` - Fecha de inicio de materias
- `{FECHA_CONFIRMADA}` - Fecha confirmada

## 🤝 Contribuir

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

## 📄 Licencia

Este proyecto es propiedad del Centro Universitario de Desarrollo e Innovación (CUDI).

## 📧 Contacto

- Email: cudiinfo@gmail.com
- Sitio web: www.cudi.ar

## 🙏 Agradecimientos

- Equipo de Desarrollo CUDI
- Comunidad de desarrolladores PHP

---

**Versión:** 1.0  
**Última actualización:** Enero 2025

