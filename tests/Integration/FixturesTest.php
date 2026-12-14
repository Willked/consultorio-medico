<?php
declare(strict_types=1);

namespace Tests\Integration;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\Fixtures;
use Tests\Support\TestDatabase;

/**
 * Pruebas de soporte de Fixtures: creación controlada de pacientes,
 * médicos y citas sobre la base de datos de pruebas.
 */
final class FixturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TestDatabase::assertConnectedToTestDatabase();
        TestDatabase::reset();
    }

    protected function tearDown(): void
    {
        TestDatabase::reset();

        parent::tearDown();
    }

    public function testFixturesCreaUnPacienteConDatosValidosYUnicos(): void
    {
        $pacienteId = Fixtures::crearPaciente([
            'nombres'   => 'Ana María',
            'apellidos' => 'López Prueba',
            'email'     => null,
        ]);

        $this->assertGreaterThan(0, $pacienteId);

        $row = $this->obtenerPaciente($pacienteId);

        $this->assertSame('Ana María', $row['nombres']);
        $this->assertSame('López Prueba', $row['apellidos']);
        $this->assertSame('CC', $row['tipo_documento']);
        $this->assertMatchesRegularExpression('/^[0-9A-Za-z\-]{4,20}$/', (string) $row['documento']);
        $this->assertNull($row['email']);

        $segundoId = Fixtures::crearPaciente();
        $segundo   = $this->obtenerPaciente($segundoId);

        $this->assertNotSame($row['documento'], $segundo['documento'], 'Los documentos deben ser únicos.');
        $this->assertNotSame($row['telefono'], $segundo['telefono'], 'Los teléfonos deben ser únicos.');
        $this->assertStringContainsString('@fixtures.test', (string) $segundo['email']);
    }

    public function testFixturesCreaUnMedicoConDatosValidos(): void
    {
        $medicoId = Fixtures::crearMedico([
            'nombres'      => 'Carlos',
            'especialidad' => 'Cardiología',
        ]);

        $this->assertGreaterThan(0, $medicoId);

        $row = $this->obtenerMedico($medicoId);

        $this->assertSame('Carlos', $row['nombres']);
        $this->assertSame('Cardiología', $row['especialidad']);
        $this->assertSame('Activo', $row['estado']);
        $this->assertMatchesRegularExpression('/^[0-9A-Za-z\-]{4,20}$/', (string) $row['documento']);
        $this->assertStringContainsString('@fixtures.test', (string) $row['email']);

        $medicoInactivoId = Fixtures::crearMedico(['estado' => 'Inactivo']);
        $medicoInactivo   = $this->obtenerMedico($medicoInactivoId);

        $this->assertSame('Inactivo', $medicoInactivo['estado']);
        $this->assertNotSame($row['documento'], $medicoInactivo['documento']);
    }

    public function testFixturesCreaUnaCitaRelacionadaCorrectamente(): void
    {
        $pacienteId = Fixtures::crearPaciente(['nombres' => 'Paciente Cita', 'apellidos' => 'Relación']);
        $medicoId   = Fixtures::crearMedico(['nombres' => 'Médico Cita', 'especialidad' => 'Pediatría']);

        $citaId = Fixtures::crearCita($pacienteId, $medicoId, [
            'dias'   => 2,
            'hora'   => '14:30',
            'motivo' => 'Consulta de control de prueba',
        ]);

        $this->assertGreaterThan(0, $citaId);
        $this->assertSame(1, $this->contarExiste('pacientes', $pacienteId));
        $this->assertSame(1, $this->contarExiste('medicos', $medicoId));

        $stmt = TestDatabase::connection()->prepare(
            'SELECT c.*, p.nombres AS paciente_nombres, m.nombres AS medico_nombres
             FROM citas c
             INNER JOIN pacientes p ON p.id = c.paciente_id
             INNER JOIN medicos m   ON m.id = c.medico_id
             WHERE c.id = :id'
        );
        $stmt->execute([':id' => $citaId]);
        $row = $stmt->fetch();

        $this->assertIsArray($row);
        $this->assertSame($pacienteId, (int) $row['paciente_id']);
        $this->assertSame($medicoId, (int) $row['medico_id']);
        $this->assertSame(Fixtures::fechaRelativa(2), (string) $row['fecha']);
        $this->assertSame('14:30', substr((string) $row['hora'], 0, 5));
        $this->assertSame('Pendiente', $row['estado']);
        $this->assertSame('Consulta de control de prueba', $row['motivo']);
        $this->assertSame('Paciente Cita', $row['paciente_nombres']);
        $this->assertSame('Médico Cita', $row['medico_nombres']);
    }

    public function testLosIdentificadoresDevueltosCorrespondenARegistrosExistentes(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            ['nombres' => 'Paciente Escenario'],
            ['nombres' => 'Médico Escenario', 'especialidad' => 'Dermatología'],
            ['motivo' => 'Escenario completo reproducible']
        );

        $this->assertArrayHasKey('paciente_id', $ids);
        $this->assertArrayHasKey('medico_id', $ids);
        $this->assertArrayHasKey('cita_id', $ids);

        $this->assertSame(1, $this->contarExiste('pacientes', $ids['paciente_id']));
        $this->assertSame(1, $this->contarExiste('medicos', $ids['medico_id']));
        $this->assertSame(1, $this->contarExiste('citas', $ids['cita_id']));

        $stmt = TestDatabase::connection()->prepare(
            'SELECT paciente_id, medico_id FROM citas WHERE id = :id'
        );
        $stmt->execute([':id' => $ids['cita_id']]);
        $cita = $stmt->fetch();

        $this->assertSame($ids['paciente_id'], (int) $cita['paciente_id']);
        $this->assertSame($ids['medico_id'], (int) $cita['medico_id']);
    }

    public function testLasFechasSeCalculanDinamicamenteEnAmericaBogota(): void
    {
        $this->assertSame('America/Bogota', Fixtures::timezone()->getName());

        $hoy = Fixtures::hoy();
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $hoy);
        $this->assertSame(
            (new DateTimeImmutable('today', Fixtures::timezone()))->format('Y-m-d'),
            $hoy
        );

        $ayer     = new DateTimeImmutable(Fixtures::fechaRelativa(-1));
        $manana   = new DateTimeImmutable(Fixtures::fechaRelativa(1));
        $enDosDias = new DateTimeImmutable(Fixtures::fechaRelativa(2));
        $hoyFecha = new DateTimeImmutable($hoy);

        $this->assertSame(1, (int) $ayer->diff($hoyFecha)->days);
        $this->assertSame(1, (int) $hoyFecha->diff($manana)->days);
        $this->assertSame(2, (int) $hoyFecha->diff($enDosDias)->days);

        // La cita por defecto se agenda para mañana y en estado Pendiente.
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $citaId     = Fixtures::crearCita($pacienteId, $medicoId);

        $stmt = TestDatabase::connection()->prepare('SELECT fecha, estado FROM citas WHERE id = :id');
        $stmt->execute([':id' => $citaId]);
        $cita = $stmt->fetch();

        $this->assertSame(Fixtures::fechaRelativa(1), (string) $cita['fecha']);
        $this->assertSame('Pendiente', $cita['estado']);
    }

    public function testCrearCitaConPacienteOMedicoInexistenteFalla(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Fixtures::crearCita(999999, 888888);
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerPaciente(int $id): array
    {
        $stmt = TestDatabase::connection()->prepare('SELECT * FROM pacientes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        $this->assertIsArray($row, 'El paciente creado debe existir en la base de pruebas.');

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerMedico(int $id): array
    {
        $stmt = TestDatabase::connection()->prepare('SELECT * FROM medicos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        $this->assertIsArray($row, 'El médico creado debe existir en la base de pruebas.');

        return $row;
    }

    private function contarExiste(string $tabla, int $id): int
    {
        $stmt = TestDatabase::connection()->prepare('SELECT COUNT(*) FROM `' . $tabla . '` WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}
