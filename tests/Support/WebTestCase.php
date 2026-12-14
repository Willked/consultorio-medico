<?php
declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Clase base para pruebas funcionales HTTP.
 *
 * - Inicia un servidor PHP Built-in apuntando a consultorio_medico_test.
 * - Reinicia la base de pruebas antes y después de cada test (estado conocido).
 * - Entrega un HttpClient nuevo (cookie jar limpio) por test.
 */
abstract class WebTestCase extends TestCase
{
    protected static ?WebServer $server = null;
    protected HttpClient $client;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        self::$server = new WebServer();
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            self::$server->stop();
            self::$server = null;
        }

        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (self::$server === null) {
            throw new RuntimeException('El servidor de pruebas no fue iniciado.');
        }

        TestDatabase::assertConnectedToTestDatabase();
        TestDatabase::reset();

        $this->client = new HttpClient(self::$server->baseUrl());
    }

    protected function tearDown(): void
    {
        if (isset($this->client)) {
            $this->client->close();
        }

        TestDatabase::reset();

        parent::tearDown();
    }
}
