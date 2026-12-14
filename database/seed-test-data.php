<?php
declare(strict_types=1);

use App\Core\Database;

/**
 * ==========================================================================
 * Sistema de Gestión de Citas Médicas
 * Cargador de datos ficticios (semilla) para pruebas funcionales
 * ==========================================================================
 *
 * Uso (desde la raíz del proyecto en XAMPP):
 *   C:\xampp\php\php.exe database\seed-test-data.php
 *
 * Características:
 *  - Inserta exactamente 15 pacientes, 5 médicos y 30 citas de prueba.
 *  - Utiliza la conexión PDO existente (App\Core\Database) dentro de una
 *    transacción: si algo falla, no deja inserciones parciales.
 *  - Es idempotente: identifica los registros de prueba por documento
 *    (pacientes y médicos) y por paciente + médico + motivo (citas), por lo
 *    que puede ejecutarse varias veces sin duplicar información.
 *  - Nunca elimina, actualiza ni sobrescribe registros existentes y no
 *    modifica la estructura de la base de datos.
 *  - Las fechas de las citas se calculan dinámicamente respecto a la fecha
 *    actual del servidor (zona horaria America/Bogota definida en config.php).
 *  - Respeta las reglas de negocio: no crea dobles reservas activas, no asigna
 *    citas activas a médicos inactivos y solo referencia pacientes y médicos
 *    existentes. Las citas canceladas sí pueden compartir horario.
 *  - No se ejecuta automáticamente al iniciar la aplicación y su carpeta está
 *    protegida por .htaccess; además exige ejecución por línea de comandos.
 */

require_once __DIR__ . '/../core/bootstrap.php';

// Solo debe ejecutarse desde la línea de comandos (no desde el navegador).
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde la línea de comandos.');
}

// Sufijo que identifica las citas generadas por esta semilla (idempotencia).
define('SEED_SUFIJO_MOTIVO', ' (prueba)');

// --------------------------------------------------------------------------
// 15 pacientes ficticios (datos colombianos, direcciones de Ibagué)
// --------------------------------------------------------------------------
$pacientesSeed = [
    [
        'clave' => 'P01', 'tipo_documento' => 'CC', 'documento' => '1007001001',
        'nombres' => 'Andrés Felipe', 'apellidos' => 'Ramírez Salazar',
        'fecha_nacimiento' => '1985-03-14', 'genero' => 'Masculino',
        'telefono' => '3001110001', 'email' => 'andres.ramirez@seedmail.test',
        'direccion' => 'Calle 12 #4-35, Barrio La Pola, Ibagué',
        'alergias' => 'Penicilina',
    ],
    [
        'clave' => 'P02', 'tipo_documento' => 'TI', 'documento' => '1012002002',
        'nombres' => 'Valentina', 'apellidos' => 'Gómez Ríos',
        'fecha_nacimiento' => '2008-07-22', 'genero' => 'Femenino',
        'telefono' => '3001110002', 'email' => 'valentina.gomez@seedmail.test',
        'direccion' => 'Carrera 8 #15-40, Barrio Belén, Ibagué',
        'alergias' => '',
    ],
    [
        'clave' => 'P03', 'tipo_documento' => 'CC', 'documento' => '1007003003',
        'nombres' => 'Carlos Eduardo', 'apellidos' => 'Herrera Molina',
        'fecha_nacimiento' => '1972-11-05', 'genero' => 'Masculino',
        'telefono' => '3001110003', 'email' => 'carlos.herrera@seedmail.test',
        'direccion' => 'Carrera 5 #21-18, Barrio Cádiz, Ibagué',
        'alergias' => 'Aspirina, ibuprofeno',
    ],
    [
        'clave' => 'P04', 'tipo_documento' => 'CE', 'documento' => '5123456',
        'nombres' => 'Luisa Fernanda', 'apellidos' => 'Castro Peña',
        'fecha_nacimiento' => '1990-01-30', 'genero' => 'Femenino',
        'telefono' => '3001110004', 'email' => 'luisa.castro@seedmail.test',
        'direccion' => 'Calle 24 #6-12, Barrio Jordán, Ibagué',
        'alergias' => 'Polen',
    ],
    [
        'clave' => 'P05', 'tipo_documento' => 'PP', 'documento' => 'PA1234567',
        'nombres' => 'Juan José', 'apellidos' => 'Martínez Vargas',
        'fecha_nacimiento' => '1978-09-17', 'genero' => 'Masculino',
        'telefono' => '3001110005', 'email' => 'juan.martinez@seedmail.test',
        'direccion' => 'Avenida 3 #10-25, Barrio Centro, Ibagué',
        'alergias' => '',
    ],
    [
        'clave' => 'P06', 'tipo_documento' => 'CC', 'documento' => '1007006006',
        'nombres' => 'Diana Carolina', 'apellidos' => 'López Sánchez',
        'fecha_nacimiento' => '1995-05-09', 'genero' => 'Femenino',
        'telefono' => '3001110006', 'email' => 'diana.lopez@seedmail.test',
        'direccion' => 'Calle 38 #9-50, Barrio Santa Inés, Ibagué',
        'alergias' => 'Lácteos',
    ],
    [
        'clave' => 'P07', 'tipo_documento' => 'TI', 'documento' => '1012007007',
        'nombres' => 'Santiago', 'apellidos' => 'Ramírez Torres',
        'fecha_nacimiento' => '2012-02-18', 'genero' => 'Masculino',
        'telefono' => '3001110007', 'email' => 'santiago.ramirez@seedmail.test',
        'direccion' => 'Carrera 11 #30-14, Barrio Cádiz, Ibagué',
        'alergias' => '',
    ],
    [
        'clave' => 'P08', 'tipo_documento' => 'CC', 'documento' => '1007008008',
        'nombres' => 'Mónica Patricia', 'apellidos' => 'Díaz Cruz',
        'fecha_nacimiento' => '1982-08-25', 'genero' => 'Femenino',
        'telefono' => '3001110008', 'email' => 'monica.diaz@seedmail.test',
        'direccion' => 'Calle 7 #18-22, Barrio La Estación, Ibagué',
        'alergias' => 'Mariscos',
    ],
    [
        'clave' => 'P09', 'tipo_documento' => 'CE', 'documento' => '5123459',
        'nombres' => 'Roberto Andrés', 'apellidos' => 'Moreno Vargas',
        'fecha_nacimiento' => '1988-12-11', 'genero' => 'Masculino',
        'telefono' => '3001110009', 'email' => 'roberto.moreno@seedmail.test',
        'direccion' => 'Carrera 14 #8-60, Barrio El Vergel, Ibagué',
        'alergias' => '',
    ],
    [
        'clave' => 'P10', 'tipo_documento' => 'CC', 'documento' => '1007010010',
        'nombres' => 'Paula Andrea', 'apellidos' => 'Castaño Rojas',
        'fecha_nacimiento' => '1998-04-03', 'genero' => 'Femenino',
        'telefono' => '3001110010', 'email' => 'paula.castano@seedmail.test',
        'direccion' => 'Calle 19 #5-48, Barrio La Pola, Ibagué',
        'alergias' => 'Sulfamidas',
    ],
    [
        'clave' => 'P11', 'tipo_documento' => 'CC', 'documento' => '1007011011',
        'nombres' => 'Óscar Iván', 'apellidos' => 'Pineda Ortiz',
        'fecha_nacimiento' => '1965-06-29', 'genero' => 'Masculino',
        'telefono' => '3001110011', 'email' => 'oscar.pineda@seedmail.test',
        'direccion' => 'Avenida 8 #22-31, Barrio Belén, Ibagué',
        'alergias' => 'Penicilina, polvo',
    ],
    [
        'clave' => 'P12', 'tipo_documento' => 'TI', 'documento' => '1012012012',
        'nombres' => 'Isabella', 'apellidos' => 'Duarte Quintero',
        'fecha_nacimiento' => '2004-10-14', 'genero' => 'Femenino',
        'telefono' => '3001110012', 'email' => 'isabella.duarte@seedmail.test',
        'direccion' => 'Carrera 6 #27-40, Barrio Jordán, Ibagué',
        'alergias' => '',
    ],
    [
        'clave' => 'P13', 'tipo_documento' => 'PP', 'documento' => 'PA9876543',
        'nombres' => 'Miguel Ángel', 'apellidos' => 'Salazar Medina',
        'fecha_nacimiento' => '1980-01-08', 'genero' => 'Masculino',
        'telefono' => '3001110013', 'email' => 'miguel.salazar@seedmail.test',
        'direccion' => 'Calle 31 #12-16, Barrio Santa Inés, Ibagué',
        'alergias' => 'Picaduras de insectos',
    ],
    [
        'clave' => 'P14', 'tipo_documento' => 'CC', 'documento' => '1007014014',
        'nombres' => 'Natalia Andrea', 'apellidos' => 'Ríos Castro',
        'fecha_nacimiento' => '1993-07-19', 'genero' => 'Femenino',
        'telefono' => '3001110014', 'email' => 'natalia.rios@seedmail.test',
        'direccion' => 'Carrera 9 #16-33, Barrio El Vergel, Ibagué',
        'alergias' => '',
    ],
    [
        'clave' => 'P15', 'tipo_documento' => 'TI', 'documento' => '1012015015',
        'nombres' => 'Daniel Esteban', 'apellidos' => 'Vargas Rojas',
        'fecha_nacimiento' => '2010-05-27', 'genero' => 'Masculino',
        'telefono' => '3001110015', 'email' => 'daniel.vargas@seedmail.test',
        'direccion' => 'Calle 42 #7-20, Barrio Cádiz, Ibagué',
        'alergias' => 'Huevo',
    ],
];

// --------------------------------------------------------------------------
// 5 médicos ficticios (4 activos y 1 inactivo)
// --------------------------------------------------------------------------
$medicosSeed = [
    [
        'clave' => 'M01', 'documento' => '79000101',
        'nombres' => 'Laura Camila', 'apellidos' => 'Méndez Ávila',
        'especialidad' => 'Medicina general', 'telefono' => '3101110001',
        'email' => 'laura.mendez@seedmail.test',
        'direccion' => 'Calle 15 #4-20, Ibagué', 'estado' => 'Activo',
    ],
    [
        'clave' => 'M02', 'documento' => '79000202',
        'nombres' => 'Julián Andrés', 'apellidos' => 'Ospina Mejía',
        'especialidad' => 'Pediatría', 'telefono' => '3101110002',
        'email' => 'julian.ospina@seedmail.test',
        'direccion' => 'Carrera 5 #22-10, Ibagué', 'estado' => 'Activo',
    ],
    [
        'clave' => 'M03', 'documento' => '79000303',
        'nombres' => 'Mariana', 'apellidos' => 'Cárdenas Rojas',
        'especialidad' => 'Cardiología', 'telefono' => '3101110003',
        'email' => 'mariana.cardenas@seedmail.test',
        'direccion' => 'Avenida 6 #13-45, Ibagué', 'estado' => 'Activo',
    ],
    [
        'clave' => 'M04', 'documento' => '79000404',
        'nombres' => 'Felipe', 'apellidos' => 'Gutiérrez Salgado',
        'especialidad' => 'Dermatología', 'telefono' => '3101110004',
        'email' => 'felipe.gutierrez@seedmail.test',
        'direccion' => 'Calle 20 #8-30, Ibagué', 'estado' => 'Activo',
    ],
    [
        'clave' => 'M05', 'documento' => '79000505',
        'nombres' => 'Gloria Patricia', 'apellidos' => 'Vargas Lozano',
        'especialidad' => 'Anestesiología', 'telefono' => '3101110005',
        'email' => 'gloria.vargas@seedmail.test',
        'direccion' => 'Carrera 12 #9-18, Ibagué', 'estado' => 'Inactivo',
    ],
];

// --------------------------------------------------------------------------
// 30 citas médicas: 10 Pendiente, 8 Confirmada, 7 Atendida, 5 Cancelada.
// 'offset' = días respecto a la fecha actual del servidor (0 = hoy).
// Las citas Atendida son pasadas; Pendiente y Confirmada son de hoy o futuras.
// La cita C28 (Cancelada) comparte horario con C16 (Pendiente) para demostrar
// que una cita cancelada no bloquea la disponibilidad del médico.
// --------------------------------------------------------------------------
$citasSeed = [
    // --- Hoy ---------------------------------------------------------------
    ['clave' => 'C01', 'paciente' => 'P01', 'medico' => 'M01', 'offset' => 0,  'hora' => '09:00', 'motivo' => 'Consulta de control',          'estado' => 'Pendiente'],
    ['clave' => 'C02', 'paciente' => 'P02', 'medico' => 'M02', 'offset' => 0,  'hora' => '09:00', 'motivo' => 'Control pediátrico',           'estado' => 'Pendiente'],
    ['clave' => 'C03', 'paciente' => 'P03', 'medico' => 'M03', 'offset' => 0,  'hora' => '10:30', 'motivo' => 'Control de hipertensión',      'estado' => 'Confirmada'],
    ['clave' => 'C04', 'paciente' => 'P04', 'medico' => 'M04', 'offset' => 0,  'hora' => '15:30', 'motivo' => 'Revisión de lesión cutánea',   'estado' => 'Confirmada'],
    ['clave' => 'C05', 'paciente' => 'P05', 'medico' => 'M01', 'offset' => 0,  'hora' => '11:00', 'motivo' => 'Cancelación de consulta',      'estado' => 'Cancelada'],

    // --- Atendidas (siempre en fechas pasadas) ----------------------------
    ['clave' => 'C06', 'paciente' => 'P06', 'medico' => 'M01', 'offset' => -1,  'hora' => '09:00', 'motivo' => 'Seguimiento de tratamiento',      'estado' => 'Atendida'],
    ['clave' => 'C07', 'paciente' => 'P07', 'medico' => 'M02', 'offset' => -2,  'hora' => '10:00', 'motivo' => 'Vacunación de refuerzo',           'estado' => 'Atendida'],
    ['clave' => 'C08', 'paciente' => 'P08', 'medico' => 'M03', 'offset' => -3,  'hora' => '11:00', 'motivo' => 'Valoración cardiológica',          'estado' => 'Atendida'],
    ['clave' => 'C09', 'paciente' => 'P09', 'medico' => 'M04', 'offset' => -5,  'hora' => '14:00', 'motivo' => 'Control dermatológico',            'estado' => 'Atendida'],
    ['clave' => 'C10', 'paciente' => 'P10', 'medico' => 'M01', 'offset' => -7,  'hora' => '08:30', 'motivo' => 'Consulta general',                 'estado' => 'Atendida'],
    ['clave' => 'C11', 'paciente' => 'P11', 'medico' => 'M02', 'offset' => -10, 'hora' => '15:00', 'motivo' => 'Control de crecimiento',           'estado' => 'Atendida'],
    ['clave' => 'C12', 'paciente' => 'P12', 'medico' => 'M03', 'offset' => -15, 'hora' => '09:30', 'motivo' => 'Electrocardiograma de control',    'estado' => 'Atendida'],

    // --- Cancelada pasada ---------------------------------------------------
    ['clave' => 'C13', 'paciente' => 'P13', 'medico' => 'M01', 'offset' => -2,  'hora' => '08:00', 'motivo' => 'Reprogramación solicitada',        'estado' => 'Cancelada'],

    // --- Pendientes futuras -------------------------------------------------
    ['clave' => 'C14', 'paciente' => 'P14', 'medico' => 'M01', 'offset' => 1,  'hora' => '09:00', 'motivo' => 'Consulta de control general',      'estado' => 'Pendiente'],
    ['clave' => 'C15', 'paciente' => 'P15', 'medico' => 'M02', 'offset' => 1,  'hora' => '10:00', 'motivo' => 'Control pediátrico preventivo',    'estado' => 'Pendiente'],
    ['clave' => 'C16', 'paciente' => 'P01', 'medico' => 'M03', 'offset' => 2,  'hora' => '09:00', 'motivo' => 'Valoración cardiovascular',        'estado' => 'Pendiente'],
    ['clave' => 'C17', 'paciente' => 'P02', 'medico' => 'M04', 'offset' => 3,  'hora' => '11:30', 'motivo' => 'Consulta dermatológica',           'estado' => 'Pendiente'],
    ['clave' => 'C18', 'paciente' => 'P03', 'medico' => 'M01', 'offset' => 4,  'hora' => '10:00', 'motivo' => 'Seguimiento de laboratorio',       'estado' => 'Pendiente'],
    ['clave' => 'C19', 'paciente' => 'P04', 'medico' => 'M02', 'offset' => 7,  'hora' => '09:30', 'motivo' => 'Control infantil',                 'estado' => 'Pendiente'],
    ['clave' => 'C20', 'paciente' => 'P05', 'medico' => 'M03', 'offset' => 10, 'hora' => '08:30', 'motivo' => 'Control de arritmia',              'estado' => 'Pendiente'],
    ['clave' => 'C21', 'paciente' => 'P06', 'medico' => 'M04', 'offset' => 14, 'hora' => '14:30', 'motivo' => 'Seguimiento dermatológico',        'estado' => 'Pendiente'],

    // --- Confirmadas futuras ------------------------------------------------
    ['clave' => 'C22', 'paciente' => 'P07', 'medico' => 'M01', 'offset' => 1,  'hora' => '11:00', 'motivo' => 'Revisión de exámenes',            'estado' => 'Confirmada'],
    ['clave' => 'C23', 'paciente' => 'P08', 'medico' => 'M02', 'offset' => 2,  'hora' => '10:30', 'motivo' => 'Consulta pediátrica',              'estado' => 'Confirmada'],
    ['clave' => 'C24', 'paciente' => 'P09', 'medico' => 'M03', 'offset' => 5,  'hora' => '09:00', 'motivo' => 'Control cardiológico',             'estado' => 'Confirmada'],
    ['clave' => 'C25', 'paciente' => 'P10', 'medico' => 'M04', 'offset' => 8,  'hora' => '15:00', 'motivo' => 'Tratamiento dermatológico',        'estado' => 'Confirmada'],
    ['clave' => 'C26', 'paciente' => 'P11', 'medico' => 'M01', 'offset' => 12, 'hora' => '08:00', 'motivo' => 'Control de paciente crónico',      'estado' => 'Confirmada'],
    ['clave' => 'C27', 'paciente' => 'P12', 'medico' => 'M02', 'offset' => 18, 'hora' => '14:00', 'motivo' => 'Seguimiento pediátrico',           'estado' => 'Confirmada'],

    // --- Canceladas futuras -------------------------------------------------
    ['clave' => 'C28', 'paciente' => 'P13', 'medico' => 'M03', 'offset' => 2,  'hora' => '09:00', 'motivo' => 'Cita cancelada por el paciente',   'estado' => 'Cancelada'],
    ['clave' => 'C29', 'paciente' => 'P14', 'medico' => 'M02', 'offset' => 5,  'hora' => '10:00', 'motivo' => 'Cancelada por cambio de EPS',      'estado' => 'Cancelada'],
    ['clave' => 'C30', 'paciente' => 'P15', 'medico' => 'M04', 'offset' => 9,  'hora' => '13:00', 'motivo' => 'Reprogramada a otra fecha',        'estado' => 'Cancelada'],
];

// --------------------------------------------------------------------------
// Ejecución del proceso
// --------------------------------------------------------------------------
$pdo = Database::connection();

$resumen = [
    'pacientes' => ['insertados' => 0, 'omitidos' => 0],
    'medicos'   => ['insertados' => 0, 'omitidos' => 0],
    'citas'     => [
        'insertadas' => 0,
        'omitidas'   => 0,
        'por_estado' => [
            'Pendiente'  => 0,
            'Confirmada' => 0,
            'Atendida'   => 0,
            'Cancelada'  => 0,
        ],
    ],
    'errores' => [],
];

$hoy           = new DateTimeImmutable('today');
$pacienteIds   = [];
$medicoIds     = [];
$medicoEstados = [];

echo PHP_EOL;
echo '=========================================================' . PHP_EOL;
echo ' ' . APP_NAME . PHP_EOL;
echo ' Semilla de datos ficticios para pruebas' . PHP_EOL;
echo '=========================================================' . PHP_EOL;
echo ' Fecha de referencia del servidor: ' . $hoy->format('d/m/Y') . PHP_EOL;

try {
    $pdo->beginTransaction();

    // ----------------------------------------------------------------------
    // 1. Pacientes (clave de idempotencia: documento)
    // ----------------------------------------------------------------------
    $buscarPaciente = $pdo->prepare(
        'SELECT id FROM pacientes WHERE documento = :documento LIMIT 1'
    );
    $insertarPaciente = $pdo->prepare(
        'INSERT INTO pacientes
            (tipo_documento, documento, nombres, apellidos, fecha_nacimiento,
             genero, telefono, email, direccion, alergias)
         VALUES
            (:tipo_documento, :documento, :nombres, :apellidos, :fecha_nacimiento,
             :genero, :telefono, :email, :direccion, :alergias)'
    );

    foreach ($pacientesSeed as $paciente) {
        $buscarPaciente->execute([':documento' => $paciente['documento']]);
        $existenteId = $buscarPaciente->fetchColumn();
        $buscarPaciente->closeCursor();

        if ($existenteId !== false) {
            $pacienteIds[$paciente['clave']] = (int) $existenteId;
            $resumen['pacientes']['omitidos']++;
            continue;
        }

        $insertarPaciente->execute([
            ':tipo_documento'   => $paciente['tipo_documento'],
            ':documento'        => $paciente['documento'],
            ':nombres'          => $paciente['nombres'],
            ':apellidos'        => $paciente['apellidos'],
            ':fecha_nacimiento' => $paciente['fecha_nacimiento'],
            ':genero'           => $paciente['genero'],
            ':telefono'         => $paciente['telefono'],
            ':email'            => $paciente['email'],
            ':direccion'        => $paciente['direccion'] !== '' ? $paciente['direccion'] : null,
            ':alergias'         => $paciente['alergias'] !== '' ? $paciente['alergias'] : null,
        ]);

        $pacienteIds[$paciente['clave']] = (int) $pdo->lastInsertId();
        $resumen['pacientes']['insertados']++;
    }

    // ----------------------------------------------------------------------
    // 2. Médicos (clave de idempotencia: documento)
    // ----------------------------------------------------------------------
    $buscarMedico = $pdo->prepare(
        'SELECT id, estado FROM medicos WHERE documento = :documento LIMIT 1'
    );
    $insertarMedico = $pdo->prepare(
        'INSERT INTO medicos
            (documento, nombres, apellidos, especialidad, telefono, email, direccion, estado)
         VALUES
            (:documento, :nombres, :apellidos, :especialidad, :telefono, :email, :direccion, :estado)'
    );

    foreach ($medicosSeed as $medico) {
        $buscarMedico->execute([':documento' => $medico['documento']]);
        $existente = $buscarMedico->fetch();
        $buscarMedico->closeCursor();

        if ($existente !== false) {
            $medicoIds[$medico['clave']]     = (int) $existente['id'];
            $medicoEstados[$medico['clave']] = (string) $existente['estado'];
            $resumen['medicos']['omitidos']++;
            continue;
        }

        $insertarMedico->execute([
            ':documento'    => $medico['documento'],
            ':nombres'      => $medico['nombres'],
            ':apellidos'    => $medico['apellidos'],
            ':especialidad' => $medico['especialidad'],
            ':telefono'     => $medico['telefono'],
            ':email'        => $medico['email'],
            ':direccion'    => $medico['direccion'] !== '' ? $medico['direccion'] : null,
            ':estado'       => $medico['estado'],
        ]);

        $medicoIds[$medico['clave']]     = (int) $pdo->lastInsertId();
        $medicoEstados[$medico['clave']] = $medico['estado'];
        $resumen['medicos']['insertados']++;
    }

    // ----------------------------------------------------------------------
    // 3. Citas
    //    Idempotencia: paciente de semilla + médico de semilla + motivo.
    // ----------------------------------------------------------------------
    $buscarCita = $pdo->prepare(
        'SELECT id FROM citas
         WHERE paciente_id = :paciente_id
           AND medico_id = :medico_id
           AND motivo = :motivo
         LIMIT 1'
    );

    $existeConflicto = $pdo->prepare(
        'SELECT COUNT(*) FROM citas
         WHERE medico_id = :medico_id
           AND fecha = :fecha
           AND hora = :hora
           AND estado <> :cancelada'
    );

    $insertarCita = $pdo->prepare(
        'INSERT INTO citas (paciente_id, medico_id, fecha, hora, motivo, estado)
         VALUES (:paciente_id, :medico_id, :fecha, :hora, :motivo, :estado)'
    );

    foreach ($citasSeed as $cita) {
        $clave        = $cita['clave'];
        $pacienteId   = $pacienteIds[$cita['paciente']] ?? null;
        $medicoId     = $medicoIds[$cita['medico']] ?? null;
        $estadoMedico = $medicoEstados[$cita['medico']] ?? null;

        if ($pacienteId === null || $medicoId === null) {
            $resumen['errores'][] = "Cita {$clave}: paciente o médico de semilla no encontrado.";
            $resumen['citas']['omitidas']++;
            continue;
        }

        $fecha  = $hoy->modify(sprintf('%+d days', (int) $cita['offset']))->format('Y-m-d');
        $motivo = $cita['motivo'] . SEED_SUFIJO_MOTIVO;

        // Idempotencia: si esta cita de prueba ya existe, no se vuelve a insertar.
        $buscarCita->execute([
            ':paciente_id' => $pacienteId,
            ':medico_id'   => $medicoId,
            ':motivo'      => $motivo,
        ]);
        $citaExistenteId = $buscarCita->fetchColumn();
        $buscarCita->closeCursor();

        if ($citaExistenteId !== false) {
            $resumen['citas']['omitidas']++;
            continue;
        }

        // Regla de negocio: las citas activas solo se asignan a médicos activos.
        if ($cita['estado'] !== 'Cancelada' && $estadoMedico !== 'Activo') {
            $resumen['errores'][] = "Cita {$clave}: el médico de semilla no está activo; no se insertó.";
            $resumen['citas']['omitidas']++;
            continue;
        }

        // Regla de negocio: sin doble reserva activa para el mismo médico,
        // fecha y hora. Las citas canceladas no bloquean disponibilidad.
        if ($cita['estado'] !== 'Cancelada') {
            $existeConflicto->execute([
                ':medico_id'  => $medicoId,
                ':fecha'      => $fecha,
                ':hora'       => $cita['hora'],
                ':cancelada'  => 'Cancelada',
            ]);
            $hayConflicto = (int) $existeConflicto->fetchColumn() > 0;
            $existeConflicto->closeCursor();

            if ($hayConflicto) {
                $resumen['errores'][] = "Cita {$clave}: el médico ya tiene una cita activa el {$fecha} a las {$cita['hora']}; no se insertó.";
                $resumen['citas']['omitidas']++;
                continue;
            }
        }

        $insertarCita->execute([
            ':paciente_id' => $pacienteId,
            ':medico_id'   => $medicoId,
            ':fecha'       => $fecha,
            ':hora'        => $cita['hora'],
            ':motivo'      => $motivo,
            ':estado'      => $cita['estado'],
        ]);

        $resumen['citas']['insertadas']++;
        $resumen['citas']['por_estado'][$cita['estado']]++;
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $resumen['errores'][] = 'Error general (transacción revertida): ' . $exception->getMessage();
}

// --------------------------------------------------------------------------
// Resumen de la ejecución
// --------------------------------------------------------------------------
echo PHP_EOL . '--- Resumen de la semilla ---' . PHP_EOL;
printf(
    " Pacientes : %d insertados, %d omitidos (ya existían)%s",
    $resumen['pacientes']['insertados'],
    $resumen['pacientes']['omitidos'],
    PHP_EOL
);
printf(
    " Médicos   : %d insertados, %d omitidos (ya existían)%s",
    $resumen['medicos']['insertados'],
    $resumen['medicos']['omitidos'],
    PHP_EOL
);
printf(
    " Citas     : %d insertadas, %d omitidas (ya existían o no cumplen reglas)%s",
    $resumen['citas']['insertadas'],
    $resumen['citas']['omitidas'],
    PHP_EOL
);
printf(
    "   Por estado (insertadas ahora): Pendiente=%d, Confirmada=%d, Atendida=%d, Cancelada=%d%s",
    $resumen['citas']['por_estado']['Pendiente'],
    $resumen['citas']['por_estado']['Confirmada'],
    $resumen['citas']['por_estado']['Atendida'],
    $resumen['citas']['por_estado']['Cancelada'],
    PHP_EOL
);

if ($resumen['errores'] !== []) {
    echo PHP_EOL . ' Errores encontrados:' . PHP_EOL;
    foreach ($resumen['errores'] as $error) {
        echo '  - ' . $error . PHP_EOL;
    }
}

// Totales reales en la base de datos (incluyen registros previos del usuario).
try {
    $totalPacientes  = (int) $pdo->query('SELECT COUNT(*) FROM pacientes')->fetchColumn();
    $medicosActivos  = (int) $pdo->query("SELECT COUNT(*) FROM medicos WHERE estado = 'Activo'")->fetchColumn();
    $medicosInactivos = (int) $pdo->query("SELECT COUNT(*) FROM medicos WHERE estado = 'Inactivo'")->fetchColumn();
    $totalCitas      = (int) $pdo->query('SELECT COUNT(*) FROM citas')->fetchColumn();

    $citasPorEstado = $pdo->query(
        'SELECT estado, COUNT(*) AS total FROM citas GROUP BY estado ORDER BY estado'
    )->fetchAll();

    $citasHoy = $pdo->prepare(
        "SELECT COUNT(*) FROM citas WHERE fecha = :fecha AND estado <> 'Cancelada'"
    );
    $citasHoy->execute([':fecha' => $hoy->format('Y-m-d')]);
    $totalHoy = (int) $citasHoy->fetchColumn();

    echo PHP_EOL . '--- Totales actuales en la base de datos ---' . PHP_EOL;
    printf(" Pacientes totales        : %d%s", $totalPacientes, PHP_EOL);
    printf(" Médicos activos/inactivos: %d / %d%s", $medicosActivos, $medicosInactivos, PHP_EOL);
    printf(" Citas totales            : %d%s", $totalCitas, PHP_EOL);

    foreach ($citasPorEstado as $fila) {
        printf("   %-10s : %d%s", $fila['estado'], (int) $fila['total'], PHP_EOL);
    }

    printf(" Citas de hoy (no canceladas): %d%s", $totalHoy, PHP_EOL);
} catch (Throwable $exception) {
    echo PHP_EOL . ' No se pudieron obtener los totales: ' . $exception->getMessage() . PHP_EOL;
    $resumen['errores'][] = $exception->getMessage();
}

echo PHP_EOL;

exit($resumen['errores'] === [] ? 0 : 1);
