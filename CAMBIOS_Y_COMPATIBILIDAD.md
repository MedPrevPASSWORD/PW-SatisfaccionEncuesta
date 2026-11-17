# Cambios implementados y compatibilidad

Este documento describe los cambios aplicados al sistema de encuestas, qué comportamiento modifica cada uno y qué debe considerarse al instalar o actualizar el proyecto.

## Resumen

Se conservaron las dos preguntas añadidas: orientación de entrenador (`p5_entrenador`) y plataforma digital (`p6_plataforma`). Ambas son obligatorias y sus respuestas Sí/No se guardan como `1`/`0`. El formulario, el endpoint PHP, la tabla y el panel administrativo usan los mismos datos.

También se endurecieron la conexión a MySQL, la validación del API, el acceso al panel y la presentación de comentarios. La migración para instalaciones existentes conserva los registros y se puede ejecutar repetidamente.

## Conexión a la base de datos

### Configuración por entorno

`php/conn.php` ya no contiene credenciales fijas. Incluye `php/load_env.php`, que carga las claves permitidas desde `.env` en la raíz del proyecto y las pone disponibles para `getenv()`. También acepta que esas variables vengan del entorno del proceso PHP/Apache:

| Variable | Uso |
| --- | --- |
| `APP_ENV` | Ambiente de ejecución. Debe ser `production` en producción. Si no se define, el código asume `development`. |
| `DB_HOST` | Host o dirección del servidor MySQL/MariaDB. |
| `DB_USER` | Usuario de la base de datos. |
| `DB_PASSWORD` | Contraseña de ese usuario. En ambientes distintos de desarrollo debe existir y no estar vacía. |
| `DB_NAME` | Nombre de la base; por defecto, solo en desarrollo, es `pw-encuesta-satisfaccion`. |

Una variable que Apache/PHP ya tenga definida tiene prioridad sobre `.env`, incluso si su valor está vacío. El cargador reconoce líneas `CLAVE=valor`, líneas de comentario que comienzan con `#`, el prefijo opcional `export ` y valores rodeados por comillas simples o dobles. No interpreta interpolaciones, secuencias de escape ni comentarios al final de una línea; usa una línea aparte para cada comentario.

En `development`, si una variable no está en `.env` ni en el entorno del proceso, se conservan valores convenientes para XAMPP: host `127.0.0.1`, usuario `root`, contraseña vacía y base `pw-encuesta-satisfaccion`. Estos valores no deben utilizarse como configuración de producción.

En cualquier ambiente distinto de `development`, el código falla de forma cerrada si falta cualquiera de las cuatro variables `DB_*` o si la contraseña está vacía. Por ello, **es obligatorio definir `APP_ENV=production` en `.env` o en Apache/PHP**; omitirlo activa los valores de desarrollo. En XAMPP sobre Windows, si Apache corre como servicio, definir `$env:DB_USER=...` en una terminal no cambia el entorno del servicio ya iniciado. Al usar `.env`, confirma que esté en la raíz del proyecto junto a `index.html` y que Apache/PHP pueda leerlo.

### Efectos y compatibilidad de conexión

- La conexión usa `mysqli` con excepciones (`MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT`). Los endpoints capturan fallos y responden con mensajes genéricos; los detalles se escriben en el log del servidor PHP.
- Se establece `utf8mb4` al conectar. Esto permite almacenar correctamente texto en español y caracteres Unicode; la base/tablas deben seguir usando un juego de caracteres compatible, como el que define el esquema incluido.
- El host de desarrollo predeterminado cambió a `127.0.0.1`, que conecta por TCP. Si MySQL está en otro host/puerto o se requiere un mecanismo local distinto, hay que definir `DB_HOST` según la infraestructura.
- `conn.php` ya no responde con detalles de conexión si alguien intenta abrirlo directamente; la inclusión desde los endpoints sigue funcionando. La regla raíz `.htaccess` deniega la descarga de `.env`; requiere Apache 2.4 y que `AllowOverride` permita estas reglas.
- El usuario de aplicación necesita `SELECT` para consultar respuestas e `INSERT` para recibir encuestas. La migración requiere permisos de DDL y debe ejecutarla por separado un usuario autorizado; no es necesario dar esos permisos al usuario PHP de ejecución.
- `get_responses.php` utiliza `mysqli_stmt::get_result()`, que requiere `mysqlnd`. Está presente en la instalación XAMPP validada. En servidores PHP sin `mysqlnd`, se debe habilitar esa extensión o adaptar la lectura del statement antes de desplegar.

### Protección del panel

`php/get_responses.php` requiere `ADMIN_API_TOKEN` en cualquier ambiente diferente de `development`. El token debe tener al menos 64 caracteres hexadecimales, equivalente a 32 bytes aleatorios; se puede generar con `openssl rand -hex 32`. Se compara mediante `hash_equals` y se envía en el encabezado:

```http
Authorization: Bearer <token>
```

El panel lo conserva en `sessionStorage` durante la pestaña; al cerrar la sesión de acceso se elimina. Si el token no está configurado correctamente, el endpoint responde `503`; sin un token válido responde `401`. La página estática del panel puede abrirse, pero la API no entrega respuestas sin autorización.

En Apache CGI/FastCGI, hay que verificar que el servidor pase el encabezado `Authorization` a PHP. Puede requerirse `CGIPassAuth On` o una regla equivalente en el virtual host. Si Apache no lo reenvía, el panel responderá `401` aunque el usuario haya escrito el token.

## Formulario y envío

### `index.html` y `js/main.js`

- Se mantienen las preguntas de entrenador y plataforma como obligatorias; las preguntas de área y experiencia también quedan expresamente marcadas como requeridas.
- El payload incluye `area_atencion`, `experiencia`, `puntualidad`, `recomendacion`, `entrenador`, `plataforma` y `comentarios`, con los nombres que espera PHP.
- Se previenen envíos simultáneos desde la interfaz, se deshabilita temporalmente el botón y se muestra el resultado del servidor.
- El formulario queda identificado con idioma español y las opciones visuales de radio pueden enfocarse con teclado.

### `php/send_response.php`

- Solo acepta `POST` con `Content-Type: application/json`, JSON válido y una solicitud de hasta 16 KiB.
- Rechaza campos requeridos ausentes, campos desconocidos, valores no permitidos y tipos inválidos. Área y experiencia se comparan contra listas permitidas; las cuatro respuestas Sí/No aceptan únicamente `1` o `0` como entero o cadena y se convierten a enteros antes de guardar.
- El comentario es opcional, debe ser texto válido y no puede superar 500 caracteres.
- La inserción usa un statement preparado; no concatena datos de usuario en SQL.
- Una inserción correcta responde `201`. Los errores de validación devuelven `400`, el método incorrecto `405`, el tipo de contenido incorrecto `415` y una solicitud excesiva `413`. Los errores internos devuelven un mensaje genérico `500` sin revelar detalles de MySQL.
- Los nuevos registros reciben `fecha` desde la inserción SQL con `CURRENT_TIMESTAMP`.

## Base de datos y migraciones

### Esquema para instalaciones nuevas

`SQL/pw_encuesta_de_satisfaccion.sql` ahora define:

| Columna | Tipo/uso |
| --- | --- |
| `id` | Identificador autoincremental; una base nueva comienza en 1. |
| `fecha` | `DATETIME NULL`; los registros creados por la aplicación reciben la hora de inserción. |
| `p1_area_atencion` | Área seleccionada. |
| `p2_experiencia` | Experiencia seleccionada. |
| `p3_puntualidad` | `TINYINT(1)`, 1=Sí y 0=No. |
| `p4_recomendacion` | `TINYINT(1)`, 1=Sí y 0=No. |
| `p5_entrenador` | `TINYINT(1)`, 1=Sí y 0=No. |
| `p6_plataforma` | `TINYINT(1)`, 1=Sí y 0=No. |
| `comentarios` | Comentario opcional. |

El índice `idx_survey_fecha_id` ayuda al ordenamiento por fecha e identificador. Se retiraron las filas de ejemplo del dump para que una instalación limpia no incluya respuestas de prueba.

### Actualización de bases existentes

`SQL/alter_add_p5_entrenador.sql` consulta `information_schema` antes de agregar `p5_entrenador`, `p6_plataforma`, `fecha` y el índice. Si ya existen, los omite; por tanto resuelve el conflicto entre el dump y la migración anterior, y se puede volver a ejecutar.

La migración requiere que la base correcta esté seleccionada y que `pw_encuesta_de_satisfaccion` exista. Agregar columnas nuevas no elimina ni modifica las respuestas existentes. Si una instalación antigua no tenía `fecha`, las respuestas históricas quedan con `NULL`: el sistema no inventa horas para registros pasados. Las nuevas inserciones sí registran fecha. Si `fecha` ya existía, la migración la conserva sin cambiar su tipo.

Para un respaldo y actualización desde una terminal compatible con MySQL:

```sh
mysqldump --single-transaction --user="$DB_USER" --password "$DB_NAME" > survey-before-upgrade.sql
mysql --user="$DB_USER" --password "$DB_NAME" < SQL/alter_add_p5_entrenador.sql
mysql --user="$DB_USER" --password "$DB_NAME" -e "SHOW COLUMNS FROM pw_encuesta_de_satisfaccion; SHOW INDEX FROM pw_encuesta_de_satisfaccion;"
```

Para una base vacía, importar solo `SQL/pw_encuesta_de_satisfaccion.sql`; **no** importar ese dump encima de una base con datos. La migración declara compatibilidad con MySQL 5.7+ y MariaDB compatible con esas sentencias. Se probó localmente con MariaDB 10.11. Las alteraciones de tablas pueden bloquear escrituras durante su ejecución según el motor/tamaño; programar la actualización de producción en una ventana apropiada.

## Consulta y panel administrativo

### `php/get_responses.php`

- La consulta selecciona las ocho columnas de respuesta más `id` y `fecha`, incluida la nueva respuesta `p6_plataforma`.
- Solo acepta los filtros `area` y `experiencia`, valida los valores permitidos y los pasa mediante statement preparado.
- Ordena por `fecha DESC, id DESC`. Las fechas históricas `NULL` quedan después de las fechas conocidas al ordenar de forma descendente.
- Responde JSON con `success`, `count`, `data` y `message`; ante errores responde `500` genérico y registra el detalle en el log de PHP.
- Envía `Cache-Control: no-store` para que las respuestas no queden almacenadas en caché.

### `views/responses.html` y `js/responses.js`

- La tabla presenta fecha, área, experiencia, puntualidad, recomendación, entrenador, plataforma y comentarios.
- Los filtros de área envían los valores en minúsculas que espera el API; también se puede combinar área con experiencia.
- Las celdas se crean con `textContent` en vez de insertar comentarios como HTML. Un comentario que contenga etiquetas se muestra como texto, evitando XSS almacenado.
- Hay estados para carga, resultado vacío, falta de autorización y error de API. DataTables conserva búsqueda, paginación y ordenamiento por fecha.
- Se carga una sola copia local/minificada de DataTables, evitando inicializar dependencias duplicadas.

## Logs y archivos protegidos

- `php/logs.php` ya no abre otra conexión a base de datos ni registra respuestas; las fallas van al log del servidor mediante `error_log`.
- Se eliminaron los archivos rastreados `logs/errors.log` y `logs/inserts.log`, que podían contener datos de encuestas, y se ignoran futuros `logs/*.log`.
- Se eliminó `php/a.php`, que era un endpoint de pruebas.
- `php/.htaccess` bloquea el acceso web directo a los archivos internos `conn.php` y `logs.php`; `logs/.htaccess` bloquea todo el directorio de logs. Esto requiere Apache 2.4 y que las reglas `.htaccess` estén habilitadas; en caso contrario, configura reglas equivalentes en el virtual host.
- Las credenciales antes escritas en la documentación fueron retiradas. Borrarlas del archivo actual no las elimina del historial de Git: hay que rotarlas y, si corresponde, limpiar el historial según el proceso del repositorio.

## Archivos afectados

| Archivo | Cambio principal |
| --- | --- |
| `php/conn.php`, `php/load_env.php` | Carga de `.env` y conexión por variables, charset, errores estrictos y sin acceso directo. |
| `php/send_response.php` | Validación estricta, respuestas HTTP/JSON, inserción preparada y timestamp. |
| `php/get_responses.php` | Token administrativo, filtros validados, consulta completa y errores seguros. |
| `php/logs.php` | Logging de errores del servidor sin registrar respuestas ni abrir conexiones. |
| `SQL/pw_encuesta_de_satisfaccion.sql` | Esquema completo, fecha, índice y dump limpio. |
| `SQL/alter_add_p5_entrenador.sql` | Migración condicional para instalaciones existentes. |
| `index.html`, `js/main.js`, `js/alerts.js`, `css/style.css` | Requeridos, payload completo, anti doble envío, mensajes y accesibilidad móvil/teclado. |
| `views/responses.html`, `js/responses.js`, `css/admin.css` | Autorización, filtros, tabla completa, renderizado seguro y ajuste móvil. |
| `documentacion.md`, `README.md` | Instrucciones actualizadas y eliminación de credenciales expuestas. |
| `.gitignore`, `.htaccess`, `php/.htaccess`, `logs/.htaccess` | Protección de secretos y archivos privados. |
| `php/a.php`, `logs/errors.log`, `logs/inserts.log` | Eliminados por ser archivos de prueba/logs con riesgo de exponer datos. |

## Compatibilidad y supuestos

- Se requiere PHP con `mysqli`, `mysqlnd` y soporte de `Throwable` (PHP 7+). La prueba local usó PHP 8.5; conviene validar la versión exacta de producción.
- Se requiere MySQL 5.7+ o MariaDB compatible con `PREPARE`, `information_schema` y los `ALTER TABLE` de la migración. La prueba local de migración se hizo con MariaDB 10.11.
- El nombre de las columnas se normalizó en el esquema nuevo a minúsculas. MySQL/MariaDB permite referenciar columnas sin distinguir mayúsculas/minúsculas, y se probó la consulta contra la tabla local existente que tenía `P3_puntualidad` en mayúsculas.
- La consulta PHP devuelve el conjunto completo de respuestas; DataTables pagina en el navegador. Si el volumen crece mucho, deberá cambiarse a paginación del lado del servidor.
- No se añadió rate limit al endpoint público de encuestas. Si se expone a Internet, se recomienda limitar solicitudes en Apache/WAF y monitorear abuso.

## Pruebas realizadas

- Se ejecutó `php -l` en todos los PHP del directorio y pasó; también pasó `git diff --check`.
- La migración se probó en una base desechable con tabla antigua y fila previa: preservó la fila/comentario, agregó las columnas faltantes, dejó la fecha histórica en `NULL` y pudo ejecutarse otra vez. También se probó sobre una instalación nueva ya creada desde el esquema.
- Se envió una encuesta completa a una base desechable, se verificaron los cuatro valores `0/1`, la fecha y la visualización de ambas respuestas nuevas en el panel.
- Se probaron campos faltantes, valores inválidos, campo desconocido, tipo de contenido incorrecto y método incorrecto; las respuestas JSON y códigos HTTP fueron los esperados.
- Se comprobó el token del panel en modo producción de prueba: sin token respondió `401`; con token válido cargó el panel.
- Se probó un comentario con HTML y se mostró como texto sin crear nodos ejecutables. También se verificó un doble evento de envío, filtros combinados y el ancho móvil.
- El Apache/MariaDB local respondió con 1,374 registros ordenados por fecha. Solo se consultó su conteo/esquema; el envío de prueba se realizó en una base desechable y el conteo local permaneció en 1,374.

Estas pruebas son locales y no sustituyen una validación de configuración en el servidor de producción. Antes de desplegar, confirma variables de entorno, permisos mínimos de MySQL, reenvío del encabezado `Authorization`, HTTPS, reglas Apache y rotación de credenciales antiguas.