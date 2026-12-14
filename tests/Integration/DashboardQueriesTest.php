<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use Tests\Support\DatabaseTestCase;
use Tests\Support\Fixtures;

/**
 * Pruebas de las consultas reales utilizadas por el dashboard
 * (HomeController::index): indicadores agregados y listados de citas.
 */
final class DashboardQueriesTest extends DatabaseTestCase
{
    /** @var array<int, int> */
    private array $citasHoyEsperadas = [];

    /** @var array<int, int> */
    private array $proximasEsperadas = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararEscenarioDashboard();
    }

    public function testIndicadoresAgregadosDelDashboardCoincidenConLosDatos(): void
    {
        $pacienteModel = new Paciente();
        $medicoModel   = new Medico();
        $citaModel     = new Cita();

        $this->assertSame(4, $pacienteModel->contar());
        $this->assertSame(3, $medicoModel->contarActivos());
        $this->assertSame(3, $citaModel->contarPorEstado(Cita::ESTADO_PENDIENTE));
        $this->assertSame(2, $citaModel->contarPorEstado(Cita::ESTADO_CONFIRMADA));
        $this->assertSame(4, $citaModel->contarPorFecha(Fixtures::hoy()));

        // Comprobación integral del escenario (10 citas en total).
        $this->assertSame(10, $citaModel->contar());
    }

    public function testListadosDeCitasHoyYProximasDelDashboard(): void
    {
        $citaModel = new Cita();
        $hoy       = Fixtures::hoy();

        $citasHoy = $citaModel->listarHoy($hoy);

        $this->assertCount(4, $citasHoy);
        $this->assertSame(
            $this->citasHoyEsperadas,
            array_map(static fn (array $cita): int => (int) $cita['id'], $citasHoy)
        );

        foreach ($citasHoy as $cita) {
            $this->assertNotSame(Cita::ESTADO_CANCELADA, $cita['estado'], 'Las citas canceladas de hoy no deben listarse.');
            $this->assertSame($hoy, (string) $cita['fecha']);
        }

        $proximas = $citaModel->listarProximas($hoy, 8);

        $this->assertCount(2, $proximas);
        $this->assertSame(
            $this->proximasEsperadas,
            array_map(static fn (array $cita): int => (int) $cita['id'], $proximas)
        );
        $this->assertSame(
            [Cita::ESTADO_PENDIENTE, Cita::ESTADO_CONFIRMADA],
            array_map(static fn (array $cita): string => (string) $cita['estado'], $proximas)
        );

        foreach ($proximas as $cita) {
            $this->assertGreaterThan($hoy, (string) $cita['fecha']);
        }
    }

    /**
     * Escenario determinista:
     *  - 4 pacientes.
     *  - 3 médicos activos + 2 inactivos.
     *  - 10 citas:
     *      Hoy: 2 Pendiente, 1 Confirmada, 1 Atendida, 1 Cancelada.
     *      Futuro: 1 Pendiente (+1d), 1 Confirmada (+2d), 1 Cancelada (+3d), 1 Atendida (+4d).
     *      Pasado: 1 Atendida (-1d).
     */
    private function prepararEscenarioDashboard(): void
    {
        $paciente1 = Fixtures::crearPaciente(['nombres' => 'Paciente Uno', 'apellidos' => 'Escenario']);
        Fixtures::crearPaciente(['nombres' => 'Paciente Dos', 'apellidos' => 'Escenario']);
        Fixtures::crearPaciente(['nombres' => 'Paciente Tres', 'apellidos' => 'Escenario']);
        Fixtures::crearPaciente(['nombres' => 'Paciente Cuatro', 'apellidos' => 'Escenario']);

        $medicoActivo1 = Fixtures::crearMedico(['nombres' => 'Activo Uno', 'apellidos' => 'Medico', 'estado' => 'Activo']);
        Fixtures::crearMedico(['nombres' => 'Activo Dos', 'apellidos' => 'Medico', 'estado' => 'Activo']);
        Fixtures::crearMedico(['nombres' => 'Activo Tres', 'apellidos' => 'Medico', 'estado' => 'Activo']);
        Fixtures::crearMedico(['nombres' => 'Inactivo Uno', 'apellidos' => 'Medico', 'estado' => 'Inactivo']);
        Fixtures::crearMedico(['nombres' => 'Inactivo Dos', 'apellidos' => 'Medico', 'estado' => 'Inactivo']);

        $hoy1 = $this->crearCita($paciente1, $medicoActivo1, 0, '08:00', Cita::ESTADO_PENDIENTE, 'Hoy pendiente 1');
        $hoy2 = $this->crearCita($paciente1, $medicoActivo1, 0, '09:00', Cita::ESTADO_PENDIENTE, 'Hoy pendiente 2');
        $hoy3 = $this->crearCita($paciente1, $medicoActivo1, 0, '10:00', Cita::ESTADO_CONFIRMADA, 'Hoy confirmada');
        $hoy4 = $this->crearCita($paciente1, $medicoActivo1, 0, '11:00', Cita::ESTADO_ATENDIDA, 'Hoy atendida');
        $this->crearCita($paciente1, $medicoActivo1, 0, '12:00', Cita::ESTADO_CANCELADA, 'Hoy cancelada');

        $futuraPendiente  = $this->crearCita($paciente1, $medicoActivo1, 1, '09:00', Cita::ESTADO_PENDIENTE, 'Futura pendiente');
        $futuraConfirmada = $this->crearCita($paciente1, $medicoActivo1, 2, '10:00', Cita::ESTADO_CONFIRMADA, 'Futura confirmada');
        $this->crearCita($paciente1, $medicoActivo1, 3, '09:00', Cita::ESTADO_CANCELADA, 'Futura cancelada');
        $this->crearCita($paciente1, $medicoActivo1, 4, '09:00', Cita::ESTADO_ATENDIDA, 'Futura atendida');

        $this->crearCita($paciente1, $medicoActivo1, -1, '09:00', Cita::ESTADO_ATENDIDA, 'Pasada atendida');

        $this->citasHoyEsperadas = [$hoy1, $hoy2, $hoy3, $hoy4];
        $this->proximasEsperadas = [$futuraPendiente, $futuraConfirmada];
    }

    private function crearCita(
        int $pacienteId,
        int $medicoId,
        int $dias,
        string $hora,
        string $estado,
        string $motivo
    ): int {
        return Fixtures::crearCita($pacienteId, $medicoId, [
            'dias'   => $dias,
            'hora'   => $hora,
            'estado' => $estado,
            'motivo' => $motivo,
        ]);
    }
}
