<?php
declare(strict_types=1);

use App\Core\Database;
use Tests\Support\TestDatabase;

/**
 * Prepara la base de datos exclusiva de pruebas (consultorio_medico_test)
 * usando la estructura real de database/schema.sql.
 *
 * Uso (desde la raíz del proyecto):
 *   C:\xampp\php\php.exe tests\setup-database.php
 *   C:\xampp\php\php.exe tests\setup-database.php --reset
 *
 * --reset vacía las tablas de la base de pruebas (nunca la base original).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde la línea de comandos.');
}

require_once __DIR__ . '/bootstrap.php';

$reset = in_array('--reset', $argv ?? [], true);

try {
    $config = Database::config();

    echo PHP_EOL;
    echo '=========================================================' . PHP_EOL;
    echo ' ' . APP_NAME . ' - Entorno de pruebas' . PHP_EOL;
    echo '=========================================================' . PHP_EOL;
    echo sprintf(
        ' Conexión MySQL: %s@%s:%d (base: %s)%s',
        (string) $config['username'],
        (string) $config['host'],
        (int) $config['port'],
        (string) $config['database'],
        PHP_EOL
    );

    // Guardia explícita antes de cualquier operación.
    TestDatabase::assertSafeDatabaseName((string) $config['database']);

    $created = TestDatabase::createDatabaseIfNotExists();
    echo $created
        ? ' Base de datos creada: ' . TestDatabase::EXPECTED_DB_NAME . PHP_EOL
        : ' La base de datos ya existía: ' . TestDatabase::EXPECTED_DB_NAME . PHP_EOL;

    $statementCount = TestDatabase::applySchema();
    echo " Esquema aplicado desde database/schema.sql ({$statementCount} sentencias DDL)." . PHP_EOL;

    $missingTables = TestDatabase::missingRequiredTables();

    if ($missingTables !== []) {
        throw new RuntimeException('Faltan tablas requeridas: ' . implode(', ', $missingTables));
    }

    echo ' Tablas verificadas: ' . implode(', ', TestDatabase::tableNames()) . PHP_EOL;
    echo ' Base de datos activa: ' . TestDatabase::currentDatabaseName() . PHP_EOL;

    if ($reset) {
        TestDatabase::reset();
        echo ' Limpieza controlada ejecutada: tablas vaciadas solo en ' . TestDatabase::EXPECTED_DB_NAME . PHP_EOL;
    }

    echo ' Entorno de pruebas listo.' . PHP_EOL . PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, 'ERROR: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
