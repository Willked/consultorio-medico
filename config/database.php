<?php
declare(strict_types=1);

/**
 * Configuración de la conexión a MySQL mediante PDO.
 *
 * Valores por defecto para un entorno XAMPP local (usuario root sin contraseña).
 * Cada valor puede sobrescribirse con variables de entorno: DB_HOST, DB_PORT,
 * DB_NAME, DB_USER y DB_PASS.
 */

return [
    'driver'    => 'mysql',
    'host'      => getenv('DB_HOST') ?: '127.0.0.1',
    'port'      => (int) (getenv('DB_PORT') ?: 3306),
    'database'  => getenv('DB_NAME') ?: 'consultorio_medico',
    'username'  => getenv('DB_USER') ?: 'root',
    'password'  => getenv('DB_PASS') ?: '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
