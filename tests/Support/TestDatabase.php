<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Core\Database;
use PDO;
use RuntimeException;

/**
 * Utilidades para gestionar la base de datos exclusiva de pruebas.
 *
 * Todas las operaciones potencialmente destructivas (reinicio/truncado) pasan
 * por assertSafeDatabaseName(), que solo permite operar sobre la base
 * configurada para pruebas: consultorio_medico_test.
 */
final class TestDatabase
{
    public const EXPECTED_DB_NAME   = 'consultorio_medico_test';
    public const PRODUCTION_DB_NAME = 'consultorio_medico';

    private const REQUIRED_TABLES = ['pacientes', 'medicos', 'citas'];

    /** Orden seguro para vaciar tablas respetando las llaves foráneas. */
    private const TRUNCATE_ORDER = ['citas', 'medicos', 'pacientes'];

    private function __construct()
    {
    }

    /**
     * @return array<int, string>
     */
    public static function requiredTables(): array
    {
        return self::REQUIRED_TABLES;
    }

    /**
     * Guardia de seguridad para cualquier operación destructiva o de reinicio.
     *
     * @throws RuntimeException Si el nombre de la base no es exactamente el de pruebas.
     */
    public static function assertSafeDatabaseName(string $databaseName): void
    {
        $databaseName = trim($databaseName);

        if ($databaseName === '') {
            throw new RuntimeException('Operación bloqueada: no se indicó un nombre de base de datos.');
        }

        if ($databaseName === self::PRODUCTION_DB_NAME) {
            throw new RuntimeException(sprintf(
                'Operación bloqueada: la base de datos de producción "%s" nunca debe usarse en pruebas.',
                self::PRODUCTION_DB_NAME
            ));
        }

        if ($databaseName !== self::EXPECTED_DB_NAME || !str_ends_with($databaseName, '_test')) {
            throw new RuntimeException(sprintf(
                'Operación bloqueada: la base de datos "%s" no coincide con la base de pruebas configurada "%s".',
                $databaseName,
                self::EXPECTED_DB_NAME
            ));
        }
    }

    /**
     * Conexión PDO al servidor MySQL sin seleccionar base de datos.
     * Se usa para crear/verificar la existencia de la base de pruebas.
     */
    public static function adminConnection(): PDO
    {
        $config = Database::config();

        $dsn = sprintf(
            'mysql:host=%s;port=%d;charset=%s',
            (string) $config['host'],
            (int) $config['port'],
            (string) $config['charset']
        );

        return new PDO(
            $dsn,
            (string) $config['username'],
            (string) $config['password'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]
        );
    }

    /**
     * Conexión PDO de la aplicación (base de pruebas forzada en bootstrap.php).
     */
    public static function connection(): PDO
    {
        return Database::connection();
    }

    /**
     * Nombre de la base de datos actualmente seleccionada en la conexión.
     */
    public static function currentDatabaseName(): string
    {
        $current = self::connection()->query('SELECT DATABASE()')->fetchColumn();

        return $current === false || $current === null ? '' : (string) $current;
    }

    /**
     * Verifica que la conexión activa apunte a la base de pruebas permitida.
     */
    public static function assertConnectedToTestDatabase(): void
    {
        self::assertSafeDatabaseName(self::currentDatabaseName());
    }

    /**
     * Comprueba en information_schema si la base de pruebas existe.
     */
    public static function databaseExists(string $name = self::EXPECTED_DB_NAME): bool
    {
        self::assertSafeDatabaseName($name);

        $stmt = self::adminConnection()->prepare(
            'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :name'
        );
        $stmt->execute([':name' => $name]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Crea la base de pruebas si no existe. Devuelve true si la creó.
     */
    public static function createDatabaseIfNotExists(): bool
    {
        if (self::databaseExists()) {
            return false;
        }

        $sql = sprintf(
            'CREATE DATABASE `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            self::EXPECTED_DB_NAME
        );

        self::adminConnection()->exec($sql);

        return true;
    }

    /**
     * Extrae las sentencias DDL reales desde database/schema.sql, eliminando
     * CREATE DATABASE y USE para poder aplicarlas sobre la base de pruebas.
     *
     * @return array<int, string>
     */
    public static function schemaStatements(?string $schemaFile = null): array
    {
        $schemaFile ??= dirname(__DIR__, 2) . '/database/schema.sql';

        if (!is_file($schemaFile) || !is_readable($schemaFile)) {
            throw new RuntimeException('No se encontró el archivo de esquema: ' . $schemaFile);
        }

        $content = file_get_contents($schemaFile);

        if ($content === false) {
            throw new RuntimeException('No se pudo leer el archivo de esquema: ' . $schemaFile);
        }

        // Eliminar comentarios de línea (-- ...).
        $content = preg_replace('/^\s*--.*$/m', '', $content) ?? $content;

        $statements = [];

        foreach (explode(';', $content) as $part) {
            $statement = trim($part);

            if ($statement === '') {
                continue;
            }

            if (preg_match('/^CREATE\s+DATABASE\b/i', $statement) === 1) {
                continue;
            }

            if (preg_match('/^USE\s+/i', $statement) === 1) {
                continue;
            }

            $statements[] = $statement;
        }

        if ($statements === []) {
            throw new RuntimeException('El archivo de esquema no contiene sentencias ejecutables.');
        }

        return $statements;
    }

    /**
     * Aplica el esquema real (CREATE TABLE IF NOT EXISTS) sobre la base de pruebas.
     *
     * @return int Cantidad de sentencias ejecutadas.
     */
    public static function applySchema(?string $schemaFile = null): int
    {
        self::assertConnectedToTestDatabase();

        $pdo        = self::connection();
        $statements = self::schemaStatements($schemaFile);

        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }

        return count($statements);
    }

    /**
     * @return array<int, string>
     */
    public static function tableNames(): array
    {
        self::assertConnectedToTestDatabase();

        $rows = self::connection()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        return array_map(static fn ($name): string => (string) $name, $rows);
    }

    /**
     * @return array<int, string>
     */
    public static function missingRequiredTables(): array
    {
        return array_values(array_diff(self::REQUIRED_TABLES, self::tableNames()));
    }

    /**
     * Vacía por completo las tablas de la base de pruebas (operación destructiva).
     * Solo se permite sobre consultorio_medico_test gracias a la guardia.
     */
    public static function reset(): void
    {
        self::assertConnectedToTestDatabase();

        $pdo = self::connection();

        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

            foreach (self::TRUNCATE_ORDER as $table) {
                $pdo->exec('TRUNCATE TABLE `' . $table . '`');
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
