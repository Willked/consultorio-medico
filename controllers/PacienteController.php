<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Paciente;
use DateTimeImmutable;
use PDOException;

/**
 * Controlador del módulo de gestión de pacientes (CRUD).
 *
 * Rutas resueltas por convención del Router:
 *   GET  /pacientes                 -> index()       Listado y búsqueda (?q=)
 *   GET  /pacientes/crear           -> crear()       Formulario de registro
 *   POST /pacientes/guardar         -> guardar()     Validar e insertar
 *   GET  /pacientes/ver/{id}        -> ver()         Detalle del paciente
 *   GET  /pacientes/editar/{id}     -> editar()      Formulario de edición
 *   POST /pacientes/actualizar/{id} -> actualizar()  Validar y actualizar
 *   POST /pacientes/eliminar/{id}   -> eliminar()    Eliminar paciente
 */
final class PacienteController extends Controller
{
    private const TIPOS_DOCUMENTO = [
        'CC' => 'Cédula de ciudadanía',
        'CE' => 'Cédula de extranjería',
        'TI' => 'Tarjeta de identidad',
        'PP' => 'Pasaporte',
        'RC' => 'Registro civil',
    ];

    private const GENEROS = ['Masculino', 'Femenino', 'Otro'];

    private Paciente $model;

    public function __construct()
    {
        $this->model = new Paciente();
    }

    /**
     * GET /pacientes — Listado con búsqueda opcional.
     */
    public function index(): void
    {
        $busqueda = trim((string) ($_GET['q'] ?? ''));

        $this->view('pacientes/index', [
            'pageTitle' => 'Pacientes',
            'pacientes' => $this->model->listar($busqueda !== '' ? $busqueda : null),
            'busqueda'  => $busqueda,
            'total'     => $this->model->contar(),
        ]);
    }

    /**
     * GET /pacientes/crear — Formulario de registro.
     */
    public function crear(): void
    {
        $this->renderFormulario('pacientes/crear', $this->datosVacios(), [], null);
    }

    /**
     * POST /pacientes/guardar — Valida e inserta un nuevo paciente.
     */
    public function guardar(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('pacientes/crear');
            return;
        }

        [$datos, $errores] = $this->validar($_POST, null);

        if ($errores !== []) {
            http_response_code(422);
            $this->renderFormulario('pacientes/crear', $datos, $errores, null);
            return;
        }

        try {
            $id = $this->model->crear($datos);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errores['documento'] = 'Ya existe un paciente registrado con este documento.';
                http_response_code(422);
                $this->renderFormulario('pacientes/crear', $datos, $errores, null);
                return;
            }

            throw $exception;
        }

        flash_set('success', 'Paciente registrado correctamente.');
        $this->redirect('pacientes/ver/' . $id);
    }

    /**
     * GET /pacientes/ver/{id} — Detalle de un paciente.
     */
    public function ver(int $id): void
    {
        $paciente = $this->model->buscarPorId($id);

        if ($paciente === null) {
            $this->renderNoEncontrado();
            return;
        }

        $this->view('pacientes/ver', [
            'pageTitle' => 'Detalle del paciente',
            'paciente'  => $paciente,
        ]);
    }

    /**
     * GET /pacientes/editar/{id} — Formulario de edición.
     */
    public function editar(int $id): void
    {
        $paciente = $this->model->buscarPorId($id);

        if ($paciente === null) {
            $this->renderNoEncontrado();
            return;
        }

        $this->renderFormulario(
            'pacientes/editar',
            array_merge($this->datosVacios(), $paciente),
            [],
            $id
        );
    }

    /**
     * POST /pacientes/actualizar/{id} — Valida y actualiza un paciente.
     */
    public function actualizar(int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('pacientes/editar/' . $id);
            return;
        }

        $paciente = $this->model->buscarPorId($id);

        if ($paciente === null) {
            $this->renderNoEncontrado();
            return;
        }

        [$datos, $errores] = $this->validar($_POST, $id);

        if ($errores !== []) {
            http_response_code(422);
            $this->renderFormulario('pacientes/editar', $datos, $errores, $id);
            return;
        }

        try {
            $this->model->actualizar($id, $datos);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errores['documento'] = 'Ya existe un paciente registrado con este documento.';
                http_response_code(422);
                $this->renderFormulario('pacientes/editar', $datos, $errores, $id);
                return;
            }

            throw $exception;
        }

        flash_set('success', 'Paciente actualizado correctamente.');
        $this->redirect('pacientes/ver/' . $id);
    }

    /**
     * POST /pacientes/eliminar/{id} — Elimina un paciente.
     */
    public function eliminar(int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('pacientes');
            return;
        }

        $paciente = $this->model->buscarPorId($id);

        if ($paciente === null) {
            $this->renderNoEncontrado();
            return;
        }

        $this->model->eliminar($id);

        flash_set('success', 'Paciente eliminado correctamente.');
        $this->redirect('pacientes');
    }

    /**
     * Renderiza una vista de formulario con sus datos de apoyo.
     *
     * @param array<string, string> $datos
     * @param array<string, string> $errores
     */
    private function renderFormulario(string $vista, array $datos, array $errores, ?int $id): void
    {
        $this->view($vista, [
            'pageTitle'      => $id === null ? 'Registrar paciente' : 'Editar paciente',
            'datos'          => $datos,
            'errores'        => $errores,
            'pacienteId'     => $id,
            'tiposDocumento' => self::TIPOS_DOCUMENTO,
            'generos'        => self::GENEROS,
        ]);
    }

    /**
     * Normaliza y valida la entrada del formulario.
     *
     * @param array<string, mixed> $entrada
     * @param int|null             $excluirId Id a excluir en la validación de duplicados.
     * @return array{0: array<string, string>, 1: array<string, string>} [datos, errores]
     */
    private function validar(array $entrada, ?int $excluirId = null): array
    {
        $datos   = $this->normalizar($entrada);
        $errores = [];

        if (!array_key_exists($datos['tipo_documento'], self::TIPOS_DOCUMENTO)) {
            $errores['tipo_documento'] = 'Selecciona un tipo de documento válido.';
        }

        if ($datos['documento'] === '') {
            $errores['documento'] = 'El número de documento es obligatorio.';
        } elseif (!preg_match('/^[0-9A-Za-z\-]{4,20}$/', $datos['documento'])) {
            $errores['documento'] = 'El documento debe tener entre 4 y 20 caracteres (números, letras o guion).';
        } elseif ($this->model->existeDocumento($datos['documento'], $excluirId)) {
            $errores['documento'] = 'Ya existe un paciente registrado con este documento.';
        }

        if ($datos['nombres'] === '') {
            $errores['nombres'] = 'Los nombres son obligatorios.';
        } elseif (mb_strlen($datos['nombres']) < 2 || mb_strlen($datos['nombres']) > 100) {
            $errores['nombres'] = 'Los nombres deben tener entre 2 y 100 caracteres.';
        }

        if ($datos['apellidos'] === '') {
            $errores['apellidos'] = 'Los apellidos son obligatorios.';
        } elseif (mb_strlen($datos['apellidos']) < 2 || mb_strlen($datos['apellidos']) > 100) {
            $errores['apellidos'] = 'Los apellidos deben tener entre 2 y 100 caracteres.';
        }

        if ($datos['fecha_nacimiento'] === '') {
            $errores['fecha_nacimiento'] = 'La fecha de nacimiento es obligatoria.';
        } else {
            $fecha = DateTimeImmutable::createFromFormat('Y-m-d', $datos['fecha_nacimiento']);
            $hoy   = new DateTimeImmutable('today');

            if ($fecha === false || $fecha->format('Y-m-d') !== $datos['fecha_nacimiento']) {
                $errores['fecha_nacimiento'] = 'La fecha de nacimiento no es válida.';
            } elseif ($fecha > $hoy) {
                $errores['fecha_nacimiento'] = 'La fecha de nacimiento no puede ser futura.';
            } elseif ($fecha < $hoy->modify('-120 years')) {
                $errores['fecha_nacimiento'] = 'La fecha de nacimiento no es válida.';
            }
        }

        if (!in_array($datos['genero'], self::GENEROS, true)) {
            $errores['genero'] = 'Selecciona un género válido.';
        }

        if ($datos['telefono'] === '') {
            $errores['telefono'] = 'El teléfono es obligatorio.';
        } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $datos['telefono'])) {
            $errores['telefono'] = 'El teléfono debe tener entre 7 y 20 caracteres válidos.';
        }

        if ($datos['email'] !== '' && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = 'El correo electrónico no tiene un formato válido.';
        }

        if (mb_strlen($datos['direccion']) > 150) {
            $errores['direccion'] = 'La dirección no puede superar los 150 caracteres.';
        }

        if (mb_strlen($datos['alergias']) > 1000) {
            $errores['alergias'] = 'Las alergias no pueden superar los 1000 caracteres.';
        }

        return [$datos, $errores];
    }

    /**
     * Normaliza la entrada del formulario (recorta espacios y aplica valores por defecto).
     *
     * @param array<string, mixed> $entrada
     * @return array<string, string>
     */
    private function normalizar(array $entrada): array
    {
        return [
            'tipo_documento'   => trim((string) ($entrada['tipo_documento'] ?? '')),
            'documento'        => trim((string) ($entrada['documento'] ?? '')),
            'nombres'          => trim((string) ($entrada['nombres'] ?? '')),
            'apellidos'        => trim((string) ($entrada['apellidos'] ?? '')),
            'fecha_nacimiento' => trim((string) ($entrada['fecha_nacimiento'] ?? '')),
            'genero'           => trim((string) ($entrada['genero'] ?? '')),
            'telefono'         => trim((string) ($entrada['telefono'] ?? '')),
            'email'            => trim((string) ($entrada['email'] ?? '')),
            'direccion'        => trim((string) ($entrada['direccion'] ?? '')),
            'alergias'         => trim((string) ($entrada['alergias'] ?? '')),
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
            'tipo_documento'   => 'CC',
            'documento'        => '',
            'nombres'          => '',
            'apellidos'        => '',
            'fecha_nacimiento' => '',
            'genero'           => '',
            'telefono'         => '',
            'email'            => '',
            'direccion'        => '',
            'alergias'         => '',
        ];
    }

    /**
     * Respuesta 404 cuando el paciente no existe.
     */
    private function renderNoEncontrado(): void
    {
        http_response_code(404);

        $this->view('errors/404', [
            'pageTitle' => 'Paciente no encontrado',
            'mensaje'   => 'El paciente solicitado no existe o fue eliminado.',
        ]);
    }
}
