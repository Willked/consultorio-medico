<?php
declare(strict_types=1);

/**
 * Bootstrap de la aplicación.
 * Carga la configuración, las funciones auxiliares y el autoloader.
 */

// 1. Configuración global
require_once __DIR__ . '/../config/config.php';

// 2. Funciones auxiliares
require_once __DIR__ . '/helpers.php';

// 3. Sesión (necesaria para los mensajes flash)
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_start();
}

// 4. Autoloader PSR-4 simplificado (sin dependencia de Composer)
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\Config\\'      => BASE_PATH . '/config/',
        'App\\Core\\'        => BASE_PATH . '/core/',
        'App\\Controllers\\' => BASE_PATH . '/controllers/',
        'App\\Models\\'      => BASE_PATH . '/models/',
    ];

    foreach ($prefixes as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $relative = substr($class, strlen($prefix));
        $file     = $directory . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require_once $file;
        }

        return;
    }
});
