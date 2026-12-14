<?php
declare(strict_types=1);

use Tests\Support\TestDatabase;

/**
 * Bootstrap de las pruebas automatizadas.
 *
 * Responsabilidades:
 *  1. Cargar el autoload de Composer (PHPUnit y clases del namespace Tests\).
 *  2. Cargar credenciales locales opcionales desde tests/.env.testing.local
 *     (archivo ignorado por Git; nunca se versionan contraseñas).
 *  3. Forzar y validar que la conexión apunte exclusivamente a la base de
 *     datos de pruebas (consultorio_medico_test), nunca a consultorio_medico.
 *  4. Cargar la configuración, helpers y autoloader de la aplicación sin
 *     ejecutar el front controller (index.php).
 */

$projectRoot = dirname(__DIR__);

// 1. Dependencias de desarrollo y autoload del namespace Tests\.
$composerAutoload = $projectRoot . '/vendor/autoload.php';

if (!is_file($composerAutoload)) {
    fwrite(
        STDERR,
        'No se encontró vendor/autoload.php. Ejecuta "composer install" antes de rodar las pruebas.' . PHP_EOL
    );
    exit(1);
}

require_once $composerAutoload;

// 2. Variables locales de prueba (opcional). Las variables del sistema tienen prioridad.
$localEnvFile = __DIR__ . '/.env.testing.local';

if (is_readable($localEnvFile)) {
    $lines = file($localEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines !== false) {
        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = array_map('trim', explode('=', $line, 2));

            if ($name === '' || getenv($name) !== false) {
                continue;
            }

            $value = trim($value, "\"'");
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// 3. Protección: las pruebas solo pueden ejecutarse contra la base de pruebas.
$configuredDbName = getenv('DB_NAME');

if (
    $configuredDbName !== false
    && $configuredDbName !== ''
    && $configuredDbName !== TestDatabase::EXPECTED_DB_NAME
) {
    throw new RuntimeException(sprintf(
        'Configuración de pruebas inválida: DB_NAME="%s". Las pruebas solo pueden usar "%s".',
        $configuredDbName,
        TestDatabase::EXPECTED_DB_NAME
    ));
}

putenv('DB_NAME=' . TestDatabase::EXPECTED_DB_NAME);
$_ENV['DB_NAME'] = TestDatabase::EXPECTED_DB_NAME;
$_SERVER['DB_NAME'] = TestDatabase::EXPECTED_DB_NAME;

// 4. Cargar la aplicación (constantes, helpers y autoloader) sin despachar rutas.
require_once $projectRoot . '/core/bootstrap.php';
