<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Clase base para todos los controladores de la aplicación.
 */
abstract class Controller
{
    /**
     * Renderiza una vista dentro de un layout.
     *
     * @param string               $view   Ruta de la vista relativa a views/ (sin extensión .php).
     * @param array<string, mixed> $data   Variables disponibles dentro de la vista.
     * @param string               $layout Layout relativo a views/ (sin extensión .php).
     */
    protected function view(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        $viewFile = BASE_PATH . '/views/' . trim($view, '/') . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException(sprintf('La vista "%s" no existe.', $view));
        }

        $data['pageTitle'] = $data['pageTitle'] ?? APP_NAME;

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $layoutFile = BASE_PATH . '/views/' . trim($layout, '/') . '.php';

        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }

        require $layoutFile;
    }

    /**
     * Envía una respuesta JSON y termina la ejecución.
     */
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );

        exit;
    }

    /**
     * Redirige a una ruta interna de la aplicación.
     */
    protected function redirect(string $path = ''): void
    {
        $target = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');

        header('Location: ' . $target);
        exit;
    }
}
