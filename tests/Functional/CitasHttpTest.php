<?php
declare(strict_types=1);

namespace Tests\Functional;

use DateTimeImmutable;
use PDO;
use Tests\Support\Fixtures;
use Tests\Support\HttpResponse;
use Tests\Support\TestDatabase;
use Tests\Support\WebTestCase;

/**
 * Pruebas funcionales HTTP del módulo de citas médicas.
 *
 * Cubren acceso y formularios, registro, validaciones, disponibilidad,
 * reprogramación, cancelación y cambio de estado sobre consultorio_medico_test.
 */
final class CitasHttpTest extends WebTestCase
{
    public function testListadoDeCitasResponde200YMuestraContenido(): void
    {
        Fixtures::crearCitaCompleta(
            ['nombres' => 'PacienteListaHttp', 'apellidos' => 'CitaHttp'],
            ['nombres' => 'MedicoListaHttp', 'apellidos' => 'CitaHttp', 'especialidad' => 'Cardiología'],
            ['dias' => 2, 'hora' => '09:00', 'motivo' => 'Motivo listado HTTP', 'estado' => 'Confirmada']
        );

        $response = $this->client->get('/citas');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('text/html', strtolower((string) $response->header('content-type')));

        $body = $response->body();
        $this->assertStringContainsString('Citas', $body);
        $this->assertStringContainsString('Registrar cita', $body);
        $this->assertStringContainsString('PacienteListaHttp', $body);
        $this->assertStringContainsString('MedicoListaHttp', $body);
        $this->assertStringContainsString('Cardiología', $body);
        $this->assertStringContainsString('Motivo listado HTTP', $body);
        $this->assertStringContainsString('Confirmada', $body);
    }

    public function testFormularioDeCreacionResponde200ConLosCamposRealesYSoloMedicosActivos(): void
    {
        Fixtures::crearPaciente(['nombres' => 'PacienteFormularioHttp']);
        Fixtures::crearMedico(['nombres' => 'MEDICO_FORM_ACTIVO', 'apellidos' => 'Formulario', 'estado' => 'Activo']);
        Fixtures::crearMedico(['nombres' => 'MEDICO_FORM_INACTIVO', 'apellidos' => 'Formulario', 'estado' => 'Inactivo']);

        $response = $this->client->get('/citas/crear');

        $this->assertSame(200, $response->status());
        $body = $response->body();

        $this->assertStringContainsString('Registrar cita', $body);
        $this->assertStringContainsString('/citas/guardar', $body);
        $this->assertStringContainsString('Asignado automáticamente al registrar la cita.', $body);

        foreach (['paciente_id', 'medico_id', 'fecha', 'hora', 'motivo'] as $campo) {
            $this->assertStringContainsString('name="' . $campo . '"', $body, "Falta el campo {$campo}.");
        }

        $this->assertStringContainsString('MEDICO_FORM_ACTIVO', $body);
        $this->assertStringNotContainsString('MEDICO_FORM_INACTIVO', $body);
        $this->assertStringContainsString('Solo se muestran médicos con estado Activo.', $body);
    }

    public function testFormularioDeEdicionResponde200ConDatosDeLaCita(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            ['nombres' => 'PacienteEdicionHttp'],
            ['nombres' => 'MedicoEdicionHttp'],
            ['dias' => 3, 'hora' => '11:30', 'motivo' => 'Motivo editable HTTP']
        );

        $response = $this->client->get('/citas/editar/' . $ids['cita_id']);

        $this->assertSame(200, $response->status());
        $body = $response->body();

        $this->assertStringContainsString('Reprogramar cita #' . $ids['cita_id'], $body);
        $this->assertStringContainsString('/citas/actualizar/' . $ids['cita_id'], $body);
        $this->assertStringContainsString('value="' . Fixtures::fechaRelativa(3) . '"', $body);
        $this->assertStringContainsString('value="11:30"', $body);
        $this->assertStringContainsString('Motivo editable HTTP', $body);
    }

    public function testDetalleDeCitaMuestraInformacionYRelaciones(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            ['nombres' => 'PacienteDetalleHttp', 'apellidos' => 'ApellidoPaciente', 'telefono' => '3005556677'],
            ['nombres' => 'MedicoDetalleHttp', 'apellidos' => 'ApellidoMedico', 'especialidad' => 'Pediatría'],
            ['dias' => 3, 'hora' => '15:45', 'motivo' => 'Consulta detalle HTTP', 'estado' => 'Confirmada']
        );

        $response = $this->client->get('/citas/ver/' . $ids['cita_id']);

        $this->assertSame(200, $response->status());
        $body = $response->body();

        $fechaEsperada = (new DateTimeImmutable(Fixtures::fechaRelativa(3)))->format('d/m/Y');

        foreach ([
            'Cita #' . $ids['cita_id'],
            'PacienteDetalleHttp',
            'MedicoDetalleHttp',
            'ApellidoMedico, MedicoDetalleHttp',
            'Pediatría',
            '3005556677',
            'Consulta detalle HTTP',
            'Confirmada',
            'Detalle de la cita',
            'Ver ficha',
            $fechaEsperada,
        ] as $texto) {
            $this->assertStringContainsString($texto, $body);
        }
    }

    public function testCitaInexistenteYRutaInexistenteResponden404(): void
    {
        $ver = $this->client->get('/citas/ver/999999');
        $this->assertSame(404, $ver->status());
        $this->assertStringContainsString('Cita no encontrada', $ver->body());
        $this->assertStringContainsString('La cita solicitada no existe o fue eliminada.', $ver->body());

        $editar = $this->client->get('/citas/editar/999999');
        $this->assertSame(404, $editar->status());
        $this->assertStringContainsString('Cita no encontrada', $editar->body());

        $this->assertSame(404, $this->client->post('/citas/actualizar/999999', [])->status());
        $this->assertSame(404, $this->client->post('/citas/cancelar/999999')->status());
        $this->assertSame(404, $this->client->post('/citas/estado/999999', ['estado' => 'Confirmada'])->status());

        $ruta = $this->client->get('/ruta-inexistente-citas');
        $this->assertSame(404, $ruta->status());
        $this->assertStringContainsString('Página no encontrada', $ruta->body());
    }

    public function testCrearCitaValidaRedirigePersisteConEstadoPendienteYFlash(): void
    {
        $pacienteId = Fixtures::crearPaciente(['nombres' => 'PacienteRegistroHttp']);
        $medicoId   = Fixtures::crearMedico(['nombres' => 'MedicoRegistroHttp']);
        $fecha      = Fixtures::fechaRelativa(5);

        $response = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '10:30',
            'motivo' => 'Primera cita HTTP',
        ]));

        $this->assertSame(302, $response->status());
        $this->assertTrue($response->isRedirect());

        $path = $this->pathFromLocation($response);
        $this->assertMatchesRegularExpression('#^/citas/ver/\d+$#', $path);

        $id   = (int) substr($path, strrpos($path, '/') + 1);
        $fila = $this->obtenerCita($id);

        $this->assertIsArray($fila);
        $this->assertSame($pacienteId, (int) $fila['paciente_id']);
        $this->assertSame($medicoId, (int) $fila['medico_id']);
        $this->assertSame($fecha, (string) $fila['fecha']);
        $this->assertSame('10:30', substr((string) $fila['hora'], 0, 5));
        $this->assertSame('Primera cita HTTP', $fila['motivo']);
        $this->assertSame('Pendiente', $fila['estado']);
        $this->assertSame(1, $this->contar('citas'));

        $detalle = $this->client->get($path);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Cita registrada correctamente con estado Pendiente.', $detalle->body());
        $this->assertStringContainsString('Primera cita HTTP', $detalle->body());

        $segundaVisita = $this->client->get($path);
        $this->assertStringNotContainsString('Cita registrada correctamente con estado Pendiente.', $segundaVisita->body());
    }

    public function testCamposObligatoriosVaciosDevuelven422(): void
    {
        $response = $this->client->post('/citas/guardar', [
            'paciente_id' => '',
            'medico_id'   => '',
            'fecha'       => '',
            'hora'        => '',
            'motivo'      => '',
        ]);

        $this->assertSame(422, $response->status());
        $this->assertNull($response->location());

        $body = $response->body();
        foreach ([
            'Selecciona el paciente.',
            'Selecciona el médico.',
            'La fecha es obligatoria.',
            'La hora es obligatoria.',
            'El motivo de la consulta es obligatorio.',
        ] as $mensaje) {
            $this->assertStringContainsString($mensaje, $body);
        }

        $this->assertSame(0, $this->contar('citas'));
    }

    public function testPacienteInexistenteEsRechazado(): void
    {
        $medicoId = Fixtures::crearMedico();

        $response = $this->client->post('/citas/guardar', $this->datosFormulario(999999, $medicoId));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString('El paciente seleccionado no existe.', $response->body());
        $this->assertSame(0, $this->contar('citas'));
    }

    public function testMedicoInexistenteEsRechazado(): void
    {
        $pacienteId = Fixtures::crearPaciente();

        $response = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, 999999));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString('El médico seleccionado no existe.', $response->body());
        $this->assertSame(0, $this->contar('citas'));
    }

    public function testMedicoInactivoEsRechazado(): void
    {
        $pacienteId    = Fixtures::crearPaciente();
        $medicoInactivo = Fixtures::crearMedico(['estado' => 'Inactivo']);

        $response = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoInactivo));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'No se pueden asignar citas a médicos inactivos.',
            $response->body()
        );
        $this->assertSame(0, $this->contar('citas'));
    }

    public function testFechaPasadaEsRechazadaAlCrear(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();

        $response = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha' => Fixtures::fechaRelativa(-1),
            'hora'  => '09:00',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'No se puede registrar una cita en una fecha u hora pasada.',
            $response->body()
        );
        $this->assertSame(0, $this->contar('citas'));
    }

    public function testDobleReservaMismoMedicoFechaYHoraEsRechazada(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(3);

        Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'estado' => 'Confirmada',
            'motivo' => 'Reserva existente',
        ]);

        $response = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Intento de doble reserva',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'El médico ya tiene una cita activa en esa fecha y hora.',
            $response->body()
        );
        $this->assertSame(1, $this->contar('citas'));
    }

    public function testDosMedicosDiferentesPuedenTenerCitasEnElMismoHorario(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medico1    = Fixtures::crearMedico();
        $medico2    = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(4);

        $primera = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medico1, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Médico uno',
        ]));
        $segunda = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medico2, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Médico dos',
        ]));

        $this->assertSame(302, $primera->status());
        $this->assertSame(302, $segunda->status());
        $this->assertNotSame($this->pathFromLocation($primera), $this->pathFromLocation($segunda));
        $this->assertSame(2, $this->contar('citas'));

        $sth = $this->pdo()->prepare('SELECT COUNT(*) FROM citas WHERE fecha = :fecha AND hora = :hora');
        $sth->execute([':fecha' => $fecha, ':hora' => '09:00:00']);
        $this->assertSame(2, (int) $sth->fetchColumn());
    }

    public function testHorarioDeCitaCanceladaPuedeReutilizarse(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(4);

        $canceladaId = Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'estado' => 'Cancelada',
            'motivo' => 'Cita cancelada previa',
        ]);

        $response = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Nueva cita en horario liberado',
        ]));

        $this->assertSame(302, $response->status());
        $this->assertSame(2, $this->contar('citas'));
        $this->assertSame('Cancelada', $this->obtenerCita($canceladaId)['estado']);

        $nuevaId = (int) substr($this->pathFromLocation($response), strrpos($this->pathFromLocation($response), '/') + 1);
        $this->assertSame('Pendiente', $this->obtenerCita($nuevaId)['estado']);
    }

    public function testHorarioOcupadoPorCitaActivaCreadaPorHttpEsRechazado(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(5);

        $primera = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '10:00',
            'motivo' => 'Cita que ocupa el horario',
        ]));
        $this->assertSame(302, $primera->status());

        $segunda = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '10:00',
            'motivo' => 'Intento sobre horario ocupado',
        ]));

        $this->assertSame(422, $segunda->status());
        $this->assertStringContainsString(
            'El médico ya tiene una cita activa en esa fecha y hora.',
            $segunda->body()
        );
        $this->assertSame(1, $this->contar('citas'));
    }

    public function testReprogramarCitaCorrectamente(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            [],
            [],
            ['dias' => 2, 'hora' => '09:00', 'motivo' => 'Motivo original', 'estado' => 'Pendiente']
        );

        $nuevaFecha = Fixtures::fechaRelativa(6);

        $response = $this->client->post('/citas/actualizar/' . $ids['cita_id'], $this->datosFormulario(
            $ids['paciente_id'],
            $ids['medico_id'],
            [
                'fecha'  => $nuevaFecha,
                'hora'   => '15:30',
                'motivo' => 'Reprogramada correctamente',
            ]
        ));

        $this->assertSame(302, $response->status());
        $this->assertSame('/citas/ver/' . $ids['cita_id'], $this->pathFromLocation($response));

        $fila = $this->obtenerCita($ids['cita_id']);
        $this->assertSame($nuevaFecha, (string) $fila['fecha']);
        $this->assertSame('15:30', substr((string) $fila['hora'], 0, 5));
        $this->assertSame('Reprogramada correctamente', $fila['motivo']);
        $this->assertSame('Pendiente', $fila['estado']);
        $this->assertSame(1, $this->contar('citas'));

        $detalle = $this->client->get('/citas/ver/' . $ids['cita_id']);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Cita actualizada correctamente.', $detalle->body());
    }

    public function testReprogramarAHorarioOcupadoEsRechazadoYConservaDatosOriginales(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(3);

        $citaA = Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Cita A',
            'estado' => 'Pendiente',
        ]);
        Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '11:00',
            'motivo' => 'Cita B',
            'estado' => 'Confirmada',
        ]);
        $original = $this->obtenerCita($citaA);

        $response = $this->client->post('/citas/actualizar/' . $citaA, $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '11:00',
            'motivo' => 'Intento sobre horario ocupado',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'El médico ya tiene una cita activa en esa fecha y hora.',
            $response->body()
        );

        $actual = $this->obtenerCita($citaA);
        $this->assertSame($original['fecha'], $actual['fecha']);
        $this->assertSame($original['hora'], $actual['hora']);
        $this->assertSame($original['motivo'], $actual['motivo']);
        $this->assertSame($original['estado'], $actual['estado']);
        $this->assertSame(2, $this->contar('citas'));
    }

    public function testEditarCitaConservandoSuPropioHorarioEsPermitido(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            [],
            [],
            ['dias' => 4, 'hora' => '10:00', 'motivo' => 'Motivo original', 'estado' => 'Pendiente']
        );

        $response = $this->client->post('/citas/actualizar/' . $ids['cita_id'], $this->datosFormulario(
            $ids['paciente_id'],
            $ids['medico_id'],
            [
                'fecha'  => Fixtures::fechaRelativa(4),
                'hora'   => '10:00',
                'motivo' => 'Mismo horario, nuevo motivo',
            ]
        ));

        $this->assertSame(302, $response->status());
        $this->assertSame('/citas/ver/' . $ids['cita_id'], $this->pathFromLocation($response));

        $fila = $this->obtenerCita($ids['cita_id']);
        $this->assertSame(Fixtures::fechaRelativa(4), (string) $fila['fecha']);
        $this->assertSame('10:00', substr((string) $fila['hora'], 0, 5));
        $this->assertSame('Mismo horario, nuevo motivo', $fila['motivo']);
        $this->assertSame(1, $this->contar('citas'));
    }

    public function testReprogramarAUnaFechaPasadaEsRechazado(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            [],
            [],
            ['dias' => 2, 'hora' => '09:00', 'motivo' => 'Motivo futuro original']
        );
        $original = $this->obtenerCita($ids['cita_id']);

        $response = $this->client->post('/citas/actualizar/' . $ids['cita_id'], $this->datosFormulario(
            $ids['paciente_id'],
            $ids['medico_id'],
            [
                'fecha'  => Fixtures::fechaRelativa(-1),
                'hora'   => '09:00',
                'motivo' => 'Intento al pasado',
            ]
        ));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'No se puede reprogramar la cita a una fecha u hora pasada.',
            $response->body()
        );

        $actual = $this->obtenerCita($ids['cita_id']);
        $this->assertSame($original['fecha'], $actual['fecha']);
        $this->assertSame($original['motivo'], $actual['motivo']);
    }

    public function testEditarCitaPasadaConservandoSuHorarioOriginalEsPermitido(): void
    {
        $ids = Fixtures::crearCitaCompleta(
            [],
            [],
            ['dias' => -3, 'hora' => '11:00', 'motivo' => 'Consulta pasada', 'estado' => 'Atendida']
        );

        $response = $this->client->post('/citas/actualizar/' . $ids['cita_id'], $this->datosFormulario(
            $ids['paciente_id'],
            $ids['medico_id'],
            [
                'fecha'  => Fixtures::fechaRelativa(-3),
                'hora'   => '11:00',
                'motivo' => 'Nota administrativa actualizada',
            ]
        ));

        $this->assertSame(302, $response->status());

        $fila = $this->obtenerCita($ids['cita_id']);
        $this->assertSame(Fixtures::fechaRelativa(-3), (string) $fila['fecha']);
        $this->assertSame('11:00', substr((string) $fila['hora'], 0, 5));
        $this->assertSame('Nota administrativa actualizada', $fila['motivo']);
        $this->assertSame('Atendida', $fila['estado']);
    }

    public function testCancelarCitaCambiaEstadoYRedirigeConFlash(): void
    {
        $ids = Fixtures::crearCitaCompleta([], [], ['dias' => 2, 'hora' => '09:00', 'estado' => 'Pendiente']);

        $response = $this->client->post('/citas/cancelar/' . $ids['cita_id']);

        $this->assertSame(302, $response->status());
        $this->assertSame('/citas/ver/' . $ids['cita_id'], $this->pathFromLocation($response));
        $this->assertSame('Cancelada', $this->obtenerCita($ids['cita_id'])['estado']);

        $detalle = $this->client->get('/citas/ver/' . $ids['cita_id']);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Cita cancelada correctamente. El horario quedó disponible.', $detalle->body());
        $this->assertStringContainsString('Esta cita está', $detalle->body());

        // Cancelar una cita ya cancelada informa sin cambiar nada.
        $segundoIntento = $this->client->post('/citas/cancelar/' . $ids['cita_id']);
        $this->assertSame(302, $segundoIntento->status());
        $detalle2 = $this->client->get('/citas/ver/' . $ids['cita_id']);
        $this->assertStringContainsString('La cita ya se encuentra cancelada.', $detalle2->body());
    }

    public function testCitaCanceladaLiberaElHorario(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(5);
        $citaId     = Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'estado' => 'Pendiente',
            'motivo' => 'Cita a cancelar',
        ]);

        $this->assertSame(302, $this->client->post('/citas/cancelar/' . $citaId)->status());
        $this->assertSame('Cancelada', $this->obtenerCita($citaId)['estado']);

        $nueva = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Nueva cita tras cancelar',
        ]));

        $this->assertSame(302, $nueva->status());
        $this->assertSame(2, $this->contar('citas'));

        $nuevaId = (int) substr($this->pathFromLocation($nueva), strrpos($this->pathFromLocation($nueva), '/') + 1);
        $this->assertSame('Pendiente', $this->obtenerCita($nuevaId)['estado']);
        $this->assertSame('Cancelada', $this->obtenerCita($citaId)['estado']);
    }

    public function testCambiarEstadoAConfirmada(): void
    {
        $ids = Fixtures::crearCitaCompleta([], [], ['dias' => 2, 'estado' => 'Pendiente']);

        $response = $this->client->post('/citas/estado/' . $ids['cita_id'], ['estado' => 'Confirmada']);

        $this->assertSame(302, $response->status());
        $this->assertSame('/citas/ver/' . $ids['cita_id'], $this->pathFromLocation($response));
        $this->assertSame('Confirmada', $this->obtenerCita($ids['cita_id'])['estado']);

        $detalle = $this->client->get('/citas/ver/' . $ids['cita_id']);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Estado de la cita actualizado a Confirmada.', $detalle->body());
        $this->assertStringContainsString('Confirmada', $detalle->body());
    }

    public function testCambiarEstadoAAtendida(): void
    {
        $ids = Fixtures::crearCitaCompleta([], [], ['dias' => -1, 'estado' => 'Confirmada']);

        $response = $this->client->post('/citas/estado/' . $ids['cita_id'], ['estado' => 'Atendida']);

        $this->assertSame(302, $response->status());
        $this->assertSame('Atendida', $this->obtenerCita($ids['cita_id'])['estado']);

        $detalle = $this->client->get('/citas/ver/' . $ids['cita_id']);
        $this->assertStringContainsString('Estado de la cita actualizado a Atendida.', $detalle->body());
    }

    public function testReactivarCitaCanceladaActualizaEstadoYBloqueaElHorario(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(4);
        $citaId     = Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'estado' => 'Pendiente',
            'motivo' => 'Cita a cancelar y reactivar',
        ]);

        $this->assertSame(302, $this->client->post('/citas/cancelar/' . $citaId)->status());
        $this->assertSame('Cancelada', $this->obtenerCita($citaId)['estado']);

        $reactivar = $this->client->post('/citas/estado/' . $citaId, ['estado' => 'Confirmada']);
        $this->assertSame(302, $reactivar->status());
        $this->assertSame('Confirmada', $this->obtenerCita($citaId)['estado']);

        $detalle = $this->client->get('/citas/ver/' . $citaId);
        $this->assertStringContainsString('Estado de la cita actualizado a Confirmada.', $detalle->body());

        // Al reactivarse, el horario vuelve a estar bloqueado.
        $intento = $this->client->post('/citas/guardar', $this->datosFormulario($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'motivo' => 'Intento tras reactivación',
        ]));
        $this->assertSame(422, $intento->status());
        $this->assertStringContainsString('El médico ya tiene una cita activa en esa fecha y hora.', $intento->body());
        $this->assertSame(1, $this->contar('citas'));
    }

    public function testReactivarCitaCanceladaConHorarioOcupadoEsRechazada(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medicoId   = Fixtures::crearMedico();
        $fecha      = Fixtures::fechaRelativa(5);

        $cancelada = Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'estado' => 'Cancelada',
            'motivo' => 'Cancelada con horario ocupado',
        ]);
        Fixtures::crearCita($pacienteId, $medicoId, [
            'fecha'  => $fecha,
            'hora'   => '09:00',
            'estado' => 'Pendiente',
            'motivo' => 'Cita activa en el mismo horario',
        ]);

        $response = $this->client->post('/citas/estado/' . $cancelada, ['estado' => 'Confirmada']);

        $this->assertSame(302, $response->status());
        $this->assertSame('/citas/ver/' . $cancelada, $this->pathFromLocation($response));
        $this->assertSame('Cancelada', $this->obtenerCita($cancelada)['estado']);

        $detalle = $this->client->get('/citas/ver/' . $cancelada);
        $this->assertStringContainsString(
            'No se puede reactivar la cita: el horario ya está ocupado por otra cita activa.',
            $detalle->body()
        );
        $this->assertSame(2, $this->contar('citas'));
    }

    public function testReactivarCitaCanceladaConMedicoInactivoEsRechazada(): void
    {
        $pacienteId = Fixtures::crearPaciente();
        $medico     = Fixtures::crearMedico(['estado' => 'Inactivo']);

        $cancelada = Fixtures::crearCita($pacienteId, $medico, [
            'dias'   => 3,
            'hora'   => '09:00',
            'estado' => 'Cancelada',
            'motivo' => 'Cancelada con médico inactivo',
        ]);

        $response = $this->client->post('/citas/estado/' . $cancelada, ['estado' => 'Confirmada']);

        $this->assertSame(302, $response->status());
        $this->assertSame('Cancelada', $this->obtenerCita($cancelada)['estado']);

        $detalle = $this->client->get('/citas/ver/' . $cancelada);
        $this->assertStringContainsString(
            'No se puede reactivar la cita: el médico está inactivo.',
            $detalle->body()
        );
    }

    public function testCambiarEstadoInvalidoMuestraFlashDeError(): void
    {
        $ids = Fixtures::crearCitaCompleta([], [], ['estado' => 'Pendiente']);

        $response = $this->client->post('/citas/estado/' . $ids['cita_id'], ['estado' => 'EstadoInvalido']);

        $this->assertSame(302, $response->status());
        $this->assertSame('/citas/ver/' . $ids['cita_id'], $this->pathFromLocation($response));
        $this->assertSame('Pendiente', $this->obtenerCita($ids['cita_id'])['estado']);

        $detalle = $this->client->get('/citas/ver/' . $ids['cita_id']);
        $this->assertStringContainsString('Selecciona un estado válido.', $detalle->body());
    }

    public function testGetCancelarYGetEstadoNoEjecutanCambios(): void
    {
        $ids = Fixtures::crearCitaCompleta([], [], ['dias' => 2, 'estado' => 'Pendiente']);

        $getCancelar = $this->client->get('/citas/cancelar/' . $ids['cita_id']);
        $this->assertSame(302, $getCancelar->status());
        $this->assertSame('/citas/ver/' . $ids['cita_id'], $this->pathFromLocation($getCancelar));
        $this->assertSame('Pendiente', $this->obtenerCita($ids['cita_id'])['estado']);

        $getEstado = $this->client->get('/citas/estado/' . $ids['cita_id']);
        $this->assertSame(302, $getEstado->status());
        $this->assertSame('/citas/ver/' . $ids['cita_id'], $this->pathFromLocation($getEstado));
        $this->assertSame('Pendiente', $this->obtenerCita($ids['cita_id'])['estado']);
    }

    /**
     * Nombres reales de los campos del formulario de citas.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, string>
     */
    private function datosFormulario(int $pacienteId, int $medicoId, array $overrides = []): array
    {
        return array_merge([
            'paciente_id' => (string) $pacienteId,
            'medico_id'   => (string) $medicoId,
            'fecha'       => Fixtures::fechaRelativa(2),
            'hora'        => '09:00',
            'motivo'      => 'Motivo de prueba HTTP',
        ], $overrides);
    }

    private function pathFromLocation(HttpResponse $response): string
    {
        $location = $response->location();
        $this->assertNotNull($location, 'La respuesta de redirección debe incluir cabecera Location.');

        $path = parse_url($location, PHP_URL_PATH);
        $this->assertIsString($path);

        return $path;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function obtenerCita(int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM citas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    private function contar(string $tabla): int
    {
        return (int) $this->pdo()->query('SELECT COUNT(*) FROM `' . $tabla . '`')->fetchColumn();
    }

    private function pdo(): PDO
    {
        return TestDatabase::connection();
    }
}
