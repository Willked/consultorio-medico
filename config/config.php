<?php
declare(strict_types=1);

/**
 * Configuración general de la aplicación.
 * Sistema de Gestión de Citas Médicas.
 */

// --------------------------------------------------------------------------
// Identidad de la aplicación
// --------------------------------------------------------------------------
define('APP_NAME', 'Sistema de Gestión de Citas Médicas');
define('APP_VERSION', '1.0.0');

// Entorno de ejecución: 'development' | 'production'
define('APP_ENV', 'development');
define('APP_DEBUG', APP_ENV === 'development');

// --------------------------------------------------------------------------
// Rutas base
// --------------------------------------------------------------------------
// Raíz del proyecto (carpeta que contiene config/, core/, controllers/, etc.)
define('BASE_PATH', dirname(__DIR__));

// URL base calculada automáticamente (funciona en XAMPP con o sin subcarpeta)
$scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
// Normaliza también el separador que dirname() puede devolver en Windows
// cuando la aplicación se sirve desde la raíz del servidor web.
$baseDir = rtrim(str_replace('\\', '/', dirname($script)), '/');

define('BASE_URL', $scheme . '://' . $host . $baseDir);
define('ASSETS_URL', BASE_URL . '/public');

// --------------------------------------------------------------------------
// Zona horaria y manejo de errores
// --------------------------------------------------------------------------
date_default_timezone_set('America/Bogota');

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
