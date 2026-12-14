<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Cita;
use PDOException;
use Tests\Support\DatabaseTestCase;
use Tests\Support\Fixtures;

/**
 * Pruebas de integración del modelo Cita contra consultorio_medico_test.
 *
 * Nota importante sobre responsabilidades:
 *  - El modelo Cita implementa la persistencia y la consulta de disponibilidad
 *    (existeConflicto), pero NO aplica las reglas de negocio de alto nivel
 *    (médico activo, fechas pasadas, estado inicial obligatorio o rechazo de
 *    conflictos antes de guardar). Esas validaciones viven en CitaController.
 *  - Varios tests documentan explícitamente ese comportamiento real.
 */
final class CitaModelTest extends DatabaseTestCase
{
    private Cita $model;

    protected function setUp(): void
    {
        parent::setUp();

        $this->model = new Cita();
    }

    public function testCrearCitaValidaYEstadoPorDefectoEsPendiente(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();

        $fecha = Fixtures::fechaRelativa(3);

        $id = $this->model->crear($this->datosCita($pacienteId, $medicoId, [
            'fecha' => $fecha,
            'hora'  => '10:15',
            'motivo' => 'Consulta de prueba de modelo',
        ]));

        $this->assertGreaterThan(0, $id);

        $fila = $this->obtenerFila('citas', $id);

        $this->assertIsArray($fila);
        $this->assertSame($pacienteId, (int) $fila['paciente_id']);
        $this->assertSame($medicoId, (int) $fila['medico_id']);
        $this->assertSame($fecha, (string) $fila['fecha']);
        $this->assertSame('10:15', substr((string) $fila['hora'], 0, 5));
        $this->assertSame('Consulta de prueba de modelo', $fila['motivo']);
        $this->assertSame(Cita::ESTADO_PENDIENTE, $fila['estado']);

        // El modelo permite pasar un estado explícito; el controlador fuerza Pendiente al crear.
        $idConfirmada = $this->model->crear($this->datosCita($pacienteId, $medicoId, [
            'fecha'  => Fixtures::fechaRelativa(4),
            'hora'   => '11:00',
            'estado' => Cita::ESTADO_CONFIRMADA,
        ]));

        $this->assertSame(
            Cita::ESTADO_CONFIRMADA,
            $this->obtenerFila('citas', $idConfirmada)['estado']
        );
    }

    public function testBuscarPorIdDevuelveCitaConDatosRelacionadosYNullSiNoExiste(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            ['nombres' => 'Paciente Relación', 'apellidos' => 'Prueba'],
            ['nombres' => 'Médico Relación', 'apellidos' => 'Prueba', 'especialidad' => 'Pediatría'],
            ['dias' => 2, 'hora' => '14:30', 'motivo' => 'Consulta relacionada']
        );

        $fila = $this->model->buscarPorId($ids['cita_id']);

        $this->assertIsArray($fila);
        $this->assertSame($ids['paciente_id'], (int) $fila['paciente_id']);
        $this->assertSame($ids['medico_id'], (int) $fila['medico_id']);
        $this->assertSame('Paciente Relación', $fila['paciente_nombres']);
        $this->assertSame('Médico Relación', $fila['medico_nombres']);
        $this->assertSame('Pediatría', $fila['medico_especialidad']);
        $this->assertSame('Activo', $fila['medico_estado']);
        $this->assertNotEmpty($fila['paciente_documento']);

        $this->assertNull($this->model->buscarPorId(999999));
    }

    public function testListarDevuelveCitasOrdenadasPorFechaYHoraDescendente(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();

        $cita1 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '09:00', 'motivo' => 'Cita 1']);
        $cita2 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 2, 'hora' => '12:00', 'motivo' => 'Cita 2']);
        $cita3 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 3, 'hora' => '08:00', 'motivo' => 'Cita 3']);
        $cita4 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 3, 'hora' => '10:00', 'motivo' => 'Cita 4']);

        $lista = $this->model->listar();

        $this->assertCount(4, $lista);
        $this->assertSame(
            [$cita4, $cita3, $cita2, $cita1],
            array_map(static fn (array $cita): int => (int) $cita['id'], $lista)
        );

        $this->assertArrayHasKey('paciente_nombres', $lista[0]);
        $this->assertArrayHasKey('medico_especialidad', $lista[0]);
        $this->assertArrayHasKey('medico_estado', $lista[0]);
    }

    public function testContarFiltraPorEstadoYCuentaElTotal(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(1);

        Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '08:00', 'estado' => Cita::ESTADO_PENDIENTE]);
        Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '09:00', 'estado' => Cita::ESTADO_PENDIENTE]);
        Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '10:00', 'estado' => Cita::ESTADO_CONFIRMADA]);
        Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '11:00', 'estado' => Cita::ESTADO_ATENDIDA]);
        Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '12:00', 'estado' => Cita::ESTADO_CANCELADA]);
        Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '13:00', 'estado' => Cita::ESTADO_CANCELADA]);

        $this->assertSame(6, $this->model->contar());
        $this->assertSame(2, $this->model->contarPorEstado(Cita::ESTADO_PENDIENTE));
        $this->assertSame(1, $this->model->contarPorEstado(Cita::ESTADO_CONFIRMADA));
        $this->assertSame(1, $this->model->contarPorEstado(Cita::ESTADO_ATENDIDA));
        $this->assertSame(2, $this->model->contarPorEstado(Cita::ESTADO_CANCELADA));
        $this->assertSame(0, $this->model->contarPorEstado('EstadoInexistente'));

        // Nota: el modelo no dispone de un método listarPorEstado(); el filtro
        // por estado se resuelve con contarPorEstado() y el listado completo.
    }

    public function testContarPorFechaYListarHoyExcluyenCanceladasYOrdenanPorHora(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $hoy        = Fixtures::hoy();

        $hoy1 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '08:00', 'estado' => Cita::ESTADO_PENDIENTE, 'motivo' => 'Hoy 1']);
        $hoy2 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '09:30', 'estado' => Cita::ESTADO_CONFIRMADA, 'motivo' => 'Hoy 2']);
        $hoy3 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '11:00', 'estado' => Cita::ESTADO_ATENDIDA, 'motivo' => 'Hoy 3']);
        $hoyCancelada = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '12:00', 'estado' => Cita::ESTADO_CANCELADA, 'motivo' => 'Hoy cancelada']);
        $manana = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '09:00', 'estado' => Cita::ESTADO_PENDIENTE, 'motivo' => 'Mañana']);
        $ayer   = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => -1, 'hora' => '09:00', 'estado' => Cita::ESTADO_ATENDIDA, 'motivo' => 'Ayer']);

        $this->assertSame(3, $this->model->contarPorFecha($hoy));

        $citasHoy = $this->model->listarHoy($hoy);

        $this->assertCount(3, $citasHoy);
        $this->assertSame(
            [$hoy1, $hoy2, $hoy3],
            array_map(static fn (array $cita): int => (int) $cita['id'], $citasHoy)
        );
        $this->assertSame(
            ['08:00', '09:30', '11:00'],
            array_map(static fn (array $cita): string => substr((string) $cita['hora'], 0, 5), $citasHoy)
        );
        $this->assertNotContains($hoyCancelada, array_column($citasHoy, 'id'));
        $this->assertArrayHasKey('paciente_nombres', $citasHoy[0]);

        $this->assertSame(1, $this->model->contarPorFecha(Fixtures::fechaRelativa(1)));
        $this->assertSame([$manana], array_map(static fn (array $c): int => (int) $c['id'], $this->model->listarHoy(Fixtures::fechaRelativa(1))));
        $this->assertSame([$ayer], array_map(static fn (array $c): int => (int) $c['id'], $this->model->listarHoy(Fixtures::fechaRelativa(-1))));
        $this->assertSame(0, $this->model->contarPorFecha(Fixtures::fechaRelativa(10)));
        $this->assertSame([], $this->model->listarHoy(Fixtures::fechaRelativa(10)));
    }

    public function testActualizarReprogramaCitaYConservaElEstado(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();

        $citaId = Fixtures::crearCita($pacienteId, $medicoId, [
            'dias'   => 1,
            'hora'   => '09:00',
            'estado' => Cita::ESTADO_CONFIRMADA,
            'motivo' => 'Original',
        ]);

        $nuevaFecha = Fixtures::fechaRelativa(5);

        $resultado = $this->model->actualizar($citaId, $this->datosCita($pacienteId, $medicoId, [
            'fecha'  => $nuevaFecha,
            'hora'   => '15:30',
            'motivo' => 'Reprogramada',
        ]));

        $this->assertTrue($resultado);

        $fila = $this->obtenerFila('citas', $citaId);

        $this->assertSame($nuevaFecha, (string) $fila['fecha']);
        $this->assertSame('15:30', substr((string) $fila['hora'], 0, 5));
        $this->assertSame('Reprogramada', $fila['motivo']);
        $this->assertSame(Cita::ESTADO_CONFIRMADA, $fila['estado'], 'Actualizar datos no debe modificar el estado.');
        $this->assertSame(1, $this->contarFilas('citas'));
    }

    public function testExisteConflictoDetectaMismoMedicoFechaHoraYEstadosActivos(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medico1    = Fixtures::crearMedico();
        $medico2    = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(2);

        Fixtures::crearCita($pacienteId, $medico1, ['fecha' => $fecha, 'hora' => '09:00', 'estado' => Cita::ESTADO_PENDIENTE]);
        Fixtures::crearCita($pacienteId, $medico1, ['fecha' => $fecha, 'hora' => '11:00', 'estado' => Cita::ESTADO_ATENDIDA]);

        $this->assertTrue($this->model->existeConflicto($medico1, $fecha, '09:00'));
        $this->assertTrue($this->model->existeConflicto($medico1, $fecha, '11:00'), 'Una cita Atendida no cancelada bloquea el horario.');
        $this->assertFalse($this->model->existeConflicto($medico1, $fecha, '10:00'));
        $this->assertFalse($this->model->existeConflicto($medico2, $fecha, '09:00'), 'Otro médico no tiene conflicto.');
        $this->assertFalse($this->model->existeConflicto($medico1, Fixtures::fechaRelativa(1), '09:00'));
    }

    public function testCitaCanceladaNoBloqueaElHorarioYPermiteNuevaCita(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(3);

        $citaId = Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'estado' => Cita::ESTADO_PENDIENTE,
        ]);

        $this->assertTrue($this->model->existeConflicto($medicoId, $fecha, '09:00'));
        $this->assertTrue($this->model->cambiarEstado($citaId, Cita::ESTADO_CANCELADA));
        $this->assertSame(Cita::ESTADO_CANCELADA, $this->obtenerFila('citas', $citaId)['estado']);
        $this->assertFalse($this->model->existeConflicto($medicoId, $fecha, '09:00'));

        $nuevaId = $this->model->crear($this->datosCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Reemplazo de cita cancelada',
        ]));

        $this->assertGreaterThan(0, $nuevaId);
        $this->assertSame(Cita::ESTADO_PENDIENTE, $this->obtenerFila('citas', $nuevaId)['estado']);
        $this->assertTrue($this->model->existeConflicto($medicoId, $fecha, '09:00'));
        $this->assertSame(2, $this->contarFilas('citas'));
    }

    public function testCitaNoEntraEnConflictoConsigoMismaConExcluirId(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(2);

        $cita1 = Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '09:00']);
        $cita2 = Fixtures::crearCita($pacienteId, $medicoId, ['fecha' => $fecha, 'hora' => '10:00']);

        $this->assertTrue($this->model->existeConflicto($medicoId, $fecha, '09:00'));
        $this->assertFalse(
            $this->model->existeConflicto($medicoId, $fecha, '09:00', $cita1),
            'La propia cita debe excluirse al reprogramar.'
        );

        $this->assertTrue(
            $this->model->existeConflicto($medicoId, $fecha, '10:00', $cita1),
            'Excluir la propia cita no debe ocultar el conflicto con otra cita.'
        );
        $this->assertFalse($this->model->existeConflicto($medicoId, $fecha, '10:00', $cita2));
    }

    public function testElModeloNoAplicaLasReglasDeNegocioDelControlador(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(4);

        $citaA = $this->model->crear($this->datosCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Cita A',
        ]));
        $this->model->crear($this->datosCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '10:00',
            'motivo' => 'Cita B',
        ]));

        // El modelo permite reprogramar al mismo horario de otra cita activa.
        // El controlador lo impide consultando existeConflicto() en validar().
        $this->assertTrue($this->model->actualizar($citaA, $this->datosCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '10:00',
            'motivo' => 'Reprogramada al conflicto',
        ])));
        $this->assertTrue($this->model->existeConflicto($medicoId, $fecha, '10:00'));

        // El modelo también permite crear con médico inactivo y fecha pasada.
        $medicoInactivo = Fixtures::crearMedico(['estado' => 'Inactivo']);
        $citaInvalida = $this->model->crear($this->datosCita($pacienteId, $medicoInactivo, [
            'fecha'  => Fixtures::fechaRelativa(-2),
            'hora'   => '08:00',
            'motivo' => 'Médico inactivo y fecha pasada',
        ]));

        $this->assertGreaterThan(0, $citaInvalida);
        $this->assertSame(Cita::ESTADO_PENDIENTE, $this->obtenerFila('citas', $citaInvalida)['estado']);
        $this->assertSame(3, $this->contarFilas('citas'));
    }

    public function testCrearCitaConPacienteOMedicoInexistenteEsRechazadoPorLlaveForanea(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();

        try {
            $this->model->crear($this->datosCita(999999, $medicoId));
            $this->fail('La base de datos debió rechazar un paciente inexistente.');
        } catch (PDOException $exception) {
            $this->assertSame('23000', (string) $exception->getCode());
        }

        try {
            $this->model->crear($this->datosCita($pacienteId, 888888));
            $this->fail('La base de datos debió rechazar un médico inexistente.');
        } catch (PDOException $exception) {
            $this->assertSame('23000', (string) $exception->getCode());
        }

        $this->assertSame(0, $this->contarFilas('citas'));
    }

    public function testCambiarEstadoPermiteTransicionesValidas(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $citaId     = Fixtures::crearCita($pacienteId, $medicoId, ['estado' => Cita::ESTADO_PENDIENTE]);

        $this->assertTrue($this->model->cambiarEstado($citaId, Cita::ESTADO_CONFIRMADA));
        $this->assertSame(Cita::ESTADO_CONFIRMADA, $this->obtenerFila('citas', $citaId)['estado']);

        $this->assertTrue($this->model->cambiarEstado($citaId, Cita::ESTADO_ATENDIDA));
        $this->assertSame(Cita::ESTADO_ATENDIDA, $this->obtenerFila('citas', $citaId)['estado']);

        $this->assertTrue($this->model->cambiarEstado($citaId, Cita::ESTADO_CANCELADA));
        $this->assertSame(Cita::ESTADO_CANCELADA, $this->obtenerFila('citas', $citaId)['estado']);

        // El modelo no valida la lista blanca Cita::ESTADOS; esa validación
        // se realiza en CitaController::estado(). La columna es ENUM en la BD.
    }

    public function testEliminarCitaLaEliminaDeLaBase(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $citaId     = Fixtures::crearCita($pacienteId, $medicoId);

        $this->assertTrue($this->model->eliminar($citaId));
        $this->assertNull($this->model->buscarPorId($citaId));
        $this->assertSame(0, $this->contarFilas('citas'));
    }

    public function testOperacionesConIdInexistenteNoModificanDatos(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $citaId     = Fixtures::crearCita($pacienteId, $medicoId, [
            'dias'   => 1,
            'hora'   => '09:00',
            'estado' => Cita::ESTADO_PENDIENTE,
            'motivo' => 'Original',
        ]);

        // Comportamiento real: PDOStatement::execute() devuelve true aunque no afecte filas.
        $this->assertTrue($this->model->actualizar(999999, $this->datosCita($pacienteId, $medicoId, [
            'fecha'  => Fixtures::fechaRelativa(8),
            'hora'   => '16:00',
            'motivo' => 'Fantasma',
        ])));
        $this->assertSame('Original', $this->obtenerFila('citas', $citaId)['motivo']);

        $this->assertTrue($this->model->cambiarEstado(999999, Cita::ESTADO_CANCELADA));
        $this->assertSame(Cita::ESTADO_PENDIENTE, $this->obtenerFila('citas', $citaId)['estado']);

        $this->assertTrue($this->model->eliminar(999999));
        $this->assertSame(1, $this->contarFilas('citas'));
        $this->assertNull($this->model->buscarPorId(999999));
    }

    public function testListarProximasFiltraFechaYEstadoOrdenaYRespetaLimite(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $hoy        = Fixtures::hoy();

        $citaHoy = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '09:00', 'estado' => Cita::ESTADO_PENDIENTE, 'motivo' => 'Hoy']);
        Fixtures::crearCita($pacienteId, $medicoId, ['dias' => -1, 'hora' => '09:00', 'estado' => Cita::ESTADO_PENDIENTE, 'motivo' => 'Ayer']);
        $f2    = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '09:00', 'estado' => Cita::ESTADO_CONFIRMADA, 'motivo' => 'F2']);
        $f1    = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '10:00', 'estado' => Cita::ESTADO_PENDIENTE, 'motivo' => 'F1']);
        Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 2, 'hora' => '08:00', 'estado' => Cita::ESTADO_CANCELADA, 'motivo' => 'Cancelada futura']);
        Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 2, 'hora' => '09:00', 'estado' => Cita::ESTADO_ATENDIDA, 'motivo' => 'Atendida futura']);
        $f4    = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 2, 'hora' => '12:00', 'estado' => Cita::ESTADO_CONFIRMADA, 'motivo' => 'F4']);
        $f3    = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 3, 'hora' => '11:00', 'estado' => Cita::ESTADO_PENDIENTE, 'motivo' => 'F3']);

        $proximas = $this->model->listarProximas($hoy, 8);

        $this->assertCount(4, $proximas);
        $this->assertSame(
            [$f2, $f1, $f4, $f3],
            array_map(static fn (array $cita): int => (int) $cita['id'], $proximas)
        );
        $this->assertNotContains($citaHoy, array_column($proximas, 'id'));

        foreach ($proximas as $cita) {
            $this->assertContains($cita['estado'], [Cita::ESTADO_PENDIENTE, Cita::ESTADO_CONFIRMADA]);
            $this->assertGreaterThan($hoy, $cita['fecha']);
        }

        $limitadas = $this->model->listarProximas($hoy, 2);
        $this->assertSame([$f2, $f1], array_map(static fn (array $cita): int => (int) $cita['id'], $limitadas));

        $minimo = $this->model->listarProximas($hoy, 0);
        $this->assertSame([$f2], array_map(static fn (array $cita): int => (int) $cita['id'], $minimo));
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function datosCita(int $pacienteId, int $medicoId, array $overrides = []): array
    {
        return array_merge([
            'paciente_id' => $pacienteId,
            'medico_id'   => $medicoId,
            'fecha'       => Fixtures::fechaRelativa(2),
            'hora'        => '09:00',
            'motivo'      => 'Consulta de prueba de modelo',
        ], $overrides);
    }
}
