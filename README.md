# Sistema de Gestión de Citas Médicas

Aplicación web en **PHP 8 nativo** con arquitectura **MVC**, base de datos **MySQL** mediante **PDO**, interfaz con **Bootstrap 5** y JavaScript para interacciones básicas.

> **Etapa 5 (actual):** estructura base MVC, módulos de pacientes, médicos y citas médicas, y dashboard administrativo en la página principal con indicadores y accesos rápidos.

## Estructura del proyecto

```text
consultorio-medico/
├── bin/
│   └── check-db.php          # Verificación de conexión por CLI
├── config/
│   ├── config.php            # Configuración general y rutas
│   └── database.php          # Credenciales de MySQL (PDO)
├── controllers/
│   ├── CitaController.php       # CRUD y reglas de negocio de citas
│   ├── ErrorController.php      # Manejo de errores HTTP
│   ├── HomeController.php       # Portada y diagnóstico JSON
│   ├── MedicoController.php     # CRUD de médicos
│   └── PacienteController.php   # CRUD de pacientes
├── core/
│   ├── bootstrap.php         # Carga config, helpers y autoloader
│   ├── Controller.php        # Clase base de controladores (vistas, JSON, redirección)
│   ├── Database.php          # Conexión PDO (Singleton) y estado
│   ├── helpers.php           # Funciones auxiliares (e())
│   ├── Model.php             # Clase base de modelos
│   └── Router.php            # Enrutador (rutas explícitas + convención)
├── database/
│   └── schema.sql            # Creación de la base de datos
├── models/
│   ├── Cita.php              # Modelo de citas (PDO y disponibilidad)
│   ├── Medico.php            # Modelo de médicos (PDO)
│   └── Paciente.php          # Modelo de pacientes (PDO)
├── public/
│   ├── css/styles.css        # Estilos personalizados
│   ├── img/                  # Imágenes
│   └── js/app.js             # Interacciones básicas
├── views/
│   ├── errors/
│   │   ├── 404.php           # Vista de página no encontrada
│   │   └── 500.php           # Vista de error interno
│   ├── home/index.php        # Vista de inicio + estado de conexión
│   ├── layouts/main.php      # Layout principal con Bootstrap 5
│   ├── citas/
│   │   ├── _formulario.php   # Campos compartidos del formulario
│   │   ├── crear.php         # Registro de cita
│   │   ├── editar.php        # Reprogramación de cita
│   │   ├── index.php         # Listado de citas
│   │   └── ver.php           # Detalle de la cita
│   ├── medicos/
│   │   ├── _formulario.php   # Campos compartidos del formulario
│   │   ├── crear.php         # Registro de médico
│   │   ├── editar.php        # Edición de médico
│   │   ├── index.php         # Listado y búsqueda
│   │   └── ver.php           # Ficha del médico
│   └── pacientes/
│       ├── _formulario.php   # Campos compartidos del formulario
│       ├── crear.php         # Registro de paciente
│       ├── editar.php        # Edición de paciente
│       ├── index.php         # Listado y búsqueda
│       └── ver.php           # Detalle del paciente
├── .htaccess                 # Reescritura de URL y protección de carpetas
├── index.php                 # Front Controller (punto de entrada)
└── README.md
```

## Requisitos

- XAMPP con **PHP 8.0 o superior** y **MySQL/MariaDB**
- Apache con `mod_rewrite` habilitado (activo por defecto en XAMPP)
- Navegador web

## Puesta en marcha

1. **Iniciar servicios:** abre el Panel de Control de XAMPP y activa **Apache** y **MySQL**.

2. **Crear la base de datos.** Desde la consola de XAMPP:

   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   ```

   O bien importa [`database/schema.sql`](database/schema.sql) desde phpMyAdmin (`http://localhost/phpmyadmin`).

3. **Revisar credenciales.** Por defecto el proyecto usa `127.0.0.1:3306`, base `consultorio_medico`, usuario `root` y contraseña vacía, definidos en [`config/database.php`](config/database.php). Ajusta los valores si tu instalación es distinta (también se pueden sobrescribir con las variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`).

4. **Abrir la aplicación:**

   ```text
   http://localhost/consultorio-medico/
   ```

## Verificación

1. **Pantalla de inicio:** la portada muestra la tarjeta *Estado de la conexión a MySQL* con la insignia verde **Conectado**, la versión de MySQL y el botón *Probar conexión nuevamente*.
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
4. **Enrutamiento:** prueba `/home/index`, `/home/status` y una ruta inexistente (debe mostrar la vista 404). Sin `mod_rewrite` también funciona mediante `index.php?url=home/status`.

## Cómo funciona el MVC

- [`index.php`](index.php) carga [`core/bootstrap.php`](core/bootstrap.php) y ejecuta [`Router::dispatch()`](core/Router.php).
- El **Router** resuelve la URL por convención `/controlador/metodo/parametros` (por ejemplo, `/pacientes/ver/15` ejecuta `PacientesController::ver('15')`) o mediante rutas registradas con `$router->get(...)` / `$router->post(...)`.
- Los **controladores** heredan de [`core/Controller.php`](core/Controller.php) y usan `$this->view(...)` o `$this->json(...)`.
- Los **modelos** heredan de [`core/Model.php`](core/Model.php) y reciben la conexión PDO de [`Database::connection()`](core/Database.php).
- Las **vistas** están en `views/` y se renderizan dentro del layout [`views/layouts/main.php`](views/layouts/main.php).
- Los archivos **públicos** (CSS, JS, imágenes) se sirven directamente desde `public/`. Las carpetas internas están bloqueadas por [`.htaccess`](.htaccess).

## Solución de problemas

| Síntoma | Causa probable | Solución |
| --- | --- | --- |
| Insignia roja "Sin conexión" | MySQL detenido o base inexistente | Inicia MySQL en XAMPP y ejecuta `schema.sql` |
| `SQLSTATE[HY000] [1045]` | Credenciales incorrectas | Ajusta `config/database.php` |
| `SQLSTATE[HY000] [1049]` | La base `consultorio_medico` no existe | Importa `database/schema.sql` |
| Las rutas bonitas no funcionan | `mod_rewrite` deshabilitado | Usa `index.php?url=...` o habilita `mod_rewrite` en Apache |
| Error 403 en `config/`, `core/`, etc. | Protección de `.htaccess` | Comportamiento esperado en producción/local |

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

### Pruebas sugeridas del módulo

1. `GET /consultorio-medico/pacientes` → listado vacío con enlace "Registra el primero".
2. `POST /pacientes/guardar` sin datos → formulario con errores de campos obligatorios (HTTP 422).
3. Registrar un paciente válido → mensaje verde "Paciente registrado correctamente" en la vista de detalle.
4. Intentar registrar otro paciente con el mismo documento → error "Ya existe un paciente registrado con este documento".
5. Buscar por documento, nombre o teléfono en el listado (`?q=...`).
6. Editar un paciente conservando su documento → actualización exitosa.
7. Editar un paciente cambiando su documento al de otro paciente → error de documento duplicado.
8. Eliminar un paciente con confirmación → mensaje "Paciente eliminado correctamente" en el listado.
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

### Compatibilidad con el módulo de citas

- La tabla `medicos` tiene `id` como clave primaria y la columna `estado` indexada; las citas podrán referenciar `medicos.id` mediante llave foránea.
- `Medico::listarActivos()` devuelve solo los médicos con estado `Activo`, listo para poblar selectores de asignación de citas.
- `especialidad` está indexada para filtrar médicos por especialidad al agendar.

### Pruebas manuales del módulo

1. `GET /consultorio-medico/medicos` → listado vacío con enlace "Registra el primero".
2. `POST /medicos/guardar` sin datos → errores de campos obligatorios y formato de correo (HTTP 422).
3. Registrar un médico válido → mensaje verde "Médico registrado correctamente" en la ficha.
4. Registrar otro médico con el mismo documento → error de documento duplicado.
5. Editar un médico conservando su documento → actualización exitosa.
6. Editar un médico con el documento de otro → error de documento duplicado.
7. Buscar por documento, nombres, apellidos y especialidad (`?q=...`).
8. Cambiar el estado a `Inactivo` → la ficha y el listado muestran la insignia gris "Inactivo".
9. Eliminar con confirmación → mensaje "Médico eliminado correctamente" en el listado.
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
9. Cambiar el estado a `Confirmada`/`Atendida` → se refleja en detalle y listado.
10. Reactivar una cita cancelada cuyo horario ya fue ocupado → error "el horario ya está ocupado"; si está libre y el médico está activo → éxito.
11. Visitar `/citas/ver/9999` → 404 "Cita no encontrada".
12. `GET /citas/cancelar/{id}` o `GET /citas/estado/{id}` → redirige al detalle sin modificar nada.
