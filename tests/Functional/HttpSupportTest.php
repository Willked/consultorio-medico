<?php
declare(strict_types=1);

namespace Tests\Functional;

use Tests\Support\Fixtures;
use Tests\Support\TestDatabase;
use Tests\Support\WebTestCase;

/**
 * Pruebas de soporte HTTP: verifican que HttpClient, WebServer y el
 * router de pruebas funcionan contra la aplicación real usando la base
 * de datos consultorio_medico_test.
 */
final class HttpSupportTest extends WebTestCase
{
    public function testClienteHttpPuedeRealizarSolicitudGetALaAplicacion(): void
    {
        $response = $this->client->get('/index.php', ['url' => 'home/index']);

        $this->assertSame(200, $response->status());
        $this->assertTrue($response->isSuccessful());
        $this->assertStringContainsString('text/html', strtolower((string) $response->header('content-type')));
        $this->assertNotSame('', trim($response->body()));
        $this->assertStringContainsString('Panel de control', $response->body());
    }

    public function testPaginaPrincipalRespondeCorrectamente(): void
    {
        $response = $this->client->get('/');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('text/html', strtolower((string) $response->header('content-type')));

        $body = $response->body();
        $this->assertStringContainsString('Panel de control', $body);
        $this->assertStringContainsString('Pacientes registrados', $body);
        $this->assertStringContainsString('Sistema de Gestión de Citas Médicas', $body);
    }

    public function testRutaInexistenteRespondeConHttp404(): void
    {
        $response = $this->client->get('/ruta-inexistente-para-pruebas');

        $this->assertSame(404, $response->status());
        $this->assertFalse($response->isSuccessful());
        $this->assertStringContainsString('Página no encontrada', $response->body());
    }

    public function testLasPeticionesUtilizanLaBaseDeDatosDePruebas(): void
    {
        $statusResponse = $this->client->get('/home/status');

        $this->assertSame(200, $statusResponse->status());
        $this->assertStringContainsString(
            'application/json',
            strtolower((string) $statusResponse->header('content-type'))
        );

        $payload = $statusResponse->json();

        $this->assertTrue((bool) ($payload['database']['connected'] ?? false));
        $this->assertSame(TestDatabase::EXPECTED_DB_NAME, $payload['database']['database'] ?? null);
        $this->assertNotSame(TestDatabase::PRODUCTION_DB_NAME, $payload['database']['database'] ?? null);

        // Verificación funcional: un registro creado en la BD de pruebas es visible por HTTP.
        $documento = 'HTTP' . strtoupper(bin2hex(random_bytes(4)));
        Fixtures::crearPaciente([
            'documento' => $documento,
            'nombres'   => 'Visible',
            'apellidos' => 'SoloPrueba',
            'email'     => null,
        ]);

        $response = $this->client->get('/pacientes', ['q' => $documento]);

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString($documento, $response->body());
        $this->assertStringContainsString('Visible', $response->body());
    }

    public function testClienteHttpMantieneCookiesDeSesionEntreSolicitudes(): void
    {
        $first = $this->client->get('/');

        $this->assertSame(200, $first->status());

        $setCookie = $first->header('set-cookie');
        $this->assertNotNull($setCookie, 'La primera petición debe iniciar sesión y enviar la cookie PHPSESSID.');
        $this->assertStringContainsString('PHPSESSID', $setCookie);

        $this->assertFileExists($this->client->cookieFile());
        $this->assertStringContainsString('PHPSESSID', (string) file_get_contents($this->client->cookieFile()));

        $second = $this->client->get('/');
        $this->assertSame(200, $second->status());
    }

    public function testClienteHttpSoportaPostYNoSigueRedireccionesAutomaticamente(): void
    {
        $postResponse = $this->client->post(
            '/index.php',
            ['campo' => 'valor'],
            ['url' => 'ruta-inexistente-post']
        );

        $this->assertSame(404, $postResponse->status());
        $this->assertStringContainsString('Página no encontrada', $postResponse->body());

        $redirect = $this->client->get('/pacientes/eliminar/123');

        $this->assertSame(302, $redirect->status());
        $this->assertTrue($redirect->isRedirect());

        $location = $redirect->location();
        $this->assertNotNull($location);
        $this->assertSame('/pacientes', parse_url($location, PHP_URL_PATH));
    }
}
