<?php
declare(strict_types=1);

namespace Tests\Functional;

use PDO;
use Tests\Support\Fixtures;
use Tests\Support\HttpResponse;
use Tests\Support\TestDatabase;
use Tests\Support\WebTestCase;

/**
 * Pruebas funcionales HTTP del módulo de pacientes.
 *
 * Verifican controlador, rutas, validaciones, redirecciones, sesión/flash,
 * vistas y persistencia sobre consultorio_medico_test.
 */
final class PacientesHttpTest extends WebTestCase
{
    public function testListadoDePacientesResponde200YMuestraContenido(): void
    {
        Fixtures::crearPaciente([
            'nombres'   => 'ListadoHttp',
            'apellidos' => 'Paciente',
        ]);

        $response = $this->client->get('/pacientes');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('text/html', strtolower((string) $response->header('content-type')));

        $body = $response->body();
        $this->assertStringContainsString('Pacientes', $body);
        $this->assertStringContainsString('Registrar paciente', $body);
        $this->assertStringContainsString('ListadoHttp', $body);
    }

    public function testFormularioDeCreacionResponde200ConLosCamposReales(): void
    {
        $response = $this->client->get('/pacientes/crear');

        $this->assertSame(200, $response->status());
        $body = $response->body();

        $this->assertStringContainsString('Registrar paciente', $body);
        $this->assertStringContainsString('/pacientes/guardar', $body);

        foreach ([
            'tipo_documento',
            'documento',
            'nombres',
            'apellidos',
            'fecha_nacimiento',
            'genero',
            'telefono',
            'email',
            'direccion',
            'alergias',
        ] as $campo) {
            $this->assertStringContainsString('name="' . $campo . '"', $body, "Falta el campo {$campo}.");
        }
    }

    public function testRegistrarPacienteCorrectamenteRedirigePersisteYUsaFlash(): void
    {
        $documento = 'HTTP-' . strtoupper(bin2hex(random_bytes(4)));
        $datos = $this->datosFormulario([
            'documento' => $documento,
            'nombres'   => 'Registro',
            'apellidos' => 'Correcto',
        ]);

        $response = $this->client->post('/pacientes/guardar', $datos);

        $this->assertSame(302, $response->status());
        $this->assertTrue($response->isRedirect());

        $path = $this->pathFromLocation($response);
        $this->assertMatchesRegularExpression('#^/pacientes/ver/\d+$#', $path);

        $id = (int) substr($path, strrpos($path, '/') + 1);
        $fila = $this->obtenerPaciente($id);

        $this->assertIsArray($fila);
        $this->assertSame($documento, $fila['documento']);
        $this->assertSame('Registro', $fila['nombres']);
        $this->assertSame('Correcto', $fila['apellidos']);
        $this->assertSame('1990-05-15', $fila['fecha_nacimiento']);
        $this->assertSame('Femenino', $fila['genero']);
        $this->assertSame('3001234567', $fila['telefono']);
        $this->assertSame('http.paciente@fixtures.test', $fila['email']);
        $this->assertSame(1, $this->contar('pacientes'));

        // Seguir la redirección con la misma sesión debe mostrar el mensaje flash.
        $detalle = $this->client->get($path);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Paciente registrado correctamente.', $detalle->body());
        $this->assertStringContainsString('Registro', $detalle->body());

        // El flash se consume una sola vez.
        $segundaVisita = $this->client->get($path);
        $this->assertSame(200, $segundaVisita->status());
        $this->assertStringNotContainsString('Paciente registrado correctamente.', $segundaVisita->body());
    }

    public function testDocumentoDuplicadoEsRechazadoCon422(): void
    {
        $documento = 'HTTP-DUP-' . strtoupper(bin2hex(random_bytes(3)));
        Fixtures::crearPaciente(['documento' => $documento, 'nombres' => 'Original']);

        $response = $this->client->post('/pacientes/guardar', $this->datosFormulario([
            'documento' => $documento,
            'nombres'   => 'Duplicado',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertNull($response->location());
        $this->assertStringContainsString(
            'Ya existe un paciente registrado con este documento.',
            $response->body()
        );
        $this->assertSame(1, $this->contar('pacientes'));
    }

    public function testCamposObligatoriosVaciosDevuelven422(): void
    {
        $response = $this->client->post('/pacientes/guardar', [
            'tipo_documento'   => '',
            'documento'        => '',
            'nombres'          => '',
            'apellidos'        => '',
            'fecha_nacimiento' => '',
            'genero'           => '',
            'telefono'         => '',
            'email'            => '',
            'direccion'        => '',
            'alergias'         => '',
        ]);

        $this->assertSame(422, $response->status());
        $body = $response->body();

        foreach ([
            'Selecciona un tipo de documento válido.',
            'El número de documento es obligatorio.',
            'Los nombres son obligatorios.',
            'Los apellidos son obligatorios.',
            'La fecha de nacimiento es obligatoria.',
            'Selecciona un género válido.',
            'El teléfono es obligatorio.',
        ] as $mensaje) {
            $this->assertStringContainsString($mensaje, $body);
        }

        $this->assertSame(0, $this->contar('pacientes'));
    }

    public function testFormatosInvalidosDevuelven422(): void
    {
        $response = $this->client->post('/pacientes/guardar', $this->datosFormulario([
            'documento'        => 'ab',
            'nombres'          => 'A',
            'apellidos'        => 'B',
            'fecha_nacimiento' => Fixtures::fechaRelativa(1),
            'genero'           => 'Invalido',
            'telefono'         => '12',
            'email'            => 'correo-invalido',
        ]));

        $this->assertSame(422, $response->status());
        $body = $response->body();

        foreach ([
            'El documento debe tener entre 4 y 20 caracteres',
            'Los nombres deben tener entre 2 y 100 caracteres.',
            'Los apellidos deben tener entre 2 y 100 caracteres.',
            'La fecha de nacimiento no puede ser futura.',
            'Selecciona un género válido.',
            'El teléfono debe tener entre 7 y 20 caracteres válidos.',
            'El correo electrónico no tiene un formato válido.',
        ] as $mensaje) {
            $this->assertStringContainsString($mensaje, $body);
        }

        $this->assertSame(0, $this->contar('pacientes'));
    }

    public function testDetalleDePacienteMuestraSuInformacion(): void
    {
        $id = Fixtures::crearPaciente([
            'documento' => 'DET-HTTP-01',
            'nombres'   => 'Lucía',
            'apellidos' => 'Detalle',
            'telefono'  => '3009998877',
            'email'     => 'lucia.detalle@fixtures.test',
            'direccion' => 'Calle 9 #8-7, Ibagué',
            'alergias'  => 'Polen',
        ]);

        $response = $this->client->get('/pacientes/ver/' . $id);

        $this->assertSame(200, $response->status());
        $body = $response->body();

        foreach ([
            'Lucía Detalle',
            'DET-HTTP-01',
            '3009998877',
            'lucia.detalle@fixtures.test',
            'Calle 9 #8-7, Ibagué',
            'Polen',
            'Información personal',
        ] as $texto) {
            $this->assertStringContainsString($texto, $body);
        }
    }

    public function testEditarPacienteActualizaDatosYRedirigeConFlash(): void
    {
        $id = Fixtures::crearPaciente([
            'documento' => 'EDIT-HTTP-01',
            'nombres'   => 'Antes',
            'apellidos' => 'Apellido',
        ]);

        $formulario = $this->client->get('/pacientes/editar/' . $id);
        $this->assertSame(200, $formulario->status());
        $this->assertStringContainsString('Editar paciente', $formulario->body());
        $this->assertStringContainsString('/pacientes/actualizar/' . $id, $formulario->body());

        $response = $this->client->post('/pacientes/actualizar/' . $id, $this->datosFormulario([
            'documento' => 'EDIT-HTTP-01',
            'nombres'   => 'Después',
            'apellidos' => 'Actualizado',
            'telefono'  => '3201112233',
            'email'     => 'despues@fixtures.test',
            'direccion' => 'Nueva dirección, Ibagué',
            'alergias'  => 'Ninguna',
        ]));

        $this->assertSame(302, $response->status());
        $this->assertSame('/pacientes/ver/' . $id, $this->pathFromLocation($response));

        $fila = $this->obtenerPaciente($id);
        $this->assertIsArray($fila);
        $this->assertSame('Después', $fila['nombres']);
        $this->assertSame('Actualizado', $fila['apellidos']);
        $this->assertSame('3201112233', $fila['telefono']);
        $this->assertSame('despues@fixtures.test', $fila['email']);
        $this->assertSame('Nueva dirección, Ibagué', $fila['direccion']);
        $this->assertSame(1, $this->contar('pacientes'));

        $detalle = $this->client->get('/pacientes/ver/' . $id);
        $this->assertSame(200, $detalle->status());
        $this->assertStringContainsString('Paciente actualizado correctamente.', $detalle->body());
    }

    public function testActualizarConDocumentoDeOtroPacienteEsRechazado(): void
    {
        $paciente1 = Fixtures::crearPaciente(['documento' => 'EDIT-DUP-HTTP-1', 'nombres' => 'Uno']);
        Fixtures::crearPaciente(['documento' => 'EDIT-DUP-HTTP-2', 'nombres' => 'Dos']);

        $response = $this->client->post('/pacientes/actualizar/' . $paciente1, $this->datosFormulario([
            'documento' => 'EDIT-DUP-HTTP-2',
            'nombres'   => 'Intento',
        ]));

        $this->assertSame(422, $response->status());
        $this->assertStringContainsString(
            'Ya existe un paciente registrado con este documento.',
            $response->body()
        );

        $fila = $this->obtenerPaciente($paciente1);
        $this->assertSame('EDIT-DUP-HTTP-1', $fila['documento']);
        $this->assertSame('Uno', $fila['nombres']);
        $this->assertSame(2, $this->contar('pacientes'));
    }

    public function testBuscarPacientesPorDocumentoYNombre(): void
    {
        Fixtures::crearPaciente([
            'documento' => 'BUSQ-HTTP-001',
            'nombres'   => 'MarianaHttp',
            'apellidos' => 'BuscadaHttp',
        ]);
        Fixtures::crearPaciente([
            'documento' => 'BUSQ-HTTP-002',
            'nombres'   => 'JuliánHttp',
            'apellidos' => 'OtroHttp',
        ]);

        $porDocumento = $this->client->get('/pacientes', ['q' => 'BUSQ-HTTP-001']);
        $this->assertSame(200, $porDocumento->status());
        $this->assertStringContainsString('BUSQ-HTTP-001', $porDocumento->body());
        $this->assertStringContainsString('MarianaHttp', $porDocumento->body());
        $this->assertStringNotContainsString('BUSQ-HTTP-002', $porDocumento->body());
        $this->assertStringNotContainsString('JuliánHttp', $porDocumento->body());

        $porNombre = $this->client->get('/pacientes', ['q' => 'BuscadaHttp']);
        $this->assertSame(200, $porNombre->status());
        $this->assertStringContainsString('MarianaHttp', $porNombre->body());
        $this->assertStringNotContainsString('JuliánHttp', $porNombre->body());

        $sinResultados = $this->client->get('/pacientes', ['q' => 'NO-EXISTE-HTTP']);
        $this->assertSame(200, $sinResultados->status());
        $this->assertStringContainsString('No se encontraron pacientes', $sinResultados->body());
    }

    public function testEliminarPacienteSinCitasLoEliminaYRedirigeConFlash(): void
    {
        $id = Fixtures::crearPaciente(['nombres' => 'Eliminar']);

        $response = $this->client->post('/pacientes/eliminar/' . $id);

        $this->assertSame(302, $response->status());
        $this->assertSame('/pacientes', $this->pathFromLocation($response));
        $this->assertSame(0, $this->contar('pacientes'));
        $this->assertNull($this->obtenerPaciente($id));

        $listado = $this->client->get('/pacientes');
        $this->assertSame(200, $listado->status());
        $this->assertStringContainsString('Paciente eliminado correctamente.', $listado->body());
    }

    public function testEliminarPacienteConCitasResponde500PorExcepcionPdoNoControlada(): void
    {
        $ids = Fixtures::crearCitaCompleta();

        // DEFECTO CONOCIDO (no corregido en esta etapa):
        // Esperado: redirección con mensaje flash amigable indicando que el paciente tiene citas.
        // Observado: HTTP 500 por PDOException de la FK ON DELETE RESTRICT no capturada.
        $response = $this->client->post('/pacientes/eliminar/' . $ids['paciente_id']);

        $this->assertSame(500, $response->status());
        $this->assertStringContainsString('Error interno del servidor', $response->body());

        $this->assertNotNull($this->obtenerPaciente($ids['paciente_id']));
        $this->assertSame(1, $this->contar('pacientes'));
        $this->assertSame(1, $this->contar('citas'));
    }

    public function testPacienteInexistenteResponde404EnSusRutas(): void
    {
        $ver = $this->client->get('/pacientes/ver/999999');
        $this->assertSame(404, $ver->status());
        $this->assertStringContainsString('Paciente no encontrado', $ver->body());
        $this->assertStringContainsString('El paciente solicitado no existe o fue eliminado.', $ver->body());

        $editar = $this->client->get('/pacientes/editar/999999');
        $this->assertSame(404, $editar->status());
        $this->assertStringContainsString('Paciente no encontrado', $editar->body());

        $actualizar = $this->client->post('/pacientes/actualizar/999999', $this->datosFormulario());
        $this->assertSame(404, $actualizar->status());

        $eliminar = $this->client->post('/pacientes/eliminar/999999');
        $this->assertSame(404, $eliminar->status());
    }

    public function testGetEliminarNoEjecutaLaEliminacionSoloRedirige(): void
    {
        $id = Fixtures::crearPaciente();

        $response = $this->client->get('/pacientes/eliminar/' . $id);

        $this->assertSame(302, $response->status());
        $this->assertSame('/pacientes', $this->pathFromLocation($response));
        $this->assertNotNull($this->obtenerPaciente($id));
        $this->assertSame(1, $this->contar('pacientes'));
    }

    /**
     * Nombres reales de los campos del formulario de pacientes.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, string>
     */
    private function datosFormulario(array $overrides = []): array
    {
        return array_merge([
            'tipo_documento'   => 'CC',
            'documento'        => 'HTTP-' . strtoupper(bin2hex(random_bytes(4))),
            'nombres'          => 'Paciente Http',
            'apellidos'        => 'Prueba',
            'fecha_nacimiento' => '1990-05-15',
            'genero'           => 'Femenino',
            'telefono'         => '3001234567',
            'email'            => 'http.paciente@fixtures.test',
            'direccion'        => 'Calle 10 #5-20, Ibagué',
            'alergias'         => 'Ninguna',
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
    private function obtenerPaciente(int $id): ?array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM pacientes WHERE id = :id LIMIT 1');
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
