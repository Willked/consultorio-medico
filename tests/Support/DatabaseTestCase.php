<?php
declare(strict_types=1);

namespace Tests\Support;

use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Base para pruebas de integración de modelos.
 *
 * Asegura que la conexión apunte a consultorio_medico_test y deja la base
 * en un estado limpio antes y después de cada prueba.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TestDatabase::assertConnectedToTestDatabase();
        TestDatabase::reset();
    }

    protected function tearDown(): void
    {
        TestDatabase::reset();

        parent::tearDown();
    }

    protected function pdo(): PDO
    {
        return TestDatabase::connection();
    }

    protected function contarFilas(string $tabla): int
    {
        return (int) $this->pdo()
            ->query('SELECT COUNT(*) FROM `' . $tabla . '`')
            ->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function obtenerFila(string $tabla, int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM `' . $tabla . '` WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);

        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }
}
