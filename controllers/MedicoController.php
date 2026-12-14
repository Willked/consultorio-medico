<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Medico;
use PDOException;

/**
 * Controlador del módulo de gestión de médicos (CRUD).
 *
 * Rutas registradas en index.php:
 *   GET  /medicos                 -> index()       Listado y búsqueda (?q=)
 *   GET  /medicos/crear           -> crear()       Formulario de registro
 *   POST /medicos/guardar         -> guardar()     Validar e insertar
 *   GET  /medicos/ver/{id}        -> ver()         Ficha del médico
 *   GET  /medicos/editar/{id}     -> editar()      Formulario de edición
 *   POST /medicos/actualizar/{id} -> actualizar()  Validar y actualizar
 *   POST /medicos/eliminar/{id}   -> eliminar()    Eliminar médico
 */
final class MedicoController extends Controller
{
    private const ESPECIALIDADES_SUGERIDAS = [
        'Medicina general',
        'Medicina interna',
        'Pediatría',
        'Cardiología',
        'Dermatología',
        'Ginecología y obstetricia',
        'Neurología',
        'Oftalmología',
        'Ortopedia y traumatología',
        'Otorrinolaringología',
        'Psiquiatría',
        'Urología',
    ];

    private Medico $model;

    public function __construct()
    {
        $this->model = new Medico();
    }

    /**
     * GET /medicos — Listado con búsqueda opcional.
     */
    public function index(): void
    {
        $busqueda = trim((string) ($_GET['q'] ?? ''));

        $this->view('medicos/index', [
            'pageTitle' => 'Médicos',
            'medicos'   => $this->model->listar($busqueda !== '' ? $busqueda : null),
            'busqueda'  => $busqueda,
            'total'     => $this->model->contar(),
        ]);
    }

    /**
     * GET /medicos/crear — Formulario de registro.
     */
    public function crear(): void
    {
        $this->renderFormulario('medicos/crear', $this->datosVacios(), [], null);
    }

    /**
     * POST /medicos/guardar — Valida e inserta un nuevo médico.
     */
    public function guardar(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('medicos/crear');
            return;
        }

        [$datos, $errores] = $this->validar($_POST, null);

        if ($errores !== []) {
            http_response_code(422);
            $this->renderFormulario('medicos/crear', $datos, $errores, null);
            return;
        }

        try {
            $id = $this->model->crear($datos);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errores['documento'] = 'Ya existe un médico registrado con este documento.';
                http_response_code(422);
                $this->renderFormulario('medicos/crear', $datos, $errores, null);
                return;
            }

            throw $exception;
        }

        flash_set('success', 'Médico registrado correctamente.');
        $this->redirect('medicos/ver/' . $id);
    }

    /**
     * GET /medicos/ver/{id} — Ficha de un médico.
     */
    public function ver(int $id): void
    {
        $medico = $this->model->buscarPorId($id);

        if ($medico === null) {
            $this->renderNoEncontrado();
            return;
        }

        $this->view('medicos/ver', [
            'pageTitle' => 'Ficha del médico',
            'medico'    => $medico,
        ]);
    }

    /**
     * GET /medicos/editar/{id} — Formulario de edición.
     */
    public function editar(int $id): void
    {
        $medico = $this->model->buscarPorId($id);

        if ($medico === null) {
            $this->renderNoEncontrado();
            return;
        }

        $this->renderFormulario(
            'medicos/editar',
            array_merge($this->datosVacios(), $medico),
            [],
            $id
        );
    }

    /**
     * POST /medicos/actualizar/{id} — Valida y actualiza un médico.
     */
    public function actualizar(int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('medicos/editar/' . $id);
            return;
        }

        $medico = $this->model->buscarPorId($id);

        if ($medico === null) {
            $this->renderNoEncontrado();
            return;
        }

        [$datos, $errores] = $this->validar($_POST, $id);

        if ($errores !== []) {
            http_response_code(422);
            $this->renderFormulario('medicos/editar', $datos, $errores, $id);
            return;
        }

        try {
            $this->model->actualizar($id, $datos);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errores['documento'] = 'Ya existe un médico registrado con este documento.';
                http_response_code(422);
                $this->renderFormulario('medicos/editar', $datos, $errores, $id);
                return;
            }

            throw $exception;
        }

        flash_set('success', 'Médico actualizado correctamente.');
        $this->redirect('medicos/ver/' . $id);
    }

    /**
     * POST /medicos/eliminar/{id} — Elimina un médico.
     */
    public function eliminar(int $id): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('medicos');
            return;
        }

        $medico = $this->model->buscarPorId($id);

        if ($medico === null) {
            $this->renderNoEncontrado();
            return;
        }

        $this->model->eliminar($id);

        flash_set('success', 'Médico eliminado correctamente.');
        $this->redirect('medicos');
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
            'pageTitle'      => $id === null ? 'Registrar médico' : 'Editar médico',
            'datos'          => $datos,
            'errores'        => $errores,
            'medicoId'       => $id,
            'estados'        => Medico::ESTADOS,
            'especialidades' => self::ESPECIALIDADES_SUGERIDAS,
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

        if ($datos['documento'] === '') {
            $errores['documento'] = 'El número de documento es obligatorio.';
        } elseif (!preg_match('/^[0-9A-Za-z\-]{4,20}$/', $datos['documento'])) {
            $errores['documento'] = 'El documento debe tener entre 4 y 20 caracteres (números, letras o guion).';
        } elseif ($this->model->existeDocumento($datos['documento'], $excluirId)) {
            $errores['documento'] = 'Ya existe un médico registrado con este documento.';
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

        if ($datos['especialidad'] === '') {
            $errores['especialidad'] = 'La especialidad es obligatoria.';
        } elseif (mb_strlen($datos['especialidad']) < 2 || mb_strlen($datos['especialidad']) > 100) {
            $errores['especialidad'] = 'La especialidad debe tener entre 2 y 100 caracteres.';
        }

        if ($datos['telefono'] === '') {
            $errores['telefono'] = 'El teléfono es obligatorio.';
        } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $datos['telefono'])) {
            $errores['telefono'] = 'El teléfono debe tener entre 7 y 20 caracteres válidos.';
        }

        if ($datos['email'] === '') {
            $errores['email'] = 'El correo electrónico es obligatorio.';
        } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = 'El correo electrónico no tiene un formato válido.';
        }

        if (mb_strlen($datos['direccion']) > 150) {
            $errores['direccion'] = 'La dirección no puede superar los 150 caracteres.';
        }

        if (!in_array($datos['estado'], Medico::ESTADOS, true)) {
            $errores['estado'] = 'Selecciona un estado válido.';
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
            'documento'    => trim((string) ($entrada['documento'] ?? '')),
            'nombres'      => trim((string) ($entrada['nombres'] ?? '')),
            'apellidos'    => trim((string) ($entrada['apellidos'] ?? '')),
            'especialidad' => trim((string) ($entrada['especialidad'] ?? '')),
            'telefono'     => trim((string) ($entrada['telefono'] ?? '')),
            'email'        => trim((string) ($entrada['email'] ?? '')),
            'direccion'    => trim((string) ($entrada['direccion'] ?? '')),
            'estado'       => trim((string) ($entrada['estado'] ?? '')),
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
            'documento'    => '',
            'nombres'      => '',
            'apellidos'    => '',
            'especialidad' => '',
            'telefono'     => '',
            'email'        => '',
            'direccion'    => '',
            'estado'       => Medico::ESTADO_ACTIVO,
        ];
    }

    /**
     * Respuesta 404 cuando el médico no existe.
     */
    private function renderNoEncontrado(): void
    {
        http_response_code(404);

        $this->view('errors/404', [
            'pageTitle' => 'Médico no encontrado',
            'mensaje'   => 'El médico solicitado no existe o fue eliminado.',
        ]);
    }
}
