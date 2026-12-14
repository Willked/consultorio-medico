<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Modelo de citas médicas.
 *
 * Encapsula las operaciones sobre la tabla `citas` mediante consultas
 * preparadas (PDO) y las reglas de disponibilidad del médico.
 */
final class Cita extends Model
{
    public const ESTADO_PENDIENTE  = 'Pendiente';
    public const ESTADO_CONFIRMADA = 'Confirmada';
    public const ESTADO_ATENDIDA   = 'Atendida';
    public const ESTADO_CANCELADA  = 'Cancelada';

    public const ESTADOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_CONFIRMADA,
        self::ESTADO_ATENDIDA,
        self::ESTADO_CANCELADA,
    ];

    /**
     * Consulta base con los datos del paciente y del médico asociados.
     */
    private const SELECT_BASE = "SELECT
            c.id, c.paciente_id, c.medico_id, c.fecha, c.hora, c.motivo,
            c.estado, c.created_at, c.updated_at,
            p.documento AS paciente_documento,
            p.nombres   AS paciente_nombres,
            p.apellidos AS paciente_apellidos,
            p.telefono  AS paciente_telefono,
            m.documento AS medico_documento,
            m.nombres   AS medico_nombres,
            m.apellidos AS medico_apellidos,
            m.especialidad AS medico_especialidad,
            m.estado    AS medico_estado
        FROM citas c
        INNER JOIN pacientes p ON p.id = c.paciente_id
        INNER JOIN medicos m   ON m.id = c.medico_id";

    protected string $table = 'citas';

    /**
     * Lista todas las citas registradas junto con paciente y médico.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listar(): array
    {
        $sql = self::SELECT_BASE . ' ORDER BY c.fecha DESC, c.hora DESC';

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Busca una cita por su identificador (con datos de paciente y médico).
     *
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $sql  = self::SELECT_BASE . ' WHERE c.id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $cita = $stmt->fetch();

        return $cita === false ? null : $cita;
    }

    /**
     * Comprueba si el médico ya tiene una cita activa en la fecha y hora
     * indicadas. Las citas canceladas no bloquean la disponibilidad.
     *
     * @param int|null $excluirId Id de la cita actual al reprogramar.
     */
    public function existeConflicto(int $medicoId, string $fecha, string $hora, ?int $excluirId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}
                WHERE medico_id = :medico_id
                  AND fecha = :fecha
                  AND hora = :hora
                  AND estado <> :cancelada";

        $params = [
            ':medico_id' => $medicoId,
            ':fecha'     => $fecha,
            ':hora'      => $hora,
            ':cancelada' => self::ESTADO_CANCELADA,
        ];

        if ($excluirId !== null) {
            $sql .= ' AND id <> :excluir_id';
            $params[':excluir_id'] = $excluirId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Inserta una nueva cita. El estado inicial por defecto es Pendiente.
     *
     * @param array<string, string> $datos
     * @return int Id generado.
     */
    public function crear(array $datos): int
    {
        $sql = "INSERT INTO {$this->table}
                    (paciente_id, medico_id, fecha, hora, motivo, estado)
                VALUES
                    (:paciente_id, :medico_id, :fecha, :hora, :motivo, :estado)";

        $params           = $this->mapearParametros($datos);
        $params[':estado'] = $datos['estado'] ?? self::ESTADO_PENDIENTE;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Reprograma o actualiza los datos de una cita existente.
     * El estado no se modifica desde este método.
     *
     * @param array<string, string> $datos
     */
    public function actualizar(int $id, array $datos): bool
    {
        $sql = "UPDATE {$this->table} SET
                    paciente_id = :paciente_id,
                    medico_id   = :medico_id,
                    fecha       = :fecha,
                    hora        = :hora,
                    motivo      = :motivo
                WHERE id = :id";

        $params        = $this->mapearParametros($datos);
        $params[':id'] = $id;

        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Cambia únicamente el estado de una cita.
     */
    public function cambiarEstado(int $id, string $estado): bool
    {
        $sql  = "UPDATE {$this->table} SET estado = :estado WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':estado' => $estado, ':id' => $id]);
    }

    /**
     * Elimina una cita por su identificador.
     */
    public function eliminar(int $id): bool
    {
        $sql  = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Devuelve el total de citas registradas.
     */
    public function contar(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM {$this->table}");

        return (int) $stmt->fetchColumn();
    }

    /**
     * Cuenta las citas de un estado específico.
     */
    public function contarPorEstado(string $estado): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE estado = :estado");
        $stmt->execute([':estado' => $estado]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Cuenta las citas no canceladas programadas para una fecha (Y-m-d).
     */
    public function contarPorFecha(string $fecha): int
    {
        $sql  = "SELECT COUNT(*) FROM {$this->table} WHERE fecha = :fecha AND estado <> :cancelada";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':fecha' => $fecha, ':cancelada' => self::ESTADO_CANCELADA]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Lista las citas no canceladas programadas para una fecha (Y-m-d),
     * ordenadas por hora ascendente.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarHoy(string $fecha): array
    {
        $sql  = self::SELECT_BASE
            . ' WHERE c.fecha = :fecha AND c.estado <> :cancelada'
            . ' ORDER BY c.hora ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':fecha' => $fecha, ':cancelada' => self::ESTADO_CANCELADA]);

        return $stmt->fetchAll();
    }

    /**
     * Lista las próximas citas activas (Pendiente o Confirmada) con fecha
     * posterior a la indicada, ordenadas cronológicamente.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarProximas(string $fechaDesde, int $limite = 10): array
    {
        $limite = max(1, min(50, $limite));

        $sql = self::SELECT_BASE
            . ' WHERE c.fecha > :fecha_desde'
            . ' AND c.estado IN (:pendiente, :confirmada)'
            . ' ORDER BY c.fecha ASC, c.hora ASC'
            . ' LIMIT ' . $limite;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':fecha_desde' => $fechaDesde,
            ':pendiente'   => self::ESTADO_PENDIENTE,
            ':confirmada'  => self::ESTADO_CONFIRMADA,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Mapea los datos del formulario a los parámetros nombrados del SQL.
     *
     * @param array<string, string> $datos
     * @return array<string, int|string>
     */
    private function mapearParametros(array $datos): array
    {
        return [
            ':paciente_id' => (int) $datos['paciente_id'],
            ':medico_id'   => (int) $datos['medico_id'],
            ':fecha'       => $datos['fecha'],
            ':hora'        => $datos['hora'],
            ':motivo'      => $datos['motivo'],
        ];
    }
}
