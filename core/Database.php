<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Gestor de la conexión a MySQL mediante PDO.
 *
 * Implementa el patrón Singleton para reutilizar una única conexión
 * durante todo el ciclo de vida de la petición.
 */
final class Database
{
    private static ?PDO $connection = null;

    private function __construct()
    {
    }

    /**
     * Devuelve la conexión PDO activa; la crea si todavía no existe.
     *
     * @throws RuntimeException Si la conexión con MySQL falla.
     */
    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $config = self::config();

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            self::$connection = new PDO(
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
        } catch (PDOException $exception) {
            $message = 'No se pudo establecer la conexión con la base de datos.';

            if (APP_DEBUG) {
                $message .= ' Detalle: ' . $exception->getMessage();
            }

            $errorCode = (int) ($exception->errorInfo[1] ?? 0);

            throw new RuntimeException($message, $errorCode, $exception);
        }

        return self::$connection;
    }

    /**
     * Devuelve el arreglo de configuración de la base de datos.
     *
     * @return array<string, mixed>
     */
    public static function config(): array
    {
        /** @var array<string, mixed> $config */
        $config = require BASE_PATH . '/config/database.php';

        return $config;
    }

    /**
     * Comprueba el estado real de la conexión ejecutando una consulta
     * simple contra el servidor MySQL.
     *
     * @return array{
     *     connected: bool,
     *     driver: string,
     *     host: string,
     *     port: int,
     *     database: string,
     *     charset: string,
     *     server_version: ?string,
     *     error: ?string
     * }
     */
    public static function status(): array
    {
        $config = self::config();

        $status = [
            'connected'      => false,
            'driver'         => (string) $config['driver'],
            'host'           => (string) $config['host'],
            'port'           => (int) $config['port'],
            'database'       => (string) $config['database'],
            'charset'        => (string) $config['charset'],
            'server_version' => null,
            'error'          => null,
        ];

        try {
            $pdo = self::connection();

            // Fuerza una consulta real contra el servidor.
            $pdo->query('SELECT 1');

            $status['connected']      = true;
            $status['server_version'] = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        } catch (Throwable $exception) {
            $status['error'] = APP_DEBUG
                ? $exception->getMessage()
                : 'No se pudo establecer la conexión con la base de datos.';
        }

        return $status;
    }
}
