<?php
declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Representa la respuesta obtenida por el cliente HTTP de pruebas.
 */
final class HttpResponse
{
    /** @var array<string, array<int, string>> */
    private array $headers;

    /**
     * @param array<string, array<int, string>> $headers Cabeceras indexadas por nombre en minúsculas.
     */
    public function __construct(
        private int $status,
        array $headers,
        private string $body,
        private string $url
    ) {
        $this->headers = $headers;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function isRedirect(): bool
    {
        return in_array($this->status, [301, 302, 303, 307, 308], true);
    }

    /**
     * Primera cabecera con el nombre indicado (sin distinguir mayúsculas).
     */
    public function header(string $name): ?string
    {
        $values = $this->headerValues($name);

        return $values[0] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public function headerValues(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function url(): string
    {
        return $this->url;
    }

    public function location(): ?string
    {
        return $this->header('location');
    }

    /**
     * Decodifica el cuerpo como JSON.
     *
     * @return array<string, mixed>
     */
    public function json(): array
    {
        $decoded = json_decode($this->body, true);

        if (!is_array($decoded)) {
            throw new RuntimeException('La respuesta no contiene un JSON válido: ' . $this->url);
        }

        return $decoded;
    }
}
