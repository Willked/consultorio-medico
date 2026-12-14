# Sistema de Gestión de Citas Médicas

Aplicación web en **PHP 8 nativo** con arquitectura **MVC**, base de datos **MySQL/MariaDB** mediante **PDO**, interfaz con **Bootstrap 5** y JavaScript para interacciones básicas. No utiliza frameworks ni dependencias de Composer.

> **Estado:** Etapa 5 — dashboard administrativo y módulos completos de pacientes, médicos y citas médicas.

## Características principales

- **Dashboard administrativo** con indicadores generales, citas del día, próximas citas y accesos rápidos.
- **Pacientes:** registro, listado con búsqueda, ficha, edición y eliminación con confirmación.
- **Médicos:** registro, listado con búsqueda, ficha, edición, eliminación y control de estado (`Activo` / `Inactivo`).
- **Citas médicas:** registro con paciente y médico activo, reprogramación, cancelación, cambio de estado y reglas de disponibilidad.
- **Seguridad:** consultas preparadas con PDO en todos los modelos, escape de salida HTML con `e()`, protección de carpetas internas con `.htaccess`, validaciones de servidor y de interfaz.
- **Datos de prueba:** script CLI idempotente con transacciones PDO para poblar la base.

## Tecnologías

| Componente | Detalle |
| --- | --- |
| Lenguaje | PHP 8.0+ (probado en PHP 8.0.30) |
| Base de datos | MySQL / MariaDB (probado en MariaDB 10.4.32) |
| Acceso a datos | PDO con preparaciones nativas (`EMULATE_PREPARES = false`) |
| Interfaz | Bootstrap 5.3 (CDN) + CSS propio |
| JavaScript | Nativo (confirmación de eliminaciones y diagnóstico de conexión) |
| Servidor | Apache con `mod_rewrite` (XAMPP) |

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
├── .gitignore
├── .htaccess                    # Reescritura de URL y protección de carpetas
├── index.php                    # Front Controller (punto de entrada)
└── README.md
```

## Requisitos

- XAMPP con **PHP 8.0 o superior** y **MySQL/MariaDB**
- Extensiones PHP: `pdo_mysql`, `mbstring`
- Apache con `mod_rewrite` habilitado (activo por defecto en XAMPP)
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

- El archivo [`.gitignore`](.gitignore) excluye carpetas de IDE y archivos temporales/logs.
- [`config/database.php`](config/database.php) incluido en el repositorio contiene los valores locales por defecto de XAMPP; si usas credenciales reales, no las subas: utiliza las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`.
- Antes de desplegar en producción, cambia `APP_ENV` a `production` en [`config/config.php`](config/config.php) (desactiva `APP_DEBUG` y oculta detalles de errores).
- El script de semilla [`database/seed-test-data.php`](database/seed-test-data.php) está pensado solo para entornos locales/pruebas.
