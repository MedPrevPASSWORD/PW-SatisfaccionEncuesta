# Sistema de Encuestas de Satisfacción - Facultad de Medicina
## 📋 Tabla de Contenidos
- [Descripción General](#descripción-general)
- [Objetivo del Proyecto](#-objetivo-del-proyecto)
- [Encuesta de Satisfacción](#encuesta-de-satisfacción)
- [Flujo General del Sistema](#flujo-general-del-sistema)
- [Tecnologías Utilizadas](#tecnologías-utilizadas)
- [Estructura del Sistema](#estructura-del-sistema)
- [Instalación](#-instalación)
- [Configuración para Producción](#configuración-para-producción)
- [Arquitectura Técnica](#arquitectura-técnica)
- [Base de Datos](#base-de-datos)
- [API y Endpoints](#api-y-endpoints)
- [Lógica Frontend](#lógica-frontend)

## 🏥 Descripción General
Este sistema forma parte del Módulo de Atención a Estudiantes PASSWORD de la Facultad de Medicina, dentro del área de Medicina Preventiva.

El proyecto consiste en una encuesta de satisfacción que los estudiantes contestan al finalizar su consulta en alguna de las tres áreas:
- Área Física
- Área Médica  
- Área Nutricional

Al finalizar su consulta, cada estudiante responde una encuesta de satisfacción, la cual mide la calidad del servicio recibido y la percepción general de la atención.

Las respuestas se registran en una base de datos centralizada y pueden ser consultadas posteriormente desde un panel administrativo por los responsables de cada área.

## 🎯 Objetivo del Proyecto

- Obtener retroalimentación directa sobre la atención brindada
- Evaluar desempeño y nivel de satisfacción del estudiante
- Facilitar estadísticas por área y experiencia
- Proveer datos para toma de decisiones y mejora continua

## Encuesta de Satisfacción

### Pregunta 1
**¿En qué área recibiste la atención?**
- Opciones: Nutrición, Medicina, Física
- Campo: p1-area_atencion

### Pregunta 2
**¿Cómo fue tu experiencia?**
- Opciones: satisfecho / normal / insatisfecho
- Campo: p2-experiencia

### Pregunta 3
**¿Tu atención se dio a tiempo?**
- Opciones: Sí (1), No (0)
- Campo: p3-puntualidad

### Pregunta 4
**¿Nos recomendarías con tus compañeros?**
- Opciones: Sí (1), No (0)
- Campo: p4-recomendacion

### Pregunta 5
**¿Te gustaría recibir orientación gratuita de un entrenador en el gimnasio?**
- Opciones: Sí (1), No (0)
- Campo: p5-entrenador

### Pregunta 6
**¿Te gustaría tener una plataforma digital para consultar tu rutina y progreso físico?**
- Opciones: Sí (1), No (0)
- Campo: p6-plataforma

### Pregunta 7
**Comentario o sugerencia**
- Campo: comentarios


## Flujo General del Sistema

1. El estudiante llega a su consulta en alguna de las áreas
2. Al finalizar, se le presenta un formulario digital (encuesta)
3. El estudiante responde:
    - Área donde recibió atención
    - Experiencia general
    - Puntualidad
    - Recomendación
    - Entrenador personalizado
    - Plataforma digital
    - Comentarios opcionales
4. El frontend envía las respuestas mediante una petición fetch() a send_response.php
5. Los datos se guardan en la base de datos
6. Los titulares pueden entrar a views/responses.html para:
    - Ver respuestas
    - Filtrar por área o experiencia
    - Exportar o analizar información desde DataTables
7. La página obtiene los datos mediante get_responses.php

## Tecnologías Utilizadas

| Componente | Tecnología |
|-----------|------------|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP (procedimental) |
| Base de Datos | MySQL |
| Librerías | DataTables |
| Otros | Fetch API, JSON |

## Estructura del Sistema

```
C:.
│   index.html
│   README.md
│   nombre_del_archivo.txt
│
├── css/
│   ├── admin.css
│   ├── fonts.css
│   └── style.css
│
├── fonts/
│   └── (tipografías Poppins…)
│
├── images/
│   └── iconos, imágenes SVG, imágenes de áreas
│
├── js/
│   ├── main.js
│   ├── alerts.js
│   └── responses.js
│
├── librerias/
│   ├── datatables.css
│   ├── datatables.js
│   └── datatables.min.js
│
├── php/
│   ├── conn.php
│   ├── get_responses.php
│   └── send_response.php
│
├── SQL/
│   └── pw_encuesta_de_satisfaccion.sql
│
└── views/
     └── responses.html
```

## 🚀 Instalación

### Prerrequisitos Técnicos

| Componente | Versión Mínima | Recomendada |
|------------|----------------|-------------|
| PHP | 7.0+ | 7.4+ |
| MySQL | 5.7+ | 8.0+ |
| Servidor Web | Apache | Apache|
| Navegador | Chrome  | Edge  |

### 📥 Pasos de Instalación Local

**Recomendamos usar VS Code como editor y XAMPP como servidor local**

1. Clonar o descargar el repositorio en el servidor web

https://github.com/MedPrevPASSWORD/PW-SatisfaccionEncuesta

![clonar repositorio](images/documentacion/instalacion-1.png)

2. Importar el archivo SQL `SQL/pw_encuesta_de_satisfaccion.sql` en la base de datos MySQL

![Importar SQL](images/documentacion/instalacion-4.png)

3. Configure `DB_HOST`, `DB_USER`, `DB_PASSWORD`, and `DB_NAME` as environment variables for Apache/PHP. Local development defaults to XAMPP's `root` user with an empty password; production does not use those defaults.

![configurar credenciales](images/documentacion/instalacion-2.png)

4. Asegurarse de que el servidor web tenga permisos para ejecutar archivos PHP

5. Acceder a `index.html` desde el navegador para ver el formulario de la encuesta

![acceder al formulario](images/documentacion/instalacion-3.png)

## Configuración para Producción

### Acerca del Servidor

El sistema puede ser desplegado en cualquier servidor web que soporte PHP y MySQL. Para este proyecto, se recomienda utilizar el **servidor SARA** de la Facultad de Medicina.

Use the institution's approved Apache and MySQL hosts. Do not store server addresses, account names, passwords, or tokens in this repository. Credentials previously included in this document must be rotated because they were committed to source control.


### Pasos para Despliegue en Producción

1. Subir todos los archivos al servidor web mediante Bitvise o similar

![Bitvise SSH Client](images/documentacion/despliegue-1.png)

![Bitvise login](images/documentacion/despliegue-2.png)

2. Arrastrar los archivos al directorio raíz del servidor web (normalmente `/var/www/html/`)

![Subir archivos al servidor](images/documentacion/despliegue-3.png)

3. Configure `APP_ENV=production`, `DB_HOST`, `DB_USER`, `DB_PASSWORD`, and `DB_NAME` in the Apache/PHP environment, outside the repository. Use a dedicated database account with only the required table privileges. Configure a random `ADMIN_API_TOKEN` (at least 32 random bytes) and serve the site over HTTPS.

If Apache runs PHP through CGI/FastCGI and does not forward the `Authorization` header, enable `CGIPassAuth On` for this site or configure the equivalent header forwarding in the virtual host. Keep `.htaccess` overrides enabled for the `php/` and `logs/` access rules, or apply equivalent rules in the virtual host.

![Configurar credenciales](images/documentacion/despliegue-4.png)

4. For a new empty database, import `SQL/pw_encuesta_de_satisfaccion.sql`. For an existing installation, take and verify a backup, select the existing database, then run `SQL/alter_add_p5_entrenador.sql`. Never import the fresh-install dump over an existing production database.

5. Test a submission and the protected admin dashboard; verify the new columns and timestamp in the database.

![Pagina en servidor ](images/documentacion/despliegue-5.png)


## Arquitectura Técnica

### Frontend

- Formulario HTML interactivo con validación en tiempo real
- Comunicación asíncrona mediante Fetch API
- Feedback visual mediante alertas y modales
- Tablas dinámicas con DataTables para administración

### Backend (PHP)
- send_response.php recibe y almacena información
- get_responses.php recupera resultados con filtros dinámicos

### Base de datos (MySQL)
- Tabla pw_encuesta_de_satisfaccion
- Campos: área, experiencia, puntualidad, recomendación, entrenador personalizado, comentarios, fecha

## Base de Datos

### Tabla: pw_encuesta_de_satisfaccion

| Campo | Tipo | Descripción |
|-------|------|-------------|
| id | INT (PK, AI) | Identificador |
| p1_area_atencion | VARCHAR(50) | Nutrición / Medicina / Física |
| p2_experiencia | VARCHAR(50) | experiencia |
| p3_puntualidad | TINYINT | 1=Sí, 0=No |
| p4_recomendacion | TINYINT | 1=Sí, 0=No |
| p5_entrenador | TINYINT | 1=Sí, 0=No |
| p6_plataforma | TINYINT | 1=Sí, 0=No |
| comentarios | TEXT | Opcional |
| fecha | DATETIME | Nullable for legacy rows; recorded for new submissions |

![Base de datos](images/documentacion/bd-1.png)

## API Y ENDPOINTS

### POST send_response.php

**Función:** Guarda una respuesta nueva de la encuesta.

**Entrada (JSON):**
```json
{
  "area_atencion": "nutricion",
  "experiencia": "satisfecho",
  "puntualidad": 1,
  "recomendacion": 1,
  "entrenador": 1,
  "plataforma": 1,
  "comentarios": "Muy buena atención"
}
```

**Salida (JSON):**
```json
{
  "success": true,
  "message": "Encuesta enviada con éxito"
}
```

**Acciones principales:**
- Recibe JSON desde fetch
- Valida datos requeridos
- Validates the exact allowed payload and uses a prepared statement
- Inserta en MySQL
- Devuelve respuesta JSON al frontend

### GET get_responses.php

**Función:** Obtiene todas las respuestas o aplica filtros (área, experiencia).

**Parámetros opcionales:**
```
?area=medicina  
?experiencia=satisfecho  
```

**Ejemplo:**
```
get_responses.php?area=fisica&experiencia=normal
```

**Salida:**
```json
{
  "success": true,
  "count": 34,
  "data": [ ... ],
  "message": "Datos filtrados por: area=fisica, experiencia=normal"
}
```

**Características:**
- Construcción de filtros dinámicos
- Prepared Statements
- Ordenado por `fecha` y luego `id` descendentes
- Requiere `Authorization: Bearer <ADMIN_API_TOKEN>` in production
- Retorno en formato JSON

### Migraciones de base de datos

`SQL/alter_add_p5_entrenador.sql` requires the target database to be selected and the existing table to be present. It conditionally adds the trainer, platform, and `fecha` columns plus the timestamp index, and can be run again safely. Existing records are preserved; their `fecha` remains `NULL` because the old database did not record submission times. New submissions receive a timestamp from the application insert.

Fresh installations should import only `SQL/pw_encuesta_de_satisfaccion.sql`. Do not run that schema dump against a database containing production data.

For an existing production database, take a verified backup first, then run:

```sh
mysqldump --single-transaction --user="$DB_USER" --password "$DB_NAME" > survey-before-upgrade.sql
mysql --user="$DB_USER" --password "$DB_NAME" < SQL/alter_add_p5_entrenador.sql
mysql --user="$DB_USER" --password "$DB_NAME" -e "SHOW COLUMNS FROM pw_encuesta_de_satisfaccion; SHOW INDEX FROM pw_encuesta_de_satisfaccion;"
```

For a fresh database, import `SQL/pw_encuesta_de_satisfaccion.sql` instead of running the migration. Generate the admin token with `openssl rand -hex 32` and store it only in the server environment.

## Lógica Frontend

### main.js
Encargado de:
- Ocultar alertas al cargar la página
- Validar formulario
- Enviar los datos a send_response.php
- Mostrar modal de éxito temporal
- Controlar comportamiento visual de iconos (toggle)
- Confirmar selección de cada pregunta antes de enviar

### responses.js
Encargado de:
- Consumir get_responses.php
- Mostrar resultados en una tabla DataTable
- Filtrar datos por área

### alerts.js
Encargado de:
- Diseñar las funciones para mostrar alertas personalizadas
- Función showSuccessAlert() para mostrar alerta de éxito
- Función showFailedAlert(message) para mostrar alerta de error con mensaje dinámico

## 🔧 Mantenimiento y Soporte

### Monitoreo
- Verificar diariamente que haya respuestas nuevas en la base de datos, usando el panel administrativo
- Revisar logs de errores de PHP y MySQL
- Monitorear el rendimiento de las consultas, al haber potencialmente muchos registros, optimizar índices si es necesario. 
  De momento no es necesario, pero es recomendable tenerlo en cuenta para el futuro.

### Backups
- Backup automático de la base de datos (Lo realiza SARA diariamente y se guardan en google drive de medicina preventiva, la carpeta se llama respaldos)
- Backup manual antes de actualizaciones (Realizarlo antes de cualquier cambio mayor)
- Para restaurar la base de datos, usar phpMyAdmin o línea de comandos MySQL, importando el archivo SQL correspondiente. Se recomienda probar en un entorno de desarrollo antes de restaurar en producción.

### Troubleshooting
- Error común: Conexión a BD fallida → Verificar credenciales en conn.php sobretodo al cambiar de entorno de local a producción.
- Error: Permisos insuficientes → Verificar permisos de escritura en servidor, el servidor web debe tener permisos para ejecutar archivos PHP y escribir en la base de datos. SARA ya tiene estos permisos configurados.
- Error: DataTables no carga → Verificar rutas de librerías, asegurarse de que los archivos JS y CSS de DataTables estén correctamente referenciados en responses.html.
- Error: Respuestas no se guardan → Verificar consola del navegador para errores JS, y logs de PHP para errores en send_response.php.