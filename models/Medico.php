<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Modelo de médicos.
 *
 * Encapsula las operaciones sobre la tabla `medicos` utilizando
 * consultas preparadas con parámetros vinculados (PDO) para prevenir
 * inyección SQL.
 */
final class Medico extends Model
{
    public const ESTADO_ACTIVO   = 'Activo';
    public const ESTADO_INACTIVO = 'Inactivo';
    public const ESTADOS         = [self::ESTADO_ACTIVO, self::ESTADO_INACTIVO];

    protected string $table = 'medicos';

    /**
     * Lista todos los médicos o filtra por un término de búsqueda
     * (documento, nombres, apellidos o especialidad).
     *
     * @param string|null $busqueda Texto a buscar.
     * @return array<int, array<string, mixed>>
     */
    public function listar(?string $busqueda = null): array
    {
        $sql    = "SELECT * FROM {$this->table}";
        $params = [];

        if ($busqueda !== null && trim($busqueda) !== '') {
            // PDO con preparaciones nativas exige un marcador único por
            // cada aparición del parámetro en la consulta.
            $sql .= ' WHERE documento LIKE :busqueda_documento'
                . ' OR nombres LIKE :busqueda_nombres'
                . ' OR apellidos LIKE :busqueda_apellidos'
                . ' OR especialidad LIKE :busqueda_especialidad';

            $like = '%' . trim($busqueda) . '%';

            $params = [
                ':busqueda_documento'    => $like,
                ':busqueda_nombres'      => $like,
                ':busqueda_apellidos'    => $like,
                ':busqueda_especialidad' => $like,
            ];
        }

        $sql .= ' ORDER BY apellidos ASC, nombres ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Lista únicamente los médicos con estado activo.
     * Pensado para el futuro módulo de citas (asignación de médico).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarActivos(): array
    {
        $sql  = "SELECT * FROM {$this->table} WHERE estado = :estado ORDER BY apellidos ASC, nombres ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':estado' => self::ESTADO_ACTIVO]);

        return $stmt->fetchAll();
    }

    /**
     * Busca un médico por su identificador.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $sql  = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $medico = $stmt->fetch();

        return $medico === false ? null : $medico;
    }

    /**
     * Comprueba si un documento ya está registrado.
     *
     * @param string   $documento Documento a verificar.
     * @param int|null $excluirId Id del médico que se está editando (se excluye de la búsqueda).
     */
    public function existeDocumento(string $documento, ?int $excluirId = null): bool
    {
        $sql    = "SELECT COUNT(*) FROM {$this->table} WHERE documento = :documento";
        $params = [':documento' => $documento];

        if ($excluirId !== null) {
            $sql .= ' AND id <> :excluir_id';
            $params[':excluir_id'] = $excluirId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Inserta un nuevo médico.
     *
     * @param array<string, string> $datos
     * @return int Id generado.
     */
    public function crear(array $datos): int
    {
        $sql = "INSERT INTO {$this->table}
                    (documento, nombres, apellidos, especialidad, telefono,
                     email, direccion, estado)
                VALUES
                    (:documento, :nombres, :apellidos, :especialidad, :telefono,
                     :email, :direccion, :estado)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->mapearParametros($datos));

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza los datos de un médico existente.
     *
     * @param array<string, string> $datos
     */
    public function actualizar(int $id, array $datos): bool
    {
        $sql = "UPDATE {$this->table} SET
                    documento    = :documento,
                    nombres      = :nombres,
                    apellidos    = :apellidos,
                    especialidad = :especialidad,
                    telefono     = :telefono,
                    email        = :email,
                    direccion    = :direccion,
                    estado       = :estado
                WHERE id = :id";

        $params        = $this->mapearParametros($datos);
        $params[':id'] = $id;

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Elimina un médico por su identificador.
     */
    public function eliminar(int $id): bool
    {
        $sql  = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Devuelve el total de médicos registrados.
     */
    public function contar(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table}");

        return (int) $stmt->fetchColumn();
    }

    /**
     * Devuelve el total de médicos con estado activo.
     */
    public function contarActivos(): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE estado = :estado");
        $stmt->execute([':estado' => self::ESTADO_ACTIVO]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Mapea los datos del formulario a los parámetros nombrados del SQL.
     *
     * @param array<string, string> $datos
     * @return array<string, string|null>
     */
    private function mapearParametros(array $datos): array
    {
        return [
            ':documento'    => $datos['documento'],
            ':nombres'      => $datos['nombres'],
            ':apellidos'    => $datos['apellidos'],
            ':especialidad' => $datos['especialidad'],
            ':telefono'     => $datos['telefono'],
            ':email'        => $datos['email'],
            ':direccion'    => ($datos['direccion'] ?? '') !== '' ? $datos['direccion'] : null,
            ':estado'       => $datos['estado'],
        ];
    }
}
