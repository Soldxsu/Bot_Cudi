# Manual de Usuario - Bot CUDI

## 1. Introducción

### 1.1 Bienvenida
Bienvenido al **Manual de Usuario del Bot CUDI**. Este documento te guiará paso a paso para utilizar y administrar eficientemente el sistema automatizado de atención por correo electrónico del Centro Universitario de Desarrollo e Innovación (CUDI).

### 1.2 ¿Qué es el Bot CUDI?
El Bot CUDI es una herramienta esencial para la gestión académica y la automatización de consultas frecuentes. Permite:
- Responder automáticamente a consultas por correo electrónico
- Gestionar información sobre universidades, carreras e inscripciones
- Administrar coordinadores y mensajes automáticos
- Proporcionar información instantánea y precisa a los usuarios

### 1.3 Estructura del Manual
Este manual está organizado en secciones que cubren desde la instalación inicial hasta el uso avanzado del sistema. Puedes navegar directamente a la sección que necesites.

---

## 2. Instalación y Requisitos

### 2.1 Requisitos del Sistema

Antes de instalar el Bot CUDI, asegúrate de cumplir con los siguientes requisitos:

#### Servidor Web
- **Apache** 2.4+ o **Nginx** 1.18+
- **PHP** 8.0 o superior
- Extensiones PHP requeridas:
  - `mysqli` (conexión a base de datos)
  - `imap` (lectura de correos)
  - `mbstring` (manejo de caracteres especiales)
  - `openssl` (conexiones seguras)

#### Base de Datos
- **MySQL** 5.7+ o **MariaDB** 10.2+
- Usuario con permisos de creación de tablas y datos

#### Correo Electrónico
- Cuenta de correo con acceso IMAP habilitado
- Credenciales de aplicación (para Gmail) o contraseña de aplicación

#### Dependencias
- **Composer** (gestor de dependencias PHP)
- Librería **PHPMailer** 6.8+ (incluida en el proyecto)

### 2.2 Pasos de Instalación

#### Paso 1: Preparar el Entorno
1. Clona o copia el proyecto en tu servidor web
2. Asegúrate de tener permisos de escritura en la carpeta del proyecto

#### Paso 2: Instalar Dependencias
```bash
cd /ruta/del/proyecto
composer install
```

#### Paso 3: Configurar la Base de Datos
1. Crea una base de datos nueva en MySQL/MariaDB:
```sql
CREATE DATABASE bot_cudi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Importa la estructura de la base de datos:
```bash
mysql -u usuario -p bot_cudi < bot_cudi.sql
```

O desde phpMyAdmin:
- Selecciona la base de datos `bot_cudi`
- Ve a la pestaña "Importar"
- Selecciona el archivo `bot_cudi.sql`
- Haz clic en "Continuar"

#### Paso 4: Configurar Archivos de Configuración

**Editar `conexion.php`:**
```php
DB_HOST = 'localhost'      // Servidor de base de datos
DB_USER = 'tu_usuario'     // Usuario de MySQL
DB_PASS = 'tu_contraseña' // Contraseña de MySQL
DB_NAME = 'bot_cudi'       // Nombre de la base de datos
```

**Editar `config.php`:**
```php
// Configuración IMAP (recepción de correos)
IMAP_SERVER = '{imap.gmail.com:993/imap/ssl}INBOX'
IMAP_USERNAME = 'tu-email@gmail.com'
IMAP_PASSWORD = 'tu-contraseña-app'  // Contraseña de aplicación

// Configuración SMTP (envío de correos)
SMTP_HOST = 'smtp.gmail.com'
SMTP_USERNAME = 'tu-email@gmail.com'
SMTP_PASSWORD = 'tu-contraseña-app'
SMTP_PORT = 587

// Información del remitente
FROM_EMAIL = 'tu-email@gmail.com'
FROM_NAME = 'CUDI Bot'
```

**Nota para Gmail:**
- Debes generar una "Contraseña de aplicación" desde tu cuenta de Google
- Ve a: Configuración de Google → Seguridad → Verificación en 2 pasos → Contraseñas de aplicaciones

#### Paso 5: Configurar Permisos
```bash
chmod 644 config.php
chmod 644 conexion.php
chmod 755 bot.php
chmod 666 logs_admin.txt
chmod 644 admin_pass.php
```

#### Paso 6: Verificar la Instalación
1. Accede al panel de administración: `http://tu-dominio/admin_panel.php`
2. Inicia sesión con las credenciales por defecto (ver sección 3.1)
3. Verifica que puedas ver todas las secciones del panel

---

## 3. Acceso y Seguridad

### 3.1 Acceso al Panel de Administración

#### URL de Acceso
```
http://tu-dominio/admin_panel.php
```

#### Credenciales por Defecto
- **Usuario:** `admin`
- **Contraseña:** `cudi2024`

⚠️ **IMPORTANTE:** Cambia la contraseña inmediatamente después del primer acceso.

### 3.2 Cambio de Contraseña

Para cambiar tu contraseña:

1. Accede al panel de administración
2. Ve a la pestaña **"General"**
3. En la sección "Cambio de Contraseña":
   - Ingresa tu contraseña actual
   - Ingresa la nueva contraseña (mínimo 6 caracteres)
   - Confirma la nueva contraseña
4. Haz clic en **"Cambiar contraseña"**

### 3.3 Seguridad del Sistema

#### Contraseñas Seguras
- Las contraseñas se almacenan con hash bcrypt
- Se recomienda usar contraseñas de al menos 12 caracteres
- Combina letras mayúsculas, minúsculas, números y símbolos

#### Registro de Actividad
- Todas las acciones administrativas se registran en `logs_admin.txt`
- Incluye: usuario, fecha, hora, acción realizada y detalles

#### Cerrar Sesión
- Siempre cierra sesión cuando termines de trabajar
- El botón "Cerrar Sesión" está en el menú lateral

---

## 4. Panel de Administración - Guía Completa

El panel de administración está organizado en pestañas. Cada pestaña gestiona un aspecto específico del sistema.

### 4.1. General

**Ubicación:** Primera pestaña del menú lateral

#### Funcionalidades

**Resumen del Sistema:**
- Visualiza estadísticas rápidas:
  - Total de universidades
  - Total de carreras
  - Total de inscripciones
  - Total de coordinadores

**Cambio de Contraseña:**
- Formulario para actualizar tu contraseña de acceso
- Requiere contraseña actual y nueva contraseña (dos veces)

**Historial de Cambios:**
- Muestra las últimas acciones realizadas en el sistema
- Incluye fecha, usuario y descripción de la acción

**Ejemplo de Uso:**
```
1. Accede a la pestaña "General"
2. En "Cambio de Contraseña", ingresa:
   - Contraseña actual: cudi2024
   - Nueva contraseña: MiNuevaPass123!
   - Confirmar contraseña: MiNuevaPass123!
3. Haz clic en "Cambiar contraseña"
4. Verás un mensaje de confirmación
```

---

### 4.2. Universidades

**Ubicación:** Segunda pestaña del menú lateral

#### ¿Qué hace esta sección?
Gestiona la información de las universidades asociadas al sistema CUDI.

#### Funcionalidades

**Agregar Universidad:**
1. Haz clic en el botón "Agregar Universidad"
2. Completa el formulario:
   - **Nombre:** Nombre completo de la universidad (ej: "Universidad Nacional de Hurlingham")
   - **Estado:** Selecciona "Activa" o "Inactiva"
3. Haz clic en "Agregar"

**Editar Universidad:**
1. Localiza la universidad en la tabla
2. Haz clic en el botón "Editar" de esa fila
3. Modifica los campos necesarios
4. Haz clic en "Guardar cambios"

**Eliminar Universidad:**
⚠️ **ADVERTENCIA:** Eliminar una universidad también eliminará todas sus carreras asociadas.

1. Localiza la universidad en la tabla
2. Haz clic en el botón "Eliminar" de esa fila
3. Confirma la eliminación

**Buscador:**
- Utiliza el campo de búsqueda para filtrar universidades por nombre
- La búsqueda es en tiempo real

**Ejemplo de Uso:**
```
Agregar la Universidad Nacional de Hurlingham:
1. Ve a "Universidades"
2. Haz clic en "Agregar Universidad"
3. Nombre: "Universidad Nacional de Hurlingham"
4. Estado: "Activa"
5. Haz clic en "Agregar"
```

---

### 4.3. Carreras

**Ubicación:** Tercera pestaña del menú lateral

#### ¿Qué hace esta sección?
Administra las carreras ofrecidas por cada universidad.

#### Funcionalidades

**Agregar Carrera:**
1. Haz clic en "Agregar Carrera"
2. Completa el formulario:
   - **Nombre:** Nombre completo de la carrera
   - **Universidad:** Selecciona de la lista desplegable
3. Haz clic en "Agregar"

**Editar Carrera:**
1. Localiza la carrera en la tabla
2. Haz clic en "Editar"
3. Modifica los campos
4. Haz clic en "Guardar cambios"

**Eliminar Carrera:**
1. Localiza la carrera en la tabla
2. Haz clic en "Eliminar"
3. Confirma la eliminación

**Buscador:**
- Filtra carreras por nombre o universidad

**Ejemplo de Uso:**
```
Agregar la carrera "Enfermería Universitaria":
1. Ve a "Carreras"
2. Haz clic en "Agregar Carrera"
3. Nombre: "Enfermería Universitaria"
4. Universidad: Selecciona "Universidad Nacional de Hurlingham"
5. Haz clic en "Agregar"
```

---

### 4.4. Inscripciones

**Ubicación:** Cuarta pestaña del menú lateral

#### ¿Qué hace esta sección?
Controla los procesos de inscripción a las carreras, incluyendo fechas, requisitos y estados.

#### Funcionalidades

**Agregar Inscripción:**
1. Haz clic en "Agregar Inscripción"
2. Completa el formulario:
   - **Carrera:** Selecciona de la lista
   - **Estado:** "Abierta" o "Cerrada"
   - **Fecha de Inicio:** Formato YYYY-MM-DD
   - **Fecha de Fin:** Formato YYYY-MM-DD
   - **Mensaje para Inscripciones Abiertas:** (Opcional) Selecciona un mensaje predefinido
3. Haz clic en "Agregar"

**Editar Inscripción:**
1. Localiza la inscripción en la tabla
2. Haz clic en "Editar"
3. Modifica los campos necesarios
4. Haz clic en "Guardar cambios"

**Eliminar Inscripción:**
1. Localiza la inscripción en la tabla
2. Haz clic en "Eliminar"
3. Confirma la eliminación

**Buscador:**
- Filtra inscripciones por carrera o estado

**Estados de Inscripción:**
- **Abierta:** Las inscripciones están disponibles
- **Cerrada:** Las inscripciones no están disponibles

**Ejemplo de Uso:**
```
Abrir inscripciones para Enfermería:
1. Ve a "Inscripciones"
2. Haz clic en "Agregar Inscripción"
3. Carrera: "Enfermería Universitaria"
4. Estado: "Abierta"
5. Fecha de Inicio: 2025-02-01
6. Fecha de Fin: 2025-02-28
7. Haz clic en "Agregar"
```

---

### 4.5. Coordinadores

**Ubicación:** Quinta pestaña del menú lateral

#### ¿Qué hace esta sección?
Asigna y gestiona a los coordinadores de carreras. Los coordinadores son los responsables académicos que los usuarios pueden contactar.

#### Funcionalidades

**Agregar Coordinador:**
1. Haz clic en "Agregar Coordinador"
2. Completa el formulario:
   - **Clave:** Identificador único (ej: "enfermeria", "programacion")
   - **Email:** Correo electrónico del coordinador
   - **Universidad:** Selecciona de la lista
   - **Carrera:** Selecciona de la lista
3. Haz clic en "Agregar"

**Editar Coordinador:**
1. Localiza el coordinador en la tabla
2. Haz clic en "Editar"
3. Modifica los campos necesarios
4. Haz clic en "Guardar cambios"

**Eliminar Coordinador:**
1. Localiza el coordinador en la tabla
2. Haz clic en "Eliminar"
3. Confirma la eliminación

**Buscador:**
- Filtra coordinadores por clave, email, universidad o carrera

**Nota sobre Claves:**
- La clave se usa para identificar al coordinador en las consultas
- Debe ser única y descriptiva
- Ejemplos: "enfermeria", "programacion", "biotecnologia"

**Ejemplo de Uso:**
```
Agregar coordinador de Enfermería:
1. Ve a "Coordinadores"
2. Haz clic en "Agregar Coordinador"
3. Clave: "enfermeria"
4. Email: "enfermeria.cudi@unahur.edu.ar"
5. Universidad: "Universidad Nacional de Hurlingham"
6. Carrera: "Enfermería Universitaria"
7. Haz clic en "Agregar"
```

---

### 4.6. Respuestas (Mensajes Automáticos)

**Ubicación:** Sexta pestaña del menú lateral

#### ¿Qué hace esta sección?
Configura las respuestas predefinidas que el bot enviará automáticamente cuando detecte ciertas palabras clave en los correos recibidos.

#### Funcionalidades

**Agregar Mensaje:**
1. Haz clic en "Agregar Mensaje"
2. Completa el formulario:
   - **Título:** Título descriptivo del mensaje (ej: "INSCRIPCIONES ABIERTAS ENFERMERIA")
   - **Contenido:** El texto de la respuesta que enviará el bot
   - **Tipo de Mensaje:** Selecciona el tipo (Estático, Dinámico, etc.)
3. Haz clic en "Agregar"

**Editar Mensaje:**
1. Localiza el mensaje en la tabla
2. Haz clic en "Editar"
3. Modifica el contenido
4. Haz clic en "Guardar cambios"

**Activar/Desactivar Mensaje:**
- Los mensajes inactivos no serán usados por el bot
- Usa los botones "Activar" o "Desactivar" según necesites

**Eliminar Mensaje:**
1. Localiza el mensaje en la tabla
2. Haz clic en "Eliminar"
3. Confirma la eliminación

**Filtros:**
- Filtra mensajes por tipo usando el selector superior
- Busca por título o contenido

**Variables Dinámicas:**
Puedes usar variables que se reemplazarán automáticamente:
- `{CARRERA}` - Nombre de la carrera detectada
- `{FECHA}` - Fechas de inscripción o eventos
- `{EMAIL_COORDINADOR}` - Email del coordinador
- `{REQUISITOS}` - Requisitos de inscripción
- `{COSTO}` - Costo de la carrera
- `{UNIVERSIDAD}` - Nombre de la universidad
- `{LISTADO_TITULOS}` - Lista de temas disponibles

**Ejemplo de Mensaje:**
```
Título: PREINSCRIPCIONES

Contenido:
Estimado/a usuario,

Las inscripciones para {CARRERA} están actualmente abiertas.

Fechas: {FECHA}

Requisitos: {REQUISITOS}

Costo: {COSTO}

Para más información, puede contactar al coordinador en: {EMAIL_COORDINADOR}

Saludos cordiales,
CudiBot - Sistema Automatizado CUDI
```

---

### 4.7. Palabras Clave

**Ubicación:** Séptima pestaña del menú lateral

#### ¿Qué hace esta sección?
Gestiona las palabras clave que el bot usa para identificar qué mensaje enviar. El sistema busca estas palabras en los correos recibidos.

#### Funcionalidades

**Agregar Palabra Clave:**
1. Haz clic en "Agregar Palabra Clave"
2. Completa el formulario:
   - **Mensaje:** Selecciona el mensaje al que se asociará esta palabra
   - **Palabra:** La palabra o frase clave (ej: "inscripciones", "fechas de examen")
   - **Es Absoluta:** Marca si es una palabra clave absoluta (mayor prioridad)
   - **Prioridad:** Número del 1 al 4 (1 = mayor prioridad)
3. Haz clic en "Agregar"

**Tipos de Palabras Clave:**

**Palabras Absolutas:**
- Tienen mayor peso en la búsqueda
- Se usan para identificar consultas específicas
- Ejemplo: "coordinador", "inscripciones abiertas"

**Palabras Secundarias:**
- Tienen menor peso pero ayudan a refinar la búsqueda
- Ejemplo: "fechas", "requisitos", "costo"

**Prioridad:**
- **1:** Mayor prioridad (se evalúa primero)
- **2-3:** Prioridad media
- **4:** Menor prioridad

**Activar/Desactivar:**
- Las palabras clave inactivas no se consideran en la búsqueda
- Útil para deshabilitar temporalmente sin eliminar

**Ejemplo de Uso:**
```
Agregar palabra clave para inscripciones:
1. Ve a "Palabras Clave"
2. Haz clic en "Agregar Palabra Clave"
3. Mensaje: Selecciona "PREINSCRIPCIONES"
4. Palabra: "inscripciones abiertas"
5. Es Absoluta: ✓ (marcado)
6. Prioridad: 1
7. Haz clic en "Agregar"
```

---

### 4.8. Historial de Correos

**Ubicación:** Octava pestaña del menú lateral

#### ¿Qué hace esta sección?
Muestra un registro completo de todos los correos que el bot ha procesado y respondido.

#### Información Mostrada

- **Destinatario:** Email del usuario que recibió la respuesta
- **Asunto:** Asunto del correo original
- **Mensaje Enviado:** La respuesta que se envió
- **Mensaje Original:** El correo original recibido
- **Palabras Clave Encontradas:** Palabras que activaron la respuesta
- **Estado:** "Enviado" o "Error"
- **Fecha de Envío:** Cuándo se envió la respuesta

#### Funcionalidades

**Búsqueda:**
- Busca por destinatario, asunto o palabras clave
- Filtra por estado (enviado/error)

**Ver Detalles:**
- Haz clic en "Ver Detalles" para ver el correo completo

**Exportar:**
- Puedes copiar la información para análisis externo

**Ejemplo de Uso:**
```
Revisar correos enviados hoy:
1. Ve a "Historial de Correos"
2. Usa el filtro de fecha si está disponible
3. Revisa los correos enviados
4. Haz clic en "Ver Detalles" para ver el correo completo
```

---

### 4.9. Control del Bot

**Ubicación:** Novena pestaña del menú lateral

#### ¿Qué hace esta sección?
Permite controlar el funcionamiento del bot y ver su estado.

#### Funcionalidades

**Ejecutar Bot Manualmente:**
- Haz clic en "Ejecutar Bot" para procesar correos inmediatamente
- Útil para pruebas o procesamiento urgente

**Estado del Bot:**
- Muestra si el bot está activo o inactivo
- Información sobre la última ejecución

**Configuración:**
- Opciones de configuración del bot (si están disponibles)

---

### 4.10. Revisión de Correos

**Ubicación:** Décima pestaña del menú lateral

#### ¿Qué hace esta sección?
Muestra correos que fueron marcados para revisión manual, generalmente porque:
- Fueron detectados como posible spam
- No se encontraron palabras clave suficientes
- Tienen baja puntuación de coherencia

#### Funcionalidades

**Revisar Correos Pendientes:**
1. Ve a "Revisión de Correos"
2. Revisa los correos pendientes
3. Para cada correo puedes:
   - **Aprobar:** Enviar respuesta manual
   - **Rechazar:** Marcar como spam o no responder
   - **Responder Manualmente:** Escribir y enviar respuesta personalizada

**Información Mostrada:**
- Email del remitente
- Asunto y contenido del correo
- Razón del rechazo automático
- Puntuación de coherencia
- Palabras clave encontradas (si las hay)

**Ejemplo de Uso:**
```
Revisar correo marcado como spam:
1. Ve a "Revisión de Correos"
2. Localiza el correo pendiente
3. Lee el contenido y la razón del rechazo
4. Si es legítimo, haz clic en "Responder Manualmente"
5. Escribe la respuesta y envía
```

---

### 4.11. Inicio de Clases

**Ubicación:** Undécima pestaña del menú lateral

#### ¿Qué hace esta sección?
Registra y gestiona las fechas de inicio de clases y materias para cada carrera.

#### Funcionalidades

**Agregar Inicio de Clases:**
1. Haz clic en "Agregar Inicio de Clases"
2. Completa el formulario:
   - **Carrera:** Selecciona la carrera
   - **Fecha Confirmada:** Fecha confirmada de inicio (si aplica)
   - **Fecha de Materias:** Fecha de inicio de materias
   - **Confirmada:** Marca si la fecha está confirmada
3. Haz clic en "Agregar"

**Editar/Eliminar:**
- Similar a otras secciones, puedes editar o eliminar registros

**Ejemplo de Uso:**
```
Registrar inicio de clases para Enfermería:
1. Ve a "Inicio de Clases"
2. Haz clic en "Agregar Inicio de Clases"
3. Carrera: "Enfermería Universitaria"
4. Fecha Confirmada: 2025-03-15
5. Fecha de Materias: 2025-03-20
6. Confirmada: ✓ (marcado)
7. Haz clic en "Agregar"
```

---

### 4.12. Cursos de Ingreso (Preadmisiones)

**Ubicación:** Duodécima pestaña del menú lateral

#### ¿Qué hace esta sección?
Gestiona los procesos de pre-admisión o cursos de ingreso de las universidades.

#### Funcionalidades

**Agregar Preadmisión:**
1. Haz clic en "Agregar Preadmisión"
2. Completa el formulario:
   - **Universidad:** Selecciona la universidad
   - **Nombre:** Nombre del proceso (ej: "CBC UBA", "CI UNQUI")
   - **Estado:** "Abierta" o "Cerrada"
   - **Fecha de Inicio:** Fecha de inicio del proceso
   - **Fecha de Fin:** Fecha de fin del proceso
3. Haz clic en "Agregar"

**Editar/Eliminar:**
- Puedes modificar o eliminar procesos de preadmisión

**Ejemplo de Uso:**
```
Agregar proceso CBC UBA:
1. Ve a "Cursos de Ingreso"
2. Haz clic en "Agregar Preadmisión"
3. Universidad: "Universidad de Buenos Aires"
4. Nombre: "CBC - Ciclo Básico Común"
5. Estado: "Abierta"
6. Fecha de Inicio: 2025-01-15
7. Fecha de Fin: 2025-02-28
8. Haz clic en "Agregar"
```

---

### 4.13. Vista Previa

**Ubicación:** Decimotercera pestaña del menú lateral

#### ¿Qué hace esta sección?
Herramienta esencial para probar cómo responderá el bot a diferentes consultas sin enviar correos reales.

#### Funcionalidades

**Simulador de Consultas:**
1. Escribe una consulta en el campo de texto
2. Haz clic en "Generar Vista Previa" o presiona Enter
3. Verás:
   - La respuesta que generaría el bot
   - Las palabras clave detectadas
   - El mensaje seleccionado
   - Variables reemplazadas

**Ejemplos Rápidos:**
- Botones con consultas comunes para probar rápidamente
- Ejemplos: "inscripciones enfermería", "coordinador programación", etc.

**Configuración:**
- Opciones para mostrar/ocultar información técnica
- Vista previa automática mientras escribes (opcional)

**Ejemplo de Uso:**
```
Probar consulta sobre inscripciones:
1. Ve a "Vista Previa"
2. Escribe: "¿Cuándo abren las inscripciones para Enfermería?"
3. Haz clic en "Generar Vista Previa"
4. Revisa la respuesta generada
5. Verifica que las palabras clave sean correctas
6. Si es necesario, ajusta las palabras clave o mensajes
```

---

## 5. Flujo de Trabajo Recomendado

### 5.1 Configuración Inicial

Cuando configures el sistema por primera vez:

1. **Configurar Universidades**
   - Agrega todas las universidades asociadas
   - Verifica que estén marcadas como "Activas"

2. **Configurar Carreras**
   - Agrega todas las carreras disponibles
   - Asocia cada carrera a su universidad

3. **Asignar Coordinadores**
   - Asigna un coordinador a cada carrera
   - Verifica que los emails sean correctos

4. **Configurar Inscripciones**
   - Abre o cierra inscripciones según el calendario
   - Actualiza fechas regularmente

5. **Crear Mensajes Automáticos**
   - Crea mensajes para las consultas más frecuentes
   - Usa variables dinámicas cuando sea posible

6. **Configurar Palabras Clave**
   - Asocia palabras clave a cada mensaje
   - Marca palabras importantes como "absolutas"
   - Establece prioridades adecuadas

### 5.2 Mantenimiento Regular

**Diario:**
- Revisar correos pendientes de revisión
- Verificar que el bot esté funcionando
- Revisar historial de correos enviados

**Semanal:**
- Actualizar fechas de inscripciones si es necesario
- Revisar y actualizar mensajes automáticos
- Verificar que los coordinadores estén actualizados

**Mensual:**
- Revisar palabras clave y ajustar si es necesario
- Analizar consultas frecuentes y crear nuevos mensajes
- Limpiar correos antiguos del historial (opcional)

### 5.3 Antes de Temporadas de Inscripción

1. **Actualizar Información:**
   - Verifica fechas de inscripciones
   - Actualiza requisitos si cambiaron
   - Confirma emails de coordinadores

2. **Probar el Bot:**
   - Usa "Vista Previa" para probar consultas comunes
   - Verifica que las respuestas sean correctas
   - Ajusta palabras clave si es necesario

3. **Preparar Mensajes:**
   - Crea mensajes específicos para la temporada
   - Actualiza mensajes existentes con nueva información

---

## 6. Variables Dinámicas - Guía Completa

### 6.1 ¿Qué son las Variables Dinámicas?

Las variables dinámicas son marcadores especiales que el bot reemplaza automáticamente con información real cuando genera una respuesta.

### 6.2 Variables Disponibles

| Variable | Descripción | Ejemplo |
|----------|-------------|---------|
| `{CARRERA}` | Nombre de la carrera detectada | "Enfermería Universitaria" |
| `{FECHA}` | Fechas de inscripción o eventos | "01/02/2025 al 28/02/2025" |
| `{EMAIL_COORDINADOR}` | Email del coordinador | "enfermeria.cudi@unahur.edu.ar" |
| `{REQUISITOS}` | Requisitos de inscripción | "Secundario completo, DNI..." |
| `{COSTO}` | Costo de la carrera | "Gratuita" |
| `{UNIVERSIDAD}` | Nombre de la universidad | "Universidad Nacional de Hurlingham" |
| `{LISTADO_TITULOS}` | Lista de temas disponibles | Lista completa de mensajes |
| `{FECHA_MATERIAS}` | Fecha de inicio de materias | "15/03/2025" |
| `{FECHA_CONFIRMADA}` | Fecha confirmada de inicio | "10/03/2025" |

### 6.3 Cómo Usar Variables

**Ejemplo de Mensaje con Variables:**
```
Estimado/a usuario,

Las inscripciones para {CARRERA} están actualmente abiertas.

Fechas: {FECHA}

Requisitos: {REQUISITOS}

Costo: {COSTO}

Para más información, contacte al coordinador: {EMAIL_COORDINADOR}

Saludos cordiales,
CudiBot
```

**Resultado cuando se detecta "Enfermería":**
```
Estimado/a usuario,

Las inscripciones para Enfermería Universitaria están actualmente abiertas.

Fechas: 01/02/2025 al 28/02/2025

Requisitos: Secundario completo, DNI, certificado de aptitud psicofísica

Costo: Gratuita

Para más información, contacte al coordinador: enfermeria.cudi@unahur.edu.ar

Saludos cordiales,
CudiBot
```

### 6.4 Detección Automática

El bot detecta automáticamente:
- **Carreras:** Busca nombres de carreras en el texto del correo
- **Coordinadores:** Busca por clave de coordinador o carrera
- **Fechas:** Busca fechas relacionadas con inscripciones o eventos
- **Universidades:** Detecta nombres de universidades mencionadas

---

## 7. Sistema de Palabras Clave - Guía Avanzada

### 7.1 Cómo Funciona

El bot analiza el texto de los correos recibidos buscando palabras clave. Cuando encuentra coincidencias, calcula una puntuación y selecciona el mejor mensaje.

### 7.2 Tipos de Palabras Clave

**Palabras Absolutas:**
- Tienen mayor peso (10 puntos)
- Se usan para identificar consultas específicas
- Ejemplo: "coordinador", "inscripciones abiertas"

**Palabras Secundarias:**
- Tienen menor peso (5 puntos)
- Ayudan a refinar la búsqueda
- Ejemplo: "fechas", "requisitos", "costo"

### 7.3 Prioridad

La prioridad determina el orden de evaluación:
- **Prioridad 1:** Mayor prioridad (se evalúa primero)
- **Prioridad 2-3:** Prioridad media
- **Prioridad 4:** Menor prioridad

### 7.4 Mejores Prácticas

**Para Consultas Específicas:**
- Usa palabras absolutas con prioridad 1
- Ejemplo: "coordinador enfermería" → Mensaje sobre coordinador

**Para Consultas Generales:**
- Usa palabras secundarias con diferentes prioridades
- Ejemplo: "inscripciones" + "fechas" → Mensaje sobre inscripciones

**Variaciones:**
- Agrega variaciones de la misma palabra
- Ejemplo: "inscripción", "inscripciones", "inscribirse"

---

## 8. Solución de Problemas

### 8.1 Problemas de Acceso

**No puedo acceder al panel:**
- Verifica tu usuario y contraseña
- Asegúrate de que la conexión a la base de datos funcione
- Revisa los permisos del archivo `admin_pass.php`

**Olvidé mi contraseña:**
- Contacta al administrador del sistema
- O restablece manualmente editando `admin_pass.php` (requiere conocimiento técnico)

### 8.2 Problemas de Funcionamiento

**El bot no responde correos:**
- Verifica la configuración IMAP en `config.php`
- Asegúrate de que el cron job esté configurado (si usa ejecución automática)
- Ejecuta el bot manualmente desde "Control del Bot"
- Revisa los logs de errores

**Los mensajes no se guardan:**
- Verifica los permisos de escritura de los archivos
- Revisa la conexión a la base de datos
- Verifica que los campos requeridos estén completos

**Las respuestas son incorrectas:**
- Revisa las palabras clave asociadas a los mensajes
- Usa "Vista Previa" para probar consultas
- Verifica que los mensajes estén activos
- Revisa las prioridades de las palabras clave

### 8.3 Problemas de Base de Datos

**Error de conexión:**
- Verifica los datos en `conexion.php`
- Asegúrate de que el servidor de base de datos esté activo
- Verifica que el usuario tenga permisos adecuados

**Datos no se muestran:**
- Verifica que las tablas existan en la base de datos
- Revisa que los datos estén correctamente insertados
- Verifica la codificación de caracteres (debe ser UTF-8)

### 8.4 Problemas de Correo

**No se envían respuestas:**
- Verifica la configuración SMTP en `config.php`
- Para Gmail, asegúrate de usar una contraseña de aplicación
- Revisa los logs de PHPMailer si están disponibles

**Correos marcados como spam:**
- Revisa la configuración del remitente
- Verifica que el dominio tenga registros SPF y DKIM configurados
- Considera usar un servicio de correo profesional

---

## 9. Consejos y Mejores Prácticas

### 9.1 Gestión de Mensajes

- **Mantén mensajes actualizados:** Revisa y actualiza regularmente
- **Usa variables dinámicas:** Reduce la necesidad de múltiples mensajes
- **Sé claro y conciso:** Los mensajes largos pueden ser abrumadores
- **Prueba antes de publicar:** Usa siempre "Vista Previa"

### 9.2 Gestión de Palabras Clave

- **Agrega variaciones:** "inscripción", "inscripciones", "inscribirse"
- **Usa palabras absolutas sabiamente:** Solo para consultas muy específicas
- **Revisa regularmente:** Analiza qué palabras clave funcionan mejor
- **Prueba combinaciones:** Algunas consultas requieren múltiples palabras

### 9.3 Seguridad

- **Cambia contraseñas regularmente:** Al menos cada 3 meses
- **Revisa logs regularmente:** Detecta actividad sospechosa
- **Mantén backups:** Realiza copias de seguridad periódicas
- **Actualiza el sistema:** Mantén PHP y dependencias actualizadas

### 9.4 Optimización

- **Limpia el historial:** Elimina correos antiguos periódicamente
- **Desactiva mensajes no usados:** En lugar de eliminarlos
- **Organiza palabras clave:** Agrupa por tipo de consulta
- **Documenta cambios:** Mantén un registro de modificaciones importantes

---

## 10. Recursos Adicionales

### 10.1 Archivos Importantes

- `admin_panel.php` - Panel principal de administración
- `CudiBot.php` - Lógica principal del bot
- `config.php` - Configuración del sistema
- `conexion.php` - Configuración de base de datos
- `bot_cudi.sql` - Estructura de la base de datos
- `logs_admin.txt` - Registro de actividades

### 10.2 Soporte

Para obtener ayuda adicional:
- Revisa este manual completo
- Consulta los logs del sistema
- Contacta al equipo de desarrollo: cudiinfo@gmail.com

### 10.3 Documentación Técnica

Para información técnica avanzada, consulta el `manual_de_programador.md` en la carpeta de documentación.

---

## 11. Glosario de Términos

- **Bot:** Sistema automatizado que responde correos electrónicos
- **Coordinador:** Responsable académico de una carrera
- **IMAP:** Protocolo para recibir correos electrónicos
- **SMTP:** Protocolo para enviar correos electrónicos
- **Palabra Clave:** Palabra o frase que activa una respuesta específica
- **Mensaje Automático:** Respuesta predefinida que envía el bot
- **Variable Dinámica:** Marcador que se reemplaza con información real
- **Preadmisión:** Proceso previo a la inscripción formal
- **Vista Previa:** Simulador para probar respuestas del bot

---

## 12. Anexos

### 12.1 Ejemplos de Consultas Comunes

**Inscripciones:**
- "¿Cuándo abren las inscripciones para Enfermería?"
- "Quiero inscribirme en Programación"
- "Fechas de inscripción"

**Coordinadores:**
- "Necesito contactar al coordinador de Enfermería"
- "Email del coordinador de Programación"
- "Coordinador Biotecnología"

**Información General:**
- "¿Qué carreras tienen disponibles?"
- "Requisitos para ingresar"
- "Costos de las carreras"

### 12.2 Plantillas de Mensajes

**Plantilla de Inscripciones Abiertas:**
```
Estimado/a usuario,

Las inscripciones para {CARRERA} están actualmente abiertas.

Fechas: {FECHA}

Requisitos: {REQUISITOS}

Costo: {COSTO}

Para más información, puede contactar al coordinador en: {EMAIL_COORDINADOR}

Saludos cordiales,
CudiBot - Sistema Automatizado CUDI
```

**Plantilla de Coordinador:**
```
Buenos días,

Para consultas sobre {CARRERA}, puede contactar directamente al coordinador:

Email: {EMAIL_COORDINADOR}

Saludos cordiales,
CudiBot - Sistema Automatizado CUDI
```

---

**Versión del Manual:** 1.0  
**Última Actualización:** Enero 2025  
**Mantenido por:** Equipo de Desarrollo CUDI

---

*Este manual está diseñado para usuarios administrativos del sistema CudiBot. Para información técnica de desarrollo, consulta el Manual de Programador.*

