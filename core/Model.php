<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Clase base para todos los modelos de la aplicación.
 *
 * Expone la conexión PDO compartida y el nombre de la tabla asociada.
 * Los métodos de consulta específicos se implementarán en cada modelo
 * durante las siguientes etapas del proyecto.
 */
abstract class Model
{
    protected PDO $db;

    /** Nombre de la tabla de MySQL asociada al modelo. */
    protected string $table = '';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getTable(): string
    {
        return $this->table;
    }
}
