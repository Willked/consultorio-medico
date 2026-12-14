<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Core\Database;
use RuntimeException;

/**
 * Gestiona un servidor PHP Built-in exclusivo para pruebas funcionales.
 *
 * - Escucha en 127.0.0.1:8899 por defecto (puerto alternativo a Apache).
 * - Fuerza DB_NAME=consultorio_medico_test en el proceso hijo.
 * - Se niega a iniciar si la configuración activa no es la base de pruebas.
 * - Usa tests/Support/router.php para emular el rewrite de .htaccess y
 *   traducir las URL bonitas al mecanismo $_GET['url'] del Router.
 */
final class WebServer
{
    public const DEFAULT_HOST = '127.0.0.1';
    public const DEFAULT_PORT = 8899;

    private string $host;
    private int $port;
    private string $documentRoot;
    private string $routerScript;
    private string $logFile;

    /** @var resource|null */
    private $process = null;

    /** @var array<int, resource> */
    private array $pipes = [];

    public function __construct(
        string $host = self::DEFAULT_HOST,
        int $port = self::DEFAULT_PORT,
        ?string $documentRoot = null
    ) {
        $host = trim($host);

        if ($host === '') {
            throw new RuntimeException('El host del servidor de pruebas no puede estar vacío.');
        }

        if ($port < 1024 || $port > 65535) {
            throw new RuntimeException('El puerto del servidor de pruebas debe estar entre 1024 y 65535.');
        }

        $documentRoot ??= dirname(__DIR__, 2);
        $documentRoot   = rtrim($documentRoot, DIRECTORY_SEPARATOR);

        if (!is_dir($documentRoot)) {
            throw new RuntimeException('El directorio raíz del proyecto no existe: ' . $documentRoot);
        }

        $routerScript = __DIR__ . '/router.php';

        if (!is_file($routerScript)) {
            throw new RuntimeException('No se encontró el router de pruebas: ' . $routerScript);
        }

        $this->host         = $host;
        $this->port         = $port;
        $this->documentRoot = $documentRoot;
        $this->routerScript = $routerScript;
        $this->logFile      = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . sprintf('consultorio_test_server_%d.log', $port);
    }

    /**
     * Inicia el servidor PHP Built-in y espera hasta que acepte conexiones.
     */
    public function start(): void
    {
        if ($this->isRunning()) {
            return;
        }

        // Protección: nunca iniciar el servidor con una base distinta a la de pruebas.
        $config = Database::config();
        TestDatabase::assertSafeDatabaseName((string) ($config['database'] ?? ''));

        if (getenv('DB_NAME') !== TestDatabase::EXPECTED_DB_NAME) {
            throw new RuntimeException(sprintf(
                'El servidor de pruebas solo puede iniciarse con DB_NAME=%s.',
                TestDatabase::EXPECTED_DB_NAME
            ));
        }

        if ($this->portIsOpen()) {
            throw new RuntimeException(sprintf(
                'El puerto %d ya está en uso. Detén el proceso que lo ocupa o usa otro puerto.',
                $this->port
            ));
        }

        @file_put_contents($this->logFile, '');

        $environment = getenv();

        if (!is_array($environment)) {
            $environment = [];
        }

        $environment['DB_NAME'] = TestDatabase::EXPECTED_DB_NAME;

        $command = [
            PHP_BINARY,
            '-d', 'display_errors=1',
            '-d', 'log_errors=1',
            '-S', $this->host . ':' . $this->port,
            '-t', $this->documentRoot,
            $this->routerScript,
        ];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $this->logFile, 'a'],
            2 => ['file', $this->logFile, 'a'],
        ];

        $pipes   = [];
        $process = @proc_open($command, $descriptors, $pipes, $this->documentRoot, $environment);

        if (!is_resource($process)) {
            throw new RuntimeException('No se pudo iniciar el servidor PHP Built-in para las pruebas.');
        }

        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }

        $this->process = $process;
        $this->pipes   = $pipes;

        try {
            $this->waitUntilReady();
        } catch (\Throwable $exception) {
            $this->stop();
            throw $exception;
        }
    }

    /**
     * Detiene el servidor y libera los recursos del proceso.
     */
    public function stop(): void
    {
        if (!is_resource($this->process)) {
            return;
        }

        $status = proc_get_status($this->process);

        if (!empty($status['running'])) {
            if (DIRECTORY_SEPARATOR === '\\' && function_exists('exec')) {
                @exec('taskkill /F /T /PID ' . (int) $status['pid'] . ' >NUL 2>&1');

                $deadline = microtime(true) + 2.0;

                while (microtime(true) < $deadline) {
                    $status = proc_get_status($this->process);

                    if (empty($status['running'])) {
                        break;
                    }

                    usleep(50000);
                }
            } else {
                @proc_terminate($this->process);
            }
        }

        foreach ($this->pipes as $pipe) {
            if (is_resource($pipe)) {
                @fclose($pipe);
            }
        }

        @proc_close($this->process);

        $this->process = null;
        $this->pipes   = [];
    }

    public function isRunning(): bool
    {
        if (!is_resource($this->process)) {
            return false;
        }

        $status = proc_get_status($this->process);

        return !empty($status['running']);
    }

    public function baseUrl(): string
    {
        return 'http://' . $this->host . ':' . $this->port;
    }

    public function host(): string
    {
        return $this->host;
    }

    public function port(): int
    {
        return $this->port;
    }

    public function logFile(): string
    {
        return $this->logFile;
    }

    public function logContents(): string
    {
        return is_file($this->logFile) ? (string) file_get_contents($this->logFile) : '';
    }

    private function portIsOpen(): bool
    {
        $socket = @fsockopen($this->host, $this->port, $errno, $errstr, 0.2);

        if (is_resource($socket)) {
            fclose($socket);

            return true;
        }

        return false;
    }

    private function waitUntilReady(): void
    {
        $deadline = microtime(true) + 5.0;

        while (microtime(true) < $deadline) {
            if (is_resource($this->process)) {
                $status = proc_get_status($this->process);

                if (empty($status['running'])) {
                    throw new RuntimeException(
                        'El servidor PHP Built-in terminó antes de estar disponible. Log:' . PHP_EOL . $this->logContents()
                    );
                }
            }

            if ($this->portIsOpen()) {
                return;
            }

            usleep(100000);
        }

        throw new RuntimeException(sprintf(
            'Tiempo de espera agotado esperando el servidor en %s. Log: %s%s',
            $this->baseUrl(),
            PHP_EOL,
            $this->logContents()
        ));
    }
}
