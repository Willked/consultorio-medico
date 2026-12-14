<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use DateTimeImmutable;
use PDOException;

/**
 * Controlador del módulo de gestión de citas médicas.
 *
 * Rutas registradas en index.php:
 *   GET  /citas                 -> index()       Listado de citas
 *   GET  /citas/crear           -> crear()       Formulario de registro
 *   POST /citas/guardar         -> guardar()     Validar e insertar (estado inicial Pendiente)
 *   GET  /citas/ver/{id}        -> ver()         Detalle de la cita
 *   GET  /citas/editar/{id}     -> editar()      Formulario de reprogramación
 *   POST /citas/actualizar/{id} -> actualizar()  Validar y reprogramar
 *   POST /citas/cancelar/{id}   -> cancelar()    Cancelar cita
 *   POST /citas/estado/{id}     -> estado()      Cambiar el estado de la cita
 */
final class CitaController extends Controller
{
    private Cita $citas;
    private Paciente $pacientes;
    private Medico $medicos;

    public function __construct()
    {
        $this->citas     = new Cita();
        $this->pacientes = new Paciente();
        $this->medicos   = new Medico();
    }

    /**
     * GET /citas — Listado de citas registradas.
     */
    public function index(): void
    {
        $this->view('citas/index', [
            'pageTitle' => 'Citas',
            'citas'     => $this->citas->listar(),
            'total'     => $this->citas->contar(),
        ]);
    }

    /**
     * GET /citas/crear — Formulario de registro de citas.
     */
    public function crear(): void
    {
        $this->renderFormulario('citas/crear', $this->datosVacios(), [], null, null);
    }

    /**
     * POST /citas/guardar — Valida e inserta una nueva cita.
     * El estado inicial siempre es Pendiente.
     */
    public function guardar(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('citas/crear');
            return;
        }

        [$datos, $errores] = $this->validar($_POST, null, null);

        if ($errores !== []) {
            http_response_code(422);
            $this->renderFormulario('citas/crear', $datos, $errores, null, null);
            return;
        }

        $datos['estado'] = Cita::ESTADO_PENDIENTE;

        try {
            $id = $this->citas->crear($datos);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errores['paciente_id'] = 'No se pudo registrar la cita: el paciente o el médico no existe.';
                http_response_code(422);
                $this->renderFormulario('citas/crear', $datos, $errores, null, null);
                return;
            }

            throw $exception;
        }

        flash_set('success', 'Cita registrada correctamente con estado Pendiente.');
        $this->redirect('citas/ver/' . $id);
    }

    /**
     * GET /citas/ver/{id} — Detalle de una cita.
     */
    public function ver(int $id): void
    {
        $cita = $this->citas->buscarPorId($id);

        if ($cita === null) {
            $this->renderNoEncontrado();
            return;
        }

        $this->view('citas/ver', [
            'pageTitle' => 'Detalle de la cita',
            'cita'      => $cita,
            'estados'   => Cita::ESTADOS,
        ]);
    }

    /**
     * GET /citas/editar/{id} — Formulario de reprogramación.
     */
    public function editar(int $id): void
    {
        $cita = $this->citas->buscarPorId($id);

        if ($cita === null) {
            $this->renderNoEncontrado();
            return;
        }

        $fechaHoraOriginal = $this->fechaHoraDesdeFila($cita);

        $datos = array_merge($this->datosVacios(), [
            'paciente_id' => (string) $cita['paciente_id'],
            'medico_id'   => (string) $cita['medico_id'],
            'fecha'       => (string) $cita['fecha'],
            'hora'        => substr((string) $cita['hora'], 0, 5),
            'motivo'      => (string) $cita['motivo'],
        ]);

        $this->renderFormulario('citas/editar', $datos, [], $id, $fechaHoraOriginal);
    }

    /**
     * POST /citas/actualizar/{id} — Valida y reprograma una cita.
     */
    public function actualizar(int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('citas/editar/' . $id);
            return;
        }

        $cita = $this->citas->buscarPorId($id);

        if ($cita === null) {
            $this->renderNoEncontrado();
            return;
        }

        $fechaHoraOriginal = $this->fechaHoraDesdeFila($cita);

        [$datos, $errores] = $this->validar($_POST, $id, $fechaHoraOriginal);

        if ($errores !== []) {
            http_response_code(422);
            $this->renderFormulario('citas/editar', $datos, $errores, $id, $fechaHoraOriginal);
            return;
        }

        try {
            $this->citas->actualizar($id, $datos);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errores['paciente_id'] = 'No se pudo actualizar la cita: el paciente o el médico no existe.';
                http_response_code(422);
                $this->renderFormulario('citas/editar', $datos, $errores, $id, $fechaHoraOriginal);
                return;
            }

            throw $exception;
        }

        flash_set('success', 'Cita actualizada correctamente.');
        $this->redirect('citas/ver/' . $id);
    }

    /**
     * POST /citas/cancelar/{id} — Cancela una cita y libera el horario.
     */
    public function cancelar(int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('citas/ver/' . $id);
            return;
        }

        $cita = $this->citas->buscarPorId($id);

        if ($cita === null) {
            $this->renderNoEncontrado();
            return;
        }

        if ((string) $cita['estado'] === Cita::ESTADO_CANCELADA) {
            flash_set('info', 'La cita ya se encuentra cancelada.');
            $this->redirect('citas/ver/' . $id);
            return;
        }

        $this->citas->cambiarEstado($id, Cita::ESTADO_CANCELADA);

        flash_set('success', 'Cita cancelada correctamente. El horario quedó disponible.');
        $this->redirect('citas/ver/' . $id);
    }

    /**
     * POST /citas/estado/{id} — Cambia el estado de una cita.
     */
    public function estado(int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('citas/ver/' . $id);
            return;
        }

        $cita = $this->citas->buscarPorId($id);

        if ($cita === null) {
            $this->renderNoEncontrado();
            return;
        }

        $nuevoEstado = trim((string) ($_POST['estado'] ?? ''));

        if (!in_array($nuevoEstado, Cita::ESTADOS, true)) {
            flash_set('danger', 'Selecciona un estado válido.');
            $this->redirect('citas/ver/' . $id);
            return;
        }

        if ($nuevoEstado === (string) $cita['estado']) {
            flash_set('info', 'La cita ya se encuentra en estado ' . $nuevoEstado . '.');
            $this->redirect('citas/ver/' . $id);
            return;
        }

        // Al reactivar una cita cancelada se vuelve a validar la disponibilidad
        // del médico, ya que las citas canceladas no bloquean su horario.
        if ((string) $cita['estado'] === Cita::ESTADO_CANCELADA && $nuevoEstado !== Cita::ESTADO_CANCELADA) {
            $medico = $this->medicos->buscarPorId((int) $cita['medico_id']);

            if ($medico === null || (string) $medico['estado'] !== Medico::ESTADO_ACTIVO) {
                flash_set('danger', 'No se puede reactivar la cita: el médico está inactivo.');
                $this->redirect('citas/ver/' . $id);
                return;
            }

            $conflicto = $this->citas->existeConflicto(
                (int) $cita['medico_id'],
                (string) $cita['fecha'],
                substr((string) $cita['hora'], 0, 5),
                $id
            );

            if ($conflicto) {
                flash_set('danger', 'No se puede reactivar la cita: el horario ya está ocupado por otra cita activa.');
                $this->redirect('citas/ver/' . $id);
                return;
            }
        }

        $this->citas->cambiarEstado($id, $nuevoEstado);

        flash_set('success', 'Estado de la cita actualizado a ' . $nuevoEstado . '.');
        $this->redirect('citas/ver/' . $id);
    }

    /**
     * Renderiza una vista de formulario con sus datos de apoyo.
     *
     * @param array<string, string> $datos
     * @param array<string, string> $errores
     */
    private function renderFormulario(
        string $vista,
        array $datos,
        array $errores,
        ?int $id,
        ?string $fechaHoraOriginal
    ): void {
        $medicos = $this->medicos->listarActivos();

        // Si la cita actual pertenece a un médico que pasó a inactivo, se
        // incluye en la lista para mostrar el valor guardado; la validación
        // impedirá guardar con él.
        $medicoId = $this->aEnteroPositivo($datos['medico_id'] ?? '');

        if ($medicoId !== null) {
            $idsActivos = array_map('intval', array_column($medicos, 'id'));

            if (!in_array($medicoId, $idsActivos, true)) {
                $medicoActual = $this->medicos->buscarPorId($medicoId);

                if ($medicoActual !== null) {
                    array_unshift($medicos, $medicoActual);
                }
            }
        }

        $this->view($vista, [
            'pageTitle'         => $id === null ? 'Registrar cita' : 'Reprogramar cita',
            'datos'             => $datos,
            'errores'           => $errores,
            'citaId'            => $id,
            'pacientes'         => $this->pacientes->listar(),
            'medicos'           => $medicos,
            'fechaMinima'       => $id === null ? date('Y-m-d') : null,
            'fechaHoraOriginal' => $fechaHoraOriginal,
        ]);
    }

    /**
     * Valida los datos del formulario aplicando las reglas de negocio.
     *
     * @param array<string, mixed> $entrada
     * @param int|null             $excluirId        Id de la cita al reprogramar.
     * @param string|null          $fechaHoraOriginal Fecha/hora actual de la cita (Y-m-d H:i).
     * @return array{0: array<string, string>, 1: array<string, string>} [datos, errores]
     */
    private function validar(array $entrada, ?int $excluirId = null, ?string $fechaHoraOriginal = null): array
    {
        $datos   = $this->normalizar($entrada);
        $errores = [];

        // Paciente existente
        $pacienteId = $this->aEnteroPositivo($datos['paciente_id']);

        if ($pacienteId === null) {
            $errores['paciente_id'] = 'Selecciona el paciente.';
        } elseif ($this->pacientes->buscarPorId($pacienteId) === null) {
            $errores['paciente_id'] = 'El paciente seleccionado no existe.';
        }

        // Médico existente y activo
        $medicoId = $this->aEnteroPositivo($datos['medico_id']);
        $medico   = null;

        if ($medicoId === null) {
            $errores['medico_id'] = 'Selecciona el médico.';
        } else {
            $medico = $this->medicos->buscarPorId($medicoId);

            if ($medico === null) {
                $errores['medico_id'] = 'El médico seleccionado no existe.';
            } elseif ((string) $medico['estado'] !== Medico::ESTADO_ACTIVO) {
                $errores['medico_id'] = 'No se pueden asignar citas a médicos inactivos.';
            }
        }

        // Fecha y hora
        $fecha = $datos['fecha'];
        $hora  = $datos['hora'];

        if ($fecha === '') {
            $errores['fecha'] = 'La fecha es obligatoria.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $errores['fecha'] = 'La fecha no tiene un formato válido.';
        }

        if ($hora === '') {
            $errores['hora'] = 'La hora es obligatoria.';
        } elseif (!preg_match('/^\d{2}:\d{2}$/', $hora)) {
            $errores['hora'] = 'La hora no tiene un formato válido.';
        }

        $fechaHora = null;

        if (!isset($errores['fecha']) && !isset($errores['hora'])) {
            $fechaHora = DateTimeImmutable::createFromFormat('Y-m-d H:i', $fecha . ' ' . $hora);

            if ($fechaHora === false || $fechaHora->format('Y-m-d H:i') !== $fecha . ' ' . $hora) {
                $errores['fecha'] = 'La fecha u hora no es válida.';
                $fechaHora        = null;
            } else {
                $ahora = new DateTimeImmutable('now');

                if ($fechaHoraOriginal === null) {
                    // Creación: no se permiten fechas pasadas.
                    if ($fechaHora < $ahora) {
                        $errores['hora'] = 'No se puede registrar una cita en una fecha u hora pasada.';
                    }
                } elseif (
                    $fechaHora->format('Y-m-d H:i') !== $fechaHoraOriginal
                    && $fechaHora < $ahora
                ) {
                    // Reprogramación: la nueva fecha/hora debe ser futura; se
                    // permite conservar el horario original de una cita pasada.
                    $errores['hora'] = 'No se puede reprogramar la cita a una fecha u hora pasada.';
                }
            }
        }

        // Motivo de la consulta
        if ($datos['motivo'] === '') {
            $errores['motivo'] = 'El motivo de la consulta es obligatorio.';
        } elseif (mb_strlen($datos['motivo']) < 3 || mb_strlen($datos['motivo']) > 500) {
            $errores['motivo'] = 'El motivo debe tener entre 3 y 500 caracteres.';
        }

        // Disponibilidad del médico: sin citas simultáneas activas.
        if (
            $medico !== null
            && (string) $medico['estado'] === Medico::ESTADO_ACTIVO
            && $fechaHora !== null
            && !isset($errores['fecha'])
            && !isset($errores['hora'])
            && $this->citas->existeConflicto((int) $medicoId, $fecha, $hora, $excluirId)
        ) {
            $errores['hora'] = 'El médico ya tiene una cita activa en esa fecha y hora.';
        }

        return [$datos, $errores];
    }

    /**
     * Normaliza la entrada del formulario.
     *
     * @param array<string, mixed> $entrada
     * @return array<string, string>
     */
    private function normalizar(array $entrada): array
    {
        return [
            'paciente_id' => trim((string) ($entrada['paciente_id'] ?? '')),
            'medico_id'   => trim((string) ($entrada['medico_id'] ?? '')),
            'fecha'       => trim((string) ($entrada['fecha'] ?? '')),
            'hora'        => trim((string) ($entrada['hora'] ?? '')),
            'motivo'      => trim((string) ($entrada['motivo'] ?? '')),
        ];
    }

    /**
     * Valores iniciales para el formulario de registro.
     *
     * @return array<string, string>
     */
    private function datosVacios(): array
    {
        return [
            'paciente_id' => '',
            'medico_id'   => '',
            'fecha'       => '',
            'hora'        => '',
            'motivo'      => '',
        ];
    }

    /**
     * Extrae la fecha/hora de una fila de la base como "Y-m-d H:i".
     *
     * @param array<string, mixed> $cita
     */
    private function fechaHoraDesdeFila(array $cita): string
    {
        return (string) $cita['fecha'] . ' ' . substr((string) $cita['hora'], 0, 5);
    }

    /**
     * Convierte un valor de formulario en entero positivo o null si es inválido.
     */
    private function aEnteroPositivo(string $valor): ?int
    {
        if ($valor === '' || !ctype_digit($valor) || (int) $valor <= 0) {
            return null;
        }

        return (int) $valor;
    }

    /**
     * Respuesta 404 cuando la cita no existe.
     */
    private function renderNoEncontrado(): void
    {
        http_response_code(404);

        $this->view('errors/404', [
            'pageTitle' => 'Cita no encontrada',
            'mensaje'   => 'La cita solicitada no existe o fue eliminada.',
        ]);
    }
}
