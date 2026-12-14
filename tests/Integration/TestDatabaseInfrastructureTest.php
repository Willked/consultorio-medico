<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

/**
 * Primera prueba de infraestructura: verifica que PHPUnit y PDO funcionan,
 * que la base de datos de pruebas existe con las tablas reales y que la
 * conexión nunca apunta a la base de datos de producción.
 */
final class TestDatabaseInfrastructureTest extends TestCase
{
    public function testConfiguracionDeBaseDeDatosApuntaAlEntornoDePruebas(): void
    {
        $config = Database::config();

        $this->assertSame(TestDatabase::EXPECTED_DB_NAME, $config['database']);
        $this->assertSame(TestDatabase::EXPECTED_DB_NAME, getenv('DB_NAME'));
        $this->assertNotSame(TestDatabase::PRODUCTION_DB_NAME, $config['database']);
    }

    public function testLaBaseDeDatosDePruebasExiste(): void
    {
        $this->assertTrue(
            TestDatabase::databaseExists(),
            sprintf(
                'La base de datos "%s" no existe. Ejecuta: C:\\xampp\\php\\php.exe tests\\setup-database.php',
                TestDatabase::EXPECTED_DB_NAME
            )
        );
    }

    public function testConexionPdoHaciaLaBaseDeDatosDePruebas(): void
    {
        $pdo = TestDatabase::connection();

        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame('mysql', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        $this->assertSame('1', (string) $pdo->query('SELECT 1')->fetchColumn());
        $this->assertSame(TestDatabase::EXPECTED_DB_NAME, TestDatabase::currentDatabaseName());
    }

    public function testLaConexionNoUtilizaLaBaseDeDatosDeProduccion(): void
    {
        $actual = TestDatabase::currentDatabaseName();

        $this->assertNotSame(TestDatabase::PRODUCTION_DB_NAME, $actual);
        $this->assertSame(TestDatabase::EXPECTED_DB_NAME, $actual);

        // La guardia debe aceptar la base de pruebas sin lanzar excepción.
        TestDatabase::assertSafeDatabaseName($actual);
        $this->addToAssertionCount(1);
    }

    public function testTablasRequeridasDisponibles(): void
    {
        $tables = TestDatabase::tableNames();

        foreach (TestDatabase::requiredTables() as $tabla) {
            $this->assertContains($tabla, $tables, "Falta la tabla '{$tabla}' en la base de datos de pruebas.");
        }

        $this->assertSame([], TestDatabase::missingRequiredTables());
    }

    public function testEstructuraDeLlavesForaneasDeCitasPresente(): void
    {
        $sql = "SELECT COLUMN_NAME, REFERENCED_TABLE_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = :schema
                  AND TABLE_NAME = 'citas'
                  AND REFERENCED_TABLE_NAME IS NOT NULL";

        $stmt = TestDatabase::connection()->prepare($sql);
        $stmt->execute([':schema' => TestDatabase::EXPECTED_DB_NAME]);

        $foreignKeys = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->assertSame('pacientes', $foreignKeys['paciente_id'] ?? null);
        $this->assertSame('medicos', $foreignKeys['medico_id'] ?? null);
    }

    public function testGuardiaRechazaLaBaseDeDatosDeProduccion(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('producción');

        TestDatabase::assertSafeDatabaseName(TestDatabase::PRODUCTION_DB_NAME);
    }

    public function testGuardiaRechazaUnaBaseDeDatosDiferenteALaConfigurada(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('no coincide con la base de pruebas');

        TestDatabase::assertSafeDatabaseName('otra_base_datos');
    }

    public function testGuardiaAceptaLaBaseDeDatosDePruebas(): void
    {
        TestDatabase::assertSafeDatabaseName(TestDatabase::EXPECTED_DB_NAME);
        $this->addToAssertionCount(1);
    }

    public function testReinicioControladoSoloOperaSobreLaBaseDePruebas(): void
    {
        TestDatabase::reset();

        $pdo = TestDatabase::connection();

        foreach (TestDatabase::requiredTables() as $tabla) {
            $this->assertSame(
                0,
                (int) $pdo->query("SELECT COUNT(*) FROM `{$tabla}`")->fetchColumn(),
                "La tabla '{$tabla}' debió quedar vacía tras el reinicio de la base de pruebas."
            );
        }
    }
}
