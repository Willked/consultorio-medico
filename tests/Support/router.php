<?php
declare(strict_types=1);

/**
 * Router para el servidor PHP Built-in usado en las pruebas funcionales.
 *
 * El servidor Built-in no procesa .htaccess, por lo que este archivo emula
 * su comportamiento:
 *  - Sirve únicamente archivos reales de public/.
 *  - Bloquea carpetas internas (config, core, controllers, models, views,
 *    database, bin, tests, vendor).
 *  - Envía cualquier otra ruta a index.php traduciéndola a $_GET['url'],
 *    el mismo mecanismo que utiliza .htaccess y que soporta App\Core\Router.
 *  - Garantiza que el servidor de pruebas solo atienda la base de datos
 *    consultorio_medico_test.
 */

$projectRoot = dirname(__DIR__, 2);

// Protección: el servidor de pruebas solo debe atender la base de pruebas.
if (getenv('DB_NAME') !== 'consultorio_medico_test') {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Servidor de pruebas mal configurado: DB_NAME debe ser consultorio_medico_test.';

    return true;
}

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$uriPath    = parse_url($requestUri, PHP_URL_PATH);
$uriPath    = is_string($uriPath) ? rawurldecode($uriPath) : '/';

if ($uriPath === '') {
    $uriPath = '/';
}

// Rechazar intentos de path traversal.
if (str_contains($uriPath, '..')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Acceso prohibido.';

    return true;
}

// Bloquear acceso directo a carpetas internas (equivalente a .htaccess).
$blockedPrefixes = [
    '/config/',
    '/core/',
    '/controllers/',
    '/models/',
    '/views/',
    '/database/',
    '/bin/',
    '/tests/',
    '/vendor/',
];

foreach ($blockedPrefixes as $prefix) {
    if (str_starts_with($uriPath, $prefix)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Acceso prohibido.';

        return true;
    }
}

// Servir únicamente assets reales ubicados en public/.
if (str_starts_with($uriPath, '/public/')) {
    $publicFile = $projectRoot . str_replace('/', DIRECTORY_SEPARATOR, $uriPath);

    if (is_file($publicFile)) {
        return false;
    }
}

// Bloquear cualquier otro archivo real distinto de index.php
// (composer.json, composer.lock, phpunit.xml, README.md, .htaccess, etc.).
$target = $projectRoot . str_replace('/', DIRECTORY_SEPARATOR, $uriPath);

if ($uriPath !== '/' && $uriPath !== '/index.php' && is_file($target)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Acceso prohibido.';

    return true;
}

// Compatibilidad con App\Core\Router: traducir ruta bonita a $_GET['url'].
if ($uriPath !== '/' && $uriPath !== '/index.php') {
    $_GET['url'] = trim($uriPath, '/');
}

// Mantener un SCRIPT_NAME estable para que config.php calcule bien BASE_URL.
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $projectRoot . '/index.php';

require $projectRoot . '/index.php';

return true;
