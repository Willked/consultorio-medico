<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Medico;
use PDOException;
use Tests\Support\DatabaseTestCase;
use Tests\Support\Fixtures;

/**
 * Pruebas de integración del modelo Medico contra consultorio_medico_test.
 */
final class MedicoModelTest extends DatabaseTestCase
{
    private Medico $model;

    protected function setUp(): void
    {
        parent::setUp();

        $this->model = new Medico();
    }

    public function testCrearMedicoPersisteEnLaBaseDeDatos(): void
    {
        $datos = $this->datosMedico([
            'nombres'      => 'Carlos',
            'especialidad' => 'Cardiología',
            'direccion'    => '',
            'estado'       => Medico::ESTADO_INACTIVO,
        ]);

        $id = $this->model->crear($datos);

        $this->assertGreaterThan(0, $id);

        $fila = $this->obtenerFila('medicos', $id);

        $this->assertIsArray($fila);
        $this->assertSame($datos['documento'], $fila['documento']);
        $this->assertSame('Carlos', $fila['nombres']);
        $this->assertSame('Cardiología', $fila['especialidad']);
        $this->assertSame('3101234567', $fila['telefono']);
        $this->assertSame('medico.modelo@fixtures.test', $fila['email']);
        $this->assertNull($fila['direccion']);
        $this->assertSame('Inactivo', $fila['estado']);
        $this->assertNotEmpty($fila['created_at']);
    }

    public function testBuscarPorIdDevuelveMedicoExistenteYNullSiNoExiste(): void
    {
        $id = Fixtures::crearMedico(['nombres' => 'Diana', 'especialidad' => 'Pediatría']);

        $fila = $this->model->buscarPorId($id);

        $this->assertIsArray($fila);
        $this->assertSame($id, (int) $fila['id']);
        $this->assertSame('Diana', $fila['nombres']);
        $this->assertSame('Pediatría', $fila['especialidad']);

        $this->assertNull($this->model->buscarPorId(999999));
    }

    public function testListarDevuelveTodosLosMedicosOrdenadosPorApellidoYNombre(): void
    {
        $idCarlos = Fixtures::crearMedico(['nombres' => 'Carlos', 'apellidos' => 'Gomez']);
        $idBeto   = Fixtures::crearMedico(['nombres' => 'Beto', 'apellidos' => 'Gomez']);
        $idCarla  = Fixtures::crearMedico(['nombres' => 'Carla', 'apellidos' => 'Zuluaga', 'estado' => 'Inactivo']);

        $lista = $this->model->listar();

        $this->assertCount(3, $lista);
        $this->assertSame(
            [$idBeto, $idCarlos, $idCarla],
            array_map(static fn (array $medico): int => (int) $medico['id'], $lista)
        );
    }

    public function testListarActivosExcluyeMedicosInactivos(): void
    {
        $activo1 = Fixtures::crearMedico(['nombres' => 'Activo Uno', 'apellidos' => 'Avila']);
        $activo2 = Fixtures::crearMedico(['nombres' => 'Activo Dos', 'apellidos' => 'Zapata']);
        $inactivo = Fixtures::crearMedico([
            'nombres'  => 'Inactivo',
            'apellidos' => 'Avila',
            'estado'   => Medico::ESTADO_INACTIVO,
        ]);

        $activos = $this->model->listarActivos();
        $ids     = array_map(static fn (array $medico): int => (int) $medico['id'], $activos);

        $this->assertCount(2, $activos);
        $this->assertSame([$activo1, $activo2], $ids);
        $this->assertNotContains($inactivo, $ids);
        $this->assertSame(3, $this->contarFilas('medicos'));
    }

    public function testBuscarFiltraPorDocumentoNombresApellidosYEspecialidad(): void
    {
        $id1 = Fixtures::crearMedico([
            'documento'    => 'MED-BUS-001',
            'nombres'      => 'Mariana',
            'apellidos'    => 'Cárdenas',
            'especialidad' => 'Cardiología',
        ]);

        $id2 = Fixtures::crearMedico([
            'documento'    => 'MED-BUS-002',
            'nombres'      => 'Felipe',
            'apellidos'    => 'Gutiérrez',
            'especialidad' => 'Dermatología',
        ]);

        foreach (['MED-BUS-001', 'Mariana', 'Cárdenas', 'Cardiolog'] as $termino) {
            $resultado = $this->model->listar($termino);

            $this->assertCount(1, $resultado, "La búsqueda '{$termino}' debe devolver un médico.");
            $this->assertSame($id1, (int) $resultado[0]['id']);
        }

        $this->assertSame([], $this->model->listar('NO-EXISTE-XYZ'));

        $busqueda2 = $this->model->listar('Dermatolog');
        $this->assertCount(1, $busqueda2);
        $this->assertSame($id2, (int) $busqueda2[0]['id']);
    }

    public function testActualizarModificaInformacionDelMedico(): void
    {
        $id = Fixtures::crearMedico(['documento' => 'MED-UPD-01', 'nombres' => 'Original']);

        $nuevos = $this->datosMedico([
            'documento'    => 'MED-UPD-01',
            'nombres'      => 'Actualizado',
            'apellidos'    => 'Nuevo Apellido',
            'especialidad' => 'Neurología',
            'telefono'     => '3205557788',
            'email'        => 'actualizado@fixtures.test',
            'direccion'    => 'Nueva dirección, Ibagué',
            'estado'       => Medico::ESTADO_ACTIVO,
        ]);

        $this->assertTrue($this->model->actualizar($id, $nuevos));

        $fila = $this->obtenerFila('medicos', $id);

        $this->assertIsArray($fila);
        $this->assertSame('Actualizado', $fila['nombres']);
        $this->assertSame('Nuevo Apellido', $fila['apellidos']);
        $this->assertSame('Neurología', $fila['especialidad']);
        $this->assertSame('3205557788', $fila['telefono']);
        $this->assertSame('actualizado@fixtures.test', $fila['email']);
        $this->assertSame('Nueva dirección, Ibagué', $fila['direccion']);
        $this->assertSame(1, $this->contarFilas('medicos'));
    }

    public function testCambiarEstadoActualizaActivoInactivoYListarActivosLoRefleja(): void
    {
        $id   = Fixtures::crearMedico(['estado' => Medico::ESTADO_ACTIVO]);
        $base = $this->obtenerFila('medicos', $id);

        $this->assertIsArray($base);
        $this->assertCount(1, $this->model->listarActivos());

        $datosInactivo = $this->datosMedico([
            'documento'    => $base['documento'],
            'nombres'      => $base['nombres'],
            'apellidos'    => $base['apellidos'],
            'especialidad' => $base['especialidad'],
            'telefono'     => $base['telefono'],
            'email'        => $base['email'],
            'direccion'    => $base['direccion'],
            'estado'       => Medico::ESTADO_INACTIVO,
        ]);

        $this->assertTrue($this->model->actualizar($id, $datosInactivo));
        $this->assertSame(Medico::ESTADO_INACTIVO, $this->obtenerFila('medicos', $id)['estado']);
        $this->assertCount(0, $this->model->listarActivos());

        $datosActivo = array_merge($datosInactivo, ['estado' => Medico::ESTADO_ACTIVO]);
        $this->assertTrue($this->model->actualizar($id, $datosActivo));
        $this->assertSame(Medico::ESTADO_ACTIVO, $this->obtenerFila('medicos', $id)['estado']);
        $this->assertCount(1, $this->model->listarActivos());
    }

    public function testEliminarMedicoSinCitasLoEliminaDeLaBase(): void
    {
        $id = Fixtures::crearMedico();

        $this->assertTrue($this->model->eliminar($id));
        $this->assertNull($this->model->buscarPorId($id));
        $this->assertSame(0, $this->contarFilas('medicos'));
    }

    public function testEliminarMedicoConCitasEsRechazadoPorLlaveForanea(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        Fixtures::crearCita($pacienteId, $medicoId);

        try {
            $this->model->eliminar($medicoId);
            $this->fail('La base de datos debió rechazar la eliminación por la llave foránea ON DELETE RESTRICT.');
        } catch (PDOException $exception) {
            $this->assertSame('23000', (string) $exception->getCode());
        }

        $this->assertNotNull($this->model->buscarPorId($medicoId));
        $this->assertSame(1, $this->contarFilas('medicos'));
    }

    public function testDocumentoDuplicadoEsRechazadoPorLaBaseDeDatos(): void
    {
        $this->model->crear($this->datosMedico(['documento' => 'MED-DUP-01']));

        try {
            $this->model->crear($this->datosMedico([
                'documento' => 'MED-DUP-01',
                'nombres'   => 'Otro Médico',
            ]));
            $this->fail('La base de datos debió rechazar el documento duplicado.');
        } catch (PDOException $exception) {
            $this->assertSame('23000', (string) $exception->getCode());
        }

        $this->assertSame(1, $this->contarFilas('medicos'));
    }

    public function testExisteDocumentoDetectaDuplicadosYExcluyeIdPropio(): void
    {
        $id = Fixtures::crearMedico(['documento' => 'MED-EXI-01']);

        $this->assertTrue($this->model->existeDocumento('MED-EXI-01'));
        $this->assertFalse($this->model->existeDocumento('MED-EXI-99'));
        $this->assertFalse($this->model->existeDocumento('MED-EXI-01', $id));
    }

    public function testCorreoDuplicadoEsPermitidoPorLaEstructuraActual(): void
    {
        // La tabla medicos no tiene índice UNIQUE sobre email; solo lo valida el controlador.
        $id1 = $this->model->crear($this->datosMedico([
            'documento' => 'MED-MAIL-01',
            'email'     => 'compartido@fixtures.test',
        ]));
        $id2 = $this->model->crear($this->datosMedico([
            'documento' => 'MED-MAIL-02',
            'email'     => 'compartido@fixtures.test',
        ]));

        $this->assertGreaterThan(0, $id1);
        $this->assertGreaterThan(0, $id2);
        $this->assertSame(2, $this->contarFilas('medicos'));
        $this->assertSame('compartido@fixtures.test', $this->obtenerFila('medicos', $id2)['email']);
    }

    public function testOperacionesConIdInexistenteNoModificanDatos(): void
    {
        $id = Fixtures::crearMedico(['nombres' => 'Intacto']);

        // Comportamiento real: PDOStatement::execute() devuelve true aunque no afecte filas.
        $resultadoActualizar = $this->model->actualizar(999999, $this->datosMedico(['nombres' => 'Fantasma']));
        $this->assertTrue($resultadoActualizar);
        $this->assertSame('Intacto', $this->obtenerFila('medicos', $id)['nombres']);

        $resultadoEliminar = $this->model->eliminar(999999);
        $this->assertTrue($resultadoEliminar);
        $this->assertSame(1, $this->contarFilas('medicos'));
        $this->assertNull($this->model->buscarPorId(999999));
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, string>
     */
    private function datosMedico(array $overrides = []): array
    {
        return array_merge([
            'documento'    => 'MED-' . strtoupper(bin2hex(random_bytes(4))),
            'nombres'      => 'Médico',
            'apellidos'    => 'Modelo',
            'especialidad' => 'Medicina general',
            'telefono'     => '3101234567',
            'email'        => 'medico.modelo@fixtures.test',
            'direccion'    => 'Carrera 1 #2-3, Ibagué',
            'estado'       => Medico::ESTADO_ACTIVO,
        ], $overrides);
    }
}
