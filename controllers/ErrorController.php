<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

/**
 * Controlador de errores HTTP.
 */
final class ErrorController extends Controller
{
    /**
     * GET (ruta inexistente) -> 404
     */
    public function notFound(): void
    {
        http_response_code(404);

        $this->view('errors/404', [
            'pageTitle' => 'Página no encontrada',
        ]);
    }
}
