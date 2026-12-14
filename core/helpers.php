<?php
declare(strict_types=1);

/**
 * Funciones auxiliares globales de la aplicación.
 */

if (!function_exists('e')) {
    /**
     * Escapa una cadena para mostrarla de forma segura dentro de HTML.
     */
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Construye una URL interna de la aplicación a partir de BASE_URL.
     */
    function url(string $path = ''): string
    {
        $path = trim($path, '/');

        return $path === '' ? rtrim(BASE_URL, '/') . '/' : rtrim(BASE_URL, '/') . '/' . $path;
    }
}

if (!function_exists('current_route')) {
    /**
     * Devuelve la ruta interna solicitada (sin barras iniciales ni finales).
     * Se usa para marcar el enlace activo del menú principal.
     */
    function current_route(): string
    {
        if (isset($_GET['url']) && is_string($_GET['url'])) {
            return trim($_GET['url'], '/');
        }

        $uriPath  = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
        $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

        if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
            $uriPath = substr($uriPath, strlen($basePath));
        }

        return trim($uriPath, '/');
    }
}

if (!function_exists('flash_set')) {
    /**
     * Guarda un mensaje flash en la sesión (se muestra una sola vez).
     *
     * @param string $type    Tipo de alerta Bootstrap: success, danger, warning, info.
     * @param string $message Texto del mensaje.
     */
    function flash_set(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flash_get')) {
    /**
     * Obtiene y elimina el mensaje flash actual.
     *
     * @return array{type: string, message: string}|null
     */
    function flash_get(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
            return null;
        }

        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return $flash;
    }
}

if (!function_exists('fecha_es')) {
    /**
     * Convierte una fecha Y-m-d al formato dd/mm/aaaa.
     */
    function fecha_es(?string $fecha): string
    {
        if ($fecha === null || $fecha === '') {
            return '—';
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', substr($fecha, 0, 10));

        return $date === false ? $fecha : $date->format('d/m/Y');
    }
}

if (!function_exists('fecha_hora_es')) {
    /**
     * Convierte un timestamp Y-m-d H:i:s al formato dd/mm/aaaa HH:MM.
     */
    function fecha_hora_es(?string $fechaHora): string
    {
        if ($fechaHora === null || $fechaHora === '') {
            return '—';
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', substr($fechaHora, 0, 19));

        return $date === false ? $fechaHora : $date->format('d/m/Y H:i');
    }
}
