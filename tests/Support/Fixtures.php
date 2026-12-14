<?php
declare(strict_types=1);

namespace Tests\Support;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use RuntimeException;

/**
 * Fábrica de datos de prueba para pacientes, médicos y citas.
 *
 * Características:
 *  - Inserta directamente mediante PDO en la base exclusiva de pruebas
 *    (la guardia de TestDatabase impide operar sobre otra base).
 *  - Genera documentos, correos y teléfonos únicos, permitiendo
 *    sobrescribir cualquier campo mediante $overrides.
 *  - Devuelve el id del registro creado.
 *  - Calcula las fechas dinámicamente con la zona horaria America/Bogota.
 *  - No depende de database/seed-test-data.php: cada prueba controla sus
 *    propios datos.
 */
final class Fixtures
{
    public const TIMEZONE = 'America/Bogota';

    private static int $sequence = 0;

    private function __construct()
    {
    }

    public static function timezone(): DateTimeZone
    {
        return new DateTimeZone(self::TIMEZONE);
    }

    /**
     * Fecha actual (Y-m-d) en la zona horaria America/Bogota.
     */
    public static function hoy(): string
    {
        return (new DateTimeImmutable('today', self::timezone()))->format('Y-m-d');
    }

    /**
     * Fecha relativa (Y-m-d) en America/Bogota. 0 = hoy, 1 = mañana, -1 = ayer.
     */
    public static function fechaRelativa(int $dias): string
    {
        return (new DateTimeImmutable('today', self::timezone()))
            ->modify(sprintf('%+d days', $dias))
            ->format('Y-m-d');
    }

    /**
     * Crea un paciente de prueba y devuelve su id.
     *
     * @param array<string, mixed> $overrides Columnas a personalizar
     *                                          (tipo_documento, documento, nombres, apellidos,
     *                                          fecha_nacimiento, genero, telefono, email,
     *                                          direccion, alergias).
     */
    public static function crearPaciente(array $overrides = []): int
    {
        $pdo = self::pdo();

        $defaults = [
            'tipo_documento'   => 'CC',
            'documento'        => self::documentoUnico('P'),
            'nombres'          => 'Paciente',
            'apellidos'        => 'Prueba ' . self::$sequence,
            'fecha_nacimiento' => '1990-01-01',
            'genero'           => 'Masculino',
            'telefono'         => self::telefonoUnico(),
            'email'            => self::emailUnico('paciente'),
            'direccion'        => 'Calle de Prueba #10-20, Ibagué',
            'alergias'         => null,
        ];

        $datos = array_merge($defaults, $overrides);

        $sql = 'INSERT INTO pacientes
                    (tipo_documento, documento, nombres, apellidos, fecha_nacimiento,
                     genero, telefono, email, direccion, alergias)
                VALUES
                    (:tipo_documento, :documento, :nombres, :apellidos, :fecha_nacimiento,
                     :genero, :telefono, :email, :direccion, :alergias)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':tipo_documento'   => (string) $datos['tipo_documento'],
            ':documento'        => (string) $datos['documento'],
            ':nombres'          => (string) $datos['nombres'],
            ':apellidos'        => (string) $datos['apellidos'],
            ':fecha_nacimiento' => (string) $datos['fecha_nacimiento'],
            ':genero'           => (string) $datos['genero'],
            ':telefono'         => (string) $datos['telefono'],
            ':email'            => self::nullableString($datos['email']),
            ':direccion'        => self::nullableString($datos['direccion']),
            ':alergias'         => self::nullableString($datos['alergias']),
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Crea un médico de prueba y devuelve su id.
     *
     * @param array<string, mixed> $overrides Columnas a personalizar
     *                                          (documento, nombres, apellidos, especialidad,
     *                                          telefono, email, direccion, estado).
     */
    public static function crearMedico(array $overrides = []): int
    {
        $pdo = self::pdo();

        $defaults = [
            'documento'    => self::documentoUnico('M'),
            'nombres'      => 'Médico',
            'apellidos'    => 'Prueba ' . self::$sequence,
            'especialidad' => 'Medicina general',
            'telefono'     => self::telefonoUnico(),
            'email'        => self::emailUnico('medico'),
            'direccion'    => 'Carrera de Prueba #5-10, Ibagué',
            'estado'       => 'Activo',
        ];

        $datos = array_merge($defaults, $overrides);

        $sql = 'INSERT INTO medicos
                    (documento, nombres, apellidos, especialidad, telefono, email, direccion, estado)
                VALUES
                    (:documento, :nombres, :apellidos, :especialidad, :telefono, :email, :direccion, :estado)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':documento'    => (string) $datos['documento'],
            ':nombres'      => (string) $datos['nombres'],
            ':apellidos'    => (string) $datos['apellidos'],
            ':especialidad' => (string) $datos['especialidad'],
            ':telefono'     => (string) $datos['telefono'],
            ':email'        => (string) $datos['email'],
            ':direccion'    => self::nullableString($datos['direccion']),
            ':estado'       => (string) $datos['estado'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Crea una cita de prueba relacionando un paciente y un médico existentes.
     *
     * @param array<string, mixed> $overrides Columnas a personalizar (fecha, hora, motivo, estado)
     *                                          o la clave especial 'dias' (offset respecto a hoy;
     *                                          por defecto 1 = mañana en America/Bogota).
     */
    public static function crearCita(int $pacienteId, int $medicoId, array $overrides = []): int
    {
        $pdo = self::pdo();

        self::assertExiste($pdo, 'pacientes', $pacienteId, 'paciente');
        self::assertExiste($pdo, 'medicos', $medicoId, 'médico');

        $dias = array_key_exists('dias', $overrides) ? (int) $overrides['dias'] : 1;
        unset($overrides['dias']);

        $defaults = [
            'fecha'  => self::fechaRelativa($dias),
            'hora'   => '09:00',
            'motivo' => 'Motivo de prueba',
            'estado' => 'Pendiente',
        ];

        $datos = array_merge($defaults, $overrides);

        $sql = 'INSERT INTO citas (paciente_id, medico_id, fecha, hora, motivo, estado)
                VALUES (:paciente_id, :medico_id, :fecha, :hora, :motivo, :estado)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':paciente_id' => $pacienteId,
            ':medico_id'   => $medicoId,
            ':fecha'       => (string) $datos['fecha'],
            ':hora'        => (string) $datos['hora'],
            ':motivo'      => (string) $datos['motivo'],
            ':estado'      => (string) $datos['estado'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Atajo para crear un escenario completo: paciente + médico + cita.
     *
     * @param array<string, mixed> $pacienteOverrides
     * @param array<string, mixed> $medicoOverrides
     * @param array<string, mixed> $citaOverrides
     * @return array{paciente_id: int, medico_id: int, cita_id: int}
     */
    public static function crearCitaCompleta(
        array $pacienteOverrides = [],
        array $medicoOverrides = [],
        array $citaOverrides = []
    ): array {
        $pacienteId = self::crearPaciente($pacienteOverrides);
        $medicoId   = self::crearMedico($medicoOverrides);
        $citaId     = self::crearCita($pacienteId, $medicoId, $citaOverrides);

        return [
            'paciente_id' => $pacienteId,
            'medico_id'   => $medicoId,
            'cita_id'     => $citaId,
        ];
    }

    /**
     * Conexión PDO verificando que apunte a la base exclusiva de pruebas.
     */
    private static function pdo(): PDO
    {
        TestDatabase::assertConnectedToTestDatabase();

        return TestDatabase::connection();
    }

    private static function documentoUnico(string $prefijo): string
    {
        $secuencia = str_pad((string) ++self::$sequence, 4, '0', STR_PAD_LEFT);
        $aleatorio = strtoupper(bin2hex(random_bytes(3)));

        return substr($prefijo . $secuencia . $aleatorio, 0, 20);
    }

    private static function emailUnico(string $tipo): string
    {
        $secuencia = str_pad((string) ++self::$sequence, 4, '0', STR_PAD_LEFT);
        $aleatorio = strtolower(bin2hex(random_bytes(3)));

        return sprintf('%s.%s.%s@fixtures.test', $tipo, $secuencia, $aleatorio);
    }

    private static function telefonoUnico(): string
    {
        return '3' . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = (string) $value;

        return $value === '' ? null : $value;
    }

    private static function assertExiste(PDO $pdo, string $tabla, int $id, string $entidad): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException(sprintf('El id de %s debe ser un entero positivo.', $entidad));
        }

        // Nombres de tabla controlados internamente (no provienen del usuario).
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM `' . $tabla . '` WHERE id = :id');
        $stmt->execute([':id' => $id]);

        if ((int) $stmt->fetchColumn() === 0) {
            throw new InvalidArgumentException(sprintf('El %s con id %d no existe en la base de pruebas.', $entidad, $id));
        }
    }
}
