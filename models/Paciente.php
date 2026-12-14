<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Modelo de pacientes.
 *
 * Encapsula las operaciones sobre la tabla `pacientes` utilizando
 * consultas preparadas con parámetros vinculados (PDO) para prevenir
 * inyección SQL.
 */
final class Paciente extends Model
{
    protected string $table = 'pacientes';

    /**
     * Lista todos los pacientes o filtra por un término de búsqueda.
     *
     * @param string|null $busqueda Texto a buscar en documento, nombres,
     *                              apellidos o teléfono.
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
                . ' OR telefono LIKE :busqueda_telefono';

            $like = '%' . trim($busqueda) . '%';

            $params = [
                ':busqueda_documento' => $like,
                ':busqueda_nombres'   => $like,
                ':busqueda_apellidos' => $like,
                ':busqueda_telefono'  => $like,
            ];
        }

        $sql .= ' ORDER BY apellidos ASC, nombres ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Busca un paciente por su identificador.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $sql  = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $paciente = $stmt->fetch();

        return $paciente === false ? null : $paciente;
    }

    /**
     * Comprueba si un documento ya está registrado.
     *
     * @param string   $documento  Documento a verificar.
     * @param int|null $excluirId  Id del paciente que se está editando (se excluye de la búsqueda).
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
     * Inserta un nuevo paciente.
     *
     * @param array<string, string> $datos
     * @return int Id generado.
     */
    public function crear(array $datos): int
    {
        $sql = "INSERT INTO {$this->table}
                    (tipo_documento, documento, nombres, apellidos, fecha_nacimiento,
                     genero, telefono, email, direccion, alergias)
                VALUES
                    (:tipo_documento, :documento, :nombres, :apellidos, :fecha_nacimiento,
                     :genero, :telefono, :email, :direccion, :alergias)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->mapearParametros($datos));

        return (int) $this->db->lastInsertId();
    }

    /**
     * Actualiza los datos de un paciente existente.
     *
     * @param array<string, string> $datos
     */
    public function actualizar(int $id, array $datos): bool
    {
        $sql = "UPDATE {$this->table} SET
                    tipo_documento   = :tipo_documento,
                    documento        = :documento,
                    nombres          = :nombres,
                    apellidos        = :apellidos,
                    fecha_nacimiento = :fecha_nacimiento,
                    genero           = :genero,
                    telefono         = :telefono,
                    email            = :email,
                    direccion        = :direccion,
                    alergias         = :alergias
                WHERE id = :id";

        $params         = $this->mapearParametros($datos);
        $params[':id']  = $id;

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Elimina un paciente por su identificador.
     */
    public function eliminar(int $id): bool
    {
        $sql  = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Devuelve el total de pacientes registrados.
     */
    public function contar(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table}");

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
            ':tipo_documento'   => $datos['tipo_documento'],
            ':documento'        => $datos['documento'],
            ':nombres'          => $datos['nombres'],
            ':apellidos'        => $datos['apellidos'],
            ':fecha_nacimiento' => $datos['fecha_nacimiento'],
            ':genero'           => $datos['genero'],
            ':telefono'         => $datos['telefono'],
            ':email'            => ($datos['email'] ?? '') !== '' ? $datos['email'] : null,
            ':direccion'        => ($datos['direccion'] ?? '') !== '' ? $datos['direccion'] : null,
            ':alergias'         => ($datos['alergias'] ?? '') !== '' ? $datos['alergias'] : null,
        ];
    }
}
