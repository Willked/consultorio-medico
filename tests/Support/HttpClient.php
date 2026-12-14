<?php
declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Cliente HTTP ligero basado en cURL para las pruebas funcionales.
 *
 * - Ejecuta solicitudes GET y POST.
 * - Mantiene cookies y sesiones entre solicitudes mediante un archivo temporal.
 * - No sigue redirecciones automáticamente por defecto (para poder verificar
 *   código 302 y cabecera Location).
 * - Expone código de estado, cabeceras, cuerpo y URL de cada respuesta.
 */
final class HttpClient
{
    private string $baseUrl;
    private string $cookieFile;
    private bool $followRedirects = false;

    /** @var array<string, string> */
    private array $headers = [];

    public function __construct(string $baseUrl)
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException(
                'La extensión cURL de PHP es necesaria para ejecutar las pruebas HTTP.'
            );
        }

        $baseUrl = trim($baseUrl);

        if ($baseUrl === '') {
            throw new RuntimeException('La URL base del cliente HTTP no puede estar vacía.');
        }

        $this->baseUrl = rtrim($baseUrl, '/');

        $cookieFile = tempnam(sys_get_temp_dir(), 'consultorio_test_cookies_');

        if ($cookieFile === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de cookies para las pruebas HTTP.');
        }

        $this->cookieFile = $cookieFile;
    }

    public function __destruct()
    {
        $this->close();
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    public function cookieFile(): string
    {
        return $this->cookieFile;
    }

    /**
     * Agrega (o reemplaza) una cabecera fija para las siguientes solicitudes.
     */
    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    /**
     * Activa o desactiva el seguimiento automático de redirecciones.
     */
    public function followRedirects(bool $follow): self
    {
        $this->followRedirects = $follow;

        return $this;
    }

    /**
     * @param array<string, scalar|null> $query Parámetros de la cadena de consulta.
     */
    public function get(string $path, array $query = []): HttpResponse
    {
        return $this->request('GET', $path, $query, null);
    }

    /**
     * Envía un formulario application/x-www-form-urlencoded.
     *
     * @param array<string, scalar|null> $formData Campos del formulario (nombres reales de la aplicación).
     * @param array<string, scalar|null> $query    Parámetros de la cadena de consulta.
     */
    public function post(string $path, array $formData = [], array $query = []): HttpResponse
    {
        return $this->request('POST', $path, $query, $formData);
    }

    /**
     * Vacía el archivo de cookies para iniciar una sesión limpia.
     */
    public function resetCookies(): void
    {
        if (is_file($this->cookieFile)) {
            file_put_contents($this->cookieFile, '');
        }
    }

    /**
     * Libera el archivo temporal de cookies.
     */
    public function close(): void
    {
        if (isset($this->cookieFile) && is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    /**
     * @param array<string, scalar|null>      $query
     * @param array<string, scalar|null>|null $formData
     */
    private function request(string $method, string $path, array $query, ?array $formData): HttpResponse
    {
        $url = $this->buildUrl($path, $query);

        $ch = curl_init();

        if ($ch === false) {
            throw new RuntimeException('No se pudo inicializar cURL.');
        }

        $responseHeaders = [];

        $headerCallback = static function ($curl, string $headerLine) use (&$responseHeaders): int {
            $length  = strlen($headerLine);
            $trimmed = trim($headerLine);

            if ($trimmed === '') {
                return $length;
            }

            // Nueva línea de estado: reiniciar el mapa de cabeceras.
            if (preg_match('#^HTTP/\S+\s+\d{3}#', $trimmed) === 1) {
                $responseHeaders = [];

                return $length;
            }

            $parts = explode(':', $trimmed, 2);

            if (count($parts) === 2) {
                $name  = strtolower(trim($parts[0]));
                $value = trim($parts[1]);

                if ($name !== '') {
                    $responseHeaders[$name][] = $value;
                }
            }

            return $length;
        };

        $requestHeaders = [
            'Accept: text/html,application/xhtml+xml,application/json',
            'User-Agent: ConsultorioMedicoTestSuite/1.0',
        ];

        foreach ($this->headers as $name => $value) {
            $requestHeaders[] = $name . ': ' . $value;
        }

        $options = [
            CURLOPT_URL             => $url,
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_HEADER          => false,
            CURLOPT_FOLLOWLOCATION  => $this->followRedirects,
            CURLOPT_MAXREDIRS       => 5,
            CURLOPT_CONNECTTIMEOUT  => 5,
            CURLOPT_TIMEOUT         => 15,
            CURLOPT_COOKIEJAR       => $this->cookieFile,
            CURLOPT_COOKIEFILE      => $this->cookieFile,
            CURLOPT_HTTPHEADER      => $requestHeaders,
            CURLOPT_HEADERFUNCTION  => $headerCallback,
        ];

        if ($method === 'POST') {
            $options[CURLOPT_POST]       = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($formData ?? []);
        }

        curl_setopt_array($ch, $options);

        $body = curl_exec($ch);

        if ($body === false) {
            $error = curl_error($ch);
            $errno = curl_errno($ch);
            curl_close($ch);

            throw new RuntimeException(sprintf(
                'Error cURL (%d) al solicitar %s: %s',
                $errno,
                $url,
                $error
            ));
        }

        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        return new HttpResponse($status, $responseHeaders, (string) $body, $url);
    }

    /**
     * @param array<string, scalar|null> $query
     */
    private function buildUrl(string $path, array $query): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            $url = $path;
        } else {
            $url = $this->baseUrl . '/' . ltrim($path, '/');
        }

        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        return $url;
    }
}
