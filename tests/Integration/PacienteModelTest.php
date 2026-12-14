<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Paciente;
use PDOException;
use Tests\Support\DatabaseTestCase;
use Tests\Support\Fixtures;

/**
 * Pruebas de integración del modelo Paciente contra consultorio_medico_test.
 */
final class PacienteModelTest extends DatabaseTestCase
{
    private Paciente $model;

    protected function setUp(): void
    {
        parent::setUp();

        $this->model = new Paciente();
    }

    public function testCrearPacientePersisteEnLaBaseDeDatos(): void
    {
        $datos = $this->datosPaciente([
            'tipo_documento' => 'CE',
            'nombres'        => 'Elena',
            'apellidos'      => 'Modelo Test',
            'email'          => '',
            'direccion'      => '',
            'alergias'       => '',
        ]);

        $id = $this->model->crear($datos);

        $this->assertGreaterThan(0, $id);

        $fila = $this->obtenerFila('pacientes', $id);

        $this->assertIsArray($fila);
        $this->assertSame('CE', $fila['tipo_documento']);
        $this->assertSame($datos['documento'], $fila['documento']);
        $this->assertSame('Elena', $fila['nombres']);
        $this->assertSame('Modelo Test', $fila['apellidos']);
        $this->assertSame('1990-05-10', $fila['fecha_nacimiento']);
        $this->assertSame('Femenino', $fila['genero']);
        $this->assertSame('3001234567', $fila['telefono']);
        $this->assertNull($fila['email'], 'Una cadena vacía en email debe guardarse como NULL.');
        $this->assertNull($fila['direccion'], 'Una cadena vacía en dirección debe guardarse como NULL.');
        $this->assertNull($fila['alergias'], 'Una cadena vacía en alergias debe guardarse como NULL.');
        $this->assertNotEmpty($fila['created_at']);
    }

    public function testBuscarPorIdDevuelvePacienteExistenteYNullSiNoExiste(): void
    {
        $id = Fixtures::crearPaciente(['nombres' => 'Lucía', 'apellidos' => 'Encontrada']);

        $fila = $this->model->buscarPorId($id);

        $this->assertIsArray($fila);
        $this->assertSame($id, (int) $fila['id']);
        $this->assertSame('Lucía', $fila['nombres']);
        $this->assertSame('Encontrada', $fila['apellidos']);

        $this->assertNull($this->model->buscarPorId(999999));
    }

    public function testListarDevuelvePacientesOrdenadosPorApellidoYNombre(): void
    {
        $idCarlos = Fixtures::crearPaciente(['nombres' => 'Carlos', 'apellidos' => 'Avila']);
        $idLuis   = Fixtures::crearPaciente(['nombres' => 'Luis', 'apellidos' => 'Avila']);
        $idAna    = Fixtures::crearPaciente(['nombres' => 'Ana', 'apellidos' => 'Zapata']);

        $lista = $this->model->listar();

        $this->assertCount(3, $lista);
        $this->assertSame(
            [$idCarlos, $idLuis, $idAna],
            array_map(static fn (array $paciente): int => (int) $paciente['id'], $lista)
        );
    }

    public function testBuscarFiltraPorDocumentoNombresApellidosYTelefono(): void
    {
        $id1 = Fixtures::crearPaciente([
            'documento' => 'BUS-DOC-001',
            'nombres'   => 'Mariana',
            'apellidos' => 'Quintero',
            'telefono'  => '3007771111',
        ]);

        $id2 = Fixtures::crearPaciente([
            'documento' => 'BUS-DOC-002',
            'nombres'   => 'Julián',
            'apellidos' => 'Benitez',
            'telefono'  => '3118882222',
        ]);

        foreach (['BUS-DOC-001', 'Mariana', 'Quintero', '300777'] as $termino) {
            $resultado = $this->model->listar($termino);

            $this->assertCount(1, $resultado, "La búsqueda '{$termino}' debe devolver un paciente.");
            $this->assertSame($id1, (int) $resultado[0]['id']);
        }

        $this->assertSame([], $this->model->listar('NO-EXISTE-XYZ'));
        $this->assertCount(2, $this->model->listar());
        $this->assertCount(2, $this->model->listar('   '), 'Una búsqueda vacía debe listar todos.');

        $busqueda2 = $this->model->listar('Julián');
        $this->assertSame($id2, (int) $busqueda2[0]['id']);
    }

    public function testActualizarModificaInformacionDelPaciente(): void
    {
        $id = Fixtures::crearPaciente([
            'documento' => 'UPD-0001',
            'nombres'   => 'Original',
        ]);

        $nuevos = $this->datosPaciente([
            'documento' => 'UPD-0001',
            'nombres'   => 'Actualizado',
            'apellidos' => 'Nuevo Apellido',
            'genero'    => 'Otro',
            'telefono'  => '3205556677',
            'email'     => 'nuevo@fixtures.test',
            'direccion' => 'Nueva dirección, Ibagué',
            'alergias'  => '',
        ]);

        $this->assertTrue($this->model->actualizar($id, $nuevos));

        $fila = $this->obtenerFila('pacientes', $id);

        $this->assertIsArray($fila);
        $this->assertSame('Actualizado', $fila['nombres']);
        $this->assertSame('Nuevo Apellido', $fila['apellidos']);
        $this->assertSame('Otro', $fila['genero']);
        $this->assertSame('3205556677', $fila['telefono']);
        $this->assertSame('nuevo@fixtures.test', $fila['email']);
        $this->assertSame('Nueva dirección, Ibagué', $fila['direccion']);
        $this->assertNull($fila['alergias']);
        $this->assertSame(1, $this->contarFilas('pacientes'));
    }

    public function testEliminarPacienteSinCitasLoEliminaDeLaBase(): void
    {
        $id = Fixtures::crearPaciente();

        $this->assertTrue($this->model->eliminar($id));
        $this->assertNull($this->model->buscarPorId($id));
        $this->assertSame(0, $this->contarFilas('pacientes'));
    }

    public function testEliminarPacienteConCitasEsRechazadoPorLlaveForanea(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        Fixtures::crearCita($pacienteId, $medicoId);

        try {
            $this->model->eliminar($pacienteId);
            $this->fail('La base de datos debió rechazar la eliminación por la llave foránea ON DELETE RESTRICT.');
        } catch (PDOException $exception) {
            $this->assertSame('23000', (string) $exception->getCode());
        }

        $this->assertNotNull($this->model->buscarPorId($pacienteId));
        $this->assertSame(1, $this->contarFilas('pacientes'));
    }

    public function testDocumentoDuplicadoEsRechazadoPorLaBaseDeDatos(): void
    {
        $this->model->crear($this->datosPaciente(['documento' => 'DUP-12345']));

        try {
            $this->model->crear($this->datosPaciente([
                'documento' => 'DUP-12345',
                'nombres'   => 'Otro Nombre',
            ]));
            $this->fail('La base de datos debió rechazar el documento duplicado.');
        } catch (PDOException $exception) {
            $this->assertSame('23000', (string) $exception->getCode());
        }

        $this->assertSame(1, $this->contarFilas('pacientes'));
    }

    public function testExisteDocumentoDetectaDuplicadosYExcluyeIdPropio(): void
    {
        $id = Fixtures::crearPaciente(['documento' => 'EXI-12345']);

        $this->assertTrue($this->model->existeDocumento('EXI-12345'));
        $this->assertFalse($this->model->existeDocumento('EXI-99999'));
        $this->assertFalse(
            $this->model->existeDocumento('EXI-12345', $id),
            'Al editar, el propio documento del paciente no debe considerarse duplicado.'
        );
    }

    public function testOperacionesConIdInexistenteNoModificanDatos(): void
    {
        $id = Fixtures::crearPaciente(['nombres' => 'Intacto']);

        // Comportamiento real: PDOStatement::execute() devuelve true aunque no afecte filas.
        $resultadoActualizar = $this->model->actualizar(999999, $this->datosPaciente(['nombres' => 'Fantasma']));
        $this->assertTrue($resultadoActualizar);
        $this->assertSame('Intacto', $this->obtenerFila('pacientes', $id)['nombres']);

        $resultadoEliminar = $this->model->eliminar(999999);
        $this->assertTrue($resultadoEliminar);
        $this->assertSame(1, $this->contarFilas('pacientes'));
        $this->assertNull($this->model->buscarPorId(999999));
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, string>
     */
    private function datosPaciente(array $overrides = []): array
    {
        return array_merge([
            'tipo_documento'   => 'CC',
            'documento'        => 'MOD-' . strtoupper(bin2hex(random_bytes(4))),
            'nombres'          => 'Paciente',
            'apellidos'        => 'Modelo',
            'fecha_nacimiento' => '1990-05-10',
            'genero'           => 'Femenino',
            'telefono'         => '3001234567',
            'email'            => 'paciente.modelo@fixtures.test',
            'direccion'        => 'Calle 1 #2-3, Ibagué',
            'alergias'         => 'Ninguna',
        ], $overrides);
    }
}
