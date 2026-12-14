<?php
declare(strict_types=1);

use App\Core\Database;

/**
 * Verificación de la conexión a MySQL desde la línea de comandos.
 *
 * Uso:
 *   C:\xampp\php\php.exe bin\check-db.php
 */

require_once __DIR__ . '/../core/bootstrap.php';

echo PHP_EOL;
echo '=========================================================' . PHP_EOL;
echo ' ' . APP_NAME . PHP_EOL;
echo ' Verificación de conexión a MySQL (PDO)' . PHP_EOL;
echo '=========================================================' . PHP_EOL;

$status = Database::status();

$rows = [
    'Driver'        => $status['driver'],
    'Servidor'      => $status['host'] . ':' . $status['port'],
    'Base de datos' => $status['database'],
    'Charset'       => $status['charset'],
    'Versión MySQL' => $status['server_version'] ?? '—',
    'Estado'        => $status['connected'] ? 'CONECTADO' : 'SIN CONEXIÓN',
];

foreach ($rows as $label => $value) {
    printf(" %-15s : %s%s", $label, $value, PHP_EOL);
}

if (!$status['connected']) {
    echo PHP_EOL . ' Error: ' . ($status['error'] ?? 'Error desconocido.') . PHP_EOL;
    echo ' Verifica que MySQL esté activo y que config/database.php sea correcto.' . PHP_EOL;
    echo PHP_EOL;
    exit(1);
}

echo PHP_EOL . ' Conexión establecida correctamente.' . PHP_EOL . PHP_EOL;
exit(0);
