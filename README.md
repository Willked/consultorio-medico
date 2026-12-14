# Sistema de Gestión de Citas Médicas

Aplicación web en **PHP 8 nativo** con arquitectura **MVC**, base de datos **MySQL/MariaDB** mediante **PDO**, interfaz con **Bootstrap 5** y JavaScript para interacciones básicas. La aplicación no utiliza frameworks; Composer se emplea únicamente para dependencias de desarrollo y pruebas (PHPUnit 9.6), y Node.js/npm para las pruebas E2E con Playwright.

> **Estado:** Actividad 2 — dashboard administrativo y módulos completos de pacientes, médicos y citas médicas, con infraestructura de pruebas automatizadas unitarias, de integración, funcionales HTTP y E2E (Playwright + Chromium).

## Características principales

- **Dashboard administrativo** con indicadores generales, citas del día, próximas citas y accesos rápidos.
- **Pacientes:** registro, listado con búsqueda, ficha, edición y eliminación con confirmación.
- **Médicos:** registro, listado con búsqueda, ficha, edición, eliminación y control de estado (`Activo` / `Inactivo`).
- **Citas médicas:** registro con paciente y médico activo, reprogramación, cancelación, cambio de estado y reglas de disponibilidad.
- **Seguridad:** consultas preparadas con PDO en todos los modelos, escape de salida HTML con `e()`, protección de carpetas internas con `.htaccess`, validaciones de servidor y de interfaz.
- **Datos de prueba:** script CLI idempotente con transacciones PDO para poblar la base.
- **Pruebas automatizadas:** PHPUnit 9.6 (unitarias, de integración y funcionales HTTP) y Playwright 1.61.1 con Chromium (E2E), ejecutadas contra la base exclusiva `consultorio_medico_test`.

## Tecnologías

| Componente | Detalle |
| --- | --- |
| Lenguaje | PHP 8.0+ (probado en PHP 8.0.30) |
| Base de datos | MySQL / MariaDB (probado en MariaDB 10.4.32) |
| Acceso a datos | PDO con preparaciones nativas (`EMULATE_PREPARES = false`) |
| Interfaz | Bootstrap 5.3 (CDN) + CSS propio |
| JavaScript | Nativo (confirmación de eliminaciones y diagnóstico de conexión) |
| Servidor | Apache con `mod_rewrite` (XAMPP); PHP Built-in en `127.0.0.1:8899` para pruebas |
| Pruebas PHP | PHPUnit 9.6.39 (Composer) |
| Pruebas E2E | Playwright `@playwright/test` 1.61.1 + Chromium |
| Node.js / npm | Node.js 20.19.2 / npm 10.8.2 (pruebas E2E) |

## Estructura del proyecto

```text
consultorio-medico/
├── bin/
│   └── check-db.php             # Verificación de conexión por CLI
├── config/
│   ├── config.php               # Configuración general, rutas y zona horaria
│   └── database.php             # Credenciales de MySQL (PDO), admite variables de entorno
├── controllers/
│   ├── CitaController.php       # CRUD y reglas de negocio de citas
│   ├── ErrorController.php      # Manejo de errores HTTP
│   ├── HomeController.php       # Dashboard y diagnóstico JSON
│   ├── MedicoController.php     # CRUD de médicos
│   └── PacienteController.php   # CRUD de pacientes
├── core/
│   ├── bootstrap.php            # Carga config, helpers, sesión y autoloader
│   ├── Controller.php           # Clase base de controladores (vistas, JSON, redirección)
│   ├── Database.php             # Conexión PDO (Singleton) y estado
│   ├── helpers.php              # e(), url(), current_route(), flash_*(), fecha_es(), fecha_hora_es()
│   ├── Model.php                # Clase base de modelos
│   └── Router.php               # Enrutador (rutas explícitas + convención)
├── database/
│   ├── schema.sql               # Base de datos y tablas (pacientes, medicos, citas)
│   └── seed-test-data.php       # Datos ficticios para pruebas (CLI, idempotente)
├── models/
│   ├── Cita.php                 # Modelo de citas (PDO y disponibilidad)
│   ├── Medico.php               # Modelo de médicos (PDO)
│   └── Paciente.php             # Modelo de pacientes (PDO)
├── public/
│   ├── css/styles.css           # Estilos personalizados
│   ├── img/                     # Imágenes
│   └── js/app.js                # Interacciones básicas
├── views/
│   ├── citas/                   # Listado, registro, reprogramación y detalle de citas
│   ├── errors/
│   │   ├── 404.php              # Vista de página no encontrada
│   │   └── 500.php              # Vista de error interno
│   ├── home/index.php           # Dashboard administrativo
│   ├── layouts/main.php         # Layout principal con Bootstrap 5
│   ├── medicos/                 # Listado, registro, edición y ficha de médicos
│   └── pacientes/               # Listado, registro, edición y ficha de pacientes
├── tests/
│   ├── .env.testing.local.example # Plantilla de credenciales locales de prueba
│   ├── bootstrap.php            # Bootstrap aislado para PHPUnit
│   ├── setup-database.php       # Crea/verifica consultorio_medico_test
│   ├── E2E/                     # Pruebas E2E con Playwright y Chromium
│   │   ├── confirm-dialog.spec.js   # Confirmación data-confirm (omitida con BD vacía)
│   │   ├── dashboard.smoke.spec.js  # Smoke test del Dashboard en Chromium
│   │   ├── db-status.spec.js        # Botón #btn-test-db: éxito y error simulado
│   │   └── navigation.spec.js       # Navegación principal y accesos rápidos
│   ├── Fixtures/                # Reservado para fixtures en archivos (opcional)
│   ├── Functional/              # Pruebas HTTP funcionales (soporte, pacientes, médicos, citas, dashboard)
│   ├── Integration/             # Pruebas de integración (Fixtures, BD, modelos, dashboard)
│   ├── Support/
│   │   ├── DatabaseTestCase.php # Base de integración: reset de BD y helpers
│   │   ├── Fixtures.php         # Fábrica PDO de pacientes, médicos y citas
│   │   ├── HttpClient.php       # Cliente cURL con cookies y redirecciones
│   │   ├── HttpResponse.php     # Respuesta HTTP (status, headers, body, JSON)
│   │   ├── router.php           # Emula .htaccess en PHP Built-in
│   │   ├── TestDatabase.php     # DDL, guardia de seguridad y reinicio controlado
│   │   ├── WebServer.php        # Servidor PHP Built-in para pruebas
│   │   └── WebTestCase.php      # Base para pruebas HTTP (reset + servidor)
│   └── Unit/                    # Pruebas unitarias puras
├── composer.json                # Dependencias de desarrollo (PHPUnit 9.6)
├── composer.lock                # Versiones bloqueadas de Composer
├── package.json                 # Dependencias y scripts E2E (npm / Playwright)
├── package-lock.json            # Versiones bloqueadas de npm
├── playwright.config.js         # Configuración E2E (Chromium y servidor de pruebas)
├── phpunit.xml                  # Configuración de PHPUnit
├── .gitignore
├── .htaccess                    # Reescritura de URL y protección de carpetas
├── index.php                    # Front Controller (punto de entrada)
└── README.md
```

## Requisitos

- XAMPP con **PHP 8.0 o superior** y **MySQL/MariaDB**
- Extensiones PHP: `pdo_mysql`, `mbstring`
- Apache con `mod_rewrite` habilitado (activo por defecto en XAMPP)
- [Composer](https://getcomposer.org/) (solo para dependencias de desarrollo/pruebas PHP)
- [Node.js](https://nodejs.org/) 20.x y npm 10.x (solo para pruebas E2E con Playwright)
- Navegador web

## Puesta en marcha

1. **Iniciar servicios:** abre el Panel de Control de XAMPP y activa **Apache** y **MySQL**.

2. **Crear la base de datos.** Desde la raíz del proyecto:

   ```bat
   cd C:\xampp\htdocs\consultorio-medico
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   ```

   O bien importa [`database/schema.sql`](database/schema.sql) desde phpMyAdmin (`http://localhost/phpmyadmin`). El script crea la base `consultorio_medico` y las tablas `pacientes`, `medicos` y `citas`.

3. **Revisar credenciales.** Por defecto el proyecto usa `127.0.0.1:3306`, base `consultorio_medico`, usuario `root` y contraseña vacía, definidos en [`config/database.php`](config/database.php). Ajusta los valores si tu instalación es distinta; también se pueden sobrescribir con las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`.

4. **(Opcional) Cargar datos de prueba.** Ver la sección [Datos de prueba](#datos-de-prueba):

   ```bat
   C:\xampp\php\php.exe database\seed-test-data.php
   ```

5. **Abrir la aplicación:**

   ```text
   http://localhost/consultorio-medico/
   ```

## Base de datos

| Tabla | Descripción | Restricciones destacadas |
| --- | --- | --- |
| `pacientes` | Información personal y de contacto del paciente | `documento` único, índices por apellidos/nombres |
| `medicos` | Profesionales con su especialidad y estado | `documento` único, `estado` ENUM(`Activo`,`Inactivo`), índices por especialidad y estado |
| `citas` | Citas que relacionan paciente, médico, fecha, hora, motivo y estado | FK a `pacientes.id` y `medicos.id` (`ON UPDATE CASCADE ON DELETE RESTRICT`), `estado` ENUM(`Pendiente`,`Confirmada`,`Atendida`,`Cancelada`), índice compuesto `(medico_id, fecha, hora)` |

Relaciones: un paciente puede tener muchas citas y un médico puede tener muchas citas. Las llaves foráneas impiden eliminar un paciente o un médico que tenga citas asociadas (`ON DELETE RESTRICT`).

La prevención de citas simultáneas para un mismo médico no usa un índice `UNIQUE` sobre `(medico_id, fecha, hora)` porque las citas `Cancelada` no deben bloquear el horario; se valida en la aplicación con `Cita::existeConflicto()`.

## Módulos de la aplicación

| Módulo | Ruta base | Controlador |
| --- | --- | --- |
| Dashboard | `/` | [`HomeController`](controllers/HomeController.php) |
| Pacientes | `/pacientes` | [`PacienteController`](controllers/PacienteController.php) |
| Médicos | `/medicos` | [`MedicoController`](controllers/MedicoController.php) |
| Citas | `/citas` | [`CitaController`](controllers/CitaController.php) |

### Dashboard administrativo

La página principal (`/`) es un dashboard con:

- **Indicadores (tarjetas Bootstrap 5):**
  - Pacientes registrados → `Paciente::contar()`.
  - Médicos activos → `Medico::contarActivos()`.
  - Citas pendientes → `Cita::contarPorEstado('Pendiente')`.
  - Citas confirmadas → `Cita::contarPorEstado('Confirmada')`.
  - Citas programadas hoy → `Cita::contarPorFecha($hoy)` (excluye `Cancelada`).
- **Fecha actual del servidor** calculada en PHP con la zona horaria `America/Bogota` definida en [`config/config.php`](config/config.php).
- **Accesos rápidos** para registrar paciente, médico o cita.
- **Citas programadas para hoy:** tabla con hora, paciente, médico, especialidad, estado y enlace al detalle; excluye las citas `Cancelada`.
- **Próximas citas:** citas con estado `Pendiente` o `Confirmada` y fecha posterior a hoy, ordenadas cronológicamente por fecha y hora, con límite de 8 filas (`LIMIT` en SQL). Incluye fecha, hora, paciente, médico, especialidad y estado.
- **Estado de la conexión a MySQL:** tarjeta compacta con el botón *Probar conexión nuevamente* (consume `/home/status` mediante JavaScript).

## Datos de prueba

El archivo [`database/seed-test-data.php`](database/seed-test-data.php) inserta datos ficticios para pruebas funcionales e integrales:

| Entidad | Cantidad | Detalle |
| --- | --- | --- |
| Pacientes | 15 | Documentos únicos (`CC`, `CE`, `TI`, `PP`), nombres colombianos, direcciones de Ibagué, correos `@seedmail.test`, algunas alergias |
| Médicos | 5 | Medicina general, Pediatría, Cardiología y Dermatología (`Activo`); Anestesiología (`Inactivo`) |
| Citas | 30 | 10 `Pendiente`, 8 `Confirmada`, 7 `Atendida` (pasadas) y 5 `Cancelada`; fechas dinámicas respecto a hoy |

Cómo ejecutarlo:

```bat
cd C:\xampp\htdocs\consultorio-medico
C:\xampp\php\php.exe database\seed-test-data.php
```

Consideraciones:

- Solo se ejecuta por **línea de comandos** (no se carga desde el navegador ni automáticamente al iniciar la aplicación).
- Usa la conexión PDO existente y una **transacción**: si algo falla, no deja inserciones parciales.
- Es **idempotente**: los pacientes y médicos se identifican por `documento`, y las citas por paciente + médico + motivo. Una segunda ejecución inserta 0 registros y los reporta como omitidos.
- No elimina, actualiza ni sobrescribe registros existentes y no modifica la estructura de la base.
- Respeta las reglas de negocio: no crea dobles reservas activas y solo asigna citas activas a médicos activos.
- Los registros de prueba se identifican por el dominio `@seedmail.test` en pacientes/médicos y por el sufijo ` (prueba)` en el motivo de las citas.

## Pruebas automatizadas (PHPUnit 9.6)

La infraestructura de pruebas es independiente de la aplicación: no modifica controladores, modelos, vistas ni la base de datos `consultorio_medico`. PHPUnit se instala solo como dependencia de desarrollo y todas las pruebas se ejecutan contra una base exclusiva llamada `consultorio_medico_test`.

### Estructura de pruebas

```text
tests/
├── .env.testing.local.example  # Plantilla de credenciales locales (copiar a .env.testing.local)
├── bootstrap.php               # Autoload, entorno local, DB_NAME forzado y bootstrap MVC
├── setup-database.php          # CLI: crea consultorio_medico_test y aplica schema.sql
├── E2E/
│   ├── confirm-dialog.spec.js  # Confirmación data-confirm cancelada (omitida con BD vacía)
│   ├── dashboard.smoke.spec.js # Smoke test del Dashboard en Chromium
│   ├── db-status.spec.js       # Botón #btn-test-db: conexión exitosa y error simulado
│   └── navigation.spec.js      # Navegación principal y accesos rápidos a formularios
├── Unit/
│   └── TestFrameworkTest.php   # PHPUnit operativo y requisitos de PHP
├── Integration/
│   ├── CitaModelTest.php           # Modelo Cita: CRUD, conflictos, estados, fechas
│   ├── DashboardQueriesTest.php    # Consultas agregadas y listados del dashboard
│   ├── FixturesTest.php            # Soporte de Fixtures (pacientes, médicos, citas)
│   ├── MedicoModelTest.php         # Modelo Medico: CRUD, búsqueda, activos/inactivos
│   ├── PacienteModelTest.php       # Modelo Paciente: CRUD, búsqueda, duplicados
│   └── TestDatabaseInfrastructureTest.php
├── Functional/
│   ├── CitasHttpTest.php       # Pruebas HTTP funcionales del módulo de citas (29)
│   ├── DashboardHttpTest.php   # Pruebas HTTP funcionales del dashboard (9)
│   ├── HttpSupportTest.php     # Soporte HTTP: GET/POST, cookies, 404, BD de pruebas
│   ├── MedicosHttpTest.php     # Pruebas HTTP funcionales del módulo de médicos (18)
│   └── PacientesHttpTest.php   # Pruebas HTTP funcionales del módulo de pacientes (14)
├── Fixtures/                   # Reservado para fixtures en archivos (opcional)
└── Support/
    ├── DatabaseTestCase.php    # Base de integración: reset de BD y helpers
    ├── Fixtures.php            # Fábrica PDO de datos de prueba
    ├── HttpClient.php          # Cliente HTTP con cURL y cookies
    ├── HttpResponse.php        # Objeto de respuesta HTTP
    ├── router.php              # Router que emula .htaccess en PHP Built-in
    ├── TestDatabase.php        # Creación de BD, DDL, guardia y reset controlado
    ├── WebServer.php           # Servidor PHP Built-in exclusivo de pruebas
    └── WebTestCase.php         # Clase base para pruebas HTTP
```

### 1. Instalar dependencias

Desde la raíz del proyecto:

```bat
cd C:\xampp\htdocs\consultorio-medico
composer install
```

`composer.json` fija la plataforma PHP en `8.0.30` para que se resuelvan versiones compatibles con el PHP de XAMPP (PHPUnit 9.6.x). La carpeta `vendor/` está en `.gitignore`; `composer.lock` sí debe versionarse.

### 2. Crear la base de datos de pruebas

```bat
C:\xampp\php\php.exe tests\setup-database.php
```

El script:
- Verifica con una guardia que la base configurada sea exactamente `consultorio_medico_test`.
- Crea `consultorio_medico_test` si no existe.
- Extrae las sentencias DDL reales de [`database/schema.sql`](database/schema.sql) (sin `CREATE DATABASE`/`USE`) y las aplica con `CREATE TABLE IF NOT EXISTS`.
- Verifica que las tablas `pacientes`, `medicos` y `citas` existan.

Para vaciar las tablas de la base de pruebas de forma controlada:

```bat
C:\xampp\php\php.exe tests\setup-database.php --reset
```

`TestDatabase::reset()` ejecuta `TRUNCATE` sobre `citas`, `medicos` y `pacientes` **solo después** de comprobar que `SELECT DATABASE()` es `consultorio_medico_test`.

### 3. Configurar credenciales de pruebas

Por defecto se usan los valores locales de XAMPP (`127.0.0.1:3306`, usuario `root`, contraseña vacía), por lo que no se requiere configuración adicional. Si tu entorno usa otras credenciales, copia la plantilla:

```bat
copy tests\.env.testing.local.example tests\.env.testing.local
```

y completa `DB_HOST`, `DB_PORT`, `DB_USER` y `DB_PASS` en `tests/.env.testing.local`. Ese archivo está en `.gitignore` y **nunca debe subirse al repositorio**. Las variables de entorno del sistema tienen prioridad; `DB_NAME` siempre se fuerza a `consultorio_medico_test` y las pruebas fallan si se intenta usar otra base.

### 4. Ejecutar PHPUnit

```bat
C:\xampp\php\php.exe vendor\bin\phpunit
```

Opciones útiles:

```bat
C:\xampp\php\php.exe vendor\bin\phpunit --testsuite Unit
C:\xampp\php\php.exe vendor\bin\phpunit --testsuite Integration
C:\xampp\php\php.exe vendor\bin\phpunit --testsuite Functional
C:\xampp\php\php.exe vendor\bin\phpunit --testsuite Integration --order-by=random
C:\xampp\php\php.exe vendor\bin\phpunit --testdox
```

Se recomienda invocar siempre con `C:\xampp\php\php.exe` para garantizar la ejecución con PHP 8.0.30 de XAMPP.

### 5. Verificar que se usa la base correcta

- El bootstrap (`tests/bootstrap.php`) rechaza cualquier `DB_NAME` distinto de `consultorio_medico_test` antes de cargar la aplicación.
- `TestDatabase::assertSafeDatabaseName()` bloquea operaciones destructivas si la base es `consultorio_medico` o cualquier otra distinta de la configurada para pruebas (incluidos nombres con sufijo `_test` no esperados).
- La prueba [`tests/Integration/TestDatabaseInfrastructureTest.php`](tests/Integration/TestDatabaseInfrastructureTest.php) verifica: PHPUnit operativo, extensión `pdo_mysql`, existencia de `consultorio_medico_test`, `SELECT DATABASE()` igual a `consultorio_medico_test` (nunca `consultorio_medico`), tablas `pacientes`/`medicos`/`citas` presentes, llaves foráneas de `citas` correctas, rechazo del guardia ante la base de producción y reinicio controlado.

### 6. Componentes de soporte implementados

- **[`tests/Support/Fixtures.php`](tests/Support/Fixtures.php)**:
  - `crearPaciente($overrides)`, `crearMedico($overrides)`, `crearCita($pacienteId, $medicoId, $overrides)` y `crearCitaCompleta($paciente, $medico, $cita)`.
  - Inserta con PDO preparado, devuelve el `id` creado, valida que paciente y médico existan al crear una cita, convierte cadenas vacías a `NULL` en campos opcionales y genera documentos, correos y teléfonos únicos.
  - Fechas dinámicas en `America/Bogota`: `hoy()`, `fechaRelativa($dias)` y la clave especial `'dias'` en `crearCita()` (por defecto mañana). No utiliza la semilla general.
- **[`tests/Support/HttpClient.php`](tests/Support/HttpClient.php)** y **[`tests/Support/HttpResponse.php`](tests/Support/HttpResponse.php)**:
  - Métodos `get($path, $query)` y `post($path, $formData, $query)`; envían formularios con los nombres reales de los campos.
  - Archivo temporal de cookies (`CURLOPT_COOKIEJAR`/`CURLOPT_COOKIEFILE`) para conservar sesión y flash entre peticiones; `resetCookies()`/`close()`.
  - Redirecciones automáticas desactivadas por defecto (`followRedirects(false)`), con opción de activarlas.
  - Respuesta con `status()`, `isSuccessful()`, `isRedirect()`, `header()`, `headerValues()`, `headers()`, `body()`, `location()`, `url()` y `json()`.
- **[`tests/Support/WebServer.php`](tests/Support/WebServer.php)**, **[`tests/Support/router.php`](tests/Support/router.php)** y **[`tests/Support/WebTestCase.php`](tests/Support/WebTestCase.php)**:
  - Inicia/detiene el servidor PHP Built-in en `127.0.0.1:8899` usando `PHP_BINARY` (PHP 8.0.30 de XAMPP) y la raíz del proyecto.
  - Fuerza `DB_NAME=consultorio_medico_test` en el proceso hijo y se niega a iniciar si la configuración activa no es la base de pruebas.
  - `router.php` emula `.htaccess` (URLs bonitas → `$_GET['url']`, assets de `public/`, bloqueo de carpetas internas y de `composer.json`/`phpunit.xml`/`README.md`) y aborta si `DB_NAME` no es `consultorio_medico_test`.
  - `WebTestCase` inicia el servidor una vez por clase de prueba, reinicia la base antes y después de cada test y crea un cliente HTTP con cookies limpias por test.
- **Pruebas de soporte**: [`tests/Integration/FixturesTest.php`](tests/Integration/FixturesTest.php) (6 pruebas) y [`tests/Functional/HttpSupportTest.php`](tests/Functional/HttpSupportTest.php) (6 pruebas).

Resultado actual de la suite PHPUnit: **134 pruebas, 1.105 aserciones** (Unit 2, Integración 56, Funcional 76).

### 7. Pruebas de integración de modelos y dashboard

| Archivo | Pruebas | Cobertura |
| --- | --- | --- |
| [`tests/Integration/PacienteModelTest.php`](tests/Integration/PacienteModelTest.php) | 10 | Crear, buscar por ID (incluido null), listar ordenado, búsqueda por documento/nombres/apellidos/teléfono, actualizar, eliminar sin citas, rechazo FK con citas, documento duplicado, `existeDocumento` excluyendo el propio id, IDs inexistentes |
| [`tests/Integration/MedicoModelTest.php`](tests/Integration/MedicoModelTest.php) | 13 | Crear, buscar por ID, listar, `listarActivos` excluyendo inactivos, búsqueda por documento/nombres/apellidos/especialidad, actualizar, cambio `Activo`/`Inactivo`, eliminar con/sin citas (FK), documento duplicado, `existeDocumento`, correo duplicado, IDs inexistentes |
| [`tests/Integration/CitaModelTest.php`](tests/Integration/CitaModelTest.php) | 15 | Crear (estado por defecto `Pendiente`), buscar por ID con JOIN, listar en orden descendente, `contarPorEstado`, `contarPorFecha`, `listarHoy`, reprogramar conservando estado, `existeConflicto` (incluye `Atendida` y exclusión con `excluirId`), cancelada no bloquea horario, diferencia modelo/controlador, FKs, `cambiarEstado`, eliminar, IDs inexistentes, `listarProximas` (filtros, orden, límite) |
| [`tests/Integration/DashboardQueriesTest.php`](tests/Integration/DashboardQueriesTest.php) | 2 | Pacientes, médicos activos, citas pendientes, confirmadas, citas de hoy (sin canceladas), `listarHoy`, próximas citas |

Observaciones del comportamiento real (sin modificar los modelos):
- **Reglas de negocio fuera del modelo:** `Cita` no valida médico activo, fechas pasadas ni conflictos antes de guardar; esas reglas viven en `CitaController::validar()` y se apoyan en `Cita::existeConflicto()`. Los tests documentan el comportamiento real del modelo.
- **Retorno booleano con IDs inexistentes:** `actualizar()`, `eliminar()` y `cambiarEstado()` devuelven `true` con IDs inexistentes porque `PDOStatement::execute()` no falla cuando no afecta filas; no modifican datos. Los controladores verifican la existencia antes de llamar.
- **Correo de médicos:** la tabla `medicos` no tiene restricción `UNIQUE` sobre `email`; la base permite correos duplicados (el controlador solo valida obligatoriedad y formato). Los documentos sí son únicos.
- **Filtros por estado/fecha:** el modelo no expone `listarPorEstado()`; ofrece `contarPorEstado()`, `contarPorFecha()` y `listarHoy()`. El listado general es `listar()`.
- **Eliminación con citas:** la FK `ON DELETE RESTRICT` lanza `PDOException` (SQLSTATE `23000`); los controladores no la capturan actualmente (riesgo de HTTP 500 si se intenta desde la interfaz).

La suite de integración también se ejecutó con `--order-by=random` (56 pruebas, 323 aserciones) sin dependencias de orden.

### 8. Pruebas funcionales HTTP: pacientes y médicos

| Archivo | Pruebas | Cobertura |
| --- | --- | --- |
| [`tests/Functional/PacientesHttpTest.php`](tests/Functional/PacientesHttpTest.php) | 14 | Listado, formulario real, registro + persistencia + redirección + flash de una sola vez, documento duplicado, campos obligatorios, formatos inválidos, detalle, edición, documento de otro paciente, búsqueda por documento/nombre, eliminación sin citas + flash, eliminación con citas, IDs inexistentes (404), `GET /pacientes/eliminar/{id}` no borra |
| [`tests/Functional/MedicosHttpTest.php`](tests/Functional/MedicosHttpTest.php) | 18 | Listado, formulario real, registro + persistencia + flash, documento duplicado, campos obligatorios, formato de correo, detalle, edición + flash, documento de otro médico, búsqueda por nombre/especialidad, cambio a `Inactivo`, exclusión de inactivos del selector de médicos activos, reactivación, eliminación sin citas + flash, eliminación con citas, médico inexistente (404), ruta inexistente (404), `GET /medicos/eliminar/{id}` no borra |

Comportamiento verificado:
- Redirecciones `302` con cabecera `Location` correcta tras crear, actualizar y eliminar; `422` en validaciones; `404` en recursos/rutas inexistentes; `200` en listados, formularios y detalles.
- Mensajes flash mediante la misma sesión (cookie jar del `HttpClient`) y consumo único tras la redirección.
- Las operaciones `GET` sobre rutas de eliminación solo redirigen sin modificar la base.
- Los documentos duplicados (alta y edición) se rechazan con `422` y mensaje específico; los datos no se modifican.
- Un médico `Inactivo` no aparece en el selector de médicos activos de `/citas/crear`.

**Defecto identificado (no corregido en esta etapa):**

| Comportamiento | Detalle |
| --- | --- |
| **Esperado** | Al intentar eliminar por POST un paciente o médico con citas asociadas, redirigir con un mensaje flash de error amigable y conservar el registro. |
| **Observado** | La `PDOException` de la llave foránea `ON DELETE RESTRICT` no es capturada por `PacienteController::eliminar()` ni `MedicoController::eliminar()`; el front controller la captura y responde **HTTP 500** con la vista de error interno. El registro y sus citas permanecen intactos. |
| **Prueba** | `PacientesHttpTest::testEliminarPacienteConCitasResponde500PorExcepcionPdoNoControlada` y `MedicosHttpTest::testEliminarMedicoConCitasResponde500PorExcepcionPdoNoControlada` documentan el comportamiento actual (500 y persistencia del registro) para no ocultar el fallo. |
| **Propuesta de corrección (separada)** | Capturar `PDOException` con SQLSTATE `23000` en ambos controladores, mostrar un flash `danger` indicando que el registro tiene citas asociadas y redirigir al listado; o validar previamente con un método del modelo. |

Resultados de pacientes y médicos: 32 pruebas nuevas (14 + 18) que, sumadas a las 6 de soporte, dieron **38 pruebas y 290 aserciones** en la suite `Functional` de esa etapa.

### 9. Pruebas funcionales HTTP: citas médicas

| Archivo | Pruebas | Cobertura |
| --- | --- | --- |
| [`tests/Functional/CitasHttpTest.php`](tests/Functional/CitasHttpTest.php) | 29 | Acceso y formularios (5): listado, formulario de creación con solo médicos activos, formulario de edición, detalle con relaciones, cita/ruta inexistente. Registro (7): creación válida (`302`, `Pendiente`, persistencia, flash de una sola vez), campos obligatorios, paciente inexistente, médico inexistente, médico inactivo, fecha pasada, doble reserva. Disponibilidad (3): dos médicos en el mismo horario, reutilización de horario cancelado, bloqueo de horario ocupado. Reprogramación (5): reprogramación correcta, horario ocupado rechazado conservando datos originales, conservar el propio horario, reprogramar al pasado rechazado, editar cita pasada conservando su horario original. Cancelación y estados (9): cancelar, doble cancelación informativa, horario liberado, estado `Confirmada`, estado `Atendida`, reactivar cancelada y bloqueo del horario, reactivación rechazada por horario ocupado, reactivación rechazada por médico inactivo, estado inválido con flash, `GET` no cancela ni cambia estado |

Comportamiento verificado:
- Todas las rutas reales de citas (`GET/POST`) responden con los códigos esperados: `200`, `302`, `422`, `404`; las validaciones muestran mensajes exactos y no persisten datos.
- Las redirecciones llevan a `/citas/ver/{id}` (o `/citas`), con `Location` correcto y flash consumido una sola vez.
- La creación siempre deja la cita en `Pendiente`; reprogramar actualiza solo paciente/médico/fecha/hora/motivo y conserva el estado.
- El modelo de disponibilidad del controlador funciona: conflictos activos bloquean, las citas `Cancelada` liberan el horario, reprogramar excluye la propia cita y al reactivar una cancelada se revalidan médico activo y disponibilidad.
- Las solicitudes `GET` a `/citas/cancelar/{id}` y `/citas/estado/{id}` solo redirigen sin modificar la cita.

**Defectos identificados en citas:** no se detectaron defectos nuevos; los 29 escenarios cumplen el comportamiento esperado. Sigue vigente el defecto conocido de módulos anteriores (eliminación de paciente/médico con citas devuelve HTTP 500 por `PDOException` no capturada).

Observaciones de diseño (no fallos, documentadas por las pruebas):
- Editar una cita pasada conservando su fecha/hora original está permitido (solo se rechaza cambiarla a una fecha/hora pasada).
- El controlador acepta cualquier transición entre estados válidos distintos (p. ej. `Atendida` → `Pendiente`); no existe una máquina de estados más estricta.
- La validación de reglas de negocio vive en `CitaController::validar()`, no en el modelo (documentado en las pruebas de integración).

Escenarios no cubiertos por las pruebas HTTP de citas: concurrencia real de reservas; edición de una cita cambiando a un médico inactivo (se cubrió el rechazo en alta y en reactivación); formatos de fecha/hora imposibles (la validación de servidor está implementada, pero no se agregó un caso HTTP específico). Las confirmaciones JavaScript (`data-confirm`) y el comportamiento real en navegador se abordan en las pruebas E2E con Playwright (ver sección siguiente).

Resultados acumulados de PHPUnit:
- `tests/Functional/CitasHttpTest.php`: **29 pruebas, 210 aserciones**.
- Suite `Functional`: **76 pruebas, 776 aserciones**.
- Suite completa: **134 pruebas, 1.105 aserciones** (Unit 2, Integration 56, Functional 76).
- Suite completa en orden aleatorio (`--order-by=random`): **134 pruebas, 1.105 aserciones**.
- Base original intacta (`16/6/31`); `consultorio_medico_test` vacía (`0/0/0`) al finalizar.

### 10. Pruebas funcionales HTTP: dashboard

| Archivo | Pruebas | Cobertura |
| --- | --- | --- |
| [`tests/Functional/DashboardHttpTest.php`](tests/Functional/DashboardHttpTest.php) | 9 | 25 escenarios del dashboard: respuesta 200, título, fecha y navegación; cinco tarjetas de indicadores en cero con base vacía; accesos rápidos; tarjeta de conexión con base `consultorio_medico_test`; mensajes de vacío y contador; indicadores contra datos deterministas; tabla de citas de hoy (filtrado, orden, relaciones y exclusión de canceladas); próximas citas (estados, orden y límite de 8); endpoint `/home/status` con JSON válido y campos esperados |

Resultado de `DashboardHttpTest`: **9 pruebas, 276 aserciones**.

## Pruebas E2E con Playwright

Las pruebas E2E permiten verificar interacciones reales del navegador que las pruebas HTTP no cubren, como navegación, apertura de formularios, confirmaciones JavaScript, carga de recursos y actualización dinámica del diagnóstico de conexión. En esta ejecución se aprobaron cinco pruebas y quedó una omitida por la ausencia de registros en la base de pruebas.

### Configuración

- Dependencia de desarrollo: `@playwright/test` **1.61.1** (Node.js 20.19.2 / npm 10.8.2).
- Navegador: **Chromium**.
- Configuración: [`playwright.config.js`](playwright.config.js).
- Pruebas ubicadas en `tests/E2E/`.
- El servidor de pruebas se inicia automáticamente con PHP Built-in en `http://127.0.0.1:8899`, usando `C:\xampp\php\php.exe`, [`tests/Support/router.php`](tests/Support/router.php) y `DB_NAME=consultorio_medico_test`.
- La configuración usa un solo worker, reporter `list`, `reuseExistingServer: false`, capturas de pantalla solo en fallo y trazas retenidas solo en fallo. Los artefactos (`test-results/`, `playwright-report/`, etc.) están en `.gitignore`.
- Chromium ya está disponible en la caché local de Playwright para la versión seleccionada; `npm install` no requiere descargar navegadores adicionales. Si se ejecuta en otra máquina sin caché, Chromium puede instalarse con `npx playwright install chromium`.

### Archivos y escenarios E2E

| Archivo | Escenario | Cobertura |
| --- | --- | --- |
| [`tests/E2E/dashboard.smoke.spec.js`](tests/E2E/dashboard.smoke.spec.js) | Smoke test del Dashboard | Abre Chromium, carga `/` en el entorno de pruebas, valida HTTP 200, título `Panel de control`, encabezado, origen `127.0.0.1:8899` y tarjeta de base de datos `consultorio_medico_test`. No modifica registros. |
| [`tests/E2E/navigation.spec.js`](tests/E2E/navigation.spec.js) | Navegación principal | Dashboard → Pacientes → Dashboard → Médicos → Dashboard → Citas; valida respuesta 200, URL, título, encabezado y enlace de registro en cada módulo. |
| [`tests/E2E/navigation.spec.js`](tests/E2E/navigation.spec.js) | Accesos rápidos | Verifica los enlaces `+ Registrar paciente`, `+ Registrar médico` y `+ Registrar cita`; cada uno abre su formulario real con acción y campos esperados. |
| [`tests/E2E/confirm-dialog.spec.js`](tests/E2E/confirm-dialog.spec.js) | Confirmación JavaScript cancelada | Intercepta el diálogo `confirm` de Playwright, selecciona cancelar y comprueba que no se envía POST ni se modifica el registro (recarga y compara la cantidad de formularios `data-confirm`). **Omitida en esta ejecución:** la base `consultorio_medico_test` estaba vacía (`0/0/0`) y las vistas solo renderizan `form[data-confirm]` cuando existen pacientes, médicos o citas; crear registros no estaba autorizado en esta etapa. |
| [`tests/E2E/db-status.spec.js`](tests/E2E/db-status.spec.js) | Conexión exitosa | Clic en `#btn-test-db`; verifica el estado intermedio `Comprobando...`, el estado final `Conectado`, la versión de MySQL/MariaDB coincidente con `/home/status`, la base `consultorio_medico_test` y el contenedor de error vacío. |
| [`tests/E2E/db-status.spec.js`](tests/E2E/db-status.spec.js) | Error simulado de conexión | Intercepta `/index.php?url=home/status` mediante `page.route` y devuelve JSON con `database.connected=false`; verifica la insignia `Sin conexión`, el mensaje `Error de conexión:` con el texto simulado y el botón habilitado nuevamente. No detiene MySQL ni altera credenciales reales. |

### Instalación y ejecución

```bat
cd C:\xampp\htdocs\consultorio-medico
npm install
npm run test:e2e
```

Comandos útiles:

```bat
npm run test:e2e
npm run test:e2e:headed
npx playwright test tests/E2E/navigation.spec.js
```

### Resultados E2E

| Prueba | Resultado | Duración |
| --- | --- | --- |
| Smoke test del Dashboard | Aprobada | 354 ms |
| Escenario 1 — Navegación principal | Aprobada | 903 ms |
| Escenario 2 — Accesos rápidos | Aprobada | 1.1 s |
| Escenario 3 — Confirmación JavaScript cancelada | Omitida | — |
| Escenario 4 — Botón de conexión exitoso | Aprobada | 518 ms |
| Escenario 5 — Error simulado de conexión | Aprobada | 440 ms |

- Total: **6 pruebas**.
- Aprobadas: **5**.
- Fallidas: **0**.
- Omitidas: **1**.
- Duración reportada por Playwright: **5.1 segundos**.
- No se generaron capturas ni trazas porque no hubo fallos; `test-results` solo contiene `.last-run.json` (ignorado por Git).

### Convivencia con PHPUnit y seguridad de bases de datos

- PHPUnit funcional y Playwright **no deben ejecutarse simultáneamente** porque ambos utilizan el servidor PHP de pruebas en `127.0.0.1:8899`. Playwright configura `reuseExistingServer: false` para no reutilizar un servidor ajeno.
- Base original: `consultorio_medico`. Base exclusiva de pruebas: `consultorio_medico_test`.
- Las pruebas automatizadas no deben ejecutarse contra la base original ni contra Apache en `http://localhost/consultorio-medico/`. Playwright utiliza exclusivamente `http://127.0.0.1:8899`.
- El router de pruebas y `TestDatabase` mantienen sus guardias: `DB_NAME` debe ser `consultorio_medico_test`.
- En la ejecución E2E la base original permaneció intacta (`16/6/31`) y `consultorio_medico_test` quedó vacía (`0/0/0`).

### Corrección técnica detectada durante las pruebas E2E

Durante la primera ejecución E2E se detectó que, en Windows, `dirname('/index.php')` devuelve `\`. [`config/config.php`](config/config.php) no normalizaba ese separador al calcular `$baseDir`, por lo que `BASE_URL`/`ASSETS_URL` generaban URLs como `http://127.0.0.1:8899//public/js/app.js` (404, impidiendo cargar `app.js`) y enlaces como `//pacientes` (interpretados como URL relativa al protocolo, mostrando el Dashboard en lugar del módulo). Se corrigió normalizando el separador con `str_replace('\\', '/', dirname($script))` antes de `rtrim()`. El ajuste permitió la navegación y la carga de recursos CSS/JS en las pruebas E2E; se trata de una corrección técnica detectada durante las pruebas, no de una funcionalidad nueva. No se modificaron controladores, modelos, vistas ni pruebas PHPUnit.

## Verificación

1. **Dashboard (`/`):** comprobar las cinco tarjetas de indicadores, la tabla de citas de hoy y la tabla de próximas citas. Al final de la página debe figurar la tarjeta *Estado de la conexión a MySQL* con la insignia verde **Conectado** y el botón *Probar conexión nuevamente*.
2. **Endpoint JSON de diagnóstico:**

   ```text
   http://localhost/consultorio-medico/index.php?url=home/status
   ```

   Debe responder `"connected": true` dentro del bloque `"database"`.
3. **Verificación por línea de comandos:**

   ```bat
   C:\xampp\php\php.exe bin\check-db.php
   ```

   Código de salida `0` si la conexión es correcta; `1` en caso de error.
4. **Enrutamiento:** entrar a `/pacientes`, `/medicos`, `/citas`, `/home/status` y a una ruta inexistente (debe mostrar la vista 404). Sin `mod_rewrite` también funciona mediante `index.php?url=home/status`.

## Cómo funciona el MVC

- [`index.php`](index.php) carga [`core/bootstrap.php`](core/bootstrap.php) (configuración, helpers, sesión y autoloader propio) y registra las rutas explícitas de los módulos antes de llamar a `Router::dispatch()`.
- El **Router** busca primero las rutas registradas con `$router->get(...)` / `$router->post(...)`; si no hay coincidencia, resuelve por convención `/controlador/metodo/parametros` (por ejemplo, `/home/index` ejecuta `HomeController::index()`).
- Los **controladores** heredan de [`core/Controller.php`](core/Controller.php) y usan `$this->view(...)`, `$this->json(...)` o `$this->redirect(...)`.
- Los **modelos** heredan de [`core/Model.php`](core/Model.php) y reciben la conexión PDO de [`Database::connection()`](core/Database.php).
- Las **vistas** están en `views/` y se renderizan dentro del layout [`views/layouts/main.php`](views/layouts/main.php), que también muestra los mensajes flash de sesión.
- Los archivos **públicos** (CSS, JS, imágenes) se sirven directamente desde `public/`. Las carpetas internas (`config/`, `core/`, `controllers/`, `models/`, `views/`, `database/`, `bin/`) están bloqueadas por [`.htaccess`](.htaccess).

## Módulo de pacientes

### Rutas

| Método | Ruta | Acción | Descripción |
| --- | --- | --- | --- |
| GET | `/pacientes` | `PacienteController::index()` | Listado y búsqueda (`?q=`) |
| GET | `/pacientes/crear` | `PacienteController::crear()` | Formulario de registro |
| POST | `/pacientes/guardar` | `PacienteController::guardar()` | Validar e insertar |
| GET | `/pacientes/ver/{id}` | `PacienteController::ver()` | Detalle del paciente |
| GET | `/pacientes/editar/{id}` | `PacienteController::editar()` | Formulario de edición |
| POST | `/pacientes/actualizar/{id}` | `PacienteController::actualizar()` | Validar y actualizar |
| POST | `/pacientes/eliminar/{id}` | `PacienteController::eliminar()` | Eliminar paciente |

### Reglas de validación

- `tipo_documento`: obligatorio, en `CC`, `CE`, `TI`, `PP` o `RC`.
- `documento`: obligatorio, 4–20 caracteres alfanuméricos o guion, **único**.
- `nombres` y `apellidos`: obligatorios, 2–100 caracteres.
- `fecha_nacimiento`: obligatoria, fecha válida, no futura y no mayor a 120 años.
- `genero`: obligatorio (`Masculino`, `Femenino`, `Otro`).
- `telefono`: obligatorio, 7–20 caracteres (`0-9`, `+`, `-`, espacios).
- `email`: opcional, formato válido si se envía.
- `direccion` (máx. 150) y `alergias` (máx. 1000): opcionales.

### Pruebas manuales del módulo

1. `GET /consultorio-medico/pacientes` → listado con buscador y enlace **+ Registrar paciente** (estado vacío si no hay registros o coincidencias).
2. `POST /pacientes/guardar` sin datos → errores de campos obligatorios (HTTP 422).
3. Registrar un paciente válido → mensaje verde "Paciente registrado correctamente" en la vista de detalle.
4. Intentar registrar otro paciente con el mismo documento → error "Ya existe un paciente registrado con este documento".
5. Buscar por documento, nombre o teléfono en el listado (`?q=...`).
6. Editar un paciente conservando su documento → actualización exitosa.
7. Editar un paciente cambiando su documento al de otro paciente → error de documento duplicado.
8. Eliminar un paciente sin citas y con confirmación → mensaje "Paciente eliminado correctamente" en el listado.
9. Acceder a `/pacientes/ver/9999` → HTTP 404 con vista "Paciente no encontrado".
10. `GET /pacientes/eliminar/{id}` (sin POST) → redirige al listado sin eliminar.

## Módulo de médicos

### Rutas

| Método | Ruta | Acción | Descripción |
| --- | --- | --- | --- |
| GET | `/medicos` | `MedicoController::index()` | Listado y búsqueda (`?q=`) |
| GET | `/medicos/crear` | `MedicoController::crear()` | Formulario de registro |
| POST | `/medicos/guardar` | `MedicoController::guardar()` | Validar e insertar |
| GET | `/medicos/ver/{id}` | `MedicoController::ver()` | Ficha del médico |
| GET | `/medicos/editar/{id}` | `MedicoController::editar()` | Formulario de edición |
| POST | `/medicos/actualizar/{id}` | `MedicoController::actualizar()` | Validar y actualizar |
| POST | `/medicos/eliminar/{id}` | `MedicoController::eliminar()` | Eliminar médico |

### Reglas de validación

- `documento`: obligatorio, 4–20 caracteres alfanuméricos o guion, **único**.
- `nombres` y `apellidos`: obligatorios, 2–100 caracteres.
- `especialidad`: obligatoria, 2–100 caracteres (campo con sugerencias, admite texto libre).
- `telefono`: obligatorio, 7–20 caracteres (`0-9`, `+`, `-`, espacios).
- `email`: obligatorio y con formato válido.
- `direccion`: opcional, máximo 150 caracteres.
- `estado`: obligatorio, `Activo` o `Inactivo` (valor por defecto `Activo`).

### Pruebas manuales del módulo

1. `GET /consultorio-medico/medicos` → listado con buscador y enlace **+ Registrar médico**.
2. `POST /medicos/guardar` sin datos → errores de campos obligatorios y formato de correo (HTTP 422).
3. Registrar un médico válido → mensaje verde "Médico registrado correctamente" en la ficha.
4. Registrar otro médico con el mismo documento → error de documento duplicado.
5. Editar un médico conservando su documento → actualización exitosa.
6. Editar un médico con el documento de otro → error de documento duplicado.
7. Buscar por documento, nombres, apellidos y especialidad (`?q=...`).
8. Cambiar el estado a `Inactivo` → la ficha y el listado muestran la insignia gris "Inactivo".
9. Eliminar un médico sin citas y con confirmación → mensaje "Médico eliminado correctamente" en el listado.
10. Visitar `/medicos/ver/9999` → 404 "Médico no encontrado".
11. `GET /medicos/eliminar/{id}` → redirige al listado sin eliminar.

## Módulo de citas

### Rutas

| Método | Ruta | Acción | Descripción |
| --- | --- | --- | --- |
| GET | `/citas` | `CitaController::index()` | Listado de citas con paciente y médico |
| GET | `/citas/crear` | `CitaController::crear()` | Formulario de registro |
| POST | `/citas/guardar` | `CitaController::guardar()` | Validar y registrar (estado inicial `Pendiente`) |
| GET | `/citas/ver/{id}` | `CitaController::ver()` | Detalle de la cita |
| GET | `/citas/editar/{id}` | `CitaController::editar()` | Formulario de reprogramación |
| POST | `/citas/actualizar/{id}` | `CitaController::actualizar()` | Validar y reprogramar |
| POST | `/citas/cancelar/{id}` | `CitaController::cancelar()` | Cancelar cita (libera el horario) |
| POST | `/citas/estado/{id}` | `CitaController::estado()` | Cambiar estado (`Pendiente`, `Confirmada`, `Atendida`, `Cancelada`) |

### Reglas de negocio

- El paciente y el médico deben existir (se validan con `Paciente::buscarPorId()` y `Medico::buscarPorId()`).
- Solo se asignan citas a médicos con estado `Activo`.
- No se permiten fechas u horas pasadas al registrar (ni reprogramar a una fecha pasada distinta de la original).
- No se permiten dos citas activas simultáneas para el mismo médico en la misma fecha y hora.
- Las citas `Cancelada` no bloquean la disponibilidad, por lo que el horario puede reasignarse.
- Al reprogramar, la validación de disponibilidad excluye la cita actual.
- Al reactivar una cita cancelada se vuelve a validar el estado del médico y la disponibilidad del horario.
- El estado inicial al crear siempre es `Pendiente`.

### Pruebas manuales del módulo

1. `GET /consultorio-medico/citas/crear` sin pacientes o sin médicos activos → avisos y validación al guardar.
2. Enviar el formulario vacío → errores de campos obligatorios (HTTP 422).
3. Intentar agendar con un médico inactivo → error "No se pueden asignar citas a médicos inactivos".
4. Intentar agendar en una fecha/hora pasada → error de fecha pasada.
5. Registrar una cita válida → mensaje verde y estado inicial `Pendiente`.
6. Registrar otra cita con el mismo médico, fecha y hora → error de disponibilidad.
7. Cancelar la primera cita y repetir el registro en el mismo horario → debe permitirse.
8. Reprogramar conservando fecha/hora → éxito; reprogramar a un horario ocupado → error de disponibilidad; a uno libre → éxito.
9. Cambiar el estado a `Confirmada`/`Atendida` → se refleja en detalle, listado y dashboard.
10. Reactivar una cita cancelada cuyo horario ya fue ocupado → error "el horario ya está ocupado"; si está libre y el médico está activo → éxito.
11. Visitar `/citas/ver/9999` → 404 "Cita no encontrada".
12. `GET /citas/cancelar/{id}` o `GET /citas/estado/{id}` → redirige al detalle sin modificar nada.

## Solución de problemas

| Síntoma | Causa probable | Solución |
| --- | --- | --- |
| Insignia roja "Sin conexión" en el dashboard | MySQL detenido o base inexistente | Inicia MySQL en XAMPP y ejecuta `database/schema.sql` |
| `SQLSTATE[HY000] [1045]` | Credenciales incorrectas | Ajusta `config/database.php` o las variables de entorno |
| `SQLSTATE[HY000] [1049]` | La base `consultorio_medico` no existe | Importa `database/schema.sql` |
| Las rutas bonitas no funcionan | `mod_rewrite` deshabilitado | Usa `index.php?url=...` o habilita `mod_rewrite` en Apache |
| No se puede eliminar un paciente o médico | Tiene citas asociadas (`ON DELETE RESTRICT`) | Elimina primero sus citas o cambia el médico a `Inactivo` |
| Error 403 en `config/`, `core/`, etc. | Protección de `.htaccess` | Comportamiento esperado |
| Datos de semilla duplicados | Se modificó el documento o motivo de los registros de prueba | El script identifica por documento y motivo; limpia manualmente esos registros si los alteraste |
| Diferencias de fecha en consultas manuales | Zona horaria de MySQL distinta a `America/Bogota` | La aplicación usa la zona horaria de PHP; en consultas manuales compara con `CURDATE()` o la fecha esperada |

## Notas para el repositorio

- El archivo [`.gitignore`](.gitignore) excluye carpetas de IDE, archivos temporales/logs, `vendor/`, `node_modules/`, `test-results/`, `playwright-report/`, `blob-report/`, `.playwright/` y archivos locales de pruebas. `package-lock.json` y `composer.lock` sí deben versionarse.
- [`config/database.php`](config/database.php) incluido en el repositorio contiene los valores locales por defecto de XAMPP; si usas credenciales reales, no las subas: utiliza las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`.
- Antes de desplegar en producción, cambia `APP_ENV` a `production` en [`config/config.php`](config/config.php) (desactiva `APP_DEBUG` y oculta detalles de errores).
- El script de semilla [`database/seed-test-data.php`](database/seed-test-data.php) está pensado solo para entornos locales/pruebas.
