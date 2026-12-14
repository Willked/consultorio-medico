<?php
declare(strict_types=1);

namespace Tests\Functional;

use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Tests\Support\Fixtures;
use Tests\Support\HttpResponse;
use Tests\Support\TestDatabase;
use Tests\Support\WebTestCase;

/**
 * Pruebas funcionales HTTP del Dashboard administrativo.
 *
 * Verifican el HTML renderizado por HomeController::index y views/home/index.php
 * usando datos controlados en consultorio_medico_test.
 */
final class DashboardHttpTest extends WebTestCase
{
    private const LABELS_INDICADORES = [
        'Pacientes registrados',
        'Médicos activos',
        'Citas pendientes',
        'Citas confirmadas',
        'Citas programadas hoy',
    ];

    public function testDashboardResponde200MuestraTituloFechaYNavegacion(): void
    {
        $response = $this->client->get('/');

        $this->assertSame(200, $response->status());
        $this->assertTrue($response->isSuccessful());
        $this->assertStringContainsString('text/html', strtolower((string) $response->header('content-type')));

        $body = $response->body();
        $this->assertStringContainsString('Panel de control | Sistema de Gestión de Citas Médicas', $body);
        $this->assertStringContainsString('Resumen general del consultorio', $body);

        $xpath = $this->xpath($body);
        $this->assertSame('Panel de control', $this->texto($xpath, 'normalize-space(//main//h1)'));

        $fechaEsperada = (new DateTimeImmutable(Fixtures::hoy()))->format('d/m/Y');
        $this->assertStringContainsString($fechaEsperada, $body);
        $this->assertSame(
            $fechaEsperada,
            $this->texto($xpath, "normalize-space(//section[@id='citas-hoy']//div[contains(@class,'card-header')]/div/small)")
        );

        $enlacesNav = $this->enlaces($body, "//nav//ul[contains(@class,'navbar-nav')]//a");
        $this->assertSame(['/', '/pacientes', '/medicos', '/citas'], array_column($enlacesNav, 'path'));
        $this->assertStringContainsString('active', $this->claseEnlace($xpath, 'Inicio'));
    }

    public function testDashboardMuestraLasCincoTarjetasDeIndicadoresEnCeroConBaseVacia(): void
    {
        $response = $this->client->get('/');
        $this->assertSame(200, $response->status());

        $indicadores = $this->indicadores($response->body());

        $this->assertSame(self::LABELS_INDICADORES, array_keys($indicadores));
        $this->assertCount(5, $indicadores);

        foreach ($indicadores as $valor) {
            $this->assertSame(0, $valor);
        }

        // No existen tarjetas para citas atendidas o canceladas en el Dashboard.
        $this->assertArrayNotHasKey('Citas atendidas', $indicadores);
        $this->assertArrayNotHasKey('Citas canceladas', $indicadores);
    }

    public function testDashboardMuestraAccesosRapidosDePacientesMedicosYCitas(): void
    {
        $response = $this->client->get('/');
        $this->assertSame(200, $response->status());

        $body = $response->body();
        $this->assertStringContainsString('Accesos rápidos', $body);
        $this->assertStringContainsString('Registra nuevos pacientes, médicos o agenda una cita.', $body);

        $enlaces = $this->enlaces($body, "//section[@aria-label='Accesos rápidos']//a");

        $this->assertCount(3, $enlaces);
        $this->assertSame(['/pacientes/crear', '/medicos/crear', '/citas/crear'], array_column($enlaces, 'path'));
        $this->assertStringContainsString('Registrar paciente', $enlaces[0]['texto']);
        $this->assertStringContainsString('Registrar médico', $enlaces[1]['texto']);
        $this->assertStringContainsString('Registrar cita', $enlaces[2]['texto']);
    }

    public function testDashboardMuestraTarjetaDeConexionConectadaYBaseDePruebas(): void
    {
        $response = $this->client->get('/');
        $this->assertSame(200, $response->status());

        $body  = $response->body();
        $xpath = $this->xpath($body);

        $this->assertSame(1, $xpath->query("//*[@id='db-status-card']")->length);
        $this->assertSame('Conectado', $this->texto($xpath, "normalize-space(//*[@id='db-status-badge'])"));
        $this->assertStringContainsString(
            'text-bg-success',
            (string) $xpath->evaluate("string(//*[@id='db-status-badge']/@class)")
        );
        $this->assertStringContainsString(TestDatabase::EXPECTED_DB_NAME, $body);
        $this->assertStringContainsString('Estado de la conexión a MySQL', $body);
        $this->assertStringContainsString('Driver:', $body);
        $this->assertStringContainsString('Base de datos:', $body);

        $version = $this->texto($xpath, "normalize-space(//*[@id='db-server-version'])");
        $this->assertNotSame('', $version);
        $this->assertNotSame('—', $version);
        $this->assertSame(1, $xpath->query("//*[@id='btn-test-db']")->length);
    }

    public function testDashboardVacioMuestraMensajesDeHoyYProximasYContadorCero(): void
    {
        $response = $this->client->get('/');
        $this->assertSame(200, $response->status());

        $body  = $response->body();
        $xpath = $this->xpath($body);

        $this->assertStringContainsString('No hay citas programadas para hoy.', $body);
        $this->assertStringContainsString('No hay próximas citas programadas.', $body);
        $this->assertSame(
            '0 citas',
            $this->texto($xpath, "normalize-space(//section[@id='citas-hoy']//div[contains(@class,'card-header')]//span[contains(@class,'badge')])")
        );

        $this->assertSame([], $this->filasTablaHoy($body));
        $this->assertSame([], $this->filasProximas($body));
    }

    public function testIndicadoresConDatosCoincidenConLaBaseDePruebas(): void
    {
        $this->crearEscenarioIndicadores();

        $response = $this->client->get('/');
        $this->assertSame(200, $response->status());

        $indicadores = $this->indicadores($response->body());

        // Valores deterministas del escenario.
        $this->assertSame([
            'Pacientes registrados'    => 4,
            'Médicos activos'          => 3,
            'Citas pendientes'         => 3,
            'Citas confirmadas'        => 2,
            'Citas programadas hoy'    => 4,
        ], $indicadores);

        // Contraste directo contra la base de datos de pruebas.
        $pdo = TestDatabase::connection();
        $hoy = Fixtures::hoy();

        $stmtHoy = $pdo->prepare('SELECT COUNT(*) FROM citas WHERE fecha = :hoy AND estado <> :cancelada');
        $stmtHoy->execute([':hoy' => $hoy, ':cancelada' => 'Cancelada']);

        $esperadosPorBd = [
            'Pacientes registrados' => (int) $pdo->query('SELECT COUNT(*) FROM pacientes')->fetchColumn(),
            'Médicos activos'       => (int) $pdo->query("SELECT COUNT(*) FROM medicos WHERE estado = 'Activo'")->fetchColumn(),
            'Citas pendientes'      => (int) $pdo->query("SELECT COUNT(*) FROM citas WHERE estado = 'Pendiente'")->fetchColumn(),
            'Citas confirmadas'     => (int) $pdo->query("SELECT COUNT(*) FROM citas WHERE estado = 'Confirmada'")->fetchColumn(),
            'Citas programadas hoy' => (int) $stmtHoy->fetchColumn(),
        ];

        $this->assertSame($esperadosPorBd, $indicadores);
    }

    public function testTablaDeCitasDeHoyFiltraOrdenaYPresentaDatosRelacionados(): void
    {
        $pacienteId = Fixtures::crearPaciente([
            'nombres'   => 'PacienteHoyHttp',
            'apellidos' => 'ApellidoPacienteHoy',
        ]);
        $medicoId = Fixtures::crearMedico([
            'nombres'      => 'MedicoHoyHttp',
            'apellidos'    => 'ApellidoMedicoHoy',
            'especialidad' => 'Cardiología',
        ]);

        // Creadas en desorden para comprobar el orden por hora del HTML.
        $cita11 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '11:00', 'estado' => 'Atendida', 'motivo' => 'Once']);
        $cita0830 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '08:30', 'estado' => 'Pendiente', 'motivo' => 'Ocho y treinta']);
        $citaCancelada = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '12:00', 'estado' => 'Cancelada', 'motivo' => 'Cancelada de hoy']);
        $cita0945 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '09:45', 'estado' => 'Confirmada', 'motivo' => 'Nueve cuarenta y cinco']);
        $cita1015 = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '10:15', 'estado' => 'Pendiente', 'motivo' => 'Diez y quince']);

        // Citas de otras fechas que no deben aparecer en la tabla de hoy.
        Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '08:00', 'estado' => 'Pendiente', 'motivo' => 'Mañana']);
        Fixtures::crearCita($pacienteId, $medicoId, ['dias' => -1, 'hora' => '09:00', 'estado' => 'Atendida', 'motivo' => 'Ayer']);

        $response = $this->client->get('/');
        $this->assertSame(200, $response->status());

        $body  = $response->body();
        $xpath = $this->xpath($body);

        $filas = $this->filasTablaHoy($body);

        $this->assertCount(4, $filas);
        $this->assertSame(['08:30', '09:45', '10:15', '11:00'], array_column($filas, 'hora'));
        $this->assertSame(['Pendiente', 'Confirmada', 'Pendiente', 'Atendida'], array_column($filas, 'estado'));
        $this->assertSame(
            ['/citas/ver/' . $cita0830, '/citas/ver/' . $cita0945, '/citas/ver/' . $cita1015, '/citas/ver/' . $cita11],
            array_column($filas, 'path')
        );
        $this->assertNotContains('/citas/ver/' . $citaCancelada, array_column($filas, 'path'));
        $this->assertNotContains('Cancelada', array_column($filas, 'estado'));

        foreach ($filas as $fila) {
            $this->assertSame('ApellidoPacienteHoy, PacienteHoyHttp', $fila['paciente']);
            $this->assertSame('ApellidoMedicoHoy, MedicoHoyHttp', $fila['medico']);
            $this->assertSame('Cardiología', $fila['especialidad']);
            $this->assertSame('Ver', $fila['accion']);
        }

        $this->assertSame(
            '4 citas',
            $this->texto($xpath, "normalize-space(//section[@id='citas-hoy']//div[contains(@class,'card-header')]//span[contains(@class,'badge')])")
        );
        $this->assertStringNotContainsString('No hay citas programadas para hoy.', $body);
    }

    public function testProximasCitasFiltraEstadosOrdenaYRespetaLimiteDeOcho(): void
    {
        $pacienteId = Fixtures::crearPaciente(['nombres' => 'PacienteProximasHttp', 'apellidos' => 'ApellidoProximas']);
        $medicoId   = Fixtures::crearMedico(['nombres' => 'MedicoProximasHttp', 'apellidos' => 'ApellidoMedico', 'especialidad' => 'Pediatría']);

        $activas = [];

        // 10 citas futuras activas para comprobar el límite de 8.
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '08:00', 'estado' => 'Confirmada', 'motivo' => 'Activa 1']);
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '09:00', 'estado' => 'Pendiente',  'motivo' => 'Activa 2']);
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 2, 'hora' => '07:00', 'estado' => 'Pendiente',  'motivo' => 'Activa 3']);
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 2, 'hora' => '10:00', 'estado' => 'Confirmada', 'motivo' => 'Activa 4']);
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 3, 'hora' => '09:30', 'estado' => 'Pendiente',  'motivo' => 'Activa 5']);
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 4, 'hora' => '08:00', 'estado' => 'Confirmada', 'motivo' => 'Activa 6']);
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 4, 'hora' => '11:00', 'estado' => 'Pendiente',  'motivo' => 'Activa 7']);
        $activas[] = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 5, 'hora' => '09:00', 'estado' => 'Pendiente',  'motivo' => 'Activa 8']);
        $activa9   = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 5, 'hora' => '12:00', 'estado' => 'Confirmada', 'motivo' => 'Activa 9']);
        $activa10  = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 6, 'hora' => '10:00', 'estado' => 'Pendiente',  'motivo' => 'Activa 10']);

        // Citas futuras que deben excluirse.
        $futuraCancelada = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 1, 'hora' => '07:00', 'estado' => 'Cancelada', 'motivo' => 'Cancelada futura']);
        $futuraAtendida  = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 2, 'hora' => '08:00', 'estado' => 'Atendida',  'motivo' => 'Atendida futura']);
        Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 3, 'hora' => '11:00', 'estado' => 'Cancelada', 'motivo' => 'Otra cancelada']);
        Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 4, 'hora' => '09:00', 'estado' => 'Atendida',  'motivo' => 'Otra atendida']);

        // Cita de hoy: no debe aparecer en "Próximas citas".
        $citaHoy = Fixtures::crearCita($pacienteId, $medicoId, ['dias' => 0, 'hora' => '09:00', 'estado' => 'Pendiente', 'motivo' => 'Cita de hoy']);

        $response = $this->client->get('/');
        $this->assertSame(200, $response->status());

        $body  = $response->body();
        $xpath = $this->xpath($body);

        $this->assertStringContainsString('Citas Pendientes o Confirmadas a partir de mañana', $body);

        $filas = $this->filasProximas($body);

        $this->assertCount(8, $filas);
        $this->assertSame(array_slice($activas, 0, 8), array_map(
            static fn (array $fila): int => (int) substr($fila['path'], strrpos($fila['path'], '/') + 1),
            $filas
        ));
        $this->assertSame(
            ['Confirmada', 'Pendiente', 'Pendiente', 'Confirmada', 'Pendiente', 'Confirmada', 'Pendiente', 'Pendiente'],
            array_column($filas, 'estado')
        );

        $fechasEsperadas = array_map(
            static fn (int $dias): string => (new DateTimeImmutable(Fixtures::fechaRelativa($dias)))->format('d/m/Y'),
            [1, 1, 2, 2, 3, 4, 4, 5]
        );
        $this->assertSame($fechasEsperadas, array_column($filas, 'fecha'));
        $this->assertSame(
            ['08:00', '09:00', '07:00', '10:00', '09:30', '08:00', '11:00', '09:00'],
            array_column($filas, 'hora')
        );

        $paths = array_column($filas, 'path');
        $this->assertNotContains('/citas/ver/' . $activa9, $paths);
        $this->assertNotContains('/citas/ver/' . $activa10, $paths);
        $this->assertNotContains('/citas/ver/' . $futuraCancelada, $paths);
        $this->assertNotContains('/citas/ver/' . $futuraAtendida, $paths);
        $this->assertNotContains('/citas/ver/' . $citaHoy, $paths);
        $this->assertNotContains('Cancelada', array_column($filas, 'estado'));
        $this->assertNotContains('Atendida', array_column($filas, 'estado'));

        foreach ($filas as $fila) {
            $this->assertSame('ApellidoProximas, PacienteProximasHttp', $fila['paciente']);
            $this->assertSame('ApellidoMedico, MedicoProximasHttp', $fila['medico']);
            $this->assertSame('Pediatría', $fila['especialidad']);
            $this->assertSame('Ver', $fila['accion']);
        }

        $this->assertStringNotContainsString('No hay próximas citas programadas.', $body);
        $this->assertSame(1, $xpath->query("//section[@aria-label='Próximas citas']")->length);
    }

    public function testEndpointHomeStatusDevuelveJsonValidoYDatosEsperados(): void
    {
        $response = $this->client->get('/home/status');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString(
            'application/json',
            strtolower((string) $response->header('content-type'))
        );

        $payload = $response->json();

        $this->assertSame(APP_NAME, $payload['app'] ?? null);
        $this->assertSame(APP_VERSION, $payload['version'] ?? null);
        $this->assertSame(APP_ENV, $payload['environment'] ?? null);
        $this->assertSame(PHP_VERSION, $payload['php_version'] ?? null);
        $this->assertIsString($payload['timestamp'] ?? null);
        $this->assertNotFalse(DateTimeImmutable::createFromFormat(DATE_ATOM, (string) ($payload['timestamp'] ?? '')));

        $database = $payload['database'] ?? [];
        $this->assertTrue((bool) ($database['connected'] ?? false));
        $this->assertSame('mysql', $database['driver'] ?? null);
        $this->assertSame(TestDatabase::EXPECTED_DB_NAME, $database['database'] ?? null);
        $this->assertNotSame(TestDatabase::PRODUCTION_DB_NAME, $database['database'] ?? null);
        $this->assertSame('utf8mb4', $database['charset'] ?? null);
        $this->assertIsInt($database['port'] ?? null);
        $this->assertNotEmpty($database['server_version'] ?? null);
        $this->assertNull($database['error'] ?? null);
    }

    /**
     * Escenario determinista para los indicadores:
     *  - 4 pacientes.
     *  - 3 médicos activos + 2 inactivos.
     *  - 10 citas:
     *      Hoy: 2 Pendiente, 1 Confirmada, 1 Atendida, 1 Cancelada.
     *      Futuro: 1 Pendiente (+1d), 1 Confirmada (+2d), 1 Cancelada (+3d), 1 Atendida (+4d).
     *      Pasado: 1 Atendida (-1d).
     */
    private function crearEscenarioIndicadores(): void
    {
        $paciente1 = Fixtures::crearPaciente(['nombres' => 'Paciente Uno', 'apellidos' => 'Escenario']);
        Fixtures::crearPaciente(['nombres' => 'Paciente Dos', 'apellidos' => 'Escenario']);
        Fixtures::crearPaciente(['nombres' => 'Paciente Tres', 'apellidos' => 'Escenario']);
        Fixtures::crearPaciente(['nombres' => 'Paciente Cuatro', 'apellidos' => 'Escenario']);

        $medicoActivo = Fixtures::crearMedico(['estado' => 'Activo']);
        Fixtures::crearMedico(['estado' => 'Activo']);
        Fixtures::crearMedico(['estado' => 'Activo']);
        Fixtures::crearMedico(['estado' => 'Inactivo']);
        Fixtures::crearMedico(['estado' => 'Inactivo']);

        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 0, 'hora' => '08:00', 'estado' => 'Pendiente',  'motivo' => 'Hoy pendiente 1']);
        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 0, 'hora' => '09:00', 'estado' => 'Pendiente',  'motivo' => 'Hoy pendiente 2']);
        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 0, 'hora' => '10:00', 'estado' => 'Confirmada', 'motivo' => 'Hoy confirmada']);
        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 0, 'hora' => '11:00', 'estado' => 'Atendida',   'motivo' => 'Hoy atendida']);
        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 0, 'hora' => '12:00', 'estado' => 'Cancelada',  'motivo' => 'Hoy cancelada']);

        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 1, 'hora' => '09:00', 'estado' => 'Pendiente',  'motivo' => 'Futura pendiente']);
        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 2, 'hora' => '10:00', 'estado' => 'Confirmada', 'motivo' => 'Futura confirmada']);
        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 3, 'hora' => '09:00', 'estado' => 'Cancelada',  'motivo' => 'Futura cancelada']);
        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => 4, 'hora' => '09:00', 'estado' => 'Atendida',   'motivo' => 'Futura atendida']);

        Fixtures::crearCita($paciente1, $medicoActivo, ['dias' => -1, 'hora' => '09:00', 'estado' => 'Atendida', 'motivo' => 'Pasada atendida']);
    }

    /**
     * @return array<string, int>
     */
    private function indicadores(string $html): array
    {
        $xpath = $this->xpath($html);
        $cards = $xpath->query("//section[@aria-label='Indicadores generales']//div[contains(@class,'dashboard-card')]");

        $this->assertNotFalse($cards);

        $resultado = [];

        foreach ($cards as $card) {
            $label = $this->texto($xpath, "normalize-space(descendant::p[contains(@class,'text-uppercase')])", $card);
            $valor = $this->texto($xpath, "normalize-space(descendant::p[contains(@class,'metric-value')])", $card);

            $this->assertNotSame('', $label, 'Cada tarjeta debe mostrar su etiqueta.');
            $this->assertMatchesRegularExpression('/^\d+$/', $valor, 'El valor de la tarjeta debe ser numérico.');
            $resultado[$label] = (int) $valor;
        }

        return $resultado;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function filasTablaHoy(string $html): array
    {
        return $this->filasTabla(
            $html,
            "//section[@id='citas-hoy']",
            ['hora', 'paciente', 'medico', 'especialidad', 'estado', 'accion']
        );
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function filasProximas(string $html): array
    {
        return $this->filasTabla(
            $html,
            "//section[@aria-label='Próximas citas']",
            ['fecha', 'hora', 'paciente', 'medico', 'especialidad', 'estado', 'accion']
        );
    }

    /**
     * @param array<int, string> $columnas
     * @return array<int, array<string, string>>
     */
    private function filasTabla(string $html, string $seccionXPath, array $columnas): array
    {
        $xpath = $this->xpath($html);
        $totalColumnas = count($columnas);

        $rows = $xpath->query($seccionXPath . "//tbody/tr[count(td)={$totalColumnas}]");

        $this->assertNotFalse($rows);

        $resultado = [];

        foreach ($rows as $row) {
            $fila = [];

            foreach ($columnas as $index => $nombre) {
                $cell = $xpath->query('td', $row)->item($index);
                $this->assertInstanceOf(DOMNode::class, $cell);
                $fila[$nombre] = $this->normalizarTexto($cell->textContent);
            }

            $ultimaCelda = $xpath->query('td', $row)->item($totalColumnas - 1);
            $this->assertInstanceOf(DOMNode::class, $ultimaCelda);

            $links = $xpath->query('.//a', $ultimaCelda);
            $link  = $links !== false ? $links->item(0) : null;
            $this->assertInstanceOf(DOMElement::class, $link, 'Cada fila debe incluir un enlace de acción.');

            $path = parse_url($link->getAttribute('href'), PHP_URL_PATH);
            $fila['path'] = is_string($path) ? $path : '';

            $resultado[] = $fila;
        }

        return $resultado;
    }

    /**
     * @return array<int, array{path: string, texto: string}>
     */
    private function enlaces(string $html, string $enlacesXPath): array
    {
        $xpath  = $this->xpath($html);
        $links  = $xpath->query($enlacesXPath);

        $this->assertNotFalse($links);

        $resultado = [];

        foreach ($links as $link) {
            $this->assertInstanceOf(DOMElement::class, $link);
            $path = parse_url($link->getAttribute('href'), PHP_URL_PATH);

            $resultado[] = [
                'path'  => is_string($path) ? $path : '',
                'texto' => $this->normalizarTexto($link->textContent),
            ];
        }

        return $resultado;
    }

    private function claseEnlace(DOMXPath $xpath, string $texto): string
    {
        return (string) $xpath->evaluate(
            sprintf("string(//nav//a[normalize-space(.)='%s']/@class)", $texto)
        );
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function texto(DOMXPath $xpath, string $expression, ?DOMNode $context = null): string
    {
        $value = $context === null
            ? $xpath->evaluate($expression)
            : $xpath->evaluate($expression, $context);

        return $this->normalizarTexto((string) $value);
    }

    private function normalizarTexto(string $texto): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }
}
