<?php
declare(strict_types=1);

namespace Tests\Functional;

use PDO;
use Tests\Support\Fixtures;
use Tests\Support\HttpResponse;
use Tests\Support\TestDatabase;
use Tests\Support\WebTestCase;

/**
 * Pruebas funcionales HTTP del módulo de médicos.
 *
 * Verifican controlador, rutas, validaciones, redirecciones, sesión/flash,
 * vistas y persistencia sobre consultorio_medico_test.
 */
final class MedicosHttpTest extends WebTestCase
{
    public function testListadoDeMedicosResponde200YMuestraContenido(): void
    {
        Fixtures::crearMedico([
            'nombres'   => 'ListadoMedicoHttp',
            'apellidos' => 'Prueba',
        ]);

        $response = $this->client->get('/medicos');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('text/html', strtolower((string) $response->header('content-type')));

        $body = $response->body();
        $this->assertStringContainsString('Médicos', $body);
        $this->assertStringContainsString('Registrar médico', $body);
        $this->assertStringContainsString('ListadoMedicoHttp', $body);
    }

    public function testFormularioDeCreacionResponde200ConLosCamposReales(): void
    {
        $response = $this->client->get('/medicos/crear');

        $this->assertSame(200, $response->status());
        $body = $response->body();

        $this->assertStringContainsString('Registrar médico', $body);
        $this->assertStringContainsString('/medicos/guardar', $body);

        foreach ([
            'documento',
            'nombres',
            'apellidos',
            'especialidad',
            'telefono',
            'estado',
            'email',
            'direccion',
        ] as $campo) {
            $this->assertStringContainsString('name="' . $campo . '"', $body, "Falta el campo {$campo}.");
        }
    }

    public function testRegistrarMedicoCorrectamenteRedirigePersisteYUsaFlash(): void
    {
        $documento = 'MHTTP-' . strtoupper(bin2hex(random_bytes(4)));
        $datos = $this->datosFormulario([
            'documento'    => $documento,
            'nombres'      => 'Registro',
            'apellidos'    => 'Medico',
            'especialidad' => 'Cardiología',
        ]);

        $response = $this->client->post('/medicos/guardar', $datos);

        $this->assertSame(302, $response->status());
        $this->assertTrue($response->isRedirect());

        $path = $this->pathFromLocation($response);
        $this->assertMatchesRegularExpression('#^/medicos/ver/\d+$#', $path);

        $id   = (int) substr($path, strrpos($path, '/') + 1);
        $fila = $this->obtenerMedico($id);

        $this->assertIsArray($fila);
        $this->assertSame($documento, $fila['documento']);
        $this->assertSame('Registro', $fila['nombres']);
        $this->assertSame('Medico', $fila['apellidos']);
        $this->assertSame('Cardiología', $fila['especialidad']);
        $this->assertSame('3101234567', $fila['telefono']);
        $this->assertSame('medico.http@fixtures.test', $fila['email']);
        $this->assertSame('Activo', $fila['estado']);
        $this->assertSame(1, $this->contar('medicos'));

        $detalle = $this->client->get($path);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Médico registrado correctamente.', $detalle->body());
        $this->assertStringContainsString('Registro', $detalle->body());

        $segundaVisita = $this->client->get($path);
        $this->assertSame(200, $segundaVisita->status());
        $this->assertStringNotContainsString('Médico registrado correctamente.', $segundaVisita->body());
    }

    public function testDocumentoDuplicadoEsRechazadoCon422(): void
    {
        $documento = 'MHTTP-DUP-' . strtoupper(bin2hex(random_bytes(3)));
        Fixtures::crearMedico(['documento' => $documento, 'nombres' => 'Original']);

        $response = $this->client->post('/medicos/guardar', $this->datosFormulario([
            'documento' => $documento,
            'nombres'   => 'Duplicado',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertNull($response->location());
        $this->assertStringContainsString(
            'Ya existe un médico registrado con este documento.',
            $response->body()
        );
        $this->assertSame(1, $this->contar('medicos'));
    }

    public function testCamposObligatoriosVaciosDevuelven422(): void
    {
        $response = $this->client->post('/medicos/guardar', [
            'documento'    => '',
            'nombres'      => '',
            'apellidos'    => '',
            'especialidad' => '',
            'telefono'     => '',
            'estado'       => '',
            'email'        => '',
            'direccion'    => '',
        ]);

        $this->assertSame(422, $response->status());
        $body = $response->body();

        foreach ([
            'El número de documento es obligatorio.',
            'Los nombres son obligatorios.',
            'Los apellidos son obligatorios.',
            'La especialidad es obligatoria.',
            'El teléfono es obligatorio.',
            'El correo electrónico es obligatorio.',
            'Selecciona un estado válido.',
        ] as $mensaje) {
            $this->assertStringContainsString($mensaje, $body);
        }

        $this->assertSame(0, $this->contar('medicos'));
    }

    public function testCorreoConFormatoInvalidoDevuelve422(): void
    {
        $response = $this->client->post('/medicos/guardar', $this->datosFormulario([
            'email' => 'correo-invalido',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'El correo electrónico no tiene un formato válido.',
            $response->body()
        );
        $this->assertSame(0, $this->contar('medicos'));
    }

    public function testDetalleDeMedicoMuestraSuInformacion(): void
    {
        $id = Fixtures::crearMedico([
            'documento'    => 'MDET-HTTP-01',
            'nombres'      => 'Diana',
            'apellidos'    => 'Detalle',
            'especialidad' => 'Pediatría',
            'telefono'     => '3109998877',
            'email'        => 'diana.detalle@fixtures.test',
            'direccion'    => 'Carrera 5 #10-20, Ibagué',
            'estado'       => 'Activo',
        ]);

        $response = $this->client->get('/medicos/ver/' . $id);

        $this->assertSame(200, $response->status());
        $body = $response->body();

        foreach ([
            'Diana Detalle',
            'MDET-HTTP-01',
            'Pediatría',
            '3109998877',
            'diana.detalle@fixtures.test',
            'Carrera 5 #10-20, Ibagué',
            'Información profesional',
        ] as $texto) {
            $this->assertStringContainsString($texto, $body);
        }
    }

    public function testEditarMedicoActualizaDatosYRedirigeConFlash(): void
    {
        $id = Fixtures::crearMedico([
            'documento' => 'MEDIT-HTTP-01',
            'nombres'   => 'Antes',
            'apellidos' => 'Medico',
        ]);

        $formulario = $this->client->get('/medicos/editar/' . $id);
        $this->assertSame(200, $formulario->status());
        $this->assertStringContainsString('Editar médico', $formulario->body());
        $this->assertStringContainsString('/medicos/actualizar/' . $id, $formulario->body());

        $response = $this->client->post('/medicos/actualizar/' . $id, $this->datosFormulario([
            'documento'    => 'MEDIT-HTTP-01',
            'nombres'      => 'Después',
            'apellidos'    => 'Medico Actualizado',
            'especialidad' => 'Neurología',
            'telefono'     => '3201112233',
            'email'        => 'despues.medico@fixtures.test',
            'direccion'    => 'Nueva dirección, Ibagué',
            'estado'       => 'Activo',
        ]));

        $this->assertSame(302, $response->status());
        $this->assertSame('/medicos/ver/' . $id, $this->pathFromLocation($response));

        $fila = $this->obtenerMedico($id);
        $this->assertIsArray($fila);
        $this->assertSame('Después', $fila['nombres']);
        $this->assertSame('Medico Actualizado', $fila['apellidos']);
        $this->assertSame('Neurología', $fila['especialidad']);
        $this->assertSame('3201112233', $fila['telefono']);
        $this->assertSame('despues.medico@fixtures.test', $fila['email']);
        $this->assertSame(1, $this->contar('medicos'));

        $detalle = $this->client->get('/medicos/ver/' . $id);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Médico actualizado correctamente.', $detalle->body());
    }

    public function testActualizarConDocumentoDeOtroMedicoEsRechazado(): void
    {
        $medico1 = Fixtures::crearMedico(['documento' => 'MEDIT-DUP-HTTP-1', 'nombres' => 'Uno']);
        Fixtures::crearMedico(['documento' => 'MEDIT-DUP-HTTP-2', 'nombres' => 'Dos']);

        $response = $this->client->post('/medicos/actualizar/' . $medico1, $this->datosFormulario([
            'documento' => 'MEDIT-DUP-HTTP-2',
            'nombres'   => 'Intento',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'Ya existe un médico registrado con este documento.',
            $response->body()
        );

        $fila = $this->obtenerMedico($medico1);
        $this->assertSame('MEDIT-DUP-HTTP-1', $fila['documento']);
        $this->assertSame('Uno', $fila['nombres']);
        $this->assertSame(2, $this->contar('medicos'));
    }

    public function testBuscarMedicosPorNombreYEspecialidad(): void
    {
        Fixtures::crearMedico([
            'documento'    => 'MBUS-HTTP-001',
            'nombres'      => 'BuscadoMedicoHttp',
            'apellidos'    => 'Cardio',
            'especialidad' => 'Cardiología',
        ]);
        Fixtures::crearMedico([
            'documento'    => 'MBUS-HTTP-002',
            'nombres'      => 'OtroMedicoHttp',
            'apellidos'    => 'Pediatra',
            'especialidad' => 'Pediatría',
        ]);

        $porNombre = $this->client->get('/medicos', ['q' => 'BuscadoMedicoHttp']);
        $this->assertSame(200, $porNombre->status());
        $this->assertStringContainsString('BuscadoMedicoHttp', $porNombre->body());
        $this->assertStringNotContainsString('OtroMedicoHttp', $porNombre->body());

        $porEspecialidad = $this->client->get('/medicos', ['q' => 'Cardiolog']);
        $this->assertSame(200, $porEspecialidad->status());
        $this->assertStringContainsString('BuscadoMedicoHttp', $porEspecialidad->body());
        $this->assertStringNotContainsString('OtroMedicoHttp', $porEspecialidad->body());

        $porOtraEspecialidad = $this->client->get('/medicos', ['q' => 'Pediatr']);
        $this->assertSame(200, $porOtraEspecialidad->status());
        $this->assertStringContainsString('OtroMedicoHttp', $porOtraEspecialidad->body());
        $this->assertStringNotContainsString('BuscadoMedicoHttp', $porOtraEspecialidad->body());

        $sinResultados = $this->client->get('/medicos', ['q' => 'NO-EXISTE-HTTP']);
        $this->assertSame(200, $sinResultados->status());
        $this->assertStringContainsString('No se encontraron médicos', $sinResultados->body());
    }

    public function testCambiarEstadoAInactivoActualizaPersistencia(): void
    {
        $id = Fixtures::crearMedico([
            'documento' => 'MEST-HTTP-01',
            'nombres'   => 'Estado',
            'apellidos' => 'Medico',
            'estado'    => 'Activo',
        ]);
        $base = $this->obtenerMedico($id);

        $response = $this->client->post('/medicos/actualizar/' . $id, $this->datosFormulario([
            'documento'    => $base['documento'],
            'nombres'      => $base['nombres'],
            'apellidos'    => $base['apellidos'],
            'especialidad' => $base['especialidad'],
            'telefono'     => $base['telefono'],
            'email'        => $base['email'],
            'direccion'    => (string) ($base['direccion'] ?? ''),
            'estado'       => 'Inactivo',
        ]));

        $this->assertSame(302, $response->status());
        $this->assertSame('Inactivo', $this->obtenerMedico($id)['estado']);

        $detalle = $this->client->get('/medicos/ver/' . $id);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Inactivo', $detalle->body());
        $this->assertStringContainsString('Médico actualizado correctamente.', $detalle->body());
    }

    public function testMedicoInactivoNoApareceEnElSelectorDeMedicosActivos(): void
    {
        Fixtures::crearMedico([
            'nombres'   => 'MEDICO_ACTIVO_HTTP',
            'apellidos' => 'Disponible',
            'estado'    => 'Activo',
        ]);
        Fixtures::crearMedico([
            'nombres'   => 'MEDICO_INACTIVO_HTTP',
            'apellidos' => 'NoDisponible',
            'estado'    => 'Inactivo',
        ]);

        // El formulario de citas consulta Medico::listarActivos() para su selector.
        $response = $this->client->get('/citas/crear');

        $this->assertSame(200, $response->status());
        $body = $response->body();
        $this->assertStringContainsString('MEDICO_ACTIVO_HTTP', $body);
        $this->assertStringNotContainsString('MEDICO_INACTIVO_HTTP', $body);
        $this->assertStringContainsString('Solo se muestran médicos con estado Activo.', $body);
    }

    public function testReactivarMedicoActualizaEstadoYVuelveAEstarDisponible(): void
    {
        $id = Fixtures::crearMedico([
            'documento' => 'MREACT-HTTP-01',
            'nombres'   => 'MEDICO_REACTIVADO_HTTP',
            'apellidos' => 'Reactivar',
            'estado'    => 'Inactivo',
        ]);
        $base = $this->obtenerMedico($id);

        $response = $this->client->post('/medicos/actualizar/' . $id, $this->datosFormulario([
            'documento'    => $base['documento'],
            'nombres'      => $base['nombres'],
            'apellidos'    => $base['apellidos'],
            'especialidad' => $base['especialidad'],
            'telefono'     => $base['telefono'],
            'email'        => $base['email'],
            'direccion'    => (string) ($base['direccion'] ?? ''),
            'estado'       => 'Activo',
        ]));

        $this->assertSame(302, $response->status());
        $this->assertSame('Activo', $this->obtenerMedico($id)['estado']);

        $detalle = $this->client->get('/medicos/ver/' . $id);
        $this->assertStringContainsString('Médico actualizado correctamente.', $detalle->body());

        $citasCrear = $this->client->get('/citas/crear');
        $this->assertSame(200, $citasCrear->status());
        $this->assertStringContainsString('MEDICO_REACTIVADO_HTTP', $citasCrear->body());
    }

    public function testEliminarMedicoSinCitasLoEliminaYRedirigeConFlash(): void
    {
        $id = Fixtures::crearMedico(['nombres' => 'Eliminar']);

        $response = $this->client->post('/medicos/eliminar/' . $id);

        $this->assertSame(302, $response->status());
        $this->assertSame('/medicos', $this->pathFromLocation($response));
        $this->assertSame(0, $this->contar('medicos'));
        $this->assertNull($this->obtenerMedico($id));

        $listado = $this->client->get('/medicos');
        $this->assertSame(200, $listado->status());
        $this->assertStringContainsString('Médico eliminado correctamente.', $listado->body());
    }

    public function testEliminarMedicoConCitasResponde500PorExcepcionPdoNoControlada(): void
    {
        $ids = Fixtures::crearCitaCompleta();

        // DEFECTO CONOCIDO (no corregido en esta etapa):
        // Esperado: redirección con mensaje flash amigable indicando que el médico tiene citas.
        // Observado: HTTP 500 por PDOException de la FK ON DELETE RESTRICT no capturada.
        $response = $this->client->post('/medicos/eliminar/' . $ids['medico_id']);

        $this->assertSame(500, $response->status());
        $this->assertStringContainsString('Error interno del servidor', $response->body());

        $this->assertNotNull($this->obtenerMedico($ids['medico_id']));
        $this->assertSame(1, $this->contar('medicos'));
        $this->assertSame(1, $this->contar('citas'));
    }

    public function testMedicoInexistenteResponde404EnSusRutas(): void
    {
        $ver = $this->client->get('/medicos/ver/999999');
        $this->assertSame(404, $ver->status());
        $this->assertStringContainsString('Médico no encontrado', $ver->body());
        $this->assertStringContainsString('El médico solicitado no existe o fue eliminado.', $ver->body());

        $editar = $this->client->get('/medicos/editar/999999');
        $this->assertSame(404, $editar->status());
        $this->assertStringContainsString('Médico no encontrado', $editar->body());

        $actualizar = $this->client->post('/medicos/actualizar/999999', $this->datosFormulario());
        $this->assertSame(404, $actualizar->status());

        $eliminar = $this->client->post('/medicos/eliminar/999999');
        $this->assertSame(404, $eliminar->status());
    }

    public function testRutaInexistenteDeMedicosResponde404(): void
    {
        $response = $this->client->get('/ruta-inexistente-medicos');

        $this->assertSame(404, $response->status());
        $this->assertStringContainsString('Página no encontrada', $response->body());
    }

    public function testGetEliminarNoEjecutaLaEliminacionSoloRedirige(): void
    {
        $id = Fixtures::crearMedico();

        $response = $this->client->get('/medicos/eliminar/' . $id);

        $this->assertSame(302, $response->status());
        $this->assertSame('/medicos', $this->pathFromLocation($response));
        $this->assertNotNull($this->obtenerMedico($id));
        $this->assertSame(1, $this->contar('medicos'));
    }

    /**
     * Nombres reales de los campos del formulario de médicos.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, string>
     */
    private function datosFormulario(array $overrides = []): array
    {
        return array_merge([
            'documento'    => 'MHTTP-' . strtoupper(bin2hex(random_bytes(4))),
            'nombres'      => 'Medico Http',
            'apellidos'    => 'Prueba',
            'especialidad' => 'Medicina general',
            'telefono'     => '3101234567',
            'estado'       => 'Activo',
            'email'        => 'medico.http@fixtures.test',
            'direccion'    => 'Carrera 1 #2-3, Ibagué',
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
    private function obtenerMedico(int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM medicos WHERE id = :id LIMIT 1');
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
